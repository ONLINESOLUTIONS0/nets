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
        Schema::table('resellers', function (Blueprint $table) {
            $table->string('agreement_file')->nullable()->after('commission_percent');
        });

        Schema::table('lcos', function (Blueprint $table) {
            $table->string('agreement_file')->nullable()->after('commission_percent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('resellers', function (Blueprint $table) {
            $table->dropColumn('agreement_file');
        });

        Schema::table('lcos', function (Blueprint $table) {
            $table->dropColumn('agreement_file');
        });
    }
};
