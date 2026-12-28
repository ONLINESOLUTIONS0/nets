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
        $resolvedIp = $ip !== '' ? $ip : ($sub->static_ip ?: $sub->public_ip ?: null);

        if ($state === 'down') {
            $open = SubscriberSession::where('subscriber_id', $sub->id)
                ->whereNull('end_time')
                ->orderByDesc('start_time')
                ->first();

            if ($open) {
                // Guard against routers with WAN ICMP disabled while actively transferring traffic
                if ($sub->status === 'Active') {
                    try {
                        $speed = app(MikrotikService::class)->getSubscriberLiveSpeed($sub);
                        if (($speed['current_upload_bps'] ?? 0) > 0) {
                            return response()->json([
                                'status' => 'ignored',
                                'reason' => 'active_traffic_present',
                            ]);
                        }
                    } catch (\Throwable $e) {
                        // Proceed to close on Netwatch down when check fails cleanly
                    }
                }
                $open->end_time = $now;
                $open->save();
            }

            Cache::forget("mk_sub_ping:{$sub->id}");
            Cache::forget("mk_ul_active:{$sub->id}");
            Cache::put("mk_hook_state:{$sub->id}", ['online' => false, 'ts' => microtime(true)], now()->addMinutes(5));
            return response()->json(['status' => 'ok', 'event' => 'session_closed', 'subscriber_id' => $sub->id]);
        }

        // state === 'up'
        if ($sub->status !== 'Active') {
            return response()->json(['status' => 'ignored', 'reason' => 'subscriber_not_active']);
        }

        $open = SubscriberSession::where('subscriber_id', $sub->id)
            ->whereNull('end_time')
            ->first();

        if ($open) {
            // If an existing open session already existed from earlier, close it right before the new UP event
            if ($open->start_time && \Carbon\Carbon::parse($open->start_time)->lt($now->copy()->subSeconds(10))) {
                $open->end_time = $now->copy()->subSecond();
                $open->save();
                SubscriberSession::create([
                    'subscriber_id' => $sub->id,
                    'start_time' => $now,
                    'ip_address' => $resolvedIp,
                    'mac_address' => $sub->mac_address ?: null,
                ]);
            }
        } else {
            SubscriberSession::create([
                'subscriber_id' => $sub->id,
                'start_time' => $now,
                'ip_address' => $resolvedIp,
                'mac_address' => $sub->mac_address ?: null,
            ]);
        }

        Cache::forget("mk_sub_ping:{$sub->id}");
        Cache::put("mk_hook_state:{$sub->id}", ['online' => true, 'ts' => microtime(true)], now()->addMinutes(5));
        return response()->json(['status' => 'ok', 'event' => 'session_started', 'subscriber_id' => $sub->id]);
    }
}
