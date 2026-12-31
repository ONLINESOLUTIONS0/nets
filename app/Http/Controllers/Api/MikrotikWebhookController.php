<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\SubscriberSession;
use App\Services\MikrotikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MikrotikWebhookController extends Controller
{
    public static function getOrCreateSecret(): string
    {
        $val = (string) (Setting::where('group', 'mikrotik')->where('key', 'webhook_secret')->value('value') ?? '');
        if (strlen($val) >= 16) {
            return $val;
        }
        $secret = Str::random(32);
        Setting::updateOrCreate(
            ['group' => 'mikrotik', 'key' => 'webhook_secret'],
            ['value' => $secret]
        );
        return $secret;
    }

    public function sessionHook(Request $request): JsonResponse
    {
        $secret = self::getOrCreateSecret();
        $provided = (string) ($request->input('token') ?: $request->header('X-Mikrotik-Token', ''));
        if ($secret === '' || !hash_equals($secret, $provided)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized hook'], 401);
        }

        $subId = (int) $request->input('sub', 0);
        $state = strtolower(trim((string) $request->input('state', '')));
        $ip = trim((string) $request->input('ip', ''));

        if ($subId <= 0 || !in_array($state, ['up', 'down'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid event parameters'], 422);
        }

        $sub = Subscriber::find($subId);
        if (!$sub) {
            return response()->json(['status' => 'error', 'message' => 'Subscriber not found'], 404);
        }

        $now = now();
        $nowFloat = (float) $now->format('U.u');
        $resolvedIp = $ip !== '' ? $ip : ($sub->static_ip ?: $sub->public_ip ?: null);
        SubscriberSession::ensureUsageTrackingReady();

        $handle = function () use ($sub, $state, $now, $nowFloat, $resolvedIp) {
            if ($state === 'down') {
                $openRows = SubscriberSession::where('subscriber_id', $sub->id)
                    ->whereNull('end_time')
                    ->orderByDesc('start_time')
                    ->get();

                $liveSpeed = null;
                $snapUlBytes = null;
                if ($openRows->isNotEmpty()) {
                    // Guard against routers with WAN ICMP disabled while actively transferring real traffic (>= 4 kbps + live ARP)
                    if ($sub->status === 'Active') {
                        try {
                            $liveSpeed = app(MikrotikService::class)->getSubscriberLiveSpeed($sub);
                            if (($liveSpeed['current_upload_bps'] ?? 0) >= 4096 && empty($liveSpeed['arp_l2_dead'])) {
                                return response()->json([
                                    'status' => 'ignored',
                                    'reason' => 'active_traffic_present',
                                ]);
                            }
                        } catch (\Throwable $e) {
                            // Proceed to close on Netwatch down when check fails cleanly
                        }
                    }
                    $finalDl = $liveSpeed ? (int) ($liveSpeed['session_download_bytes'] ?? 0) : 0;
                    $finalUl = $liveSpeed ? (int) ($liveSpeed['session_upload_bytes'] ?? 0) : 0;
                    $finalPerSess = $liveSpeed && !empty($liveSpeed['per_session_counter']);
                    $finalSource = ($liveSpeed && !empty($liveSpeed['counter_source'])) ? (string) $liveSpeed['counter_source'] : null;
                    $maxPlanMbps = \App\Models\SubscriberDataUsage::subscriberPlanMaxMbps($sub);

                    foreach ($openRows as $idx => $open) {
                        if ($idx === 0 && $liveSpeed && ($finalDl > 0 || $finalUl > 0) && ($finalPerSess || $open->last_counter_dl !== null)) {
                            SubscriberSession::recordSessionCounter($open, $finalDl, $finalUl, $finalPerSess, false, null, null, $finalSource, $maxPlanMbps);
                        }
                        if ($idx === 0 && !$finalPerSess && $open->last_counter_ul !== null) {
                            $snapUlBytes = (int) $open->last_counter_ul;
                        }
                        $openStart = $open->start_time ? \Carbon\Carbon::parse($open->start_time) : $now;
                        $open->end_time = $now->gte($openStart) ? $now : $openStart;
                        $open->save();
                    }
                }

                if ($snapUlBytes !== null) {
                    Cache::put("mk_poll_ul_bytes:{$sub->id}", ['bytes' => $snapUlBytes, 'ts' => $nowFloat], now()->addMinutes(15));
                }
                Cache::forget("mk_poll_miss:{$sub->id}");
                Cache::forget("mk_sub_ping:{$sub->id}");
                Cache::forget("mk_ul_active:{$sub->id}");
                Cache::put("mk_hook_state:{$sub->id}", ['online' => false, 'ts' => $nowFloat], now()->addMinutes(15));
                return response()->json(['status' => 'ok', 'event' => 'session_closed', 'subscriber_id' => $sub->id]);
            }

            // state === 'up'
            if ($sub->status !== 'Active') {
                return response()->json(['status' => 'ignored', 'reason' => 'subscriber_not_active']);
            }

            $hookState = Cache::get("mk_hook_state:{$sub->id}");
            $open = SubscriberSession::where('subscriber_id', $sub->id)
                ->whereNull('end_time')
                ->orderByDesc('start_time')
                ->first();

            $newBaseline = (strtolower((string) ($sub->connection_type ?? 'static')) !== 'pppoe')
                ? SubscriberSession::latestBaselineForSubscriber($sub->id, 600)
                : null;

            if ($open) {
                $openStart = $open->start_time ? \Carbon\Carbon::parse($open->start_time) : null;
                $lastSeenAt = $open->updated_at ? \Carbon\Carbon::parse($open->updated_at) : $openStart;
                $hadOfflineHook = is_array($hookState) && array_key_exists('online', $hookState) && $hookState['online'] === false;
                // Only split an existing open session if a missed-down gap happened (>90s stale or prior offline hook),
                // never on duplicate dual-router webhooks or Netwatch sync on-up triggers.
                $staleMissedDown = $openStart
                    && $openStart->lt($now->copy()->subSeconds(20))
                    && ($hadOfflineHook || ($lastSeenAt && $lastSeenAt->lt($now->copy()->subSeconds(90))));

                if ($staleMissedDown) {
                    $closeAt = ($lastSeenAt && $lastSeenAt->lt($now->copy()->subSeconds(10)) && $lastSeenAt->gte($openStart))
                        ? $lastSeenAt
                        : $now->copy()->subSecond();
                    if ($closeAt->lt($openStart)) {
                        $closeAt = $openStart->copy();
                    }
                    $open->end_time = $closeAt;
                    $open->save();

                    $created = SubscriberSession::create([
                        'subscriber_id' => $sub->id,
                        'start_time' => $now,
                        'ip_address' => $resolvedIp,
                        'mac_address' => $sub->mac_address ?: null,
                        'last_counter_dl' => $newBaseline['dl'] ?? null,
                        'last_counter_ul' => $newBaseline['ul'] ?? null,
                    ]);
                    if ($newBaseline !== null && ($sduSrc = Cache::get("cnt_src:sdu:{$sub->id}"))) {
                        Cache::put("cnt_src:ss:{$created->id}", $sduSrc, now()->addHours(24));
                        Cache::put("cnt_hw:ss:{$created->id}", ['dl' => $newBaseline['dl'], 'ul' => $newBaseline['ul']], now()->addHours(24));
                    }
                } else {
                    $open->touch();
                }
            } else {
                $created = SubscriberSession::create([
                    'subscriber_id' => $sub->id,
                    'start_time' => $now,
                    'ip_address' => $resolvedIp,
                    'mac_address' => $sub->mac_address ?: null,
                    'last_counter_dl' => $newBaseline['dl'] ?? null,
                    'last_counter_ul' => $newBaseline['ul'] ?? null,
                ]);
                if ($newBaseline !== null && ($sduSrc = Cache::get("cnt_src:sdu:{$sub->id}"))) {
                    Cache::put("cnt_src:ss:{$created->id}", $sduSrc, now()->addHours(24));
                    Cache::put("cnt_hw:ss:{$created->id}", ['dl' => $newBaseline['dl'], 'ul' => $newBaseline['ul']], now()->addHours(24));
                }
            }

            Cache::forget("mk_poll_miss:{$sub->id}");
            Cache::forget("mk_sub_ping:{$sub->id}");
            Cache::put("mk_hook_state:{$sub->id}", ['online' => true, 'ts' => $nowFloat], now()->addMinutes(15));
            return response()->json(['status' => 'ok', 'event' => 'session_started', 'subscriber_id' => $sub->id]);
        };

        try {
            return Cache::lock("mk_hook_lock:{$sub->id}", 3)->block(2, $handle);
        } catch (\Throwable $e) {
            return $handle();
        }
    }
}
