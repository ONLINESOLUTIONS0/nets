@extends('layouts.app')
@section('content')
<style>
    .acs-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 20px;
    }
    .acs-status-strip {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding: 14px 18px;
        margin-bottom: 20px;
        background: var(--card-bg);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
    }
    .acs-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }
    .acs-kpi {
        background: var(--card-bg);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 14px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .acs-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .acs-tabs {
        display: inline-flex;
        gap: 6px;
        padding: 5px;
        background: rgba(15, 23, 42, 0.55);
        border: 1px solid rgba(255, 255, 255, 0.07);
        border-radius: 12px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }
    .acs-tab-btn {
        background: transparent;
        border: none;
        color: #94a3b8;
        padding: 8px 14px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.2s ease;
    }
    .acs-tab-btn.active {
        background: linear-gradient(135deg, #0ea5e9, #6366f1);
        color: #fff;
        box-shadow: 0 4px 12px rgba(14, 165, 233, 0.28);
    }
    .acs-pane { display: none; }
    .acs-pane.active { display: block; }
    .acs-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }
    @media (max-width: 960px) {
        .acs-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 540px) {
        .acs-kpi-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="acs-header">
    <div>
        <h1 style="font-size: 26px; font-weight: 800; color: var(--text-color, #f8fafc); margin: 0; letter-spacing: -0.02em;">
            <i class="fas fa-satellite-dish" style="color: #38bdf8; margin-right: 8px;"></i>TR-069 / GenieACS Control Center
        </h1>
        <p style="color: var(--text-muted, #94a3b8); margin: 4px 0 0; font-size: 13.5px;">Real-time CPE provisioning, live Inform status, task queue, and fault telemetry.</p>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('settings.acs-server') }}" style="padding: 10px 16px; background: rgba(255,255,255,0.06); color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; gap: 7px;">
            <i class="fas fa-cog"></i> Server Config
        </a>
        <form action="{{ route('acs-devices.sync') }}" method="POST" style="margin: 0;">
            @csrf
            <button type="submit" style="background: rgba(56,189,248,0.14); color: #38bdf8; border: 1px solid rgba(56,189,248,0.3); padding: 10px 18px; border-radius: 10px; cursor: pointer; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 7px;">
                <i class="fas fa-sync-alt"></i> Sync from GenieACS
            </button>
        </form>
        <a href="{{ route('acs-devices.create') }}" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white; padding: 10px 18px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 7px; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);">
            <i class="fas fa-plus"></i> Add CPE
        </a>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.12); border-left: 4px solid #22c55e; padding: 14px 18px; border-radius: 10px; color: #4ade80; margin-bottom: 18px; font-weight: 600; display: flex; align-items: center; gap: 10px;">
    <i class="fas fa-check-circle"></i> {{ session('success') }}
</div>
@endif
@if(session('error'))
<div style="background: rgba(239, 68, 68, 0.12); border-left: 4px solid #ef4444; padding: 14px 18px; border-radius: 10px; color: #f87171; margin-bottom: 18px; font-weight: 600; display: flex; align-items: center; gap: 10px;">
    <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
</div>
@endif

<!-- Live GenieACS Server & CWMP Inform Strip -->
<div class="acs-status-strip">
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <span class="acs-pill" style="background: {{ $genie['nbi_ok'] ? 'rgba(34,197,94,0.14)' : 'rgba(239,68,68,0.14)' }}; color: {{ $genie['nbi_ok'] ? '#4ade80' : '#f87171' }};">
            <span style="width:7px;height:7px;border-radius:50%;background:currentColor;"></span>
            NBI {{ $genie['nbi_ok'] ? 'Online (' . $genie['nbi_latency_ms'] . ' ms)' : 'Unreachable' }}
        </span>
        <span class="acs-pill" style="background: {{ $genie['cwmp_up'] ? 'rgba(56,189,248,0.14)' : 'rgba(239,68,68,0.14)' }}; color: {{ $genie['cwmp_up'] ? '#38bdf8' : '#f87171' }};">
            <i class="fas fa-broadcast-tower"></i>
            CWMP :7547 {{ $genie['cwmp_up'] ? 'Listening' : 'Down' }}
        </span>
        @if($genie['error'])
            <span style="font-size: 12px; color: #f87171;">{{ $genie['error'] }}</span>
        @endif
    </div>

    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
        <span style="font-size: 12px; color: #94a3b8; font-weight: 600;">CPE Inform URL:</span>
        <code id="acsInformUrl" style="padding: 5px 10px; background: rgba(0,0,0,0.28); border: 1px solid rgba(255,255,255,0.08); border-radius: 7px; color: #38bdf8; font-size: 12.5px;">{{ $genie['cwmp_url'] }}</code>
        <button type="button" onclick="copyTextValue('acsInformUrl')" style="padding: 5px 10px; background: rgba(56,189,248,0.12); color: #38bdf8; border: 1px solid rgba(56,189,248,0.25); border-radius: 7px; cursor: pointer; font-size: 12px; font-weight: 600;">
            <i class="fas fa-copy"></i> Copy
        </button>
    </div>
</div>

<!-- 4 KPI Overview Cards -->
<div class="acs-kpi-grid">
    <div class="acs-kpi">
        <div>
            <div style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700;">Live in GenieACS</div>
            <div style="font-size: 26px; font-weight: 800; color: #f8fafc; margin-top: 4px;">{{ $genie['live_total'] }}</div>
            <div style="font-size: 12px; color: #4ade80; margin-top: 2px;">{{ $genie['live_online'] }} informing now</div>
        </div>
        <div class="acs-kpi-icon" style="background: rgba(56,189,248,0.14); color: #38bdf8;"><i class="fas fa-server"></i></div>
    </div>

    <div class="acs-kpi">
        <div>
            <div style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700;">Synced CPEs (DB)</div>
            <div style="font-size: 26px; font-weight: 800; color: #4ade80; margin-top: 4px;">{{ $stats['online'] }} <span style="font-size: 14px; color: #64748b;">/ {{ $stats['total'] }}</span></div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">{{ $stats['offline'] }} offline</div>
        </div>
        <div class="acs-kpi-icon" style="background: rgba(34,197,94,0.14); color: #4ade80;"><i class="fas fa-wifi"></i></div>
    </div>

    <div class="acs-kpi">
        <div>
            <div style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700;">Queued ACS Tasks</div>
            <div style="font-size: 26px; font-weight: 800; color: #818cf8; margin-top: 4px;">{{ count($genie['tasks']) }}</div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">Pending on GenieACS</div>
        </div>
        <div class="acs-kpi-icon" style="background: rgba(129,140,248,0.14); color: #818cf8;"><i class="fas fa-tasks"></i></div>
    </div>

    <div class="acs-kpi">
        <div>
            <div style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700;">Active Faults</div>
            <div style="font-size: 26px; font-weight: 800; color: {{ count($genie['faults']) > 0 ? '#f87171' : '#4ade80' }}; margin-top: 4px;">{{ count($genie['faults']) }}</div>
            <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">{{ count($genie['provisions']) }} active provisions</div>
        </div>
        <div class="acs-kpi-icon" style="background: {{ count($genie['faults']) > 0 ? 'rgba(239,68,68,0.14)' : 'rgba(34,197,94,0.14)' }}; color: {{ count($genie['faults']) > 0 ? '#f87171' : '#4ade80' }};"><i class="fas fa-shield-alt"></i></div>
    </div>
</div>

<!-- Navigation Tabs -->
<div class="acs-tabs">
    <button type="button" class="acs-tab-btn active" onclick="switchAcsTab('devices', this)">
        <i class="fas fa-router"></i> CPE Devices ({{ $items->total() }})
    </button>
    <button type="button" class="acs-tab-btn" onclick="switchAcsTab('live', this)">
        <i class="fas fa-bolt"></i> Live Informs ({{ $genie['live_total'] }})
    </button>
    <button type="button" class="acs-tab-btn" onclick="switchAcsTab('tasks', this)">
        <i class="fas fa-tasks"></i> Task Queue ({{ count($genie['tasks']) }})
    </button>
    <button type="button" class="acs-tab-btn" onclick="switchAcsTab('faults', this)">
        <i class="fas fa-exclamation-triangle"></i> Faults ({{ count($genie['faults']) }})
    </button>
    <button type="button" class="acs-tab-btn" onclick="switchAcsTab('provisions', this)">
        <i class="fas fa-code"></i> Presets &amp; Provisions ({{ count($genie['provisions']) }})
    </button>
</div>

<!-- TAB 1: Synced CPE Devices -->
<div id="acs-pane-devices" class="acs-pane active">
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div style="font-size: 15px; font-weight: 700; color: #f1f5f9;">Managed Routers &amp; ONTs</div>
            <form action="{{ route('acs-devices.index') }}" method="GET" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search serial, MAC, IP, customer..." style="padding: 8px 12px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #f8fafc; font-size: 13px; min-width: 220px;">
                <select name="status" style="padding: 8px 12px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #f8fafc; font-size: 13px;">
                    <option value="">All Status</option>
                    <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Online</option>
                    <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>Offline</option>
                </select>
                <button type="submit" style="padding: 8px 14px; background: rgba(99,102,241,0.2); color: #818cf8; border: 1px solid rgba(99,102,241,0.3); border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;">Filter</button>
                @if(request('search') || request('status'))
                    <a href="{{ route('acs-devices.index') }}" style="padding: 8px 12px; color: #94a3b8; font-size: 13px; text-decoration: none;">Reset</a>
                @endif
            </form>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.06); color: #94a3b8; font-size: 11.5px; text-transform: uppercase;">
                        <th style="padding: 14px 20px; text-align: left;">Device</th>
                        <th style="padding: 14px 20px; text-align: left;">Subscriber</th>
                        <th style="padding: 14px 20px; text-align: left;">IP / MAC</th>
                        <th style="padding: 14px 20px; text-align: left;">Status</th>
                        <th style="padding: 14px 20px; text-align: left;">Last Inform</th>
                        <th style="padding: 14px 20px; text-align: right;">Quick Controls</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                    <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.04);">
                        <td style="padding: 14px 20px;">
                            <div style="font-weight: 700; color: #f8fafc; font-size: 14px; font-family: monospace;">{{ $item->serial_number }}</div>
                            <div style="color: #94a3b8; font-size: 12px; margin-top: 2px;">{{ $item->manufacturer ?? 'Unknown' }} · {{ $item->model_name ?? 'CPE' }}</div>
                        </td>
                        <td style="padding: 14px 20px;">
                            @if($item->subscriber)
                                <div style="font-weight: 600; color: #f8fafc; font-size: 13.5px;">{{ $item->subscriber->full_name }}</div>
                                <a href="{{ route('subscribers.view', $item->subscriber->id) }}" style="color: #38bdf8; font-size: 12px; text-decoration: none;">{{ $item->subscriber->username }} ↗</a>
                            @else
                                <span style="color: #64748b; font-size: 13px; font-style: italic;">Unassigned</span>
                            @endif
                        </td>
                        <td style="padding: 14px 20px; font-family: monospace; font-size: 13px;">
                            <div style="color: #f1f5f9;">{{ $item->ip_address ?? 'N/A' }}</div>
                            <div style="color: #94a3b8; font-size: 11.5px;">{{ $item->mac_address ?? 'N/A' }}</div>
                        </td>
                        <td style="padding: 14px 20px;">
                            @if(strtolower($item->status) === 'online')
                                <span class="acs-pill" style="background: rgba(34, 197, 94, 0.15); color: #4ade80;">● Online</span>
                            @elseif(strtolower($item->status) === 'rebooting')
                                <span class="acs-pill" style="background: rgba(234, 179, 8, 0.15); color: #facc15;"><i class="fas fa-sync fa-spin"></i> Rebooting</span>
                            @else
                                <span class="acs-pill" style="background: rgba(239, 68, 68, 0.15); color: #f87171;">● Offline</span>
                            @endif
                        </td>
                        <td style="padding: 14px 20px; color: #cbd5e1; font-size: 13px;">
                            {{ $item->last_inform ? $item->last_inform->diffForHumans() : 'Never' }}
                        </td>
                        <td style="padding: 14px 20px; text-align: right;">
                            <div style="display: inline-flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end;">
                                <a href="{{ route('acs-devices.show', $item) }}" style="padding: 6px 12px; background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25); border-radius: 7px; font-size: 12.5px; font-weight: 600; text-decoration: none;"><i class="fas fa-sliders-h"></i> Manage</a>
                                <form action="{{ route('acs-devices.refresh', $item) }}" method="POST" style="margin:0;">
                                    @csrf
                                    <button type="submit" title="Sync Params" style="padding: 6px 10px; background: rgba(16,185,129,0.12); color: #34d399; border: 1px solid rgba(16,185,129,0.25); border-radius: 7px; cursor: pointer; font-size: 12.5px;"><i class="fas fa-sync"></i></button>
                                </form>
                                <form action="{{ route('acs-devices.reboot', $item) }}" method="POST" style="margin:0;" onsubmit="return confirm('Reboot {{ $item->serial_number }}?');">
                                    @csrf
                                    <button type="submit" title="Reboot CPE" style="padding: 6px 10px; background: rgba(245,158,11,0.12); color: #fbbf24; border: 1px solid rgba(245,158,11,0.25); border-radius: 7px; cursor: pointer; font-size: 12.5px;"><i class="fas fa-power-off"></i></button>
                                </form>
                                <a href="{{ route('acs-devices.edit', $item) }}" style="padding: 6px 10px; background: rgba(148,163,184,0.1); color: #cbd5e1; border: 1px solid rgba(148,163,184,0.2); border-radius: 7px; text-decoration: none; font-size: 12.5px;"><i class="fas fa-pen"></i></a>
                                <form action="{{ route('acs-devices.destroy', $item) }}" method="POST" style="margin:0;" onsubmit="return confirm('Delete {{ $item->serial_number }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" style="padding: 6px 10px; background: rgba(239,68,68,0.1); color: #f87171; border: 1px solid rgba(239,68,68,0.2); border-radius: 7px; cursor: pointer; font-size: 12.5px;"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="padding: 48px 20px; text-align: center; color: #64748b;">
                            <i class="fas fa-satellite-dish" style="font-size: 32px; opacity: 0.4; margin-bottom: 10px; display: block;"></i>
                            No CPEs synced yet. Point a CPE to <code style="color:#38bdf8;">{{ $genie['cwmp_url'] }}</code> and click <strong>Sync from GenieACS</strong>.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div style="padding: 14px 20px; border-top: 1px solid rgba(255,255,255,0.06);">{{ $items->withQueryString()->links() }}</div>
        @endif
    </div>
</div>

<!-- TAB 2: Live GenieACS Devices -->
<div id="acs-pane-live" class="acs-pane">
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); display: flex; justify-content: space-between; align-items: center;">
            <div style="font-size: 15px; font-weight: 700; color: #f1f5f9;">Direct Live GenieACS Registry</div>
            <form action="{{ route('acs-devices.sync') }}" method="POST" style="margin:0;">
                @csrf
                <button type="submit" style="padding: 7px 14px; background: rgba(56,189,248,0.14); color: #38bdf8; border: 1px solid rgba(56,189,248,0.3); border-radius: 8px; cursor: pointer; font-size: 12.5px; font-weight: 600;">Import All to NetMon Pro</button>
            </form>
        </div>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.06); color: #94a3b8; font-size: 11.5px; text-transform: uppercase;">
                        <th style="padding: 12px 20px; text-align: left;">GenieACS ID</th>
                        <th style="padding: 12px 20px; text-align: left;">Serial</th>
                        <th style="padding: 12px 20px; text-align: left;">Vendor / Model</th>
                        <th style="padding: 12px 20px; text-align: left;">Last Inform</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($genie['live_devices'] as $ld)
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                        <td style="padding: 12px 20px; font-family: monospace; font-size: 12.5px; color: #94a3b8;">{{ $ld['id'] }}</td>
                        <td style="padding: 12px 20px; font-family: monospace; font-weight: 700; color: #f8fafc;">{{ $ld['serial'] }}</td>
                        <td style="padding: 12px 20px; color: #cbd5e1;">{{ $ld['manufacturer'] }} · {{ $ld['model'] }}</td>
                        <td style="padding: 12px 20px; color: {{ $ld['online'] ? '#4ade80' : '#94a3b8' }};">{{ $ld['last_inform'] ? \Carbon\Carbon::parse($ld['last_inform'])->diffForHumans() : 'Never' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="padding: 40px; text-align: center; color: #64748b;">No live CPEs currently registered on GenieACS.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- TAB 3: Task Queue -->
<div id="acs-pane-tasks" class="acs-pane">
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); font-size: 15px; font-weight: 700; color: #f1f5f9;">Queued GenieACS Tasks</div>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.06); color: #94a3b8; font-size: 11.5px; text-transform: uppercase;">
                        <th style="padding: 12px 20px; text-align: left;">Device</th>
                        <th style="padding: 12px 20px; text-align: left;">Task</th>
                        <th style="padding: 12px 20px; text-align: left;">Queued At</th>
                        <th style="padding: 12px 20px; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($genie['tasks'] as $t)
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                        <td style="padding: 12px 20px; font-family: monospace; color: #f8fafc;">{{ $t['device'] ?? '-' }}</td>
                        <td style="padding: 12px 20px;"><span class="acs-pill" style="background:rgba(129,140,248,0.14);color:#818cf8;">{{ $t['name'] ?? 'task' }}</span></td>
                        <td style="padding: 12px 20px; color: #94a3b8; font-size: 13px;">{{ isset($t['timestamp']) ? \Carbon\Carbon::parse($t['timestamp'])->diffForHumans() : '-' }}</td>
                        <td style="padding: 12px 20px; text-align: right;">
                            @if(!empty($t['_id']))
                            <form action="{{ route('acs-devices.genie.tasks.destroy', $t['_id']) }}" method="POST" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" style="padding: 5px 10px; background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; cursor: pointer; font-size: 12px;">Cancel</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="padding: 40px; text-align: center; color: #64748b;">Task queue is empty.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- TAB 4: Faults -->
<div id="acs-pane-faults" class="acs-pane">
    <div class="glass-card" style="background: var(--card-bg); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); font-size: 15px; font-weight: 700; color: #f1f5f9;">GenieACS Fault Log</div>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.06); color: #94a3b8; font-size: 11.5px; text-transform: uppercase;">
                        <th style="padding: 12px 20px; text-align: left;">Device</th>
                        <th style="padding: 12px 20px; text-align: left;">Fault Code / Message</th>
                        <th style="padding: 12px 20px; text-align: left;">Retries</th>
                        <th style="padding: 12px 20px; text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($genie['faults'] as $f)
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                        <td style="padding: 12px 20px; font-family: monospace; color: #f8fafc;">{{ $f['device'] ?? '-' }}</td>
                        <td style="padding: 12px 20px; color: #f87171; font-size: 13px;">
                            <strong>{{ $f['code'] ?? 'Fault' }}</strong> — {{ $f['message'] ?? data_get($f, 'detail.faultString', '') }}
                        </td>
                        <td style="padding: 12px 20px; color: #94a3b8;">{{ $f['retries'] ?? 0 }}</td>
                        <td style="padding: 12px 20px; text-align: right;">
                            @if(!empty($f['_id']))
                            <form action="{{ route('acs-devices.genie.faults.destroy', $f['_id']) }}" method="POST" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" style="padding: 5px 10px; background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; cursor: pointer; font-size: 12px;">Clear</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="padding: 40px; text-align: center; color: #4ade80;">No active TR-069 faults.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- TAB 5: Presets & Provisions -->
<div id="acs-pane-provisions" class="acs-pane">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">
        <div class="glass-card" style="background: var(--card-bg); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 18px;">
            <h3 style="margin: 0 0 12px; font-size: 15px; color: #f8fafc;">Active Presets</h3>
            @forelse($genie['presets'] as $p)
                <div style="padding: 10px 12px; border-radius: 10px; background: rgba(15,23,42,0.5); border: 1px solid rgba(255,255,255,0.05); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-weight: 700; color: #38bdf8; font-size: 13.5px;">{{ $p['_id'] ?? '-' }}</div>
                        <div style="font-size: 12px; color: #94a3b8;">Channel: {{ $p['channel'] ?? 'default' }} · Weight: {{ $p['weight'] ?? 0 }}</div>
                    </div>
                    <span class="acs-pill" style="background:rgba(34,197,94,0.14);color:#4ade80;">Active</span>
                </div>
            @empty
                <div style="color: #64748b; font-size: 13px;">No presets fetched.</div>
            @endforelse
        </div>

        <div class="glass-card" style="background: var(--card-bg); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 18px;">
            <h3 style="margin: 0 0 12px; font-size: 15px; color: #f8fafc;">Provisions</h3>
            @forelse($genie['provisions'] as $pr)
                @php
                    $pid = $pr['_id'] ?? '-';
                    $isSafe = in_array($pid, ['default', 'inform', 'bootstrap'], true);
                @endphp
                <div style="padding: 10px 12px; border-radius: 10px; background: rgba(15,23,42,0.5); border: 1px solid rgba(255,255,255,0.05); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                    <div style="font-weight: 700; color: {{ $isSafe ? '#f8fafc' : '#f87171' }}; font-size: 13.5px;">{{ $pid }}</div>
                    <span class="acs-pill" style="background:{{ $isSafe ? 'rgba(56,189,248,0.14)' : 'rgba(239,68,68,0.16)' }};color:{{ $isSafe ? '#38bdf8' : '#f87171' }};">
                        {{ $isSafe ? 'Verified' : 'Unknown' }}
                    </span>
                </div>
            @empty
                <div style="color: #64748b; font-size: 13px;">No provisions fetched.</div>
            @endforelse
        </div>
    </div>
</div>

<script>
function switchAcsTab(tab, btn) {
    document.querySelectorAll('.acs-tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.acs-pane').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    const pane = document.getElementById('acs-pane-' + tab);
    if (pane) pane.classList.add('active');
}
function copyTextValue(elId) {
    const el = document.getElementById(elId);
    if (!el) return;
    navigator.clipboard.writeText(el.innerText.trim()).then(() => {
        if (typeof toast === 'function') toast('Copied: ' + el.innerText.trim());
    });
}
</script>
@endsection
