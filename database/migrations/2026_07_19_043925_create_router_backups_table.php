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
        Schema::create('router_backups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mikrotik_router_id')->nullable();
            $table->string('router_name')->nullable();
            $table->string('router_ip')->nullable();
            $table->string('file_path');
            $table->timestamps();
            
            $table->foreign('mikrotik_router_id')->references('id')->on('mikrotik_routers')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('router_backups');
    }
};
