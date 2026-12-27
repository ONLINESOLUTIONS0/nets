<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olts', function (Blueprint $table) {
            if (!Schema::hasColumn('olts', 'consecutive_failures')) {
                $table->integer('consecutive_failures')->default(0)->after('last_poll_error');
                // Nokia on this network applies one shared "HSI" bandwidth profile; per-speed shaping is done on the router.
                $table->boolean('qos_push')->default(false)->after('consecutive_failures');
                $table->string('default_qos_profile')->default('HSI')->after('qos_push');
            }
        });

        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_discovered_onus', 'admin_source')) {
                // who last changed the admin state: manual | billing | olt (read back from OLT)
                $table->string('admin_source')->nullable()->after('admin_status');
            }
        });

        if (!Schema::hasTable('olt_alert_states')) {
            Schema::create('olt_alert_states', function (Blueprint $table) {
                $table->id();
                $table->foreignId('olt_id')->nullable()->constrained('olts')->cascadeOnDelete();
                $table->string('alert_key', 191)->unique();
                $table->string('alert_type', 60);
                $table->boolean('active')->default(false);
                $table->text('message')->nullable();
                $table->timestamp('first_triggered_at')->nullable();
                $table->timestamp('last_sent_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('olt_command_logs')) {
            Schema::create('olt_command_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('olt_id')->nullable()->constrained('olts')->nullOnDelete();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('source', 20)->default('ui');   // ui | cli | billing | poll
                $table->string('mode', 12)->default('live');    // live | dry_run | blocked
                $table->string('risk', 10)->default('write');   // write | danger
                $table->text('command');
                $table->boolean('success')->default(true);
                $table->text('output')->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        $now = now();
        $defaults = [
            'olt_write_mode'                  => 'dry_run',
            'olt_allow_unverified_vendors'    => '0',
            'olt_cli_write_enabled'           => '0',
            'olt_auto_disable_enabled'        => '0',
            'olt_auto_disable_grace_days'     => '0',
            'olt_auto_disable_max_changes'    => '15',
            'olt_alerts_enabled'              => '0',
            'olt_alert_pon_threshold'         => '3',
            'olt_alert_temp_c'                => '70',
            'olt_alert_cpu_pct'               => '90',
            'olt_alert_mem_pct'               => '92',
            'olt_alert_new_onu'               => '1',
            'olt_alert_failures_before_down'  => '2',
            'olt_alert_reminder_minutes'      => '360',
        ];
        foreach ($defaults as $key => $value) {
            if (!DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => $value, 'group' => 'olt_automation', 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // Seed admin_source from what the OLT really reported (disabled ONUs without a recorded source were set manually).
        DB::table('olt_discovered_onus')->where('admin_status', 'disabled')->whereNull('admin_source')->update(['admin_source' => 'manual']);
    }

    public function down(): void
    {
        Schema::dropIfExists('olt_command_logs');
        Schema::dropIfExists('olt_alert_states');
    }
};
