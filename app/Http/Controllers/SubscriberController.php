<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Models\MikrotikRouter;
use Illuminate\Http\Request;

class SubscriberController extends Controller
{
    public function index()
    {
        // Only show MikroTik routers in the Target Router dropdown
        $routers = MikrotikRouter::all();
        // Since Plan model might not exist or be fully populated, just send an empty array or simple dummy plans if table is empty.
        // Actually, let's just pass empty array if Plan model isn't built yet to avoid crashing.
        $plans = class_exists('\App\Models\Plan') ? \App\Models\Plan::all() : [];
        return view('subscribers', compact('routers', 'plans'));
    }

    public function view($id)
    {
        $sub = \App\Models\Subscriber::with(['mikrotikRouter', 'futurePlans', 'invoices' => function($q) {
            $q->orderBy('issue_date', 'desc')->take(10);
        }, 'payments' => function($q) {
            $q->orderBy('date', 'desc')->orderBy('id', 'desc')->take(10);
        }, 'recharges' => function($q) {
            $q->orderBy('created_at', 'desc')->take(10);
        }, 'sessions' => function($q) {
            $q->orderBy('start_time', 'desc')->take(20);
        }, 'dataUsages' => function($q) {
            $q->orderBy('date', 'desc')->take(30);
        }])->findOrFail($id);
        
        $plans = class_exists('\App\Models\Plan') ? \App\Models\Plan::all() : collect();
        
        return view('subscribers.view', compact('sub', 'plans'));
    }

    public function dataUsage(Request $request, $id)
    {
        $sub = \App\Models\Subscriber::find($id);
        if (!$sub) {
            return response()->json(['error' => 'Not found'], 404);
        }

        \App\Models\SubscriberDataUsage::ensureCounterTrackingReady();

        $filter = $request->query('filter', 'day');
        $query = $sub->dataUsages();

        if ($filter === 'month') {
            $usages = $query->selectRaw('DATE_FORMAT(date, "%Y-%m") as period, SUM(download_bytes) as download_bytes, SUM(upload_bytes) as upload_bytes, SUM(total_bytes) as total_bytes')
                            ->groupBy('period')
                            ->orderBy('period', 'asc')
                            ->get()
                            ->map(function($item) {
                                return [
                                    'date' => $item->period, // YYYY-MM
                                    'download_bytes' => $item->download_bytes,
                                    'upload_bytes' => $item->upload_bytes,
                                    'total_bytes' => $item->total_bytes
                                ];
                            });
            return response()->json($usages);
        } else if ($filter === 'week') {
            $usages = $query->selectRaw('YEARWEEK(date, 1) as period, MIN(date) as week_start, SUM(download_bytes) as download_bytes, SUM(upload_bytes) as upload_bytes, SUM(total_bytes) as total_bytes')
                            ->groupBy('period')
                            ->orderBy('period', 'asc')
                            ->get()
                            ->map(function($item) {
                                return [
                                    'date' => 'Week ' . date('M d', strtotime($item->week_start)),
                                    'download_bytes' => $item->download_bytes,
                                    'upload_bytes' => $item->upload_bytes,
                                    'total_bytes' => $item->total_bytes
                                ];
                            });
            return response()->json($usages);
        } else if ($filter === 'year') {
            $usages = $query->selectRaw('YEAR(date) as period, SUM(download_bytes) as download_bytes, SUM(upload_bytes) as upload_bytes, SUM(total_bytes) as total_bytes')
                            ->groupBy('period')
                            ->orderBy('period', 'asc')
                            ->get()
                            ->map(function($item) {
                                return [
                                    'date' => $item->period, // YYYY
                                    'download_bytes' => $item->download_bytes,
                                    'upload_bytes' => $item->upload_bytes,
                                    'total_bytes' => $item->total_bytes
                                ];
                            });
            return response()->json($usages);
        }

        // Default: day (last 30 days)
        $usages = $query->selectRaw('DATE(date) as period, SUM(download_bytes) as download_bytes, SUM(upload_bytes) as upload_bytes, SUM(total_bytes) as total_bytes')
                        ->where('date', '>=', now()->subDays(30))
                        ->groupBy('period')
                        ->orderBy('period', 'asc')
                        ->get()
                        ->map(function($item) {
                            return [
                                'date' => $item->period, // YYYY-MM-DD
                                'download_bytes' => $item->download_bytes,
                                'upload_bytes' => $item->upload_bytes,
                                'total_bytes' => $item->total_bytes
                            ];
                        });
        return response()->json($usages);
    }

    public function speedGraph(Request $request, $id, $type)
    {
        $sub = \App\Models\Subscriber::find($id);
        if (!$sub) abort(404);

        if (!in_array($type, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
            $type = 'daily';
        }

        if ($sub->mikrotik_id) {
            $router = \App\Models\MikrotikRouter::find($sub->mikrotik_id);
            if ($router && $router->is_active) {
                $img = app(\App\Services\MikrotikService::class)->fetchQueueGraphImage($router, $sub, $type);
                if ($img !== null) {
                    return response($img)
                        ->header('Content-Type', 'image/gif')
                        ->header('Cache-Control', 'no-cache, must-revalidate');
                }
            }
        }

        // Clean SVG fallback using recorded daily usage when MikroTik graphing is unavailable
        $usages = $sub->dataUsages()->orderBy('date', 'asc')->take(15)->get();
        $width = 700;
        $height = 220;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
        $svg .= '<rect width="100%" height="100%" fill="#0f172a" rx="8"/>';
        $svg .= '<text x="20" y="28" fill="#94a3b8" font-family="sans-serif" font-size="13" font-weight="bold">' . htmlspecialchars(ucfirst($type)) . ' Bandwidth Usage (GB) — DB History</text>';

        $count = $usages->count();
        if ($count === 0) {
            $svg .= '<text x="350" y="120" fill="#64748b" font-family="sans-serif" font-size="13" text-anchor="middle">No MikroTik or historical usage graph data available</text>';
        } else {
            $dl = $usages->map(fn($u) => round($u->download_bytes / 1073741824, 2))->values()->all();
            $ul = $usages->map(fn($u) => round($u->upload_bytes / 1073741824, 2))->values()->all();
            $labels = $usages->map(fn($u) => substr($u->date, 5))->values()->all();
            $maxVal = max(array_merge($dl, $ul, [0.1]));
            $stepX = ($width - 80) / max($count, 1);

            for ($i = 0; $i < $count; $i++) {
                $x = 50 + ($i * $stepX);
                $dlH = ($dl[$i] / $maxVal) * 120;
                $ulH = ($ul[$i] / $maxVal) * 120;
                $barW = max(4, $stepX * 0.35);
                $svg .= '<rect x="' . $x . '" y="' . (175 - $dlH) . '" width="' . $barW . '" height="' . $dlH . '" fill="#38bdf8" rx="2"/>';
                $svg .= '<rect x="' . ($x + $barW + 2) . '" y="' . (175 - $ulH) . '" width="' . $barW . '" height="' . $ulH . '" fill="#10b981" rx="2"/>';
                $svg .= '<text x="' . ($x + $barW) . '" y="196" fill="#94a3b8" font-family="sans-serif" font-size="10" text-anchor="middle">' . htmlspecialchars($labels[$i]) . '</text>';
            }
        }
        $svg .= '</svg>';

        return response($svg)
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'no-cache, must-revalidate');
    }

    public function destroy($id)
    {
        $subscriber = Subscriber::findOrFail($id);
        
        // Remove from MikroTik if applicable
        if ($subscriber->mikrotik_id) {
            try {
                $router = MikrotikRouter::find($subscriber->mikrotik_id);
                if ($router && $router->is_active) {
                    $service = new \App\Services\MikrotikService($router);
                    $service->removeSubscriber($subscriber);
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Failed to remove subscriber from MikroTik: " . $e->getMessage());
            }
        }

        $subscriber->delete();
        
        return redirect()->route('subscribers.index')->with('success', 'Subscriber deleted successfully.');
    }
}
