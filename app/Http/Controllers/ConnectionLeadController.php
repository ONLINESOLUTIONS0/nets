<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ConnectionLead;
use App\Models\Device;
use App\Models\OltZone;
use App\Models\Plan;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ConnectionLeadController extends Controller
{
    /** Public customer-facing Web Booking + Live Status Tracker page. */
    public function publicForm(Request $request)
    {
        return $this->renderPublicBookingPage($request, 'book');
    }

    /** Public Booking Status Tracker page (/track-booking). */
    public function publicTrack(Request $request)
    {
        return $this->renderPublicBookingPage($request, 'track');
    }

    private function renderPublicBookingPage(Request $request, string $defaultMode = 'book')
    {
        $zones = OltZone::orderBy('district')->orderBy('name')->get();
        $plans = Plan::where('is_active', true)
            ->orderByDesc('show_on_portal')
            ->orderBy('monthly_price')
            ->get();
        $wirelessAps = self::queryCustomerWirelessAps();

        $jkDistrictGroups = ConnectionLead::JK_DISTRICT_GROUPS;
        $knownJk = collect(ConnectionLead::allJkDistricts())->map(fn ($d) => mb_strtolower($d))->all();
        $extraDistricts = $zones
            ->map(fn ($z) => trim((string) ($z->district ?: $z->city ?: '')))
            ->filter(fn ($d) => $d !== '' && !in_array(mb_strtolower($d), $knownJk, true))
            ->unique()
            ->values()
            ->all();
        if (!empty($extraDistricts)) {
            $jkDistrictGroups['Other Districts'] = $extraDistricts;
        }
        $districts = collect($jkDistrictGroups)->flatten(1)->values();

        $settingsMap = [];
        try {
            $settingsMap = DB::table('settings')
                ->whereIn('key', ['company_name', 'company_logo', 'company_phone', 'support_phone', 'whatsapp_phone'])
                ->pluck('value', 'key')
                ->toArray();
        } catch (\Throwable $e) {
            $settingsMap = [];
        }

        $companyName = trim((string) ($settingsMap['company_name'] ?? '')) ?: 'ABSNET Broadband';
        $storedLogo = trim((string) ($settingsMap['company_logo'] ?? ''));
        $logoPath = ($storedLogo !== '' && !str_contains($storedLogo, 'ABS NET Logo Design'))
            ? $storedLogo
            : 'branding/absnet-icon.png';
        $supportPhone = trim((string) ($settingsMap['support_phone'] ?? $settingsMap['company_phone'] ?? ''));
        $whatsappPhone = trim((string) ($settingsMap['whatsapp_phone'] ?? $supportPhone));

        $trackCode = trim((string) $request->query('track', $request->query('code', '')));
        $trackPhone = trim((string) $request->query('phone', $request->query('track_phone', '')));
        $activeMode = ($defaultMode === 'track' || $trackCode !== '' || $trackPhone !== '') ? 'track' : 'book';

        $trackedPayload = null;
        $trackError = null;
        if ($trackCode !== '' || $trackPhone !== '') {
            [$found, $maskName, $err] = $this->resolveTrackedLead($trackCode, $trackPhone);
            if ($found) {
                $trackedPayload = $found->publicTrackingPayload($maskName);
            } else {
                $trackError = $err ?: 'No matching booking found. Check your Booking Number (e.g. LD-20261228-1042) or mobile number.';
            }
        }

        return view('leads.book-public', [
            'zones' => $zones,
            'districts' => $districts,
            'jkDistrictGroups' => $jkDistrictGroups,
            'wirelessAps' => $wirelessAps,
            'plans' => $plans,
            'booking' => session('booking_lead'),
            'bookingReused' => (bool) session('booking_reused', false),
            'verifiedEmail' => session('booking_verified_email'),
            'companyName' => $companyName,
            'logoPath' => $logoPath,
            'supportPhone' => $supportPhone,
            'whatsappPhone' => $whatsappPhone,
            'activeMode' => $activeMode,
            'trackCode' => $trackCode,
            'trackPhone' => $trackPhone,
            'trackedPayload' => $trackedPayload,
            'trackError' => $trackError,
        ]);
    }

    /** Send a 6-digit Email OTP to verify applicant email on public booking form. */
    public function sendBookingEmailOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:120',
            'full_name' => 'nullable|string|max:120',
        ]);

        $email = strtolower(trim((string) $data['email']));
        $name = trim((string) ($data['full_name'] ?? '')) ?: 'Customer';
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $companyName = 'ABSNET Broadband';
        try {
            $cn = trim((string) DB::table('settings')->where('key', 'company_name')->value('value'));
            if ($cn !== '') {
                $companyName = $cn;
            }
        } catch (\Throwable $e) {
            // default company name
        }

        try {
            app(NotificationService::class)->sendBookingEmailOtp($email, $otp, $name, $companyName);
        } catch (\Throwable $e) {
            Log::warning("Booking email OTP dispatch failed for {$email}: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Could not send OTP to that email address right now. Please verify your email spelling or try again.',
            ], 422);
        }

        session([
            'booking_email_otp' => [
                'email' => $email,
                'code' => $otp,
                'expires_at' => time() + 600,
            ],
            'booking_verified_email' => null,
            'booking_verified_at' => null,
        ]);

        return response()->json([
            'status' => 'ok',
            'email' => $email,
            'message' => "6-digit verification OTP sent to {$email}. Valid for 10 minutes.",
        ]);
    }

    /** Verify 6-digit Email OTP for the public booking form. */
    public function verifyBookingEmailOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:120',
            'otp_code' => 'required|string|max:10',
        ]);

        $email = strtolower(trim((string) $data['email']));
        $entered = preg_replace('/\D+/', '', trim((string) $data['otp_code']));
        $stored = session('booking_email_otp');

        if (!is_array($stored) || ($stored['email'] ?? '') !== $email) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please request an Email OTP for this email address first.',
            ], 422);
        }

        if (time() > (int) ($stored['expires_at'] ?? 0)) {
            return response()->json([
                'status' => 'error',
                'message' => 'This OTP has expired. Click Send OTP to receive a new code.',
            ], 422);
        }

        if ($entered === '' || !hash_equals((string) ($stored['code'] ?? ''), $entered)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Incorrect OTP code. Please check your inbox and try again.',
            ], 422);
        }

        session([
            'booking_verified_email' => $email,
            'booking_verified_at' => now()->toIso8601String(),
        ]);
        session()->forget('booking_email_otp');

        return response()->json([
            'status' => 'ok',
            'verified' => true,
            'email' => $email,
            'message' => 'Email verified! You can now submit your connection booking.',
        ]);
    }

    /** Public form submission -> distributes lead to matching service area + engineer immediately. */
    public function publicStore(Request $request)
    {
        [$lead, $reused] = $this->createOrReuseLeadFromRequest($request, 'web_booking', true);

        return redirect()
            ->route('leads.book')
            ->with('booking_lead', $lead->load(['zone', 'wirelessAp.zone', 'plan', 'assignedEngineer']))
            ->with('booking_reused', $reused)
            ->with(
                'success',
                $reused
                    ? "Your existing booking {$lead->booking_code} is active and tracked below."
                    : "Booking confirmed! Your Booking Number is {$lead->booking_code}."
            );
    }

    /** Public JSON booking status tracker for customer self-lookup. */
    public function publicTrackApi(Request $request): JsonResponse
    {
        $code = trim((string) ($request->route('booking_code') ?? $request->input('booking_code') ?? $request->input('code') ?? ''));
        $phone = trim((string) ($request->input('phone') ?? ''));

        if ($code === '' && $phone === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Enter your Booking Number (e.g. LD-20261228-1042) or registered mobile number.',
            ], 422);
        }

        [$lead, $maskName, $error] = $this->resolveTrackedLead($code, $phone);
        if (!$lead) {
            return response()->json([
                'status' => 'error',
                'message' => $error ?: 'No booking found for those details.',
            ], 404);
        }

        return response()->json([
            'status' => 'ok',
            'lead' => $lead->publicTrackingPayload($maskName),
        ]);
    }

    private function resolveTrackedLead(string $rawCode, string $rawPhone): array
    {
        $code = strtoupper(ltrim(trim($rawCode), '#'));
        $normPhone = ConnectionLead::normalizePhone($rawPhone);

        if ($code !== '') {
            $lead = ConnectionLead::with(['zone', 'wirelessAp.zone', 'plan', 'assignedEngineer'])
                ->whereRaw('UPPER(booking_code) = ?', [$code])
                ->first();

            if (!$lead) {
                return [null, false, "No booking found with Booking Number {$code}."];
            }

            if ($normPhone !== '') {
                $leadPhone = ConnectionLead::normalizePhone($lead->phone);
                if ($leadPhone !== $normPhone && substr($leadPhone, -10) !== substr($normPhone, -10)) {
                    return [null, false, "Booking {$code} found, but mobile number does not match."];
                }
            }

            return [$lead, false, null];
        }

        if (strlen($normPhone) < 7) {
            return [null, true, 'Please enter a valid 10-digit mobile number or your Booking Number.'];
        }

        $tail10 = strlen($normPhone) >= 10 ? substr($normPhone, -10) : $normPhone;
        $candidates = ConnectionLead::with(['zone', 'wirelessAp.zone', 'plan', 'assignedEngineer'])
            ->where(function ($q) use ($normPhone, $tail10, $rawPhone) {
                $q->where('phone', $rawPhone)
                    ->orWhere('phone', 'like', "%{$tail10}");
                if ($normPhone !== $tail10) {
                    $q->orWhere('phone', $normPhone);
                }
            })
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $matched = $candidates->first(function (ConnectionLead $l) use ($tail10) {
            $p = ConnectionLead::normalizePhone($l->phone);
            return substr($p, -10) === $tail10;
        });

        if (!$matched) {
            return [null, true, 'No connection booking found for that mobile number.'];
        }

        return [$matched, true, null];
    }

    /** Public JSON options (Districts, Areas, Wireless APs & Active Plans) for external websites. */
    public function publicOptions(): JsonResponse
    {
        $zones = OltZone::orderBy('name')->get(['id', 'name', 'code', 'city', 'district']);
        $wirelessAps = self::queryCustomerWirelessAps();
        $plans = Plan::where('is_active', true)
            ->orderBy('monthly_price')
            ->get(['id', 'plan_name', 'category', 'customer_category', 'connection_type', 'download_mbps', 'upload_mbps', 'monthly_price', 'gst_percentage', 'duration_months']);

        return response()->json([
            'status' => 'ok',
            'categories' => Plan::CUSTOMER_CATEGORIES,
            'connection_types' => Plan::CONNECTION_TYPES,
            'jk_district_groups' => ConnectionLead::JK_DISTRICT_GROUPS,
            'areas' => $zones,
            'wireless_aps' => $wirelessAps,
            'plans' => $plans,
        ]);
    }

    /** Return customer-facing Wireless Access Points mapped to J&K districts cleanly. */
    private static function queryCustomerWirelessAps(): array
    {
        return Device::with('zone:id,name,district,city')
            ->where(function ($q) {
                $q->where('connection_type', 'Wireless')
                    ->orWhere('device_type', 'like', '%Wireless%');
            })
            ->where(function ($q) {
                $q->whereNull('device_type')
                    ->orWhere('device_type', '!=', 'Wireless PTP');
            })
            ->orderBy('name')
            ->get(['id', 'zone_id', 'name', 'location', 'ssid', 'connection_type', 'device_type'])
            ->map(function (Device $ap) {
                $dist = trim((string) ($ap->zone?->district ?: ($ap->zone?->city ?: '')));
                if ($dist === '') {
                    foreach (ConnectionLead::allJkDistricts() as $jkd) {
                        if ((!empty($ap->location) && stripos($ap->location, $jkd) !== false)
                            || stripos($ap->name, $jkd) !== false) {
                            $dist = $jkd;
                            break;
                        }
                    }
                }
                return [
                    'id' => $ap->id,
                    'name' => $ap->name,
                    'location' => $ap->location,
                    'ssid' => $ap->ssid,
                    'zone_id' => $ap->zone_id,
                    'district' => $dist,
                ];
            })
            ->values()
            ->all();
    }

    /** Public CORS-friendly API endpoint for website booking widgets/forms. */
    public function publicApiBook(Request $request): JsonResponse
    {
        $lead = $this->createLeadFromRequest($request, 'website_api');
        $lead->load(['zone', 'wirelessAp.zone', 'plan', 'assignedEngineer']);

        return response()->json([
            'status' => 'ok',
            'message' => "Booking {$lead->booking_code} received and routed to area team.",
            'lead' => $lead->toApiArray(),
        ], 201);
    }

    /** Admin CRM console listing all online & manual leads grouped by district / area. */
    public function index(Request $request)
    {
        $zoneId = $request->filled('zone_id') ? $request->integer('zone_id') : null;
        $district = trim((string) $request->input('district', ''));
        $status = $request->input('status');
        $search = trim((string) $request->input('q', ''));

        $leads = ConnectionLead::with(['zone', 'wirelessAp.zone', 'plan', 'assignedEngineer', 'subscriber'])
            ->when($zoneId, fn ($q) => $q->where('zone_id', $zoneId))
            ->when($district !== '', function ($q) use ($district) {
                $q->where(function ($dq) use ($district) {
                    $dq->where('district', $district)
                        ->orWhereHas('zone', fn ($zq) => $zq->where('district', $district)->orWhere('city', $district))
                        ->orWhereHas('wirelessAp', fn ($aq) => $aq->where('location', 'like', "%{$district}%")
                            ->orWhereHas('zone', fn ($az) => $az->where('district', $district)->orWhere('city', $district)));
                });
            })
            ->when($status && in_array($status, ConnectionLead::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($x) use ($search) {
                    $x->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('booking_code', 'like', "%{$search}%")
                        ->orWhere('district', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('area_text', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->limit(150)
            ->get();

        $zones = OltZone::with(['engineers' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('district')->orderBy('name')->get();
        $districts = collect(ConnectionLead::allJkDistricts())
            ->merge($zones->map(fn ($z) => trim((string) ($z->district ?: $z->city))))
            ->merge(ConnectionLead::whereNotNull('district')->distinct()->pluck('district'))
            ->filter()->unique()->values();
        $plans = Plan::where('is_active', true)->orderBy('monthly_price')->get();
        $engineers = User::where('is_active', true)->orderBy('full_name')->orderBy('username')->get();

        $counts = [
            'total' => ConnectionLead::count(),
            'new' => ConnectionLead::where('status', 'new')->count(),
            'open' => ConnectionLead::whereIn('status', ['new', 'contacted', 'feasible'])->count(),
            'converted' => ConnectionLead::where('status', 'converted')->count(),
        ];

        $areaBreakdown = OltZone::withCount([
            'leads as open_leads_count' => fn ($q) => $q->whereIn('status', ['new', 'contacted', 'feasible']),
        ])->orderBy('district')->orderBy('name')->get();

        return view('leads.index', compact(
            'leads', 'zones', 'districts', 'plans', 'engineers', 'counts', 'areaBreakdown', 'zoneId', 'district', 'status', 'search'
        ));
    }

    /** Admin manual lead creation. */
    public function store(Request $request)
    {
        $lead = $this->createLeadFromRequest($request, 'admin');
        return back()->with('success', "Lead #{$lead->booking_code} created and assigned by area.");
    }

    /** Admin reassigns area or field engineer for a lead. */
    public function assign(Request $request, ConnectionLead $lead)
    {
        $data = $request->validate([
            'zone_id' => 'nullable|exists:olt_zones,id',
            'assigned_engineer_id' => 'nullable|exists:users,id',
        ]);

        if (!empty($data['zone_id']) && empty($data['assigned_engineer_id'])) {
            [$zone, $eng] = ConnectionLead::resolveZoneAndEngineer((int) $data['zone_id'], $lead->area_text);
            $lead->zone_id = $zone?->id;
            $lead->assigned_engineer_id = $eng?->id;
        } else {
            if (array_key_exists('zone_id', $data)) {
                $lead->zone_id = $data['zone_id'];
            }
            if (array_key_exists('assigned_engineer_id', $data)) {
                $lead->assigned_engineer_id = $data['assigned_engineer_id'];
            }
        }
        $lead->save();

        AuditLog::log('Lead', 'Reassign Lead', "Updated area/engineer on lead {$lead->booking_code}.");
        return back()->with('success', "Lead #{$lead->booking_code} assignment updated.");
    }

    /** Admin updates lead status. */
    public function updateStatus(Request $request, ConnectionLead $lead)
    {
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', ConnectionLead::STATUSES),
            'notes' => 'nullable|string|max:1000',
        ]);

        $updates = ['status' => $data['status']];
        if (array_key_exists('notes', $data) && $data['notes'] !== null) {
            $updates['notes'] = $data['notes'];
        }
        if ($data['status'] === 'contacted' && !$lead->contacted_at) {
            $updates['contacted_at'] = now();
        }
        if ($data['status'] === 'converted' && !$lead->converted_at) {
            $updates['converted_at'] = now();
        }
        $lead->update($updates);

        return back()->with('success', "Lead #{$lead->booking_code} status set to {$data['status']}.");
    }

    private function createLeadFromRequest(Request $request, string $defaultSource): ConnectionLead
    {
        [$lead] = $this->createOrReuseLeadFromRequest($request, $defaultSource, false);
        return $lead;
    }

    private function createOrReuseLeadFromRequest(Request $request, string $defaultSource, bool $strictWeb): array
    {
        $data = $request->validate([
            'full_name' => 'required|string|min:2|max:120',
            'phone' => 'required|string|max:30',
            'email' => $strictWeb ? 'required|email|max:120' : 'nullable|email|max:120',
            'zone_id' => 'nullable|exists:olt_zones,id',
            'wireless_ap_id' => 'nullable|exists:devices,id',
            'district' => 'nullable|string|max:80',
            'area' => 'nullable|string|max:120',
            'area_text' => 'nullable|string|max:120',
            'address' => 'required|string|min:4|max:500',
            'pin_code' => 'nullable|string|max:20',
            'customer_category' => 'nullable|in:Domestic,Commercial,Enterprise',
            'connection_type' => 'nullable|in:Optical Fiber,Wireless',
            'plan_id' => 'nullable|exists:plans,id',
            'preferred_timing' => 'nullable|string|max:120',
            'gps_coordinates' => 'nullable|string|max:80',
            'notes' => 'nullable|string|max:1000',
            'source' => 'nullable|string|max:40',
        ]);

        [$phoneValid, $normPhone, $phoneErr] = ConnectionLead::validateIndianMobile($data['phone']);
        if ($strictWeb) {
            if (!$phoneValid) {
                throw ValidationException::withMessages([
                    'phone' => [$phoneErr ?: 'Please enter a valid 10-digit mobile number.'],
                ]);
            }

            $emailLower = strtolower(trim((string) ($data['email'] ?? '')));
            $verifiedEmail = strtolower(trim((string) session('booking_verified_email', '')));
            if ($emailLower === '' || $verifiedEmail === '' || !hash_equals($verifiedEmail, $emailLower)) {
                throw ValidationException::withMessages([
                    'email' => ['Please verify your email address using the 6-digit OTP before submitting your booking.'],
                ]);
            }
        }

        $connectionType = $data['connection_type'] ?? 'Optical Fiber';
        $isWireless = $connectionType === 'Wireless';
        $areaText = trim((string) ($data['area_text'] ?? $data['area'] ?? ''));
        $districtText = trim((string) ($data['district'] ?? ''));
        $wirelessAp = ($isWireless && !empty($data['wireless_ap_id']))
            ? Device::with('zone')->find((int) $data['wireless_ap_id'])
            : null;

        if ($strictWeb && $districtText === '' && empty($data['zone_id']) && !$wirelessAp) {
            throw ValidationException::withMessages([
                'district' => ['Please select your District in Jammu & Kashmir.'],
            ]);
        }

        if ($strictWeb && !$isWireless && empty($data['zone_id']) && $areaText === '' && OltZone::exists()) {
            $districtHasZones = $districtText !== '' && OltZone::where(function ($q) use ($districtText) {
                $q->whereRaw('LOWER(COALESCE(district, "")) = ?', [mb_strtolower($districtText)])
                    ->orWhereRaw('LOWER(COALESCE(city, "")) = ?', [mb_strtolower($districtText)]);
            })->exists();

            throw ValidationException::withMessages([
                $districtHasZones ? 'zone_id' : 'area_text' => [
                    $districtHasZones
                        ? "Please choose a Fiber Service Area in {$districtText} or enter your Village / Locality."
                        : 'Please enter your Village / Locality name so we can assign a local engineer.',
                ],
            ]);
        }

        if ($strictWeb && !empty($data['pin_code']) && !preg_match('/^[0-9]{4,10}$/', trim((string) $data['pin_code']))) {
            throw ValidationException::withMessages([
                'pin_code' => ['Pin code must contain digits only (e.g. 192301).'],
            ]);
        }

        $storedPhone = $phoneValid ? $normPhone : (strlen($normPhone) === 10 ? $normPhone : trim((string) $data['phone']));
        $cleanAddress = trim((string) $data['address']);
        $customerCategory = $data['customer_category'] ?? 'Domestic';

        if ($strictWeb && strlen($storedPhone) >= 10) {
            $tail10 = substr($storedPhone, -10);
            $recentDup = ConnectionLead::with(['zone', 'wirelessAp.zone', 'plan', 'assignedEngineer'])
                ->whereIn('status', ['new', 'contacted', 'feasible'])
                ->where('created_at', '>=', now()->subHours(2))
                ->where(function ($q) use ($storedPhone, $tail10) {
                    $q->where('phone', $storedPhone)->orWhere('phone', 'like', "%{$tail10}");
                })
                ->orderByDesc('id')
                ->first();

            if ($recentDup && mb_strtolower(trim($recentDup->address)) === mb_strtolower($cleanAddress)) {
                return [$recentDup, true];
            }
        }

        if ($isWireless) {
            $zone = null;
            [, $engineer] = ConnectionLead::resolveZoneAndEngineer(
                $wirelessAp?->zone_id,
                $areaText !== '' ? $areaText : ($wirelessAp?->location ?: null),
                $cleanAddress,
                $districtText !== '' ? $districtText : ($wirelessAp?->zone?->district ?: ($wirelessAp?->zone?->city ?: null))
            );
        } else {
            [$zone, $engineer] = ConnectionLead::resolveZoneAndEngineer(
                !empty($data['zone_id']) ? (int) $data['zone_id'] : null,
                $areaText !== '' ? $areaText : null,
                $cleanAddress,
                $districtText !== '' ? $districtText : null
            );
        }

        $resolvedDistrict = $districtText !== ''
            ? $districtText
            : ($zone?->district ?: ($zone?->city ?: ($wirelessAp?->zone?->district ?: ($wirelessAp?->zone?->city ?: null))));

        $noteParts = [];
        if (!empty($data['preferred_timing'])) {
            $noteParts[] = 'Preferred Call Time: ' . trim((string) $data['preferred_timing']);
        }
        if ($wirelessAp) {
            $noteParts[] = 'Wireless AP: ' . $wirelessAp->name . ($wirelessAp->location ? " ({$wirelessAp->location})" : '');
        }
        if (!empty($data['gps_coordinates'])) {
            $noteParts[] = 'GPS: ' . trim((string) $data['gps_coordinates']);
        }
        if (!empty($data['notes'])) {
            $noteParts[] = trim((string) $data['notes']);
        }

        $lead = ConnectionLead::create([
            'booking_code' => ConnectionLead::nextBookingCode(),
            'full_name' => trim($data['full_name']),
            'phone' => $storedPhone,
            'email' => !empty($data['email']) ? strtolower(trim((string) $data['email'])) : null,
            'email_verified_at' => $strictWeb ? now() : null,
            'district' => $resolvedDistrict,
            'zone_id' => $zone?->id,
            'wireless_ap_id' => $wirelessAp?->id,
            'area_text' => $areaText !== '' ? $areaText : ($zone?->name ?: ($wirelessAp?->location ?: null)),
            'address' => $cleanAddress,
            'pin_code' => !empty($data['pin_code']) ? trim($data['pin_code']) : null,
            'customer_category' => $customerCategory,
            'connection_type' => $connectionType,
            'plan_id' => $data['plan_id'] ?? null,
            'source' => $data['source'] ?? $defaultSource,
            'status' => 'new',
            'assigned_engineer_id' => $engineer?->id,
            'notes' => !empty($noteParts) ? implode(' | ', $noteParts) : null,
        ]);

        if ($strictWeb) {
            session()->forget(['booking_verified_email', 'booking_verified_at', 'booking_email_otp']);
        }

        AuditLog::log(
            'Lead',
            'New Online Connection Lead',
            "Lead {$lead->booking_code} ({$lead->full_name}, {$lead->phone}, {$lead->customer_category}/{$lead->connection_type}) routed to Area=" . ($zone?->name ?? 'Unmapped') . ', Engineer=' . ($engineer?->full_name ?? 'Area Queue')
        );

        try {
            $planLabel = $lead->plan?->plan_name ?: 'Survey Best Plan';
            $engLabel = $engineer?->full_name ?: ($engineer?->username ?: 'Area Team');
            $msg = "📶 *New Connection Booking {$lead->booking_code}*\n"
                . "*Customer:* {$lead->full_name} ({$lead->phone})\n"
                . "*Category / Type:* {$lead->customer_category} • {$lead->connection_type}\n"
                . "*Plan:* {$planLabel}\n"
                . "*Area:* " . ($zone?->name ?: ($lead->area_text ?: 'Unspecified')) . "\n"
                . "*Assigned Engineer:* {$engLabel}";
            app(NotificationService::class)->sendEvent('new_lead', $msg);
        } catch (\Throwable $e) {
            Log::warning('Booking lead notification skipped: ' . $e->getMessage());
        }

        if ($strictWeb && !empty($lead->email)) {
            try {
                $companyName = trim((string) DB::table('settings')->where('key', 'company_name')->value('value')) ?: 'ABSNET Broadband';
                $lead->loadMissing(['zone', 'wirelessAp.zone', 'plan', 'assignedEngineer']);
                $trackUrl = route('leads.track', ['code' => $lead->booking_code]);
                app(NotificationService::class)->sendBookingConfirmation($lead, $trackUrl, $companyName);
            } catch (\Throwable $e) {
                Log::warning("Booking confirmation email skipped for {$lead->booking_code}: " . $e->getMessage());
            }
        }

        return [$lead, false];
    }
}
