<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('subscriber_sessions')) {
            return;
        }

        Schema::table('subscriber_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('subscriber_sessions', 'download_bytes')) {
                $table->unsignedBigInteger('download_bytes')->default(0)->after('mac_address');
            }
            if (!Schema::hasColumn('subscriber_sessions', 'upload_bytes')) {
                $table->unsignedBigInteger('upload_bytes')->default(0)->after('download_bytes');
            }
            if (!Schema::hasColumn('subscriber_sessions', 'total_bytes')) {
                $table->unsignedBigInteger('total_bytes')->default(0)->after('upload_bytes');
            }
            if (!Schema::hasColumn('subscriber_sessions', 'last_counter_dl')) {
                $table->unsignedBigInteger('last_counter_dl')->nullable()->after('total_bytes');
            }
            if (!Schema::hasColumn('subscriber_sessions', 'last_counter_ul')) {
                $table->unsignedBigInteger('last_counter_ul')->nullable()->after('last_counter_dl');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('subscriber_sessions')) {
            return;
        }

        Schema::table('subscriber_sessions', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                'download_bytes',
                'upload_bytes',
                'total_bytes',
                'last_counter_dl',
                'last_counter_ul',
            ], fn ($c) => Schema::hasColumn('subscriber_sessions', $c)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
