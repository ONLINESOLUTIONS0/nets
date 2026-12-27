<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('connection_leads')) {
            return;
        }

        Schema::create('connection_leads', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 32)->unique();
            $table->string('full_name', 120);
            $table->string('phone', 30)->index();
            $table->string('email', 120)->nullable();
            $table->foreignId('zone_id')->nullable()->constrained('olt_zones')->nullOnDelete();
            $table->string('area_text', 120)->nullable();
            $table->text('address');
            $table->string('pin_code', 20)->nullable();
            $table->string('connection_type', 40)->default('Optical Fiber');
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->string('source', 40)->default('web_booking');
            $table->string('status', 30)->default('new')->index();
            $table->foreignId('assigned_engineer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained('subscribers')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connection_leads');
    }
};
