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
    public const CUSTOMER_CATEGORIES = ['Domestic', 'Commercial', 'Enterprise'];

    public const JK_DISTRICT_GROUPS = [
        'Kashmir Division' => [
            'Anantnag',
            'Bandipora',
            'Baramulla',
            'Budgam',
            'Ganderbal',
            'Kulgam',
            'Kupwara',
            'Pulwama',
            'Shopian',
            'Srinagar',
        ],
        'Jammu Division' => [
            'Doda',
            'Jammu',
            'Kathua',
            'Kishtwar',
            'Poonch',
            'Rajouri',
            'Ramban',
            'Reasi',
            'Samba',
            'Udhampur',
        ],
    ];

    protected $fillable = [
        'booking_code',
        'full_name',
        'phone',
        'email',
        'email_verified_at',
        'district',
        'zone_id',
        'wireless_ap_id',
        'area_text',
        'address',
        'pin_code',
        'connection_type',
        'customer_category',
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
        'email_verified_at' => 'datetime',
        'contacted_at' => 'datetime',
        'converted_at' => 'datetime',
    ];

    public static function allJkDistricts(): array
    {
        return array_merge(
            self::JK_DISTRICT_GROUPS['Kashmir Division'],
            self::JK_DISTRICT_GROUPS['Jammu Division']
        );
    }

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }

    public function wirelessAp()
    {
        return $this->belongsTo(Device::class, 'wireless_ap_id');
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

    /** Generate unique readable Booking Number (e.g. ABS-20261228-1042 or LD-20261228-1042). */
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

    /** Normalize Indian mobile numbers cleanly for lookup & deduplication. */
    public static function normalizePhone(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }
        return $digits;
    }

    /** Strictly validate a mandatory 10-digit Indian mobile number. */
    public static function validateIndianMobile(?string $raw): array
    {
        $digits = self::normalizePhone($raw);
        if (!preg_match('/^[6-9]\d{9}$/', $digits)) {
            return [false, $digits, 'Please enter a valid 10-digit mobile number starting with 6, 7, 8, or 9.'];
        }
        if (preg_match('/^(\d)\1{9}$/', $digits) || in_array($digits, ['0123456789', '1234567890', '9876543210', '6789012345'], true)) {
            return [false, $digits, 'Please enter an authentic active 10-digit mobile number.'];
        }
        return [true, $digits, null];
    }

    /** Public status step metadata for customer booking tracker timeline. */
    public function publicTrackingPayload(bool $maskName = false): array
    {
        $status = strtolower((string) ($this->status ?: 'new'));
        $isCancelled = $status === 'cancelled';

        $stepRank = match ($status) {
            'new' => 1,
            'contacted' => 2,
            'feasible' => 3,
            'converted' => 4,
            'cancelled' => 0,
            default => 1,
        };

        $label = match ($status) {
            'new' => 'Booking Received',
            'contacted' => 'Engineer Assigned & Contacted',
            'feasible' => 'Site Survey / Feasibility Approved',
            'converted' => 'Connection Installed & Active',
            'cancelled' => 'Booking Cancelled',
            default => ucfirst($status),
        };

        $description = match ($status) {
            'new' => 'Your booking request is logged and routed to your local service area team.',
            'contacted' => 'Your assigned field engineer has reviewed your request and will connect shortly.',
            'feasible' => 'Fiber / Wireless feasibility is verified for your location. Installation is queued next.',
            'converted' => 'Congratulations! Your broadband connection has been installed and activated.',
            'cancelled' => 'This booking was closed or cancelled. Submit a fresh request anytime.',
            default => 'Processing your connection request.',
        };

        $displayName = (string) $this->full_name;
        if ($maskName && mb_strlen($displayName) > 2) {
            $parts = preg_split('/\s+/', trim($displayName)) ?: [$displayName];
            $displayName = implode(' ', array_map(function ($p) {
                if (mb_strlen($p) <= 2) {
                    return $p;
                }
                return mb_substr($p, 0, 2) . str_repeat('*', max(2, mb_strlen($p) - 2));
            }, $parts));
        }

        $digits = self::normalizePhone($this->phone);
        $maskedPhone = strlen($digits) >= 4
            ? str_repeat('*', max(2, strlen($digits) - 4)) . substr($digits, -4)
            : $this->phone;

        $engName = $this->assignedEngineer?->full_name ?: $this->assignedEngineer?->username;
        $engPhone = $this->assignedEngineer?->phone;

        $steps = [
            [
                'key' => 'new',
                'title' => 'Request Logged',
                'subtitle' => $this->created_at ? $this->created_at->format('d M, h:i A') : 'Submitted',
                'done' => !$isCancelled && $stepRank >= 1,
                'active' => !$isCancelled && $stepRank === 1,
            ],
            [
                'key' => 'contacted',
                'title' => 'Engineer Contacted',
                'subtitle' => $this->contacted_at ? $this->contacted_at->format('d M, h:i A') : ($engName ? "Assigned: {$engName}" : 'Pending call'),
                'done' => !$isCancelled && $stepRank >= 2,
                'active' => !$isCancelled && $stepRank === 2,
            ],
            [
                'key' => 'feasible',
                'title' => 'Feasibility Verified',
                'subtitle' => $stepRank >= 3 ? 'Line & FAT/AP Ready' : 'Site check',
                'done' => !$isCancelled && $stepRank >= 3,
                'active' => !$isCancelled && $stepRank === 3,
            ],
            [
                'key' => 'converted',
                'title' => 'Installed & Active',
                'subtitle' => $this->converted_at ? $this->converted_at->format('d M, h:i A') : 'Activation',
                'done' => !$isCancelled && $stepRank >= 4,
                'active' => !$isCancelled && $stepRank === 4,
            ],
        ];

        return [
            'booking_code' => (string) $this->booking_code,
            'full_name' => $displayName,
            'masked_phone' => $maskedPhone,
            'email_verified' => (bool) $this->email_verified_at,
            'customer_category' => $this->customer_category ?: 'Domestic',
            'connection_type' => $this->connection_type ?: 'Optical Fiber',
            'plan_name' => $this->plan?->plan_name,
            'plan_speed' => $this->plan ? ($this->plan->download_mbps . ' Mbps') : null,
            'plan_price' => $this->plan ? (float) $this->plan->monthly_price : null,
            'zone_name' => $this->zone?->name ?: ($this->area_text ?: ($this->wirelessAp?->name ?: ($this->district ?: 'Local Area'))),
            'district' => $this->district ?: ($this->zone?->district ?: ($this->zone?->city ?: ($this->wirelessAp?->zone?->district ?: $this->wirelessAp?->zone?->city))),
            'wireless_ap_id' => $this->wireless_ap_id ? (int) $this->wireless_ap_id : null,
            'wireless_ap_name' => $this->wirelessAp?->name,
            'wireless_ap_location' => $this->wirelessAp?->location,
            'area_text' => $this->area_text,
            'pin_code' => $this->pin_code,
            'status' => $status,
            'status_label' => $label,
            'status_description' => $description,
            'is_cancelled' => $isCancelled,
            'step_rank' => $stepRank,
            'steps' => $steps,
            'assigned_engineer_name' => $engName,
            'assigned_engineer_phone' => $engPhone,
            'created_human' => $this->created_at?->diffForHumans(),
            'created_at_formatted' => $this->created_at?->format('d M Y, h:i A'),
            'contacted_at_formatted' => $this->contacted_at?->format('d M Y, h:i A'),
            'converted_at_formatted' => $this->converted_at?->format('d M Y, h:i A'),
        ];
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
            'district' => $this->district ?: ($this->zone?->district ?: ($this->zone?->city ?: ($this->wirelessAp?->zone?->district ?: $this->wirelessAp?->zone?->city))),
            'wireless_ap_id' => $this->wireless_ap_id ? (int) $this->wireless_ap_id : null,
            'wireless_ap_name' => $this->wirelessAp?->name,
            'wireless_ap_location' => $this->wirelessAp?->location,
            'area_text' => $this->area_text,
            'address' => $this->address,
            'pin_code' => $this->pin_code,
            'customer_category' => $this->customer_category ?: 'Domestic',
            'connection_type' => $this->connection_type ?: 'Optical Fiber',
            'email_verified_at' => optional($this->email_verified_at)->toIso8601String(),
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
