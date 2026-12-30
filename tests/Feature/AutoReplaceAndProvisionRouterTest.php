<?php

namespace Tests\Feature;

use App\Models\AcsDevice;
use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Models\OltZone;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\BuiltinAcsService;
use App\Services\OltService;
use App\Services\SubscriberRouterProvisioningService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutoReplaceAndProvisionRouterTest extends TestCase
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
            'username'  => 'admin_' . rand(100, 9999),
            'full_name' => 'Portal Admin',
            'password'  => Hash::make('secret123'),
            'role'      => 'Admin',
            'is_admin'  => true,
            'is_active' => true,
        ]);
    }

    private function createOlt(OltZone $zone): Olt
    {
        return Olt::create([
            'zone_id'    => $zone->id,
            'name'       => 'ABSNET PULWAMA OLT',
            'ip_address' => '192.168.77.250',
            'vendor'     => 'Nokia',
            'status'     => 'online',
            'protocol'   => 'ssh',
        ]);
    }

    private function seedNokiaDualWanTree(AcsDevice $dev, string $wanIp = '192.168.66.99'): void
    {
        // Insert TR-069 (WANConnectionDevice.4) FIRST so selection proves it ignores order and filters TR069/VLAN100.
        app(BuiltinAcsService::class)->storeParameters($dev->id, [
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.X_CT-COM_WANGponLinkConfig.VLANIDMark' => '100',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.WANIPConnection.1.Enable' => '1',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.WANIPConnection.1.Name' => '2_TR069_R_VID_100',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.WANIPConnection.1.X_D0542D_ServiceList' => 'TR069',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.WANIPConnection.1.AddressingType' => 'DHCP',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.WANIPConnection.1.ExternalIPAddress' => '10.100.100.245',

            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.X_CT-COM_WANGponLinkConfig.VLANIDMark' => '4002',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.Enable' => '1',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.Name' => '1_INTERNET_R_VID_4002',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.X_D0542D_ServiceList' => 'INTERNET',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.AddressingType' => 'Static',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.ExternalIPAddress' => $wanIp,
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.SubnetMask' => '255.255.255.0',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.DefaultGateway' => '192.168.66.1',
        ]);
    }

    public function test_olt_update_replaces_previous_router_and_queues_static_wan_without_touching_tr069(): void
    {
        $admin = $this->createAdmin();
        $zone  = OltZone::create(['name' => 'Pulwama', 'code' => 'PUL']);
        $olt   = $this->createOlt($zone);

        $oldAcs = AcsDevice::create([
            'serial_number' => 'HWTC93220D2E',
            'mac_address'   => '24:94:93:22:0D:2F',
            'ip_address'    => '192.168.66.5',
            'manufacturer'  => 'Huawei',
            'model_name'    => 'EG8141A5',
            'status'        => 'offline',
        ]);

        $sub = Subscriber::create([
            'username'        => 'SHOP_WIFI',
            'password'        => Hash::make('subpass'),
            'full_name'       => 'SHOP WIFI',
            'connection_type' => 'Static',
            'static_ip'       => '192.168.66.5',
            'mac_address'     => '24:94:93:22:0D:2F',
            'acs_device_id'   => $oldAcs->id,
            'zone_id'         => $zone->id,
            'status'          => 'Active',
        ]);
        $oldAcs->update(['subscriber_id' => $sub->id]);

        $oldOnu = OltDiscoveredOnu::create([
            'olt_id'        => $olt->id,
            'pon_port'      => 'GPON 1/1/1/1',
            'ont_id'        => 3,
            'serial_number' => 'HWTC93220D2E',
            'vendor'        => 'HWTC',
            'mac_address'   => '24:94:93:22:0D:2F',
            'name'          => 'SHOP WIFI',
            'subscriber_id' => $sub->id,
            'status'        => 'authorized',
            'oper_status'   => 'offline',
        ]);

        $newAcs = AcsDevice::create([
            'serial_number' => 'ALCLNEW12345',
            'mac_address'   => 'B8:19:04:AA:BB:CC',
            'ip_address'    => '10.100.100.245',
            'manufacturer'  => 'Nokia',
            'model_name'    => 'G-2425G-A',
            'status'        => 'online',
            'last_inform'   => now(),
        ]);
        $this->seedNokiaDualWanTree($newAcs);

        $newOnu = OltDiscoveredOnu::create([
            'olt_id'          => $olt->id,
            'pon_port'        => 'GPON 1/1/1/1',
            'ont_id'          => 19,
            'serial_number'   => 'ALCLNEW12345',
            'vendor'          => 'ALCL',
            'mac_address'     => 'B8:19:04:AA:BB:CC',
            'vlan'            => 4002,
            'connection_mode' => 'Route',
            'wan_mode'        => 'static',
            'status'          => 'authorized',
            'oper_status'     => 'online',
        ]);

        $resp = $this->actingAs($admin)->post(route('olts.onus.update', [$olt->id, $newOnu->id]), [
            'name'            => 'SHOP WIFI',
            'subscriber_id'   => $sub->id,
            'connection_mode' => 'Route',
            'wan_mode'        => 'static',
            'tr069_enabled'   => '1',
        ]);
        $resp->assertRedirect();
        $this->assertStringContainsString('Replaced old router (HWTC93220D2E)', (string) session('success'));

        // Old ONU & old ACS device detached cleanly
        $this->assertNull($oldOnu->fresh()->subscriber_id);
        $this->assertNull($oldOnu->fresh()->name);
        $this->assertNull($oldAcs->fresh()->subscriber_id);

        // New ONU, new ACS device, subscriber.acs_device_id & MAC updated cleanly
        $this->assertSame($sub->id, $newOnu->fresh()->subscriber_id);
        $this->assertSame($sub->id, $newAcs->fresh()->subscriber_id);
        $this->assertSame($newAcs->id, $sub->fresh()->acs_device_id);
        $this->assertSame('B8:19:04:AA:BB:CC', $sub->fresh()->mac_address);

        // WAN SetParameterValues queued ONLY on WANConnectionDevice.1 (never WANConnectionDevice.4 / TR069)
        $task = DB::table('acs_tasks')
            ->where('device_id', $newAcs->id)
            ->where('command', 'SetParameterValues')
            ->orderByDesc('id')
            ->first();
        $this->assertNotNull($task);
        $val = json_decode((string) $task->value, true);
        $this->assertSame('wan_auto_provision', $val['tag'] ?? null);
        $flatSet = [];
        foreach ($val['params'] as $p) {
            $flatSet[$p[0]] = $p[1];
        }
        $this->assertSame('Static', $flatSet['InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.AddressingType'] ?? null);
        $this->assertSame('192.168.66.5', $flatSet['InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.ExternalIPAddress'] ?? null);
        $this->assertSame('255.255.255.0', $flatSet['InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.SubnetMask'] ?? null);
        $this->assertSame('192.168.66.1', $flatSet['InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.DefaultGateway'] ?? null);
        $this->assertSame('8.8.8.8,1.1.1.1', $flatSet['InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.DNSServers'] ?? null);
        $this->assertStringNotContainsString('WANConnectionDevice.4', (string) $task->value);

        // After marking provision done, periodic Inform / re-check must NOT queue duplicate SetParameterValues
        app(BuiltinAcsService::class)->storeParameters($newAcs->id, [
            '_acs.wan_provision_hash'     => $val['hash'],
            '_acs.wan_provisioned_sub_id' => (string) $sub->id,
        ]);
        DB::table('acs_tasks')->where('id', $task->id)->update(['status' => 'completed']);

        $recheck = app(SubscriberRouterProvisioningService::class)->provisionSubscriberWanIfLinked($newAcs->fresh());
        $this->assertSame('already_synced', $recheck['status'] ?? null);
        $this->assertSame(1, DB::table('acs_tasks')->where('device_id', $newAcs->id)->where('command', 'SetParameterValues')->count());
    }

    public function test_olt_authorize_and_link_clear_stale_acs_and_arm_waiting_state_when_new_router_not_in_acs(): void
    {
        $admin = $this->createAdmin();
        $zone  = OltZone::create(['name' => 'Pulwama', 'code' => 'PUL']);
        $olt   = $this->createOlt($zone);
        Setting::updateOrCreate(['key' => 'olt_write_mode'], ['value' => 'dry_run', 'group' => 'olt_automation']);

        $oldAcs = AcsDevice::create([
            'serial_number' => 'HWTC93220D2E',
            'mac_address'   => '24:94:93:22:0D:2F',
            'status'        => 'offline',
        ]);
        $sub = Subscriber::create([
            'username'        => 'SHOP_WIFI_627',
            'password'        => Hash::make('subpass'),
            'full_name'       => 'SHOP WIFI',
            'connection_type' => 'Static',
            'static_ip'       => '192.168.66.5',
            'mac_address'     => '24:94:93:22:0D:2F',
            'acs_device_id'   => $oldAcs->id,
            'zone_id'         => $zone->id,
            'status'          => 'Active',
        ]);
        $oldAcs->update(['subscriber_id' => $sub->id]);

        $newOnu = OltDiscoveredOnu::create([
            'olt_id'        => $olt->id,
            'pon_port'      => 'GPON 1/1/1/1',
            'ont_id'        => 19,
            'serial_number' => 'ALCLFBCDE554',
            'vendor'        => 'ALCL',
            'mac_address'   => 'B8:19:04:E0:B4:74',
            'vlan'          => 4002,
            'status'        => 'authorized',
            'oper_status'   => 'online',
        ]);

        $resp = $this->actingAs($admin)->post(route('olts.onus.link', [$olt->id, $newOnu->id]), [
            'subscriber_id' => $sub->id,
        ]);
        $resp->assertRedirect();
        $this->assertStringContainsString('Replaced old router (HWTC93220D2E)', (string) session('success'));
        $this->assertStringContainsString('connects to Built-in ACS', (string) session('success'));

        $this->assertNull($oldAcs->fresh()->subscriber_id);
        $this->assertNull($sub->fresh()->acs_device_id);
        $this->assertSame('B8:19:04:E0:B4:74', $sub->fresh()->mac_address);

        // Also ensure OltController::authorizeOnu invokes replacement/arming when in live mode
        Setting::updateOrCreate(['key' => 'olt_write_mode'], ['value' => 'live', 'group' => 'olt_automation']);
        $sub2 = Subscriber::create([
            'username'        => 'AUTH_SWAP',
            'password'        => Hash::make('subpass'),
            'full_name'       => 'Auth Swap User',
            'connection_type' => 'DHCP',
            'acs_device_id'   => $oldAcs->id,
            'mac_address'     => '11:22:33:44:55:66',
            'zone_id'         => $zone->id,
            'status'          => 'Active',
        ]);
        $oldAcs->update(['subscriber_id' => $sub2->id]);
        $unconf = OltDiscoveredOnu::create([
            'olt_id'        => $olt->id,
            'pon_port'      => 'GPON 1/1/1/1',
            'serial_number' => 'ALCLUNCONF88',
            'vendor'        => 'ALCL',
            'mac_address'   => 'C0:11:22:33:44:88',
            'status'        => 'unauthorized',
            'oper_status'   => 'online',
        ]);

        $chkCalls = 0;
        $this->partialMock(OltService::class, function ($mock) use (&$chkCalls) {
            $mock->shouldAllowMockingProtectedMethods();
            $mock->shouldReceive('executeBatchRaw')->andReturnUsing(function (Olt $olt, array $commands) use (&$chkCalls) {
                if (array_key_exists('chk', $commands)) {
                    $chkCalls++;
                    return [
                        'success'   => true,
                        'simulated' => false,
                        'transport' => 'python-ssh',
                        'outputs'   => ['chk' => $chkCalls === 1 ? 'Error : instance does not exist' : 'sernum ALCL:UNCONF88'],
                        'error'     => null,
                    ];
                }
                if (array_key_exists('qos', $commands)) {
                    return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => ['qos' => 'configure qos profiles bandwidth HSI committed-info-rate 0'], 'error' => null];
                }
                return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => array_fill_keys(array_keys($commands), ''), 'error' => null];
            });
            $mock->shouldReceive('recalculatePortCounts')->zeroOrMoreTimes();
        });

        $authResp = $this->actingAs($admin)->post(route('olts.authorize-onu', [$olt->id, $unconf->id]), [
            'ont_id'           => 20,
            'subscriber_id'    => $sub2->id,
            'vlan'             => 4002,
            'download_profile' => 'HSI',
            'upload_profile'   => 'HSI',
            'connection_mode'  => 'Route',
            'wan_mode'         => 'dhcp',
            'tr069_enabled'    => '1',
        ]);
        $authResp->assertRedirect();
        $this->assertStringContainsString('Replaced old router (HWTC93220D2E)', (string) session('success'), 'auth error=' . json_encode(session('error')) . ' errs=' . json_encode(session('errors')?->all()));
        $this->assertNull($oldAcs->fresh()->subscriber_id);
        $this->assertNull($sub2->fresh()->acs_device_id);
        $this->assertSame('C0:11:22:33:44:88', $sub2->fresh()->mac_address);
    }

    public function test_fresh_cwmp_session_auto_links_and_pushes_pppoe_via_addobject_and_blocks_stale_old_router_takeover(): void
    {
        $zone = OltZone::create(['name' => 'Pulwama', 'code' => 'PUL']);
        $olt  = $this->createOlt($zone);

        $staleOldAcs = AcsDevice::create([
            'serial_number' => 'HWTCOLD00001',
            'mac_address'   => '24:94:93:00:00:01',
            'ip_address'    => '10.100.100.200',
            'manufacturer'  => 'Huawei',
            'status'        => 'offline',
        ]);

        $sub = Subscriber::create([
            'username'        => 'shop_ppp_user',
            'password'        => Hash::make('subpass'),
            'pppoe_username'  => 'shop_ppp_user',
            'pppoe_password'  => 'pppoe_pass_99',
            'full_name'       => 'Shop PPPoE Customer',
            'connection_type' => 'PPPoE',
            'mac_address'     => '24:94:93:00:00:01',
            'acs_device_id'   => $staleOldAcs->id,
            'zone_id'         => $zone->id,
            'status'          => 'Active',
        ]);
        $staleOldAcs->update(['subscriber_id' => $sub->id]);

        OltDiscoveredOnu::create([
            'olt_id'          => $olt->id,
            'pon_port'        => 'GPON 1/1/1/2',
            'ont_id'          => 5,
            'serial_number'   => 'ALCLBOOT9988',
            'vendor'          => 'ALCL',
            'mac_address'     => 'A0:9B:17:99:88:77',
            'vlan'            => 4002,
            'subscriber_id'   => $sub->id,
            'connection_mode' => 'Route',
            'wan_mode'        => 'pppoe',
            'status'          => 'authorized',
            'oper_status'     => 'online',
        ]);

        // 1. Fresh 0 BOOTSTRAP Inform from ALCLBOOT9988
        $informXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:cwmp="urn:dslforum-org:cwmp-1-0" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:soapenc="http://schemas.xmlsoap.org/soap/encoding/">
  <soapenv:Header><cwmp:ID soapenv:mustUnderstand="1">inf-1</cwmp:ID></soapenv:Header>
  <soapenv:Body>
    <cwmp:Inform>
      <DeviceId><Manufacturer>Nokia</Manufacturer><OUI>4C0617</OUI><ProductClass>G-2425G-A</ProductClass><SerialNumber>ALCLBOOT9988</SerialNumber></DeviceId>
      <Event soapenc:arrayType="cwmp:EventStruct[1]"><EventStruct><EventCode>0 BOOTSTRAP</EventCode></EventStruct></Event>
      <MaxEnvelopes>1</MaxEnvelopes><CurrentTime>2026-12-30T10:00:00Z</CurrentTime><RetryCount>0</RetryCount>
      <ParameterList soapenc:arrayType="cwmp:ParameterValueStruct[1]">
        <ParameterValueStruct><Name>InternetGatewayDevice.ManagementServer.ConnectionRequestURL</Name><Value xsi:type="xsd:string">http://10.100.100.244:7547/</Value></ParameterValueStruct>
      </ParameterList>
    </cwmp:Inform>
  </soapenv:Body>
</soapenv:Envelope>
XML;

        $r1 = $this->call('POST', '/api/cwmp', [], [], [], ['CONTENT_TYPE' => 'text/xml', 'REMOTE_ADDR' => '10.100.100.244'], $informXml);
        $r1->assertOk();
        $sid = $r1->getCookie('CWMPSID', false)?->getValue();
        $this->assertNotEmpty($sid);

        $newAcs = AcsDevice::where('serial_number', 'ALCLBOOT9988')->first();
        $this->assertNotNull($newAcs);
        $this->assertSame($sub->id, $newAcs->subscriber_id);
        $this->assertSame($newAcs->id, $sub->fresh()->acs_device_id);
        $this->assertNull($staleOldAcs->fresh()->subscriber_id);

        // Mark non-WAN auto_refresh tasks done so nextRpc feeds WANDevice GetParameterValues directly
        DB::table('acs_tasks')
            ->where('device_id', $newAcs->id)
            ->where('status', 'pending')
            ->where('value', 'not like', '%WANDevice.%')
            ->update(['status' => 'completed']);

        // 2. Empty POST -> server sends GetParameterValues for WANDevice.
        $r2 = $this->call('POST', '/api/cwmp', [], ['CWMPSID' => $sid], [], ['CONTENT_TYPE' => 'text/xml'], '');
        $r2->assertOk();
        $this->assertStringContainsString('GetParameterValues', (string) $r2->getContent());
        preg_match('/absnet-(\d+)/', (string) $r2->getContent(), $m);
        $wanTaskId = $m[1] ?? '';

        // 3. CPE replies with stock Nokia WAN tree (WANIPConnection.1 INTERNET VLAN 4002, WANConnectionDevice.4 TR069 VLAN 100)
        $gpvResp = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:cwmp="urn:dslforum-org:cwmp-1-0" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
  <soapenv:Header><cwmp:ID soapenv:mustUnderstand="1">absnet-{$wanTaskId}</cwmp:ID></soapenv:Header>
  <soapenv:Body>
    <cwmp:GetParameterValuesResponse>
      <ParameterList>
        <ParameterValueStruct><Name>InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.X_CT-COM_WANGponLinkConfig.VLANIDMark</Name><Value xsi:type="xsd:unsignedInt">100</Value></ParameterValueStruct>
        <ParameterValueStruct><Name>InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.WANIPConnection.1.X_D0542D_ServiceList</Name><Value xsi:type="xsd:string">TR069</Value></ParameterValueStruct>
        <ParameterValueStruct><Name>InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.X_CT-COM_WANGponLinkConfig.VLANIDMark</Name><Value xsi:type="xsd:unsignedInt">4002</Value></ParameterValueStruct>
        <ParameterValueStruct><Name>InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.Name</Name><Value xsi:type="xsd:string">1_INTERNET_R_VID_4002</Value></ParameterValueStruct>
        <ParameterValueStruct><Name>InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.X_D0542D_ServiceList</Name><Value xsi:type="xsd:string">INTERNET</Value></ParameterValueStruct>
        <ParameterValueStruct><Name>InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.Enable</Name><Value xsi:type="xsd:boolean">1</Value></ParameterValueStruct>
        <ParameterValueStruct><Name>InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.MACAddress</Name><Value xsi:type="xsd:string">A0:9B:17:99:88:77</Value></ParameterValueStruct>
      </ParameterList>
    </cwmp:GetParameterValuesResponse>
  </soapenv:Body>
</soapenv:Envelope>
XML;
        $r3 = $this->call('POST', '/api/cwmp', [], ['CWMPSID' => $sid], [], ['CONTENT_TYPE' => 'text/xml'], $gpvResp);
        $r3->assertOk();
        $this->assertStringContainsString('<cwmp:AddObject><ObjectName>InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.</ObjectName>', (string) $r3->getContent());
        preg_match('/absnet-(\d+)/', (string) $r3->getContent(), $mAdd);
        $addTaskId = $mAdd[1] ?? '';

        // 4. CPE answers AddObjectResponse -> server immediately responds with SetParameterValues for WANPPPConnection.2
        $addResp = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:cwmp="urn:dslforum-org:cwmp-1-0">
  <soapenv:Header><cwmp:ID soapenv:mustUnderstand="1">absnet-{$addTaskId}</cwmp:ID></soapenv:Header>
  <soapenv:Body>
    <cwmp:AddObjectResponse><InstanceNumber>2</InstanceNumber><Status>0</Status></cwmp:AddObjectResponse>
  </soapenv:Body>
</soapenv:Envelope>
XML;
        $r4 = $this->call('POST', '/api/cwmp', [], ['CWMPSID' => $sid], [], ['CONTENT_TYPE' => 'text/xml'], $addResp);
        $r4->assertOk();
        $xml4 = (string) $r4->getContent();
        $this->assertStringContainsString('SetParameterValues', $xml4);
        $this->assertStringContainsString('WANPPPConnection.2.Username', $xml4);
        $this->assertStringContainsString('shop_ppp_user', $xml4);
        $this->assertStringContainsString('WANIPConnection.1.Enable', $xml4);

        // 5. Stale old router HWTCOLD00001 checking in with old PPPoE/MAC must NOT steal subscriber back
        $staleInform = str_replace(
            ['ALCLBOOT9988', 'Nokia', 'G-2425G-A', '10.100.100.244'],
            ['HWTCOLD00001', 'Huawei', 'EG8141A5', '10.100.100.200'],
            $informXml
        );
        app(BuiltinAcsService::class)->storeParameters($staleOldAcs->id, [
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Username' => 'shop_ppp_user',
        ]);
        $r5 = $this->call('POST', '/api/cwmp', [], [], [], ['CONTENT_TYPE' => 'text/xml'], $staleInform);
        $r5->assertOk();

        $this->assertNull($staleOldAcs->fresh()->subscriber_id);
        $this->assertSame($newAcs->id, $sub->fresh()->acs_device_id);
    }

    public function test_acs_update_and_engineer_api_link_enforce_replacement_and_auto_provision(): void
    {
        $admin = $this->createAdmin();
        $zone  = OltZone::create(['name' => 'Pulwama', 'code' => 'PUL']);
        $olt   = $this->createOlt($zone);

        $sub = Subscriber::create([
            'username'        => 'ENG_USER',
            'password'        => Hash::make('subpass'),
            'full_name'       => 'Engineer Linked Customer',
            'connection_type' => 'Static',
            'static_ip'       => '192.168.66.44',
            'zone_id'         => $zone->id,
            'status'          => 'Active',
        ]);

        $devA = AcsDevice::create([
            'serial_number' => 'ALCLOLD00011',
            'mac_address'   => '11:11:11:11:11:11',
            'manufacturer'  => 'Nokia',
            'status'        => 'online',
            'subscriber_id' => $sub->id,
        ]);
        $this->seedNokiaDualWanTree($devA);
        $sub->update(['acs_device_id' => $devA->id]);

        $devB = AcsDevice::create([
            'serial_number' => 'ALCLNEW00022',
            'mac_address'   => '22:22:22:22:22:22',
            'manufacturer'  => 'Nokia',
            'status'        => 'online',
        ]);
        $this->seedNokiaDualWanTree($devB);

        // Assign devB via AcsDeviceController::update -> replaces devA and queues 192.168.66.44 on devB
        $this->actingAs($admin)->put(route('acs-devices.update', $devB->id), [
            'serial_number' => $devB->serial_number,
            'subscriber_id' => $sub->id,
        ])->assertRedirect();

        $this->assertNull($devA->fresh()->subscriber_id);
        $this->assertSame($sub->id, $devB->fresh()->subscriber_id);
        $this->assertSame($devB->id, $sub->fresh()->acs_device_id);
        $this->assertSame(1, DB::table('acs_tasks')->where('device_id', $devB->id)->where('command', 'SetParameterValues')->count());

        // Engineer API link to third ONU/router replaces devB cleanly
        $engToken = hash('sha256', 'eng-secret-token');
        $admin->update(['api_token' => $engToken]);
        $devC = AcsDevice::create([
            'serial_number' => 'ALCLENG00033',
            'mac_address'   => '33:33:33:33:33:33',
            'manufacturer'  => 'Nokia',
            'status'        => 'online',
        ]);
        $this->seedNokiaDualWanTree($devC);
        $onuC = OltDiscoveredOnu::create([
            'olt_id'        => $olt->id,
            'pon_port'      => 'GPON 1/1/1/3',
            'ont_id'        => 8,
            'serial_number' => 'ALCLENG00033',
            'vendor'        => 'ALCL',
            'mac_address'   => '33:33:33:33:33:33',
            'vlan'          => 4002,
            'status'        => 'authorized',
            'oper_status'   => 'online',
        ]);

        $engResp = $this->withHeaders(['Authorization' => 'Bearer eng-secret-token'])
            ->postJson("/api/engineer/onus/{$onuC->id}/link-subscriber", [
                'subscriber_id' => $sub->id,
            ]);
        $engResp->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('router_replaced', true)
            ->assertJsonPath('acs_provision_status', 'queued');

        $this->assertNull($devB->fresh()->subscriber_id);
        $this->assertSame($devC->id, $sub->fresh()->acs_device_id);
        $this->assertSame('33:33:33:33:33:33', $sub->fresh()->mac_address);
        $this->assertSame(
            1,
            DB::table('acs_tasks')->where('device_id', $devC->id)->where('command', 'SetParameterValues')->count(),
            'tasks=' . json_encode(DB::table('acs_tasks')->get()) . ' devC=' . $devC->id . ' eng=' . $engResp->getContent()
        );
    }
}
