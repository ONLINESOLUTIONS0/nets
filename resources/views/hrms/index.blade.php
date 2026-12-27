@extends('layouts.app')

@section('title', 'HRMS & Employee Live Tracking')

@section('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
<style>
.hrms-grid { display:grid; grid-template-columns:repeat(6,minmax(140px,1fr)); gap:12px; margin-bottom:18px; }
@media (max-width:1100px){ .hrms-grid { grid-template-columns:repeat(3,minmax(140px,1fr)); } }
@media (max-width:640px){ .hrms-grid { grid-template-columns:repeat(2,minmax(130px,1fr)); } }
.hrms-kpi { background:var(--card-bg); border:1px solid var(--border-color); border-radius:12px; padding:14px 16px; }
.hrms-kpi-lbl { font-size:11px; text-transform:uppercase; letter-spacing:.06em; color:var(--text-secondary); font-weight:700; }
.hrms-kpi-val { font-size:22px; font-weight:900; margin-top:4px; color:var(--text-primary); }
.hrms-tabs { display:flex; gap:8px; flex-wrap:wrap; background:var(--card-bg); border:1px solid var(--border-color); padding:7px; border-radius:12px; margin-bottom:16px; }
.hrms-tab { padding:8px 14px; border-radius:8px; text-decoration:none; font-size:13px; font-weight:700; color:var(--text-secondary); display:inline-flex; align-items:center; gap:7px; }
.hrms-tab.active { background:#0ea5e9; color:#fff; }
.hrms-card { background:var(--card-bg); border:1px solid var(--border-color); border-radius:14px; padding:16px; margin-bottom:16px; }
.hrms-pill { display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:999px; font-size:11px; font-weight:800; }
.hrms-pill.on { background:rgba(16,185,129,.16); color:#34d399; border:1px solid rgba(16,185,129,.35); }
.hrms-pill.off { background:rgba(148,163,184,.14); color:#94a3b8; border:1px solid rgba(148,163,184,.28); }
.hrms-pill.leave { background:rgba(245,158,11,.16); color:#fbbf24; border:1px solid rgba(245,158,11,.35); }
.hrms-pill.bad { background:rgba(239,68,68,.16); color:#f87171; border:1px solid rgba(239,68,68,.35); }
.hrms-pill.info { background:rgba(56,189,248,.16); color:#38bdf8; border:1px solid rgba(56,189,248,.35); }
.hrms-table { width:100%; border-collapse:collapse; font-size:13px; }
.hrms-table th { text-align:left; font-size:11px; text-transform:uppercase; color:var(--text-secondary); padding:10px 8px; border-bottom:1px solid var(--border-color); }
.hrms-table td { padding:10px 8px; border-bottom:1px solid rgba(255,255,255,.06); vertical-align:middle; }
.hrms-input, .hrms-select { background:rgba(15,23,42,.55); border:1px solid var(--border-color); color:var(--text-primary); border-radius:8px; padding:7px 10px; font-size:13px; }
.hrms-btn { border:none; border-radius:8px; padding:7px 12px; font-size:12.5px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px; text-decoration:none; }
.hrms-btn.primary { background:#0ea5e9; color:#fff; }
.hrms-btn.green { background:#10b981; color:#fff; }
.hrms-btn.red { background:#ef4444; color:#fff; }
.hrms-btn.gray { background:rgba(148,163,184,.16); color:var(--text-primary); border:1px solid var(--border-color); }
#hrmsLiveMap { width:100%; height:410px; border-radius:12px; border:1px solid var(--border-color); background:#0f172a; z-index:1; }
</style>
@endsection

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
    <div>
        <h1 style="margin:0;font-size:24px;font-weight:900;color:var(--text-primary);">HRMS &amp; Employee Location Tracking</h1>
        <p style="margin:3px 0 0;font-size:13px;color:var(--text-secondary);">Live field staff GPS coordinates, route trails, attendance check-in/out, leave approvals, and monthly payroll</p>
    </div>
    <form method="GET" action="{{ route('hrms.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="date" name="date" value="{{ $date }}" class="hrms-input" onchange="this.form.submit()">
        <select name="department" class="hrms-select" onchange="this.form.submit()">
            <option value="">All Departments</option>
            @foreach($departments as $dept)
                <option value="{{ $dept }}" {{ $department === $dept ? 'selected' : '' }}>{{ $dept }}</option>
            @endforeach
        </select>
        <select name="duty_status" class="hrms-select" onchange="this.form.submit()">
            <option value="">All Duty Status</option>
            <option value="on_duty" {{ $dutyFilter === 'on_duty' ? 'selected' : '' }}>On Duty Only</option>
            <option value="off_duty" {{ $dutyFilter === 'off_duty' ? 'selected' : '' }}>Off Duty</option>
            <option value="on_leave" {{ $dutyFilter === 'on_leave' ? 'selected' : '' }}>On Leave</option>
        </select>
    </form>
</div>

@if(session('success'))
    <div style="padding:10px 14px;border-radius:10px;background:rgba(16,185,129,.15);border:1px solid rgba(16,185,129,.4);color:#34d399;margin-bottom:14px;font-weight:700;">{{ session('success') }}</div>
@endif

<div class="hrms-grid">
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Active Staff</div><div class="hrms-kpi-val">{{ $kpis['total_staff'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">On Duty Now</div><div class="hrms-kpi-val" style="color:#34d399;">{{ $kpis['on_duty'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Live GPS Tracked</div><div class="hrms-kpi-val" style="color:#38bdf8;">{{ $kpis['tracked_live'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Present ({{ \Carbon\Carbon::parse($date)->format('d M') }})</div><div class="hrms-kpi-val" style="color:#a78bfa;">{{ $kpis['present_today'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Pending Leaves</div><div class="hrms-kpi-val" style="color:#fbbf24;">{{ $kpis['pending_leaves'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Payroll ({{ $month }})</div><div class="hrms-kpi-val" style="color:#4ade80;">&#8377;{{ number_format($kpis['monthly_payroll'], 0) }}</div></div>
</div>

<div class="hrms-tabs">
    @foreach([
        'tracking' => ['Live Staff Tracking', 'fa-map-marked-alt'],
        'employees' => ['Employees & HR Profiles', 'fa-users'],
        'attendance' => ['Attendance Register', 'fa-fingerprint'],
        'leaves' => ['Leave Management', 'fa-calendar-minus'],
        'payroll' => ['Payroll & Salary', 'fa-money-bill-wave'],
    ] as $k => [$label, $icon])
        <a href="{{ route('hrms.index', array_merge(request()->except('page'), ['tab' => $k])) }}" class="hrms-tab {{ $tab === $k ? 'active' : '' }}">
            <i class="fas {{ $icon }}"></i> {{ $label }}
        </a>
    @endforeach
</div>

@if($tab === 'tracking')
    <div class="hrms-card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <div>
                <h2 style="margin:0;font-size:16px;font-weight:800;"><i class="fas fa-satellite-dish" style="color:#38bdf8;"></i> Live Field Employee GPS Map</h2>
                <div style="font-size:12px;color:var(--text-secondary);">Auto-updates whenever staff check in/out, move on duty, or pin Customer / FAT GPS (&le; 4.0m)</div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <span id="liveRefreshBadge" class="hrms-pill info">Auto-sync: 20s</span>
                <button type="button" class="hrms-btn primary" onclick="refreshLiveEmployeeMap()"><i class="fas fa-sync-alt"></i> Refresh Now</button>
            </div>
        </div>
        <div id="hrmsLiveMap"></div>
    </div>

    <div style="display:grid;grid-template-columns:1.35fr 1fr;gap:16px;align-items:start;">
        <div class="hrms-card">
            <h3 style="margin:0 0 12px;font-size:15px;font-weight:800;">Employee Live Coordinates &amp; Status</h3>
            <div style="overflow-x:auto;">
                <table class="hrms-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department / Role</th>
                            <th>Duty</th>
                            <th>Last Google GPS</th>
                            <th>Last Ping</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="liveEmpTbody">
                        @forelse($employees as $emp)
                            @php
                                $hasCoords = $emp->last_latitude !== null && $emp->last_longitude !== null;
                                $duty = $emp->duty_status ?: 'off_duty';
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $emp->full_name ?: $emp->username }}</strong>
                                    <div style="font-size:11px;color:var(--text-secondary);">{{ $emp->employee_code ?: $emp->username }} &bull; {{ $emp->phone ?: 'No phone' }}</div>
                                </td>
                                <td>
                                    {{ $emp->department ?: 'Field Ops' }}
                                    <div style="font-size:11px;color:var(--text-secondary);">{{ $emp->designation ?: ($emp->role ?: 'Staff') }}</div>
                                </td>
                                <td>
                                    <span class="hrms-pill {{ $duty === 'on_duty' ? 'on' : ($duty === 'on_leave' ? 'leave' : 'off') }}">
                                        {{ strtoupper(str_replace('_', ' ', $duty)) }}
                                    </span>
                                </td>
                                <td>
                                    @if($hasCoords)
                                        <span style="font-family:monospace;font-size:11.5px;color:#38bdf8;">
                                            {{ number_format((float) $emp->last_latitude, 6) }}, {{ number_format((float) $emp->last_longitude, 6) }}
                                        </span>
                                        @if($emp->last_gps_accuracy_m)
                                            <div style="font-size:11px;color:#34d399;">&plusmn;{{ number_format((float) $emp->last_gps_accuracy_m, 1) }}m</div>
                                        @endif
                                    @else
                                        <span style="font-size:11.5px;color:var(--text-secondary);">No GPS fix yet</span>
                                    @endif
                                </td>
                                <td>
                                    <span style="font-size:12px;">{{ $emp->last_location_at ? $emp->last_location_at->diffForHumans() : '—' }}</span>
                                    @if($emp->last_location_note)
                                        <div style="font-size:11px;color:var(--text-secondary);">{{ $emp->last_location_note }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <button type="button" class="hrms-btn gray" style="padding:4px 8px;" onclick="loadEmployeeTrail({{ $emp->id }})"><i class="fas fa-route"></i> Trail</button>
                                    @if($hasCoords)
                                        <a href="https://maps.google.com/?q={{ (float) $emp->last_latitude }},{{ (float) $emp->last_longitude }}" target="_blank" class="hrms-btn primary" style="padding:4px 8px;"><i class="fas fa-map-pin"></i> Maps</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align:center;color:var(--text-secondary);padding:20px;">No employees match the filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="hrms-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h3 style="margin:0;font-size:15px;font-weight:800;"><i class="fas fa-route" style="color:#a78bfa;"></i> Daily Movement Trail ({{ \Carbon\Carbon::parse($date)->format('d M Y') }})</h3>
                <span id="trailDistancePill" class="hrms-pill info">{{ $tracePoints->count() }} waypoints</span>
            </div>
            <div id="trailTimeline" style="max-height:360px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;">
                @forelse($tracePoints as $pt)
                    <div style="padding:9px 11px;border-radius:10px;border:1px solid var(--border-color);background:rgba(15,23,42,.35);display:flex;justify-content:space-between;gap:8px;align-items:center;">
                        <div>
                            <div style="font-weight:700;font-size:12.5px;">
                                <span class="hrms-pill info">{{ strtoupper(str_replace('_', ' ', $pt->event_type)) }}</span>
                                {{ $pt->recorded_at?->format('H:i:s') }}
                            </div>
                            <div style="font-family:monospace;font-size:11.5px;color:#38bdf8;margin-top:3px;">
                                {{ number_format((float) $pt->latitude, 6) }}, {{ number_format((float) $pt->longitude, 6) }}
                                @if($pt->accuracy_m) <span style="color:#34d399;">(&plusmn;{{ number_format((float) $pt->accuracy_m, 1) }}m)</span> @endif
                            </div>
                            @if($pt->note)<div style="font-size:11px;color:var(--text-secondary);">{{ $pt->note }}</div>@endif
                        </div>
                        <a href="https://maps.google.com/?q={{ (float) $pt->latitude }},{{ (float) $pt->longitude }}" target="_blank" class="hrms-btn gray" style="padding:4px 8px;">Map</a>
                    </div>
                @empty
                    <div style="font-size:12.5px;color:var(--text-secondary);padding:16px;text-align:center;">Click <strong>Trail</strong> next to any employee to trace their GPS route for {{ $date }}.</div>
                @endforelse
            </div>
        </div>
    </div>
@elseif($tab === 'employees')
    <div class="hrms-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h3 style="margin:0;font-size:16px;font-weight:800;">Employee HR Profiles, Compensation &amp; Area Assignments</h3>
            <a href="{{ route('users.index') }}" class="hrms-btn gray"><i class="fas fa-user-cog"></i> Manage Logins / OLTs</a>
        </div>
        <div style="overflow-x:auto;">
            <table class="hrms-table">
                <thead>
                    <tr>
                        <th>Staff Member</th>
                        <th>Code</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Joining Date</th>
                        <th>Base Salary (&#8377;)</th>
                        <th>Duty Status</th>
                        <th>Save</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($employees as $emp)
                        <tr>
                            <form method="POST" action="{{ route('hrms.employees.update', $emp->id) }}">
                                @csrf
                                <td>
                                    <strong>{{ $emp->full_name ?: $emp->username }}</strong>
                                    <div style="font-size:11px;color:var(--text-secondary);">{{ $emp->role }} &bull; {{ $emp->zones->pluck('name')->implode(', ') ?: 'No zones' }}</div>
                                </td>
                                <td><input type="text" name="employee_code" value="{{ $emp->employee_code }}" class="hrms-input" style="width:95px;" placeholder="ENG-01"></td>
                                <td><input type="text" name="department" value="{{ $emp->department }}" class="hrms-input" style="width:125px;" placeholder="Field Ops"></td>
                                <td><input type="text" name="designation" value="{{ $emp->designation }}" class="hrms-input" style="width:130px;" placeholder="Fiber Engineer"></td>
                                <td><input type="date" name="joining_date" value="{{ $emp->joining_date?->format('Y-m-d') }}" class="hrms-input"></td>
                                <td><input type="number" step="0.01" name="base_salary" value="{{ $emp->base_salary }}" class="hrms-input" style="width:105px;" placeholder="18000"></td>
                                <td>
                                    <select name="duty_status" class="hrms-select">
                                        @foreach(['off_duty' => 'Off Duty', 'on_duty' => 'On Duty', 'on_leave' => 'On Leave'] as $dv => $dl)
                                            <option value="{{ $dv }}" {{ ($emp->duty_status ?: 'off_duty') === $dv ? 'selected' : '' }}>{{ $dl }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><button type="submit" class="hrms-btn primary">Update</button></td>
                            </form>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@elseif($tab === 'attendance')
    <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;align-items:start;">
        <div class="hrms-card">
            <h3 style="margin:0 0 12px;font-size:15px;font-weight:800;">Mark / Adjust Attendance</h3>
            <form method="POST" action="{{ route('hrms.attendance.store') }}" style="display:flex;flex-direction:column;gap:10px;">
                @csrf
                <select name="user_id" class="hrms-select" required>
                    @foreach($allUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->full_name ?: $u->username }} ({{ $u->department ?: 'Staff' }})</option>
                    @endforeach
                </select>
                <input type="date" name="work_date" value="{{ $date }}" class="hrms-input" required>
                <select name="status" class="hrms-select" required>
                    <option value="present">Present</option>
                    <option value="half_day">Half Day</option>
                    <option value="absent">Absent</option>
                    <option value="on_leave">On Leave</option>
                </select>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <input type="time" name="check_in_time" class="hrms-input" placeholder="Check In">
                    <input type="time" name="check_out_time" class="hrms-input" placeholder="Check Out">
                </div>
                <input type="text" name="notes" class="hrms-input" placeholder="Supervisor note (optional)">
                <button type="submit" class="hrms-btn primary" style="justify-content:center;">Save Attendance</button>
            </form>
        </div>
        <div class="hrms-card">
            <h3 style="margin:0 0 12px;font-size:15px;font-weight:800;">Attendance Log &mdash; {{ \Carbon\Carbon::parse($date)->format('d M Y') }}</h3>
            <table class="hrms-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Status</th>
                        <th>Check In (GPS)</th>
                        <th>Check Out (GPS)</th>
                        <th>Duration</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                        <tr>
                            <td><strong>{{ $att->user?->full_name ?: $att->user?->username }}</strong></td>
                            <td><span class="hrms-pill {{ $att->status === 'present' ? 'on' : ($att->status === 'absent' ? 'bad' : 'leave') }}">{{ strtoupper(str_replace('_', ' ', $att->status)) }}</span></td>
                            <td>
                                {{ $att->check_in_at?->format('H:i') ?? '—' }}
                                @if($att->check_in_lat && $att->check_in_lng)
                                    <a href="https://maps.google.com/?q={{ $att->check_in_lat }},{{ $att->check_in_lng }}" target="_blank" style="color:#38bdf8;font-size:11px;display:block;">Map (&plusmn;{{ number_format((float) $att->check_in_accuracy_m, 1) }}m)</a>
                                @endif
                            </td>
                            <td>
                                {{ $att->check_out_at?->format('H:i') ?? '—' }}
                                @if($att->check_out_lat && $att->check_out_lng)
                                    <a href="https://maps.google.com/?q={{ $att->check_out_lat }},{{ $att->check_out_lng }}" target="_blank" style="color:#38bdf8;font-size:11px;display:block;">Map (&plusmn;{{ number_format((float) $att->check_out_accuracy_m, 1) }}m)</a>
                                @endif
                            </td>
                            <td>{{ $att->work_minutes ? intdiv($att->work_minutes, 60) . 'h ' . ($att->work_minutes % 60) . 'm' : '—' }}</td>
                            <td style="font-size:12px;color:var(--text-secondary);">{{ $att->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;color:var(--text-secondary);padding:20px;">No attendance entries recorded for {{ $date }} yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@elseif($tab === 'leaves')
    <div style="display:grid;grid-template-columns:1fr 2fr;gap:16px;align-items:start;">
        <div class="hrms-card">
            <h3 style="margin:0 0 12px;font-size:15px;font-weight:800;">Add Leave Application</h3>
            <form method="POST" action="{{ route('hrms.leaves.store') }}" style="display:flex;flex-direction:column;gap:10px;">
                @csrf
                <select name="user_id" class="hrms-select" required>
                    @foreach($allUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->full_name ?: $u->username }}</option>
                    @endforeach
                </select>
                <select name="leave_type" class="hrms-select" required>
                    <option value="casual">Casual Leave</option>
                    <option value="sick">Sick Leave</option>
                    <option value="earned">Earned Leave</option>
                    <option value="unpaid">Unpaid Leave</option>
                </select>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <input type="date" name="start_date" value="{{ $date }}" class="hrms-input" required>
                    <input type="date" name="end_date" value="{{ $date }}" class="hrms-input" required>
                </div>
                <input type="text" name="reason" class="hrms-input" placeholder="Leave reason..." required>
                <button type="submit" class="hrms-btn primary" style="justify-content:center;">Submit Leave Request</button>
            </form>
        </div>
        <div class="hrms-card">
            <h3 style="margin:0 0 12px;font-size:15px;font-weight:800;">Employee Leave Requests</h3>
            <table class="hrms-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Type</th>
                        <th>Dates</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaves as $lv)
                        <tr>
                            <td><strong>{{ $lv->user?->full_name ?: $lv->user?->username }}</strong></td>
                            <td>{{ ucfirst($lv->leave_type) }} ({{ $lv->days_count }}d)</td>
                            <td style="font-size:12px;">{{ $lv->start_date?->format('d M') }} &rarr; {{ $lv->end_date?->format('d M Y') }}</td>
                            <td style="font-size:12px;">{{ $lv->reason }}</td>
                            <td><span class="hrms-pill {{ $lv->status === 'approved' ? 'on' : ($lv->status === 'rejected' ? 'bad' : 'leave') }}">{{ strtoupper($lv->status) }}</span></td>
                            <td style="white-space:nowrap;">
                                @if($lv->status === 'pending')
                                    <form method="POST" action="{{ route('hrms.leaves.review', $lv->id) }}" style="display:inline;">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button type="submit" class="hrms-btn green" style="padding:4px 8px;">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('hrms.leaves.review', $lv->id) }}" style="display:inline;">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <button type="submit" class="hrms-btn red" style="padding:4px 8px;">Reject</button>
                                    </form>
                                @else
                                    <span style="font-size:11.5px;color:var(--text-secondary);">By {{ $lv->reviewer?->username ?? 'Admin' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;color:var(--text-secondary);padding:20px;">No leave requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@elseif($tab === 'payroll')
    <div class="hrms-card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
            <h3 style="margin:0;font-size:16px;font-weight:800;">Monthly Payroll &mdash; {{ $month }}</h3>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <form method="GET" action="{{ route('hrms.index') }}" style="display:flex;gap:6px;">
                    <input type="hidden" name="tab" value="payroll">
                    <input type="month" name="month" value="{{ $month }}" class="hrms-input" onchange="this.form.submit()">
                </form>
                <form method="POST" action="{{ route('hrms.payroll.generate') }}">
                    @csrf
                    <input type="hidden" name="pay_month" value="{{ $month }}">
                    <button type="submit" class="hrms-btn primary"><i class="fas fa-calculator"></i> Generate Payroll ({{ $month }})</button>
                </form>
            </div>
        </div>
        <div style="overflow-x:auto;">
            <table class="hrms-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Base Salary</th>
                        <th>Present / Leave</th>
                        <th>Bonus (+)</th>
                        <th>Deductions (-)</th>
                        <th>Net Pay</th>
                        <th>Status / Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payrolls as $pr)
                        <tr>
                            <form method="POST" action="{{ route('hrms.payroll.pay', $pr->id) }}">
                                @csrf
                                <td>
                                    <strong>{{ $pr->user?->full_name ?: $pr->user?->username }}</strong>
                                    <div style="font-size:11px;color:var(--text-secondary);">{{ $pr->user?->department ?: 'Staff' }} &bull; {{ $pr->user?->designation }}</div>
                                </td>
                                <td>&#8377;{{ number_format($pr->base_salary, 2) }}</td>
                                <td>{{ $pr->present_days }}P / {{ $pr->leave_days }}L (of {{ $pr->working_days }}d)</td>
                                <td><input type="number" step="0.01" name="overtime_bonus" value="{{ $pr->overtime_bonus }}" class="hrms-input" style="width:90px;"></td>
                                <td><input type="number" step="0.01" name="deductions" value="{{ $pr->deductions }}" class="hrms-input" style="width:90px;"></td>
                                <td><strong style="color:#4ade80;">&#8377;{{ number_format($pr->net_salary, 2) }}</strong></td>
                                <td>
                                    @if($pr->status === 'paid')
                                        <span class="hrms-pill on">PAID &bull; {{ $pr->payment_reference }}</span>
                                    @else
                                        <button type="submit" class="hrms-btn green" style="padding:5px 10px;">Mark Paid</button>
                                    @endif
                                </td>
                            </form>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center;color:var(--text-secondary);padding:20px;">Set Base Salary in <strong>Employees &amp; HR Profiles</strong> then click <strong>Generate Payroll</strong>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@section('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
    var hrmsDate = @json($date);
    var liveLocUrl = @json(route('hrms.live-locations'));
    var empRouteBaseUrl = @json(url('/hrms/employees'));

    if (!document.querySelector('link[data-hrms-leaflet]')) {
        var lfCss = document.createElement('link');
        lfCss.rel = 'stylesheet';
        lfCss.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        lfCss.setAttribute('data-hrms-leaflet', '1');
        document.head.appendChild(lfCss);
    }

    if (window.__hrmsPollTimer) {
        clearInterval(window.__hrmsPollTimer);
        window.__hrmsPollTimer = null;
    }
    if (window.__hrmsMap && typeof window.__hrmsMap.remove === 'function') {
        try { window.__hrmsMap.remove(); } catch (_) {}
        window.__hrmsMap = null;
    }

    function initHrmsMap() {
        var el = document.getElementById('hrmsLiveMap');
        if (!el) return;
        if (typeof L === 'undefined') {
            el.innerHTML = '<div style="padding:30px;text-align:center;color:#94a3b8;">Map tiles unavailable offline — see live GPS coordinates and Google Maps links in the table below.</div>';
            return;
        }
        window.__hrmsMap = L.map('hrmsLiveMap').setView([33.871, 74.892], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(window.__hrmsMap);
        window.__hrmsMarkersLayer = L.layerGroup().addTo(window.__hrmsMap);
        window.__hrmsTrailLayer = L.layerGroup().addTo(window.__hrmsMap);
        window.refreshLiveEmployeeMap(true);
        window.__hrmsPollTimer = setInterval(function () {
            if (!document.getElementById('hrmsLiveMap')) {
                clearInterval(window.__hrmsPollTimer);
                window.__hrmsPollTimer = null;
                return;
            }
            window.refreshLiveEmployeeMap(false);
        }, 20000);
    }

    window.refreshLiveEmployeeMap = async function (fitBounds) {
        if (!window.__hrmsMap || !window.__hrmsMarkersLayer) return;
        try {
            var res = await fetch(liveLocUrl);
            var json = await res.json();
            var emps = json.employees || [];
            window.__hrmsMarkersLayer.clearLayers();
            var pts = [];
            emps.forEach(function (e) {
                if (!e.has_location) return;
                var col = e.duty_status === 'on_duty' ? '#10b981' : (e.duty_status === 'on_leave' ? '#f59e0b' : '#38bdf8');
                var marker = L.circleMarker([e.latitude, e.longitude], {
                    radius: 9,
                    fillColor: col,
                    color: '#ffffff',
                    weight: 2,
                    fillOpacity: 0.92
                });
                marker.bindPopup(
                    '<div style="min-width:190px;">' +
                    '<strong>' + e.name + '</strong> (' + e.duty_status.replace('_', ' ').toUpperCase() + ')<br>' +
                    '<small>' + (e.department || 'Field Ops') + ' &bull; ' + e.last_seen_human + '</small><br>' +
                    '<code style="font-size:11px;">' + Number(e.latitude).toFixed(6) + ', ' + Number(e.longitude).toFixed(6) + '</code>' +
                    (e.accuracy_m ? (' (±' + Number(e.accuracy_m).toFixed(1) + 'm)') : '') + '<br>' +
                    '<a href="' + e.google_maps_url + '" target="_blank">Open Google Maps</a> &bull; ' +
                    '<a href="#" onclick="loadEmployeeTrail(' + e.id + ');return false;">Trace Trail</a></div>'
                );
                marker.addTo(window.__hrmsMarkersLayer);
                pts.push([e.latitude, e.longitude]);
            });
            if (fitBounds && pts.length > 0) {
                window.__hrmsMap.fitBounds(pts, { padding: [40, 40], maxZoom: 15 });
            }
        } catch (_) {}
    };

    window.loadEmployeeTrail = async function (userId) {
        try {
            var url = empRouteBaseUrl + '/' + userId + '/route?date=' + encodeURIComponent(hrmsDate);
            var res = await fetch(url);
            var json = await res.json();
            var pts = json.points || [];
            var timeline = document.getElementById('trailTimeline');
            var pill = document.getElementById('trailDistancePill');
            if (pill) {
                pill.textContent = json.employee.name + ' • ' + pts.length + ' pts • ' + json.distance_km + ' km';
            }
            if (timeline) {
                if (!pts.length) {
                    timeline.innerHTML = '<div style="padding:16px;text-align:center;color:var(--text-secondary);">No GPS waypoints recorded on ' + hrmsDate + '.</div>';
                } else {
                    timeline.innerHTML = pts.map(function (p) {
                        return (
                            '<div style="padding:9px 11px;border-radius:10px;border:1px solid var(--border-color);background:rgba(15,23,42,.35);display:flex;justify-content:space-between;gap:8px;align-items:center;">' +
                            '<div><div style="font-weight:700;font-size:12.5px;"><span class="hrms-pill info">' + p.event_type.replace('_', ' ').toUpperCase() + '</span> ' + (p.time || '') + '</div>' +
                            '<div style="font-family:monospace;font-size:11.5px;color:#38bdf8;margin-top:3px;">' + Number(p.latitude).toFixed(6) + ', ' + Number(p.longitude).toFixed(6) + (p.accuracy_m ? (' (±' + Number(p.accuracy_m).toFixed(1) + 'm)') : '') + '</div>' +
                            (p.note ? '<div style="font-size:11px;color:var(--text-secondary);">' + p.note + '</div>' : '') + '</div>' +
                            '<a href="' + p.google_maps_url + '" target="_blank" class="hrms-btn gray" style="padding:4px 8px;">Map</a></div>'
                        );
                    }).join('');
                }
            }
            if (window.__hrmsMap && window.__hrmsTrailLayer) {
                window.__hrmsTrailLayer.clearLayers();
                var coords = pts.map(function (p) { return [p.latitude, p.longitude]; });
                if (coords.length > 0) {
                    L.polyline(coords, { color: '#a855f7', weight: 4, opacity: 0.85 }).addTo(window.__hrmsTrailLayer);
                    window.__hrmsMap.fitBounds(coords, { padding: [40, 40], maxZoom: 16 });
                }
            }
        } catch (_) {}
    };

    document.addEventListener('DOMContentLoaded', initHrmsMap);
})();
</script>
@endsection
