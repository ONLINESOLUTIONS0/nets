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
        Schema::table('acs_devices', function (Blueprint $table) {
            $table->string('serial_number')->unique()->nullable();
            $table->string('mac_address')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('model_name')->nullable();
            $table->string('software_version')->nullable();
            $table->string('status')->default('offline');
            $table->timestamp('last_inform')->nullable();
            $table->unsignedBigInteger('subscriber_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('acs_devices', function (Blueprint $table) {
            $table->dropColumn([
                'serial_number',
                'mac_address',
                'ip_address',
                'manufacturer',
                'model_name',
                'software_version',
                'status',
                'last_inform',
                'subscriber_id'
            ]);
        });
    }
};
