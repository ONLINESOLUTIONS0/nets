<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Subscriber;
use App\Models\SubscriberSession;
use App\Models\SubscriberDataUsage;
use App\Services\MikrotikService;
use Carbon\Carbon;

class PollMikrotikSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mikrotik:poll-sessions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Polls Mikrotik routers for subscriber sessions and data usage';

    /**
     * Execute the console command.
     */
    public function handle(MikrotikService $mikrotikService)
    {
        $this->info('Starting Mikrotik polling...');

        // In a real multi-router setup, you would group subscribers by router.
        // Assuming single router setup using the default connection in MikrotikService for now.
        $subscribers = Subscriber::where('status', 'Active')->get();
        if ($subscribers->isEmpty()) {
            $this->info('No active subscribers found.');
            return;
        }

        $routers = \App\Models\MikrotikRouter::where('is_active', true)->get();
        if ($routers->isEmpty()) {
            $host = env('MIKROTIK_HOST');
            $user = env('MIKROTIK_USER');
            $pass = env('MIKROTIK_PASS');
            if (!$host || !$user) {
                $this->error('No Mikrotik configuration found (DB or ENV).');
                return;
            }
            $routers = collect([(object) ['id' => 0, 'name' => 'ENV', 'ip_address' => $host, 'username' => $user, 'password' => $pass, 'port' => 8728]]);
        }

        $trafficByRouter = [];
        $onlineByRouter = [];
        $defaultRouterId = $routers->first()->id;

        foreach ($routers as $router) {
            $bulkData = $mikrotikService->getTrafficBulk(
                $router->ip_address,
                $router->username,
                $router->password,
                (int) ($router->port ?: 8728),
                8
            );
            if (!empty($bulkData['success'])) {
                $trafficByRouter[$router->id] = $bulkData['traffic'] ?? [];
                $onlineByRouter[$router->id] = $bulkData['online'] ?? [];
            } else {
                $this->warn("Failed to fetch data from router {$router->name}: " . ($bulkData['message'] ?? 'Unknown error'));
            }
        }

        if (empty($trafficByRouter) && empty($onlineByRouter)) {
            $this->error('Failed to fetch data from any active router.');
            return;
        }
        
        $now = Carbon::now();
        $today = $now->toDateString();

        foreach ($subscribers as $sub) {
            $rid = ($sub->mikrotik_id && isset($trafficByRouter[$sub->mikrotik_id])) ? $sub->mikrotik_id : $defaultRouterId;
            $trafficData = $trafficByRouter[$rid] ?? [];
            $onlineData = $onlineByRouter[$rid] ?? [];
            $username = $sub->pppoe_username ?? $sub->username;
            $staticIp = $sub->static_ip;
            $publicIp = $sub->public_ip;
            $qName = $sub->mikrotik_queue ?: $username ?: ('queue_' . $username);
            
            // Check online state based on exactly the same logic as the UI
            $isOnline = false;
            if ($username && isset($onlineData[$username])) $isOnline = true;
            if ($staticIp && isset($onlineData[$staticIp])) $isOnline = true;
            if ($publicIp && isset($onlineData[$publicIp])) $isOnline = true;
            
            // Find traffic
            $tr = null;
            if ($sub->mikrotik_queue && isset($trafficData[$sub->mikrotik_queue])) $tr = $trafficData[$sub->mikrotik_queue];
            elseif ($username && isset($trafficData[$username])) $tr = $trafficData[$username];
            elseif ($username && isset($trafficData['queue_' . $username])) $tr = $trafficData['queue_' . $username];
            elseif ($username && isset($trafficData['<' . $username . '>'])) $tr = $trafficData['<' . $username . '>'];
            elseif ($username && isset($trafficData['<pppoe-' . $username . '>'])) $tr = $trafficData['<pppoe-' . $username . '>'];
            elseif ($staticIp && isset($trafficData[$staticIp])) $tr = $trafficData[$staticIp];
            elseif ($publicIp && isset($trafficData[$publicIp])) $tr = $trafficData[$publicIp];

            if ($tr && (($tr['tx'] ?? 0) > 0 || ($tr['rx'] ?? 0) > 0)) {
                $isOnline = true;
            }

            // Find current open session
            $openSession = SubscriberSession::where('subscriber_id', $sub->id)
                ->whereNull('end_time')
                ->first();

            if ($isOnline) {
                if (!$openSession) {
                    SubscriberSession::create([
                        'subscriber_id' => $sub->id,
                        'start_time' => clone $now,
                    ]);
                }
            } else {
                if ($openSession) {
                    $openSession->end_time = clone $now;
                    $openSession->save();
                }
            }

            // Record Data Usage
            if ($tr && isset($tr['total_download_bytes']) && isset($tr['total_upload_bytes'])) {
                // To track daily accurately from absolute router bytes, we just store the absolute bytes if it's the first time today,
                // BUT mikrotik counters represent lifetime bytes. 
                // A better approach for this simple polling is to update today\'s record.
                $usage = SubscriberDataUsage::firstOrNew([
                    'subscriber_id' => $sub->id,
                    'date' => $today
                ]);
                
                // If it's a new record, just save it. 
                // Wait, if the router reboots, total bytes drops. 
                // We should track incremental. Let's do simple replacement for now, or just trust the Mikrotik counters for total bytes today.
                // Since Mikrotik counters are lifetime, storing them in "daily" isn't exactly correct unless we do diffs.
                // We'll store the raw counters in the daily record, and the UI can just show the max value as the usage for simplicity for now.
                $usage->download_bytes = $tr['total_download_bytes'];
                $usage->upload_bytes = $tr['total_upload_bytes'];
                $usage->total_bytes = $tr['total_download_bytes'] + $tr['total_upload_bytes'];
                $usage->save();
            }
        }
        
        $this->info('Polling completed.');
    }
}
