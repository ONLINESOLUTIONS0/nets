<?php

namespace Tests\Feature;

use App\Models\ConnectionLead;
use App\Models\OltZone;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicBookingAndTrackingTest extends TestCase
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

    private function seedBookingCatalog(): array
    {
        $zone = OltZone::create([
            'name' => 'Pulwama Town',
            'code' => 'PUL',
            'district' => 'Pulwama',
            'city' => 'Pulwama',
        ]);

        $engineer = User::create([
            'username' => 'firdous_eng',
            'full_name' => 'Firdous Field Engineer',
            'phone' => '9906554433',
            'password' => Hash::make('secret123'),
            'role' => 'Field Engineer',
            'is_admin' => false,
            'is_active' => true,
        ]);
        $zone->engineers()->attach($engineer->id, ['is_primary' => true]);

        $plan = Plan::create([
            'plan_name' => 'Fiber Super 100M',
            'category' => 'Residential',
            'download_mbps' => 100,
            'upload_mbps' => 100,
            'monthly_price' => 699,
            'gst_percentage' => 18,
            'duration_months' => 1,
            'is_active' => true,
            'show_on_portal' => true,
        ]);

        return compact('zone', 'engineer', 'plan');
    }

    public function test_public_booking_creates_booking_number_assigns_engineer_and_prevents_double_submit(): void
    {
        $env = $this->seedBookingCatalog();

        $this->get('/book-connection')
            ->assertOk()
            ->assertSee('Book Connection')
            ->assertSee('Track Booking')
            ->assertSee('Fiber Super 100M')
            ->assertSee('Pulwama Town');

        // Reject invalid mobile number on web form
        $this->post('/book-connection', [
            'full_name' => 'Aarif Dar',
            'phone' => '12345',
            'zone_id' => $env['zone']->id,
            'address' => 'Near Clock Tower, Pulwama',
        ])->assertSessionHasErrors('phone');

        // Valid booking generates Booking Number + stores GPS + timing + engineer
        $res = $this->followingRedirects()->post('/book-connection', [
            'full_name' => 'Aarif Dar',
            'phone' => '+91 99061 12233',
            'zone_id' => $env['zone']->id,
            'area_text' => 'Main Chowk',
            'connection_type' => 'Optical Fiber',
            'plan_id' => $env['plan']->id,
            'address' => 'House 14, Near Clock Tower',
            'pin_code' => '192301',
            'preferred_timing' => 'Morning (9 AM - 12 PM)',
            'gps_coordinates' => '33.871234, 74.892345',
            'notes' => '2nd floor flat',
        ]);

        $res->assertOk();
        $lead = ConnectionLead::firstOrFail();

        $this->assertMatchesRegularExpression('/^LD-\d{8}-\d{4}$/', $lead->booking_code);
        $this->assertSame('9906112233', $lead->phone);
        $this->assertSame($env['engineer']->id, $lead->assigned_engineer_id);
        $this->assertStringContainsString('Preferred Call Time: Morning (9 AM - 12 PM)', (string) $lead->notes);
        $this->assertStringContainsString('GPS: 33.871234, 74.892345', (string) $lead->notes);

        $res->assertSee($lead->booking_code)
            ->assertSee('Firdous Field Engineer')
            ->assertSee('9906554433')
            ->assertDontSee('color:#d1fae5');

        // Rapid double-submit with same mobile + same address reuses active booking without creating duplicate
        $this->post('/book-connection', [
            'full_name' => 'Aarif Dar',
            'phone' => '9906112233',
            'zone_id' => $env['zone']->id,
            'address' => 'House 14, Near Clock Tower',
        ])->assertRedirect(route('leads.book'));

        $this->assertSame(1, ConnectionLead::count());
    }

    public function test_customer_can_track_booking_status_by_booking_number_and_phone(): void
    {
        $env = $this->seedBookingCatalog();

        $lead = ConnectionLead::create([
            'booking_code' => 'LD-20261228-7788',
            'full_name' => 'Tariq Bhat',
            'phone' => '9906887766',
            'zone_id' => $env['zone']->id,
            'area_text' => 'Pulwama Town',
            'address' => 'Gulzarpora Street 2',
            'connection_type' => 'Optical Fiber',
            'plan_id' => $env['plan']->id,
            'status' => 'feasible',
            'assigned_engineer_id' => $env['engineer']->id,
            'contacted_at' => now()->subHours(2),
        ]);

        // Lookup by Booking Number (case-insensitive with optional '#')
        $this->getJson('/api/public/track-booking?booking_code=%23ld-20261228-7788')
            ->assertOk()
            ->assertJsonPath('lead.booking_code', 'LD-20261228-7788')
            ->assertJsonPath('lead.full_name', 'Tariq Bhat')
            ->assertJsonPath('lead.masked_phone', '******7766')
            ->assertJsonPath('lead.status', 'feasible')
            ->assertJsonPath('lead.step_rank', 3)
            ->assertJsonPath('lead.assigned_engineer_name', 'Firdous Field Engineer');

        // Lookup by mobile number alone masks name while returning status + booking number
        $this->getJson('/api/public/track-booking?phone=9906887766')
            ->assertOk()
            ->assertJsonPath('lead.booking_code', 'LD-20261228-7788')
            ->assertJsonPath('lead.status', 'feasible');
        $masked = $this->getJson('/api/public/track-booking?phone=9906887766')->json('lead.full_name');
        $this->assertNotSame('Tariq Bhat', $masked);

        // Dedicated /track-booking page renders cleanly
        $this->get('/track-booking?code=LD-20261228-7788')
            ->assertOk()
            ->assertSee('LD-20261228-7788');
    }
}
