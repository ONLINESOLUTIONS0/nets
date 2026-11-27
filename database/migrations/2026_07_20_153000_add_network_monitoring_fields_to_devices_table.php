<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            if (!Schema::hasColumn('devices', 'device_type')) {
                $table->string('device_type')->default('Core Router')->after('vendor');
            }
            if (!Schema::hasColumn('devices', 'monitoring_protocol')) {
                $table->string('monitoring_protocol')->default('ICMP')->after('device_type');
            }
            if (!Schema::hasColumn('devices', 'monitoring_port')) {
                $table->integer('monitoring_port')->nullable()->default(80)->after('monitoring_protocol');
            }
            if (!Schema::hasColumn('devices', 'snmp_community')) {
                $table->string('snmp_community')->nullable()->default('public')->after('monitoring_port');
            }
            if (!Schema::hasColumn('devices', 'enable_alerts')) {
                $table->boolean('enable_alerts')->default(true)->after('snmp_community');
            }
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['device_type', 'monitoring_protocol', 'monitoring_port', 'snmp_community', 'enable_alerts']);
        });
    }
};
