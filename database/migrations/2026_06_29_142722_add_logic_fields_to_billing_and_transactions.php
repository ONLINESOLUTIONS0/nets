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
        Schema::table('billing_accounts', function (Blueprint $table) {
            $table->string('name')->after('id');
            $table->string('type')->default('gateway')->after('name'); // gateway, wallet, cash, bank
            $table->decimal('balance', 12, 2)->default(0)->after('type');
            $table->string('currency')->default('INR')->after('balance');
            $table->string('status')->default('active')->after('currency'); // active, inactive
            $table->text('description')->nullable()->after('status');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('billing_account_id')->constrained('billing_accounts')->onDelete('cascade')->after('id');
            $table->string('type')->after('billing_account_id'); // credit, debit
            $table->decimal('amount', 12, 2)->after('type');
            $table->decimal('balance_after', 12, 2)->after('amount');
            $table->text('description')->nullable()->after('balance_after');
            $table->string('reference_type')->nullable()->after('description'); // App\Models\Payment
            $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['billing_account_id']);
            $table->dropColumn(['billing_account_id', 'type', 'amount', 'balance_after', 'description', 'reference_type', 'reference_id']);
        });

        Schema::table('billing_accounts', function (Blueprint $table) {
            $table->dropColumn(['name', 'type', 'balance', 'currency', 'status', 'description']);
        });
    }
};
