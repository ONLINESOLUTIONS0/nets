<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriberDataUsage extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscriber_id',
        'date',
        'download_bytes',
        'upload_bytes',
        'total_bytes',
        'last_counter_dl',
        'last_counter_ul',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    /**
     * Ensure counter columns exist and any legacy cumulative rows are converted into daily deltas
     * (self-heals deployments where artisan migrate was not run manually after code pull).
     */
    public static function ensureCounterTrackingReady(): void
    {
        if (\Illuminate\Support\Facades\Cache::get('sdu_counter_schema_v1')) {
            return;
        }

        $lock = \Illuminate\Support\Facades\Cache::lock('sdu_counter_migrate_lock', 60);
        if (!$lock->get()) {
            return;
        }

        try {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('subscriber_data_usages', 'last_counter_dl')) {
                \Illuminate\Support\Facades\Schema::table('subscriber_data_usages', function ($table) {
                    $table->unsignedBigInteger('last_counter_dl')->nullable()->after('total_bytes');
                    $table->unsignedBigInteger('last_counter_ul')->nullable()->after('last_counter_dl');
                });
            }

            $subscriberIds = \Illuminate\Support\Facades\DB::table('subscriber_data_usages')
                ->whereNull('last_counter_dl')
                ->distinct()
                ->pluck('subscriber_id');

            foreach ($subscriberIds as $subId) {
                $rows = \Illuminate\Support\Facades\DB::table('subscriber_data_usages')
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

                    \Illuminate\Support\Facades\DB::table('subscriber_data_usages')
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

            $migrationName = '2026_11_27_234000_add_last_counter_to_subscriber_data_usages_table';
            if (\Illuminate\Support\Facades\Schema::hasTable('migrations')
                && !\Illuminate\Support\Facades\DB::table('migrations')->where('migration', $migrationName)->exists()) {
                $nextBatch = ((int) \Illuminate\Support\Facades\DB::table('migrations')->max('batch')) + 1;
                \Illuminate\Support\Facades\DB::table('migrations')->insert([
                    'migration' => $migrationName,
                    'batch' => max(1, $nextBatch),
                ]);
            }

            \Illuminate\Support\Facades\Cache::forever('sdu_counter_schema_v1', true);
        } finally {
            $lock->release();
        }
    }

    /**
     * Record a live cumulative MikroTik byte counter as an accurate daily delta,
     * preserving cumulative history across midnight boundaries and mid-day router reboots.
     */
    public static function recordRouterCounter(int $subscriberId, string $date, int $counterDl, int $counterUl, int $throttleSeconds = 0): self
    {
        self::ensureCounterTrackingReady();

        $counterDl = max(0, $counterDl);
        $counterUl = max(0, $counterUl);

        $latest = self::where('subscriber_id', $subscriberId)
            ->where('date', '<=', $date)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first();

        if ($latest && $latest->date === $date) {
            if ($throttleSeconds > 0 && $latest->updated_at && $latest->updated_at->diffInSeconds(now()) < $throttleSeconds) {
                return $latest;
            }

            $prevDl = $latest->last_counter_dl !== null ? (int) $latest->last_counter_dl : (int) $latest->download_bytes;
            $prevUl = $latest->last_counter_ul !== null ? (int) $latest->last_counter_ul : (int) $latest->upload_bytes;

            $deltaDl = ($counterDl >= $prevDl) ? ($counterDl - $prevDl) : $counterDl;
            $deltaUl = ($counterUl >= $prevUl) ? ($counterUl - $prevUl) : $counterUl;

            $latest->download_bytes = (int) $latest->download_bytes + $deltaDl;
            $latest->upload_bytes = (int) $latest->upload_bytes + $deltaUl;
            $latest->total_bytes = $latest->download_bytes + $latest->upload_bytes;
            $latest->last_counter_dl = $counterDl;
            $latest->last_counter_ul = $counterUl;
            $latest->save();

            return $latest;
        }

        if ($latest) {
            $prevDl = $latest->last_counter_dl !== null ? (int) $latest->last_counter_dl : (int) $latest->download_bytes;
            $prevUl = $latest->last_counter_ul !== null ? (int) $latest->last_counter_ul : (int) $latest->upload_bytes;

            $dailyDl = ($counterDl >= $prevDl) ? ($counterDl - $prevDl) : $counterDl;
            $dailyUl = ($counterUl >= $prevUl) ? ($counterUl - $prevUl) : $counterUl;
        } else {
            $dailyDl = $counterDl;
            $dailyUl = $counterUl;
        }

        return self::create([
            'subscriber_id' => $subscriberId,
            'date' => $date,
            'download_bytes' => $dailyDl,
            'upload_bytes' => $dailyUl,
            'total_bytes' => $dailyDl + $dailyUl,
            'last_counter_dl' => $counterDl,
            'last_counter_ul' => $counterUl,
        ]);
    }
}
