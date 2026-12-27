<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\EmployeeLocation;
use App\Models\HrAttendance;
use App\Models\HrLeave;
use App\Models\HrPayroll;
use App\Models\Olt;
use App\Models\OltZone;
use App\Models\Role;
use App\Models\User;
use App\Support\InputValidator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HrmsController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'tracking');
        $date = $request->query('date', now()->toDateString());
        $month = $request->query('month', now()->format('Y-m'));
        $department = trim((string) $request->query('department', ''));
        $dutyFilter = trim((string) $request->query('duty_status', ''));
        $search = trim((string) $request->query('search', ''));
        $zoneId = $request->integer('zone_id') ?: null;
        $leaveStatus = trim((string) $request->query('leave_status', ''));

        $staffQuery = User::with(['zones:id,name,code,district', 'olts:id,name,zone_id'])
            ->orderByDesc('is_active')
            ->orderByRaw("CASE duty_status WHEN 'on_duty' THEN 0 WHEN 'on_leave' THEN 1 ELSE 2 END")
            ->orderBy('full_name')
            ->orderBy('username');

        if ($department !== '') {
            $staffQuery->where('department', $department);
        }
        if ($dutyFilter !== '') {
            $staffQuery->where('duty_status', $dutyFilter);
        }
        if ($zoneId) {
            $staffQuery->where(function ($q) use ($zoneId) {
                $q->whereHas('zones', fn ($zq) => $zq->where('olt_zones.id', $zoneId))
                  ->orWhereHas('olts', fn ($oq) => $oq->where('olts.zone_id', $zoneId));
            });
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $staffQuery->where(function ($q) use ($like) {
                $q->where('full_name', 'like', $like)
                  ->orWhere('username', 'like', $like)
                  ->orWhere('employee_code', 'like', $like)
                  ->orWhere('phone', 'like', $like)
                  ->orWhere('designation', 'like', $like)
                  ->orWhere('department', 'like', $like);
            });
        }

        $employees = $staffQuery->get();
        $todayAttendances = HrAttendance::whereDate('work_date', $date)->get()->keyBy('user_id');

        $allUsers = User::where('is_active', true)
            ->orderBy('full_name')
            ->orderBy('username')
            ->get([
                'id', 'username', 'full_name', 'department', 'designation',
                'base_salary', 'duty_status', 'last_latitude', 'last_longitude',
            ]);
        $departments = User::whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->pluck('department')
            ->sort()
            ->values();

        $attendances = HrAttendance::with('user:id,full_name,username,employee_code,department,role')
            ->whereDate('work_date', $date)
            ->orderByDesc('check_in_at')
            ->get();

        $leavesQuery = HrLeave::with(['user:id,full_name,username,employee_code,department', 'reviewer:id,full_name,username'])
            ->when($leaveStatus !== '', fn ($q) => $q->where('status', $leaveStatus))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->limit(150);
        $leaves = $leavesQuery->get();

        $year = Carbon::parse($date)->year;
        $leaveUsedRaw = HrLeave::where('status', 'approved')
            ->whereYear('start_date', $year)
            ->get(['user_id', 'leave_type', 'days_count']);
        $leaveUsedByUser = [];
        foreach ($leaveUsedRaw as $lv) {
            $uid = (int) $lv->user_id;
            $type = $lv->leave_type;
            $leaveUsedByUser[$uid][$type] = ($leaveUsedByUser[$uid][$type] ?? 0) + (int) $lv->days_count;
        }

        $payrolls = HrPayroll::with('user:id,full_name,username,employee_code,department,designation,bank_name,bank_account,ifsc_code,upi_id')
            ->where('pay_month', $month)
            ->orderByDesc('id')
            ->get();

        $selectedEmpId = $request->integer('trace_user_id') ?: ($employees->firstWhere('last_latitude', '!=', null)?->id ?: $employees->first()?->id);
        $tracePoints = $selectedEmpId
            ? EmployeeLocation::where('user_id', $selectedEmpId)
                ->whereDate('recorded_at', $date)
                ->orderBy('recorded_at')
                ->get()
            : collect();

        $kpis = [
            'total_staff' => $allUsers->count(),
            'on_duty' => $allUsers->where('duty_status', 'on_duty')->count(),
            'tracked_live' => $allUsers->whereNotNull('last_latitude')->whereNotNull('last_longitude')->count(),
            'pending_leaves' => HrLeave::where('status', 'pending')->count(),
            'present_today' => $todayAttendances->whereIn('status', ['present', 'half_day'])->count(),
            'monthly_payroll' => (float) $payrolls->sum('net_salary'),
        ];

        $zones = OltZone::orderBy('district')->orderBy('name')->get();
        $olts = Olt::with('zone:id,name')->orderBy('name')->get(['id', 'name', 'zone_id']);
        $roles = Role::orderBy('role_name')->get();

        return view('hrms.index', compact(
            'tab',
            'date',
            'month',
            'department',
            'dutyFilter',
            'search',
            'zoneId',
            'leaveStatus',
            'employees',
            'allUsers',
            'departments',
            'todayAttendances',
            'attendances',
            'leaves',
            'leaveUsedByUser',
            'payrolls',
            'selectedEmpId',
            'tracePoints',
            'kpis',
            'zones',
            'olts',
            'roles'
        ));
    }

    public function liveLocations(Request $request): JsonResponse
    {
        $department = trim((string) $request->query('department', ''));
        $dutyFilter = trim((string) $request->query('duty_status', ''));
        $zoneId = $request->integer('zone_id') ?: null;
        $search = trim((string) $request->query('search', ''));

        $users = User::with(['zones:id,name,code,district', 'olts:id,name,zone_id'])
            ->where('is_active', true)
            ->when($department !== '', fn ($q) => $q->where('department', $department))
            ->when($dutyFilter !== '', fn ($q) => $q->where('duty_status', $dutyFilter))
            ->when($zoneId, function ($q) use ($zoneId) {
                $q->where(function ($sub) use ($zoneId) {
                    $sub->whereHas('zones', fn ($zq) => $zq->where('olt_zones.id', $zoneId))
                        ->orWhereHas('olts', fn ($oq) => $oq->where('olts.zone_id', $zoneId));
                });
            })
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('full_name', 'like', $like)
                        ->orWhere('username', 'like', $like)
                        ->orWhere('employee_code', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->orderBy('full_name')
            ->get();

        $todayAtt = HrAttendance::whereDate('work_date', today())->get()->keyBy('user_id');

        $rows = $users->map(function (User $u) use ($todayAtt) {
            $att = $todayAtt->get($u->id);
            $hasCoords = $u->last_latitude !== null && $u->last_longitude !== null;
            return [
                'id' => (int) $u->id,
                'name' => $u->full_name ?: $u->username,
                'username' => $u->username,
                'employee_code' => $u->employee_code,
                'role' => $u->role,
                'designation' => $u->designation,
                'department' => $u->department,
                'phone' => $u->phone,
                'profile_photo_url' => $u->profile_photo_url,
                'duty_status' => $u->duty_status ?: 'off_duty',
                'has_location' => $hasCoords,
                'latitude' => $u->last_latitude !== null ? (float) $u->last_latitude : null,
                'longitude' => $u->last_longitude !== null ? (float) $u->last_longitude : null,
                'accuracy_m' => $u->last_gps_accuracy_m !== null ? (float) $u->last_gps_accuracy_m : null,
                'last_location_at' => $u->last_location_at?->toIso8601String(),
                'last_seen_human' => $u->last_location_at ? $u->last_location_at->diffForHumans() : 'Never tracked',
                'last_location_note' => $u->last_location_note,
                'google_maps_url' => $hasCoords
                    ? ('https://maps.google.com/?q=' . (float) $u->last_latitude . ',' . (float) $u->last_longitude)
                    : null,
                'zones' => $u->zones->pluck('name')->values()->all(),
                'olts' => $u->olts->pluck('name')->values()->all(),
                'today_check_in' => $att?->check_in_at?->format('H:i'),
                'today_check_out' => $att?->check_out_at?->format('H:i'),
                'today_status' => $att?->status,
            ];
        })->values();

        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toIso8601String(),
            'employees' => $rows,
        ]);
    }

    public function employeeRoute(Request $request, User $user): JsonResponse
    {
        $date = $request->query('date', now()->toDateString());
        $points = EmployeeLocation::where('user_id', $user->id)
            ->whereDate('recorded_at', $date)
            ->orderBy('recorded_at')
            ->get();

        $totalDistanceKm = 0.0;
        for ($i = 1; $i < $points->count(); $i++) {
            $totalDistanceKm += $this->haversineKm(
                (float) $points[$i - 1]->latitude,
                (float) $points[$i - 1]->longitude,
                (float) $points[$i]->latitude,
                (float) $points[$i]->longitude
            );
        }

        $attendance = HrAttendance::where('user_id', $user->id)->whereDate('work_date', $date)->first();

        return response()->json([
            'status' => 'ok',
            'employee' => [
                'id' => (int) $user->id,
                'name' => $user->full_name ?: $user->username,
                'employee_code' => $user->employee_code,
                'department' => $user->department,
                'designation' => $user->designation,
                'duty_status' => $user->duty_status ?: 'off_duty',
            ],
            'date' => $date,
            'distance_km' => round($totalDistanceKm, 2),
            'points_count' => $points->count(),
            'attendance' => $attendance ? [
                'status' => $attendance->status,
                'check_in_at' => $attendance->check_in_at?->format('H:i'),
                'check_out_at' => $attendance->check_out_at?->format('H:i'),
                'work_minutes' => $attendance->work_minutes,
            ] : null,
            'points' => $points->map(fn ($p) => [
                'id' => (int) $p->id,
                'latitude' => (float) $p->latitude,
                'longitude' => (float) $p->longitude,
                'accuracy_m' => $p->accuracy_m !== null ? (float) $p->accuracy_m : null,
                'event_type' => $p->event_type,
                'note' => $p->note,
                'time' => $p->recorded_at?->format('H:i:s'),
                'google_maps_url' => 'https://maps.google.com/?q=' . (float) $p->latitude . ',' . (float) $p->longitude,
            ])->values(),
        ]);
    }

    public function employeeProfile(User $user): JsonResponse
    {
        $user->load(['zones:id,name,code,district', 'olts:id,name,zone_id']);
        $year = now()->year;
        $casualUsed = (int) HrLeave::where('user_id', $user->id)->where('status', 'approved')->where('leave_type', 'casual')->whereYear('start_date', $year)->sum('days_count');
        $sickUsed = (int) HrLeave::where('user_id', $user->id)->where('status', 'approved')->where('leave_type', 'sick')->whereYear('start_date', $year)->sum('days_count');

        $recentAttendance = HrAttendance::where('user_id', $user->id)
            ->orderByDesc('work_date')
            ->limit(10)
            ->get()
            ->map(fn ($a) => [
                'work_date' => $a->work_date?->format('d M Y'),
                'status' => $a->status,
                'check_in' => $a->check_in_at?->format('H:i'),
                'check_out' => $a->check_out_at?->format('H:i'),
                'work_minutes' => $a->work_minutes,
                'notes' => $a->notes,
            ]);

        $recentPayrolls = HrPayroll::where('user_id', $user->id)
            ->orderByDesc('pay_month')
            ->limit(6)
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'pay_month' => $p->pay_month,
                'net_salary' => (float) $p->net_salary,
                'status' => $p->status,
                'payment_reference' => $p->payment_reference,
                'slip_url' => route('hrms.payroll.slip', $p->id),
            ]);

        $recentLeaves = HrLeave::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn ($l) => [
                'leave_type' => $l->leave_type,
                'dates' => $l->start_date?->format('d M') . ' - ' . $l->end_date?->format('d M Y'),
                'days_count' => (int) $l->days_count,
                'status' => $l->status,
                'reason' => $l->reason,
            ]);

        return response()->json([
            'status' => 'ok',
            'employee' => [
                'id' => (int) $user->id,
                'username' => $user->username,
                'full_name' => $user->full_name ?: $user->username,
                'employee_code' => $user->employee_code,
                'role' => $user->role,
                'designation' => $user->designation,
                'department' => $user->department,
                'employment_type' => $user->employment_type ?: 'full_time',
                'phone' => $user->phone,
                'email' => $user->email,
                'emergency_contact' => $user->emergency_contact,
                'blood_group' => $user->blood_group,
                'address' => $user->address,
                'id_proof_number' => $user->id_proof_number,
                'joining_date' => $user->joining_date?->format('Y-m-d'),
                'shift_start' => $user->shift_start ?: '09:30',
                'shift_end' => $user->shift_end ?: '18:30',
                'base_salary' => $user->base_salary !== null ? (float) $user->base_salary : null,
                'bank_name' => $user->bank_name,
                'bank_account' => $user->bank_account,
                'ifsc_code' => $user->ifsc_code,
                'upi_id' => $user->upi_id,
                'casual_leave_quota' => (int) ($user->casual_leave_quota ?? 12),
                'sick_leave_quota' => (int) ($user->sick_leave_quota ?? 8),
                'casual_used' => $casualUsed,
                'sick_used' => $sickUsed,
                'duty_status' => $user->duty_status ?: 'off_duty',
                'is_active' => (bool) ($user->is_active ?? true),
                'profile_photo_url' => $user->profile_photo_url,
                'zones' => $user->zones->map(fn ($z) => ['id' => (int) $z->id, 'name' => $z->name])->values(),
                'olts' => $user->olts->map(fn ($o) => ['id' => (int) $o->id, 'name' => $o->name])->values(),
                'last_latitude' => $user->last_latitude !== null ? (float) $user->last_latitude : null,
                'last_longitude' => $user->last_longitude !== null ? (float) $user->last_longitude : null,
                'last_gps_accuracy_m' => $user->last_gps_accuracy_m !== null ? (float) $user->last_gps_accuracy_m : null,
                'last_location_at' => $user->last_location_at?->diffForHumans(),
            ],
            'recent_attendance' => $recentAttendance,
            'recent_payrolls' => $recentPayrolls,
            'recent_leaves' => $recentLeaves,
        ]);
    }

    public function storeEmployee(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:255|unique:users,username',
            'password' => 'required|string|min:6',
            'full_name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'emergency_contact' => 'nullable|string|max:60',
            'blood_group' => 'nullable|string|max:16',
            'address' => 'nullable|string|max:300',
            'id_proof_number' => 'nullable|string|max:80',
            'employee_code' => 'nullable|string|max:40',
            'role' => 'required|string|max:60',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'employment_type' => 'nullable|in:full_time,field_tech,contract,part_time',
            'joining_date' => 'nullable|date',
            'shift_start' => 'nullable|string|max:10',
            'shift_end' => 'nullable|string|max:10',
            'base_salary' => 'nullable|numeric|min:0',
            'bank_name' => 'nullable|string|max:100',
            'bank_account' => 'nullable|string|max:60',
            'ifsc_code' => 'nullable|string|max:32',
            'upi_id' => 'nullable|string|max:100',
            'casual_leave_quota' => 'nullable|integer|min:0|max:60',
            'sick_leave_quota' => 'nullable|integer|min:0|max:60',
            'duty_status' => 'nullable|in:on_duty,off_duty,on_leave',
            'is_active' => 'nullable|boolean',
            'zones' => 'nullable|array',
            'zones.*' => 'exists:olt_zones,id',
            'olts' => 'nullable|array',
            'olts.*' => 'exists:olts,id',
            'profile_photo' => 'nullable|image|max:4096',
        ]);

        $valErr = $this->validateEmployeeContactsAndBank($data);
        if ($valErr !== null) {
            return back()->withErrors(['validation' => $valErr])->withInput();
        }
        $cleanPhone = !empty($data['phone']) ? (InputValidator::normalizePhone($data['phone']) ?: trim((string) $data['phone'])) : null;
        $cleanEmergency = !empty($data['emergency_contact']) ? (InputValidator::normalizePhone($data['emergency_contact']) ?: trim((string) $data['emergency_contact'])) : null;

        $photoPath = $this->handlePhotoUpload($request);
        $empCode = trim((string) ($data['employee_code'] ?? ''));
        if ($empCode === '') {
            $nextNum = ((int) User::max('id')) + 1;
            $empCode = 'EMP-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
        }

        $user = User::create([
            'username' => trim($data['username']),
            'password' => Hash::make($data['password']),
            'full_name' => trim($data['full_name']),
            'phone' => $cleanPhone,
            'email' => $data['email'] ?? null,
            'emergency_contact' => $cleanEmergency,
            'blood_group' => $data['blood_group'] ?? null,
            'address' => $data['address'] ?? null,
            'id_proof_number' => $data['id_proof_number'] ?? null,
            'employee_code' => $empCode,
            'profile_photo' => $photoPath,
            'role' => $data['role'],
            'is_admin' => strtolower($data['role']) === 'admin' ? 1 : 0,
            'is_active' => $request->boolean('is_active', true),
            'designation' => $data['designation'] ?? null,
            'department' => $data['department'] ?? 'Field Ops',
            'employment_type' => $data['employment_type'] ?? 'full_time',
            'joining_date' => $data['joining_date'] ?? now()->toDateString(),
            'shift_start' => $data['shift_start'] ?? '09:30',
            'shift_end' => $data['shift_end'] ?? '18:30',
            'base_salary' => isset($data['base_salary']) ? (float) $data['base_salary'] : null,
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account' => $data['bank_account'] ?? null,
            'ifsc_code' => $data['ifsc_code'] ? strtoupper(trim($data['ifsc_code'])) : null,
            'upi_id' => $data['upi_id'] ?? null,
            'casual_leave_quota' => (int) ($data['casual_leave_quota'] ?? 12),
            'sick_leave_quota' => (int) ($data['sick_leave_quota'] ?? 8),
            'duty_status' => $data['duty_status'] ?? 'off_duty',
        ]);

        $user->zones()->sync($data['zones'] ?? []);
        $user->olts()->sync($data['olts'] ?? []);

        AuditLog::log('HRMS', 'Create Employee', "Added employee {$user->full_name} ({$user->employee_code})");

        return redirect()->route('hrms.index', ['tab' => 'employees'])
            ->with('success', "Employee {$user->full_name} ({$user->employee_code}) added successfully.");
    }

    public function updateEmployee(Request $request, User $user)
    {
        $data = $request->validate([
            'username' => 'nullable|string|max:255|unique:users,username,' . $user->id,
            'password' => 'nullable|string|min:6',
            'full_name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'emergency_contact' => 'nullable|string|max:60',
            'blood_group' => 'nullable|string|max:16',
            'address' => 'nullable|string|max:300',
            'id_proof_number' => 'nullable|string|max:80',
            'employee_code' => 'nullable|string|max:40',
            'role' => 'nullable|string|max:60',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'employment_type' => 'nullable|in:full_time,field_tech,contract,part_time',
            'joining_date' => 'nullable|date',
            'shift_start' => 'nullable|string|max:10',
            'shift_end' => 'nullable|string|max:10',
            'base_salary' => 'nullable|numeric|min:0',
            'bank_name' => 'nullable|string|max:100',
            'bank_account' => 'nullable|string|max:60',
            'ifsc_code' => 'nullable|string|max:32',
            'upi_id' => 'nullable|string|max:100',
            'casual_leave_quota' => 'nullable|integer|min:0|max:60',
            'sick_leave_quota' => 'nullable|integer|min:0|max:60',
            'duty_status' => 'nullable|in:on_duty,off_duty,on_leave',
            'is_active' => 'nullable|boolean',
            'zones' => 'nullable|array',
            'zones.*' => 'exists:olt_zones,id',
            'olts' => 'nullable|array',
            'olts.*' => 'exists:olts,id',
            'profile_photo' => 'nullable|image|max:4096',
        ]);

        $valErr = $this->validateEmployeeContactsAndBank($data);
        if ($valErr !== null) {
            return back()->withErrors(['validation' => $valErr])->withInput();
        }

        $role = $data['role'] ?? $user->role;
        if ((int) $user->id === 1 && strtolower((string) $role) !== 'admin') {
            $role = 'admin';
        }

        $cleanPhone = array_key_exists('phone', $data)
            ? (!empty($data['phone']) ? (InputValidator::normalizePhone($data['phone']) ?: trim((string) $data['phone'])) : $data['phone'])
            : $user->phone;
        $cleanEmergency = array_key_exists('emergency_contact', $data)
            ? (!empty($data['emergency_contact']) ? (InputValidator::normalizePhone($data['emergency_contact']) ?: trim((string) $data['emergency_contact'])) : $data['emergency_contact'])
            : $user->emergency_contact;

        $updates = [
            'username' => !empty($data['username']) ? trim($data['username']) : $user->username,
            'full_name' => array_key_exists('full_name', $data) && $data['full_name'] !== null ? trim($data['full_name']) : $user->full_name,
            'phone' => $cleanPhone,
            'email' => array_key_exists('email', $data) ? $data['email'] : $user->email,
            'emergency_contact' => $cleanEmergency,
            'blood_group' => array_key_exists('blood_group', $data) ? $data['blood_group'] : $user->blood_group,
            'address' => array_key_exists('address', $data) ? $data['address'] : $user->address,
            'id_proof_number' => array_key_exists('id_proof_number', $data) ? $data['id_proof_number'] : $user->id_proof_number,
            'employee_code' => $data['employee_code'] ?? $user->employee_code,
            'role' => $role,
            'is_admin' => strtolower((string) $role) === 'admin' ? 1 : 0,
            'is_active' => ((int) $user->id === 1) ? true : ($request->has('is_active') ? $request->boolean('is_active') : ($user->is_active ?? true)),
            'designation' => array_key_exists('designation', $data) ? $data['designation'] : $user->designation,
            'department' => array_key_exists('department', $data) ? $data['department'] : $user->department,
            'employment_type' => $data['employment_type'] ?? ($user->employment_type ?: 'full_time'),
            'joining_date' => array_key_exists('joining_date', $data) ? $data['joining_date'] : $user->joining_date,
            'shift_start' => array_key_exists('shift_start', $data) ? ($data['shift_start'] ?: '09:30') : $user->shift_start,
            'shift_end' => array_key_exists('shift_end', $data) ? ($data['shift_end'] ?: '18:30') : $user->shift_end,
            'base_salary' => array_key_exists('base_salary', $data)
                ? ($data['base_salary'] !== null ? (float) $data['base_salary'] : null)
                : $user->base_salary,
            'bank_name' => array_key_exists('bank_name', $data) ? $data['bank_name'] : $user->bank_name,
            'bank_account' => array_key_exists('bank_account', $data) ? $data['bank_account'] : $user->bank_account,
            'ifsc_code' => array_key_exists('ifsc_code', $data)
                ? ($data['ifsc_code'] ? strtoupper(trim($data['ifsc_code'])) : null)
                : $user->ifsc_code,
            'upi_id' => array_key_exists('upi_id', $data) ? $data['upi_id'] : $user->upi_id,
            'casual_leave_quota' => array_key_exists('casual_leave_quota', $data) && $data['casual_leave_quota'] !== null
                ? (int) $data['casual_leave_quota']
                : ($user->casual_leave_quota ?? 12),
            'sick_leave_quota' => array_key_exists('sick_leave_quota', $data) && $data['sick_leave_quota'] !== null
                ? (int) $data['sick_leave_quota']
                : ($user->sick_leave_quota ?? 8),
            'duty_status' => $data['duty_status'] ?? ($user->duty_status ?: 'off_duty'),
        ];

        if (!empty($data['password'])) {
            $updates['password'] = Hash::make($data['password']);
        }
        if ($photoPath = $this->handlePhotoUpload($request, $user->profile_photo)) {
            $updates['profile_photo'] = $photoPath;
        }

        $user->update($updates);

        if ($request->boolean('zones_submitted') || array_key_exists('zones', $data)) {
            $user->zones()->sync($data['zones'] ?? []);
        }
        if ($request->boolean('olts_submitted') || array_key_exists('olts', $data)) {
            $user->olts()->sync($data['olts'] ?? []);
        }

        AuditLog::log('HRMS', 'Update Employee HR Profile', "Updated HR profile for {$user->username}");

        return redirect()->route('hrms.index', ['tab' => 'employees'])->with('success', "HR profile for {$user->full_name} updated.");
    }

    protected function validateEmployeeContactsAndBank(array $data): ?string
    {
        $checks = [
            InputValidator::validateMobile($data['phone'] ?? null, false, 'Staff mobile number'),
            InputValidator::validateMobile($data['emergency_contact'] ?? null, false, 'Emergency contact mobile'),
            InputValidator::validateEmail($data['email'] ?? null, false, 'Staff email'),
            InputValidator::validateBankAccount($data['bank_account'] ?? null),
            InputValidator::validateIfsc($data['ifsc_code'] ?? null),
            InputValidator::validateUpi($data['upi_id'] ?? null),
        ];
        if (!empty($data['id_proof_number'])) {
            $rawId = strtoupper(preg_replace('/\s+/', '', (string) $data['id_proof_number']) ?? '');
            if (preg_match('/^\d+$/', $rawId)) {
                $checks[] = InputValidator::validateIdentityNumber($rawId, 'Aadhaar', false, 'Staff ID proof');
            } elseif (strlen($rawId) === 10 && preg_match('/^[A-Z]/', $rawId)) {
                $checks[] = InputValidator::validateIdentityNumber($rawId, 'PAN', false, 'Staff PAN proof');
            }
        }
        foreach ($checks as $err) {
            if ($err !== null) {
                return $err;
            }
        }
        return null;
    }

    public function storeAttendance(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'work_date' => 'required|date',
            'status' => 'required|in:present,half_day,absent,on_leave',
            'check_in_time' => 'nullable|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string|max:500',
        ]);

        $checkInAt = !empty($data['check_in_time']) ? Carbon::parse($data['work_date'] . ' ' . $data['check_in_time']) : null;
        $checkOutAt = !empty($data['check_out_time']) ? Carbon::parse($data['work_date'] . ' ' . $data['check_out_time']) : null;
        $workMinutes = ($checkInAt && $checkOutAt && $checkOutAt->greaterThan($checkInAt))
            ? (int) $checkInAt->diffInMinutes($checkOutAt)
            : null;

        HrAttendance::updateOrCreate(
            ['user_id' => $data['user_id'], 'work_date' => $data['work_date']],
            [
                'status' => $data['status'],
                'check_in_at' => $checkInAt,
                'check_out_at' => $checkOutAt,
                'work_minutes' => $workMinutes,
                'notes' => $data['notes'] ?? null,
            ]
        );

        AuditLog::log('HRMS', 'Mark Attendance', "Marked {$data['status']} on {$data['work_date']} for user #{$data['user_id']}");

        return redirect()->route('hrms.index', ['tab' => 'attendance', 'date' => $data['work_date']])
            ->with('success', 'Attendance updated.');
    }

    public function storeLeave(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'leave_type' => 'required|in:casual,sick,earned,unpaid',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
        ]);

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();
        $days = max(1, (int) $start->diffInDays($end) + 1);

        HrLeave::create([
            'user_id' => $data['user_id'],
            'leave_type' => $data['leave_type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days_count' => $days,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return redirect()->route('hrms.index', ['tab' => 'leaves'])->with('success', 'Leave request created.');
    }

    public function reviewLeave(Request $request, HrLeave $leave)
    {
        $data = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'review_note' => 'nullable|string|max:255',
        ]);

        $leave->update([
            'status' => $data['decision'],
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $data['review_note'] ?? null,
        ]);

        if ($data['decision'] === 'approved') {
            $cursor = $leave->start_date->copy();
            while ($cursor->lte($leave->end_date)) {
                HrAttendance::updateOrCreate(
                    ['user_id' => $leave->user_id, 'work_date' => $cursor->toDateString()],
                    ['status' => 'on_leave', 'notes' => 'Approved ' . $leave->leave_type . ' leave']
                );
                $cursor->addDay();
            }
        }

        AuditLog::log('HRMS', 'Review Leave', "Marked leave #{$leave->id} as {$data['decision']}");

        return redirect()->route('hrms.index', ['tab' => 'leaves'])->with('success', 'Leave ' . $data['decision'] . '.');
    }

    public function generatePayroll(Request $request)
    {
        $data = $request->validate([
            'pay_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $month = $data['pay_month'];
        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $workingDays = (int) $monthStart->daysInMonth;

        $staff = User::where('is_active', true)->get();
        $count = 0;

        foreach ($staff as $emp) {
            $base = (float) ($emp->base_salary ?? 0);
            if ($base <= 0) {
                continue;
            }
            $attRows = HrAttendance::where('user_id', $emp->id)
                ->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->get();

            $presentDays = (int) $attRows->where('status', 'present')->count();
            $halfDays = (int) $attRows->where('status', 'half_day')->count();
            $leaveDays = (int) $attRows->where('status', 'on_leave')->count();
            $absentDays = (int) $attRows->where('status', 'absent')->count();

            $perDay = $workingDays > 0 ? ($base / $workingDays) : 0;
            $existing = HrPayroll::where('user_id', $emp->id)->where('pay_month', $month)->first();
            if ($existing && $existing->status === 'paid') {
                continue;
            }
            $allowances = (float) ($existing?->allowances ?? 0);
            $bonus = (float) ($existing?->overtime_bonus ?? 0);
            $autoDeduction = round(($absentDays + ($halfDays * 0.5)) * $perDay, 2);
            $manualDeduction = (float) ($existing?->deductions ?? $autoDeduction);
            $advanceDeduction = (float) ($existing?->advance_deduction ?? 0);
            $net = max(0, round($base + $allowances + $bonus - $manualDeduction - $advanceDeduction, 2));

            HrPayroll::updateOrCreate(
                ['user_id' => $emp->id, 'pay_month' => $month],
                [
                    'base_salary' => $base,
                    'working_days' => $workingDays,
                    'present_days' => $presentDays,
                    'leave_days' => $leaveDays,
                    'allowances' => $allowances,
                    'overtime_bonus' => $bonus,
                    'deductions' => $manualDeduction,
                    'advance_deduction' => $advanceDeduction,
                    'net_salary' => $net,
                    'status' => $existing?->status ?? 'draft',
                ]
            );
            $count++;
        }

        AuditLog::log('HRMS', 'Generate Payroll', "Generated {$count} payroll sheets for {$month}");

        return redirect()->route('hrms.index', ['tab' => 'payroll', 'month' => $month])
            ->with('success', "Generated/updated payroll for {$count} salaried employees ({$month}).");
    }

    public function markPayrollPaid(Request $request, HrPayroll $payroll)
    {
        $data = $request->validate([
            'allowances' => 'nullable|numeric|min:0',
            'overtime_bonus' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'advance_deduction' => 'nullable|numeric|min:0',
            'payment_mode' => 'nullable|in:bank_transfer,upi,cash,cheque',
            'payment_reference' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:255',
            'mark_paid' => 'nullable|boolean',
        ]);

        $allowances = array_key_exists('allowances', $data) && $data['allowances'] !== null
            ? (float) $data['allowances']
            : (float) ($payroll->allowances ?? 0);
        $bonus = array_key_exists('overtime_bonus', $data) && $data['overtime_bonus'] !== null
            ? (float) $data['overtime_bonus']
            : (float) $payroll->overtime_bonus;
        $deductions = array_key_exists('deductions', $data) && $data['deductions'] !== null
            ? (float) $data['deductions']
            : (float) $payroll->deductions;
        $advance = array_key_exists('advance_deduction', $data) && $data['advance_deduction'] !== null
            ? (float) $data['advance_deduction']
            : (float) ($payroll->advance_deduction ?? 0);
        $net = max(0, round((float) $payroll->base_salary + $allowances + $bonus - $deductions - $advance, 2));

        $updates = [
            'allowances' => $allowances,
            'overtime_bonus' => $bonus,
            'deductions' => $deductions,
            'advance_deduction' => $advance,
            'net_salary' => $net,
            'notes' => array_key_exists('notes', $data) ? $data['notes'] : $payroll->notes,
        ];
        if (!empty($data['payment_mode'])) {
            $updates['payment_mode'] = $data['payment_mode'];
        }
        if ($request->boolean('mark_paid', true)) {
            $updates['status'] = 'paid';
            $updates['paid_at'] = $payroll->paid_at ?: now();
            $updates['payment_mode'] = $data['payment_mode'] ?? ($payroll->payment_mode ?: 'bank_transfer');
            $updates['payment_reference'] = !empty($data['payment_reference'])
                ? $data['payment_reference']
                : ($payroll->payment_reference ?: ('PAY-' . strtoupper(substr(md5((string) $payroll->id . now()), 0, 8))));
        }
        $payroll->update($updates);

        AuditLog::log('HRMS', 'Update/Pay Payroll', "Updated payroll #{$payroll->id} ({$payroll->pay_month}) net ₹{$net}");

        return redirect()->route('hrms.index', ['tab' => 'payroll', 'month' => $payroll->pay_month])
            ->with('success', 'Payroll updated cleanly.');
    }

    public function payrollSlip(HrPayroll $payroll)
    {
        $payroll->load(['user.zones:id,name']);
        $companyName = DB::table('settings')->where('key', 'company_name')->value('value') ?? 'ABSNET';
        $monthLabel = Carbon::createFromFormat('Y-m', $payroll->pay_month)->format('F Y');
        return view('hrms.payslip', compact('payroll', 'companyName', 'monthLabel'));
    }

    private function handlePhotoUpload(Request $request, ?string $oldPath = null): ?string
    {
        if (!$request->hasFile('profile_photo')) {
            return null;
        }
        $file = $request->file('profile_photo');
        $dir = public_path('uploads/profiles');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'emp_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $file->move($dir, $filename);
        if ($oldPath && str_starts_with($oldPath, 'uploads/profiles/')) {
            $oldFull = public_path($oldPath);
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }
        return 'uploads/profiles/' . $filename;
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLon / 2) ** 2);
        return $r * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
    }
}
