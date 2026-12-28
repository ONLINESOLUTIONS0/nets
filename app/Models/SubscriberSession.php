<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
        ?int $seedBaselineUl = null
    ): self {
        $counterDl = max(0, $counterDl);
        $counterUl = max(0, $counterUl);

        if ($session->last_counter_dl === null || $session->last_counter_ul === null) {
            if ($isPerSessionCounter) {
                $session->download_bytes = $counterDl;
                $session->upload_bytes = $counterUl;
            } elseif ($seedBaselineDl !== null && $seedBaselineUl !== null) {
                $deltaDl = ($counterDl >= $seedBaselineDl) ? ($counterDl - $seedBaselineDl) : $counterDl;
                $deltaUl = ($counterUl >= $seedBaselineUl) ? ($counterUl - $seedBaselineUl) : $counterUl;
                $session->download_bytes = (int) ($session->download_bytes ?? 0) + $deltaDl;
                $session->upload_bytes = (int) ($session->upload_bytes ?? 0) + $deltaUl;
            } else {
                $session->download_bytes = (int) ($session->download_bytes ?? 0);
                $session->upload_bytes = (int) ($session->upload_bytes ?? 0);
            }
        } else {
            $prevDl = (int) $session->last_counter_dl;
            $prevUl = (int) $session->last_counter_ul;
            $deltaDl = ($counterDl >= $prevDl) ? ($counterDl - $prevDl) : $counterDl;
            $deltaUl = ($counterUl >= $prevUl) ? ($counterUl - $prevUl) : $counterUl;

            $session->download_bytes = (int) ($session->download_bytes ?? 0) + $deltaDl;
            $session->upload_bytes = (int) ($session->upload_bytes ?? 0) + $deltaUl;
        }

        $session->total_bytes = (int) $session->download_bytes + (int) $session->upload_bytes;
        $session->last_counter_dl = $counterDl;
        $session->last_counter_ul = $counterUl;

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
