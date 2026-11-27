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
        if (!$sub || !$sub->mikrotik_id) abort(404);
        
        $router = \App\Models\MikrotikRouter::find($sub->mikrotik_id);
        if (!$router || !$router->is_active) abort(404);

        $username = $sub->pppoe_username ?? $sub->username;
        $queueName = rawurlencode($username);

        if (!in_array($type, ['daily', 'weekly', 'monthly', 'yearly'])) {
            $type = 'daily';
        }

        $url = "http://{$router->ip_address}/graphs/queue/{$queueName}/{$type}.gif";

        try {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            $img = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode == 200 && $img) {
                return response($img)->header('Content-Type', 'image/gif')->header('Cache-Control', 'no-cache, must-revalidate');
            }
        } catch (\Exception $e) {}

        // Fallback blank gif
        return response(base64_decode('R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw=='))->header('Content-Type', 'image/gif');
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
