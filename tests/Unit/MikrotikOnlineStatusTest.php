<?php

namespace Tests\Unit;

use App\Models\Subscriber;
use App\Models\SubscriberSession;
use App\Services\MikrotikService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MikrotikOnlineStatusTest extends TestCase
{
    public function test_resolves_subscriber_traffic_entry_across_queue_username_and_ip(): void
    {
        $sub = new Subscriber([
            'username' => 'user1',
            'pppoe_username' => 'pppoe1',
            'mikrotik_queue' => 'q_one',
            'static_ip' => '192.168.66.10',
        ]);

        $traffic = [
            'q_one' => ['rx' => 100, 'tx' => 200],
            '192.168.66.10' => ['rx' => 10, 'tx' => 20],
        ];
        $this->assertSame(['rx' => 100, 'tx' => 200], MikrotikService::resolveSubscriberTrafficEntry($sub, $traffic));

        $sub->mikrotik_queue = null;
        $traffic2 = ['<pppoe-pppoe1>' => ['rx' => 300, 'tx' => 400]];
        $this->assertSame(['rx' => 300, 'tx' => 400], MikrotikService::resolveSubscriberTrafficEntry($sub, $traffic2));

        $sub->pppoe_username = null;
        $traffic3 = ['192.168.66.10' => ['rx' => 50, 'tx' => 60]];
        $this->assertSame(['rx' => 50, 'tx' => 60], MikrotikService::resolveSubscriberTrafficEntry($sub, $traffic3));
    }

    public function test_offline_probe_noise_does_not_mark_subscriber_online(): void
    {
        Cache::flush();
        $sub = new Subscriber([
            'status' => 'Active',
            'connection_type' => 'Static',
            'static_ip' => '192.168.66.36',
        ]);
        $sub->id = 558;

        $bulk = [
            'success' => true,
            'fetched_at' => time(),
            'online' => [],
            'traffic' => [
                '192.168.66.36' => ['rx' => 0, 'tx' => 200],
            ],
            'netwatch' => [
                '192.168.66.36' => ['status' => 'down', 'since_ts' => time() - 3600],
            ],
        ];

        $this->assertFalse(MikrotikService::isSubscriberOnlineFromBulk($sub, $bulk, null, false));
    }

    public function test_icmp_blocked_cpe_with_open_session_stays_online_while_recent_down_marks_offline(): void
    {
        Cache::flush();
        $sub = new Subscriber([
            'status' => 'Active',
            'connection_type' => 'Static',
            'static_ip' => '192.168.66.209',
        ]);
        $sub->id = 547;

        $openSession = new SubscriberSession([
            'subscriber_id' => 547,
            'start_time' => now()->subMinutes(30),
        ]);

        // Netwatch has been down since BEFORE the open session (ICMP blocked CPE)
        $bulkBlocked = [
            'success' => true,
            'fetched_at' => time(),
            'online' => [],
            'traffic' => ['192.168.66.209' => ['rx' => 0, 'tx' => 0]],
            'netwatch' => [
                '192.168.66.209' => ['status' => 'down', 'since_ts' => time() - 86400],
            ],
        ];
        $this->assertTrue(MikrotikService::isSubscriberOnlineFromBulk($sub, $bulkBlocked, $openSession, false));

        // Netwatch just went down AFTER the open session started -> immediately offline
        $bulkWentDown = [
            'success' => true,
            'fetched_at' => time(),
            'online' => [],
            'traffic' => ['192.168.66.209' => ['rx' => 0, 'tx' => 200]],
            'netwatch' => [
                '192.168.66.209' => ['status' => 'down', 'since_ts' => time() - 10],
            ],
        ];
        $this->assertFalse(MikrotikService::isSubscriberOnlineFromBulk($sub, $bulkWentDown, $openSession, false));
    }

    public function test_netwatch_webhook_state_overrides_stale_snapshot(): void
    {
        Cache::flush();
        $sub = new Subscriber([
            'status' => 'Active',
            'connection_type' => 'Static',
            'static_ip' => '192.168.66.77',
        ]);
        $sub->id = 901;

        $staleSnap = [
            'success' => true,
            'fetched_at' => time() - 30,
            'online' => ['192.168.66.77' => true],
            'traffic' => [],
            'netwatch' => ['192.168.66.77' => ['status' => 'up', 'since_ts' => time() - 500]],
        ];

        Cache::put("mk_hook_state:{$sub->id}", ['online' => false, 'ts' => time()], 300);
        $this->assertFalse(MikrotikService::isSubscriberOnlineFromBulk($sub, $staleSnap, null, false));

        Cache::put("mk_hook_state:{$sub->id}", ['online' => true, 'ts' => time()], 300);
        $this->assertTrue(MikrotikService::isSubscriberOnlineFromBulk($sub, ['success' => true, 'fetched_at' => time() - 30, 'online' => []], null, false));
    }

    public function test_inactive_or_expired_subscriber_is_always_offline(): void
    {
        Cache::flush();
        $sub = new Subscriber([
            'status' => 'Expired',
            'connection_type' => 'Static',
            'static_ip' => '192.168.66.15',
        ]);
        $sub->id = 902;

        $snap = [
            'success' => true,
            'fetched_at' => time(),
            'online' => ['192.168.66.15' => true],
            'traffic' => ['192.168.66.15' => ['rx' => 500000, 'tx' => 500000]],
        ];
        $openSession = new SubscriberSession(['subscriber_id' => 902, 'start_time' => now()]);

        $this->assertFalse(MikrotikService::isSubscriberOnlineFromBulk($sub, $snap, $openSession, false));
    }

    public function test_static_live_speed_rejects_arp_failed_and_probe_noise_when_offline(): void
    {
        // Dead dynamic ARP + 400 bps broadcast/probe burst must remain offline
        $this->assertFalse(
            MikrotikService::evaluateStaticLiveSpeedOnline(false, true, false, null, false, 400, 0, false)
        );

        // Permanent ARP with failed ping and small queue noise must remain offline
        $this->assertFalse(
            MikrotikService::evaluateStaticLiveSpeedOnline(false, false, false, 'down', true, 1200, 936, false)
        );

        // Lingering reachable dynamic ARP right after Netwatch/hook down with noise must NOT bounce online
        $this->assertFalse(
            MikrotikService::evaluateStaticLiveSpeedOnline(true, false, false, 'down', true, 400, 400, false)
        );

        // Idle router that replies cleanly to ICMP ping IS online
        $this->assertTrue(
            MikrotikService::evaluateStaticLiveSpeedOnline(true, false, true, 'up', false, 0, 0, false)
        );

        // ICMP-blocked CPE passing genuine bidirectional upload/download traffic stays online
        $this->assertTrue(
            MikrotikService::evaluateStaticLiveSpeedOnline(true, false, false, 'down', false, 45000, 12000, true)
        );
    }

    public function test_pppoe_prefers_per_session_counter_and_queue_indexing_does_not_oscillate_at_zero_mbps(): void
    {
        $pppSub = new Subscriber([
            'username' => 'user_pppoe',
            'pppoe_username' => 'user_pppoe',
            'connection_type' => 'PPPoE',
            'static_ip' => '192.168.66.44',
        ]);

        // Even if a static Simple Queue exists under username or IP, PPPoE prefers <pppoe-user>
        $traffic = [
            'user_pppoe' => ['rx' => 0, 'tx' => 0, 'total_download_bytes' => 49360000000, 'total_upload_bytes' => 1790000000, 'per_session_counter' => false, 'counter_source' => 'queue:user_pppoe'],
            '<pppoe-user_pppoe>' => ['rx' => 1000, 'tx' => 5000, 'total_download_bytes' => 5000000, 'total_upload_bytes' => 1000000, 'per_session_counter' => true, 'counter_source' => 'iface:<pppoe-user_pppoe>'],
        ];
        $resolved = MikrotikService::resolveSubscriberTrafficEntry($pppSub, $traffic);
        $this->assertSame('iface:<pppoe-user_pppoe>', $resolved['counter_source']);

        // Two static queues targeting the same IP (with a disabled 0-byte shadow queue first & multi-target IP):
        // Disabled queue must be skipped, and active Queue #1 must stay pinned whether rate is >0 or drops to 0/0!
        $queuesWhenActive = [
            ['name' => 'q_disabled', 'target' => '192.168.66.88/32', 'rate' => '0/0', 'bytes' => '999999/99999999', 'dynamic' => 'false', 'disabled' => 'true', 'invalid' => 'false'],
            ['name' => 'q_active', 'target' => '10.0.0.2/32,192.168.66.88/32', 'rate' => '10000/50000', 'bytes' => '1000000/50000000', 'dynamic' => 'false', 'disabled' => 'false', 'invalid' => 'false'],
            ['name' => 'q_stale', 'target' => '192.168.66.88/32', 'rate' => '0/0', 'bytes' => '3575000000/49360000000', 'dynamic' => 'false', 'disabled' => 'false', 'invalid' => 'false'],
        ];
        $queuesWhenIdle = [
            ['name' => 'q_disabled', 'target' => '192.168.66.88/32', 'rate' => '0/0', 'bytes' => '999999/99999999', 'dynamic' => 'false', 'disabled' => 'true', 'invalid' => 'false'],
            ['name' => 'q_active', 'target' => '10.0.0.2/32,192.168.66.88/32', 'rate' => '0/0', 'bytes' => '1000000/50000000', 'dynamic' => 'false', 'disabled' => 'false', 'invalid' => 'false'],
            ['name' => 'q_stale', 'target' => '192.168.66.88/32', 'rate' => '0/0', 'bytes' => '3575000000/49360000000', 'dynamic' => 'false', 'disabled' => 'false', 'invalid' => 'false'],
        ];

        $indexedActive = MikrotikService::indexSimpleQueuesIntoTraffic($queuesWhenActive);
        $indexedIdle = MikrotikService::indexSimpleQueuesIntoTraffic($queuesWhenIdle);
        $this->assertArrayNotHasKey('q_disabled', $indexedActive);
        $this->assertSame('queue:q_active', $indexedActive['192.168.66.88']['counter_source']);
        $this->assertSame('queue:q_active', $indexedIdle['192.168.66.88']['counter_source']);

        // Static Hotspot queue must NOT be flagged per_session_counter = true
        $hotspotStatic = MikrotikService::parseSimpleQueueTrafficEntry([
            'name' => 'hs_user1', 'target' => '192.168.66.90/32', 'rate' => '0/0', 'bytes' => '1000/5000', 'dynamic' => 'false', 'disabled' => 'false', 'invalid' => 'false',
        ]);
        $this->assertFalse($hotspotStatic['per_session_counter']);
    }
}
