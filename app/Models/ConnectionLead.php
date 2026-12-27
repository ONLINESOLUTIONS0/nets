<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Online / Web New Broadband Connection Lead automatically distributed by service area.
 */
class ConnectionLead extends Model
{
    public const STATUSES = ['new', 'contacted', 'feasible', 'converted', 'cancelled'];

    protected $fillable = [
        'booking_code',
        'full_name',
        'phone',
        'email',
        'zone_id',
        'area_text',
        'address',
        'pin_code',
        'connection_type',
        'plan_id',
        'source',
        'status',
        'assigned_engineer_id',
        'subscriber_id',
        'notes',
        'contacted_at',
        'converted_at',
    ];

    protected $casts = [
        'contacted_at' => 'datetime',
        'converted_at' => 'datetime',
    ];

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function assignedEngineer()
    {
        return $this->belongsTo(User::class, 'assigned_engineer_id');
    }

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class, 'subscriber_id');
    }

    /** Generate unique readable lead code (e.g. LD-20261227-1042). */
    public static function nextBookingCode(): string
    {
        $prefix = 'LD-' . now()->format('Ymd') . '-';
        for ($i = 0; $i < 10; $i++) {
            $code = $prefix . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            if (!self::where('booking_code', $code)->exists()) {
                return $code;
            }
        }
        return 'LD-' . strtoupper(Str::random(8));
    }

    /**
     * Resolve service area / District (OltZone) from explicit zone_id or free-text district/area/address,
     * then select the active field engineer assigned to that zone or to an OLT in that zone.
     */
    public static function resolveZoneAndEngineer(?int $zoneId, ?string $areaText = null, ?string $address = null, ?string $districtText = null): array
    {
        $zone = $zoneId ? OltZone::find($zoneId) : null;
        if (!$zone && ($districtText || $areaText || $address)) {
            $needle = mb_strtolower(trim((string) ($districtText ?: ($areaText ?: $address))));
            $zones = OltZone::orderBy('id')->get();
            foreach ($zones as $z) {
                $zName = mb_strtolower((string) $z->name);
                $zCode = mb_strtolower((string) $z->code);
                $zDist = mb_strtolower((string) ($z->district ?? ''));
                $zCity = mb_strtolower((string) ($z->city ?? ''));
                if ($needle !== '' && (
                    str_contains($needle, $zName)
                    || str_contains($zName, $needle)
                    || ($zDist !== '' && (str_contains($needle, $zDist) || str_contains($zDist, $needle)))
                    || ($zCode !== '' && str_contains($needle, $zCode))
                    || ($zCity !== '' && str_contains($needle, $zCity))
                )) {
                    $zone = $z;
                    break;
                }
            }
        }

        $engineer = null;
        if ($zone) {
            $zoneCandidates = $zone->engineers()
                ->where('is_active', true)
                ->orderByPivot('is_primary', 'desc')
                ->orderBy('users.id')
                ->get();

            $oltCandidates = User::where('is_active', true)
                ->whereHas('olts', fn ($q) => $q->where('olts.zone_id', $zone->id))
                ->orderBy('id')
                ->get();

            $candidates = $zoneCandidates->concat($oltCandidates)->unique('id')->values();

            if ($candidates->isNotEmpty()) {
                $openCounts = self::whereIn('assigned_engineer_id', $candidates->pluck('id'))
                    ->whereIn('status', ['new', 'contacted', 'feasible'])
                    ->selectRaw('assigned_engineer_id, COUNT(*) as cnt')
                    ->groupBy('assigned_engineer_id')
                    ->pluck('cnt', 'assigned_engineer_id');

                $engineer = $candidates->sortBy(function ($u) use ($openCounts) {
                    $isPrimaryRank = !empty($u->pivot?->is_primary) ? 0 : 1;
                    $load = (int) ($openCounts[$u->id] ?? 0);
                    return ($load * 10) + $isPrimaryRank;
                })->first();
            }
        }

        return [$zone, $engineer];
    }

    public function toApiArray(): array
    {
        return [
            'id' => (int) $this->id,
            'booking_code' => $this->booking_code,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'zone_id' => $this->zone_id ? (int) $this->zone_id : null,
            'zone_name' => $this->zone?->name ?: $this->area_text,
            'district' => $this->zone?->district ?: $this->zone?->city,
            'area_text' => $this->area_text,
            'address' => $this->address,
            'pin_code' => $this->pin_code,
            'connection_type' => $this->connection_type ?: 'Optical Fiber',
            'plan_id' => $this->plan_id ? (int) $this->plan_id : null,
            'plan_name' => $this->plan?->plan_name,
            'plan_price' => $this->plan ? (float) $this->plan->monthly_price : null,
            'source' => $this->source ?: 'web_booking',
            'status' => $this->status ?: 'new',
            'assigned_engineer_id' => $this->assigned_engineer_id ? (int) $this->assigned_engineer_id : null,
            'assigned_engineer_name' => $this->assignedEngineer?->full_name ?: $this->assignedEngineer?->username,
            'subscriber_id' => $this->subscriber_id ? (int) $this->subscriber_id : null,
            'notes' => $this->notes,
            'contacted_at' => optional($this->contacted_at)->toIso8601String(),
            'converted_at' => optional($this->converted_at)->toIso8601String(),
            'created_at' => optional($this->created_at)->toIso8601String(),
        ];
    }
}
