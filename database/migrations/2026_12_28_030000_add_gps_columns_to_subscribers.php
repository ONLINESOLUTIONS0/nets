<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('subscribers')) {
            return;
        }

        Schema::table('subscribers', function (Blueprint $table) {
            if (!Schema::hasColumn('subscribers', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('state');
            }
            if (!Schema::hasColumn('subscribers', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('subscribers', 'gps_accuracy_m')) {
                $table->decimal('gps_accuracy_m', 8, 2)->nullable()->after('longitude');
            }
            if (!Schema::hasColumn('subscribers', 'gps_locked_at')) {
                $table->timestamp('gps_locked_at')->nullable()->after('gps_accuracy_m');
            }
            if (!Schema::hasColumn('subscribers', 'gps_locked_by')) {
                $table->unsignedBigInteger('gps_locked_by')->nullable()->after('gps_locked_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('subscribers')) {
            return;
        }

        Schema::table('subscribers', function (Blueprint $table) {
            foreach (['gps_locked_by', 'gps_locked_at', 'gps_accuracy_m', 'longitude', 'latitude'] as $col) {
                if (Schema::hasColumn('subscribers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
