<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('olt_odbs')) {
            return;
        }

        Schema::table('olt_odbs', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_odbs', 'gps_accuracy_m')) {
                $table->decimal('gps_accuracy_m', 8, 2)->nullable()->after('longitude');
            }
            if (!Schema::hasColumn('olt_odbs', 'gps_locked_at')) {
                $table->timestamp('gps_locked_at')->nullable()->after('gps_accuracy_m');
            }
            if (!Schema::hasColumn('olt_odbs', 'gps_locked_by')) {
                $table->unsignedBigInteger('gps_locked_by')->nullable()->after('gps_locked_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('olt_odbs')) {
            return;
        }

        Schema::table('olt_odbs', function (Blueprint $table) {
            foreach (['gps_locked_by', 'gps_locked_at', 'gps_accuracy_m'] as $col) {
                if (Schema::hasColumn('olt_odbs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
