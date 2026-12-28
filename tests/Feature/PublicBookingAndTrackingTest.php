<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmationMail;
use App\Mail\BookingOtpMail;
use App\Models\ConnectionLead;
use App\Models\Device;
use App\Models\OltZone;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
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

        $domesticFiber = Plan::create([
            'plan_name' => 'Home Fiber 100M',
            'category' => 'Broadband',
            'customer_category' => 'Domestic',
            'connection_type' => 'Optical Fiber',
            'download_mbps' => 100,
            'upload_mbps' => 100,
            'monthly_price' => 699,
            'gst_percentage' => 18,
            'duration_months' => 1,
            'is_active' => true,
            'show_on_portal' => true,
        ]);

        $domesticWireless = Plan::create([
            'plan_name' => 'Home AirFiber 50M',
            'category' => 'Broadband',
            'customer_category' => 'Domestic',
            'connection_type' => 'Wireless',
            'download_mbps' => 50,
            'upload_mbps' => 25,
            'monthly_price' => 799,
            'gst_percentage' => 18,
            'duration_months' => 1,
            'is_active' => true,
            'show_on_portal' => true,
        ]);

        $commercialFiber = Plan::create([
            'plan_name' => 'Shop Pro Fiber 200M',
            'category' => 'Broadband',
            'customer_category' => 'Commercial',
            'connection_type' => 'Optical Fiber',
            'download_mbps' => 200,
            'upload_mbps' => 200,
            'monthly_price' => 1299,
            'gst_percentage' => 18,
            'duration_months' => 1,
            'is_active' => true,
            'show_on_portal' => true,
        ]);

        $enterpriseFiber = Plan::create([
            'plan_name' => 'Enterprise ILL 500M',
            'category' => 'Leased Line',
            'customer_category' => 'Enterprise',
            'connection_type' => 'Optical Fiber',
            'download_mbps' => 500,
            'upload_mbps' => 500,
            'monthly_price' => 4999,
            'gst_percentage' => 18,
            'duration_months' => 1,
            'is_active' => true,
            'show_on_portal' => true,
        ]);

        return compact('zone', 'engineer', 'domesticFiber', 'domesticWireless', 'commercialFiber', 'enterpriseFiber');
    }

    public function test_public_booking_enforces_mobile_validation_email_otp_and_category_plans(): void
    {
        Mail::fake();
        $env = $this->seedBookingCatalog();

        $this->get('/book-connection')
            ->assertOk()
            ->assertSee('Optical Fiber (FTTH)')
            ->assertSee('Wireless (AirFiber)')
            ->assertSee('Kashmir Division')
            ->assertSee('Srinagar')
            ->assertSee('Anantnag')
            ->assertSee('Baramulla')
            ->assertSee('Domestic')
            ->assertSee('Commercial')
            ->assertSee('Enterprise')
            ->assertSee('Home Fiber 100M')
            ->assertSee('Home AirFiber 50M')
            ->assertSee('Shop Pro Fiber 200M')
            ->assertSee('Enterprise ILL 500M')
            ->assertSee('Send OTP');

        // Reject invalid / fake mobile numbers
        foreach (['12345', '9999999999', '1234567890', '5123456789'] as $badPhone) {
            $this->post('/book-connection', [
                'full_name' => 'Aarif Dar',
                'phone' => $badPhone,
                'email' => 'aarif@example.com',
                'zone_id' => $env['zone']->id,
                'customer_category' => 'Commercial',
                'connection_type' => 'Optical Fiber',
                'address' => 'Near Clock Tower, Pulwama',
            ])->assertSessionHasErrors('phone');
        }

        // Reject unverified email submission even when mobile number is valid
        $this->post('/book-connection', [
            'full_name' => 'Aarif Dar',
            'phone' => '+91 99061 12233',
            'email' => 'aarif@example.com',
            'zone_id' => $env['zone']->id,
            'customer_category' => 'Commercial',
            'connection_type' => 'Optical Fiber',
            'address' => 'House 14, Near Clock Tower',
        ])->assertSessionHasErrors('email');
        $this->assertSame(0, ConnectionLead::count());

        // Step A: Request Email OTP
        $this->postJson('/book-connection/send-email-otp', [
            'email' => 'aarif@example.com',
            'full_name' => 'Aarif Dar',
        ])->assertOk()->assertJsonPath('status', 'ok');

        $sentOtp = null;
        Mail::assertSent(BookingOtpMail::class, function (BookingOtpMail $mail) use (&$sentOtp) {
            $sentOtp = $mail->otpCode;
            return $mail->hasTo('aarif@example.com');
        });
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $sentOtp);

        // Wrong OTP rejected
        $this->postJson('/book-connection/verify-email-otp', [
            'email' => 'aarif@example.com',
            'otp_code' => '000000',
        ])->assertStatus(422);

        // Correct OTP succeeds
        $this->postJson('/book-connection/verify-email-otp', [
            'email' => 'aarif@example.com',
            'otp_code' => $sentOtp,
        ])->assertOk()->assertJsonPath('verified', true);

        // Step B: Submit booking cleanly after Email OTP verification
        $res = $this->followingRedirects()->post('/book-connection', [
            'full_name' => 'Aarif Dar',
            'phone' => '+91 99061 12233',
            'email' => 'aarif@example.com',
            'zone_id' => $env['zone']->id,
            'area_text' => 'Main Chowk',
            'customer_category' => 'Commercial',
            'connection_type' => 'Optical Fiber',
            'plan_id' => $env['commercialFiber']->id,
            'address' => 'House 14, Near Clock Tower',
            'pin_code' => '192301',
            'preferred_timing' => 'Morning (9 AM - 12 PM)',
            'gps_coordinates' => '33.871234, 74.892345',
            'notes' => '2nd floor shop',
        ]);

        $res->assertOk();
        $lead = ConnectionLead::firstOrFail();

        $this->assertMatchesRegularExpression('/^LD-\d{8}-\d{4}$/', $lead->booking_code);
        $this->assertSame('9906112233', $lead->phone);
        $this->assertSame('aarif@example.com', $lead->email);
        $this->assertNotNull($lead->email_verified_at);
        $this->assertSame('Commercial', $lead->customer_category);
        $this->assertSame('Optical Fiber', $lead->connection_type);
        $this->assertSame($env['engineer']->id, $lead->assigned_engineer_id);
        $this->assertStringContainsString('GPS: 33.871234, 74.892345', (string) $lead->notes);

        Mail::assertSent(BookingConfirmationMail::class, function (BookingConfirmationMail $mail) use ($lead) {
            return $mail->hasTo('aarif@example.com') && $mail->lead->booking_code === $lead->booking_code;
        });

        $res->assertSee($lead->booking_code)
            ->assertSee('Commercial')
            ->assertSee('Firdous Field Engineer')
            ->assertDontSee('color:#d1fae5');
    }

    public function test_customer_can_track_booking_status_by_booking_number_and_phone(): void
    {
        $env = $this->seedBookingCatalog();

        ConnectionLead::create([
            'booking_code' => 'LD-20261228-7788',
            'full_name' => 'Tariq Bhat',
            'phone' => '9906887766',
            'email' => 'tariq@example.com',
            'email_verified_at' => now(),
            'zone_id' => $env['zone']->id,
            'area_text' => 'Pulwama Town',
            'address' => 'Gulzarpora Street 2',
            'customer_category' => 'Enterprise',
            'connection_type' => 'Optical Fiber',
            'plan_id' => $env['enterpriseFiber']->id,
            'status' => 'feasible',
            'assigned_engineer_id' => $env['engineer']->id,
            'contacted_at' => now()->subHours(2),
        ]);

        // Web JSON lookup endpoint works reliably
        $this->getJson('/track-booking/lookup?booking_code=%23ld-20261228-7788')
            ->assertOk()
            ->assertJsonPath('lead.booking_code', 'LD-20261228-7788')
            ->assertJsonPath('lead.full_name', 'Tariq Bhat')
            ->assertJsonPath('lead.customer_category', 'Enterprise')
            ->assertJsonPath('lead.email_verified', true)
            ->assertJsonPath('lead.status', 'feasible')
            ->assertJsonPath('lead.step_rank', 3)
            ->assertJsonPath('lead.assigned_engineer_name', 'Firdous Field Engineer');

        // Public API endpoint works identically
        $this->getJson('/api/public/track-booking?phone=9906887766')
            ->assertOk()
            ->assertJsonPath('lead.booking_code', 'LD-20261228-7788')
            ->assertJsonPath('lead.status', 'feasible');

        // Dedicated /track-booking page renders cleanly
        $this->get('/track-booking?code=LD-20261228-7788')
            ->assertOk()
            ->assertSee('LD-20261228-7788');
    }

    public function test_wireless_booking_shows_district_aps_without_fiber_area_and_supports_all_jk_districts(): void
    {
        Mail::fake();
        $env = $this->seedBookingCatalog();

        $pulwamaAp = Device::create([
            'zone_id' => $env['zone']->id,
            'connection_type' => 'Wireless',
            'device_type' => 'Wireless AP',
            'name' => 'Pulwama Town Tower AP',
            'location' => 'Pulwama Main Chowk',
            'ssid' => 'ABSNET-PUL-AP1',
            'ip_address' => '10.10.20.11',
            'status' => 'Online',
        ]);
        Device::create([
            'zone_id' => $env['zone']->id,
            'connection_type' => 'Wireless',
            'device_type' => 'Wireless PTP',
            'name' => 'Hidden Backhaul PTP',
            'location' => 'Pulwama Relay',
            'ip_address' => '10.10.20.12',
            'status' => 'Online',
        ]);

        // Options endpoint returns all J&K divisions + Wireless APs excluding Wireless PTP
        $opts = $this->getJson('/api/public/booking-options')->assertOk();
        $opts->assertJsonPath('jk_district_groups.Kashmir Division.0', 'Anantnag');
        $opts->assertJsonPath('jk_district_groups.Jammu Division.1', 'Jammu');
        $apNames = collect($opts->json('wireless_aps'))->pluck('name')->all();
        $this->assertContains('Pulwama Town Tower AP', $apNames);
        $this->assertNotContains('Hidden Backhaul PTP', $apNames);

        // Verify Email OTP then submit Wireless booking WITHOUT Fiber zone_id
        $this->postJson('/book-connection/send-email-otp', ['email' => 'wireless@example.com'])->assertOk();
        $otp = null;
        Mail::assertSent(BookingOtpMail::class, function (BookingOtpMail $mail) use (&$otp) {
            $otp = $mail->otpCode;
            return true;
        });
        $this->postJson('/book-connection/verify-email-otp', [
            'email' => 'wireless@example.com',
            'otp_code' => $otp,
        ])->assertOk();

        $this->followingRedirects()->post('/book-connection', [
            'full_name' => 'Bilal Ahmad',
            'phone' => '9906778899',
            'email' => 'wireless@example.com',
            'district' => 'Pulwama',
            'wireless_ap_id' => $pulwamaAp->id,
            'area_text' => 'Rajpora Road',
            'customer_category' => 'Domestic',
            'connection_type' => 'Wireless',
            'plan_id' => $env['domesticWireless']->id,
            'address' => 'Ward 4, Rajpora Road, Pulwama',
        ])->assertOk()
            ->assertSee('Pulwama Town Tower AP');

        $wirelessLead = ConnectionLead::latest('id')->firstOrFail();
        $this->assertSame('Wireless', $wirelessLead->connection_type);
        $this->assertSame('Pulwama', $wirelessLead->district);
        $this->assertNull($wirelessLead->zone_id);
        $this->assertSame($pulwamaAp->id, $wirelessLead->wireless_ap_id);
        $this->assertSame($env['engineer']->id, $wirelessLead->assigned_engineer_id);

        // Tracking lookup works via query string AND path param AND exposes Wireless AP info
        $this->getJson("/track-booking/lookup/{$wirelessLead->booking_code}")
            ->assertOk()
            ->assertJsonPath('lead.district', 'Pulwama')
            ->assertJsonPath('lead.wireless_ap_name', 'Pulwama Town Tower AP');

        // Also test Fiber booking in a Kashmir district without preconfigured OLT zones (Anantnag)
        $this->postJson('/book-connection/send-email-otp', ['email' => 'anantnag@example.com'])->assertOk();
        Mail::assertSent(BookingOtpMail::class, function (BookingOtpMail $mail) use (&$otp) {
            if ($mail->hasTo('anantnag@example.com')) {
                $otp = $mail->otpCode;
                return true;
            }
            return false;
        });
        $this->postJson('/book-connection/verify-email-otp', [
            'email' => 'anantnag@example.com',
            'otp_code' => $otp,
        ])->assertOk();

        $this->followingRedirects()->post('/book-connection', [
            'full_name' => 'Rouf Mir',
            'phone' => '9906223344',
            'email' => 'anantnag@example.com',
            'district' => 'Anantnag',
            'area_text' => 'Bijbehara Main',
            'customer_category' => 'Domestic',
            'connection_type' => 'Optical Fiber',
            'address' => 'Main Market, Bijbehara, Anantnag',
        ])->assertOk()
            ->assertSee('Anantnag');

        $anantnagLead = ConnectionLead::latest('id')->firstOrFail();
        $this->assertSame('Anantnag', $anantnagLead->district);
        $this->assertNull($anantnagLead->zone_id);
        $this->assertSame('Bijbehara Main', $anantnagLead->area_text);
    }
}
