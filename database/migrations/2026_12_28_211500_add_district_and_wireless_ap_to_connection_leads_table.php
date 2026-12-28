<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('connection_leads')) {
            return;
        }

        Schema::table('connection_leads', function (Blueprint $table) {
            if (!Schema::hasColumn('connection_leads', 'district')) {
                $table->string('district', 80)->nullable()->index()->after('email_verified_at');
            }
            if (!Schema::hasColumn('connection_leads', 'wireless_ap_id')) {
                $table->unsignedBigInteger('wireless_ap_id')->nullable()->index()->after('zone_id');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('connection_leads')) {
            return;
        }

        Schema::table('connection_leads', function (Blueprint $table) {
            if (Schema::hasColumn('connection_leads', 'wireless_ap_id')) {
                $table->dropColumn('wireless_ap_id');
            }
            if (Schema::hasColumn('connection_leads', 'district')) {
                $table->dropColumn('district');
            }
        });
    }
};
