<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            $table->string('tx_power')->default('+2.1 dBm');
            $table->string('rx_power')->default('-23.5 dBm');
            $table->string('distance')->default('450m');
            $table->integer('vlan')->default(100);
            $table->string('bandwidth_profile')->default('50M');
            $table->string('connection_mode')->default('Route');
            $table->boolean('los_alarm')->default(false);
            $table->boolean('dying_gasp')->default(false);
            $table->string('admin_status')->default('enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            $table->dropColumn([
                'tx_power',
                'rx_power',
                'distance',
                'vlan',
                'bandwidth_profile',
                'connection_mode',
                'los_alarm',
                'dying_gasp',
                'admin_status'
            ]);
        });
    }
};
