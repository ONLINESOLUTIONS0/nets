<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SubscriberSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscriber_id',
        'start_time',
        'end_time',
        'ip_address',
        'mac_address',
        'download_bytes',
        'upload_bytes',
        'total_bytes',
        'last_counter_dl',
        'last_counter_ul',
    ];

    protected $casts = [
        'download_bytes' => 'integer',
        'upload_bytes' => 'integer',
        'total_bytes' => 'integer',
        'last_counter_dl' => 'integer',
        'last_counter_ul' => 'integer',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    /**
     * Self-heal deployments if code arrives before artisan migrate finishes.
     */
    public static function ensureUsageTrackingReady(): void
    {
        if (Cache::get('ss_usage_schema_v1')) {
            return;
        }

        $lock = Cache::lock('ss_usage_migrate_lock', 60);
        if (!$lock->get()) {
            return;
        }

        try {
            if (Schema::hasTable('subscriber_sessions')) {
                Schema::table('subscriber_sessions', function ($table) {
                    if (!Schema::hasColumn('subscriber_sessions', 'download_bytes')) {
                        $table->unsignedBigInteger('download_bytes')->default(0);
                    }
                    if (!Schema::hasColumn('subscriber_sessions', 'upload_bytes')) {
                        $table->unsignedBigInteger('upload_bytes')->default(0);
                    }
                    if (!Schema::hasColumn('subscriber_sessions', 'total_bytes')) {
                        $table->unsignedBigInteger('total_bytes')->default(0);
                    }
                    if (!Schema::hasColumn('subscriber_sessions', 'last_counter_dl')) {
                        $table->unsignedBigInteger('last_counter_dl')->nullable();
                    }
                    if (!Schema::hasColumn('subscriber_sessions', 'last_counter_ul')) {
                        $table->unsignedBigInteger('last_counter_ul')->nullable();
                    }
                });
            }

            $migrationName = '2026_12_28_230000_add_usage_columns_to_subscriber_sessions_table';
            if (Schema::hasTable('migrations')
                && !DB::table('migrations')->where('migration', $migrationName)->exists()) {
                $nextBatch = ((int) DB::table('migrations')->max('batch')) + 1;
                DB::table('migrations')->insert([
                    'migration' => $migrationName,
                    'batch' => max(1, $nextBatch),
                ]);
            }

            Cache::forever('ss_usage_schema_v1', true);
        } finally {
            $lock->release();
        }
    }

    /**
     * Latest known router counter from SubscriberDataUsage so sessions opened by webhooks
     * or between cron polls capture traffic from the moment they connect.
     */
    public static function latestBaselineForSubscriber(int $subscriberId, int $maxAgeSeconds = 600): ?array
    {
        if (!Schema::hasColumn('subscriber_data_usages', 'last_counter_dl')) {
            return null;
        }

        $latest = SubscriberDataUsage::where('subscriber_id', $subscriberId)
            ->whereNotNull('last_counter_dl')
            ->whereNotNull('last_counter_ul')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first();

        if (!$latest || !$latest->updated_at) {
            return null;
        }

        if ($latest->updated_at->diffInSeconds(now()) > $maxAgeSeconds) {
            return null;
        }

        return [
            'dl' => max(0, (int) $latest->last_counter_dl),
            'ul' => max(0, (int) $latest->last_counter_ul),
        ];
    }

    /**
     * Accumulate download/upload/total bytes on a session cleanly across cumulative Simple Queues,
     * per-session PPPoE interfaces, and mid-session router reboots.
     */
    public static function recordSessionCounter(
        self $session,
        int $counterDl,
        int $counterUl,
        bool $isPerSessionCounter = false,
        bool $save = true,
        ?int $seedBaselineDl = null,
        ?int $seedBaselineUl = null,
        ?string $counterSource = null,
        ?float $maxSpeedMbps = null
    ): self {
        $counterDl = max(0, $counterDl);
        $counterUl = max(0, $counterUl);
        $scopeKey = 'ss:' . ($session->id ?: ('obj_' . spl_object_id($session)));
        $srcNorm = ($counterSource !== null && $counterSource !== '') ? $counterSource : null;
        $now = now();

        if ($maxSpeedMbps === null) {
            $maxSpeedMbps = SubscriberDataUsage::subscriberPlanMaxMbps(
                $session->relationLoaded('subscriber') ? $session->subscriber : null
            );
        }

        if ($session->last_counter_dl === null || $session->last_counter_ul === null) {
            $elapsedFromStart = $session->start_time
                ? max(0, Carbon::parse($session->start_time)->diffInSeconds($now, false))
                : 0;
            $capBytes = SubscriberDataUsage::plausibleByteCap($elapsedFromStart, $maxSpeedMbps);

            if ($isPerSessionCounter) {
                if ($counterDl <= $capBytes && $counterUl <= $capBytes) {
                    $session->download_bytes = $counterDl;
                    $session->upload_bytes = $counterUl;
                } else {
                    Log::warning("Blocked implausible initial per-session bytes on {$scopeKey}: dl={$counterDl}, ul={$counterUl}, cap={$capBytes}");
                    $session->download_bytes = (int) ($session->download_bytes ?? 0);
                    $session->upload_bytes = (int) ($session->upload_bytes ?? 0);
                }
            } elseif ($seedBaselineDl !== null && $seedBaselineUl !== null) {
                $sduSrc = Cache::get("cnt_src:sdu:{$session->subscriber_id}");
                $sourceMatches = ($srcNorm === null || $sduSrc === null || $sduSrc === $srcNorm);

                if ($sourceMatches && $counterDl >= $seedBaselineDl && $counterUl >= $seedBaselineUl) {
                    $deltaDl = $counterDl - $seedBaselineDl;
                    $deltaUl = $counterUl - $seedBaselineUl;
                    if ($deltaDl <= $capBytes && $deltaUl <= $capBytes) {
                        $session->download_bytes = (int) ($session->download_bytes ?? 0) + $deltaDl;
                        $session->upload_bytes = (int) ($session->upload_bytes ?? 0) + $deltaUl;
                    } else {
                        Log::warning("Blocked implausible seeded session delta on {$scopeKey}: dl={$deltaDl}, ul={$deltaUl}, cap={$capBytes}");
                        $session->download_bytes = (int) ($session->download_bytes ?? 0);
                        $session->upload_bytes = (int) ($session->upload_bytes ?? 0);
                    }
                } else {
                    $session->download_bytes = (int) ($session->download_bytes ?? 0);
                    $session->upload_bytes = (int) ($session->upload_bytes ?? 0);
                }
            } else {
                $session->download_bytes = (int) ($session->download_bytes ?? 0);
                $session->upload_bytes = (int) ($session->upload_bytes ?? 0);
            }

            $session->last_counter_dl = $counterDl;
            $session->last_counter_ul = $counterUl;
            if ($srcNorm !== null) {
                Cache::put("cnt_src:{$scopeKey}", $srcNorm, now()->addHours(24));
            }
            Cache::put("cnt_hw:{$scopeKey}", ['dl' => $counterDl, 'ul' => $counterUl], now()->addHours(24));
            Cache::forget("cnt_drop:{$scopeKey}");
        } else {
            $prevDl = (int) $session->last_counter_dl;
            $prevUl = (int) $session->last_counter_ul;
            $elapsed = $session->updated_at
                ? max(0, Carbon::parse($session->updated_at)->diffInSeconds($now, false))
                : 60;

            $step = SubscriberDataUsage::resolveSafeCounterStep(
                $scopeKey,
                $prevDl,
                $prevUl,
                $counterDl,
                $counterUl,
                $elapsed,
                $maxSpeedMbps,
                $srcNorm
            );

            $session->download_bytes = (int) ($session->download_bytes ?? 0) + $step['delta_dl'];
            $session->upload_bytes = (int) ($session->upload_bytes ?? 0) + $step['delta_ul'];
            $session->last_counter_dl = $step['next_dl'];
            $session->last_counter_ul = $step['next_ul'];
        }

        $session->total_bytes = (int) $session->download_bytes + (int) $session->upload_bytes;

        if ($save) {
            if ($session->isDirty()) {
                $session->save();
            } else {
                $session->touch();
            }
        }

        return $session;
    }
}
