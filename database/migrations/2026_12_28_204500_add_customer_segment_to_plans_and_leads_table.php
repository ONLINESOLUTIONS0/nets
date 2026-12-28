<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plans')) {
            Schema::table('plans', function (Blueprint $table) {
                if (!Schema::hasColumn('plans', 'customer_category')) {
                    $table->string('customer_category', 40)->default('Domestic')->after('category')->index();
                }
                if (!Schema::hasColumn('plans', 'connection_type')) {
                    $table->string('connection_type', 40)->default('All')->after('customer_category')->index();
                }
            });

            DB::table('plans')
                ->whereRaw('LOWER(COALESCE(category, "")) = ?', ['leased line'])
                ->update(['customer_category' => 'Enterprise']);
        }

        if (Schema::hasTable('connection_leads')) {
            Schema::table('connection_leads', function (Blueprint $table) {
                if (!Schema::hasColumn('connection_leads', 'customer_category')) {
                    $table->string('customer_category', 40)->default('Domestic')->after('connection_type')->index();
                }
                if (!Schema::hasColumn('connection_leads', 'email_verified_at')) {
                    $table->timestamp('email_verified_at')->nullable()->after('email');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('plans')) {
            Schema::table('plans', function (Blueprint $table) {
                if (Schema::hasColumn('plans', 'connection_type')) {
                    $table->dropColumn('connection_type');
                }
                if (Schema::hasColumn('plans', 'customer_category')) {
                    $table->dropColumn('customer_category');
                }
            });
        }

        if (Schema::hasTable('connection_leads')) {
            Schema::table('connection_leads', function (Blueprint $table) {
                if (Schema::hasColumn('connection_leads', 'email_verified_at')) {
                    $table->dropColumn('email_verified_at');
                }
                if (Schema::hasColumn('connection_leads', 'customer_category')) {
                    $table->dropColumn('customer_category');
                }
            });
        }
    }
};
