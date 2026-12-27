<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\EmployeeLocation;
use App\Models\HrAttendance;
use App\Models\HrLeave;
use App\Models\HrPayroll;
use App\Models\OltZone;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HrmsController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'tracking');
        $date = $request->query('date', now()->toDateString());
        $month = $request->query('month', now()->format('Y-m'));
        $department = trim((string) $request->query('department', ''));
        $dutyFilter = trim((string) $request->query('duty_status', ''));

        $staffQuery = User::with(['zones:id,name,code,district', 'olts:id,name'])
            ->orderByDesc('duty_status')
            ->orderBy('full_name')
            ->orderBy('username');

        if ($department !== '') {
            $staffQuery->where('department', $department);
        }
        if ($dutyFilter !== '') {
            $staffQuery->where('duty_status', $dutyFilter);
        }

        $employees = $staffQuery->get();
        $todayAttendances = HrAttendance::whereDate('work_date', $date)->get()->keyBy('user_id');

        $allUsers = User::where('is_active', true)->orderBy('full_name')->orderBy('username')->get(['id', 'username', 'full_name', 'department', 'base_salary', 'duty_status', 'last_latitude', 'last_longitude']);
        $departments = User::whereNotNull('department')->where('department', '!=', '')->distinct()->pluck('department')->sort()->values();

        $attendances = HrAttendance::with('user:id,full_name,username,employee_code,department,role')
            ->whereDate('work_date', $date)
            ->orderByDesc('check_in_at')
            ->get();

        $leaves = HrLeave::with(['user:id,full_name,username,employee_code,department', 'reviewer:id,full_name,username'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $payrolls = HrPayroll::with('user:id,full_name,username,employee_code,department,designation')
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

        return view('hrms.index', compact(
            'tab',
            'date',
            'month',
            'department',
            'dutyFilter',
            'employees',
            'allUsers',
            'departments',
            'todayAttendances',
            'attendances',
            'leaves',
            'payrolls',
            'selectedEmpId',
            'tracePoints',
            'kpis',
            'zones'
        ));
    }

    public function liveLocations(Request $request): JsonResponse
    {
        $department = trim((string) $request->query('department', ''));
        $dutyFilter = trim((string) $request->query('duty_status', ''));

        $users = User::with(['zones:id,name,code,district', 'olts:id,name'])
            ->where('is_active', true)
            ->when($department !== '', fn ($q) => $q->where('department', $department))
            ->when($dutyFilter !== '', fn ($q) => $q->where('duty_status', $dutyFilter))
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

    public function updateEmployee(Request $request, User $user)
    {
        $data = $request->validate([
            'employee_code' => 'nullable|string|max:40',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'joining_date' => 'nullable|date',
            'base_salary' => 'nullable|numeric|min:0',
            'duty_status' => 'nullable|in:on_duty,off_duty,on_leave',
        ]);

        $user->update([
            'employee_code' => $data['employee_code'] ?? $user->employee_code,
            'designation' => $data['designation'] ?? null,
            'department' => $data['department'] ?? null,
            'joining_date' => $data['joining_date'] ?? null,
            'base_salary' => isset($data['base_salary']) ? (float) $data['base_salary'] : null,
            'duty_status' => $data['duty_status'] ?? ($user->duty_status ?: 'off_duty'),
        ]);

        AuditLog::log('HRMS', 'Update Employee HR Profile', "Updated HR profile for {$user->username}");

        return redirect()->route('hrms.index', ['tab' => 'employees'])->with('success', 'Employee HR profile updated.');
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

            // Deduction applies cleanly for marked explicit absences; if attendance isn't seeded daily, full base applies less absences
            $perDay = $workingDays > 0 ? ($base / $workingDays) : 0;
            $existing = HrPayroll::where('user_id', $emp->id)->where('pay_month', $month)->first();
            if ($existing && $existing->status === 'paid') {
                continue;
            }
            $bonus = (float) ($existing?->overtime_bonus ?? 0);
            $autoDeduction = round(($absentDays + ($halfDays * 0.5)) * $perDay, 2);
            $manualDeduction = (float) ($existing?->deductions ?? $autoDeduction);
            $net = max(0, round($base + $bonus - $manualDeduction, 2));

            HrPayroll::updateOrCreate(
                ['user_id' => $emp->id, 'pay_month' => $month],
                [
                    'base_salary' => $base,
                    'working_days' => $workingDays,
                    'present_days' => $presentDays,
                    'leave_days' => $leaveDays,
                    'overtime_bonus' => $bonus,
                    'deductions' => $manualDeduction,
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
            'overtime_bonus' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'payment_reference' => 'nullable|string|max:120',
            'mark_paid' => 'nullable|boolean',
        ]);

        $bonus = array_key_exists('overtime_bonus', $data) && $data['overtime_bonus'] !== null
            ? (float) $data['overtime_bonus']
            : (float) $payroll->overtime_bonus;
        $deductions = array_key_exists('deductions', $data) && $data['deductions'] !== null
            ? (float) $data['deductions']
            : (float) $payroll->deductions;
        $net = max(0, round((float) $payroll->base_salary + $bonus - $deductions, 2));

        $updates = [
            'overtime_bonus' => $bonus,
            'deductions' => $deductions,
            'net_salary' => $net,
        ];
        if ($request->boolean('mark_paid', true)) {
            $updates['status'] = 'paid';
            $updates['paid_at'] = now();
            $updates['payment_reference'] = $data['payment_reference'] ?? ('PAY-' . strtoupper(substr(md5((string) $payroll->id . now()), 0, 8)));
        }
        $payroll->update($updates);

        AuditLog::log('HRMS', 'Update/Pay Payroll', "Updated payroll #{$payroll->id} ({$payroll->pay_month}) net ₹{$net}");

        return redirect()->route('hrms.index', ['tab' => 'payroll', 'month' => $payroll->pay_month])
            ->with('success', 'Payroll updated cleanly.');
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
