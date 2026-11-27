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
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('plan_name');
            $table->integer('download_mbps')->default(10);
            $table->integer('upload_mbps')->default(5);
            $table->integer('data_cap_gb')->nullable();
            $table->decimal('monthly_price', 10, 2)->default(0.00);
            $table->integer('burst_download')->nullable();
            $table->integer('burst_upload')->nullable();
            $table->integer('burst_threshold_dl')->nullable();
            $table->integer('burst_threshold_ul')->nullable();
            $table->integer('burst_time')->nullable();
            $table->integer('priority')->default(8);
            $table->string('address_pool')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
