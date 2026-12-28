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
    protected $signature = 'mikrotik:poll-sessions {--sync-netwatch : Force RouterOS Netwatch monitor sync}';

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
        $now = Carbon::now();
        $today = $now->toDateString();

        // 1. Immediately close lingering open sessions on Suspended/Expired/Deactivated or deleted subscribers
        $orphanClosed = SubscriberSession::whereNull('end_time')
            ->where(function ($q) {
                $q->whereDoesntHave('subscriber')
                    ->orWhereHas('subscriber', fn ($sq) => $sq->where('status', '!=', 'Active'));
            })
            ->update(['end_time' => $now, 'updated_at' => $now]);
        if ($orphanClosed > 0) {
            $this->line("Closed {$orphanClosed} orphan session(s) on non-Active subscribers.");
        }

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

        $bulkByRouter = [];
        $routerById = [];
        $defaultRouterId = $routers->first()->id;

        foreach ($routers as $router) {
            $routerById[$router->id] = $router;
            $bulkData = $mikrotikService->getTrafficBulk(
                $router->ip_address,
                $router->username,
                $router->password,
                (int) ($router->port ?: 8728),
                4
            );
            if (!empty($bulkData['success'])) {
                $bulkByRouter[$router->id] = $bulkData;
            } else {
                $this->warn("Failed to fetch data from router {$router->name}: " . ($bulkData['message'] ?? 'Unknown error'));
            }
        }

        if (empty($bulkByRouter)) {
            $this->error('Failed to fetch data from any active router.');
            return;
        }

        $subsPendingPing = [];
        $decisions = [];

        foreach ($subscribers as $sub) {
            $explicitRid = $sub->mikrotik_id ? (int) $sub->mikrotik_id : null;
            if ($explicitRid !== null && $explicitRid > 0 && !isset($bulkByRouter[$explicitRid])) {
                // Skip safely if this subscriber's assigned router timed out this cycle
                continue;
            }
            $rid = ($explicitRid && isset($bulkByRouter[$explicitRid])) ? $explicitRid : $defaultRouterId;
            $bulk = $bulkByRouter[$rid] ?? null;
            if (!$bulk) {
                continue;
            }

            $trafficData = $bulk['traffic'] ?? [];
            $onlineData = $bulk['online'] ?? [];
            $pppSessions = $bulk['ppp_sessions'] ?? [];
            $hotspotSessions = $bulk['hotspot_sessions'] ?? [];
            $arpMeta = $bulk['arp_meta'] ?? [];
            $netwatch = $bulk['netwatch'] ?? [];

            $username = trim((string) ($sub->pppoe_username ?: $sub->username));
            $staticIp = trim((string) ($sub->static_ip ?? ''));
            $publicIp = trim((string) ($sub->public_ip ?? ''));
            $targetIp = $staticIp !== '' ? $staticIp : $publicIp;

            $tr = null;
            if ($sub->mikrotik_queue && isset($trafficData[$sub->mikrotik_queue])) $tr = $trafficData[$sub->mikrotik_queue];
            elseif ($username !== '' && isset($trafficData[$username])) $tr = $trafficData[$username];
            elseif ($username !== '' && isset($trafficData['queue_' . $username])) $tr = $trafficData['queue_' . $username];
            elseif ($username !== '' && isset($trafficData['<' . $username . '>'])) $tr = $trafficData['<' . $username . '>'];
            elseif ($username !== '' && isset($trafficData['<pppoe-' . $username . '>'])) $tr = $trafficData['<pppoe-' . $username . '>'];
            elseif ($staticIp !== '' && isset($trafficData[$staticIp])) $tr = $trafficData[$staticIp];
            elseif ($publicIp !== '' && isset($trafficData[$publicIp])) $tr = $trafficData[$publicIp];

            $rx = (int) ($tr['rx'] ?? 0); // Client -> Router upload bps
            $tx = (int) ($tr['tx'] ?? 0); // Router -> Client download bps
            $curDlBytes = (int) ($tr['total_download_bytes'] ?? 0);
            $curUlBytes = (int) ($tr['total_upload_bytes'] ?? 0);

            $ulByteCacheKey = "mk_poll_ul_bytes:{$sub->id}";
            $prevUlBytes = \Illuminate\Support\Facades\Cache::get($ulByteCacheKey);
            // Ignore unsolicited downstream Netwatch ICMP / ARP / scan packets; real live CPEs transmit upload frames.
            $ulMoved = ($prevUlBytes !== null && $curUlBytes > ((int) $prevUlBytes + 64));
            \Illuminate\Support\Facades\Cache::put($ulByteCacheKey, $curUlBytes, now()->addMinutes(15));
            $cpeUploadActive = ($rx > 0 || $ulMoved);

            $ppp = ($username !== '' && isset($pppSessions[$username])) ? $pppSessions[$username] : null;
            $hs = (!$ppp && $username !== '' && isset($hotspotSessions[$username])) ? $hotspotSessions[$username] : null;
            $activeSess = $ppp ?? $hs;

            if ($activeSess) {
                $uptimeSec = max(0, (int) ($activeSess['uptime_sec'] ?? 0));
                $sessionIp = trim((string) ($activeSess['address'] ?? '')) ?: ($targetIp ?: null);
                $sessionMac = trim((string) ($activeSess['caller_id'] ?? $activeSess['mac'] ?? '')) ?: ($sub->mac_address ?: null);
                $decisions[$sub->id] = [
                    'sub' => $sub,
                    'rid' => $rid,
                    'ip' => $sessionIp,
                    'mac' => $sessionMac,
                    'online' => true,
                    'start_at' => $uptimeSec > 0 ? $now->copy()->subSeconds($uptimeSec) : $now->copy(),
                    'tr' => $tr,
                ];
                continue;
            }

            $arp = $targetIp !== '' ? ($arpMeta[$targetIp] ?? null) : null;
            $nw = $targetIp !== '' ? ($netwatch[$targetIp] ?? null) : null;
            $nwStatus = $nw['status'] ?? null;
            $nwSinceRaw = (string) ($nw['since'] ?? '');
            $nwSinceTs = $nw['since_ts'] ?? null;
            $nwCacheKey = "mk_nw_since:{$sub->id}";
            $prevNwSinceRaw = \Illuminate\Support\Facades\Cache::get($nwCacheKey);
            $nwBounced = ($nwStatus === 'up' && $nwSinceRaw !== '' && $prevNwSinceRaw !== null && $prevNwSinceRaw !== $nwSinceRaw);
            if ($nwStatus === 'up' && $nwSinceRaw !== '') {
                \Illuminate\Support\Facades\Cache::put($nwCacheKey, $nwSinceRaw, now()->addDays(7));
            }

            $isOnline = null;
            $startOverride = null;

            if ($cpeUploadActive) {
                $isOnline = true;
            } elseif ($targetIp !== '' && isset($onlineData[$targetIp])) {
                $isOnline = true;
            } elseif ($arp && !empty($arp['dynamic']) && in_array($arp['status'], ['reachable', 'delay'], true)) {
                $isOnline = true;
            } elseif ($arp && !empty($arp['dynamic']) && in_array($arp['status'], ['failed', 'incomplete'], true)) {
                $isOnline = false;
            } elseif ($nwStatus === 'up') {
                $isOnline = true;
            } elseif ($nwStatus === 'down') {
                $isOnline = false;
            } elseif ($targetIp !== '' && $arp && empty($arp['dynamic'])) {
                $subsPendingPing[$rid][$sub->id] = $targetIp;
            } else {
                $isOnline = false;
            }

            if ($isOnline === true && $nwStatus === 'up' && $nwSinceTs !== null && $nwSinceTs <= $now->timestamp) {
                if ($nwBounced || !empty($nw['since_ts'])) {
                    $startOverride = Carbon::createFromTimestamp($nwSinceTs);
                }
            }

            $decisions[$sub->id] = [
                'sub' => $sub,
                'rid' => $rid,
                'ip' => $targetIp ?: null,
                'mac' => ($arp['mac'] ?? '') ?: ($sub->mac_address ?: null),
                'online' => $isOnline,
                'start_at' => $startOverride,
                'bounced' => $nwBounced,
                'tr' => $tr,
            ];
        }

        foreach ($subsPendingPing as $rid => $ipBySub) {
            $router = $routerById[$rid] ?? null;
            if (!$router || empty($ipBySub)) {
                continue;
            }
            $pingResults = $mikrotikService->probeBatchHostReachability(
                $router->ip_address,
                $router->username,
                $router->password,
                (int) ($router->port ?: 8728),
                array_values($ipBySub)
            );
            foreach ($ipBySub as $subId => $hostIp) {
                if (isset($decisions[$subId])) {
                    $decisions[$subId]['online'] = (bool) ($pingResults[$hostIp] ?? false);
                }
            }
        }

        foreach ($decisions as $subId => $dec) {
            /** @var Subscriber $sub */
            $sub = $dec['sub'];
            $isOnline = (bool) ($dec['online'] ?? false);
            $authoritativeStart = $dec['start_at'] ?? null;
            $tr = $dec['tr'] ?? null;

            $openSessions = SubscriberSession::where('subscriber_id', $sub->id)
                ->whereNull('end_time')
                ->orderByDesc('start_time')
                ->get();
            $openSession = $openSessions->first();

            if ($openSessions->count() > 1) {
                foreach ($openSessions->slice(1) as $dup) {
                    $dup->end_time = $now;
                    $dup->save();
                }
            }

            if ($isOnline) {
                $newStart = $authoritativeStart instanceof Carbon ? $authoritativeStart : $now->copy();
                if (!$openSession) {
                    SubscriberSession::create([
                        'subscriber_id' => $sub->id,
                        'start_time' => $newStart,
                        'ip_address' => $dec['ip'],
                        'mac_address' => $dec['mac'],
                    ]);
                } elseif (($dec['bounced'] ?? false) || $authoritativeStart instanceof Carbon) {
                    $openStart = Carbon::parse($openSession->start_time);
                    $splitAt = $authoritativeStart instanceof Carbon && $authoritativeStart->gt($openStart) && $authoritativeStart->lte($now)
                        ? $authoritativeStart
                        : $now->copy();
                    if (!empty($dec['bounced']) || $splitAt->gt($openStart->copy()->addSeconds(25))) {
                        $closeAt = $openSession->updated_at && Carbon::parse($openSession->updated_at)->lt($splitAt)
                            ? Carbon::parse($openSession->updated_at)
                            : $splitAt->copy()->subSecond();
                        if ($closeAt->lt($openStart)) {
                            $closeAt = $openStart->copy()->addSecond();
                        }
                        $openSession->end_time = $closeAt;
                        $openSession->save();

                        SubscriberSession::create([
                            'subscriber_id' => $sub->id,
                            'start_time' => $splitAt,
                            'ip_address' => $dec['ip'],
                            'mac_address' => $dec['mac'],
                        ]);
                    }
                }
            } else {
                if ($openSession) {
                    $openSession->end_time = $now;
                    $openSession->save();
                }
            }

            if ($tr && isset($tr['total_download_bytes']) && isset($tr['total_upload_bytes'])) {
                SubscriberDataUsage::recordRouterCounter(
                    $sub->id,
                    $today,
                    (int) $tr['total_download_bytes'],
                    (int) $tr['total_upload_bytes']
                );
            }
        }

        if (!app()->runningUnitTests()) {
            $appUrl = rtrim((string) config('app.url', 'https://user.absnet.in'), '/');
            if ($appUrl === '' || str_contains($appUrl, 'localhost') || str_contains($appUrl, '127.0.0.1')) {
                $appUrl = 'https://user.absnet.in';
            }
            $hookSecret = \App\Http\Controllers\Api\MikrotikWebhookController::getOrCreateSecret();
            foreach ($bulkByRouter as $rid => $_) {
                $router = $routerById[$rid] ?? null;
                if (!$router || empty($router->ip_address)) {
                    continue;
                }
                $syncCacheKey = "mk_nw_synced:{$rid}";
                if ($this->option('sync-netwatch') || !\Illuminate\Support\Facades\Cache::has($syncCacheKey)) {
                    $staticSubsForRouter = $subscribers->filter(function ($s) use ($rid, $defaultRouterId) {
                        $sRid = $s->mikrotik_id ? (int) $s->mikrotik_id : $defaultRouterId;
                        $ct = strtolower((string) ($s->connection_type ?? 'static'));
                        return $sRid === (int) $rid && $ct !== 'pppoe' && (!empty($s->static_ip) || !empty($s->public_ip));
                    });
                    $mikrotikService->syncSubscriberNetwatch($router, $staticSubsForRouter, $appUrl, $hookSecret);
                    \Illuminate\Support\Facades\Cache::put($syncCacheKey, 1, now()->addMinutes(5));
                }
            }

            try {
                \App\Models\Setting::updateOrCreate(
                    ['group' => 'cron_jobs', 'key' => 'mikrotik_poll-sessions_last_run'],
                    ['value' => $now->toDateTimeString()]
                );
            } catch (\Throwable $e) {}
        }

        $this->info('Polling completed.');
    }
}
