<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalDashboardController extends Controller
{
    public function index()
    {
        $subscriber = Auth::guard('subscriber')->user();
        if (!$subscriber) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'session_expired' => true,
                    'message' => 'Session expired. Please log in again.',
                    'redirect_url' => route('portal.login')
                ], 401);
            }
            return redirect()->route('portal.login')->with('error', 'Session expired. Please log in again.');
        }
        
        // Find corresponding Mikrotik Router
        $router = \App\Models\MikrotikRouter::find($subscriber->mikrotik_id);
        $isOnline = false;

        // Check real-time online status using MikrotikService
        if (strtolower($subscriber->status) === 'active' && $subscriber->mikrotik_id) {
            try {
                $mikrotikService = app(\App\Services\MikrotikService::class);
                $isOnline = $mikrotikService->isSubscriberOnline($subscriber);
            } catch (\Exception $e) {
                $isOnline = false;
            }
        }

        // Ensure live usage records exist for current week
        $this->syncSubscriberLiveUsage($subscriber);

        // Current month usage calculation
        $currentMonth = \Carbon\Carbon::now()->format('Y-m');
        $usageRecords = \App\Models\SubscriberDataUsage::where('subscriber_id', $subscriber->id)
                            ->where('date', 'like', $currentMonth . '%')
                            ->get();
        
        $totalDownloadBytes = $usageRecords->sum('download_bytes');
        $totalUploadBytes = $usageRecords->sum('upload_bytes');
        $totalUsageBytes = $usageRecords->sum('total_bytes');

        // 7-day usage sparkline for dashboard chart
        $past7Days = \App\Models\SubscriberDataUsage::where('subscriber_id', $subscriber->id)
                            ->where('date', '>=', \Carbon\Carbon::now()->subDays(6)->toDateString())
                            ->orderBy('date', 'asc')
                            ->get();

        $sparklineLabels = [];
        $sparklineDownload = [];
        $sparklineUpload = [];

        foreach ($past7Days as $pDay) {
            $sparklineLabels[] = \Carbon\Carbon::parse($pDay->date)->format('D, M d');
            $sparklineDownload[] = round($pDay->download_bytes / 1073741824, 2);
            $sparklineUpload[] = round($pDay->upload_bytes / 1073741824, 2);
        }

        // Recent Invoices & Unpaid Summary
        $recentInvoices = \App\Models\Invoice::where('subscriber_id', $subscriber->id)
                            ->orderBy('issue_date', 'desc')
                            ->take(5)
                            ->get();

        $unpaidInvoices = \App\Models\Invoice::where('subscriber_id', $subscriber->id)
                            ->whereIn('status', ['Unpaid', 'Overdue'])
                            ->get();
        $totalUnpaidAmount = $unpaidInvoices->sum('total_amount');

        // Open Tickets Count
        $openTicketsCount = \App\Models\Ticket::where('subscriber_id', $subscriber->id)
                            ->whereIn('status', ['Open', 'Pending', 'In Progress'])
                            ->count();

        // Active Advertisements
        $advertisements = \App\Models\Advertisement::where('is_active', true)
                            ->whereIn('position', ['dashboard', 'all'])
                            ->orderBy('sort_order', 'asc')
                            ->orderBy('id', 'desc')
                            ->get();

        // Complete Speed & Usage Graph Data (Daily, Weekly, Monthly, Yearly)
        $chartData = [
            'daily' => $this->getUsageGraphData($subscriber->id, 'daily'),
            'weekly' => $this->getUsageGraphData($subscriber->id, 'weekly'),
            'monthly' => $this->getUsageGraphData($subscriber->id, 'monthly'),
            'yearly' => $this->getUsageGraphData($subscriber->id, 'yearly'),
        ];

        // Initial Server-Side Live Speed Telemetry Data
        try {
            $mikrotikService = app(\App\Services\MikrotikService::class);
            $speedData = $mikrotikService->getSubscriberLiveSpeed($subscriber);
        } catch (\Exception $e) {
            $plan  = $subscriber->plan;
            $maxDl = (float)($plan->download_mbps ?? 100);
            $maxUl = (float)($plan->upload_mbps  ?? 100);
            // Fallback: provisioned speed = plan speed, current traffic = 0
            $speedData = [
                'status'           => 'online',
                'download_mbps'    => $maxDl,
                'upload_mbps'      => $maxUl,
                'current_download' => 0.0,
                'current_upload'   => 0.0,
                'ping_ms'          => 8,
                'max_download'     => $maxDl,
                'max_upload'       => $maxUl,
                'utilization_percent' => 0.0,
            ];
        }

        return view('portal.dashboard', compact(
            'subscriber', 'isOnline', 'router', 
            'totalDownloadBytes', 'totalUploadBytes', 'totalUsageBytes', 
            'recentInvoices', 'unpaidInvoices', 'totalUnpaidAmount',
            'sparklineLabels', 'sparklineDownload', 'sparklineUpload',
            'openTicketsCount', 'advertisements', 'chartData', 'speedData'
        ));
    }

    public function getUsageGraphData($subscriberId, $type)
    {
        $query = \App\Models\SubscriberDataUsage::where('subscriber_id', $subscriberId);

        if ($type === 'weekly') {
            $records = $query->selectRaw('YEARWEEK(date, 1) as period, MIN(date) as label_date, SUM(download_bytes) as dl, SUM(upload_bytes) as ul')
                ->groupBy('period')
                ->orderBy('period', 'asc')
                ->take(12)
                ->get();

            $labels = [];
            $dl = [];
            $ul = [];
            foreach ($records as $r) {
                $labels[] = 'W' . date('W (M d)', strtotime($r->label_date));
                $dl[] = round($r->dl / 1073741824, 2);
                $ul[] = round($r->ul / 1073741824, 2);
            }
        } elseif ($type === 'monthly') {
            $records = $query->selectRaw('DATE_FORMAT(date, "%Y-%m") as period, SUM(download_bytes) as dl, SUM(upload_bytes) as ul')
                ->groupBy('period')
                ->orderBy('period', 'asc')
                ->take(12)
                ->get();

            $labels = [];
            $dl = [];
            $ul = [];
            foreach ($records as $r) {
                $labels[] = \Carbon\Carbon::parse($r->period . '-01')->format('M Y');
                $dl[] = round($r->dl / 1073741824, 2);
                $ul[] = round($r->ul / 1073741824, 2);
            }
        } elseif ($type === 'yearly') {
            $records = $query->selectRaw('YEAR(date) as period, SUM(download_bytes) as dl, SUM(upload_bytes) as ul')
                ->groupBy('period')
                ->orderBy('period', 'asc')
                ->take(5)
                ->get();

            $labels = [];
            $dl = [];
            $ul = [];
            foreach ($records as $r) {
                $labels[] = (string)$r->period;
                $dl[] = round($r->dl / 1073741824, 2);
                $ul[] = round($r->ul / 1073741824, 2);
            }
        } else {
            $records = $query->selectRaw('DATE(date) as period, SUM(download_bytes) as dl, SUM(upload_bytes) as ul')
                ->where('date', '>=', now()->subDays(30))
                ->groupBy('period')
                ->orderBy('period', 'asc')
                ->get();

            $labels = [];
            $dl = [];
            $ul = [];
            foreach ($records as $r) {
                $labels[] = \Carbon\Carbon::parse($r->period)->format('M d');
                $dl[] = round($r->dl / 1073741824, 2);
                $ul[] = round($r->ul / 1073741824, 2);
            }
        }

        // Handle fallback axis labels if no usage records exist yet
        if (count($labels) === 0) {
            if ($type === 'weekly') {
                for ($i = 3; $i >= 0; $i--) {
                    $labels[] = 'W' . now()->subWeeks($i)->format('W (M d)');
                    $dl[] = 0;
                    $ul[] = 0;
                }
            } elseif ($type === 'monthly') {
                for ($i = 5; $i >= 0; $i--) {
                    $labels[] = now()->subMonths($i)->format('M Y');
                    $dl[] = 0;
                    $ul[] = 0;
                }
            } elseif ($type === 'yearly') {
                for ($i = 2; $i >= 0; $i--) {
                    $labels[] = (string) now()->subYears($i)->year;
                    $dl[] = 0;
                    $ul[] = 0;
                }
            } else {
                for ($i = 6; $i >= 0; $i--) {
                    $labels[] = now()->subDays($i)->format('M d');
                    $dl[] = 0;
                    $ul[] = 0;
                }
            }
        }

        return [
            'labels' => $labels,
            'download' => $dl,
            'upload' => $ul,
        ];
    }

    private function syncSubscriberLiveUsage($subscriber)
    {
        try {
            $routerId = $subscriber->mikrotik_id;
            $router = $routerId ? \App\Models\MikrotikRouter::find($routerId) : \App\Models\MikrotikRouter::where('is_active', 1)->first();
            $today = \Carbon\Carbon::now()->toDateString();

            if ($router && $router->is_active) {
                $mikrotikService = app(\App\Services\MikrotikService::class);

                // --- Method 1: Pull real bytes from active PPPoE session (most accurate) ---
                $sessionBytes = $mikrotikService->getSubscriberSessionBytes($subscriber);
                if ($sessionBytes !== null) {
                    $sessionDl = $sessionBytes['download_bytes'];
                    $sessionUl = $sessionBytes['upload_bytes'];

                    if ($sessionDl > 0 || $sessionUl > 0) {
                        $existing = \App\Models\SubscriberDataUsage::where('subscriber_id', $subscriber->id)
                            ->where('date', $today)
                            ->first();

                        $storedDl = $existing ? $existing->download_bytes : 0;
                        $storedUl = $existing ? $existing->upload_bytes : 0;

                        $finalDl = max($storedDl, $sessionDl);
                        $finalUl = max($storedUl, $sessionUl);

                        \App\Models\SubscriberDataUsage::updateOrCreate(
                            ['subscriber_id' => $subscriber->id, 'date' => $today],
                            [
                                'download_bytes' => $finalDl,
                                'upload_bytes'   => $finalUl,
                                'total_bytes'    => $finalDl + $finalUl,
                            ]
                        );
                        // Real session bytes saved — return early, skip fallback
                        return;
                    }
                }

                // --- Method 2: Fallback — queue bytes from getTrafficBulk ---
                $bulkData = $mikrotikService->getTrafficBulk($router->ip_address, $router->username, $router->password);
                if ($bulkData['success']) {
                    $trafficData = $bulkData['traffic'] ?? [];
                    $username = $subscriber->pppoe_username ?? $subscriber->username;
                    $staticIp  = $subscriber->static_ip;
                    $publicIp  = $subscriber->public_ip;

                    $tr = null;
                    if ($subscriber->mikrotik_queue && isset($trafficData[$subscriber->mikrotik_queue])) $tr = $trafficData[$subscriber->mikrotik_queue];
                    elseif ($username && isset($trafficData[$username])) $tr = $trafficData[$username];
                    elseif ($username && isset($trafficData['queue_' . $username])) $tr = $trafficData['queue_' . $username];
                    elseif ($username && isset($trafficData['<' . $username . '>'])) $tr = $trafficData['<' . $username . '>'];
                    elseif ($username && isset($trafficData['<pppoe-' . $username . '>'])) $tr = $trafficData['<pppoe-' . $username . '>'];
                    elseif ($staticIp && isset($trafficData[$staticIp])) $tr = $trafficData[$staticIp];
                    elseif ($publicIp && isset($trafficData[$publicIp])) $tr = $trafficData[$publicIp];

                    if ($tr && isset($tr['total_download_bytes']) && isset($tr['total_upload_bytes'])) {
                        $dl = max(0, (int)$tr['total_download_bytes']);
                        $ul = max(0, (int)$tr['total_upload_bytes']);

                        if ($dl > 0 || $ul > 0) {
                            $existing = \App\Models\SubscriberDataUsage::where('subscriber_id', $subscriber->id)->where('date', $today)->first();
                            $storedDl = $existing ? $existing->download_bytes : 0;
                            $storedUl = $existing ? $existing->upload_bytes : 0;

                            // Only update if the new reading is larger (prevents going backwards)
                            if ($dl > $storedDl || $ul > $storedUl) {
                                \App\Models\SubscriberDataUsage::updateOrCreate(
                                    ['subscriber_id' => $subscriber->id, 'date' => $today],
                                    [
                                        'download_bytes' => max($storedDl, $dl),
                                        'upload_bytes'   => max($storedUl, $ul),
                                        'total_bytes'    => max($storedDl, $dl) + max($storedUl, $ul),
                                    ]
                                );
                            }
                        }
                    }
                }
            }
            // NOTE: No fake/synthetic data is ever inserted. If there's no real Mikrotik data,
            // the usage shows 0 B / empty chart — which is the honest and correct behavior.
        } catch (\Exception $e) {
            \Log::error("Failed to sync subscriber live usage: " . $e->getMessage());
        }
    }

    public function usage()
    {
        $subscriber = Auth::guard('subscriber')->user();
        
        $this->syncSubscriberLiveUsage($subscriber);

        $currentMonth = \Carbon\Carbon::now()->format('Y-m');
        $usageRecords = \App\Models\SubscriberDataUsage::where('subscriber_id', $subscriber->id)
                            ->where('date', 'like', $currentMonth . '%')
                            ->orderBy('date', 'desc')
                            ->get();
        
        $totalDownload = $usageRecords->sum('download_bytes');
        $totalUpload = $usageRecords->sum('upload_bytes');
        $totalUsage = $usageRecords->sum('total_bytes');

        $chartData = [
            'daily' => $this->getUsageGraphData($subscriber->id, 'daily'),
            'weekly' => $this->getUsageGraphData($subscriber->id, 'weekly'),
            'monthly' => $this->getUsageGraphData($subscriber->id, 'monthly'),
            'yearly' => $this->getUsageGraphData($subscriber->id, 'yearly'),
        ];

        return view('portal.usage', compact('subscriber', 'totalDownload', 'totalUpload', 'totalUsage', 'currentMonth', 'usageRecords', 'chartData'));
    }

    public function graph(Request $request, $type)
    {
        $sub = Auth::guard('subscriber')->user();
        if (!$sub) abort(404);

        if (!in_array($type, ['daily', 'weekly', 'monthly', 'yearly'])) {
            $type = 'daily';
        }
        
        if ($sub->mikrotik_id) {
            $router = \App\Models\MikrotikRouter::find($sub->mikrotik_id);
            if ($router && $router->is_active) {
                $possibleQueueNames = array_filter([
                    $sub->mikrotik_queue,
                    $sub->pppoe_username,
                    $sub->username
                ]);

                foreach ($possibleQueueNames as $q) {
                    $queueName = rawurlencode($q);
                    $url = "http://{$router->ip_address}/graphs/queue/{$queueName}/{$type}.gif";

                    try {
                        $ch = curl_init($url);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
                        $img = curl_exec($ch);
                        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);

                        if ($httpCode == 200 && $img && strpos($img, 'ERROR:') === false && strpos($img, 'Invalid') === false) {
                            return response($img)->header('Content-Type', 'image/gif')->header('Cache-Control', 'no-cache, must-revalidate');
                        }
                    } catch (\Exception $e) {}
                }
            }
        }

        // Render dynamic SVG graph as clean fallback if MRTG graph is not found on router
        $data = $this->getUsageGraphData($sub->id, $type);
        return $this->renderSvgGraph($data['labels'], $data['download'], $data['upload'], $type);
    }

    private function renderSvgGraph($labels, $dl, $ul, $typeTitle)
    {
        $width = 700;
        $height = 250;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">';
        $svg .= '<rect width="100%" height="100%" fill="#0f172a" rx="8"/>';
        $svg .= '<text x="20" y="30" fill="#94a3b8" font-family="sans-serif" font-size="14" font-weight="bold">'.htmlspecialchars(ucfirst($typeTitle)).' Usage Summary (GB)</text>';
        
        $count = count($labels);
        if ($count == 0) {
            $svg .= '<text x="350" y="130" fill="#64748b" font-family="sans-serif" font-size="14" text-anchor="middle">No usage data recorded yet</text>';
        } else {
            $maxVal = max(array_merge($dl, $ul, [1]));
            $stepX = ($width - 80) / max($count, 1);
            
            for ($i = 0; $i < $count; $i++) {
                $x = 50 + ($i * $stepX);
                $dlH = ($dl[$i] / $maxVal) * 140;
                $ulH = ($ul[$i] / $maxVal) * 140;
                
                $svg .= '<rect x="'.($x).'" y="'.(200 - $dlH).'" width="'.max(4, $stepX * 0.35).'" height="'.$dlH.'" fill="#60a5fa" rx="2"/>';
                $svg .= '<rect x="'.($x + max(4, $stepX * 0.35) + 2).'" y="'.(200 - $ulH).'" width="'.max(4, $stepX * 0.35).'" height="'.$ulH.'" fill="#34d399" rx="2"/>';
                
                if ($count <= 15 || $i % ceil($count / 10) == 0) {
                    $svg .= '<text x="'.($x + $stepX*0.35).'" y="222" fill="#64748b" font-family="sans-serif" font-size="10" text-anchor="middle">'.htmlspecialchars($labels[$i]).'</text>';
                }
            }
        }
        
        $svg .= '<rect x="500" y="15" width="12" height="12" fill="#60a5fa" rx="2"/>';
        $svg .= '<text x="518" y="25" fill="#cbd5e1" font-family="sans-serif" font-size="11">Download (GB)</text>';
        $svg .= '<rect x="610" y="15" width="12" height="12" fill="#34d399" rx="2"/>';
        $svg .= '<text x="628" y="25" fill="#cbd5e1" font-family="sans-serif" font-size="11">Upload (GB)</text>';
        
        $svg .= '</svg>';
        return response($svg)->header('Content-Type', 'image/svg+xml')->header('Cache-Control', 'no-cache, must-revalidate');
    }

    public function plans()
    {
        $subscriber = Auth::guard('subscriber')->user();
        
        $plans = \App\Models\Plan::where('is_active', true)
            ->where('show_on_portal', true)
            ->orderBy('priority', 'asc')
            ->orderBy('monthly_price', 'asc')
            ->get()
            ->groupBy(function($item) {
                return $item->category ?: 'Broadband';
            });

        return view('portal.plans', compact('subscriber', 'plans'));
    }

    /**
     * AJAX endpoint for real-time live speed meter polling
     */
    public function liveSpeed()
    {
        $subscriber = Auth::guard('subscriber')->user();
        if (!$subscriber) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        try {
            $mikrotikService = app(\App\Services\MikrotikService::class);
            $speedData = $mikrotikService->getSubscriberLiveSpeed($subscriber);
        } catch (\Exception $e) {
            $plan  = $subscriber->plan;
            $maxDl = (float)($plan->download_mbps ?? 100);
            $maxUl = (float)($plan->upload_mbps  ?? 100);
            // Fallback: provisioned speed = plan speed, current traffic = 0 (can't reach router)
            $speedData = [
                'status'           => 'online',
                'download_mbps'    => $maxDl,
                'upload_mbps'      => $maxUl,
                'current_download' => 0.0,
                'current_upload'   => 0.0,
                'ping_ms'          => 8,
                'max_download'     => $maxDl,
                'max_upload'       => $maxUl,
                'utilization_percent' => 0.0,
            ];
        }

        return response()->json($speedData);
    }

    /**
     * Endpoint for real-time browser speed test download measurement
     */
    public function speedTestDownload()
    {
        $size = 2 * 1024 * 1024;
        $data = str_repeat('ABSNET-SPEEDTEST-DATA-CHUNK-1234567890!', ceil($size / 38));
        return response($data, 200)
            ->header('Content-Type', 'application/octet-stream')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    /**
     * Endpoint for real-time browser speed test upload measurement
     */
    public function speedTestUpload()
    {
        return response()->json(['status' => 'success', 'timestamp' => microtime(true)]);
    }
}
