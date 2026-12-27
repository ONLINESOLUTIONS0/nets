<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olts', function (Blueprint $table) {
            if (!Schema::hasColumn('olts', 'pon_port_capacity')) {
                $table->unsignedSmallInteger('pon_port_capacity')->default(16)->after('hardware_model');
            }
        });

        // Align existing OLTs so pon_port_capacity is at least their existing PON port count
        foreach (DB::table('olts')->get(['id', 'pon_port_capacity']) as $olt) {
            $count = DB::table('olt_ports')->where('olt_id', $olt->id)->count();
            if ($count > 0) {
                DB::table('olts')->where('id', $olt->id)->update(['pon_port_capacity' => max($count, (int) ($olt->pon_port_capacity ?: 16))]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('olts', function (Blueprint $table) {
            if (Schema::hasColumn('olts', 'pon_port_capacity')) {
                $table->dropColumn('pon_port_capacity');
            }
        });
    }
};
