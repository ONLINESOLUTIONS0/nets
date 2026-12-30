<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\MobileAppThemeService;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalAppThemeAndAdsTest extends TestCase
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
            'username' => 'admin_theme',
            'full_name' => 'Portal Admin',
            'password' => Hash::make('secret123'),
            'role' => 'Admin',
            'is_admin' => true,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_unified_app_themes_and_advertisements_studio(): void
    {
        $admin = $this->createAdmin();

        Advertisement::create([
            'title' => 'Gigabit Diwali Banner',
            'subtitle' => 'Free 5GHz Router Upgrade',
            'image_path' => 'uploads/ads/sample.jpg',
            'target_url' => 'https://user.absnet.in/portal/plans',
            'position' => 'popup',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)
            ->get('/settings/ui-themes')
            ->assertOk()
            ->assertSee('Mobile App Color Themes')
            ->assertSee('Advertisements &amp; Banners', false)
            ->assertSee('Web Admin Portal Theme')
            ->assertSee('Gigabit Diwali Banner');

        $this->actingAs($admin)
            ->get('/advertisements')
            ->assertOk()
            ->assertSee('Mobile App Color Themes')
            ->assertSee('Gigabit Diwali Banner');
    }

    public function test_admin_saving_app_theme_pushes_colors_to_customer_and_engineer_apis(): void
    {
        $admin = $this->createAdmin();

        $resp = $this->actingAs($admin)->post('/settings/mobile-app-themes', [
            'target_app' => 'customer',
            'active_sub_app' => 'customer',
            'action' => 'save',
            'preset' => 'airtel_crimson',
            'default_mode' => 'dark',
            'primary_color' => '#DC2626',
            'secondary_color' => '#E11D48',
            'accent_deep_color' => '#B91C1C',
            'teal_color' => '#F97316',
            'hero_start' => '#1F070B',
            'hero_mid' => '#5C0F1C',
            'hero_end' => '#991B1B',
            'light_bg' => '#FFF7F7',
            'dark_bg' => '#140709',
        ]);
        $resp->assertRedirect();

        $themeApi = $this->getJson('/api/customer/app-theme');
        $themeApi->assertOk()
            ->assertJsonPath('app', 'customer')
            ->assertJsonPath('app_theme.preset', 'airtel_crimson')
            ->assertJsonPath('app_theme.primary_color', '#DC2626')
            ->assertJsonPath('app_theme.hero_start', '#1F070B')
            ->assertJsonPath('app_theme.default_mode', 'dark')
            ->assertJsonPath('app_theme.version', 2);

        $sub = Subscriber::create([
            'username' => 'cust_theme_1',
            'full_name' => 'Theme Subscriber',
            'phone' => '9906555111',
            'password' => Hash::make('cust123'),
            'status' => 'Active',
            'connection_type' => 'Optical Fiber',
        ]);
        $tok = 'cust-tok-theme';
        $sub->api_token = hash('sha256', $tok);
        $sub->save();

        $this->withHeaders(['Authorization' => 'Bearer ' . $tok])
            ->getJson('/api/customer/me')
            ->assertOk()
            ->assertJsonPath('app_theme.primary_color', '#DC2626');

        // Apply custom colors to BOTH Customer & Engineer apps simultaneously
        $this->actingAs($admin)->post('/settings/mobile-app-themes', [
            'target_app' => 'both',
            'active_sub_app' => 'engineer',
            'action' => 'save',
            'preset' => 'emerald_fiber',
            'default_mode' => 'light',
            'primary_color' => '#059669',
            'secondary_color' => '#10B981',
            'accent_deep_color' => '#047857',
            'teal_color' => '#0D9488',
            'hero_start' => '#041D15',
            'hero_mid' => '#064E3B',
            'hero_end' => '#0F766E',
            'light_bg' => '#F3FAF7',
            'dark_bg' => '#06130F',
        ])->assertRedirect();

        $this->getJson('/api/customer/app-theme')
            ->assertOk()
            ->assertJsonPath('app_theme.primary_color', '#059669')
            ->assertJsonPath('app_theme.version', 3);

        $this->getJson('/api/engineer/app-theme')
            ->assertOk()
            ->assertJsonPath('app', 'engineer')
            ->assertJsonPath('app_theme.primary_color', '#059669')
            ->assertJsonPath('app_theme.default_mode', 'light')
            ->assertJsonPath('app_theme.version', 2);

        $engToken = 'eng-tok-theme';
        $admin->api_token = hash('sha256', $engToken);
        $admin->save();

        $this->withHeaders(['Authorization' => 'Bearer ' . $engToken])
            ->getJson('/api/engineer/me')
            ->assertOk()
            ->assertJsonPath('app_theme.primary_color', '#059669');
    }

    public function test_admin_can_toggle_ad_and_redirect_stays_inside_unified_studio_tab(): void
    {
        $admin = $this->createAdmin();
        $ad = Advertisement::create([
            'title' => 'Speed Upgrade Offer',
            'subtitle' => 'Get 200 Mbps',
            'image_path' => 'uploads/ads/ad1.jpg',
            'position' => 'popup',
            'is_active' => true,
        ]);

        $resp = $this->actingAs($admin)->post("/advertisements/{$ad->id}/toggle", [
            'redirect_to' => 'ui_themes',
        ]);
        $resp->assertRedirect(route('settings.ui-themes', ['tab' => 'ads']));
        $this->assertFalse((bool) $ad->fresh()->is_active);
    }
}
