<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ont_recoveries')) {
            return;
        }

        Schema::create('ont_recoveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subscriber_id')->nullable()->index();
            $table->unsignedBigInteger('onu_id')->nullable()->index();
            $table->unsignedBigInteger('olt_id')->nullable()->index();
            $table->unsignedBigInteger('odb_id')->nullable()->index();
            $table->unsignedBigInteger('zone_id')->nullable()->index();
            $table->unsignedBigInteger('assigned_to')->nullable()->index();
            $table->unsignedBigInteger('requested_by')->nullable();

            $table->string('customer_name');
            $table->string('customer_phone', 40)->nullable();
            $table->string('customer_address', 500)->nullable();

            $table->string('ont_serial', 64)->nullable();
            $table->string('ont_model', 120)->nullable();
            $table->string('pon_port', 64)->nullable();
            $table->string('fat_code', 80)->nullable();
            $table->unsignedInteger('fat_port')->nullable();

            $table->boolean('recover_ont')->default(true);
            $table->boolean('recover_adapter')->default(true);
            $table->boolean('recover_patch_cord')->default(true);
            $table->boolean('recover_router')->default(false);
            $table->string('other_accessories', 255)->nullable();

            $table->string('reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('Pending')->index(); // Pending, In Progress, Recovered, Cancelled
            $table->json('recovered_items_json')->nullable();
            $table->string('proof_photo', 255)->nullable();
            $table->text('completion_notes')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('recovered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ont_recoveries');
    }
};
