<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_discovered_onus', 'removal_pending')) {
                $table->boolean('removal_pending')->default(false)->index();
                $table->string('removal_reason')->nullable();
                $table->string('removed_subscriber_name')->nullable();
                $table->timestamp('removal_requested_at')->nullable();
                $table->unsignedInteger('removal_attempts')->default(0);
                $table->text('removal_last_error')->nullable();
            }
        });

        $now = now();
        foreach (['olt_remove_onu_on_subscriber_delete' => '1', 'olt_removal_max_per_run' => '10'] as $key => $value) {
            if (!DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => $value, 'group' => 'olt_automation', 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // The billing-automation switches were removed: billing is handled on the server, not on the OLT.
        DB::table('settings')->whereIn('key', [
            'olt_auto_disable_enabled', 'olt_auto_disable_grace_days', 'olt_auto_disable_max_changes', 'olt_billing_last_run',
        ])->delete();
    }

    public function down(): void
    {
        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            foreach (['removal_pending', 'removal_reason', 'removed_subscriber_name', 'removal_requested_at', 'removal_attempts', 'removal_last_error'] as $col) {
                if (Schema::hasColumn('olt_discovered_onus', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
