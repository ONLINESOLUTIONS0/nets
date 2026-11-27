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
            $table->string('vlan')->nullable()->change();
            $table->string('bandwidth_profile')->nullable()->change();
            $table->string('distance')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            //
        });
    }
};
