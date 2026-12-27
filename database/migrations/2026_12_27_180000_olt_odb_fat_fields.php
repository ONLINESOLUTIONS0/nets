<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olt_odbs', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_odbs', 'fat_name')) {
                $table->string('fat_name')->nullable()->after('name');            // name / ID of the FAT box this splitter sits in
                $table->string('fat_location')->nullable()->after('fat_name');    // where it is installed (area / pole / building)
                $table->string('install_status', 20)->default('not_installed')->after('fat_location'); // installed | not_installed
                $table->date('installed_on')->nullable()->after('install_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('olt_odbs', function (Blueprint $table) {
            foreach (['fat_name', 'fat_location', 'install_status', 'installed_on'] as $c) {
                if (Schema::hasColumn('olt_odbs', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
