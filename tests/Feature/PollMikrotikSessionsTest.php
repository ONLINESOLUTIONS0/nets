<?php

namespace Tests\Feature;

use App\Console\Commands\PollMikrotikSessions;
use App\Http\Controllers\Api\MikrotikWebhookController;
use App\Models\MikrotikRouter;
use App\Models\Subscriber;
use App\Models\SubscriberSession;
use App\Models\User;
use App\Services\MikrotikService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PollMikrotikSessionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);
        foreach ($files as $file) {
            $base = basename($file);
            if (in_array($base, [
                '2026_07_25_161500_change_payment_method_in_payments_table.php',
                '2026_12_28_060000_add_performance_indexes_to_core_tables.php',
            ], true)) {
                continue;
            }
            $migration = require $file;
            if (is_object($migration) && method_exists($migration, 'up')) {
                $migration->up();
            }
        }
    }

    private function createSubscriber(array $overrides = []): Subscriber
    {
        return Subscriber::create(array_merge([
            'username' => 'sub_test_user',
            'password' => Hash::make('secret123'),
            'full_name' => 'Bilal Ahmad',
            'phone' => '9906112233',
            'connection_type' => 'Static',
            'static_ip' => '192.168.66.15',
            'mac_address' => '48:8F:5A:56:15:69',
            'status' => 'Active',
        ], $overrides));
    }

    public function test_continuous_static_ip_with_old_netwatch_since_never_splits_every_minute(): void
    {
        $sub = $this->createSubscriber();
        $nwSince = Carbon::parse('2026-12-28 08:10:22', 'UTC');

        // Poll 1 at 15:10:07: no open session yet -> creates ONE session backdated to Netwatch since
        $poll1 = Carbon::parse('2026-12-28 15:10:07', 'UTC');
        PollMikrotikSessions::applySessionDecisions([
            $sub->id => [
                'sub' => $sub,
                'ip' => '192.168.66.15',
                'mac' => '48:8F:5A:56:15:69',
                'online' => true,
                'start_at' => $nwSince->copy(),
                'bounced' => false,
                'tr' => null,
            ],
        ], $poll1);

        $this->assertSame(1, SubscriberSession::count());
        $sess = SubscriberSession::firstOrFail();
        $this->assertSame('2026-12-28 08:10:22', Carbon::parse($sess->start_time)->format('Y-m-d H:i:s'));
        $this->assertNull($sess->end_time);

        // Polls 2 & 3 one and two minutes later with same stale Netwatch since and bounced=false -> NO split!
        foreach (['2026-12-28 15:11:07', '2026-12-28 15:12:07'] as $ts) {
            PollMikrotikSessions::applySessionDecisions([
                $sub->id => [
                    'sub' => $sub,
                    'ip' => '192.168.66.15',
                    'mac' => '48:8F:5A:56:15:69',
                    'online' => true,
                    'start_at' => $nwSince->copy(),
                    'bounced' => false,
                    'tr' => null,
                ],
            ], Carbon::parse($ts, 'UTC'));
        }

        $this->assertSame(1, SubscriberSession::count());
        $stillOpen = SubscriberSession::firstOrFail();
        $this->assertNull($stillOpen->end_time);
        $this->assertSame('2026-12-28 08:10:22', Carbon::parse($stillOpen->start_time)->format('Y-m-d H:i:s'));

        // Poll 4: Genuine Netwatch bounce at 15:15:30 -> closes old session and starts new one
        $bounceAt = Carbon::parse('2026-12-28 15:15:30', 'UTC');
        PollMikrotikSessions::applySessionDecisions([
            $sub->id => [
                'sub' => $sub,
                'ip' => '192.168.66.15',
                'mac' => '48:8F:5A:56:15:69',
                'online' => true,
                'start_at' => $bounceAt->copy(),
                'bounced' => true,
                'tr' => null,
            ],
        ], Carbon::parse('2026-12-28 15:16:07', 'UTC'));

        $this->assertSame(2, SubscriberSession::count());
        $rows = SubscriberSession::orderBy('id')->get();
        $this->assertNotNull($rows[0]->end_time);
        $this->assertNull($rows[1]->end_time);
        $this->assertSame('2026-12-28 15:15:30', Carbon::parse($rows[1]->start_time)->format('Y-m-d H:i:s'));
    }

    public function test_merge_bogus_split_sessions_collapses_cron_fragments_and_preserves_real_disconnects(): void
    {
        $sub = $this->createSubscriber();

        // Genuine earlier session (ended 3 hours before cron fragments)
        SubscriberSession::create([
            'subscriber_id' => $sub->id,
            'start_time' => '2026-12-28 09:00:00',
            'end_time' => '2026-12-28 10:30:00',
            'ip_address' => '192.168.66.15',
        ]);

        // Bogus 5-6s cron fragments every minute where end_time ~= created_at
        $fragments = [
            ['2026-12-28 15:06:02', '2026-12-28 15:06:07', '2026-12-28 15:06:07'],
            ['2026-12-28 15:07:02', '2026-12-28 15:07:08', '2026-12-28 15:07:08'],
            ['2026-12-28 15:08:02', '2026-12-28 15:08:08', '2026-12-28 15:08:08'],
        ];
        foreach ($fragments as [$s, $e, $c]) {
            $row = SubscriberSession::create([
                'subscriber_id' => $sub->id,
                'start_time' => $s,
                'end_time' => $e,
                'ip_address' => '192.168.66.15',
            ]);
            SubscriberSession::where('id', $row->id)->update(['created_at' => $c, 'updated_at' => $c]);
        }

        // Latest currently-active row
        SubscriberSession::create([
            'subscriber_id' => $sub->id,
            'start_time' => '2026-12-28 15:09:01',
            'end_time' => null,
            'ip_address' => '192.168.66.15',
        ]);

        $deleted = PollMikrotikSessions::mergeBogusSplitSessions(Carbon::parse('2026-12-28 00:00:00'));

        $this->assertSame(3, $deleted);
        $this->assertSame(2, SubscriberSession::count());
        $final = SubscriberSession::orderBy('start_time')->get();
        $this->assertSame('2026-12-28 09:00:00', Carbon::parse($final[0]->start_time)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-28 10:30:00', Carbon::parse($final[0]->end_time)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-28 15:06:02', Carbon::parse($final[1]->start_time)->format('Y-m-d H:i:s'));
        $this->assertNull($final[1]->end_time);
    }

    public function test_subscriber_profile_renders_session_history_in_ist_timezone(): void
    {
        $admin = User::create([
            'username' => 'admin_qa',
            'full_name' => 'Admin QA',
            'password' => Hash::make('secret123'),
            'role' => 'Admin',
            'is_admin' => true,
            'is_active' => true,
        ]);
        $sub = $this->createSubscriber();
        SubscriberSession::create([
            'subscriber_id' => $sub->id,
            'start_time' => '2026-12-28 15:12:02',
            'end_time' => '2026-12-28 15:45:02',
            'ip_address' => '192.168.66.15',
        ]);

        // 15:12:02 UTC == 08:42:02 PM IST; 15:45:02 UTC == 09:15:02 PM IST
        $this->actingAs($admin)
            ->get("/subscribers/{$sub->id}/view")
            ->assertOk()
            ->assertSee('Start Time (IST)')
            ->assertSee('End Time (IST)')
            ->assertSee('2026-12-28 08:42:02 PM')
            ->assertSee('2026-12-28 09:15:02 PM')
            ->assertSee('33m 0s');
    }

    public function test_single_missed_static_poll_is_debounced_and_single_poll_gaps_merge(): void
    {
        Cache::flush();
        $sub = $this->createSubscriber(['static_ip' => '192.168.99.10']);

        $t0 = Carbon::parse('2026-12-28 15:00:00', 'UTC');
        PollMikrotikSessions::applySessionDecisions([
            $sub->id => [
                'sub' => $sub,
                'ip' => '192.168.99.10',
                'online' => true,
                'is_pppoe_or_hs' => false,
                'nw_down_ts' => null,
                'start_at' => $t0->copy(),
                'bounced' => false,
            ],
        ], $t0);
        $this->assertSame(1, SubscriberSession::count());

        // Single transient miss with no Netwatch down transition keeps session open
        PollMikrotikSessions::applySessionDecisions([
            $sub->id => [
                'sub' => $sub,
                'ip' => '192.168.99.10',
                'online' => false,
                'is_pppoe_or_hs' => false,
                'nw_down_ts' => null,
                'start_at' => null,
                'bounced' => false,
            ],
        ], $t0->copy()->addMinute());
        $this->assertNull(SubscriberSession::firstOrFail()->end_time);

        // Recovery on next poll -> miss counter reset, still 1 open session
        PollMikrotikSessions::applySessionDecisions([
            $sub->id => [
                'sub' => $sub,
                'ip' => '192.168.99.10',
                'online' => true,
                'is_pppoe_or_hs' => false,
                'nw_down_ts' => null,
                'start_at' => $t0->copy(),
                'bounced' => false,
            ],
        ], $t0->copy()->addMinutes(2));
        $this->assertSame(1, SubscriberSession::count());
        $this->assertNull(SubscriberSession::firstOrFail()->end_time);

        // Genuine Netwatch down transition after openStart closes session immediately
        PollMikrotikSessions::applySessionDecisions([
            $sub->id => [
                'sub' => $sub,
                'ip' => '192.168.99.10',
                'online' => false,
                'is_pppoe_or_hs' => false,
                'nw_down_ts' => $t0->copy()->addMinutes(3)->timestamp,
                'start_at' => null,
                'bounced' => false,
            ],
        ], $t0->copy()->addMinutes(3));
        $this->assertNotNull(SubscriberSession::firstOrFail()->end_time);

        // Also test single-poll 54s-65s gaps merge while genuine 8m gap stays split
        $sub2 = $this->createSubscriber(['username' => 'sub_gap_test', 'phone' => '9906112244', 'static_ip' => '192.168.99.11']);
        $pairs = [
            ['2026-12-28 08:10:22', '2026-12-28 08:28:55'],
            ['2026-12-28 08:29:07', '2026-12-28 09:24:04'], // 12s gap -> merges
            ['2026-12-28 09:32:07', '2026-12-28 09:33:08'], // 8m3s shutdown gap -> keeps separate
            ['2026-12-28 09:34:01', '2026-12-28 15:00:57'], // 53s gap -> merges
            ['2026-12-28 15:01:01', '2026-12-28 15:02:07'], // 4s gap -> merges
            ['2026-12-28 15:03:01', null],                  // 54s gap -> merges
        ];
        foreach ($pairs as [$s, $e]) {
            SubscriberSession::create([
                'subscriber_id' => $sub2->id,
                'start_time' => $s,
                'end_time' => $e,
                'ip_address' => '192.168.99.11',
            ]);
        }
        PollMikrotikSessions::mergeBogusSplitSessions(Carbon::parse('2026-12-28 00:00:00'));
        $res2 = SubscriberSession::where('subscriber_id', $sub2->id)->orderBy('start_time')->get();
        $this->assertCount(2, $res2);
        $this->assertSame('2026-12-28 08:10:22', Carbon::parse($res2[0]->start_time)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-28 09:24:04', Carbon::parse($res2[0]->end_time)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-28 09:32:07', Carbon::parse($res2[1]->start_time)->format('Y-m-d H:i:s'));
        $this->assertNull($res2[1]->end_time);
    }

    public function test_traffic_api_ignores_downstream_probe_rx_for_offline_static_ip(): void
    {
        $admin = User::create([
            'username' => 'admin_tr',
            'full_name' => 'Admin TR',
            'password' => Hash::make('secret123'),
            'role' => 'Admin',
            'is_admin' => true,
            'is_active' => true,
        ]);
        $sub = $this->createSubscriber(['mikrotik_id' => 1, 'static_ip' => '192.168.66.50']);

        $mock = $this->createMock(MikrotikService::class);
        $mock->method('getSubscriberTraffic')->willReturn([
            'success' => true,
            'rx' => 1024, // Downstream ping/ARP packet toward offline host
            'tx' => 0,
            'total_download_bytes' => 1000,
            'total_upload_bytes' => 500,
            'uptime' => null,
            'cpe_upload_active' => false,
            'netwatch_up' => false,
        ]);
        $this->app->instance(MikrotikService::class, $mock);

        $this->actingAs($admin)
            ->getJson("/api/subscribers/{$sub->id}/traffic")
            ->assertOk()
            ->assertJsonPath('session_start', null);

        $this->assertSame(0, SubscriberSession::where('subscriber_id', $sub->id)->count());
    }

    public function test_disconnect_with_lingering_dynamic_arp_never_reopens_or_creates_end_plus_one_split(): void
    {
        Cache::flush();
        $t0 = Carbon::parse('2026-12-28 22:20:00', 'UTC');
        Carbon::setTestNow($t0);

        try {
            $router = MikrotikRouter::create([
                'name' => 'Pulwama-Test',
                'ip_address' => '10.10.10.1',
                'port' => 8728,
                'username' => 'admin',
                'password' => 'pass',
                'is_active' => true,
            ]);
            $sub = $this->createSubscriber([
                'mikrotik_id' => $router->id,
                'static_ip' => '192.168.66.10',
            ]);
            $secret = MikrotikWebhookController::getOrCreateSecret();

            $initial = SubscriberSession::create([
                'subscriber_id' => $sub->id,
                'start_time' => $t0->copy(),
                'ip_address' => '192.168.66.10',
                'mac_address' => $sub->mac_address,
            ]);

            // Disconnect at 22:24:57 via Netwatch webhook while RouterOS still holds reachable dynamic ARP
            $tDown = Carbon::parse('2026-12-28 22:24:57', 'UTC');
            Carbon::setTestNow($tDown);

            $mock = $this->createMock(MikrotikService::class);
            $mock->method('getSubscriberLiveSpeed')->willReturn(['current_upload_bps' => 0]);

            $downBulk = [
                'success' => true,
                'fetched_at' => (float) $tDown->copy()->addSeconds(10)->timestamp,
                'online' => ['192.168.66.10' => true], // Simulated aging dynamic ARP
                'traffic' => [
                    '192.168.66.10' => [
                        'rx' => 0,
                        'tx' => 200,
                        'total_download_bytes' => 10000,
                        'total_upload_bytes' => 5000,
                    ],
                ],
                'ppp_sessions' => [],
                'hotspot_sessions' => [],
                'arp_meta' => [
                    '192.168.66.10' => [
                        'dynamic' => true,
                        'complete' => true,
                        'status' => 'reachable',
                        'disabled' => false,
                        'invalid' => false,
                        'mac' => '48:8F:5A:56:15:69',
                    ],
                ],
                'netwatch' => [
                    '192.168.66.10' => [
                        'status' => 'down',
                        'since' => '2026-12-28 22:24:57',
                        'since_ts' => $tDown->timestamp,
                        'comment' => "ABSNET_SUB:{$sub->id}",
                    ],
                ],
            ];

            $tReconnect = Carbon::parse('2026-12-28 22:26:54', 'UTC');
            $upBulk = [
                'success' => true,
                'fetched_at' => (float) $tReconnect->copy()->addSeconds(13)->timestamp,
                'online' => ['192.168.66.10' => true],
                'traffic' => [
                    '192.168.66.10' => [
                        'rx' => 2048,
                        'tx' => 4096,
                        'total_download_bytes' => 20000,
                        'total_upload_bytes' => 9000,
                    ],
                ],
                'ppp_sessions' => [],
                'hotspot_sessions' => [],
                'arp_meta' => [
                    '192.168.66.10' => [
                        'dynamic' => true,
                        'complete' => true,
                        'status' => 'reachable',
                        'disabled' => false,
                        'invalid' => false,
                        'mac' => '48:8F:5A:56:15:69',
                    ],
                ],
                'netwatch' => [
                    '192.168.66.10' => [
                        'status' => 'up',
                        'since' => '2026-12-28 22:26:54',
                        'since_ts' => $tReconnect->timestamp,
                        'comment' => "ABSNET_SUB:{$sub->id}",
                    ],
                ],
            ];

            $mock->method('getTrafficBulk')->willReturnOnConsecutiveCalls($downBulk, $upBulk);
            $this->app->instance(MikrotikService::class, $mock);

            $this->getJson("/api/mikrotik/session-hook?token={$secret}&sub={$sub->id}&state=down&ip=192.168.66.10")
                ->assertOk()
                ->assertJsonPath('event', 'session_closed');

            $initial->refresh();
            $this->assertSame('2026-12-28 22:24:57', Carbon::parse($initial->end_time)->format('Y-m-d H:i:s'));

            // Cron poll 10s later while still down & dynamic ARP hasn't expired -> MUST stay offline!
            $tPollDown = $tDown->copy()->addSeconds(10);
            Carbon::setTestNow($tPollDown);
            Artisan::call('mikrotik:poll-sessions');

            $this->assertFalse(MikrotikService::isSubscriberOnlineFromBulk($sub, $downBulk, null));
            $this->assertSame(1, SubscriberSession::where('subscriber_id', $sub->id)->count());

            // Subscriber reconnects at 22:26:54 via Netwatch up webhook, then cron polls at 22:27:07
            Carbon::setTestNow($tReconnect);
            $this->getJson("/api/mikrotik/session-hook?token={$secret}&sub={$sub->id}&state=up&ip=192.168.66.10")
                ->assertOk()
                ->assertJsonPath('event', 'session_started');

            Carbon::setTestNow($tReconnect->copy()->addSeconds(13));
            Artisan::call('mikrotik:poll-sessions');

            $rows = SubscriberSession::where('subscriber_id', $sub->id)->orderBy('id')->get();
            $this->assertCount(2, $rows);
            $this->assertSame('2026-12-28 22:24:57', Carbon::parse($rows[0]->end_time)->format('Y-m-d H:i:s'));
            $this->assertSame('2026-12-28 22:26:54', Carbon::parse($rows[1]->start_time)->format('Y-m-d H:i:s'));
            $this->assertNull($rows[1]->end_time);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_duplicate_up_webhook_does_not_split_and_stale_missed_down_closes_at_last_seen(): void
    {
        Cache::flush();
        $t0 = Carbon::parse('2026-12-28 21:00:00', 'UTC');
        Carbon::setTestNow($t0);

        try {
            $sub = $this->createSubscriber([
                'username' => 'sub_hook_dup',
                'phone' => '9906112299',
                'static_ip' => '192.168.66.19',
            ]);
            $secret = MikrotikWebhookController::getOrCreateSecret();

            $sess = SubscriberSession::create([
                'subscriber_id' => $sub->id,
                'start_time' => $t0->copy(),
                'ip_address' => '192.168.66.19',
            ]);

            // 1) Duplicate up webhook while session is recently active (updated 30s ago, no offline hook) -> NO split!
            $tHeartbeat = $t0->copy()->addMinutes(14)->addSeconds(30);
            DB::table('subscriber_sessions')->where('id', $sess->id)->update(['updated_at' => $tHeartbeat]);
            Carbon::setTestNow($t0->copy()->addMinutes(15));

            $this->getJson("/api/mikrotik/session-hook?token={$secret}&sub={$sub->id}&state=up&ip=192.168.66.19")
                ->assertOk()
                ->assertJsonPath('event', 'session_started');
            $this->getJson("/api/mikrotik/session-hook?token={$secret}&sub={$sub->id}&state=up&ip=192.168.66.19")
                ->assertOk()
                ->assertJsonPath('event', 'session_started');

            $this->assertSame(1, SubscriberSession::where('subscriber_id', $sub->id)->count());
            $this->assertNull(SubscriberSession::firstOrFail()->end_time);

            // 2) Missed down webhook (>90s since last heartbeat) -> closes old session at last_seen_at, NOT now-1s!
            $lastSeen = Carbon::parse('2026-12-28 21:20:00', 'UTC');
            DB::table('subscriber_sessions')->where('id', $sess->id)->update(['updated_at' => $lastSeen]);
            $reconnectAt = Carbon::parse('2026-12-28 21:25:00', 'UTC');
            Carbon::setTestNow($reconnectAt);

            $this->getJson("/api/mikrotik/session-hook?token={$secret}&sub={$sub->id}&state=up&ip=192.168.66.19")
                ->assertOk()
                ->assertJsonPath('event', 'session_started');

            $rows = SubscriberSession::where('subscriber_id', $sub->id)->orderBy('id')->get();
            $this->assertCount(2, $rows);
            $this->assertSame('2026-12-28 21:20:00', Carbon::parse($rows[0]->end_time)->format('Y-m-d H:i:s'));
            $this->assertSame('2026-12-28 21:25:00', Carbon::parse($rows[1]->start_time)->format('Y-m-d H:i:s'));
            $this->assertNull($rows[1]->end_time);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_arp_failed_and_468_byte_queue_noise_while_netwatch_down_never_reopens_session(): void
    {
        Cache::flush();
        $t0 = Carbon::parse('2026-12-28 22:29:27', 'UTC');
        Carbon::setTestNow($t0);

        try {
            $router = MikrotikRouter::create([
                'name' => 'Pulwama-ArpFailed',
                'ip_address' => '10.10.10.2',
                'port' => 8728,
                'username' => 'admin',
                'password' => 'pass',
                'is_active' => true,
            ]);
            $sub = $this->createSubscriber([
                'username' => 'sub_arp_fail',
                'phone' => '9906112288',
                'mikrotik_id' => $router->id,
                'static_ip' => '192.168.66.10',
            ]);

            // Closed earlier session at 22:29:27
            SubscriberSession::create([
                'subscriber_id' => $sub->id,
                'start_time' => $t0->copy()->subMinutes(5),
                'end_time' => $t0->copy(),
                'ip_address' => '192.168.66.10',
            ]);

            $bulk1 = [
                'success' => true,
                'fetched_at' => (float) $t0->copy()->addSeconds(30)->timestamp,
                'online' => [],
                'traffic' => [
                    '192.168.66.10' => [
                        'rx' => 936,
                        'tx' => 744,
                        'total_download_bytes' => 6705390160,
                        'total_upload_bytes' => 832717599,
                    ],
                ],
                'ppp_sessions' => [],
                'hotspot_sessions' => [],
                'arp_meta' => [
                    '192.168.66.10' => [
                        'dynamic' => true,
                        'complete' => false,
                        'status' => 'failed',
                        'disabled' => false,
                        'invalid' => false,
                        'mac' => '34:F0:43:14:BB:36',
                    ],
                ],
                'netwatch' => [
                    '192.168.66.10' => [
                        'status' => 'down',
                        'since' => '2026-12-28 22:29:26',
                        'since_ts' => $t0->timestamp - 1,
                        'comment' => "ABSNET_SUB:{$sub->id}",
                    ],
                ],
            ];
            $bulk2 = $bulk1;
            $bulk2['fetched_at'] = (float) $t0->copy()->addMinutes(2)->timestamp;
            $bulk2['traffic']['192.168.66.10']['total_upload_bytes'] = 832718067; // +468B router ICMP-unreachable noise

            $mock = $this->createMock(MikrotikService::class);
            $mock->method('getTrafficBulk')->willReturnOnConsecutiveCalls($bulk1, $bulk2);
            $this->app->instance(MikrotikService::class, $mock);

            Carbon::setTestNow($t0->copy()->addSeconds(30));
            Artisan::call('mikrotik:poll-sessions');
            Carbon::setTestNow($t0->copy()->addMinutes(2));
            Artisan::call('mikrotik:poll-sessions');

            $this->assertFalse(MikrotikService::isSubscriberOnlineFromBulk($sub, $bulk2, null, true));
            $this->assertSame(1, SubscriberSession::where('subscriber_id', $sub->id)->count());
        } finally {
            Carbon::setTestNow();
        }
    }
}
