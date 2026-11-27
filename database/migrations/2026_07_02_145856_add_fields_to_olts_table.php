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
        Schema::table('olts', function (Blueprint $table) {
            $table->string('name')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('vendor')->nullable();
            $table->string('hardware_model')->nullable();
            $table->string('snmp_read_community')->default('public');
            $table->string('status')->default('offline');
            $table->string('uptime')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('olts', function (Blueprint $table) {
            $table->dropColumn([
                'name',
                'ip_address',
                'vendor',
                'hardware_model',
                'snmp_read_community',
                'status',
                'uptime'
            ]);
        });
    }
};
