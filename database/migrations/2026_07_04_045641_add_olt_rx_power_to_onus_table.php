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
            $table->string('olt_rx_power')->nullable()->after('rx_power');
            $table->string('ont_temperature')->nullable()->after('olt_rx_power');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            $table->dropColumn(['olt_rx_power', 'ont_temperature']);
        });
    }
};
