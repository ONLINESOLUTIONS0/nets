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
        Schema::table('recharges', function (Blueprint $table) {
            $table->foreignId('subscriber_id')->after('id')->constrained('subscribers')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->after('subscriber_id')->constrained('plans')->nullOnDelete();
            $table->string('plan_name')->nullable()->after('plan_id');
            $table->integer('months')->default(1)->after('plan_name');
            $table->decimal('amount', 10, 2)->default(0)->after('months');
            $table->string('reference')->nullable()->after('amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recharges', function (Blueprint $table) {
            $table->dropForeign(['subscriber_id']);
            $table->dropForeign(['plan_id']);
            $table->dropColumn(['subscriber_id', 'plan_id', 'plan_name', 'months', 'amount', 'reference']);
        });
    }
};
