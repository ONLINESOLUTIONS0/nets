<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('subscriber_data_usages', 'last_counter_dl')) {
            Schema::table('subscriber_data_usages', function (Blueprint $table) {
                $table->unsignedBigInteger('last_counter_dl')->nullable()->after('total_bytes');
                $table->unsignedBigInteger('last_counter_ul')->nullable()->after('last_counter_dl');
            });
        }

        // Convert legacy cumulative router counters into true per-day deltas
        $subscriberIds = DB::table('subscriber_data_usages')
            ->whereNull('last_counter_dl')
            ->distinct()
            ->pluck('subscriber_id');

        foreach ($subscriberIds as $subId) {
            $rows = DB::table('subscriber_data_usages')
                ->where('subscriber_id', $subId)
                ->orderBy('date', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $prevDl = null;
            $prevUl = null;

            foreach ($rows as $row) {
                $rawDl = max(0, (int) $row->download_bytes);
                $rawUl = max(0, (int) $row->upload_bytes);

                if ($prevDl === null) {
                    $dailyDl = $rawDl;
                    $dailyUl = $rawUl;
                } else {
                    $dailyDl = ($rawDl >= $prevDl) ? ($rawDl - $prevDl) : $rawDl;
                    $dailyUl = ($rawUl >= $prevUl) ? ($rawUl - $prevUl) : $rawUl;
                }

                DB::table('subscriber_data_usages')
                    ->where('id', $row->id)
                    ->update([
                        'download_bytes' => $dailyDl,
                        'upload_bytes' => $dailyUl,
                        'total_bytes' => $dailyDl + $dailyUl,
                        'last_counter_dl' => $rawDl,
                        'last_counter_ul' => $rawUl,
                    ]);

                $prevDl = $rawDl;
                $prevUl = $rawUl;
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('subscriber_data_usages', 'last_counter_dl')) {
            Schema::table('subscriber_data_usages', function (Blueprint $table) {
                $table->dropColumn(['last_counter_dl', 'last_counter_ul']);
            });
        }
    }
};
