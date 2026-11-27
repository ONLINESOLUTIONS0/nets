<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('ip_address')->unique();
            $table->string('mac_address')->nullable();
            $table->string('vendor')->nullable();
            $table->string('status')->default('Unknown');
            $table->timestamp('last_seen')->nullable();
            $table->integer('ping_interval')->default(60);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
