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

        $subscribers = Subscriber::with('plan')->where('status', 'Active')->get();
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

        $openSessionsBySub = SubscriberSession::whereNull('end_time')
            ->orderByDesc('start_time')
            ->get()
            ->keyBy('subscriber_id');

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

            $tr = MikrotikService::resolveSubscriberTrafficEntry($sub, $trafficData);

            $rx = (int) ($tr['rx'] ?? 0); // Client -> Router upload bps
            $tx = (int) ($tr['tx'] ?? 0); // Router -> Client download bps
            $curDlBytes = (int) ($tr['total_download_bytes'] ?? 0);
            $curUlBytes = (int) ($tr['total_upload_bytes'] ?? 0);

            $nowTs = (float) $now->format('U.u');
            $ulByteCacheKey = "mk_poll_ul_bytes:{$sub->id}";
            $prevUlSnap = \Illuminate\Support\Facades\Cache::get($ulByteCacheKey);
            $prevUlBytes = is_array($prevUlSnap) ? (isset($prevUlSnap['bytes']) ? (int) $prevUlSnap['bytes'] : null) : (is_numeric($prevUlSnap) ? (int) $prevUlSnap : null);
            $prevUlTs = is_array($prevUlSnap) ? (float) ($prevUlSnap['ts'] ?? 0) : 0.0;
            \Illuminate\Support\Facades\Cache::put($ulByteCacheKey, ['bytes' => $curUlBytes, 'ts' => $nowTs], now()->addMinutes(15));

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
                    'is_pppoe_or_hs' => true,
                    'nw_down_ts' => null,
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

            $openSubSession = $openSessionsBySub->get($sub->id);
            $openStartTs = ($openSubSession && !empty($openSubSession->start_time))
                ? strtotime((string) $openSubSession->start_time)
                : null;
            $hookState = \Illuminate\Support\Facades\Cache::get("mk_hook_state:{$sub->id}");
            $hookOffline = is_array($hookState)
                && array_key_exists('online', $hookState)
                && $hookState['online'] === false
                && !($nwStatus === 'up' && $nwSinceTs !== null && $nwSinceTs > ((float) ($hookState['ts'] ?? 0) + 1));
            $nwRecentOrClosedDown = ($nwStatus === 'down')
                && (!$openSubSession || $nwSinceTs === null || $openStartTs === null || $nwSinceTs > $openStartTs);
            $arpL2Dead = is_array($arp)
                && !empty($arp['dynamic'])
                && (empty($arp['complete']) || in_array(strtolower((string) ($arp['status'] ?? '')), ['failed', 'incomplete'], true));
            $arpReachableDynamic = ($arp && !empty($arp['dynamic']) && in_array($arp['status'], ['reachable', 'delay', ''], true));

            $downBoundaryTs = max(
                $hookOffline ? (float) ($hookState['ts'] ?? 0) : 0.0,
                ($nwRecentOrClosedDown && $nwSinceTs !== null) ? (float) $nwSinceTs : 0.0
            );
            $cpeUploadActive = MikrotikService::hasGenuineStaticCpeUpload(
                $arp,
                $nwStatus,
                $rx,
                $prevUlBytes,
                $curUlBytes,
                $prevUlTs,
                $downBoundaryTs,
                $nowTs
            );

            $isOnline = null;
            $startOverride = null;

            if ($cpeUploadActive) {
                $isOnline = true;
            } elseif ($hookOffline || $nwRecentOrClosedDown) {
                // Explicit offline webhook or post-session/closed-session Netwatch 'down' MUST NOT be
                // overridden by un-expired RouterOS dynamic ARP entries while CPE upload is zero.
                $isOnline = false;
            } elseif ($targetIp !== '' && isset($onlineData[$targetIp])) {
                $isOnline = true;
            } elseif ($arpReachableDynamic) {
                $isOnline = true;
            } elseif ($arp && !empty($arp['dynamic']) && in_array($arp['status'], ['failed', 'incomplete', 'stale', 'probe'], true)) {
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
                'is_pppoe_or_hs' => false,
                'hook_offline' => $hookOffline,
                'arp_l2_dead' => $arpL2Dead,
                'closed_by_nw' => $nwRecentOrClosedDown,
                'nw_down_ts' => ($nwStatus === 'down' && $nwSinceTs !== null) ? (int) $nwSinceTs : null,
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

        // Capture wall time AFTER router polling completes so start/end times stay synced with created_at/updated_at
        $pollCompletedAt = Carbon::now();
        self::applySessionDecisions($decisions, $pollCompletedAt, $today);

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

    /**
     * Persist session transitions cleanly: only split an already-open session on a real bounce
     * or strictly newer authoritative reconnect time, never from stale Netwatch history.
     */
    public static function applySessionDecisions(array $decisions, Carbon $pollAt, ?string $today = null): void
    {
        SubscriberSession::ensureUsageTrackingReady();
        $todayStr = $today ?: $pollAt->toDateString();

        foreach ($decisions as $subId => $dec) {
            /** @var Subscriber $sub */
            $sub = $dec['sub'];
            $isOnline = (bool) ($dec['online'] ?? false);
            $authoritativeStart = $dec['start_at'] ?? null;
            $tr = $dec['tr'] ?? null;
            $counterSource = ($tr && !empty($tr['counter_source'])) ? (string) $tr['counter_source'] : null;
            $maxPlanMbps = SubscriberDataUsage::subscriberPlanMaxMbps($sub);

            $openSessions = SubscriberSession::where('subscriber_id', $sub->id)
                ->whereNull('end_time')
                ->orderByDesc('start_time')
                ->get();
            $openSession = $openSessions->first();

            if ($openSessions->count() > 1) {
                foreach ($openSessions->slice(1) as $dup) {
                    $dupStart = Carbon::parse($dup->start_time);
                    $dup->end_time = $pollAt->gte($dupStart) ? $pollAt : $dupStart;
                    $dup->save();
                }
            }

            if ($isOnline) {
                \Illuminate\Support\Facades\Cache::forget("mk_poll_miss:{$sub->id}");
                if (!$openSession) {
                    $newStart = $authoritativeStart instanceof Carbon && $authoritativeStart->lte($pollAt)
                        ? $authoritativeStart->copy()
                        : $pollAt->copy();

                    $lastEnded = SubscriberSession::where('subscriber_id', $sub->id)
                        ->whereNotNull('end_time')
                        ->max('end_time');
                    if ($lastEnded) {
                        $lastEndC = Carbon::parse($lastEnded);
                        if ($newStart->lte($lastEndC)) {
                            // Only clamp to lastEnd + 1s for minor <=5s clock skew; older authoritative history must not bridge offline gaps
                            if ($lastEndC->diffInSeconds($newStart, false) >= -5) {
                                $newStart = $pollAt->gte($lastEndC) ? $lastEndC->copy()->addSecond() : $lastEndC->copy();
                                if ($newStart->gt($pollAt)) {
                                    $newStart = $pollAt->copy();
                                }
                            } else {
                                $newStart = $pollAt->copy();
                            }
                        }
                    }

                    $createdSess = SubscriberSession::create([
                        'subscriber_id' => $sub->id,
                        'start_time' => $newStart,
                        'ip_address' => $dec['ip'] ?? null,
                        'mac_address' => $dec['mac'] ?? null,
                    ]);
                    if ($tr && isset($tr['total_download_bytes'], $tr['total_upload_bytes'])) {
                        $isPerSess = !empty($tr['per_session_counter']);
                        $baseline = !$isPerSess ? SubscriberSession::latestBaselineForSubscriber($sub->id, 600) : null;
                        SubscriberSession::recordSessionCounter(
                            $createdSess,
                            (int) $tr['total_download_bytes'],
                            (int) $tr['total_upload_bytes'],
                            $isPerSess,
                            true,
                            $baseline['dl'] ?? null,
                            $baseline['ul'] ?? null,
                            $counterSource,
                            $maxPlanMbps
                        );
                    }
                } else {
                    $openStart = Carbon::parse($openSession->start_time);
                    $validNewStart = ($authoritativeStart instanceof Carbon
                        && $authoritativeStart->gt($openStart->copy()->addSeconds(25))
                        && $authoritativeStart->lte($pollAt))
                        ? $authoritativeStart->copy()
                        : null;
                    $shouldSplitOnBounce = !empty($dec['bounced'])
                        && ($validNewStart !== null || ($authoritativeStart === null && $pollAt->gt($openStart->copy()->addSeconds(25))));

                    if ($validNewStart !== null || $shouldSplitOnBounce) {
                        $splitAt = $validNewStart ?? $pollAt->copy();
                        $closeAt = $openSession->updated_at && Carbon::parse($openSession->updated_at)->lt($splitAt)
                            ? Carbon::parse($openSession->updated_at)
                            : $splitAt->copy()->subSecond();
                        if ($closeAt->lt($openStart)) {
                            $closeAt = $openStart->copy()->addSecond();
                        }
                        $openSession->end_time = $closeAt;
                        $openSession->save();

                        $splitSess = SubscriberSession::create([
                            'subscriber_id' => $sub->id,
                            'start_time' => $splitAt,
                            'ip_address' => $dec['ip'] ?? null,
                            'mac_address' => $dec['mac'] ?? null,
                        ]);
                        if ($tr && isset($tr['total_download_bytes'], $tr['total_upload_bytes'])) {
                            SubscriberSession::recordSessionCounter(
                                $splitSess,
                                (int) $tr['total_download_bytes'],
                                (int) $tr['total_upload_bytes'],
                                !empty($tr['per_session_counter']),
                                true,
                                null,
                                null,
                                $counterSource,
                                $maxPlanMbps
                            );
                        }
                    } else {
                        // Refresh continuous session heartbeat and accumulate session bytes
                        if ($tr && isset($tr['total_download_bytes'], $tr['total_upload_bytes'])) {
                            $isPerSess = !empty($tr['per_session_counter']);
                            $baseline = (!$isPerSess && $openSession->last_counter_dl === null)
                                ? SubscriberSession::latestBaselineForSubscriber($sub->id, 600)
                                : null;
                            SubscriberSession::recordSessionCounter(
                                $openSession,
                                (int) $tr['total_download_bytes'],
                                (int) $tr['total_upload_bytes'],
                                $isPerSess,
                                true,
                                $baseline['dl'] ?? null,
                                $baseline['ul'] ?? null,
                                $counterSource,
                                $maxPlanMbps
                            );
                        } else {
                            $openSession->touch();
                        }
                    }
                }
            } elseif ($openSession) {
                $openStart = Carbon::parse($openSession->start_time);
                $authoritativeOffline = !empty($dec['is_pppoe_or_hs'])
                    || ($sub->status !== 'Active')
                    || !empty($dec['hook_offline'])
                    || !empty($dec['arp_l2_dead'])
                    || !empty($dec['closed_by_nw'])
                    || (!empty($dec['nw_down_ts']) && (int) $dec['nw_down_ts'] > $openStart->timestamp);

                $missKey = "mk_poll_miss:{$sub->id}";
                if (!$authoritativeOffline) {
                    $missCount = (int) \Illuminate\Support\Facades\Cache::get($missKey, 0) + 1;
                    \Illuminate\Support\Facades\Cache::put($missKey, $missCount, now()->addMinutes(5));
                    if ($missCount < 2) {
                        // Debounce single missed ARP/ping poll so active sessions don't split for 1 minute
                        goto record_usage_only;
                    }
                }
                \Illuminate\Support\Facades\Cache::forget($missKey);

                if ($tr && isset($tr['total_download_bytes'], $tr['total_upload_bytes'])) {
                    $isPerSess = !empty($tr['per_session_counter']);
                    if ($isPerSess || $openSession->last_counter_dl !== null) {
                        SubscriberSession::recordSessionCounter(
                            $openSession,
                            (int) $tr['total_download_bytes'],
                            (int) $tr['total_upload_bytes'],
                            $isPerSess,
                            false,
                            null,
                            null,
                            $counterSource,
                            $maxPlanMbps
                        );
                    }
                }

                $closeAt = $pollAt;
                if (!empty($dec['nw_down_ts'])) {
                    $nwDownC = Carbon::createFromTimestamp((int) $dec['nw_down_ts']);
                    if ($nwDownC->gte($openStart) && $nwDownC->lte($pollAt)) {
                        $closeAt = $nwDownC;
                    }
                }
                $openSession->end_time = $closeAt->gte($openStart) ? $closeAt : $openStart;
                $openSession->save();
            }

            record_usage_only:
            if ($tr && isset($tr['total_download_bytes']) && isset($tr['total_upload_bytes'])) {
                SubscriberDataUsage::recordRouterCounter(
                    $sub->id,
                    $todayStr,
                    (int) $tr['total_download_bytes'],
                    (int) $tr['total_upload_bytes'],
                    0,
                    $counterSource,
                    $maxPlanMbps
                );
            }
        }
    }

    /**
     * Repair consecutive short cron-split session fragments into single continuous sessions.
     */
    public static function mergeBogusSplitSessions(?Carbon $since = null): int
    {
        $cutoff = $since ? $since->copy() : Carbon::parse('2026-12-28 00:00:00');
        $affectedSubs = SubscriberSession::where('start_time', '>=', $cutoff)
            ->distinct()
            ->pluck('subscriber_id');

        $deletedTotal = 0;

        foreach ($affectedSubs as $subId) {
            $rows = SubscriberSession::where('subscriber_id', $subId)
                ->where('start_time', '>=', $cutoff)
                ->orderBy('start_time')
                ->orderBy('id')
                ->get()
                ->values();

            if ($rows->count() < 2) {
                continue;
            }

            $prev = $rows->first();
            $tailStart = Carbon::parse($prev->start_time);
            $tailEnd = $prev->end_time ? Carbon::parse($prev->end_time) : null;
            $tailCreated = Carbon::parse($prev->created_at);

            for ($i = 1; $i < $rows->count(); $i++) {
                $cur = $rows[$i];
                if ($tailEnd === null) {
                    $prev = $cur;
                    $tailStart = Carbon::parse($prev->start_time);
                    $tailEnd = $prev->end_time ? Carbon::parse($prev->end_time) : null;
                    $tailCreated = Carbon::parse($prev->created_at);
                    continue;
                }

                $tailDur = abs($tailStart->diffInSeconds($tailEnd, false));
                $curStart = Carbon::parse($cur->start_time);
                $startGap = $tailStart->diffInSeconds($curStart, false);
                $endToStartGap = $tailEnd->diffInSeconds($curStart, false);

                $sameIp = empty($prev->ip_address) || empty($cur->ip_address) || $prev->ip_address === $cur->ip_address;
                $looksLikeCronFragment = $tailDur <= 45
                    && abs($tailCreated->diffInSeconds($tailEnd, false)) <= 15
                    && $startGap >= 0
                    && $startGap <= 150;
                $singlePollGap = ($endToStartGap >= -5 && $endToStartGap <= 75);

                if ($sameIp && ($looksLikeCronFragment || $singlePollGap)) {
                    $prev->end_time = $cur->end_time;
                    $prev->download_bytes = (int) ($prev->download_bytes ?? 0) + (int) ($cur->download_bytes ?? 0);
                    $prev->upload_bytes = (int) ($prev->upload_bytes ?? 0) + (int) ($cur->upload_bytes ?? 0);
                    $prev->total_bytes = $prev->download_bytes + $prev->upload_bytes;
                    if ($cur->last_counter_dl !== null) {
                        $prev->last_counter_dl = $cur->last_counter_dl;
                    }
                    if ($cur->last_counter_ul !== null) {
                        $prev->last_counter_ul = $cur->last_counter_ul;
                    }
                    if (!empty($cur->mac_address) && empty($prev->mac_address)) {
                        $prev->mac_address = $cur->mac_address;
                    }
                    $prev->save();

                    $tailStart = $curStart;
                    $tailEnd = $cur->end_time ? Carbon::parse($cur->end_time) : null;
                    $tailCreated = Carbon::parse($cur->created_at);

                    $cur->delete();
                    $deletedTotal++;
                } else {
                    $prev = $cur;
                    $tailStart = Carbon::parse($prev->start_time);
                    $tailEnd = $prev->end_time ? Carbon::parse($prev->end_time) : null;
                    $tailCreated = Carbon::parse($prev->created_at);
                }
            }
        }

        return $deletedTotal;
    }
}
