<?php

namespace Tests\Feature;

use App\Models\Subscriber;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerSpeedFastConfigTest extends TestCase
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

    public function test_fast_config_requires_authentication_and_returns_cached_fastcom_token(): void
    {
        Cache::forget('absnet:fastcom_public_token');

        $this->getJson('/api/customer/speed/fast-config')->assertStatus(401);

        $plainToken = 'cust_fast_tok_' . Str::random(16);
        $sub = new Subscriber();
        $sub->username = 'fast_user_1';
        $sub->full_name = 'Fast Test User';
        $sub->phone = '9906112299';
        $sub->password = bcrypt('secret123');
        $sub->api_token = hash('sha256', $plainToken);
        $sub->status = 'Active';
        $sub->save();

        Http::fake([
            'https://fast.com/' => Http::response('<script src="app-abc123.js"></script>', 200),
            'https://fast.com/app-abc123.js' => Http::response('var cfg={token:"CUSTOMFASTTOKEN99"};', 200),
        ]);

        $resp = $this->withHeaders([
            'Authorization' => 'Bearer ' . $plainToken,
        ])->getJson('/api/customer/speed/fast-config');

        $resp->assertOk()
            ->assertJson([
                'status' => 'ok',
                'provider' => 'fast.com',
                'token' => 'CUSTOMFASTTOKEN99',
                'api_url' => 'https://api.fast.com/netflix/speedtest/v2',
                'url_count' => 5,
            ]);
    }

    public function test_support_assistant_diagnoses_expired_plan_los_alarm_and_billing_queries(): void
    {
        $plan = new \App\Models\Plan();
        $plan->plan_name = 'Fiber Pro 150M';
        $plan->download_mbps = 150;
        $plan->upload_mbps = 150;
        $plan->monthly_price = 999;
        $plan->gst_percentage = 18;
        $plan->is_active = true;
        $plan->show_on_portal = true;
        $plan->save();

        $plainToken = 'cust_bot_tok_' . Str::random(16);
        $sub = new Subscriber();
        $sub->username = 'bot_user_1';
        $sub->full_name = 'Bot Test Customer';
        $sub->phone = '9906112200';
        $sub->password = bcrypt('secret123');
        $sub->api_token = hash('sha256', $plainToken);
        $sub->plan_id = $plan->id;
        $sub->monthly_price = 999;
        $sub->status = 'Active';
        $sub->expiry_date = now()->subDays(2)->toDateString();
        $sub->save();

        $headers = ['Authorization' => 'Bearer ' . $plainToken];

        // Case 1: Expired plan triggers critical Plan Expired root cause + billing action
        $expiredResp = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', ['message' => 'Why is my internet not working?'])
            ->assertOk()
            ->json();
        $this->assertSame('critical', $expiredResp['overall_health']);
        $this->assertStringContainsString('Expired', (string) $expiredResp['root_cause']);
        $this->assertSame('billing', $expiredResp['suggested_actions'][0]['action'] ?? null);

        // Case 2: Renew plan & add OLT LOS alarm -> diagnoses Red LOS / Fiber Disconnected
        $sub->expiry_date = now()->addDays(20)->toDateString();
        $sub->save();

        $olt = \App\Models\Olt::create([
            'name' => 'Pulwama-OLT-Bot',
            'ip_address' => '192.168.77.250',
            'vendor' => 'Nokia',
            'is_active' => true,
        ]);
        $onu = \App\Models\OltDiscoveredOnu::create([
            'olt_id' => $olt->id,
            'pon_port' => '1/1/1/1',
            'ont_id' => '5',
            'serial_number' => 'ALCLBOTTEST1',
            'subscriber_id' => $sub->id,
            'los_alarm' => true,
            'oper_status' => 'offline',
            'rx_power' => '-35.0',
            'removal_pending' => false,
        ]);

        $losResp = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', ['message' => 'Internet down'])
            ->assertOk()
            ->json();
        $this->assertSame('critical', $losResp['overall_health']);
        $this->assertStringContainsString('LOS', (string) $losResp['root_cause']);
        $this->assertSame('create_ticket', $losResp['suggested_actions'][0]['action'] ?? null);

        // Case 3: Healthy fiber + MikroTik online + Billing Q&A answers with plan & GST details
        $onu->update(['los_alarm' => false, 'oper_status' => 'online', 'rx_power' => '-19.1']);
        $mockMikrotik = \Mockery::mock(\App\Services\MikrotikService::class);
        $mockMikrotik->shouldReceive('getSubscriberLiveSpeed')->andReturn([
            'status' => 'online',
            'current_download' => 18.4,
            'current_upload' => 4.2,
        ]);
        $this->app->instance(\App\Services\MikrotikService::class, $mockMikrotik);

        $billResp = $this->withHeaders($headers)
            ->postJson('/api/customer/support/assistant', ['message' => 'What is my plan renewal price and expiry?'])
            ->assertOk()
            ->json();
        $this->assertSame('healthy', $billResp['overall_health']);
        $this->assertStringContainsString('Fiber Pro 150M', (string) $billResp['reply']);
        $this->assertStringContainsString('20 day', (string) $billResp['reply']);
    }
}
