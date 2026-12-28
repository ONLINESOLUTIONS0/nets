@extends('layouts.app')

@section('title', 'HRMS & Employee Live Tracking')

@section('head')
<style>
.hrms-grid { display:grid; grid-template-columns:repeat(6,minmax(120px,1fr)); gap:8px; margin-bottom:10px; }
@media (max-width:1100px){ .hrms-grid { grid-template-columns:repeat(3,minmax(110px,1fr)); } }
@media (max-width:640px){ .hrms-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:6px; } }
.hrms-kpi { background:var(--card-bg); border:1px solid var(--border-color); border-radius:9px; padding:7px 10px; }
.hrms-kpi-lbl { font-size:10px; text-transform:uppercase; letter-spacing:.03em; color:var(--text-secondary); font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.hrms-kpi-val { font-size:17px; font-weight:900; margin-top:2px; color:var(--text-primary); }
.hrms-tabs { display:flex; gap:5px; flex-wrap:wrap; background:var(--card-bg); border:1px solid var(--border-color); padding:4px; border-radius:10px; margin-bottom:10px; }
.hrms-tab { padding:5px 10px; border-radius:7px; text-decoration:none; font-size:12px; font-weight:700; color:var(--text-secondary); display:inline-flex; align-items:center; gap:5px; }
.hrms-tab.active { background:var(--accent-blue); color:#fff; }
.hrms-card { background:var(--card-bg); border:1px solid var(--border-color); border-radius:10px; padding:10px 12px; margin-bottom:10px; }
.hrms-pill { display:inline-flex; align-items:center; gap:4px; padding:2px 7px; border-radius:999px; font-size:10.5px; font-weight:800; }
.hrms-pill.on { background:rgba(16,185,129,.16); color:var(--accent-green); border:1px solid rgba(16,185,129,.35); }
.hrms-pill.off { background:rgba(148,163,184,.14); color:var(--text-muted); border:1px solid rgba(148,163,184,.28); }
.hrms-pill.leave { background:rgba(245,158,11,.16); color:var(--accent-amber); border:1px solid rgba(245,158,11,.35); }
.hrms-pill.bad { background:rgba(239,68,68,.16); color:var(--accent-red); border:1px solid rgba(239,68,68,.35); }
.hrms-pill.info { background:rgba(56,189,248,.16); color:var(--accent-blue); border:1px solid rgba(56,189,248,.35); }
.hrms-table { width:100%; border-collapse:collapse; font-size:12px; }
.hrms-table th { text-align:left; font-size:10px; text-transform:uppercase; color:var(--text-secondary); padding:6px 6px; border-bottom:1px solid var(--border-color); white-space:nowrap; }
.hrms-table td { padding:5px 6px; border-bottom:1px solid var(--border-color); vertical-align:middle; }
.hrms-input, .hrms-select, .hrms-textarea { background:var(--input-bg, var(--bg-color)); border:1px solid var(--border-color); color:var(--text-primary); border-radius:8px; padding:6px 9px; font-size:12.5px; width:100%; box-sizing:border-box; }
.hrms-btn { border:none; border-radius:7px; padding:5px 9px; font-size:11.5px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:5px; text-decoration:none; white-space:nowrap; }
.hrms-btn.primary { background:#0ea5e9; color:#fff; }
.hrms-btn.green { background:#10b981; color:#fff; }
.hrms-btn.red { background:#ef4444; color:#fff; }
.hrms-btn.amber { background:#f59e0b; color:#0f172a; }
.hrms-btn.gray { background:rgba(148,163,184,.16); color:var(--text-primary); border:1px solid var(--border-color); }
.hrms-avatar { width:38px; height:38px; border-radius:10px; object-fit:cover; background:linear-gradient(135deg,#0ea5e9,#6366f1); color:#fff; font-weight:800; font-size:13px; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; border:1px solid rgba(255,255,255,.15); }
.hrms-modal-bg { position:fixed; inset:0; background:rgba(2,6,23,.82); z-index:99999; display:none; align-items:flex-start; justify-content:center; padding:24px 16px; overflow-y:auto; box-sizing:border-box; }
.hrms-modal-bg.open { display:flex; }
.hrms-modal { background:var(--card-bg); border:1px solid var(--border-color); border-radius:16px; width:100%; max-width:860px; padding:22px; margin:auto; box-shadow:0 24px 60px rgba(0,0,0,.6); position:relative; box-sizing:border-box; }
.hrms-split-track { display:grid; grid-template-columns:1.35fr 1fr; gap:16px; align-items:start; }
.hrms-split-track > *, .hrms-split-2 > * { min-width:0; }
.hrms-split-2 { display:grid; grid-template-columns:1fr 2fr; gap:16px; align-items:start; }
@media (max-width:1024px){ .hrms-split-track, .hrms-split-2 { grid-template-columns:1fr; } }
.hrms-form-grid { display:grid; grid-template-columns:repeat(3,minmax(170px,1fr)); gap:12px; }
@media (max-width:760px){ .hrms-form-grid { grid-template-columns:1fr; } }
.hrms-field label { display:block; font-size:11.5px; font-weight:700; color:var(--text-secondary); margin-bottom:4px; }
.hrms-sec-title { font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:var(--accent-blue); margin:14px 0 8px; padding-bottom:4px; border-bottom:1px solid rgba(56,189,248,.22); }
.hrms-chip-box { display:flex; flex-wrap:wrap; gap:8px; max-height:140px; overflow-y:auto; padding:10px; border-radius:8px; border:1px solid var(--border-color); background:var(--input-bg, var(--bg-color)); }
.hrms-chip-lbl { display:inline-flex; align-items:center; gap:6px; font-size:12px; padding:4px 9px; border-radius:999px; border:1px solid var(--border-color); background:var(--surface-subtle, var(--card-bg)); cursor:pointer; }
#hrmsLiveMap { width:100%; height:410px; border-radius:12px; border:1px solid var(--border-color); background:var(--surface-subtle); z-index:1; }
</style>
@endsection

@section('content')
<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
    <div>
        <h1 style="margin:0;font-size:1.25rem;font-weight:800;color:var(--text-primary);">HRMS &amp; Employee Management</h1>
        <p style="margin:2px 0 0;font-size:0.78rem;color:var(--text-secondary);">Employee onboarding, HR profiles, live GPS tracking, route trails, attendance, leave quotas &amp; payroll</p>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
        <button type="button" class="hrms-btn green" onclick="window.__hrmsOpenAddModal()"><i class="fas fa-user-plus"></i> Add Employee</button>
        <a href="{{ route('users.index') }}" class="hrms-btn gray"><i class="fas fa-user-shield"></i> Roles &amp; Logins</a>
    </div>
</div>

<form method="GET" action="{{ route('hrms.index') }}" id="hrmsFilterForm" class="hrms-card" style="padding:8px 10px;margin-bottom:10px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
    <input type="hidden" name="tab" value="{{ $tab }}">
    @if($month)<input type="hidden" name="month" value="{{ $month }}">@endif
    <input type="text" name="search" value="{{ $search }}" class="hrms-input" style="max-width:230px;" placeholder="Search name, code, phone...">
    <input type="date" name="date" value="{{ $date }}" class="hrms-input" style="max-width:155px;" onchange="this.form.submit()">
    <select name="zone_id" class="hrms-select" style="max-width:180px;" onchange="this.form.submit()">
        <option value="">All Service Zones</option>
        @foreach($zones as $z)
            <option value="{{ $z->id }}" {{ (int)$zoneId === (int)$z->id ? 'selected' : '' }}>{{ $z->name }} {{ $z->district ? '(' . $z->district . ')' : '' }}</option>
        @endforeach
    </select>
    <select name="department" class="hrms-select" style="max-width:165px;" onchange="this.form.submit()">
        <option value="">All Departments</option>
        @foreach($departments as $dept)
            <option value="{{ $dept }}" {{ $department === $dept ? 'selected' : '' }}>{{ $dept }}</option>
        @endforeach
    </select>
    <select name="duty_status" class="hrms-select" style="max-width:155px;" onchange="this.form.submit()">
        <option value="">All Duty Status</option>
        <option value="on_duty" {{ $dutyFilter === 'on_duty' ? 'selected' : '' }}>On Duty Only</option>
        <option value="off_duty" {{ $dutyFilter === 'off_duty' ? 'selected' : '' }}>Off Duty</option>
        <option value="on_leave" {{ $dutyFilter === 'on_leave' ? 'selected' : '' }}>On Leave</option>
    </select>
    <button type="submit" class="hrms-btn primary"><i class="fas fa-filter"></i> Filter</button>
    @if($search || $zoneId || $department || $dutyFilter)
        <a href="{{ route('hrms.index', ['tab' => $tab, 'date' => $date, 'month' => $month]) }}" class="hrms-btn gray">Reset</a>
    @endif
</form>

@if(session('success'))
    <div style="padding:10px 14px;border-radius:10px;background:rgba(16,185,129,.15);border:1px solid rgba(16,185,129,.4);color:var(--accent-green);margin-bottom:14px;font-weight:700;">{{ session('success') }}</div>
@endif
@if(isset($errors) && $errors->any())
    <div style="padding:10px 14px;border-radius:10px;background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.4);color:var(--accent-red);margin-bottom:14px;font-weight:700;">
        {{ $errors->first() }}
    </div>
@endif

<div class="hrms-grid">
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Active Staff</div><div class="hrms-kpi-val">{{ $kpis['total_staff'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">On Duty Now</div><div class="hrms-kpi-val" style="color:var(--accent-green);">{{ $kpis['on_duty'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Live GPS Tracked</div><div class="hrms-kpi-val" style="color:var(--accent-blue);">{{ $kpis['tracked_live'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Present ({{ \Carbon\Carbon::parse($date)->format('d M') }})</div><div class="hrms-kpi-val" style="color:var(--accent-purple);">{{ $kpis['present_today'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Pending Leaves</div><div class="hrms-kpi-val" style="color:var(--accent-amber);">{{ $kpis['pending_leaves'] }}</div></div>
    <div class="hrms-kpi"><div class="hrms-kpi-lbl">Payroll ({{ $month }})</div><div class="hrms-kpi-val" style="color:var(--accent-green);">&#8377;{{ number_format($kpis['monthly_payroll'], 0) }}</div></div>
</div>

<div class="hrms-tabs">
    @foreach([
        'tracking' => ['Live Staff Tracking', 'fa-map-marked-alt'],
        'employees' => ['Employees & HR Directory', 'fa-users'],
        'attendance' => ['Attendance Register', 'fa-fingerprint'],
        'leaves' => ['Leave Management', 'fa-calendar-minus'],
        'payroll' => ['Payroll & Salary Slips', 'fa-money-bill-wave'],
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
                <h2 style="margin:0;font-size:16px;font-weight:800;"><i class="fas fa-satellite-dish" style="color:var(--accent-blue);"></i> Live Field Employee GPS Map</h2>
                <div style="font-size:12px;color:var(--text-secondary);">Auto-updates on check-in/out, mobile refresh while On Duty, or Customer/FAT GPS pinning (&le; 4.0m)</div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <span class="hrms-pill on">&bull; On Duty</span>
                <span class="hrms-pill leave">&bull; On Leave</span>
                <span class="hrms-pill off">&bull; Off Duty</span>
                <span id="liveRefreshBadge" class="hrms-pill info">Auto-sync: 20s</span>
                <button type="button" class="hrms-btn primary" onclick="refreshLiveEmployeeMap(true)"><i class="fas fa-sync-alt"></i> Refresh Now</button>
            </div>
        </div>
        <div id="hrmsLiveMap"></div>
    </div>

    <div class="hrms-split-track">
        <div class="hrms-card">
            <h3 style="margin:0 0 12px;font-size:15px;font-weight:800;">Employee Live Coordinates &amp; Status</h3>
            <div style="overflow-x:auto;">
                <table class="hrms-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department / Zones</th>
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
                                $att = $todayAttendances->get($emp->id);
                            @endphp
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:9px;">
                                        @if($emp->profile_photo_url)
                                            <img src="{{ $emp->profile_photo_url }}" alt="" class="hrms-avatar">
                                        @else
                                            <span class="hrms-avatar">{{ strtoupper(substr($emp->full_name ?: $emp->username, 0, 2)) }}</span>
                                        @endif
                                        <div>
                                            <strong>{{ $emp->full_name ?: $emp->username }}</strong>
                                            <div style="font-size:11px;color:var(--text-secondary);">{{ $emp->employee_code ?: $emp->username }} &bull; {{ $emp->phone ?: 'No phone' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    {{ $emp->department ?: 'Field Ops' }}
                                    <div style="font-size:11px;color:var(--text-secondary);">{{ $emp->designation ?: ($emp->role ?: 'Staff') }}</div>
                                    @if($emp->zones->isNotEmpty())
                                        <div style="font-size:10.5px;color:var(--accent-blue);">{{ $emp->zones->pluck('name')->implode(', ') }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="hrms-pill {{ $duty === 'on_duty' ? 'on' : ($duty === 'on_leave' ? 'leave' : 'off') }}">
                                        {{ strtoupper(str_replace('_', ' ', $duty)) }}
                                    </span>
                                    @if($att?->check_in_at)
                                        <div style="font-size:10.5px;color:var(--text-secondary);margin-top:3px;">In {{ $att->check_in_at->format('H:i') }}@if($att->check_out_at) &ndash; {{ $att->check_out_at->format('H:i') }}@endif</div>
                                    @endif
                                </td>
                                <td>
                                    @if($hasCoords)
                                        <span style="font-family:monospace;font-size:11.5px;color:var(--accent-blue);">
                                            {{ number_format((float) $emp->last_latitude, 6) }}, {{ number_format((float) $emp->last_longitude, 6) }}
                                        </span>
                                        @if($emp->last_gps_accuracy_m)
                                            <div style="font-size:11px;color:var(--accent-green);">&plusmn;{{ number_format((float) $emp->last_gps_accuracy_m, 1) }}m</div>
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
                            <tr><td colspan="6" style="text-align:center;color:var(--text-secondary);padding:20px;">No employees match the current filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="hrms-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:6px;">
                <h3 style="margin:0;font-size:15px;font-weight:800;"><i class="fas fa-route" style="color:var(--accent-purple);"></i> Daily Movement Trail ({{ \Carbon\Carbon::parse($date)->format('d M Y') }})</h3>
                <span id="trailDistancePill" class="hrms-pill info">{{ $tracePoints->count() }} waypoints</span>
            </div>
            <div id="trailAttendanceBar" style="font-size:12px;color:var(--text-secondary);margin-bottom:10px;">Click <strong>Trail</strong> on any employee to plot start, check-in, stops &amp; total km traveled.</div>
            <div id="trailTimeline" style="max-height:360px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;">
                @forelse($tracePoints as $pt)
                    <div style="padding:9px 11px;border-radius:10px;border:1px solid var(--border-color);background:var(--surface-subtle);display:flex;justify-content:space-between;gap:8px;align-items:center;">
                        <div>
                            <div style="font-weight:700;font-size:12.5px;">
                                <span class="hrms-pill info">{{ strtoupper(str_replace('_', ' ', $pt->event_type)) }}</span>
                                {{ $pt->recorded_at?->format('H:i:s') }}
                            </div>
                            <div style="font-family:monospace;font-size:11.5px;color:var(--accent-blue);margin-top:3px;">
                                {{ number_format((float) $pt->latitude, 6) }}, {{ number_format((float) $pt->longitude, 6) }}
                                @if($pt->accuracy_m) <span style="color:var(--accent-green);">(&plusmn;{{ number_format((float) $pt->accuracy_m, 1) }}m)</span> @endif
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
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
            <div>
                <h2 style="margin:0;font-size:17px;font-weight:800;">Employee HR Directory ({{ $employees->count() }})</h2>
                <div style="font-size:12px;color:var(--text-secondary);">Manage staff profiles, login access, service zones/OLTs, shifts, bank/UPI details, leave quotas &amp; salary</div>
            </div>
            <button type="button" class="hrms-btn green" onclick="window.__hrmsOpenAddModal()"><i class="fas fa-user-plus"></i> Add New Employee</button>
        </div>

        <div style="overflow-x:auto;">
            <table class="hrms-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Role &amp; Shift</th>
                        <th>Contact</th>
                        <th>Zones / OLTs</th>
                        <th>Compensation &amp; Bank</th>
                        <th>Leave Balance</th>
                        <th>Duty / Account</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        @php
                            $duty = $emp->duty_status ?: 'off_duty';
                            $clQuota = (int) ($emp->casual_leave_quota ?? 12);
                            $slQuota = (int) ($emp->sick_leave_quota ?? 8);
                            $clUsed = (int) ($leaveUsedByUser[$emp->id]['casual'] ?? 0);
                            $slUsed = (int) ($leaveUsedByUser[$emp->id]['sick'] ?? 0);
                            $empJson = [
                                'id' => $emp->id,
                                'username' => $emp->username,
                                'full_name' => $emp->full_name,
                                'phone' => $emp->phone,
                                'email' => $emp->email,
                                'emergency_contact' => $emp->emergency_contact,
                                'blood_group' => $emp->blood_group,
                                'address' => $emp->address,
                                'id_proof_number' => $emp->id_proof_number,
                                'employee_code' => $emp->employee_code,
                                'role' => $emp->role,
                                'designation' => $emp->designation,
                                'department' => $emp->department,
                                'employment_type' => $emp->employment_type ?: 'full_time',
                                'joining_date' => $emp->joining_date?->format('Y-m-d'),
                                'shift_start' => $emp->shift_start ?: '09:30',
                                'shift_end' => $emp->shift_end ?: '18:30',
                                'base_salary' => $emp->base_salary,
                                'bank_name' => $emp->bank_name,
                                'bank_account' => $emp->bank_account,
                                'ifsc_code' => $emp->ifsc_code,
                                'upi_id' => $emp->upi_id,
                                'casual_leave_quota' => $clQuota,
                                'sick_leave_quota' => $slQuota,
                                'duty_status' => $duty,
                                'is_active' => (bool) ($emp->is_active ?? true),
                                'zone_ids' => $emp->zones->pluck('id')->values()->all(),
                                'olt_ids' => $emp->olts->pluck('id')->values()->all(),
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    @if($emp->profile_photo_url)
                                        <img src="{{ $emp->profile_photo_url }}" alt="" class="hrms-avatar">
                                    @else
                                        <span class="hrms-avatar">{{ strtoupper(substr($emp->full_name ?: $emp->username, 0, 2)) }}</span>
                                    @endif
                                    <div>
                                        <strong>{{ $emp->full_name ?: $emp->username }}</strong>
                                        <div style="font-size:11px;color:var(--text-secondary);">
                                            {{ $emp->employee_code ?: 'No Code' }} &bull; &#64;{{ $emp->username }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:700;">{{ $emp->designation ?: ucfirst($emp->role) }}</div>
                                <div style="font-size:11.5px;color:var(--text-secondary);">{{ $emp->department ?: 'Field Ops' }} &bull; {{ ucwords(str_replace('_', ' ', $emp->employment_type ?: 'full_time')) }}</div>
                                <div style="font-size:11px;color:var(--accent-blue);">Shift {{ $emp->shift_start ?: '09:30' }} &ndash; {{ $emp->shift_end ?: '18:30' }}</div>
                            </td>
                            <td>
                                <div>{{ $emp->phone ?: '—' }}</div>
                                @if($emp->email)<div style="font-size:11px;color:var(--text-secondary);">{{ $emp->email }}</div>@endif
                                @if($emp->emergency_contact)<div style="font-size:10.5px;color:var(--accent-amber);">SOS: {{ $emp->emergency_contact }}</div>@endif
                            </td>
                            <td style="max-width:210px;">
                                <div style="font-size:11.5px;">{{ $emp->zones->pluck('name')->implode(', ') ?: 'All / Unassigned' }}</div>
                                @if($emp->olts->isNotEmpty())
                                    <div style="font-size:11px;color:var(--accent-purple);">OLTs: {{ $emp->olts->pluck('name')->implode(', ') }}</div>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight:800;color:var(--accent-green);">&#8377;{{ number_format((float) ($emp->base_salary ?? 0), 0) }}/mo</div>
                                <div style="font-size:11px;color:var(--text-secondary);">
                                    {{ $emp->upi_id ?: ($emp->bank_name ?: 'Bank not set') }}
                                </div>
                            </td>
                            <td>
                                <div style="font-size:11.5px;">CL: <strong>{{ max(0, $clQuota - $clUsed) }}</strong>/{{ $clQuota }}</div>
                                <div style="font-size:11.5px;color:var(--text-secondary);">SL: <strong>{{ max(0, $slQuota - $slUsed) }}</strong>/{{ $slQuota }}</div>
                            </td>
                            <td>
                                <span class="hrms-pill {{ $duty === 'on_duty' ? 'on' : ($duty === 'on_leave' ? 'leave' : 'off') }}">{{ strtoupper(str_replace('_', ' ', $duty)) }}</span>
                                <div style="margin-top:4px;">
                                    <span class="hrms-pill {{ ($emp->is_active ?? true) ? 'info' : 'bad' }}">{{ ($emp->is_active ?? true) ? 'ACTIVE' : 'INACTIVE' }}</span>
                                </div>
                            </td>
                            <td style="white-space:nowrap;">
                                <button type="button" class="hrms-btn gray" style="padding:5px 8px;" onclick="window.__hrmsOpenDossier({{ $emp->id }})"><i class="fas fa-id-badge"></i> Profile</button>
                                <button type="button" class="hrms-btn primary" style="padding:5px 9px;" data-emp='@json($empJson)' onclick="window.__hrmsOpenEditModal(this)"><i class="fas fa-edit"></i> Edit</button>
                                <a href="{{ route('hrms.index', ['tab' => 'tracking', 'date' => $date, 'trace_user_id' => $emp->id]) }}" class="hrms-btn gray" style="padding:5px 8px;" title="Trace GPS"><i class="fas fa-route"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--text-secondary);">No employees found. Click <strong>Add New Employee</strong> to onboard staff.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@elseif($tab === 'attendance')
    <div class="hrms-split-2">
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
            <div style="overflow-x:auto;">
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
                                        <a href="https://maps.google.com/?q={{ $att->check_in_lat }},{{ $att->check_in_lng }}" target="_blank" style="color:var(--accent-blue);font-size:11px;display:block;">Map (&plusmn;{{ number_format((float) $att->check_in_accuracy_m, 1) }}m)</a>
                                    @endif
                                </td>
                                <td>
                                    {{ $att->check_out_at?->format('H:i') ?? '—' }}
                                    @if($att->check_out_lat && $att->check_out_lng)
                                        <a href="https://maps.google.com/?q={{ $att->check_out_lat }},{{ $att->check_out_lng }}" target="_blank" style="color:var(--accent-blue);font-size:11px;display:block;">Map (&plusmn;{{ number_format((float) $att->check_out_accuracy_m, 1) }}m)</a>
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
    </div>

@elseif($tab === 'leaves')
    <div class="hrms-split-2">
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
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                <h3 style="margin:0;font-size:15px;font-weight:800;">Employee Leave Requests</h3>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    @foreach(['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $lk => $ll)
                        <a href="{{ route('hrms.index', array_merge(request()->except('page'), ['tab' => 'leaves', 'leave_status' => $lk])) }}"
                           class="hrms-btn {{ $leaveStatus === $lk ? 'primary' : 'gray' }}" style="padding:4px 10px;">{{ $ll }}</a>
                    @endforeach
                </div>
            </div>
            <div style="overflow-x:auto;">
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
    </div>

@elseif($tab === 'payroll')
    <div class="hrms-card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
            <div>
                <h2 style="margin:0;font-size:16px;font-weight:800;">Monthly Payroll &amp; Salary Slips &mdash; {{ $month }}</h2>
                <div style="font-size:12px;color:var(--text-secondary);">Total Net: &#8377;{{ number_format((float) $payrolls->sum('net_salary'), 2) }} &bull; Paid: {{ $payrolls->where('status', 'paid')->count() }}/{{ $payrolls->count() }}</div>
            </div>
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
                        <th>Allowances &amp; Bonus (+)</th>
                        <th>Deductions &amp; Advance (-)</th>
                        <th>Net Pay</th>
                        <th>Status / Mode</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payrolls as $pr)
                        @php
                            $prPayload = [
                                'id' => $pr->id,
                                'employee_name' => $pr->user?->full_name ?: $pr->user?->username,
                                'pay_month' => $pr->pay_month,
                                'base_salary' => (float) $pr->base_salary,
                                'allowances' => (float) ($pr->allowances ?? 0),
                                'overtime_bonus' => (float) $pr->overtime_bonus,
                                'deductions' => (float) $pr->deductions,
                                'advance_deduction' => (float) ($pr->advance_deduction ?? 0),
                                'payment_mode' => $pr->payment_mode ?: 'bank_transfer',
                                'payment_reference' => $pr->payment_reference ?: '',
                                'notes' => $pr->notes ?: '',
                                'status' => $pr->status,
                                'upi_id' => $pr->user?->upi_id ?: '',
                                'bank_info' => $pr->user?->bank_name ? ($pr->user->bank_name . ' ' . ($pr->user->bank_account ?: '')) : '',
                            ];
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $pr->user?->full_name ?: $pr->user?->username }}</strong>
                                <div style="font-size:11px;color:var(--text-secondary);">{{ $pr->user?->employee_code ?: '' }} &bull; {{ $pr->user?->department ?: 'Staff' }}</div>
                            </td>
                            <td>&#8377;{{ number_format($pr->base_salary, 2) }}</td>
                            <td>{{ $pr->present_days }}P / {{ $pr->leave_days }}L (of {{ $pr->working_days }}d)</td>
                            <td style="color:var(--accent-blue);">+&#8377;{{ number_format((float)($pr->allowances ?? 0) + (float)$pr->overtime_bonus, 2) }}</td>
                            <td style="color:var(--accent-red);">-&#8377;{{ number_format((float)$pr->deductions + (float)($pr->advance_deduction ?? 0), 2) }}</td>
                            <td><strong style="color:var(--accent-green);">&#8377;{{ number_format($pr->net_salary, 2) }}</strong></td>
                            <td>
                                @if($pr->status === 'paid')
                                    <span class="hrms-pill on">PAID &bull; {{ strtoupper(str_replace('_', ' ', $pr->payment_mode ?: 'bank')) }}</span>
                                    <div style="font-size:10.5px;color:var(--text-secondary);">{{ $pr->payment_reference }}</div>
                                @else
                                    <span class="hrms-pill leave">{{ strtoupper($pr->status) }}</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                <button type="button" class="hrms-btn {{ $pr->status === 'paid' ? 'gray' : 'green' }}" style="padding:5px 9px;" data-pr='@json($prPayload)' onclick="window.__hrmsOpenPayModal(this)">
                                    <i class="fas {{ $pr->status === 'paid' ? 'fa-edit' : 'fa-check-circle' }}"></i> {{ $pr->status === 'paid' ? 'Edit' : 'Pay / Adjust' }}
                                </button>
                                <a href="{{ route('hrms.payroll.slip', $pr->id) }}" target="_blank" class="hrms-btn primary" style="padding:5px 9px;"><i class="fas fa-file-invoice"></i> Slip</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align:center;color:var(--text-secondary);padding:20px;">Set Base Salary in <strong>Employees &amp; HR Directory</strong> then click <strong>Generate Payroll</strong>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@section('modals')
{{-- Add / Edit Employee Modal (Rendered in top-level #spa-page-extras outside .main-content) --}}
<div id="hrmsEmpModal" class="hrms-modal-bg" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="hrms-modal">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3 id="hrmsEmpModalTitle" style="margin:0;font-size:18px;font-weight:900;">Add Employee</h3>
            <button type="button" class="hrms-btn gray" onclick="document.getElementById('hrmsEmpModal').classList.remove('open')">&times; Close</button>
        </div>
        <form id="hrmsEmpForm" method="POST" action="{{ route('hrms.employees.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="zones_submitted" value="1">
            <input type="hidden" name="olts_submitted" value="1">

            <div class="hrms-sec-title">1. Identity, Login &amp; Photo</div>
            <div class="hrms-form-grid">
                <div class="hrms-field"><label>Full Name *</label><input type="text" name="full_name" id="ef_full_name" class="hrms-input" required placeholder="e.g. Tariq Ahmad"></div>
                <div class="hrms-field"><label>Username (Login ID) *</label><input type="text" name="username" id="ef_username" class="hrms-input" required placeholder="e.g. eng_tariq"></div>
                <div class="hrms-field"><label id="ef_pass_lbl">Password *</label><input type="password" name="password" id="ef_password" class="hrms-input" placeholder="Min 6 chars"></div>
                <div class="hrms-field"><label>Employee Code</label><input type="text" name="employee_code" id="ef_employee_code" class="hrms-input" placeholder="Auto e.g. EMP-005"></div>
                <div class="hrms-field"><label>Mobile Number</label><input type="text" name="phone" id="ef_phone" class="hrms-input" placeholder="9876543210"></div>
                <div class="hrms-field"><label>Email</label><input type="email" name="email" id="ef_email" class="hrms-input" placeholder="name@absnet.in"></div>
            </div>

            <div class="hrms-sec-title">2. Role, Department, Shift &amp; Salary</div>
            <div class="hrms-form-grid">
                <div class="hrms-field">
                    <label>Role *</label>
                    <select name="role" id="ef_role" class="hrms-select" required>
                        <option value="Field Engineer">Field Engineer</option>
                        <option value="Technician">Technician</option>
                        <option value="NOC">NOC</option>
                        <option value="Support">Support</option>
                        <option value="admin">Admin</option>
                        @foreach($roles as $r)
                            @if(!in_array(strtolower($r->role_name), ['admin', 'field engineer', 'technician', 'noc', 'support']))
                                <option value="{{ $r->role_name }}">{{ $r->role_name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="hrms-field"><label>Department</label><input type="text" name="department" id="ef_department" class="hrms-input" value="Field Ops" placeholder="Field Ops / NOC / Support"></div>
                <div class="hrms-field"><label>Designation</label><input type="text" name="designation" id="ef_designation" class="hrms-input" placeholder="Senior Fiber Engineer"></div>
                <div class="hrms-field">
                    <label>Employment Type</label>
                    <select name="employment_type" id="ef_employment_type" class="hrms-select">
                        <option value="full_time">Full Time</option>
                        <option value="field_tech">Field Technician</option>
                        <option value="contract">Contract</option>
                        <option value="part_time">Part Time</option>
                    </select>
                </div>
                <div class="hrms-field"><label>Joining Date</label><input type="date" name="joining_date" id="ef_joining_date" class="hrms-input" value="{{ now()->toDateString() }}"></div>
                <div class="hrms-field"><label>Monthly Base Salary (&#8377;)</label><input type="number" step="0.01" name="base_salary" id="ef_base_salary" class="hrms-input" placeholder="18000"></div>
                <div class="hrms-field"><label>Shift Start</label><input type="time" name="shift_start" id="ef_shift_start" class="hrms-input" value="09:30"></div>
                <div class="hrms-field"><label>Shift End</label><input type="time" name="shift_end" id="ef_shift_end" class="hrms-input" value="18:30"></div>
                <div class="hrms-field">
                    <label>Duty Status</label>
                    <select name="duty_status" id="ef_duty_status" class="hrms-select">
                        <option value="off_duty">Off Duty</option>
                        <option value="on_duty">On Duty</option>
                        <option value="on_leave">On Leave</option>
                    </select>
                </div>
            </div>

            <div class="hrms-sec-title">3. Personal, Emergency &amp; Bank / UPI Details</div>
            <div class="hrms-form-grid">
                <div class="hrms-field"><label>Emergency Contact</label><input type="text" name="emergency_contact" id="ef_emergency_contact" class="hrms-input" placeholder="Family phone"></div>
                <div class="hrms-field"><label>Blood Group</label><input type="text" name="blood_group" id="ef_blood_group" class="hrms-input" placeholder="O+, A+, B+..."></div>
                <div class="hrms-field"><label>Aadhaar / ID Proof #</label><input type="text" name="id_proof_number" id="ef_id_proof_number" class="hrms-input" placeholder="ID Number"></div>
                <div class="hrms-field"><label>Bank Name</label><input type="text" name="bank_name" id="ef_bank_name" class="hrms-input" placeholder="HDFC / J&K Bank"></div>
                <div class="hrms-field"><label>Bank Account #</label><input type="text" name="bank_account" id="ef_bank_account" class="hrms-input" placeholder="Account Number"></div>
                <div class="hrms-field"><label>IFSC Code</label><input type="text" name="ifsc_code" id="ef_ifsc_code" class="hrms-input" placeholder="JAKA0..."></div>
                <div class="hrms-field"><label>UPI ID (GPay / PhonePe)</label><input type="text" name="upi_id" id="ef_upi_id" class="hrms-input" placeholder="name@okaxis"></div>
                <div class="hrms-field"><label>Casual Leave Quota / Yr</label><input type="number" name="casual_leave_quota" id="ef_casual_leave_quota" class="hrms-input" value="12"></div>
                <div class="hrms-field"><label>Sick Leave Quota / Yr</label><input type="number" name="sick_leave_quota" id="ef_sick_leave_quota" class="hrms-input" value="8"></div>
            </div>
            <div style="display:grid;grid-template-columns:1.5fr 1fr .5fr;gap:12px;margin-top:10px;align-items:end;">
                <div class="hrms-field"><label>Address</label><input type="text" name="address" id="ef_address" class="hrms-input" placeholder="Full residential address"></div>
                <div class="hrms-field"><label>Profile Photo (Optional)</label><input type="file" name="profile_photo" accept="image/*" class="hrms-input"></div>
                <div class="hrms-field">
                    <label>Login Active</label>
                    <select name="is_active" id="ef_is_active" class="hrms-select">
                        <option value="1">Active</option>
                        <option value="0">Disabled</option>
                    </select>
                </div>
            </div>

            <div class="hrms-sec-title">4. Service Zones &amp; Direct OLT Assignments</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div>
                    <div style="font-size:11.5px;font-weight:700;color:var(--text-secondary);margin-bottom:4px;">Service Zones</div>
                    <div class="hrms-chip-box">
                        @foreach($zones as $z)
                            <label class="hrms-chip-lbl">
                                <input type="checkbox" name="zones[]" value="{{ $z->id }}" class="ef-zone-cb"> {{ $z->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <div style="font-size:11.5px;font-weight:700;color:var(--text-secondary);margin-bottom:4px;">Direct OLTs</div>
                    <div class="hrms-chip-box">
                        @foreach($olts as $o)
                            <label class="hrms-chip-lbl">
                                <input type="checkbox" name="olts[]" value="{{ $o->id }}" class="ef-olt-cb"> {{ $o->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
                <button type="button" class="hrms-btn gray" onclick="document.getElementById('hrmsEmpModal').classList.remove('open')">Cancel</button>
                <button type="submit" id="hrmsEmpSubmitBtn" class="hrms-btn green"><i class="fas fa-save"></i> Save Employee</button>
            </div>
        </form>
    </div>
</div>

{{-- Employee 360 Dossier Modal --}}
<div id="hrmsDossierModal" class="hrms-modal-bg" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="hrms-modal" style="max-width:760px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h3 style="margin:0;font-size:18px;font-weight:900;">Employee 360&deg; HR Profile</h3>
            <button type="button" class="hrms-btn gray" onclick="document.getElementById('hrmsDossierModal').classList.remove('open')">&times; Close</button>
        </div>
        <div id="hrmsDossierBody" style="font-size:13px;color:var(--text-secondary);">Loading employee profile...</div>
    </div>
</div>

{{-- Payroll Adjustment / Payout Modal (Valid Top-Level Form) --}}
<div id="hrmsPayModal" class="hrms-modal-bg" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="hrms-modal" style="max-width:540px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h3 id="hrmsPayModalTitle" style="margin:0;font-size:17px;font-weight:900;">Adjust &amp; Pay Salary</h3>
            <button type="button" class="hrms-btn gray" onclick="document.getElementById('hrmsPayModal').classList.remove('open')">&times; Close</button>
        </div>
        <form id="hrmsPayForm" method="POST" action="">
            @csrf
            <div id="pm_bank_hint" style="font-size:12px;color:var(--accent-blue);margin-bottom:10px;"></div>
            <div class="hrms-form-grid" style="grid-template-columns:1fr 1fr;">
                <div class="hrms-field"><label>Allowances / TA / DA (&#8377;)</label><input type="number" step="0.01" name="allowances" id="pm_allowances" class="hrms-input"></div>
                <div class="hrms-field"><label>Overtime / Bonus (&#8377;)</label><input type="number" step="0.01" name="overtime_bonus" id="pm_bonus" class="hrms-input"></div>
                <div class="hrms-field"><label>Absence / Deductions (&#8377;)</label><input type="number" step="0.01" name="deductions" id="pm_deductions" class="hrms-input"></div>
                <div class="hrms-field"><label>Advance Recovery (&#8377;)</label><input type="number" step="0.01" name="advance_deduction" id="pm_advance" class="hrms-input"></div>
                <div class="hrms-field">
                    <label>Payment Mode</label>
                    <select name="payment_mode" id="pm_mode" class="hrms-select">
                        <option value="bank_transfer">Bank Transfer (NEFT/IMPS)</option>
                        <option value="upi">UPI</option>
                        <option value="cash">Cash</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
                <div class="hrms-field"><label>Transaction Ref #</label><input type="text" name="payment_reference" id="pm_ref" class="hrms-input" placeholder="UTR / Ref # (auto if blank)"></div>
            </div>
            <div class="hrms-field" style="margin-top:10px;"><label>Payroll Remarks</label><input type="text" name="notes" id="pm_notes" class="hrms-input" placeholder="Optional note on slip"></div>
            <label style="display:flex;align-items:center;gap:8px;margin-top:12px;font-size:13px;font-weight:700;cursor:pointer;">
                <input type="checkbox" name="mark_paid" id="pm_mark_paid" value="1" checked> Mark Salary as PAID &amp; Generate Receipt Ref
            </label>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:14px;">
                <button type="button" class="hrms-btn gray" onclick="document.getElementById('hrmsPayModal').classList.remove('open')">Cancel</button>
                <button type="submit" class="hrms-btn green"><i class="fas fa-check-circle"></i> Save Payroll</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@php
    $liveLocUrl = route('hrms.live-locations', array_filter([
        'department' => $department,
        'duty_status' => $dutyFilter,
        'zone_id' => $zoneId,
        'search' => $search,
    ]));
@endphp
<script>
(function () {
    var hrmsDate = @json($date);
    var liveLocUrl = @json($liveLocUrl);
    var empBaseUrl = @json(url('/hrms/employees'));
    var storeUrl = @json(route('hrms.employees.store'));
    var payBaseUrl = @json(url('/hrms/payroll'));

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
            el.innerHTML = '<div style="padding:30px;text-align:center;color:var(--text-muted);">Map tiles unavailable offline — live GPS coordinates and Google Maps links remain active below.</div>';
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
                    radius: 10,
                    fillColor: col,
                    color: '#ffffff',
                    weight: 2.5,
                    fillOpacity: 0.94
                });
                marker.bindPopup(
                    '<div style="min-width:205px;">' +
                    '<strong>' + e.name + '</strong> (' + e.duty_status.replace('_', ' ').toUpperCase() + ')<br>' +
                    '<small>' + (e.department || 'Field Ops') + (e.zones && e.zones.length ? ' &bull; ' + e.zones.join(', ') : '') + '<br>' + e.last_seen_human + '</small><br>' +
                    '<code style="font-size:11px;">' + Number(e.latitude).toFixed(6) + ', ' + Number(e.longitude).toFixed(6) + '</code>' +
                    (e.accuracy_m ? (' (&plusmn;' + Number(e.accuracy_m).toFixed(1) + 'm)') : '') + '<br>' +
                    '<a href="' + e.google_maps_url + '" target="_blank">Open Google Maps</a> &bull; ' +
                    '<a href="#" onclick="loadEmployeeTrail(' + e.id + ');return false;">Trace Trail</a></div>'
                );
                marker.addTo(window.__hrmsMarkersLayer);
                pts.push([e.latitude, e.longitude]);
            });
            if (fitBounds && pts.length > 0) {
                window.__hrmsMap.fitBounds(pts, { padding: [45, 45], maxZoom: 15 });
            }
        } catch (_) {}
    };

    window.loadEmployeeTrail = async function (userId) {
        try {
            var url = empBaseUrl + '/' + userId + '/route?date=' + encodeURIComponent(hrmsDate);
            var res = await fetch(url);
            var json = await res.json();
            var pts = json.points || [];
            var timeline = document.getElementById('trailTimeline');
            var pill = document.getElementById('trailDistancePill');
            var attBar = document.getElementById('trailAttendanceBar');
            if (pill) {
                pill.textContent = json.employee.name + ' • ' + pts.length + ' pts • ' + json.distance_km + ' km';
            }
            if (attBar) {
                var a = json.attendance;
                attBar.innerHTML = a
                    ? 'Attendance: <strong>' + (a.status || '').toUpperCase() + '</strong> &bull; Check-In: <strong>' + (a.check_in_at || '—') + '</strong> &bull; Check-Out: <strong>' + (a.check_out_at || 'Active') + '</strong>'
                    : 'No attendance punch logged on ' + hrmsDate + '.';
            }
            if (timeline) {
                if (!pts.length) {
                    timeline.innerHTML = '<div style="padding:16px;text-align:center;color:var(--text-secondary);">No GPS waypoints recorded on ' + hrmsDate + '.</div>';
                } else {
                    timeline.innerHTML = pts.map(function (p, idx) {
                        var badge = idx === 0 ? 'START' : (idx === pts.length - 1 ? 'LATEST' : p.event_type.replace('_', ' ').toUpperCase());
                        return (
                            '<div style="padding:9px 11px;border-radius:10px;border:1px solid var(--border-color);background:var(--surface-subtle);display:flex;justify-content:space-between;gap:8px;align-items:center;">' +
                            '<div><div style="font-weight:700;font-size:12.5px;"><span class="hrms-pill info">' + badge + '</span> ' + (p.time || '') + '</div>' +
                            '<div style="font-family:monospace;font-size:11.5px;color:var(--accent-blue);margin-top:3px;">' + Number(p.latitude).toFixed(6) + ', ' + Number(p.longitude).toFixed(6) + (p.accuracy_m ? (' (&plusmn;' + Number(p.accuracy_m).toFixed(1) + 'm)') : '') + '</div>' +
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
                    L.polyline(coords, { color: '#a855f7', weight: 4, opacity: 0.9 }).addTo(window.__hrmsTrailLayer);
                    L.circleMarker(coords[0], { radius: 8, fillColor: '#22c55e', color: '#fff', weight: 2, fillOpacity: 1 })
                        .bindPopup('Start Point: ' + (pts[0].time || '')).addTo(window.__hrmsTrailLayer);
                    if (coords.length > 1) {
                        L.circleMarker(coords[coords.length - 1], { radius: 8, fillColor: '#ef4444', color: '#fff', weight: 2, fillOpacity: 1 })
                            .bindPopup('Latest Point: ' + (pts[pts.length - 1].time || '')).addTo(window.__hrmsTrailLayer);
                    }
                    window.__hrmsMap.fitBounds(coords, { padding: [45, 45], maxZoom: 16 });
                }
            }
        } catch (_) {}
    };

    window.__hrmsOpenAddModal = function () {
        var form = document.getElementById('hrmsEmpForm');
        form.action = storeUrl;
        form.reset();
        document.getElementById('hrmsEmpModalTitle').textContent = 'Add New Employee';
        document.getElementById('hrmsEmpSubmitBtn').innerHTML = '<i class="fas fa-user-plus"></i> Create Employee';
        document.getElementById('ef_password').required = true;
        document.getElementById('ef_pass_lbl').textContent = 'Password *';
        document.getElementById('ef_department').value = 'Field Ops';
        document.getElementById('ef_shift_start').value = '09:30';
        document.getElementById('ef_shift_end').value = '18:30';
        document.getElementById('ef_casual_leave_quota').value = 12;
        document.getElementById('ef_sick_leave_quota').value = 8;
        document.getElementById('ef_is_active').value = '1';
        document.querySelectorAll('.ef-zone-cb, .ef-olt-cb').forEach(function (c) { c.checked = false; });
        document.getElementById('hrmsEmpModal').classList.add('open');
    };

    window.__hrmsOpenEditModal = function (btn) {
        var emp = JSON.parse(btn.getAttribute('data-emp'));
        var form = document.getElementById('hrmsEmpForm');
        form.action = empBaseUrl + '/' + emp.id;
        document.getElementById('hrmsEmpModalTitle').textContent = 'Edit HR Profile: ' + (emp.full_name || emp.username);
        document.getElementById('hrmsEmpSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Save HR Updates';
        document.getElementById('ef_password').required = false;
        document.getElementById('ef_password').value = '';
        document.getElementById('ef_pass_lbl').textContent = 'New Password (blank keeps current)';
        var map = {
            full_name: 'ef_full_name', username: 'ef_username', employee_code: 'ef_employee_code',
            phone: 'ef_phone', email: 'ef_email', role: 'ef_role', department: 'ef_department',
            designation: 'ef_designation', employment_type: 'ef_employment_type',
            joining_date: 'ef_joining_date', base_salary: 'ef_base_salary',
            shift_start: 'ef_shift_start', shift_end: 'ef_shift_end', duty_status: 'ef_duty_status',
            emergency_contact: 'ef_emergency_contact', blood_group: 'ef_blood_group',
            id_proof_number: 'ef_id_proof_number', bank_name: 'ef_bank_name',
            bank_account: 'ef_bank_account', ifsc_code: 'ef_ifsc_code', upi_id: 'ef_upi_id',
            casual_leave_quota: 'ef_casual_leave_quota', sick_leave_quota: 'ef_sick_leave_quota',
            address: 'ef_address'
        };
        Object.keys(map).forEach(function (k) {
            var el = document.getElementById(map[k]);
            if (el) el.value = (emp[k] !== null && emp[k] !== undefined) ? emp[k] : '';
        });
        document.getElementById('ef_is_active').value = emp.is_active ? '1' : '0';
        var zSet = new Set((emp.zone_ids || []).map(Number));
        var oSet = new Set((emp.olt_ids || []).map(Number));
        document.querySelectorAll('.ef-zone-cb').forEach(function (c) { c.checked = zSet.has(Number(c.value)); });
        document.querySelectorAll('.ef-olt-cb').forEach(function (c) { c.checked = oSet.has(Number(c.value)); });
        document.getElementById('hrmsEmpModal').classList.add('open');
    };

    window.__hrmsOpenDossier = async function (empId) {
        var modal = document.getElementById('hrmsDossierModal');
        var body = document.getElementById('hrmsDossierBody');
        body.innerHTML = 'Loading employee 360&deg; dossier...';
        modal.classList.add('open');
        try {
            var res = await fetch(empBaseUrl + '/' + empId + '/profile');
            var j = await res.json();
            var e = j.employee;
            var html = '' +
                '<div style="display:flex;gap:14px;align-items:center;padding:12px;border-radius:12px;background:var(--surface-subtle);border:1px solid var(--border-color);margin-bottom:14px;">' +
                (e.profile_photo_url ? '<img src="' + e.profile_photo_url + '" class="hrms-avatar" style="width:58px;height:58px;">' : '<span class="hrms-avatar" style="width:58px;height:58px;font-size:18px;">' + (e.full_name || 'U').slice(0,2).toUpperCase() + '</span>') +
                '<div style="flex:1;"><div style="font-size:17px;font-weight:900;color:var(--text-primary);">' + e.full_name + '</div>' +
                '<div>' + (e.employee_code || 'No Code') + ' &bull; ' + (e.designation || e.role) + ' (' + (e.department || 'Field Ops') + ')</div>' +
                '<div style="font-size:12px;color:var(--accent-blue);">Shift: ' + e.shift_start + '&ndash;' + e.shift_end + ' &bull; Zones: ' + (e.zones.map(function(z){return z.name;}).join(', ') || 'None') + '</div></div>' +
                '<span class="hrms-pill ' + (e.duty_status === 'on_duty' ? 'on' : 'off') + '">' + e.duty_status.replace('_', ' ').toUpperCase() + '</span></div>' +
                '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">' +
                '<div class="hrms-card" style="margin:0;padding:12px;"><strong>Contact &amp; Personal</strong><br>' +
                'Phone: ' + (e.phone || '—') + '<br>Email: ' + (e.email || '—') + '<br>Emergency: ' + (e.emergency_contact || '—') + '<br>Blood: ' + (e.blood_group || '—') + '<br>ID #: ' + (e.id_proof_number || '—') + '<br>Address: ' + (e.address || '—') + '</div>' +
                '<div class="hrms-card" style="margin:0;padding:12px;"><strong>Salary, Bank &amp; Leave Quota</strong><br>' +
                'Base Salary: &#8377;' + Number(e.base_salary || 0).toFixed(0) + '/mo<br>Bank: ' + (e.bank_name || '—') + ' (' + (e.ifsc_code || '') + ')<br>A/C: ' + (e.bank_account || '—') + '<br>UPI: ' + (e.upi_id || '—') + '<br>' +
                'CL Left: ' + Math.max(0, e.casual_leave_quota - e.casual_used) + '/' + e.casual_leave_quota + ' &bull; SL Left: ' + Math.max(0, e.sick_leave_quota - e.sick_used) + '/' + e.sick_leave_quota + '</div></div>';
            if ((j.recent_payrolls || []).length) {
                html += '<strong>Recent Salary Slips</strong><div style="display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 12px;">' +
                    j.recent_payrolls.map(function (p) {
                        return '<a href="' + p.slip_url + '" target="_blank" class="hrms-btn primary" style="padding:5px 10px;">' + p.pay_month + ' &bull; &#8377;' + Number(p.net_salary).toFixed(0) + ' (' + p.status.toUpperCase() + ')</a>';
                    }).join('') + '</div>';
            }
            if ((j.recent_attendance || []).length) {
                html += '<strong>Recent Attendance</strong><div style="max-height:150px;overflow-y:auto;margin-top:6px;">' +
                    j.recent_attendance.map(function (a) {
                        return '<div style="padding:5px 0;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;"><span>' + a.work_date + ' &bull; ' + (a.status || '').toUpperCase() + '</span><span>In: ' + (a.check_in || '—') + ' | Out: ' + (a.check_out || '—') + '</span></div>';
                    }).join('') + '</div>';
            }
            body.innerHTML = html;
        } catch (err) {
            body.innerHTML = '<div style="color:var(--accent-red);">Failed to load profile.</div>';
        }
    };

    window.__hrmsOpenPayModal = function (btn) {
        var pr = JSON.parse(btn.getAttribute('data-pr'));
        var form = document.getElementById('hrmsPayForm');
        form.action = payBaseUrl + '/' + pr.id + '/pay';
        document.getElementById('hrmsPayModalTitle').textContent = 'Payroll: ' + pr.employee_name + ' (' + pr.pay_month + ')';
        document.getElementById('pm_bank_hint').textContent = 'Base Salary: ₹' + Number(pr.base_salary).toFixed(2) + (pr.upi_id ? (' • UPI: ' + pr.upi_id) : (pr.bank_info ? (' • ' + pr.bank_info) : ''));
        document.getElementById('pm_allowances').value = pr.allowances;
        document.getElementById('pm_bonus').value = pr.overtime_bonus;
        document.getElementById('pm_deductions').value = pr.deductions;
        document.getElementById('pm_advance').value = pr.advance_deduction;
        document.getElementById('pm_mode').value = pr.payment_mode || 'bank_transfer';
        document.getElementById('pm_ref').value = pr.payment_reference || '';
        document.getElementById('pm_notes').value = pr.notes || '';
        document.getElementById('pm_mark_paid').checked = true;
        document.getElementById('hrmsPayModal').classList.add('open');
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHrmsMap);
    } else {
        initHrmsMap();
    }
})();
</script>
@endsection
