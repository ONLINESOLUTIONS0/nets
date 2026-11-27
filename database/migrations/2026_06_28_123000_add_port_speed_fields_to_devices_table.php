<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->string('port_speed')->nullable()->after('ping_interval');
            $table->integer('port_count')->nullable()->after('port_speed');
            $table->string('upstream_speed')->nullable()->after('port_count');
            $table->string('downstream_speed')->nullable()->after('upstream_speed');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['port_speed', 'port_count', 'upstream_speed', 'downstream_speed']);
        });
    }
};
