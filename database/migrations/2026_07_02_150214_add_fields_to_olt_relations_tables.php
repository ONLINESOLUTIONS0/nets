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
        // For olt_ports (PON Ports)
        Schema::table('olt_ports', function (Blueprint $table) {
            $table->unsignedBigInteger('olt_id')->nullable();
            $table->string('name')->nullable();
            $table->string('status')->default('active');
            $table->integer('authorized_onus')->default(0);
            $table->integer('max_onus')->default(64);
        });

        // For olt_ge_ports (Uplinks)
        Schema::table('olt_ge_ports', function (Blueprint $table) {
            $table->unsignedBigInteger('olt_id')->nullable();
            $table->string('name')->nullable();
            $table->string('speed')->default('10G');
            $table->string('status')->default('up');
            $table->string('type')->default('optical');
        });

        // For olt_discovered_onus (Auto-Discovered ONUs)
        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            $table->unsignedBigInteger('olt_id')->nullable();
            $table->string('pon_port')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('vendor')->nullable();
            $table->string('signal_strength')->nullable();
            $table->string('status')->default('unauthorized');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('olt_ports', function (Blueprint $table) {
            $table->dropColumn(['olt_id', 'name', 'status', 'authorized_onus', 'max_onus']);
        });

        Schema::table('olt_ge_ports', function (Blueprint $table) {
            $table->dropColumn(['olt_id', 'name', 'speed', 'status', 'type']);
        });

        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            $table->dropColumn(['olt_id', 'pon_port', 'serial_number', 'mac_address', 'vendor', 'signal_strength', 'status']);
        });
    }
};
