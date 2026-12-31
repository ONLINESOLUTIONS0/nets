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

    public function test_session_records_and_renders_total_data_usage_for_static_and_pppoe_sessions(): void
    {
        Cache::flush();
        $t0 = Carbon::parse('2026-12-28 22:40:00', 'UTC');
        Carbon::setTestNow($t0);

        try {
            $admin = User::create([
                'username' => 'admin_sess_bytes',
                'full_name' => 'Admin Usage',
                'password' => Hash::make('secret123'),
                'role' => 'Admin',
                'is_admin' => true,
                'is_active' => true,
            ]);
            $staticSub = $this->createSubscriber([
                'username' => 'sub_static_bytes',
                'phone' => '9906112277',
                'mikrotik_id' => 1,
                'static_ip' => '192.168.66.77',
            ]);

            // Cumulative Simple Queue starts at 500 MB DL / 100 MB UL on session start (must NOT credit 600 MB to session 1!)
            $baseDl = 500 * 1048576;
            $baseUl = 100 * 1048576;
            PollMikrotikSessions::applySessionDecisions([
                $staticSub->id => [
                    'sub' => $staticSub,
                    'ip' => '192.168.66.77',
                    'online' => true,
                    'is_pppoe_or_hs' => false,
                    'nw_down_ts' => null,
                    'start_at' => $t0->copy(),
                    'bounced' => false,
                    'tr' => [
                        'rx' => 4096,
                        'tx' => 8192,
                        'total_download_bytes' => $baseDl,
                        'total_upload_bytes' => $baseUl,
                        'per_session_counter' => false,
                    ],
                ],
            ], $t0);

            $sess1 = SubscriberSession::where('subscriber_id', $staticSub->id)->firstOrFail();
            $this->assertSame(0, (int) $sess1->total_bytes);

            // Customer downloads +50 MB and uploads +10 MB during Session 1, then closes on Netwatch down
            $t1 = $t0->copy()->addMinutes(10);
            Carbon::setTestNow($t1);
            PollMikrotikSessions::applySessionDecisions([
                $staticSub->id => [
                    'sub' => $staticSub,
                    'ip' => '192.168.66.77',
                    'online' => true,
                    'is_pppoe_or_hs' => false,
                    'nw_down_ts' => null,
                    'start_at' => $t0->copy(),
                    'bounced' => false,
                    'tr' => [
                        'rx' => 4096,
                        'tx' => 8192,
                        'total_download_bytes' => $baseDl + (50 * 1048576),
                        'total_upload_bytes' => $baseUl + (10 * 1048576),
                        'per_session_counter' => false,
                    ],
                ],
            ], $t1);

            $tDown = $t1->copy()->addMinutes(2);
            Carbon::setTestNow($tDown);
            PollMikrotikSessions::applySessionDecisions([
                $staticSub->id => [
                    'sub' => $staticSub,
                    'ip' => '192.168.66.77',
                    'online' => false,
                    'is_pppoe_or_hs' => false,
                    'nw_down_ts' => $tDown->timestamp,
                    'start_at' => null,
                    'bounced' => false,
                    'tr' => [
                        'rx' => 0,
                        'tx' => 0,
                        'total_download_bytes' => $baseDl + (55 * 1048576),
                        'total_upload_bytes' => $baseUl + (11 * 1048576),
                        'per_session_counter' => false,
                    ],
                ],
            ], $tDown);

            $sess1->refresh();
            $this->assertSame(55 * 1048576, (int) $sess1->download_bytes);
            $this->assertSame(11 * 1048576, (int) $sess1->upload_bytes);
            $this->assertSame(66 * 1048576, (int) $sess1->total_bytes);

            // Reconnects later via Netwatch UP webhook + live traffic API sees +20 MB -> Session 2 shows only 20 MB!
            $tRe = $tDown->copy()->addMinutes(5);
            Carbon::setTestNow($tRe);
            $secret = MikrotikWebhookController::getOrCreateSecret();
            $this->getJson("/api/mikrotik/session-hook?token={$secret}&sub={$staticSub->id}&state=up&ip=192.168.66.77")
                ->assertOk();

            $mock = $this->createMock(MikrotikService::class);
            $mock->method('getSubscriberTraffic')->willReturn([
                'success' => true,
                'rx' => 1024000,
                'tx' => 256000,
                'total_download_bytes' => $baseDl + (75 * 1048576),
                'total_upload_bytes' => $baseUl + (15 * 1048576),
                'per_session_counter' => false,
                'cpe_upload_active' => true,
                'netwatch_up' => true,
            ]);
            $this->app->instance(MikrotikService::class, $mock);

            $this->actingAs($admin)
                ->getJson("/api/subscribers/{$staticSub->id}/traffic")
                ->assertOk()
                ->assertJsonPath('session_download_bytes', 20 * 1048576)
                ->assertJsonPath('session_upload_bytes', 4 * 1048576)
                ->assertJsonPath('session_total_bytes', 24 * 1048576);

            // Profile view renders Data Used column with both sessions' totals
            $this->actingAs($admin)
                ->get("/subscribers/{$staticSub->id}/view")
                ->assertOk()
                ->assertSee('Data Used')
                ->assertSee('66.00 MB')
                ->assertSee('24.00 MB');

            // PPPoE per-session interface counter directly populates full connect usage immediately
            $pppSub = $this->createSubscriber([
                'username' => 'ppp_bytes_user',
                'pppoe_username' => 'ppp_bytes_user',
                'phone' => '9906112266',
                'connection_type' => 'PPPoE',
                'static_ip' => null,
            ]);
            PollMikrotikSessions::applySessionDecisions([
                $pppSub->id => [
                    'sub' => $pppSub,
                    'ip' => '10.20.30.40',
                    'online' => true,
                    'is_pppoe_or_hs' => true,
                    'nw_down_ts' => null,
                    'start_at' => $tRe->copy()->subMinutes(5),
                    'bounced' => false,
                    'tr' => [
                        'rx' => 5000,
                        'tx' => 50000,
                        'total_download_bytes' => 120 * 1048576,
                        'total_upload_bytes' => 30 * 1048576,
                        'per_session_counter' => true,
                    ],
                ],
            ], $tRe);

            $pppSess = SubscriberSession::where('subscriber_id', $pppSub->id)->firstOrFail();
            $this->assertSame(150 * 1048576, (int) $pppSess->total_bytes);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pre_disconnect_upload_delta_and_queue_decay_never_reopen_session_after_down_webhook(): void
    {
        Cache::flush();
        $tPollBefore = Carbon::parse('2026-12-28 22:53:07', 'UTC');
        Carbon::setTestNow($tPollBefore);

        try {
            $router = MikrotikRouter::create([
                'name' => 'Pulwama-Cooldown',
                'ip_address' => '10.10.10.3',
                'port' => 8728,
                'username' => 'admin',
                'password' => 'pass',
                'is_active' => true,
            ]);
            $sub = $this->createSubscriber([
                'username' => 'sub_cooldown_test',
                'phone' => '9906112255',
                'mikrotik_id' => $router->id,
                'static_ip' => '192.168.66.10',
            ]);
            $secret = MikrotikWebhookController::getOrCreateSecret();

            $baseDl = 6818000000;
            $baseUl = 1306800000;

            // Poll at 22:53:07 while offline (records pre-session baseline mk_poll_ul_bytes ts=22:53:07)
            $offlinePreBulk = [
                'success' => true,
                'fetched_at' => (float) $tPollBefore->timestamp,
                'online' => [],
                'traffic' => [
                    '192.168.66.10' => [
                        'rx' => 0,
                        'tx' => 0,
                        'total_download_bytes' => $baseDl,
                        'total_upload_bytes' => $baseUl,
                        'per_session_counter' => false,
                    ],
                ],
                'ppp_sessions' => [],
                'hotspot_sessions' => [],
                'arp_meta' => [
                    '192.168.66.10' => ['dynamic' => true, 'complete' => false, 'status' => 'failed', 'disabled' => false, 'invalid' => false, 'mac' => '34:F0:43:14:BB:36'],
                ],
                'netwatch' => [
                    '192.168.66.10' => ['status' => 'down', 'since_ts' => $tPollBefore->timestamp - 120],
                ],
            ];

            // Poll at 22:54:07 (9s after 22:53:58 disconnect): queue still shows +415KB ulDelta from 22:53:34..57 session,
            // decaying rx=2500, and dynamic ARP hasn't expired yet (complete=true)!
            $tPoll9sAfterDown = Carbon::parse('2026-12-28 22:54:07', 'UTC');
            $tDownHook = Carbon::parse('2026-12-28 22:53:58', 'UTC');
            $postDown9sBulk = [
                'success' => true,
                'fetched_at' => (float) $tPoll9sAfterDown->timestamp,
                'online' => ['192.168.66.10' => true],
                'traffic' => [
                    '192.168.66.10' => [
                        'rx' => 2500, // Rolling 10s queue rate still decaying right after unplug
                        'tx' => 1200,
                        'total_download_bytes' => $baseDl + 440827,
                        'total_upload_bytes' => $baseUl + 415146, // Pre-disconnect session upload!
                        'per_session_counter' => false,
                    ],
                ],
                'ppp_sessions' => [],
                'hotspot_sessions' => [],
                'arp_meta' => [
                    '192.168.66.10' => ['dynamic' => true, 'complete' => true, 'status' => 'delay', 'disabled' => false, 'invalid' => false, 'mac' => '34:F0:43:14:BB:36'],
                ],
                'netwatch' => [
                    '192.168.66.10' => ['status' => 'down', 'since_ts' => $tDownHook->timestamp - 2],
                ],
            ];

            // Poll at 22:55:07 (69s after down, past 30s cooldown): NO new upload since 22:54:07 (delta=0, rx=0)
            $tPoll69sAfterDown = Carbon::parse('2026-12-28 22:55:07', 'UTC');
            $postDown69sBulk = $postDown9sBulk;
            $postDown69sBulk['fetched_at'] = (float) $tPoll69sAfterDown->timestamp;
            $postDown69sBulk['online'] = [];
            $postDown69sBulk['traffic']['192.168.66.10']['rx'] = 0;
            $postDown69sBulk['arp_meta']['192.168.66.10'] = ['dynamic' => true, 'complete' => false, 'status' => 'incomplete', 'disabled' => false, 'invalid' => false, 'mac' => '34:F0:43:14:BB:36'];

            $mock = $this->createMock(MikrotikService::class);
            // Make down webhook check see 936 bps ARP-failed or 0 bps -> still closes!
            $mock->method('getSubscriberLiveSpeed')->willReturn([
                'current_upload_bps' => 936,
                'session_download_bytes' => $baseDl + 440827,
                'session_upload_bytes' => $baseUl + 415146,
                'per_session_counter' => false,
                'arp_l2_dead' => false,
            ]);
            $mock->method('getTrafficBulk')->willReturnOnConsecutiveCalls($offlinePreBulk, $postDown9sBulk, $postDown69sBulk);
            $this->app->instance(MikrotikService::class, $mock);

            Artisan::call('mikrotik:poll-sessions'); // 22:53:07 baseline
            $this->assertSame(0, SubscriberSession::where('subscriber_id', $sub->id)->count());

            // Connect at 22:53:34, disconnect at 22:53:58
            Carbon::setTestNow(Carbon::parse('2026-12-28 22:53:34', 'UTC'));
            $this->getJson("/api/mikrotik/session-hook?token={$secret}&sub={$sub->id}&state=up&ip=192.168.66.10")
                ->assertOk();

            Carbon::setTestNow($tDownHook);
            $this->getJson("/api/mikrotik/session-hook?token={$secret}&sub={$sub->id}&state=down&ip=192.168.66.10")
                ->assertOk()
                ->assertJsonPath('event', 'session_closed');

            // Poll at 22:54:07 (9s after unplug) & 22:55:07 (69s after unplug) -> MUST NOT open #16084!
            Carbon::setTestNow($tPoll9sAfterDown);
            Artisan::call('mikrotik:poll-sessions');
            $this->assertFalse(MikrotikService::isSubscriberOnlineFromBulk($sub, $postDown9sBulk, null, true));

            Carbon::setTestNow($tPoll69sAfterDown);
            Artisan::call('mikrotik:poll-sessions');
            $this->assertFalse(MikrotikService::isSubscriberOnlineFromBulk($sub, $postDown69sBulk, null, true));

            $rows = SubscriberSession::where('subscriber_id', $sub->id)->get();
            $this->assertCount(1, $rows);
            $this->assertNotNull($rows[0]->end_time);
            $this->assertSame(855973, (int) $rows[0]->total_bytes);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_counter_source_switch_transient_drop_and_impossible_spike_never_double_count_usage(): void
    {
        Cache::flush();
        $t0 = Carbon::parse('2026-12-31 06:36:04', 'UTC');
        Carbon::setTestNow($t0);

        try {
            $plan = \App\Models\Plan::create([
                'plan_name' => 'Fiber 100M Test',
                'download_mbps' => 100,
                'upload_mbps' => 100,
                'monthly_price' => 699,
            ]);
            $sub = $this->createSubscriber([
                'username' => 'sub_47gb_bug',
                'phone' => '9906778899',
                'plan_id' => $plan->id,
                'mikrotik_id' => 1,
                'connection_type' => 'Static',
                'static_ip' => '192.168.66.120',
            ]);
            $sess = SubscriberSession::create([
                'subscriber_id' => $sub->id,
                'start_time' => $t0->copy(),
                'ip_address' => '192.168.66.120',
            ]);

            $cumDl = 49360000000; // ~45.97 GB cumulative queue
            $cumUl = 1790000000;  // ~1.67 GB cumulative queue

            // Initial anchor at 47.64 GB cumulative (0 session bytes)
            SubscriberSession::recordSessionCounter($sess, $cumDl, $cumUl, false, true, null, null, 'queue:sub_47gb_bug', 100.0);
            \App\Models\SubscriberDataUsage::recordRouterCounter($sub->id, '2026-12-31', $cumDl, $cumUl, 0, 'queue:sub_47gb_bug', 100.0);
            $this->assertSame(0, (int) $sess->total_bytes);

            // Legitimate +2 MB DL, +1 MB UL over next 10 minutes
            $t1 = $t0->copy()->addMinutes(10);
            Carbon::setTestNow($t1);
            SubscriberSession::recordSessionCounter($sess, $cumDl + 2097152, $cumUl + 1048576, false, true, null, null, 'queue:sub_47gb_bug', 100.0);
            $this->assertSame(3145728, (int) $sess->total_bytes);

            // 1) Transient source switch to a smaller counter (<pppoe-*> = 5 MB) and back to queue (47.64 GB)
            $t2 = $t1->copy()->addSeconds(30);
            Carbon::setTestNow($t2);
            SubscriberSession::recordSessionCounter($sess, 5000000, 1000000, true, true, null, null, 'iface:<pppoe-sub_47gb_bug>', 100.0);

            $t3 = $t2->copy()->addSeconds(30);
            Carbon::setTestNow($t3);
            SubscriberSession::recordSessionCounter($sess, $cumDl + 2097152, $cumUl + 1048576, false, true, null, null, 'queue:sub_47gb_bug', 100.0);
            $this->assertSame(3145728, (int) $sess->total_bytes);

            // 2) Same-source transient drop (shadow queue returning 5 MB repeatedly for 20s) then bounce-back to 47.64 GB
            $t4 = $t3->copy()->addSeconds(5);
            Carbon::setTestNow($t4);
            SubscriberSession::recordSessionCounter($sess, 5000000, 1000000, false, true, null, null, 'queue:sub_47gb_bug', 100.0);
            $t5 = $t4->copy()->addSeconds(5);
            Carbon::setTestNow($t5);
            SubscriberSession::recordSessionCounter($sess, 5000000, 1000000, false, true, null, null, 'queue:sub_47gb_bug', 100.0);
            $t6 = $t5->copy()->addSeconds(30);
            Carbon::setTestNow($t6);
            SubscriberSession::recordSessionCounter($sess, $cumDl + 2097152, $cumUl + 1048576, false, true, null, null, 'queue:sub_47gb_bug', 100.0);
            $this->assertSame(3145728, (int) $sess->total_bytes);

            // 3) Genuine router reboot (counter drops to 1 MB then grows monotonically to 6 MB)
            $t7 = $t6->copy()->addMinutes(1);
            Carbon::setTestNow($t7);
            SubscriberSession::recordSessionCounter($sess, 1048576, 524288, false, true, null, null, 'queue:sub_47gb_bug', 100.0);
            $t8 = $t7->copy()->addMinutes(1);
            Carbon::setTestNow($t8);
            SubscriberSession::recordSessionCounter($sess, 6291456, 1572864, false, true, null, null, 'queue:sub_47gb_bug', 100.0);
            // Only the confirmed +5 MB DL / +1 MB UL post-reboot delta is credited (never the old 47.64 GB!)
            $this->assertSame(3145728 + 5242880 + 1048576, (int) $sess->total_bytes);

            // 4) Impossible +47.64 GB jump in 43s from low post-reboot counter is blocked!
            $t9 = $t8->copy()->addSeconds(43);
            Carbon::setTestNow($t9);
            SubscriberSession::recordSessionCounter($sess, $cumDl + 2097152, $cumUl + 1048576, false, true, null, null, 'queue:sub_47gb_bug', 100.0);
            $this->assertSame(3145728 + 5242880 + 1048576, (int) $sess->total_bytes);

            // 5) Daily SubscriberDataUsage also ignores source switches and transient drops
            $daily1 = \App\Models\SubscriberDataUsage::recordRouterCounter($sub->id, '2026-12-31', 5000000, 1000000, 0, 'iface:<pppoe-sub_47gb_bug>', 100.0);
            $daily2 = \App\Models\SubscriberDataUsage::recordRouterCounter($sub->id, '2026-12-31', $cumDl, $cumUl, 0, 'queue:sub_47gb_bug', 100.0);
            $this->assertSame($cumDl + $cumUl, (int) $daily1->total_bytes);
            $this->assertSame($cumDl + $cumUl, (int) $daily2->total_bytes);
        } finally {
            Carbon::setTestNow();
        }
    }
}
