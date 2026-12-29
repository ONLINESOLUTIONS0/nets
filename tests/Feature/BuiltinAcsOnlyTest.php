<?php

namespace Tests\Feature;

use App\Models\AcsDevice;
use App\Models\Setting;
use App\Models\User;
use App\Services\GenieAcsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BuiltinAcsOnlyTest extends TestCase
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

    private function createAdmin(): User
    {
        return User::create([
            'username'  => 'acs_admin_' . rand(100, 999),
            'full_name' => 'ACS Admin',
            'password'  => Hash::make('secret123'),
            'role'      => 'Admin',
            'is_admin'  => true,
            'is_active' => true,
        ]);
    }

    public function test_acs_service_always_runs_in_builtin_mode_even_with_legacy_settings(): void
    {
        Setting::updateOrCreate(['key' => 'acs_mode'], ['value' => 'genieacs', 'group' => 'acs_server']);
        Setting::updateOrCreate(['key' => 'acs_url'], ['value' => 'http://103.136.37.130:7557', 'group' => 'acs_server']);

        $service = app(GenieAcsService::class);
        $this->assertSame('builtin', $service->mode());
        $this->assertTrue($service->isBuiltin());

        $summary = $service->getOverviewSummary();
        $this->assertSame('builtin', $summary['mode']);
        $this->assertNull($summary['ui_url']);
        $this->assertSame('Built-in TR-069 ACS', $summary['nbi_url']);
        $this->assertStringContainsString('/api/cwmp', $summary['cwmp_url']);
        $this->assertArrayNotHasKey('presets', $summary);
        $this->assertArrayNotHasKey('provisions', $summary);
    }

    public function test_settings_update_clears_legacy_external_acs_fields_and_test_endpoint_uses_builtin(): void
    {
        $admin = $this->createAdmin();

        Setting::updateOrCreate(['key' => 'acs_mode'], ['value' => 'auto', 'group' => 'acs_server']);
        Setting::updateOrCreate(['key' => 'acs_url'], ['value' => 'http://103.136.37.130:7557', 'group' => 'acs_server']);
        Setting::updateOrCreate(['key' => 'acs_username'], ['value' => 'olduser', 'group' => 'acs_server']);
        Setting::updateOrCreate(['key' => 'acs_password'], ['value' => 'oldpass', 'group' => 'acs_server']);

        $resp = $this->actingAs($admin)->post(route('settings.acs-server.update'), [
            'acs_cr_username'     => 'absnet_cr',
            'acs_cr_password'     => 'StrongPass123',
            'acs_inform_interval' => 300,
        ]);
        $resp->assertRedirect();

        $this->assertSame('builtin', Setting::where('key', 'acs_mode')->value('value'));
        $this->assertSame('', Setting::where('key', 'acs_url')->value('value'));
        $this->assertSame('', Setting::where('key', 'acs_username')->value('value'));
        $this->assertSame('', Setting::where('key', 'acs_password')->value('value'));
        $this->assertSame('300', Setting::where('key', 'acs_inform_interval')->value('value'));

        $testResp = $this->actingAs($admin)->postJson(route('settings.acs-server.test'));
        $testResp->assertOk()
            ->assertJson(['success' => true]);
        $msg = (string) $testResp->json('message');
        $this->assertStringContainsString('Built-in TR-069 ACS active', $msg);
        $this->assertStringNotContainsString('GenieACS', $msg);
    }

    public function test_acs_control_center_settings_and_olt_views_have_no_genieacs_references(): void
    {
        $admin = $this->createAdmin();

        $cpe = AcsDevice::create([
            'serial_number' => 'ALCLTEST0001',
            'mac_address'   => 'AA:BB:CC:11:22:33',
            'ip_address'    => '10.100.100.55',
            'manufacturer'  => 'Nokia',
            'model_name'    => 'G-2425G-A',
            'status'        => 'online',
            'last_inform'   => now(),
        ]);

        $acsPage = $this->actingAs($admin)->get(route('acs-devices.index'));
        $acsPage->assertOk();
        $acsHtml = $acsPage->getContent();
        $this->assertStringContainsString('TR-069 Built-in ACS Control', $acsHtml);
        $this->assertStringContainsString('Sync Built-in ACS', $acsHtml);
        $this->assertStringNotContainsString('GenieACS', $acsHtml);
        $this->assertStringNotContainsString(':7557', $acsHtml);
        $this->assertStringNotContainsString('3000/#!/', $acsHtml);

        $settingsPage = $this->actingAs($admin)->get(route('settings.acs-server'));
        $settingsPage->assertOk();
        $settingsHtml = $settingsPage->getContent();
        $this->assertStringContainsString('Built-in Laravel TR-069 ACS (/api/cwmp)', $settingsHtml);
        $this->assertStringNotContainsString('GenieACS', $settingsHtml);
        $this->assertStringNotContainsString(':7557', $settingsHtml);

        // Built-in refresh-all, task cancel, and fault clear work directly on DB queue
        $this->actingAs($admin)->post(route('acs-devices.refresh-all'))->assertRedirect();
        $taskId = DB::table('acs_tasks')->where('device_id', $cpe->id)->value('id');
        $this->assertNotNull($taskId);

        $this->actingAs($admin)->delete(route('acs-devices.tasks.destroy', (string) $taskId))->assertRedirect();
        $this->assertSame('cancelled', DB::table('acs_tasks')->where('id', $taskId)->value('status'));

        $failedId = DB::table('acs_tasks')->insertGetId([
            'device_id'  => $cpe->id,
            'command'    => 'get_values',
            'parameter'  => 'Simulated timeout',
            'status'     => 'failed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($admin)->delete(route('acs-devices.faults.destroy', (string) $failedId))->assertRedirect();
        $this->assertSame('fault_cleared', DB::table('acs_tasks')->where('id', $failedId)->value('status'));

        $failedTwoId = DB::table('acs_tasks')->insertGetId([
            'device_id'  => $cpe->id,
            'command'    => 'reboot',
            'parameter'  => 'Another simulated fault',
            'status'     => 'failed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($admin)->delete(route('acs-devices.faults.clear'))->assertRedirect();
        $this->assertSame('fault_cleared', DB::table('acs_tasks')->where('id', $failedTwoId)->value('status'));

        $oltCreateBlade = file_get_contents(resource_path('views/olts/create.blade.php'));
        $oltOnuBlade = file_get_contents(resource_path('views/olts/onu.blade.php'));
        $this->assertStringNotContainsStringIgnoringCase('GenieACS', (string) $oltCreateBlade);
        $this->assertStringNotContainsStringIgnoringCase('GenieACS', (string) $oltOnuBlade);
    }

    public function test_settings_update_persists_connection_request_proxy_and_service_reads_it(): void
    {
        $admin = $this->createAdmin();

        $resp = $this->actingAs($admin)->post(route('settings.acs-server.update'), [
            'acs_cr_username'     => 'absnet_cr',
            'acs_cr_password'     => 'StrongPass123',
            'acs_cr_proxy'        => 'socks4://192.168.77.16:1080',
            'acs_inform_interval' => 300,
        ]);
        $resp->assertRedirect();

        $this->assertSame('socks4://192.168.77.16:1080', Setting::where('key', 'acs_cr_proxy')->value('value'));
        $this->assertSame('socks4://192.168.77.16:1080', app(\App\Services\BuiltinAcsService::class)->crProxy());

        $settingsHtml = $this->actingAs($admin)->get(route('settings.acs-server'))->assertOk()->getContent();
        $this->assertStringContainsString('acs_cr_proxy', $settingsHtml);
        $this->assertStringContainsString('socks4://192.168.77.16:1080', $settingsHtml);
    }

    public function test_connection_request_uses_configured_proxy_for_management_subnet(): void
    {
        Setting::updateOrCreate(['key' => 'acs_cr_proxy'], ['value' => 'socks4://192.168.77.16:1080', 'group' => 'acs_server']);
        Setting::updateOrCreate(['key' => 'acs_cr_username'], ['value' => 'absnet', 'group' => 'acs_server']);
        Setting::updateOrCreate(['key' => 'acs_cr_password'], ['value' => 'absnet123', 'group' => 'acs_server']);

        $cpe = AcsDevice::create([
            'serial_number' => 'ALCLCRPROXY1',
            'ip_address'    => '10.100.100.250',
            'manufacturer'  => 'Nokia',
            'model_name'    => 'G-2425G-A',
            'status'        => 'online',
            'last_inform'   => now(),
        ]);

        DB::table('acs_parameters')->insert([
            'device_id' => $cpe->id,
            'parameter' => 'InternetGatewayDevice.ManagementServer.ConnectionRequestURL',
            'value'     => 'http://10.100.100.250:7547/',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \Illuminate\Support\Facades\Http::fake([
            '10.100.100.250:7547/*' => \Illuminate\Support\Facades\Http::response('', 200),
        ]);

        $res = app(\App\Services\BuiltinAcsService::class)->triggerConnectionRequest($cpe);

        $this->assertTrue((bool) ($res['sent'] ?? false));
        $this->assertSame(200, $res['status'] ?? null);

        \Illuminate\Support\Facades\Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            return str_starts_with($request->url(), 'http://10.100.100.250:7547');
        });
    }

    public function test_full_refresh_names_omits_device_info_wildcard_to_avoid_nokia_session_drops(): void
    {
        $service = app(\App\Services\BuiltinAcsService::class);
        $names = $service->fullRefreshNames('InternetGatewayDevice');

        $this->assertNotContains('InternetGatewayDevice.DeviceInfo.', $names);
        $this->assertContains('InternetGatewayDevice.DeviceInfo.UpTime', $names);
        $this->assertContains('InternetGatewayDevice.DeviceInfo.HardwareVersion', $names);
        $this->assertContains('InternetGatewayDevice.X_ALU_OntOpticalParam.', $names);
        $this->assertContains('InternetGatewayDevice.IPPingDiagnostics.', $names);
        $this->assertContains('InternetGatewayDevice.TraceRouteDiagnostics.', $names);
    }

    public function test_acs_device_show_diagnostics_wan_ztp_status_and_backup_work_cleanly(): void
    {
        $admin = $this->createAdmin();

        $cpe = AcsDevice::create([
            'serial_number' => 'ALCLB40TEST1',
            'mac_address'   => 'AA:BB:CC:44:55:66',
            'ip_address'    => '10.100.100.249',
            'manufacturer'  => 'Nokia',
            'model_name'    => 'G-2425G-A',
            'status'        => 'online',
            'last_inform'   => now(),
        ]);

        $params = [
            'InternetGatewayDevice.X_ALU_OntOpticalParam.RXPower' => '-19.136',
            'InternetGatewayDevice.X_ALU_OntOpticalParam.TXPower' => '2.10',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.X_CT-COM_WANGponLinkConfig.VLANIDMark' => '4002',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.Enable' => '1',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.ConnectionType' => 'IP_Routed',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.AddressingType' => 'Static',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.ExternalIPAddress' => '192.168.66.10',
            'InternetGatewayDevice.IPPingDiagnostics.DiagnosticsState' => 'Complete',
            'InternetGatewayDevice.IPPingDiagnostics.Host' => '8.8.8.8',
            'InternetGatewayDevice.IPPingDiagnostics.NumberOfRepetitions' => '4',
            'InternetGatewayDevice.IPPingDiagnostics.SuccessCount' => '4',
            'InternetGatewayDevice.IPPingDiagnostics.FailureCount' => '0',
            'InternetGatewayDevice.IPPingDiagnostics.MinimumResponseTime' => '18',
            'InternetGatewayDevice.IPPingDiagnostics.AverageResponseTime' => '20',
            'InternetGatewayDevice.IPPingDiagnostics.MaximumResponseTime' => '23',
            'InternetGatewayDevice.TraceRouteDiagnostics.DiagnosticsState' => 'Complete',
            'InternetGatewayDevice.TraceRouteDiagnostics.Host' => '8.8.8.8',
            'InternetGatewayDevice.TraceRouteDiagnostics.ResponseTime' => '2328',
            'InternetGatewayDevice.TraceRouteDiagnostics.RouteHops.1.HopHost' => 'gw.local',
            'InternetGatewayDevice.TraceRouteDiagnostics.RouteHops.1.HopHostAddress' => '192.168.66.1',
            'InternetGatewayDevice.TraceRouteDiagnostics.RouteHops.1.HopRTTimes' => '2',
            'InternetGatewayDevice.TraceRouteDiagnostics.RouteHops.1.HopErrorCode' => '0',
            'InternetGatewayDevice.TraceRouteDiagnostics.RouteHops.2.HopHost' => 'dns.google',
            'InternetGatewayDevice.TraceRouteDiagnostics.RouteHops.2.HopHostAddress' => '8.8.8.8',
            'InternetGatewayDevice.TraceRouteDiagnostics.RouteHops.2.HopRTTimes' => '20',
            'InternetGatewayDevice.TraceRouteDiagnostics.RouteHops.2.HopErrorCode' => '0',
            'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic.DiagnosticsState' => 'Complete',
            'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic.Result.1.SSID' => 'Neighbor5G',
            'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic.Result.1.BSSID' => '11:22:33:44:55:66',
            'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic.Result.1.Channel' => '36',
            'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic.Result.1.SignalStrength' => '-55',
        ];
        foreach ($params as $p => $v) {
            DB::table('acs_parameters')->insert([
                'device_id'  => $cpe->id,
                'parameter'  => $p,
                'value'      => $v,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Verify dashboard view renders optical RX, Ping RTT, TraceRoute hops, Neighboring Wi-Fi, and Backup link
        $showResp = $this->actingAs($admin)->get(route('acs-devices.show', $cpe->id))->assertOk();
        $html = $showResp->getContent();
        $this->assertStringContainsString('-19.136 dBm', $html);
        $this->assertStringContainsString('20 ms', $html);
        $this->assertStringContainsString('2328 ms', $html);
        $this->assertStringContainsString('dns.google', $html);
        $this->assertStringContainsString('Neighbor5G', $html);
        $this->assertStringContainsString(route('acs-devices.backup', $cpe->id), $html);

        // RunPing creates a single queued task (no duplicate row) and sets active_diag flash
        $pingResp = $this->actingAs($admin)->post(route('acs-devices.command', $cpe->id), [
            'command' => 'RunPing',
            'payload' => json_encode(['host' => '1.1.1.1', 'count' => 4]),
        ]);
        $pingResp->assertRedirect()->assertSessionHas('active_diag', function ($diag) {
            return ($diag['tab'] ?? null) === 'ping' && ($diag['cmd'] ?? null) === 'RunPing' && !empty($diag['task_id']);
        });
        $this->assertSame(1, DB::table('acs_tasks')->where('device_id', $cpe->id)->count());
        $this->assertSame('RunPing', DB::table('acs_tasks')->where('device_id', $cpe->id)->value('command'));

        // RunTraceRoute creates a single RunTraceRoute task and nextRpc emits NumberOfTries / MaxHopCount / Timeout SOAP XML
        $traceResp = $this->actingAs($admin)->post(route('acs-devices.command', $cpe->id), [
            'command' => 'RunTraceRoute',
            'payload' => json_encode(['host' => '8.8.4.4']),
        ]);
        $traceResp->assertRedirect()->assertSessionHas('active_diag', function ($diag) {
            return ($diag['tab'] ?? null) === 'traceroute' && ($diag['cmd'] ?? null) === 'RunTraceRoute';
        });
        $this->assertSame(2, DB::table('acs_tasks')->where('device_id', $cpe->id)->count());
        $traceTask = DB::table('acs_tasks')->where('device_id', $cpe->id)->orderByDesc('id')->first();
        $this->assertSame('RunTraceRoute', $traceTask->command);

        // Verify nextRpc SOAP envelope for RunPing includes DataBlockSize and Ping params
        $builtin = app(\App\Services\BuiltinAcsService::class);
        $nextRpcMethod = new \ReflectionMethod($builtin, 'nextRpc');
        $nextRpcMethod->setAccessible(true);
        $pingSoap = $nextRpcMethod->invoke($builtin, $cpe, null)->getContent();
        $this->assertStringContainsString('IPPingDiagnostics.DataBlockSize', (string) $pingSoap);
        $this->assertStringContainsString('1.1.1.1', (string) $pingSoap);
        $traceSoap = $nextRpcMethod->invoke($builtin, $cpe, null)->getContent();
        $this->assertStringContainsString('TraceRouteDiagnostics.MaxHopCount', (string) $traceSoap);
        $this->assertStringContainsString('TraceRouteDiagnostics.Timeout', (string) $traceSoap);
        $this->assertStringContainsString('TraceRouteDiagnostics.NumberOfTries', (string) $traceSoap);
        $this->assertStringContainsString('8.8.4.4', (string) $traceSoap);

        // RunWifiScan uses Nokia X_ALU-COM_NeighboringWiFiDiagnostic path
        $this->actingAs($admin)->post(route('acs-devices.command', $cpe->id), [
            'command' => 'RunWifiScan',
            'payload' => '{}',
        ])->assertRedirect();
        $wifiTask = DB::table('acs_tasks')->where('device_id', $cpe->id)->orderByDesc('id')->first();
        $this->assertStringContainsString('X_ALU-COM_NeighboringWiFiDiagnostic.DiagnosticsState', (string) $wifiTask->value);

        // UpdateWAN skips unsupported Realtek fields and writes Nokia VLANIDMark
        $this->actingAs($admin)->post(route('acs-devices.command', $cpe->id), [
            'command' => 'UpdateWAN',
            'payload' => json_encode([
                'path'         => 'WANConnectionDevice.1.WANIPConnection.1',
                'enable'       => '1',
                'channel_mode' => 'IP_Routed',
                'type'         => 'DHCP',
                'napt'         => true,
                'igmp'         => true,
                'service'      => 1,
                'vlan'         => '100',
            ]),
        ])->assertRedirect();
        $wanTask = DB::table('acs_tasks')->where('device_id', $cpe->id)->orderByDesc('id')->first();
        $this->assertStringContainsString('X_CT-COM_WANGponLinkConfig.VLANIDMark', (string) $wanTask->value);
        $this->assertStringNotContainsString('X_RTK_IGMPProxy', (string) $wanTask->value);
        $this->assertStringNotContainsString('X_RTK_ServiceType', (string) $wanTask->value);

        // ZTP queues SetParameterValues provision task + ztp_refresh GetParameterValues tasks
        $this->actingAs($admin)->post(route('acs-devices.command', $cpe->id), [
            'command' => 'ztp',
            'payload' => '{}',
        ])->assertRedirect();
        $this->assertSame(1, DB::table('acs_tasks')->where('device_id', $cpe->id)->where('command', 'SetParameterValues')->where('value', 'like', '%"tag":"provision"%')->count());
        $this->assertGreaterThan(0, DB::table('acs_tasks')->where('device_id', $cpe->id)->where('value', 'like', '%"tag":"ztp_refresh"%')->count());

        // Diagnostics status endpoint returns structured Ping + RouteHops + Optical JSON
        $statusJson = $this->actingAs($admin)->getJson(
            route('acs-devices.diagnostics-status', $cpe->id) . '?diag=traceroute&task_id=' . $traceTask->id
        )->assertOk()->json();
        $this->assertTrue((bool) ($statusJson['ok'] ?? false));
        $this->assertSame('Complete', $statusJson['diag_state'] ?? null);
        $this->assertCount(2, $statusJson['data']['traceroute_hops'] ?? []);
        $this->assertSame('-19.136 dBm', $statusJson['data']['optical_signal'] ?? null);

        // Backup endpoint streams valid JSON snapshot
        $backupResp = $this->actingAs($admin)->get(route('acs-devices.backup', $cpe->id));
        $backupResp->assertOk();
        $snapshot = json_decode($backupResp->streamedContent(), true);
        $this->assertSame('ALCLB40TEST1', $snapshot['device']['serial_number'] ?? null);
        $this->assertSame(count($params), $snapshot['parameter_count'] ?? null);

        // When completed RunPing still shows Requested, diagnosticsStatus queues one targeted IPPingDiagnostics refresh
        $pingTaskId = DB::table('acs_tasks')->insertGetId([
            'device_id'  => $cpe->id,
            'command'    => 'RunPing',
            'status'     => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('acs_parameters')
            ->where('device_id', $cpe->id)
            ->where('parameter', 'InternetGatewayDevice.IPPingDiagnostics.DiagnosticsState')
            ->update(['value' => 'Requested']);

        $pingStatusJson = $this->actingAs($admin)->getJson(
            route('acs-devices.diagnostics-status', $cpe->id) . '?diag=ping&task_id=' . $pingTaskId
        )->assertOk()->json();
        $this->assertFalse((bool) ($pingStatusJson['ready'] ?? true));
        $this->assertNotEmpty($pingStatusJson['followup_task_id'] ?? null);
        $followUpTask = DB::table('acs_tasks')->where('id', $pingStatusJson['followup_task_id'])->first();
        $this->assertSame('GetParameterValues', $followUpTask->command);
        $this->assertStringContainsString('InternetGatewayDevice.IPPingDiagnostics.', (string) $followUpTask->value);

        // 8 DIAGNOSTICS COMPLETE after RunPing on Nokia must queue ONLY targeted IPPingDiagnostics refresh (never poison batch with WLANConfiguration.1.NeighboringWiFiDiagnostic.)
        DB::table('acs_tasks')->where('device_id', $cpe->id)->update(['status' => 'completed']);
        DB::table('acs_tasks')->insert([
            'device_id'  => $cpe->id,
            'command'    => 'RunPing',
            'value'      => json_encode(['host' => '8.8.8.8', 'count' => 4]),
            'status'     => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $diagCompleteMethod = new \ReflectionMethod(app(\App\Services\BuiltinAcsService::class), 'maybeQueueDiagnosticsRefresh');
        $diagCompleteMethod->setAccessible(true);
        $diagCompleteMethod->invoke(app(\App\Services\BuiltinAcsService::class), $cpe, ['8 DIAGNOSTICS COMPLETE'], 'InternetGatewayDevice');
        $diagRefresh = DB::table('acs_tasks')->where('device_id', $cpe->id)->where('value', 'like', '%"tag":"diag_refresh"%')->orderByDesc('id')->first();
        $this->assertNotNull($diagRefresh);
        $this->assertStringContainsString('InternetGatewayDevice.IPPingDiagnostics.', (string) $diagRefresh->value);
        $this->assertStringNotContainsString('WLANConfiguration.1.NeighboringWiFiDiagnostic', (string) $diagRefresh->value);
    }
}
