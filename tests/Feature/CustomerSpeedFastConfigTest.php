<?php

namespace Tests\Feature;

use App\Models\Subscriber;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerSpeedFastConfigTest extends TestCase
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

    public function test_fast_config_requires_authentication_and_returns_cached_fastcom_token(): void
    {
        Cache::forget('absnet:fastcom_public_token');

        $this->getJson('/api/customer/speed/fast-config')->assertStatus(401);

        $plainToken = 'cust_fast_tok_' . Str::random(16);
        $sub = new Subscriber();
        $sub->username = 'fast_user_1';
        $sub->full_name = 'Fast Test User';
        $sub->phone = '9906112299';
        $sub->password = bcrypt('secret123');
        $sub->api_token = hash('sha256', $plainToken);
        $sub->status = 'Active';
        $sub->save();

        Http::fake([
            'https://fast.com/' => Http::response('<script src="app-abc123.js"></script>', 200),
            'https://fast.com/app-abc123.js' => Http::response('var cfg={token:"CUSTOMFASTTOKEN99"};', 200),
        ]);

        $resp = $this->withHeaders([
            'Authorization' => 'Bearer ' . $plainToken,
        ])->getJson('/api/customer/speed/fast-config');

        $resp->assertOk()
            ->assertJson([
                'status' => 'ok',
                'provider' => 'fast.com',
                'token' => 'CUSTOMFASTTOKEN99',
                'api_url' => 'https://api.fast.com/netflix/speedtest/v2',
                'url_count' => 5,
            ]);
    }

    public function test_support_assistant_diagnoses_expired_plan_los_alarm_and_billing_queries(): void
    {
        $plan = new \App\Models\Plan();
        $plan->plan_name = 'Fiber Pro 150M';
        $plan->download_mbps = 150;
        $plan->upload_mbps = 150;
        $plan->monthly_price = 999;
        $plan->gst_percentage = 18;
        $plan->is_active = true;
        $plan->show_on_portal = true;
        $plan->save();

        $plainToken = 'cust_bot_tok_' . Str::random(16);
        $sub = new Subscriber();
        $sub->username = 'bot_user_1';
        $sub->full_name = 'Bot Test Customer';
        $sub->phone = '9906112200';
        $sub->password = bcrypt('secret123');
        $sub->api_token = hash('sha256', $plainToken);
        $sub->plan_id = $plan->id;
        $sub->monthly_price = 999;
        $sub->status = 'Active';
        $sub->expiry_date = now()->subDays(2)->toDateString();
        $sub->save();

        $headers = ['Authorization' => 'Bearer ' . $plainToken];

        // Case 1: Expired plan triggers critical Plan Expired root cause + billing action
        $expiredResp = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', ['message' => 'Why is my internet not working?'])
            ->assertOk()
            ->json();
        $this->assertSame('critical', $expiredResp['overall_health']);
        $this->assertStringContainsString('Expired', (string) $expiredResp['root_cause']);
        $this->assertSame('billing', $expiredResp['suggested_actions'][0]['action'] ?? null);

        // Case 2: Renew plan & add OLT LOS alarm -> diagnoses Red LOS / Fiber Disconnected
        $sub->expiry_date = now()->addDays(20)->toDateString();
        $sub->save();

        $olt = \App\Models\Olt::create([
            'name' => 'Pulwama-OLT-Bot',
            'ip_address' => '192.168.77.250',
            'vendor' => 'Nokia',
            'is_active' => true,
        ]);
        $onu = \App\Models\OltDiscoveredOnu::create([
            'olt_id' => $olt->id,
            'pon_port' => '1/1/1/1',
            'ont_id' => '5',
            'serial_number' => 'ALCLBOTTEST1',
            'subscriber_id' => $sub->id,
            'los_alarm' => true,
            'oper_status' => 'offline',
            'rx_power' => '-35.0',
            'removal_pending' => false,
        ]);

        $losResp = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', ['message' => 'Internet down'])
            ->assertOk()
            ->json();
        $this->assertSame('critical', $losResp['overall_health']);
        $this->assertStringContainsString('LOS', (string) $losResp['root_cause']);
        $this->assertSame('create_ticket', $losResp['suggested_actions'][0]['action'] ?? null);

        // Case 3: Healthy fiber + MikroTik online + Billing Q&A answers with plan & GST details
        $onu->update(['los_alarm' => false, 'oper_status' => 'online', 'rx_power' => '-19.1']);
        $mockMikrotik = \Mockery::mock(\App\Services\MikrotikService::class);
        $mockMikrotik->shouldReceive('getSubscriberLiveSpeed')->andReturn([
            'status' => 'online',
            'mikrotik_connected' => true,
            'connection_type' => 'static',
            'ping_ms' => 3,
            'current_download' => 18.4,
            'current_upload' => 4.2,
        ]);
        $this->app->instance(\App\Services\MikrotikService::class, $mockMikrotik);

        $billResp = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', ['message' => 'What is my plan renewal price and expiry?'])
            ->assertOk()
            ->json();
        $this->assertSame('healthy', $billResp['overall_health']);
        $this->assertStringContainsString('Fiber Pro 150M', (string) $billResp['reply']);
        $this->assertStringContainsString('20 day', (string) $billResp['reply']);
        $this->assertSame('Aarav • ABSNET Care Desk', $billResp['agent_name']);

        // Case 4: Line is healthy (-19.1 dBm, 3 ms ping) yet customer reports no internet -> human guidance + Turn-2 NOC escalation
        $hinglishTurn1 = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', ['message' => 'Mera internet nahi chal raha'])
            ->assertOk()
            ->json();
        $this->assertSame('healthy', $hinglishTurn1['overall_health']);
        $this->assertStringContainsString('-19.1 dBm', (string) $hinglishTurn1['reply']);
        $this->assertStringContainsString('3 ms', (string) $hinglishTurn1['reply']);
        $this->assertNotEmpty($hinglishTurn1['follow_up_prompts'] ?? []);

        $hinglishTurn2 = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', [
                'message' => 'Restart kar liya, phir bhi nahi chala',
                'history' => [
                    ['role' => 'user', 'text' => 'Mera internet nahi chal raha'],
                    ['role' => 'agent', 'text' => (string) $hinglishTurn1['reply']],
                ],
            ])
            ->assertOk()
            ->json();
        $createAction = collect($hinglishTurn2['suggested_actions'] ?? [])->firstWhere('action', 'create_ticket');
        $this->assertNotNull($createAction);
        $this->assertStringContainsString('Live Care Telemetry Snapshot', (string) ($createAction['payload']['description'] ?? ''));

        // Case 5: Truthfulness check when no OLT mapped and NAS poll unavailable -> honest 'info' statuses, zero fake alerts
        $onu->delete();
        $mockMikrotikDown = \Mockery::mock(\App\Services\MikrotikService::class);
        $mockMikrotikDown->shouldReceive('getSubscriberLiveSpeed')->andReturn([
            'status' => 'offline',
            'mikrotik_connected' => false,
            'ping_ms' => 0,
        ]);
        $this->app->instance(\App\Services\MikrotikService::class, $mockMikrotikDown);

        $honestResp = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', ['message' => 'Check my connection'])
            ->assertOk()
            ->json();
        $this->assertSame('info', $honestResp['checks'][1]['status'] ?? null);
        $this->assertSame('info', $honestResp['checks'][3]['status'] ?? null);

        // Case 6: Listen-First opening greeting + Intent-First dispatch + Assigned OLT ONT visible without TR-069 ACS
        $greetResp = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', [])
            ->assertOk()
            ->json();
        $this->assertSame('Listening to Customer', $greetResp['root_cause']);
        $this->assertSame([], $greetResp['checks']);

        $ont2 = \App\Models\OltDiscoveredOnu::create([
            'olt_id' => $olt->id,
            'pon_port' => '1/1/1/2',
            'ont_id' => '7',
            'serial_number' => 'ALCLVISIBLE99',
            'vendor' => 'Nokia',
            'subscriber_id' => $sub->id,
            'los_alarm' => false,
            'oper_status' => 'online',
            'rx_power' => '-18.4',
            'removal_pending' => false,
        ]);
        $ontAskResp = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', ['message' => 'Show my assigned ONT serial'])
            ->assertOk()
            ->json();
        $this->assertStringContainsString('ALCLVISIBLE99', (string) $ontAskResp['reply']);

        $wifiResp = $this->withHeaders($headers)
            ->getJson('/api/customer/wifi')
            ->assertOk()
            ->json();
        $this->assertFalse($wifiResp['has_router']);
        $this->assertTrue($wifiResp['has_ont']);
        $this->assertSame('ALCLVISIBLE99', $wifiResp['assigned_ont']['serial_number'] ?? null);
        $this->assertSame('-18.4', (string) ($wifiResp['assigned_ont']['rx_power'] ?? ''));

        // PortalWifiController links ACS device by OLT ONT serial when ACS device exists
        $acsForOnt = \App\Models\AcsDevice::create([
            'serial_number' => 'ALCLVISIBLE99',
            'manufacturer' => 'Nokia',
            'model_name' => 'G-2425G-A',
            'status' => 'online',
        ]);
        $resolvedAcs = app(\App\Http\Controllers\PortalWifiController::class)->getSubscriberAcsDevice($sub->fresh());
        $this->assertNotNull($resolvedAcs);
        $this->assertSame($acsForOnt->id, $resolvedAcs->id);
    }

    public function test_login_deterministically_prefers_active_ont_linked_subscriber_and_exposes_wireless_ap_status(): void
    {
        $olt = \App\Models\Olt::create([
            'name' => 'Pulwama-OLT',
            'ip_address' => '192.168.77.250',
            'vendor' => 'Nokia',
            'status' => 'Online',
        ]);

        // Unlinked suspended/older row sharing same mobile phone
        $oldUnlinked = new Subscriber();
        $oldUnlinked->username = 'legacy_7006123456';
        $oldUnlinked->full_name = 'Legacy Account';
        $oldUnlinked->phone = '7006123456';
        $oldUnlinked->password = bcrypt('secret123');
        $oldUnlinked->status = 'Inactive';
        $oldUnlinked->save();

        // Active OLT-linked row sharing same mobile phone
        $activeLinked = new Subscriber();
        $activeLinked->username = 'primary_user';
        $activeLinked->full_name = 'Primary Customer';
        $activeLinked->phone = '+917006123456';
        $activeLinked->password = bcrypt('secret123');
        $activeLinked->status = 'Active';
        $activeLinked->save();

        \App\Models\OltDiscoveredOnu::create([
            'olt_id' => $olt->id,
            'pon_port' => '1/1/1/1',
            'ont_id' => '5',
            'serial_number' => 'ALCLPRIMARY01',
            'vendor' => 'Nokia',
            'subscriber_id' => $activeLinked->id,
            'los_alarm' => false,
            'oper_status' => 'online',
            'rx_power' => '-19.1',
            'removal_pending' => false,
        ]);

        $loginResp = $this->postJson('/api/customer/login', [
            'username' => '7006123456',
            'password' => 'secret123',
        ])->assertOk()->json();

        $this->assertSame($activeLinked->id, $loginResp['customer']['id'] ?? null);
        $this->assertSame('ALCLPRIMARY01', $loginResp['customer']['ont_serial'] ?? null);

        // Wireless subscriber with sector AP Online -> dashboard & wifi report wireless_ap available
        $ap = \App\Models\Device::create([
            'name' => 'Pulwama-North-Sector-1',
            'connection_type' => 'Wireless',
            'device_type' => 'Access Point',
            'ssid' => 'ABSNET-AIR-N1',
            'frequency' => '5 GHz',
            'ip_address' => '10.20.30.10',
            'status' => 'Online',
        ]);

        $wToken = 'cust_wireless_' . Str::random(16);
        $wSub = new Subscriber();
        $wSub->username = 'wisp_user_1';
        $wSub->full_name = 'Aarif Wireless';
        $wSub->phone = '9906001122';
        $wSub->password = bcrypt('secret123');
        $wSub->api_token = hash('sha256', $wToken);
        $wSub->status = 'Active';
        $wSub->connection_type = 'Wireless';
        $wSub->wireless_ap_id = $ap->id;
        $wSub->wireless_signal = '-56 dBm';
        $wSub->wireless_cpe_ip = '10.20.30.115';
        $wSub->save();

        $mockMk = \Mockery::mock(\App\Services\MikrotikService::class);
        $mockMk->shouldReceive('getSubscriberLiveSpeed')->andReturn([
            'status' => 'online',
            'download_mbps' => 50,
            'upload_mbps' => 50,
            'current_download' => 12.0,
            'current_upload' => 3.5,
            'ping_ms' => 4,
            'utilization_percent' => 24.0,
        ]);
        $this->app->instance(\App\Services\MikrotikService::class, $mockMk);

        $wHdr = ['Authorization' => 'Bearer ' . $wToken];
        $dashJson = $this->withHeaders($wHdr)->getJson('/api/customer/dashboard')->assertOk()->json();
        $this->assertTrue($dashJson['customer']['wireless_ap_available'] ?? false);
        $this->assertSame('Pulwama-North-Sector-1', $dashJson['wireless_ap']['name'] ?? null);
        $this->assertTrue($dashJson['wireless_ap']['available'] ?? false);

        $wifiJson = $this->withHeaders($wHdr)->getJson('/api/customer/wifi')->assertOk()->json();
        $this->assertTrue($wifiJson['wireless_ap']['available'] ?? false);
        $this->assertSame('ABSNET-AIR-N1', $wifiJson['wireless_ap']['ssid'] ?? null);

        // When Wireless AP goes Offline, API reports available=false
        $ap->update(['status' => 'Offline']);
        $dashDownJson = $this->withHeaders($wHdr)->getJson('/api/customer/dashboard')->assertOk()->json();
        $this->assertFalse($dashDownJson['wireless_ap']['available'] ?? true);
        $this->assertSame('Wireless AP Offline', $dashDownJson['wireless_ap']['status_label'] ?? null);
    }

    public function test_wifi_host_extraction_merges_associated_devices_and_upgrades_stale_hosts(): void
    {
        $sub = new Subscriber();
        $sub->username = 'shop_wifi_test';
        $sub->full_name = 'SHOP WIFI';
        $sub->password = bcrypt('secret123');
        $sub->status = 'Active';
        $sub->save();

        $dev = \App\Models\AcsDevice::create([
            'subscriber_id' => $sub->id,
            'serial_number' => 'HWTC93220D2E',
            'manufacturer' => 'Huawei',
            'model_name' => 'FS-HGR2001VW-D',
            'status' => 'online',
            'last_inform' => now(),
        ]);

        // Blocked MAC from history + 1 wired host in Hosts.Host + 1 Wi-Fi client ONLY in AssociatedDevice + 1 stale active=0 host that IS associated on 5G
        app(\App\Services\BuiltinAcsService::class)->storeParameters($dev->id, [
            '_acs.blocked_macs' => json_encode(['AA:BB:CC:DD:EE:FF']),
            '_acs.blocked_host_profiles' => json_encode(['AA:BB:CC:DD:EE:FF' => ['name' => 'Old Guest', 'ip' => '192.168.120.20']]),
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.1.MACAddress' => 'b8:85:84:a1:a9:83',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.1.IPAddress' => '192.168.120.129',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.1.HostName' => '',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.1.Active' => '1',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.1.InterfaceType' => 'Ethernet',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.2.MACAddress' => '11:22:33:44:55:66',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.2.IPAddress' => '192.168.120.33',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.2.HostName' => 'LivingRoom-TV',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.2.Active' => '0',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host.2.InterfaceType' => '802.11ac',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID' => 'SHOP_WIFI_2G',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.Channel' => '6',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.AssociatedDevice.1.AssociatedDeviceMACAddress' => '02:e3:df:8b:fd:08',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.AssociatedDevice.1.AssociatedDeviceIPAddress' => '192.168.120.2',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.5.SSID' => 'SHOP_WIFI_5G',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.5.Channel' => '36',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.5.AssociatedDevice.1.AssociatedDeviceMACAddress' => '11:22:33:44:55:66',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.5.AssociatedDevice.1.AssociatedDeviceIPAddress' => '192.168.120.33',
        ]);

        $extracted = app(\App\Http\Controllers\PortalWifiController::class)->loadWifiDetails($dev->fresh());
        $hosts = $extracted['hosts'];

        $this->assertCount(4, $hosts);
        $activeMacs = array_values(array_map(
            fn ($h) => $h['mac'],
            array_filter($hosts, fn ($h) => ($h['active'] ?? '0') === '1' && empty($h['blocked']))
        ));
        $this->assertContains('B8:85:84:A1:A9:83', $activeMacs);
        $this->assertContains('02:E3:DF:8B:FD:08', $activeMacs);
        $this->assertContains('11:22:33:44:55:66', $activeMacs);
        // Active hosts sorted before blocked host
        $this->assertSame('AA:BB:CC:DD:EE:FF', $hosts[3]['mac']);
        $this->assertTrue($hosts[3]['blocked']);

        // RefreshWiFi2G refreshes BOTH WLANConfiguration and Hosts subtrees
        $builtin = app(\App\Services\BuiltinAcsService::class);
        $refl = new \ReflectionMethod($builtin, 'resolveTaskNames');
        $refl->setAccessible(true);
        $task = (object) ['command' => 'RefreshWiFi2G', 'value' => '{}'];
        $resolved = $refl->invoke($builtin, $dev, $task);
        $this->assertContains('InternetGatewayDevice.LANDevice.1.WLANConfiguration.', $resolved);
        $this->assertContains('InternetGatewayDevice.LANDevice.1.Hosts.', $resolved);
    }
}
