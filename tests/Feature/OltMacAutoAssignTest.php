<?php

namespace Tests\Feature;

use App\Http\Controllers\OltController;
use App\Models\AcsDevice;
use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Models\Subscriber;
use App\Services\OltService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OltMacAutoAssignTest extends TestCase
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

    private function makeSubscriber(string $name, string $mac = '', ?string $ip = null): Subscriber
    {
        return Subscriber::create([
            'username'        => strtolower(preg_replace('/[^a-z0-9]/i', '', $name)) . rand(10, 99),
            'password'        => Hash::make('secret123'),
            'full_name'       => $name,
            'phone'           => '9906' . rand(100000, 999999),
            'connection_type' => 'Static',
            'static_ip'       => $ip,
            'mac_address'     => $mac,
            'status'          => 'Active',
        ]);
    }

    public function test_sync_auto_assigns_registered_and_unregistered_onts_by_existing_subscriber_mac(): void
    {
        $subReg = $this->makeSubscriber('Showkat Ahmad Sheikh', 'B8:19:04:D9:9E:F6', '192.168.66.219');
        $subUnreg = $this->makeSubscriber('Tariq Ahmad Lone', 'AA:BB:CC:DD:EE:01', '192.168.66.220');

        $olt = Olt::create([
            'name'                => 'Pulwama OLT',
            'ip_address'          => '10.99.99.1',
            'vendor'              => 'nokia',
            'snmp_read_community' => 'public',
            'port'                => 22,
        ]);

        // Unconfigured ONT serial already known via ACS with subscriber's MAC
        AcsDevice::create([
            'serial_number' => 'ALCL99887766',
            'mac_address'   => 'AA:BB:CC:DD:EE:01',
            'status'        => 'offline',
        ]);

        $stubService = new class extends OltService {
            public function executeBatch(Olt $olt, array $commands, array $options = []): array
            {
                return [
                    'success'   => true,
                    'simulated' => true,
                    'transport' => 'stub',
                    'outputs'   => [
                        'cpu'            => 'nt 1 12',
                        'memory'         => 'nt 100 45',
                        'temperature'    => 'nt 1 38',
                        'uptime'         => 'uptime 1 day, 02:00',
                        'sysinfo'        => 'name NOKIA-TEST',
                        'slots'          => '',
                        'pon_optics'     => '1/1/1/3  4.50  39.00  3.30  12.0',
                        'ont_interfaces' => "1/1/1/3/3  3FE47779ABAA01  3FE47150DGAB52  2  3FE47779ABAA01 ALCL:FBCD73FC",
                        'ont_optics'     => "1/1/1/3/3  -27.696  2.122  28.1  3.24  11000  -32.2",
                        'unprovisioned'  => "1 | 1/1/1/2/9 | ALCL:99887766 | discovered",
                        'alarms'         => '',
                        'vlans'          => "port 1/1/1/3/3/14/1\n  vlan-id 4002\nexit",
                        'fdb'            => implode("\n", [
                            '1/1/1/3/3/14/1  100   b8:19:04:d9:9e:ff  100   learned 00:00:00:00:00:00',
                            '1/1/1/3/3/14/1  4002  b8:19:04:d9:9e:f6  4002  learned 00:00:00:00:00:00',
                        ]),
                        'ont_admin'      => 'ont interface 1/1/1/3/3 admin-state up',
                    ],
                ];
            }
        };

        $res = $stubService->syncOltData($olt, false);
        $this->assertTrue($res['success']);
        $this->assertSame(1, $res['onus']);
        $this->assertSame(1, $res['pending']);

        $regOnu = OltDiscoveredOnu::where('serial_number', 'ALCLFBCD73FC')->firstOrFail();
        $this->assertSame('authorized', $regOnu->status);
        $this->assertSame($subReg->id, $regOnu->subscriber_id);
        $this->assertSame('Showkat Ahmad Sheikh', $regOnu->name);
        $this->assertSame('B8:19:04:D9:9E:F6', $regOnu->mac_address);

        $unregOnu = OltDiscoveredOnu::where('serial_number', 'ALCL99887766')->firstOrFail();
        $this->assertSame('unauthorized', $unregOnu->status);
        $this->assertSame($subUnreg->id, $unregOnu->subscriber_id);
        $this->assertSame('Tariq Ahmad Lone', $unregOnu->name);
        $this->assertSame('AA:BB:CC:DD:EE:01', $unregOnu->mac_address);
    }

    public function test_saving_subscriber_mac_immediately_assigns_unlinked_onus_and_deauthorize_keeps_mac_owner(): void
    {
        $olt = Olt::create([
            'name'                => 'Mock Nokia OLT',
            'ip_address'          => '127.0.0.1',
            'vendor'              => 'nokia',
            'snmp_read_community' => 'public',
            'port'                => 22,
        ]);

        $authOnu = OltDiscoveredOnu::create([
            'olt_id'        => $olt->id,
            'pon_port'      => 'GPON 1/1/1/1',
            'ont_id'        => 8,
            'serial_number' => 'ALCL11223344',
            'mac_address'   => '11:22:33:44:55:66',
            'status'        => 'authorized',
            'oper_status'   => 'online',
        ]);

        $pendingOnu = OltDiscoveredOnu::create([
            'olt_id'        => $olt->id,
            'pon_port'      => 'GPON 1/1/1/2',
            'serial_number' => 'ALCL55667788',
            'mac_address'   => 'AA:BB:CC:11:22:33',
            'status'        => 'unauthorized',
            'oper_status'   => 'unconfigured',
        ]);

        // Assigning MACs on Subscriber records must link both registered & unregistered ONUs automatically
        $sub1 = $this->makeSubscriber('Bilal Ahmad Bhat', '');
        $sub1->update(['mac_address' => '11-22-33-44-55-66']);

        $authOnu->refresh();
        $this->assertSame($sub1->id, $authOnu->subscriber_id);
        $this->assertSame('Bilal Ahmad Bhat', $authOnu->name);

        $sub2 = $this->makeSubscriber('Firdous Ahmad', 'AA:BB:CC:11:22:33');
        $pendingOnu->refresh();
        $this->assertSame($sub2->id, $pendingOnu->subscriber_id);
        $this->assertSame('Firdous Ahmad', $pendingOnu->name);

        // When deauthorizing an ONT whose real MAC is still assigned to a subscriber, keep its user + name
        \App\Services\OltSettings::set('olt_write_mode', 'live');
        $ctrl = app(OltController::class);
        $req = Request::create('/olts/' . $olt->id . '/ports/1/onus/' . $authOnu->id . '/deauthorize', 'POST');
        $ctrl->deauthorizeOnt($req, $olt, 1, $authOnu->id);

        $authOnu->refresh();
        $this->assertSame('unauthorized', $authOnu->status);
        $this->assertSame($sub1->id, $authOnu->subscriber_id);
        $this->assertSame('Bilal Ahmad Bhat', $authOnu->name);
    }
}
