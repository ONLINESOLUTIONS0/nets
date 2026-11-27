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
     * Record a live cumulative MikroTik byte counter as an accurate daily delta,
     * preserving cumulative history across midnight boundaries and mid-day router reboots.
     */
    public static function recordRouterCounter(int $subscriberId, string $date, int $counterDl, int $counterUl, int $throttleSeconds = 0): self
    {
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
