<?php

namespace Tests\Feature;

use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Models\OltOdb;
use App\Models\OltZone;
use App\Models\Subscriber;
use App\Models\Ticket;
use App\Models\User;
use App\Services\OntFaultTicketService;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EngineerOntFaultWorkflowTest extends TestCase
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

    private function seedNetworkAndActors(): array
    {
        $zone = OltZone::create([
            'name' => 'Pulwama Town',
            'code' => 'PUL',
            'district' => 'Pulwama',
            'city' => 'Pulwama',
        ]);

        $admin = User::create([
            'username' => 'superadmin',
            'full_name' => 'Super Admin',
            'password' => Hash::make('secret123'),
            'role' => 'Admin',
            'is_admin' => true,
            'is_active' => true,
        ]);

        $engineer = User::create([
            'username' => 'eng_pulwama',
            'full_name' => 'Firdous Engineer',
            'phone' => '9906000111',
            'password' => Hash::make('secret123'),
            'role' => 'Field Engineer',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $engToken = 'eng-test-token-123';
        $engineer->api_token = hash('sha256', $engToken);
        $engineer->save();

        $olt = Olt::create([
            'zone_id' => $zone->id,
            'name' => 'Pulwama-OLT-01',
            'ip_address' => '192.168.77.250',
            'vendor' => 'Nokia',
            'status' => 'online',
            'protocol' => 'telnet',
        ]);

        $zone->engineers()->attach($engineer->id, ['is_primary' => true]);
        $olt->engineers()->attach($engineer->id, ['is_primary' => true]);

        $fat1 = OltOdb::create([
            'zone_id' => $zone->id,
            'olt_id' => $olt->id,
            'name' => 'ABS010101',
            'fat_name' => 'FAT-Chowk-1',
            'total_ports' => 8,
        ]);

        $fat2 = OltOdb::create([
            'zone_id' => $zone->id,
            'olt_id' => $olt->id,
            'name' => 'ABS010102',
            'fat_name' => 'FAT-Bazar-2',
            'total_ports' => 8,
        ]);

        return compact('zone', 'admin', 'engineer', 'engToken', 'olt', 'fat1', 'fat2');
    }

    private function createSubscriberWithToken(int $zoneId, int $engId, string $name, string $phone): array
    {
        $sub = Subscriber::create([
            'username' => $phone,
            'full_name' => $name,
            'phone' => $phone,
            'password' => Hash::make('cust123'),
            'status' => 'Active',
            'connection_type' => 'Optical Fiber',
            'zone_id' => $zoneId,
            'assigned_engineer_id' => $engId,
            'address' => 'Main Road Pulwama',
            'happy_code' => '123456',
        ]);
        $tok = 'sub-tok-' . $phone;
        $sub->api_token = hash('sha256', $tok);
        $sub->save();
        return [$sub, $tok];
    }

    public function test_alerts_strictly_show_los_weak_rx_27_and_multi_customer_fat_down(): void
    {
        $env = $this->seedNetworkAndActors();
        $zoneId = $env['zone']->id;
        $engId = $env['engineer']->id;
        $oltId = $env['olt']->id;

        [$subLos] = $this->createSubscriberWithToken($zoneId, $engId, 'Customer Red LOS', '9906111001');
        [$subWeakRx] = $this->createSubscriberWithToken($zoneId, $engId, 'Customer Weak 27', '9906111002');
        [$subBorderRx] = $this->createSubscriberWithToken($zoneId, $engId, 'Customer Ok 265', '9906111003');
        [$subGasp] = $this->createSubscriberWithToken($zoneId, $engId, 'Customer Gasp Only', '9906111004');
        [$subInact] = $this->createSubscriberWithToken($zoneId, $engId, 'Customer Inactive', '9906111005');

        [$fat1SubA] = $this->createSubscriberWithToken($zoneId, $engId, 'FAT1 Cut A', '9906111006');
        [$fat1SubB] = $this->createSubscriberWithToken($zoneId, $engId, 'FAT1 Cut B', '9906111007');

        // FAT-1 has 2 simultaneously down ONTs -> triggers FAT DOWN alert
        OltDiscoveredOnu::create([
            'olt_id' => $oltId, 'zone_id' => $zoneId, 'odb_id' => $env['fat1']->id, 'odb_port' => 1,
            'pon_port' => 'GPON 1/1/1/1', 'ont_id' => 1, 'serial_number' => 'ALCLFAT0001',
            'status' => 'authorized', 'oper_status' => 'los', 'los_alarm' => true, 'subscriber_id' => $fat1SubA->id,
        ]);
        OltDiscoveredOnu::create([
            'olt_id' => $oltId, 'zone_id' => $zoneId, 'odb_id' => $env['fat1']->id, 'odb_port' => 2,
            'pon_port' => 'GPON 1/1/1/1', 'ont_id' => 2, 'serial_number' => 'ALCLFAT0002',
            'status' => 'authorized', 'oper_status' => 'power_fail', 'dying_gasp' => true, 'subscriber_id' => $fat1SubB->id,
        ]);

        // FAT-2 has mixed individual states on separate customer lines (only 1 non-inactive LOS? wait: Gasp is counted as down in FAT-2 too if we put them on fat2!)
        // Put Gasp/Inact on NULL ODB so FAT-2 doesn't become multi-down and we verify single Gasp/Inact exclusion cleanly
        OltDiscoveredOnu::create([
            'olt_id' => $oltId, 'zone_id' => $zoneId, 'odb_id' => $env['fat2']->id, 'odb_port' => 1,
            'pon_port' => 'GPON 1/1/1/2', 'ont_id' => 3, 'serial_number' => 'ALCLLOS0003',
            'status' => 'authorized', 'oper_status' => 'los', 'los_alarm' => true, 'subscriber_id' => $subLos->id,
        ]);
        OltDiscoveredOnu::create([
            'olt_id' => $oltId, 'zone_id' => $zoneId, 'odb_id' => $env['fat2']->id, 'odb_port' => 2,
            'pon_port' => 'GPON 1/1/1/2', 'ont_id' => 4, 'serial_number' => 'ALCLWEAK004',
            'status' => 'authorized', 'oper_status' => 'online', 'rx_power' => '-27.80 dBm', 'subscriber_id' => $subWeakRx->id,
        ]);
        OltDiscoveredOnu::create([
            'olt_id' => $oltId, 'zone_id' => $zoneId, 'odb_id' => $env['fat2']->id, 'odb_port' => 3,
            'pon_port' => 'GPON 1/1/1/2', 'ont_id' => 5, 'serial_number' => 'ALCLOK26505',
            'status' => 'authorized', 'oper_status' => 'online', 'rx_power' => '-26.50 dBm', 'subscriber_id' => $subBorderRx->id,
        ]);
        OltDiscoveredOnu::create([
            'olt_id' => $oltId, 'zone_id' => $zoneId,
            'pon_port' => 'GPON 1/1/1/3', 'ont_id' => 6, 'serial_number' => 'ALCLGASP006',
            'status' => 'authorized', 'oper_status' => 'power_fail', 'dying_gasp' => true, 'subscriber_id' => $subGasp->id,
        ]);
        OltDiscoveredOnu::create([
            'olt_id' => $oltId, 'zone_id' => $zoneId,
            'pon_port' => 'GPON 1/1/1/3', 'ont_id' => 7, 'serial_number' => 'ALCLINACT07',
            'status' => 'authorized', 'oper_status' => 'inactive', 'subscriber_id' => $subInact->id,
        ]);

        $res = $this->withHeader('Authorization', 'Bearer ' . $env['engToken'])
            ->getJson('/api/engineer/alerts');

        $res->assertOk();
        $alerts = collect($res->json('alerts'));

        // Expect FAT DOWN for FAT-1
        $this->assertTrue($alerts->contains(fn ($a) => $a['status_code'] === 'FAT_DOWN' && $a['odb_id'] === $env['fat1']->id));
        // Expect LOS & Weak Rx <= -27 dBm individual alerts
        $this->assertTrue($alerts->contains(fn ($a) => $a['subscriber_id'] === $subLos->id && $a['status_code'] === 'DOWN_LOS'));
        $this->assertTrue($alerts->contains(fn ($a) => $a['subscriber_id'] === $subWeakRx->id && $a['alert_type'] === 'high_power'));
        // Exclude -26.50 dBm, single Dying Gasp, single Down Inactive
        $this->assertFalse($alerts->contains(fn ($a) => $a['subscriber_id'] === $subBorderRx->id));
        $this->assertFalse($alerts->contains(fn ($a) => $a['subscriber_id'] === $subGasp->id));
        $this->assertFalse($alerts->contains(fn ($a) => $a['subscriber_id'] === $subInact->id));
    }

    public function test_auto_complaint_customer_auto_hide_and_engineer_closure_guard(): void
    {
        $env = $this->seedNetworkAndActors();
        $zoneId = $env['zone']->id;
        $engId = $env['engineer']->id;
        $olt = $env['olt'];

        [$subLos, $subLosTok] = $this->createSubscriberWithToken($zoneId, $engId, 'Customer Auto LOS', '9906222001');
        [$subWeak, $subWeakTok] = $this->createSubscriberWithToken($zoneId, $engId, 'Customer Auto Rx27', '9906222002');
        [$subHealthy] = $this->createSubscriberWithToken($zoneId, $engId, 'Customer Ok 22', '9906222003');
        [$subGasp] = $this->createSubscriberWithToken($zoneId, $engId, 'Customer Gasp Ignored', '9906222004');

        $losOnu = OltDiscoveredOnu::create([
            'olt_id' => $olt->id, 'zone_id' => $zoneId, 'odb_id' => $env['fat2']->id, 'odb_port' => 1,
            'pon_port' => 'GPON 1/1/1/1', 'ont_id' => 1, 'serial_number' => 'ALCLAUTOLOS',
            'status' => 'authorized', 'oper_status' => 'los', 'los_alarm' => true, 'subscriber_id' => $subLos->id,
        ]);
        $weakOnu = OltDiscoveredOnu::create([
            'olt_id' => $olt->id, 'zone_id' => $zoneId, 'odb_id' => $env['fat2']->id, 'odb_port' => 2,
            'pon_port' => 'GPON 1/1/1/1', 'ont_id' => 2, 'serial_number' => 'ALCLAUTORX',
            'status' => 'authorized', 'oper_status' => 'online', 'rx_power' => '-27.40 dBm', 'subscriber_id' => $subWeak->id,
        ]);
        OltDiscoveredOnu::create([
            'olt_id' => $olt->id, 'zone_id' => $zoneId, 'odb_id' => $env['fat2']->id, 'odb_port' => 3,
            'pon_port' => 'GPON 1/1/1/1', 'ont_id' => 3, 'serial_number' => 'ALCLAUTOOK',
            'status' => 'authorized', 'oper_status' => 'online', 'rx_power' => '-22.10 dBm', 'subscriber_id' => $subHealthy->id,
        ]);
        OltDiscoveredOnu::create([
            'olt_id' => $olt->id, 'zone_id' => $zoneId,
            'pon_port' => 'GPON 1/1/1/2', 'ont_id' => 4, 'serial_number' => 'ALCLGASP99',
            'status' => 'authorized', 'oper_status' => 'power_fail', 'dying_gasp' => true, 'subscriber_id' => $subGasp->id,
        ]);

        $svc = app(OntFaultTicketService::class);
        $first = $svc->syncAutoComplaintsForOlt($olt);
        $this->assertSame(2, $first['created']);

        // Second sync does not create duplicates
        $second = $svc->syncAutoComplaintsForOlt($olt);
        $this->assertSame(0, $second['created']);
        $this->assertSame(2, Ticket::count());

        $losTicket = Ticket::where('subscriber_id', $subLos->id)->firstOrFail();
        $weakTicket = Ticket::where('subscriber_id', $subWeak->id)->firstOrFail();

        // Customer dashboard shows active complaint while down / <= -27 dBm
        $this->withHeader('Authorization', 'Bearer ' . $subLosTok)
            ->getJson('/api/customer/dashboard')
            ->assertOk()
            ->assertJsonPath('open_tickets_count', 1)
            ->assertJsonPath('active_complaints.0.id', $losTicket->id)
            ->assertJsonPath('active_complaints.0.complaint_number', '#' . $losTicket->id);

        // Engineer cannot close while subscriber ONT is still LOS
        $this->withHeader('Authorization', 'Bearer ' . $env['engToken'])
            ->postJson("/api/engineer/tickets/{$losTicket->id}/update-status", ['status' => 'Closed'])
            ->assertStatus(422);

        // Even when weak Rx ONT stays <= -27 dBm (-27.10 dBm), close is STILL blocked and customer still sees complaint
        $weakOnu->update(['rx_power' => '-27.10 dBm']);
        $this->withHeader('Authorization', 'Bearer ' . $subWeakTok)
            ->getJson('/api/customer/dashboard')
            ->assertOk()
            ->assertJsonPath('open_tickets_count', 1);
        $this->withHeader('Authorization', 'Bearer ' . $env['engToken'])
            ->postJson("/api/engineer/tickets/{$weakTicket->id}/update-status", ['status' => 'Closed'])
            ->assertStatus(422);

        // Customer ONT comes UP and Rx improves to -20.50 dBm -> Customer dashboard clears immediately,
        // while Engineer dashboard keeps complaint open until manual closure
        $losOnu->update(['oper_status' => 'online', 'los_alarm' => false, 'rx_power' => '-20.50 dBm']);

        $this->withHeader('Authorization', 'Bearer ' . $subLosTok)
            ->getJson('/api/customer/dashboard')
            ->assertOk()
            ->assertJsonPath('open_tickets_count', 0)
            ->assertJsonCount(0, 'active_complaints');

        $engDash = $this->withHeader('Authorization', 'Bearer ' . $env['engToken'])
            ->getJson('/api/engineer/dashboard')
            ->assertOk();
        $urgentIds = collect($engDash->json('urgent_tickets'))->pluck('id');
        $this->assertTrue($urgentIds->contains($losTicket->id));

        // Now engineer manually closes -> succeeds (200)
        $this->withHeader('Authorization', 'Bearer ' . $env['engToken'])
            ->postJson("/api/engineer/tickets/{$losTicket->id}/update-status", [
                'status' => 'Closed',
                'closure_notes' => 'Spliced drop fiber at FAT',
            ])
            ->assertOk()
            ->assertJsonPath('ticket.status', 'Closed');
    }

    public function test_ont_recovery_admin_request_and_engineer_completion_flow(): void
    {
        $env = $this->seedNetworkAndActors();
        [$sub] = $this->createSubscriberWithToken($env['zone']->id, $env['engineer']->id, 'Recovery Cust', '9906333001');

        OltDiscoveredOnu::create([
            'olt_id' => $env['olt']->id,
            'zone_id' => $env['zone']->id,
            'odb_id' => $env['fat1']->id,
            'odb_port' => 4,
            'pon_port' => 'GPON 1/1/1/1',
            'ont_id' => 9,
            'serial_number' => 'ALCLRECOV09',
            'onu_model' => 'Nokia G-140W',
            'status' => 'authorized',
            'oper_status' => 'los',
            'los_alarm' => true,
            'subscriber_id' => $sub->id,
        ]);

        // Admin dispatches recovery request from Admin Panel
        $this->actingAs($env['admin'])
            ->post('/ont-recoveries', [
                'subscriber_id' => $sub->id,
                'assigned_to' => $env['engineer']->id,
                'recover_ont' => '1',
                'recover_adapter' => '1',
                'recover_patch_cord' => '1',
                'recover_router' => '0',
                'reason' => 'Permanent Disconnection',
                'notes' => 'Pick up ONT + 12V Adapter + yellow patch cord',
            ])
            ->assertRedirect();

        // Engineer Dashboard KPIs show pending ONT recovery
        $this->withHeader('Authorization', 'Bearer ' . $env['engToken'])
            ->getJson('/api/engineer/dashboard')
            ->assertOk()
            ->assertJsonPath('kpis.pending_ont_recoveries', 1)
            ->assertJsonPath('urgent_recoveries.0.ont_serial', 'ALCLRECOV09')
            ->assertJsonPath('urgent_recoveries.0.fat_port', 4);

        $recId = \App\Models\OntRecovery::firstOrFail()->id;

        // Engineer marks In Progress -> Recovered
        $this->withHeader('Authorization', 'Bearer ' . $env['engToken'])
            ->postJson("/api/engineer/recoveries/{$recId}/status", [
                'status' => 'Recovered',
                'collected_ont' => true,
                'collected_adapter' => true,
                'collected_patch_cord' => true,
                'collected_router' => false,
                'completion_notes' => 'Returned to Pulwama store',
            ])
            ->assertOk()
            ->assertJsonPath('recovery.status', 'Recovered')
            ->assertJsonPath('recovery.recovered_items.ont', true)
            ->assertJsonPath('recovery.recovered_items.adapter', true)
            ->assertJsonPath('recovery.recovered_items.patch_cord', true);
    }
}
