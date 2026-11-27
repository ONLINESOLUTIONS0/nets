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
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number')->unique();
            $table->date('date');
            $table->enum('type', ['Payment', 'Receipt', 'Journal', 'Contra', 'Expense']);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('reference')->nullable();
            $table->text('narration')->nullable();
            $table->boolean('is_posted')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
