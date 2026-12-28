<?php

namespace Tests\Feature;

use App\Console\Commands\PollMikrotikSessions;
use App\Models\Subscriber;
use App\Models\SubscriberSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PollMikrotikSessionsTest extends TestCase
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

    private function createSubscriber(array $overrides = []): Subscriber
    {
        return Subscriber::create(array_merge([
            'username' => 'sub_test_user',
            'password' => Hash::make('secret123'),
            'full_name' => 'Bilal Ahmad',
            'phone' => '9906112233',
            'connection_type' => 'Static',
            'static_ip' => '192.168.66.15',
            'mac_address' => '48:8F:5A:56:15:69',
            'status' => 'Active',
        ], $overrides));
    }

    public function test_continuous_static_ip_with_old_netwatch_since_never_splits_every_minute(): void
    {
        $sub = $this->createSubscriber();
        $nwSince = Carbon::parse('2026-12-28 08:10:22', 'UTC');

        // Poll 1 at 15:10:07: no open session yet -> creates ONE session backdated to Netwatch since
        $poll1 = Carbon::parse('2026-12-28 15:10:07', 'UTC');
        PollMikrotikSessions::applySessionDecisions([
            $sub->id => [
                'sub' => $sub,
                'ip' => '192.168.66.15',
                'mac' => '48:8F:5A:56:15:69',
                'online' => true,
                'start_at' => $nwSince->copy(),
                'bounced' => false,
                'tr' => null,
            ],
        ], $poll1);

        $this->assertSame(1, SubscriberSession::count());
        $sess = SubscriberSession::firstOrFail();
        $this->assertSame('2026-12-28 08:10:22', Carbon::parse($sess->start_time)->format('Y-m-d H:i:s'));
        $this->assertNull($sess->end_time);

        // Polls 2 & 3 one and two minutes later with same stale Netwatch since and bounced=false -> NO split!
        foreach (['2026-12-28 15:11:07', '2026-12-28 15:12:07'] as $ts) {
            PollMikrotikSessions::applySessionDecisions([
                $sub->id => [
                    'sub' => $sub,
                    'ip' => '192.168.66.15',
                    'mac' => '48:8F:5A:56:15:69',
                    'online' => true,
                    'start_at' => $nwSince->copy(),
                    'bounced' => false,
                    'tr' => null,
                ],
            ], Carbon::parse($ts, 'UTC'));
        }

        $this->assertSame(1, SubscriberSession::count());
        $stillOpen = SubscriberSession::firstOrFail();
        $this->assertNull($stillOpen->end_time);
        $this->assertSame('2026-12-28 08:10:22', Carbon::parse($stillOpen->start_time)->format('Y-m-d H:i:s'));

        // Poll 4: Genuine Netwatch bounce at 15:15:30 -> closes old session and starts new one
        $bounceAt = Carbon::parse('2026-12-28 15:15:30', 'UTC');
        PollMikrotikSessions::applySessionDecisions([
            $sub->id => [
                'sub' => $sub,
                'ip' => '192.168.66.15',
                'mac' => '48:8F:5A:56:15:69',
                'online' => true,
                'start_at' => $bounceAt->copy(),
                'bounced' => true,
                'tr' => null,
            ],
        ], Carbon::parse('2026-12-28 15:16:07', 'UTC'));

        $this->assertSame(2, SubscriberSession::count());
        $rows = SubscriberSession::orderBy('id')->get();
        $this->assertNotNull($rows[0]->end_time);
        $this->assertNull($rows[1]->end_time);
        $this->assertSame('2026-12-28 15:15:30', Carbon::parse($rows[1]->start_time)->format('Y-m-d H:i:s'));
    }

    public function test_merge_bogus_split_sessions_collapses_cron_fragments_and_preserves_real_disconnects(): void
    {
        $sub = $this->createSubscriber();

        // Genuine earlier session (ended 3 hours before cron fragments)
        SubscriberSession::create([
            'subscriber_id' => $sub->id,
            'start_time' => '2026-12-28 09:00:00',
            'end_time' => '2026-12-28 10:30:00',
            'ip_address' => '192.168.66.15',
        ]);

        // Bogus 5-6s cron fragments every minute where end_time ~= created_at
        $fragments = [
            ['2026-12-28 15:06:02', '2026-12-28 15:06:07', '2026-12-28 15:06:07'],
            ['2026-12-28 15:07:02', '2026-12-28 15:07:08', '2026-12-28 15:07:08'],
            ['2026-12-28 15:08:02', '2026-12-28 15:08:08', '2026-12-28 15:08:08'],
        ];
        foreach ($fragments as [$s, $e, $c]) {
            $row = SubscriberSession::create([
                'subscriber_id' => $sub->id,
                'start_time' => $s,
                'end_time' => $e,
                'ip_address' => '192.168.66.15',
            ]);
            SubscriberSession::where('id', $row->id)->update(['created_at' => $c, 'updated_at' => $c]);
        }

        // Latest currently-active row
        SubscriberSession::create([
            'subscriber_id' => $sub->id,
            'start_time' => '2026-12-28 15:09:01',
            'end_time' => null,
            'ip_address' => '192.168.66.15',
        ]);

        $deleted = PollMikrotikSessions::mergeBogusSplitSessions(Carbon::parse('2026-12-28 00:00:00'));

        $this->assertSame(3, $deleted);
        $this->assertSame(2, SubscriberSession::count());
        $final = SubscriberSession::orderBy('start_time')->get();
        $this->assertSame('2026-12-28 09:00:00', Carbon::parse($final[0]->start_time)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-28 10:30:00', Carbon::parse($final[0]->end_time)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-28 15:06:02', Carbon::parse($final[1]->start_time)->format('Y-m-d H:i:s'));
        $this->assertNull($final[1]->end_time);
    }

    public function test_subscriber_profile_renders_session_history_in_ist_timezone(): void
    {
        $admin = User::create([
            'username' => 'admin_qa',
            'full_name' => 'Admin QA',
            'password' => Hash::make('secret123'),
            'role' => 'Admin',
            'is_admin' => true,
            'is_active' => true,
        ]);
        $sub = $this->createSubscriber();
        SubscriberSession::create([
            'subscriber_id' => $sub->id,
            'start_time' => '2026-12-28 15:12:02',
            'end_time' => '2026-12-28 15:45:02',
            'ip_address' => '192.168.66.15',
        ]);

        // 15:12:02 UTC == 08:42:02 PM IST; 15:45:02 UTC == 09:15:02 PM IST
        $this->actingAs($admin)
            ->get("/subscribers/{$sub->id}/view")
            ->assertOk()
            ->assertSee('Start Time (IST)')
            ->assertSee('End Time (IST)')
            ->assertSee('2026-12-28 08:42:02 PM')
            ->assertSee('2026-12-28 09:15:02 PM')
            ->assertSee('33m 0s');
    }
}
