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
            $table->unsignedBigInteger('subscriber_id')->nullable();
            $table->integer('ont_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            $table->dropColumn(['subscriber_id', 'ont_id']);
        });
    }
};
