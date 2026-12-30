<?php

namespace Tests\Feature;

use App\Models\AcsDevice;
use App\Models\Device;
use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Models\OltZone;
use App\Models\Plan;
use App\Models\Subscriber;
use App\Services\MikrotikService;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class CustomerConnectionStatusTest extends TestCase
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

    private function seedFiberSubscriber(string $tokenSuffix, array $onuAttrs = [], string $acsStatus = 'online'): array
    {
        $zone = OltZone::create([
            'name' => 'Test Zone ' . $tokenSuffix,
            'code' => 'TZ' . substr($tokenSuffix, -4),
            'district' => 'Pulwama',
            'city' => 'Pulwama',
        ]);

        $plan = Plan::create([
            'plan_name' => 'Fiber 100M',
            'category' => 'Residential',
            'download_mbps' => 100,
            'upload_mbps' => 100,
            'monthly_price' => 699,
            'duration_months' => 1,
        ]);

        $sub = Subscriber::create([
            'username' => 'cust_' . $tokenSuffix,
            'full_name' => 'Test Customer ' . $tokenSuffix,
            'phone' => '9906' . substr(str_pad(preg_replace('/\D/', '', $tokenSuffix), 6, '1'), 0, 6),
            'password' => Hash::make('secret123'),
            'status' => 'Active',
            'connection_type' => 'Optical Fiber',
            'plan_id' => $plan->id,
            'zone_id' => $zone->id,
            'static_ip' => '192.168.66.150',
        ]);
        $token = 'tok-' . $tokenSuffix;
        $sub->api_token = hash('sha256', $token);
        $sub->save();

        $olt = Olt::create([
            'zone_id' => $zone->id,
            'name' => 'Nokia-OLT-Pulwama',
            'ip_address' => '192.168.77.250',
            'vendor' => 'Nokia',
            'status' => 'online',
            'protocol' => 'telnet',
        ]);

        $onu = OltDiscoveredOnu::create(array_merge([
            'olt_id' => $olt->id,
            'subscriber_id' => $sub->id,
            'zone_id' => $zone->id,
            'pon_port' => '1/1/1/1',
            'ont_id' => 3,
            'serial_number' => 'ALCLTEST' . $tokenSuffix,
            'status' => 'authorized',
            'oper_status' => 'online',
            'rx_power' => '-18.5 dBm',
            'los_alarm' => false,
            'dying_gasp' => false,
            'removal_pending' => false,
        ], $onuAttrs));

        $acs = AcsDevice::create([
            'subscriber_id' => $sub->id,
            'serial_number' => $onu->serial_number,
            'ip_address' => '10.100.100.240',
            'manufacturer' => 'Nokia',
            'model_name' => 'G-2425G-A',
            'status' => $acsStatus,
            'last_inform' => now()->subSeconds(20),
        ]);

        return compact('sub', 'token', 'olt', 'onu', 'acs');
    }

    private function mockMikrotikSpeed(bool $online, int $dlBps = 0, int $ulBps = 0): void
    {
        $mock = Mockery::mock(MikrotikService::class);
        $mock->shouldReceive('setupConnectionForSubscriber')->andReturn(false);
        $mock->shouldReceive('getSubscriberLiveSpeed')->andReturn([
            'status' => $online ? 'online' : 'offline',
            'download_mbps' => 100.0,
            'upload_mbps' => 100.0,
            'current_download' => round($dlBps / 1000000, 3),
            'current_upload' => round($ulBps / 1000000, 3),
            'current_download_bps' => $dlBps,
            'current_upload_bps' => $ulBps,
            'session_download_bytes' => 0,
            'session_upload_bytes' => 0,
            'arp_l2_dead' => !$online,
            'mikrotik_connected' => true,
            'ping_ms' => $online ? 2 : 0,
            'max_download' => 100.0,
            'max_upload' => 100.0,
            'utilization_percent' => 0.0,
        ]);
        $this->app->instance(MikrotikService::class, $mock);
    }

    private function assertNoNocJargon(array $connState): void
    {
        $haystack = ($connState['reason_label'] ?? '') . ' ' . ($connState['reason_detail'] ?? '');
        foreach (['OLT', 'PON', 'FAT', 'dBm', '10.100.', '192.168.'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $haystack);
        }
    }

    public function test_fiber_los_is_consistent_across_dashboard_speed_and_wifi_endpoints(): void
    {
        $seed = $this->seedFiberSubscriber('los01', [
            'oper_status' => 'los',
            'los_alarm' => true,
            'dying_gasp' => false,
            'rx_power' => '-40.0 dBm',
        ]);
        $this->mockMikrotikSpeed(false);
        $headers = ['Authorization' => 'Bearer ' . $seed['token']];

        foreach (['/api/customer/dashboard', '/api/customer/speed/live', '/api/customer/wifi'] as $uri) {
            $resp = $this->withHeaders($headers)->getJson($uri);
            $resp->assertOk()
                ->assertJsonPath('is_online', false)
                ->assertJsonPath('connection_state.is_online', false)
                ->assertJsonPath('connection_state.status_key', 'fiber_los')
                ->assertJsonPath('connection_state.reason_label', 'Fiber LOS')
                ->assertJsonPath('connection_state.badge_label', 'FIBER LOS');
            $this->assertNoNocJargon($resp->json('connection_state'));
        }
    }

    public function test_power_issue_dying_gasp_is_reported_cleanly_across_endpoints(): void
    {
        $seed = $this->seedFiberSubscriber('pwr02', [
            'oper_status' => 'power_fail',
            'los_alarm' => false,
            'dying_gasp' => true,
        ]);
        $this->mockMikrotikSpeed(false);
        $headers = ['Authorization' => 'Bearer ' . $seed['token']];

        foreach (['/api/customer/dashboard', '/api/customer/speed/live', '/api/customer/wifi'] as $uri) {
            $resp = $this->withHeaders($headers)->getJson($uri);
            $resp->assertOk()
                ->assertJsonPath('is_online', false)
                ->assertJsonPath('connection_state.status_key', 'power_issue')
                ->assertJsonPath('connection_state.reason_label', 'Power Issue')
                ->assertJsonPath('connection_state.badge_label', 'POWER ISSUE');
            $this->assertNoNocJargon($resp->json('connection_state'));
        }
    }

    public function test_power_high_attenuation_warning_is_reported_without_false_offline(): void
    {
        $seed = $this->seedFiberSubscriber('rx28', [
            'oper_status' => 'online',
            'los_alarm' => false,
            'dying_gasp' => false,
            'rx_power' => '-28.40 dBm',
        ], 'online');
        $this->mockMikrotikSpeed(true, 2500000, 500000);
        $headers = ['Authorization' => 'Bearer ' . $seed['token']];

        foreach (['/api/customer/dashboard', '/api/customer/speed/live', '/api/customer/wifi'] as $uri) {
            $resp = $this->withHeaders($headers)->getJson($uri);
            $resp->assertOk()
                ->assertJsonPath('is_online', true)
                ->assertJsonPath('connection_state.is_online', true)
                ->assertJsonPath('connection_state.status_key', 'power_high')
                ->assertJsonPath('connection_state.reason_label', 'Power High')
                ->assertJsonPath('connection_state.badge_label', 'POWER HIGH');
            $this->assertNoNocJargon($resp->json('connection_state'));
        }
    }

    public function test_wireless_ap_offline_returns_ap_offline_reason(): void
    {
        $ap = Device::create([
            'name' => 'Sector-Pulwama-North',
            'status' => 'offline',
            'ssid' => 'ABSNET_SECTOR_N',
            'device_type' => 'Access Point',
            'connection_type' => 'Wireless',
            'ip_address' => '10.20.1.5',
        ]);
        $sub = Subscriber::create([
            'username' => 'wisp_991',
            'full_name' => 'Wireless Subscriber',
            'phone' => '9906889900',
            'password' => Hash::make('secret123'),
            'status' => 'Active',
            'connection_type' => 'Wireless',
            'wireless_ap_id' => $ap->id,
            'static_ip' => '192.168.77.88',
        ]);
        $token = 'tok-wisp-991';
        $sub->api_token = hash('sha256', $token);
        $sub->save();

        $this->mockMikrotikSpeed(false);
        $resp = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->getJson('/api/customer/dashboard');
        $resp->assertOk()
            ->assertJsonPath('is_online', false)
            ->assertJsonPath('connection_state.status_key', 'ap_offline')
            ->assertJsonPath('connection_state.reason_label', 'AP Offline');
    }
}
