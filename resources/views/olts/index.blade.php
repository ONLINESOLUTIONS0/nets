@extends('layouts.app')

@section('title', 'SmartOLT Fleet Dashboard')

@section('olt_header_actions')
    <a href="{{ route('olts.index', ['probe' => 1]) }}" class="solt-btn gr" title="Quick TCP reachability check"><i class="fas fa-heartbeat"></i> Check Reachability</a>
    <a href="{{ route('olts.create') }}" class="solt-btn primary"><i class="fas fa-plus-circle"></i> Add New OLT</a>
@endsection

@section('content')
@include('olts.partials.nav')

<div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:18px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:24px;font-weight:800;color:var(--text-primary);margin:0;">SmartOLT NOC Overview</h1>
        <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Fleet-wide optical health, unconfigured discovery queue, and GPON chassis management</p>
    </div>
</div>

<!-- SmartOLT Fleet KPI Strip -->
<div class="solt-kpi-grid">
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">OLT Chassis</div>
        <div class="solt-kpi-val" style="color:var(--accent-blue);">{{ $onlineOltsCount }} <span style="font-size:14px;color:var(--text-secondary);font-weight:600;">/ {{ $items->total() }} Online</span></div>
    </div>
    <a href="{{ route('olts.unconfigured') }}" class="solt-kpi" style="text-decoration:none;border-color:{{ $totalPendingOnus > 0 ? 'rgba(251,191,36,.4)' : 'var(--border-color)' }};">
        <div class="solt-kpi-lbl">Waiting Authorization</div>
        <div class="solt-kpi-val" style="color:var(--accent-amber);">{{ $totalPendingOnus }}</div>
    </a>
    <a href="{{ route('olts.configured', ['oper_status' => 'online']) }}" class="solt-kpi" style="text-decoration:none;">
        <div class="solt-kpi-lbl">Online ONUs</div>
        <div class="solt-kpi-val" style="color:var(--accent-green);">{{ $onlineOnusCount }} <span style="font-size:14px;color:var(--text-secondary);font-weight:600;">/ {{ $totalFleetOnus }}</span></div>
    </a>
    <a href="{{ route('olts.configured', ['oper_status' => 'los']) }}" class="solt-kpi" style="text-decoration:none;">
        <div class="solt-kpi-lbl">LOS Alarms</div>
        <div class="solt-kpi-val" style="color:var(--accent-red);">{{ $losOnusCount }}</div>
    </a>
    <a href="{{ route('olts.configured', ['oper_status' => 'power_fail']) }}" class="solt-kpi" style="text-decoration:none;">
        <div class="solt-kpi-lbl">Power Fail / Gasp</div>
        <div class="solt-kpi-val" style="color:var(--accent-amber);">{{ $powerFailOnusCount }}</div>
    </a>
    <a href="{{ route('olts.diagnostics') }}" class="solt-kpi" style="text-decoration:none;">
        <div class="solt-kpi-lbl">Low Rx Alerts</div>
        <div class="solt-kpi-val" style="color:#f59e0b;">{{ $lowSignalCount }}</div>
    </a>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">PON Interfaces</div>
        <div class="solt-kpi-val" style="color:var(--accent-purple);">{{ $totalPonPorts }}</div>
    </div>
</div>

@if($probableCuts->isNotEmpty() || $fatOutages->isNotEmpty() || $degradedFats->isNotEmpty())
<div class="solt-card-pad" style="margin-bottom:20px;border-color:rgba(239,68,68,.4);background:rgba(239,68,68,.07);">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
        <div style="font-weight:700;color:var(--accent-red);font-size:14px;"><i class="fas fa-cut" style="margin-right:7px;"></i>Airtel ODN Outages &amp; Fiber Health Alerts ({{ $probableCuts->count() }} PON • {{ $fatOutages->count() }} FAT • {{ $degradedFats->count() }} High-Loss)</div>
        <a href="{{ route('olts.diagnostics') }}" class="solt-btn rd" style="padding:5px 10px;">Inspect Fault Isolation</a>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        @foreach($probableCuts as $cut)
            <a href="{{ route('olts.configured', ['olt_id' => $cut['olt_id'], 'q' => $cut['pon_port']]) }}" style="text-decoration:none;padding:8px 12px;border-radius:8px;background:var(--card-bg);border:1px solid rgba(239,68,68,.35);color:var(--text-primary);font-size:12.5px;">
                <span class="solt-pill r" style="padding:1px 6px;font-size:10px;">F1 PON</span> <strong>{{ $cut['olt_name'] }}</strong> &bull; <span style="font-family:monospace;color:var(--accent-blue);">{{ $cut['pon_port'] }}</span> — <span style="color:var(--accent-red);font-weight:700;">{{ $cut['count'] }} ONUs down</span> ({{ $cut['reason'] }})
            </a>
        @endforeach
        @foreach($fatOutages as $fo)
            <a href="{{ route('olts.configured', ['odb_id' => $fo['odb']->id]) }}" style="text-decoration:none;padding:8px 12px;border-radius:8px;background:var(--card-bg);border:1px solid rgba(192,132,252,.45);color:var(--text-primary);font-size:12.5px;">
                <span class="solt-pill p" style="padding:1px 6px;font-size:10px;">F2 FAT</span> <strong>{{ $fo['odb']->fat_name ?: $fo['odb']->name }}</strong>{{ $fo['primary_name'] ? ' (' . $fo['primary_name'] . ($fo['primary_port'] ? ' #' . $fo['primary_port'] : '') . ')' : '' }} — <span style="color:var(--accent-red);font-weight:700;">{{ $fo['count'] }}/{{ $fo['total'] }} down</span>
            </a>
        @endforeach
        @foreach($degradedFats as $df)
            <a href="{{ route('olts.configured', ['odb_id' => $df['odb']->id]) }}" style="text-decoration:none;padding:8px 12px;border-radius:8px;background:var(--card-bg);border:1px solid rgba(245,158,11,.45);color:var(--text-primary);font-size:12.5px;">
                <span class="solt-pill y" style="padding:1px 6px;font-size:10px;">HIGH LOSS</span> <strong>{{ $df['odb']->fat_name ?: $df['odb']->name }}</strong> — Avg {{ $df['budget']['actual_avg_rx_dbm'] }} dBm ({{ $df['budget']['excess_loss_db'] }} dB worse)
            </a>
        @endforeach
    </div>
</div>
@endif

<!-- Registered OLTs Table -->
<div class="solt-card">
    <div style="padding:15px 18px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <h3 style="margin:0;font-size:15px;font-weight:700;color:var(--text-primary);"><i class="fas fa-server" style="color:var(--accent-blue);margin-right:8px;"></i>Registered OLT Fleet</h3>
        <span class="solt-pill b">{{ $items->total() }} OLT Units</span>
    </div>

    <div style="overflow-x:auto;">
        <table class="solt-table">
            <thead>
                <tr>
                    <th>OLT & Model</th>
                    <th>IP / Protocol</th>
                    <th>System Health</th>
                    <th>ONU Status Breakdown</th>
                    <th>Reachability / Last Poll</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                @php $isOnline = strtolower((string) $item->status) === 'online'; @endphp
                <tr>
                    <td>
                        <a href="{{ route('olts.show', $item->id) }}" style="font-weight:700;color:var(--text-primary);text-decoration:none;font-size:14px;">{{ $item->name }}</a>
                        <div style="font-size:11.5px;color:var(--text-secondary);margin-top:2px;">{{ $item->vendor }} {{ $item->hardware_model ?? 'GPON Chassis' }} • {{ $item->pon_ports_count }} / {{ $item->pon_port_capacity ?: 16 }} PON Ports</div>
                        <div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:4px;">
                            @if($item->zone)
                                <span class="solt-pill b" style="font-size:10px;padding:1px 7px;">{{ $item->zone->district_label }}{{ $item->zone->name !== $item->zone->district_label ? ' • ' . $item->zone->name : '' }}</span>
                            @endif
                            @foreach($item->engineers as $eng)
                                <span class="solt-pill p" style="font-size:10px;padding:1px 7px;"><i class="fas fa-user-cog" style="margin-right:3px;"></i>{{ $eng->full_name ?: $eng->username }}</span>
                            @endforeach
                        </div>
                    </td>
                    <td>
                        <div style="font-family:monospace;font-weight:700;color:var(--accent-blue);">{{ $item->ip_address }}</div>
                        <div style="font-size:11.5px;color:var(--text-secondary);margin-top:2px;">SSH:{{ $item->port ?? 22 }} / Telnet:{{ $item->telnet_port ?? 23 }} ({{ strtoupper($item->protocol ?? 'auto') }})</div>
                    </td>
                    <td>
                        <div style="font-size:12px;font-family:monospace;">
                            CPU: <strong>{{ $item->cpu_usage ?? '—' }}</strong> • Temp: <strong>{{ $item->temperature ?? '—' }}</strong>
                        </div>
                        <div style="font-size:11px;color:var(--text-secondary);margin-top:2px;">{{ $item->sw_version ?: ($item->uptime ?: 'Not polled yet') }}</div>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <span class="solt-pill g">{{ $item->online_onus_count }} Online</span>
                            @if($item->los_onus_count > 0)<span class="solt-pill r">{{ $item->los_onus_count }} LOS</span>@endif
                            @if($item->power_fail_count > 0)<span class="solt-pill y">{{ $item->power_fail_count }} Gasp</span>@endif
                            @if($item->pending_onus_count > 0)<span class="solt-pill y">+{{ $item->pending_onus_count }} Pending</span>@endif
                        </div>
                    </td>
                    <td>
                        @if($isOnline)
                            <span class="solt-pill g"><span class="solt-dot g"></span>ONLINE</span>
                        @else
                            <span class="solt-pill r"><span class="solt-dot r"></span>OFFLINE</span>
                        @endif
                        <div style="font-size:11px;color:var(--text-secondary);margin-top:4px;">
                            @if(isset($item->ping_latency))
                                {{ $item->ping_latency }} ms •
                            @endif
                            {{ $item->last_polled_at ? $item->last_polled_at->diffForHumans() : 'Never polled' }}
                        </div>
                        @if($item->last_poll_status === 'unreachable' && $item->last_poll_error)
                            <div style="font-size:10.5px;color:var(--accent-red);max-width:210px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $item->last_poll_error }}">{{ $item->last_poll_error }}</div>
                        @endif
                    </td>
                    <td style="text-align:right;">
                        <div style="display:flex;gap:6px;justify-content:flex-end;align-items:center;flex-wrap:nowrap;">
                            <form action="{{ route('olts.sync', $item->id) }}" method="POST" style="display:inline;">
                                @csrf
                                <button type="submit" class="solt-btn bl" title="Sync full OLT state"><i class="fas fa-sync-alt"></i> Sync</button>
                            </form>
                            <a href="{{ route('olts.show', $item->id) }}" class="solt-btn gn"><i class="fas fa-sliders-h"></i> Manage</a>
                            <a href="{{ route('olts.edit', $item->id) }}" class="solt-btn gr" title="Edit OLT"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('olts.destroy', $item->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this OLT and all its ports/ONUs?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="solt-btn rd" title="Delete OLT"><i class="fas fa-trash-alt"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding:40px;text-align:center;color:var(--text-secondary);">
                        <i class="fas fa-sitemap" style="font-size:34px;opacity:.45;margin-bottom:10px;display:block;"></i>
                        No OLTs registered yet. Click <strong>Add New OLT</strong> to start managing your GPON fleet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
