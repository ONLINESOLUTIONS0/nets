<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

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

    public static function subscriberPlanMaxMbps(?Subscriber $sub): ?float
    {
        if (!$sub) {
            return null;
        }
        $plan = $sub->relationLoaded('plan') ? $sub->plan : ($sub->plan_id ? $sub->plan : null);
        if (!$plan) {
            return null;
        }
        $max = max((float) ($plan->download_mbps ?? 0), (float) ($plan->upload_mbps ?? 0));
        return $max > 0 ? $max : null;
    }

    public static function plausibleByteCap(int $elapsedSeconds, ?float $maxSpeedMbps = null): int
    {
        $effectiveMbps = ($maxSpeedMbps !== null && $maxSpeedMbps > 0)
            ? max($maxSpeedMbps * 2.5, 100.0)
            : 1000.0;
        $windowSec = max(60, $elapsedSeconds);
        return (int) ceil($windowSec * ($effectiveMbps * 125000.0));
    }

    /**
     * Compute a safe counter delta across source switches, transient drops, and impossible spikes.
     *
     * @return array{delta_dl:int, delta_ul:int, next_dl:int, next_ul:int}
     */
    public static function resolveSafeCounterStep(
        string $scopeKey,
        int $prevDl,
        int $prevUl,
        int $counterDl,
        int $counterUl,
        int $elapsedSeconds,
        ?float $maxSpeedMbps = null,
        ?string $counterSource = null
    ): array {
        $srcKey = "cnt_src:{$scopeKey}";
        $hwKey = "cnt_hw:{$scopeKey}";
        $dropKey = "cnt_drop:{$scopeKey}";
        $srcNorm = ($counterSource !== null && $counterSource !== '') ? $counterSource : null;
        $cachedSrc = $srcNorm !== null ? Cache::get($srcKey) : null;
        $hw = Cache::get($hwKey);
        $hwDl = is_array($hw) ? max($prevDl, (int) ($hw['dl'] ?? 0)) : $prevDl;
        $hwUl = is_array($hw) ? max($prevUl, (int) ($hw['ul'] ?? 0)) : $prevUl;
        $capBytes = self::plausibleByteCap($elapsedSeconds, $maxSpeedMbps);

        // 1. Re-anchor without adding delta when switching between different router counters (e.g. queue <-> pppoe iface)
        if ($cachedSrc !== null && $srcNorm !== null && $cachedSrc !== $srcNorm) {
            Log::warning("Re-anchoring {$scopeKey} counter after source switch ({$cachedSrc} -> {$srcNorm})");
            Cache::put($srcKey, $srcNorm, now()->addHours(24));
            Cache::put($hwKey, ['dl' => $counterDl, 'ul' => $counterUl], now()->addHours(24));
            Cache::forget($dropKey);
            return ['delta_dl' => 0, 'delta_ul' => 0, 'next_dl' => $counterDl, 'next_ul' => $counterUl];
        }

        // 2. Debounce counter drops so a transient smaller reading never resets last_counter and double-counts on recovery
        if ($counterDl < $prevDl || $counterUl < $prevUl) {
            Cache::put($hwKey, ['dl' => $hwDl, 'ul' => $hwUl], now()->addHours(24));
            $pendingDrop = Cache::get($dropKey);

            if (!is_array($pendingDrop)) {
                Cache::put($dropKey, ['dl' => $counterDl, 'ul' => $counterUl, 'seen_at' => now()->timestamp], now()->addMinutes(15));
                if ($srcNorm !== null && $cachedSrc === null) {
                    Cache::put($srcKey, $srcNorm, now()->addHours(24));
                }
                return ['delta_dl' => 0, 'delta_ul' => 0, 'next_dl' => $prevDl, 'next_ul' => $prevUl];
            }

            $dropDl = (int) ($pendingDrop['dl'] ?? 0);
            $dropUl = (int) ($pendingDrop['ul'] ?? 0);
            $seenAt = (int) ($pendingDrop['seen_at'] ?? 0);

            if ($counterDl >= $dropDl && $counterUl >= $dropUl && ($counterDl > $dropDl || $counterUl > $dropUl || (now()->timestamp - $seenAt) >= 45)) {
                $deltaDl = $counterDl - $dropDl;
                $deltaUl = $counterUl - $dropUl;
                Cache::forget($dropKey);
                if ($deltaDl > $capBytes || $deltaUl > $capBytes) {
                    Log::warning("Blocked implausible post-reset delta on {$scopeKey}: dl={$deltaDl}, ul={$deltaUl}, cap={$capBytes}");
                    return ['delta_dl' => 0, 'delta_ul' => 0, 'next_dl' => $counterDl, 'next_ul' => $counterUl];
                }
                return ['delta_dl' => $deltaDl, 'delta_ul' => $deltaUl, 'next_dl' => $counterDl, 'next_ul' => $counterUl];
            }

            if ($counterDl < $dropDl || $counterUl < $dropUl) {
                Cache::put($dropKey, ['dl' => $counterDl, 'ul' => $counterUl, 'seen_at' => now()->timestamp], now()->addMinutes(15));
            }
            return ['delta_dl' => 0, 'delta_ul' => 0, 'next_dl' => $prevDl, 'next_ul' => $prevUl];
        }

        // 3. Normal monotonic increase: clear any pending drop and guard against bounce-back / physically impossible spikes
        Cache::forget($dropKey);
        $deltaDl = $counterDl - $prevDl;
        $deltaUl = $counterUl - $prevUl;

        $isBounceBackToHighWater = is_array($hw)
            && (($prevDl < (int) ($hwDl * 0.5) && $counterDl >= (int) ($hwDl * 0.9) && $deltaDl > 1048576)
                || ($prevUl < (int) ($hwUl * 0.5) && $counterUl >= (int) ($hwUl * 0.9) && $deltaUl > 1048576));

        if ($isBounceBackToHighWater || $deltaDl > $capBytes || $deltaUl > $capBytes) {
            Log::warning("Blocked implausible counter jump on {$scopeKey}: prev=({$prevDl},{$prevUl}), cur=({$counterDl},{$counterUl}), cap={$capBytes}");
            $deltaDl = 0;
            $deltaUl = 0;
        }

        if ($srcNorm !== null) {
            Cache::put($srcKey, $srcNorm, now()->addHours(24));
        }
        Cache::put($hwKey, ['dl' => max($hwDl, $counterDl), 'ul' => max($hwUl, $counterUl)], now()->addHours(24));

        return ['delta_dl' => $deltaDl, 'delta_ul' => $deltaUl, 'next_dl' => $counterDl, 'next_ul' => $counterUl];
    }

    /**
     * Record a live cumulative MikroTik byte counter as an accurate daily delta,
     * preserving cumulative history across midnight boundaries and mid-day router reboots.
     */
    public static function recordRouterCounter(
        int $subscriberId,
        string $date,
        int $counterDl,
        int $counterUl,
        int $throttleSeconds = 0,
        ?string $counterSource = null,
        ?float $maxSpeedMbps = null
    ): self {
        self::ensureCounterTrackingReady();

        $counterDl = max(0, $counterDl);
        $counterUl = max(0, $counterUl);
        $scopeKey = "sdu:{$subscriberId}";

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
            $elapsed = $latest->updated_at ? max(0, $latest->updated_at->diffInSeconds(now(), false)) : 60;

            $step = self::resolveSafeCounterStep($scopeKey, $prevDl, $prevUl, $counterDl, $counterUl, $elapsed, $maxSpeedMbps, $counterSource);

            $latest->download_bytes = (int) $latest->download_bytes + $step['delta_dl'];
            $latest->upload_bytes = (int) $latest->upload_bytes + $step['delta_ul'];
            $latest->total_bytes = $latest->download_bytes + $latest->upload_bytes;
            $latest->last_counter_dl = $step['next_dl'];
            $latest->last_counter_ul = $step['next_ul'];
            $latest->save();

            return $latest;
        }

        if ($latest) {
            $prevDl = $latest->last_counter_dl !== null ? (int) $latest->last_counter_dl : (int) $latest->download_bytes;
            $prevUl = $latest->last_counter_ul !== null ? (int) $latest->last_counter_ul : (int) $latest->upload_bytes;
            $elapsed = $latest->updated_at ? max(0, $latest->updated_at->diffInSeconds(now(), false)) : 60;

            $step = self::resolveSafeCounterStep($scopeKey, $prevDl, $prevUl, $counterDl, $counterUl, $elapsed, $maxSpeedMbps, $counterSource);
            $dailyDl = $step['delta_dl'];
            $dailyUl = $step['delta_ul'];
            $nextDl = $step['next_dl'];
            $nextUl = $step['next_ul'];
        } else {
            $dailyDl = $counterDl;
            $dailyUl = $counterUl;
            $nextDl = $counterDl;
            $nextUl = $counterUl;
            if ($counterSource !== null && $counterSource !== '') {
                Cache::put("cnt_src:{$scopeKey}", $counterSource, now()->addHours(24));
            }
            Cache::put("cnt_hw:{$scopeKey}", ['dl' => $counterDl, 'ul' => $counterUl], now()->addHours(24));
        }

        return self::create([
            'subscriber_id' => $subscriberId,
            'date' => $date,
            'download_bytes' => $dailyDl,
            'upload_bytes' => $dailyUl,
            'total_bytes' => $dailyDl + $dailyUl,
            'last_counter_dl' => $nextDl,
            'last_counter_ul' => $nextUl,
        ]);
    }
}
