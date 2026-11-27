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
        Schema::table('olt_ports', function (Blueprint $table) {
            $table->string('tx_power')->nullable()->after('status');
            $table->string('temperature')->nullable()->after('tx_power');
            $table->string('voltage')->nullable()->after('temperature');
            $table->string('laser_bias_current')->nullable()->after('voltage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('olt_ports', function (Blueprint $table) {
            $table->dropColumn(['tx_power', 'temperature', 'voltage', 'laser_bias_current']);
        });
    }
};
