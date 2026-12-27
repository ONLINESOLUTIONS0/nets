<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('olt_user')) {
            Schema::create('olt_user', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('olt_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
                $table->unique(['olt_id', 'user_id'], 'olt_user_unique');
            });
        }

        if (Schema::hasTable('olt_zones')) {
            Schema::table('olt_zones', function (Blueprint $table) {
                if (!Schema::hasColumn('olt_zones', 'district')) {
                    $table->string('district', 120)->nullable()->after('city')->index();
                }
            });

            DB::table('olt_zones')
                ->whereNull('district')
                ->whereNotNull('city')
                ->where('city', '!=', '')
                ->update(['district' => DB::raw('city')]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('olt_user');
        if (Schema::hasTable('olt_zones') && Schema::hasColumn('olt_zones', 'district')) {
            Schema::table('olt_zones', function (Blueprint $table) {
                $table->dropColumn('district');
            });
        }
    }
};
