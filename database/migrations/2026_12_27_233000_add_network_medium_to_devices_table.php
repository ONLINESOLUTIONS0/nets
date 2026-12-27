<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('devices', 'connection_type')) {
            Schema::table('devices', function (Blueprint $table) {
                $table->string('connection_type', 30)->default('Fiber')->after('zone_id');
            });

            DB::table('devices')
                ->where(function ($q) {
                    $q->where('device_type', 'like', '%Wireless%')
                        ->orWhere('device_type', 'like', '%AP%')
                        ->orWhere('device_type', 'like', '%PTP%')
                        ->orWhereNotNull('ssid');
                })
                ->update(['connection_type' => 'Wireless']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('devices', 'connection_type')) {
            Schema::table('devices', function (Blueprint $table) {
                $table->dropColumn('connection_type');
            });
        }
    }
};
