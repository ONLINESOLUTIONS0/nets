<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ConnectionLead;
use App\Models\OltZone;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConnectionLeadController extends Controller
{
    /** Public customer-facing Web Booking page (embeddable / shareable on website). */
    public function publicForm(Request $request)
    {
        $zones = OltZone::orderBy('name')->get();
        $plans = Plan::where('is_active', true)
            ->orderByDesc('show_on_portal')
            ->orderBy('monthly_price')
            ->get();

        return view('leads.book-public', [
            'zones' => $zones,
            'plans' => $plans,
            'booking' => session('booking_lead'),
        ]);
    }

    /** Public form submission -> distributes lead to matching service area + engineer immediately. */
    public function publicStore(Request $request)
    {
        $lead = $this->createLeadFromRequest($request, 'web_booking');

        return redirect()
            ->route('leads.book')
            ->with('booking_lead', $lead->load(['zone', 'plan', 'assignedEngineer']))
            ->with('success', "Connection request #{$lead->booking_code} submitted! Our field team will reach out shortly.");
    }

    /** Public JSON options (Areas & Active Plans) for external websites. */
    public function publicOptions(): JsonResponse
    {
        $zones = OltZone::orderBy('name')->get(['id', 'name', 'code', 'city']);
        $plans = Plan::where('is_active', true)
            ->orderBy('monthly_price')
            ->get(['id', 'plan_name', 'category', 'download_mbps', 'upload_mbps', 'monthly_price', 'gst_percentage', 'duration_months']);

        return response()->json([
            'status' => 'ok',
            'areas' => $zones,
            'plans' => $plans,
        ]);
    }

    /** Public CORS-friendly API endpoint for website booking widgets/forms. */
    public function publicApiBook(Request $request): JsonResponse
    {
        $lead = $this->createLeadFromRequest($request, 'website_api');
        $lead->load(['zone', 'plan', 'assignedEngineer']);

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

        $leads = ConnectionLead::with(['zone', 'plan', 'assignedEngineer', 'subscriber'])
            ->when($zoneId, fn ($q) => $q->where('zone_id', $zoneId))
            ->when($district !== '', fn ($q) => $q->whereHas('zone', fn ($zq) => $zq->where('district', $district)->orWhere('city', $district)))
            ->when($status && in_array($status, ConnectionLead::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($x) use ($search) {
                    $x->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('booking_code', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('area_text', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->limit(150)
            ->get();

        $zones = OltZone::with(['engineers' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('district')->orderBy('name')->get();
        $districts = $zones->map(fn ($z) => trim((string) ($z->district ?: $z->city)))->filter()->unique()->values();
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
        $data = $request->validate([
            'full_name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:120',
            'zone_id' => 'nullable|exists:olt_zones,id',
            'district' => 'nullable|string|max:120',
            'area' => 'nullable|string|max:120',
            'area_text' => 'nullable|string|max:120',
            'address' => 'required|string|max:500',
            'pin_code' => 'nullable|string|max:20',
            'connection_type' => 'nullable|in:Optical Fiber,Wireless',
            'plan_id' => 'nullable|exists:plans,id',
            'notes' => 'nullable|string|max:1000',
            'source' => 'nullable|string|max:40',
        ]);

        $areaText = trim((string) ($data['area_text'] ?? $data['area'] ?? ''));
        $districtText = trim((string) ($data['district'] ?? ''));
        [$zone, $engineer] = ConnectionLead::resolveZoneAndEngineer(
            !empty($data['zone_id']) ? (int) $data['zone_id'] : null,
            $areaText !== '' ? $areaText : null,
            $data['address'],
            $districtText !== '' ? $districtText : null
        );

        $lead = ConnectionLead::create([
            'booking_code' => ConnectionLead::nextBookingCode(),
            'full_name' => trim($data['full_name']),
            'phone' => trim($data['phone']),
            'email' => !empty($data['email']) ? trim($data['email']) : null,
            'zone_id' => $zone?->id,
            'area_text' => $areaText !== '' ? $areaText : $zone?->name,
            'address' => trim($data['address']),
            'pin_code' => !empty($data['pin_code']) ? trim($data['pin_code']) : null,
            'connection_type' => $data['connection_type'] ?? 'Optical Fiber',
            'plan_id' => $data['plan_id'] ?? null,
            'source' => $data['source'] ?? $defaultSource,
            'status' => 'new',
            'assigned_engineer_id' => $engineer?->id,
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLog::log(
            'Lead',
            'New Online Connection Lead',
            "Lead {$lead->booking_code} ({$lead->full_name}, {$lead->phone}) routed to Area=" . ($zone?->name ?? 'Unmapped') . ', Engineer=' . ($engineer?->full_name ?? 'Area Queue')
        );

        return $lead;
    }
}
