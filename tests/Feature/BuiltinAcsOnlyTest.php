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
}
