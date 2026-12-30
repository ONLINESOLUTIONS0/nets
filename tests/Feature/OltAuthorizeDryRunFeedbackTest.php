<?php

namespace Tests\Feature;

use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Models\OltZone;
use App\Models\Setting;
use App\Models\User;
use App\Services\OltService;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OltAuthorizeDryRunFeedbackTest extends TestCase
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

    public function test_unconfigured_authorize_in_dry_run_renders_warning_toast_and_safe_mode_notice(): void
    {
        $zone = OltZone::create(['name' => 'Pulwama Town', 'code' => 'PUL']);
        $admin = User::create([
            'username'  => 'olt_admin_test',
            'full_name' => 'OLT Admin',
            'password'  => Hash::make('secret123'),
            'role'      => 'Admin',
            'is_admin'  => true,
            'is_active' => true,
        ]);
        $olt = Olt::create([
            'zone_id'    => $zone->id,
            'name'       => 'ABSNET PULWAMA 16PORT OLT',
            'ip_address' => '192.168.77.250',
            'vendor'     => 'Nokia',
            'status'     => 'online',
            'protocol'   => 'ssh',
        ]);
        $onu = OltDiscoveredOnu::create([
            'olt_id'        => $olt->id,
            'pon_port'      => 'GPON 1/1/1/1',
            'serial_number' => 'ALCLFBCDE554',
            'vendor'        => 'ALCL',
            'status'        => 'unauthorized',
            'oper_status'   => 'online',
        ]);

        Setting::updateOrCreate(['key' => 'olt_write_mode'], ['value' => 'dry_run', 'group' => 'olt_automation']);

        $this->partialMock(OltService::class, function ($mock) {
            $mock->shouldAllowMockingProtectedMethods();
            $mock->shouldReceive('executeBatchRaw')
                ->andReturnUsing(function (Olt $olt, array $commands, bool $isWrite = false) {
                    if (array_key_exists('chk', $commands)) {
                        return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => ['chk' => 'Error : instance does not exist'], 'error' => null];
                    }
                    if (array_key_exists('qos', $commands)) {
                        return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => ['qos' => 'configure qos profiles bandwidth HSI committed-info-rate 0'], 'error' => null];
                    }
                    $this->fail('Write command should never reach executeBatchRaw in dry_run mode');
                });
        });

        $page = $this->actingAs($admin)->get(route('olts.unconfigured'));
        $page->assertOk()
            ->assertSee('ALCLFBCDE554')
            ->assertSee('SAFE MODE (Dry-Run) is ON', false)
            ->assertSee('Preview Authorize (Dry-Run)', false);

        $resp = $this->actingAs($admin)
            ->from(route('olts.unconfigured'))
            ->followingRedirects()
            ->post(route('olts.authorize-onu', [$olt->id, $onu->id]), [
                'vlan'             => 4002,
                'connection_mode'  => 'Route',
                'wan_mode'         => 'pppoe',
                'download_profile' => 'HSI',
                'upload_profile'   => 'HSI',
                'tr069_enabled'    => '1',
            ]);

        $resp->assertOk()
            ->assertSee('DRY-RUN: nothing was sent to the OLT and nothing was changed.', false)
            ->assertSee("toast(\"Authorize ALCLFBCDE554", false)
            ->assertSee("'warning')", false)
            ->assertSee('Enable Live Mode', false);

        $this->assertDatabaseHas('olt_discovered_onus', [
            'id'     => $onu->id,
            'status' => 'unauthorized',
        ]);
        $this->assertDatabaseHas('olt_command_logs', [
            'olt_id' => $olt->id,
            'mode'   => 'dry_run',
            'risk'   => 'write',
        ]);

        Setting::updateOrCreate(['key' => 'olt_write_mode'], ['value' => 'live', 'group' => 'olt_automation']);
        $livePage = $this->actingAs($admin)->get(route('olts.unconfigured'));
        $livePage->assertOk()
            ->assertSee('Authorize &amp; Provision on OLT', false)
            ->assertDontSee('Preview Authorize (Dry-Run)', false);
    }

    public function test_unconfigured_authorize_rolls_back_partial_ont_creation_on_cli_error(): void
    {
        $zone = OltZone::create(['name' => 'Pulwama Rollback', 'code' => 'PULR']);
        $admin = User::create([
            'username'  => 'olt_admin_rb_' . rand(100, 999),
            'full_name' => 'OLT Admin',
            'password'  => Hash::make('secret123'),
            'role'      => 'Admin',
            'is_admin'  => true,
            'is_active' => true,
        ]);
        $olt = Olt::create([
            'zone_id'    => $zone->id,
            'name'       => 'ABSNET PULWAMA 16PORT OLT',
            'ip_address' => '192.168.77.250',
            'vendor'     => 'Nokia',
            'status'     => 'online',
            'protocol'   => 'ssh',
        ]);
        $onu = OltDiscoveredOnu::create([
            'olt_id'        => $olt->id,
            'pon_port'      => 'GPON 1/1/1/1',
            'serial_number' => 'ALCLFBCDE554',
            'vendor'        => 'ALCL',
            'status'        => 'unauthorized',
            'oper_status'   => 'online',
        ]);

        Setting::updateOrCreate(['key' => 'olt_write_mode'], ['value' => 'live', 'group' => 'olt_automation']);

        $seenBatches = [];
        $this->partialMock(OltService::class, function ($mock) use (&$seenBatches) {
            $mock->shouldAllowMockingProtectedMethods();
            $mock->shouldReceive('executeBatchRaw')
                ->andReturnUsing(function (Olt $olt, array $commands, bool $isWrite = false) use (&$seenBatches) {
                    $seenBatches[] = array_keys($commands);
                    if (array_key_exists('chk', $commands)) {
                        return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => ['chk' => 'Error : instance does not exist'], 'error' => null];
                    }
                    if (array_key_exists('qos', $commands)) {
                        return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => ['qos' => 'configure qos profiles bandwidth HSI committed-info-rate 0'], 'error' => null];
                    }
                    if (array_key_exists('create_ont', $commands)) {
                        return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => ['br_vlan' => 'Error : VLAN MGT error 277'], 'error' => null];
                    }
                    if (array_key_exists('del_ont', $commands)) {
                        return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => ['del_ont' => ''], 'error' => null];
                    }
                    return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => [], 'error' => null];
                });
        });

        $resp = $this->actingAs($admin)
            ->from(route('olts.unconfigured'))
            ->followingRedirects()
            ->post(route('olts.authorize-onu', [$olt->id, $onu->id]), [
                'vlan'             => 4002,
                'connection_mode'  => 'Route',
                'wan_mode'         => 'pppoe',
                'download_profile' => 'HSI',
                'upload_profile'   => 'HSI',
                'tr069_enabled'    => '1',
            ]);

        $resp->assertOk()
            ->assertSee('partial OLT changes were rolled back cleanly', false);

        $this->assertTrue(collect($seenBatches)->contains(fn ($keys) => in_array('del_ont', $keys, true)));
        $this->assertDatabaseHas('olt_discovered_onus', [
            'id'     => $onu->id,
            'status' => 'unauthorized',
        ]);
    }
}
