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
        Schema::table('subscriber_sessions', function (Blueprint $table) {
            $table->foreignId('subscriber_id')->after('id')->constrained()->onDelete('cascade');
            $table->timestamp('start_time')->nullable()->after('subscriber_id');
            $table->timestamp('end_time')->nullable()->after('start_time');
            $table->string('ip_address')->nullable()->after('end_time');
            $table->string('mac_address')->nullable()->after('ip_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriber_sessions', function (Blueprint $table) {
            $table->dropForeign(['subscriber_id']);
            $table->dropColumn(['subscriber_id', 'start_time', 'end_time', 'ip_address', 'mac_address']);
        });
    }
};
