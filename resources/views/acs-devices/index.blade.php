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
            margin-bottom: 18px;
            background: var(--card-bg);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
        }

        .acs-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 16px;
        }

        .acs-analytics-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 20px;
        }

        .acs-kpi,
        .acs-analytic-card {
            background: var(--card-bg);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 14px;
            padding: 16px 18px;
        }

        .acs-kpi {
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

        .acs-pane {
            display: none;
        }

        .acs-pane.active {
            display: block;
        }

        .acs-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .acs-bulk-bar {
            display: none;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding: 10px 18px;
            background: rgba(14, 165, 233, 0.12);
            border-bottom: 1px solid rgba(56, 189, 248, 0.25);
        }

        .acs-bulk-bar.visible {
            display: flex;
        }

        .acs-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.72);
            backdrop-filter: blur(4px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .acs-modal-backdrop.open {
            display: flex;
        }

        @media (max-width: 1024px) {
            .acs-kpi-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .acs-analytics-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 540px) {
            .acs-kpi-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    @php
        $analytics = $genie['analytics'] ?? [
            'wan_connected' => 0,
            'wan_disconnected' => 0,
            'pppoe_configured' => 0,
            'optical_optimal' => 0,
            'optical_warning' => 0,
            'optical_critical' => 0,
            'optical_unknown' => 0,
            'vendors' => [],
        ];
        $virtualParams = $genie['virtual_parameters'] ?? [];
    @endphp

    <div class="acs-header">
        <div>
            <h1
                style="font-size: 26px; font-weight: 800; color: var(--text-color, #f8fafc); margin: 0; letter-spacing: -0.02em;">
                <i class="fas fa-satellite-dish" style="color: #38bdf8; margin-right: 8px;"></i>TR-069 / GenieACS Control
                Center
            </h1>
            <p style="color: var(--text-muted, #94a3b8); margin: 4px 0 0; font-size: 13.5px;">Real-time CPE provisioning,
                optical RX diagnostics, auto subscriber linking, and task queue.</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            @if(!empty($genie['ui_url']))
                <a href="{{ $genie['ui_url'] }}" target="_blank" rel="noopener"
                    style="padding: 9px 14px; background: rgba(14,165,233,0.12); color: #38bdf8; border: 1px solid rgba(14,165,233,0.28); border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-external-link-alt"></i> GenieACS UI
                </a>
            @endif
            <a href="{{ route('settings.acs-server') }}"
                style="padding: 9px 14px; background: rgba(255,255,255,0.06); color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fas fa-cog"></i> Config
            </a>
            <form action="{{ route('acs-devices.auto-link') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit"
                    style="background: rgba(168,85,247,0.14); color: #c084fc; border: 1px solid rgba(168,85,247,0.3); padding: 9px 14px; border-radius: 10px; cursor: pointer; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-link"></i> Auto-Link Customers
                </button>
            </form>
            <form action="{{ route('acs-devices.sync') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit"
                    style="background: rgba(56,189,248,0.16); color: #38bdf8; border: 1px solid rgba(56,189,248,0.32); padding: 9px 15px; border-radius: 10px; cursor: pointer; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-sync-alt"></i> Sync from GenieACS
                </button>
            </form>
            <a href="{{ route('acs-devices.create') }}"
                style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white; padding: 9px 16px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);">
                <i class="fas fa-plus"></i> Add CPE
            </a>
        </div>
    </div>

    @if(session('success'))
        <div
            style="background: rgba(34, 197, 94, 0.12); border-left: 4px solid #22c55e; padding: 14px 18px; border-radius: 10px; color: #4ade80; margin-bottom: 16px; font-weight: 600; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div
            style="background: rgba(239, 68, 68, 0.12); border-left: 4px solid #ef4444; padding: 14px 18px; border-radius: 10px; color: #f87171; margin-bottom: 16px; font-weight: 600; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
        </div>
    @endif

    <!-- Live GenieACS Server & CWMP Inform Strip -->
    <div class="acs-status-strip">
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <span class="acs-pill"
                style="background: {{ $genie['nbi_ok'] ? 'rgba(34,197,94,0.14)' : 'rgba(239,68,68,0.14)' }}; color: {{ $genie['nbi_ok'] ? '#4ade80' : '#f87171' }};">
                <span style="width:7px;height:7px;border-radius:50%;background:currentColor;"></span>
                NBI {{ $genie['nbi_ok'] ? 'Online (' . $genie['nbi_latency_ms'] . ' ms)' : 'Unreachable' }}
            </span>
            <span class="acs-pill"
                style="background: {{ $genie['cwmp_up'] ? 'rgba(56,189,248,0.14)' : 'rgba(239,68,68,0.14)' }}; color: {{ $genie['cwmp_up'] ? '#38bdf8' : '#f87171' }};">
                <i class="fas fa-broadcast-tower"></i>
                CWMP :7547 {{ $genie['cwmp_up'] ? 'Listening' : 'Down' }}
            </span>
            <span class="acs-pill" style="background: rgba(168,85,247,0.14); color: #c084fc;">
                <i class="fas fa-sliders-h"></i> {{ count($virtualParams) }} VirtualParams
            </span>
            @if($genie['error'])
                <span style="font-size: 12px; color: #f87171;">{{ $genie['error'] }}</span>
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span style="font-size: 12px; color: #94a3b8; font-weight: 600;">CPE Inform URL:</span>
            <code id="acsInformUrl"
                style="padding: 5px 10px; background: rgba(0,0,0,0.28); border: 1px solid rgba(255,255,255,0.08); border-radius: 7px; color: #38bdf8; font-size: 12.5px;">{{ $genie['cwmp_url'] }}</code>
            <button type="button" onclick="copyTextValue('acsInformUrl')"
                style="padding: 5px 10px; background: rgba(56,189,248,0.12); color: #38bdf8; border: 1px solid rgba(56,189,248,0.25); border-radius: 7px; cursor: pointer; font-size: 12px; font-weight: 600;">
                <i class="fas fa-copy"></i> Copy
            </button>
        </div>
    </div>

    <!-- 4 KPI Overview Cards -->
    <div class="acs-kpi-grid">
        <div class="acs-kpi">
            <div>
                <div
                    style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700;">
                    Live in GenieACS</div>
                <div style="font-size: 26px; font-weight: 800; color: #f8fafc; margin-top: 4px;">{{ $genie['live_total'] }}
                </div>
                <div style="font-size: 12px; color: #4ade80; margin-top: 2px;">{{ $genie['live_online'] }} informing now
                </div>
            </div>
            <div class="acs-kpi-icon" style="background: rgba(56,189,248,0.14); color: #38bdf8;"><i
                    class="fas fa-server"></i></div>
        </div>

        <div class="acs-kpi">
            <div>
                <div
                    style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700;">
                    Synced CPEs (DB)</div>
                <div style="font-size: 26px; font-weight: 800; color: #4ade80; margin-top: 4px;">{{ $stats['online'] }}
                    <span style="font-size: 14px; color: #64748b;">/ {{ $stats['total'] }}</span></div>
                <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">{{ $stats['offline'] }} offline</div>
            </div>
            <div class="acs-kpi-icon" style="background: rgba(34,197,94,0.14); color: #4ade80;"><i class="fas fa-wifi"></i>
            </div>
        </div>

        <div class="acs-kpi">
            <div>
                <div
                    style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700;">
                    Queued ACS Tasks</div>
                <div style="font-size: 26px; font-weight: 800; color: #818cf8; margin-top: 4px;">
                    {{ count($genie['tasks']) }}</div>
                <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">Pending on GenieACS</div>
            </div>
            <div class="acs-kpi-icon" style="background: rgba(129,140,248,0.14); color: #818cf8;"><i
                    class="fas fa-tasks"></i></div>
        </div>

        <div class="acs-kpi">
            <div>
                <div
                    style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700;">
                    Active Faults</div>
                <div
                    style="font-size: 26px; font-weight: 800; color: {{ count($genie['faults']) > 0 ? '#f87171' : '#4ade80' }}; margin-top: 4px;">
                    {{ count($genie['faults']) }}</div>
                <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">{{ count($genie['provisions']) }} active
                    provisions</div>
            </div>
            <div class="acs-kpi-icon"
                style="background: {{ count($genie['faults']) > 0 ? 'rgba(239,68,68,0.14)' : 'rgba(34,197,94,0.14)' }}; color: {{ count($genie['faults']) > 0 ? '#f87171' : '#4ade80' }};">
                <i class="fas fa-shield-alt"></i></div>
        </div>
    </div>

    <!-- Live Fleet Telemetry Breakdown -->
    <div class="acs-analytics-grid">
        <div class="acs-analytic-card">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #94a3b8; margin-bottom: 10px;">
                <i class="fas fa-globe" style="color:#38bdf8;margin-right:6px;"></i>WAN &amp; PPPoE Readiness
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                <span style="color:#cbd5e1;">WAN Connected</span>
                <strong style="color:#4ade80;">{{ $analytics['wan_connected'] }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                <span style="color:#cbd5e1;">PPPoE User Configured</span>
                <strong style="color:#38bdf8;">{{ $analytics['pppoe_configured'] }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px;">
                <span style="color:#cbd5e1;">Disconnected / Unknown</span>
                <strong style="color:#f59e0b;">{{ $analytics['wan_disconnected'] }}</strong>
            </div>
        </div>

        <div class="acs-analytic-card">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #94a3b8; margin-bottom: 10px;">
                <i class="fas fa-wave-square" style="color:#22c55e;margin-right:6px;"></i>Optical RX Signal Health
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                <span style="color:#4ade80;">Optimal (&ge; -24 dBm)</span>
                <strong style="color:#4ade80;">{{ $analytics['optical_optimal'] }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                <span style="color:#fbbf24;">Warning (-27 to -24 dBm)</span>
                <strong style="color:#fbbf24;">{{ $analytics['optical_warning'] }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px;">
                <span style="color:#f87171;">Critical (&lt; -27 dBm) / N/A</span>
                <strong style="color:#f87171;">{{ $analytics['optical_critical'] }} <span
                        style="color:#64748b;font-weight:500;">/ {{ $analytics['optical_unknown'] }}</span></strong>
            </div>
        </div>

        <div class="acs-analytic-card">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: #94a3b8; margin-bottom: 10px;">
                <i class="fas fa-microchip" style="color:#a855f7;margin-right:6px;"></i>CPE Vendor Fleet
            </div>
            @if(count($analytics['vendors']) > 0)
                @foreach(array_slice($analytics['vendors'], 0, 3, true) as $vendor => $vCount)
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                        <span style="color:#cbd5e1;">{{ $vendor }}</span>
                        <strong style="color:#c084fc;">{{ $vCount }}</strong>
                    </div>
                @endforeach
            @else
                <div style="font-size: 13px; color: #64748b; line-height: 1.5;">
                    Waiting for first CPE inform on <code style="color:#38bdf8;">:7547</code>.
                </div>
            @endif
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
            <i class="fas fa-code"></i> Engine Rules ({{ count($genie['provisions']) + count($virtualParams) }})
        </button>
    </div>

    <!-- TAB 1: Synced CPE Devices -->
    <div id="acs-pane-devices" class="acs-pane active">
        <form id="bulkAcsForm" action="{{ route('acs-devices.bulk') }}" method="POST" style="margin:0;">
            @csrf
        </form>
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; overflow: hidden;">
            <div
                style="padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                <div style="font-size: 15px; font-weight: 700; color: #f1f5f9;">Managed Routers &amp; ONTs</div>
                <form action="{{ route('acs-devices.index') }}" method="GET"
                    style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Search serial, MAC, IP, customer..."
                        style="padding: 8px 12px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #f8fafc; font-size: 13px; min-width: 220px;">
                    <select name="status"
                        style="padding: 8px 12px; background: rgba(15,23,42,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #f8fafc; font-size: 13px;">
                        <option value="">All Status</option>
                        <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Online</option>
                        <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>Offline</option>
                    </select>
                    <button type="submit"
                        style="padding: 8px 14px; background: rgba(99,102,241,0.2); color: #818cf8; border: 1px solid rgba(99,102,241,0.3); border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;">Filter</button>
                    @if(request('search') || request('status'))
                        <a href="{{ route('acs-devices.index') }}"
                            style="padding: 8px 12px; color: #94a3b8; font-size: 13px; text-decoration: none;">Reset</a>
                    @endif
                </form>
            </div>

            <!-- Bulk Actions Bar -->
            <div id="acsBulkBar" class="acs-bulk-bar">
                <div style="font-size: 13px; font-weight: 700; color: #38bdf8;">
                    <span id="acsSelectedCount">0</span> CPE(s) selected
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="submit" form="bulkAcsForm" name="action" value="refresh"
                        style="padding: 6px 12px; background: rgba(16,185,129,0.16); color: #34d399; border: 1px solid rgba(16,185,129,0.3); border-radius: 7px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                        <i class="fas fa-sync"></i> Refresh Selected
                    </button>
                    <button type="submit" form="bulkAcsForm" name="action" value="reboot"
                        onclick="return confirm('Reboot selected CPEs?');"
                        style="padding: 6px 12px; background: rgba(245,158,11,0.16); color: #fbbf24; border: 1px solid rgba(245,158,11,0.3); border-radius: 7px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                        <i class="fas fa-power-off"></i> Reboot Selected
                    </button>
                    <button type="submit" form="bulkAcsForm" name="action" value="delete"
                        onclick="return confirm('Remove selected CPEs from NetMon DB?');"
                        style="padding: 6px 12px; background: rgba(239,68,68,0.16); color: #f87171; border: 1px solid rgba(239,68,68,0.3); border-radius: 7px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                        <i class="fas fa-trash"></i> Delete Selected
                    </button>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr
                            style="border-bottom: 1px solid rgba(255,255,255,0.06); color: #94a3b8; font-size: 11.5px; text-transform: uppercase;">
                            <th style="padding: 14px 12px 14px 18px; width: 32px;">
                                <input type="checkbox" id="acsSelectAll" onclick="toggleAllAcs(this)">
                            </th>
                            <th style="padding: 14px 16px; text-align: left;">Device / Firmware</th>
                            <th style="padding: 14px 16px; text-align: left;">Subscriber</th>
                            <th style="padding: 14px 16px; text-align: left;">IP / MAC</th>
                            <th style="padding: 14px 16px; text-align: left;">Status</th>
                            <th style="padding: 14px 16px; text-align: left;">Last Inform</th>
                            <th style="padding: 14px 18px; text-align: right;">Quick Controls</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.04);">
                                <td style="padding: 14px 12px 14px 18px;">
                                    <input type="checkbox" class="acs-row-cb" name="device_ids[]" value="{{ $item->id }}"
                                        form="bulkAcsForm" onchange="updateAcsBulkBar()">
                                </td>
                                <td style="padding: 14px 16px;">
                                    <div style="font-weight: 700; color: #f8fafc; font-size: 14px; font-family: monospace;">
                                        {{ $item->serial_number }}</div>
                                    <div style="color: #94a3b8; font-size: 12px; margin-top: 2px;">
                                        {{ $item->manufacturer ?? 'Unknown' }} · {{ $item->model_name ?? 'CPE' }}
                                        @if($item->software_version)
                                            <span
                                                style="color:#64748b;margin-left:4px;">({{ $item->software_version }})</span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding: 14px 16px;">
                                    @if($item->subscriber)
                                        <div style="font-weight: 600; color: #f8fafc; font-size: 13.5px;">
                                            {{ $item->subscriber->full_name }}</div>
                                        <a href="{{ route('subscribers.view', $item->subscriber->id) }}"
                                            style="color: #38bdf8; font-size: 12px; text-decoration: none;">{{ $item->subscriber->pppoe_username ?? $item->subscriber->username }}
                                            ↗</a>
                                    @else
                                        <span style="color: #64748b; font-size: 13px; font-style: italic;">Unassigned</span>
                                    @endif
                                </td>
                                <td style="padding: 14px 16px; font-family: monospace; font-size: 13px;">
                                    <div style="color: #f1f5f9;">{{ $item->ip_address ?? 'N/A' }}</div>
                                    <div style="color: #94a3b8; font-size: 11.5px;">{{ $item->mac_address ?? 'N/A' }}</div>
                                </td>
                                <td style="padding: 14px 16px;">
                                    @if(strtolower($item->status) === 'online')
                                        <span class="acs-pill" style="background: rgba(34, 197, 94, 0.15); color: #4ade80;">●
                                            Online</span>
                                    @elseif(strtolower($item->status) === 'rebooting')
                                        <span class="acs-pill" style="background: rgba(234, 179, 8, 0.15); color: #facc15;"><i
                                                class="fas fa-sync fa-spin"></i> Rebooting</span>
                                    @else
                                        <span class="acs-pill" style="background: rgba(239, 68, 68, 0.15); color: #f87171;">●
                                            Offline</span>
                                    @endif
                                </td>
                                <td style="padding: 14px 16px; color: #cbd5e1; font-size: 13px;">
                                    {{ $item->last_inform ? $item->last_inform->diffForHumans() : 'Never' }}
                                </td>
                                <td style="padding: 14px 18px; text-align: right;">
                                    <div style="display: inline-flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end;">
                                        <a href="{{ route('acs-devices.show', $item) }}"
                                            style="padding: 6px 12px; background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25); border-radius: 7px; font-size: 12.5px; font-weight: 600; text-decoration: none;"><i
                                                class="fas fa-sliders-h"></i> Manage</a>
                                        <button type="button" title="Quick Wi-Fi Change"
                                            onclick="openQuickWifiModal('{{ route('acs-devices.quick-wifi', $item) }}', '{{ $item->serial_number }}')"
                                            style="padding: 6px 10px; background: rgba(168,85,247,0.12); color: #c084fc; border: 1px solid rgba(168,85,247,0.25); border-radius: 7px; cursor: pointer; font-size: 12.5px;"><i
                                                class="fas fa-wifi"></i></button>
                                        <form action="{{ route('acs-devices.refresh', $item) }}" method="POST"
                                            style="margin:0;">
                                            @csrf
                                            <button type="submit" title="Sync Params"
                                                style="padding: 6px 10px; background: rgba(16,185,129,0.12); color: #34d399; border: 1px solid rgba(16,185,129,0.25); border-radius: 7px; cursor: pointer; font-size: 12.5px;"><i
                                                    class="fas fa-sync"></i></button>
                                        </form>
                                        <form action="{{ route('acs-devices.reboot', $item) }}" method="POST" style="margin:0;"
                                            onsubmit="return confirm('Reboot {{ $item->serial_number }}?');">
                                            @csrf
                                            <button type="submit" title="Reboot CPE"
                                                style="padding: 6px 10px; background: rgba(245,158,11,0.12); color: #fbbf24; border: 1px solid rgba(245,158,11,0.25); border-radius: 7px; cursor: pointer; font-size: 12.5px;"><i
                                                    class="fas fa-power-off"></i></button>
                                        </form>
                                        <a href="{{ route('acs-devices.edit', $item) }}"
                                            style="padding: 6px 10px; background: rgba(148,163,184,0.1); color: #cbd5e1; border: 1px solid rgba(148,163,184,0.2); border-radius: 7px; text-decoration: none; font-size: 12.5px;"><i
                                                class="fas fa-pen"></i></a>
                                        <form action="{{ route('acs-devices.destroy', $item) }}" method="POST" style="margin:0;"
                                            onsubmit="return confirm('Delete {{ $item->serial_number }}?');">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                style="padding: 6px 10px; background: rgba(239,68,68,0.1); color: #f87171; border: 1px solid rgba(239,68,68,0.2); border-radius: 7px; cursor: pointer; font-size: 12.5px;"><i
                                                    class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 48px 20px; text-align: center; color: #64748b;">
                                    <i class="fas fa-satellite-dish"
                                        style="font-size: 32px; opacity: 0.4; margin-bottom: 10px; display: block;"></i>
                                    No CPEs synced yet. Point a CPE to <code
                                        style="color:#38bdf8;">{{ $genie['cwmp_url'] }}</code> and click <strong>Sync from
                                        GenieACS</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div style="padding: 14px 20px; border-top: 1px solid rgba(255,255,255,0.06);">
                    {{ $items->withQueryString()->links() }}</div>
            @endif
        </div>
    </div>

    <!-- TAB 2: Live GenieACS Devices -->
    <div id="acs-pane-live" class="acs-pane">
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; overflow: hidden;">
            <div
                style="padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div style="font-size: 15px; font-weight: 700; color: #f1f5f9;">Direct Live GenieACS Registry</div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <form action="{{ route('acs-devices.genie.refresh-all') }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit"
                            style="padding: 7px 14px; background: rgba(16,185,129,0.14); color: #34d399; border: 1px solid rgba(16,185,129,0.3); border-radius: 8px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                            <i class="fas fa-sync"></i> Refresh All Live CPEs
                        </button>
                    </form>
                    <form action="{{ route('acs-devices.sync') }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit"
                            style="padding: 7px 14px; background: rgba(56,189,248,0.14); color: #38bdf8; border: 1px solid rgba(56,189,248,0.3); border-radius: 8px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                            Import All to NetMon Pro
                        </button>
                    </form>
                </div>
            </div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr
                            style="border-bottom: 1px solid rgba(255,255,255,0.06); color: #94a3b8; font-size: 11.5px; text-transform: uppercase;">
                            <th style="padding: 12px 18px; text-align: left;">Serial / GenieACS ID</th>
                            <th style="padding: 12px 18px; text-align: left;">Vendor / Model / SW</th>
                            <th style="padding: 12px 18px; text-align: left;">WAN IP / PPPoE</th>
                            <th style="padding: 12px 18px; text-align: left;">Optical RX / Clients</th>
                            <th style="padding: 12px 18px; text-align: left;">Last Inform</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($genie['live_devices'] as $ld)
                            @php
                                $rx = $ld['optical_rx'] ?? null;
                                $rxColor = $rx === null ? '#64748b' : ($rx >= -24 ? '#4ade80' : ($rx >= -27 ? '#fbbf24' : '#f87171'));
                            @endphp
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                <td style="padding: 12px 18px;">
                                    <div style="font-family: monospace; font-weight: 700; color: #f8fafc;">{{ $ld['serial'] }}</div>
                                    <div style="font-family: monospace; font-size: 11.5px; color: #64748b;">{{ $ld['id'] }}</div>
                                </td>
                                <td style="padding: 12px 18px; color: #cbd5e1;">
                                    <div>{{ $ld['manufacturer'] }} · {{ $ld['model'] }}</div>
                                    <div style="font-size: 11.5px; color: #94a3b8;">FW: {{ $ld['sw_version'] ?? 'N/A' }}</div>
                                </td>
                                <td style="padding: 12px 18px; font-family: monospace; font-size: 12.5px;">
                                    <div style="color:#f8fafc;">{{ $ld['wan_ip'] ?? 'N/A' }}</div>
                                    <div style="color:#38bdf8;font-size:11.5px;">{{ $ld['pppoe_user'] ?? 'No PPPoE user' }}</div>
                                </td>
                                <td style="padding: 12px 18px; font-size: 12.5px;">
                                    <span style="color: {{ $rxColor }}; font-weight: 700;">
                                        {{ $rx !== null ? $rx . ' dBm' : 'N/A' }}
                                    </span>
                                    <div style="font-size: 11.5px; color: #94a3b8;">
                                        Clients: {{ $ld['active_hosts'] ?? 'N/A' }}
                                    </div>
                                </td>
                                <td style="padding: 12px 18px; color: {{ $ld['online'] ? '#4ade80' : '#94a3b8' }};">
                                    {{ $ld['last_inform'] ? \Carbon\Carbon::parse($ld['last_inform'])->diffForHumans() : 'Never' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 40px; text-align: center; color: #64748b;">No live CPEs
                                    currently registered on GenieACS.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: Task Queue -->
    <div id="acs-pane-tasks" class="acs-pane">
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; overflow: hidden;">
            <div
                style="padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); font-size: 15px; font-weight: 700; color: #f1f5f9;">
                Queued GenieACS Tasks</div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr
                            style="border-bottom: 1px solid rgba(255,255,255,0.06); color: #94a3b8; font-size: 11.5px; text-transform: uppercase;">
                            <th style="padding: 12px 20px; text-align: left;">Device</th>
                            <th style="padding: 12px 20px; text-align: left;">Task</th>
                            <th style="padding: 12px 20px; text-align: left;">Queued At</th>
                            <th style="padding: 12px 20px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($genie['tasks'] as $t)
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                <td style="padding: 12px 20px; font-family: monospace; color: #f8fafc;">
                                    {{ $t['device'] ?? '-' }}</td>
                                <td style="padding: 12px 20px;"><span class="acs-pill"
                                        style="background:rgba(129,140,248,0.14);color:#818cf8;">{{ $t['name'] ?? 'task' }}</span>
                                </td>
                                <td style="padding: 12px 20px; color: #94a3b8; font-size: 13px;">
                                    {{ isset($t['timestamp']) ? \Carbon\Carbon::parse($t['timestamp'])->diffForHumans() : '-' }}
                                </td>
                                <td style="padding: 12px 20px; text-align: right;">
                                    @if(!empty($t['_id']))
                                        <form action="{{ route('acs-devices.genie.tasks.destroy', $t['_id']) }}" method="POST"
                                            style="margin:0;">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                style="padding: 5px 10px; background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; cursor: pointer; font-size: 12px;">Cancel</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 40px; text-align: center; color: #64748b;">Task queue is empty.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 4: Faults -->
    <div id="acs-pane-faults" class="acs-pane">
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 16px; overflow: hidden;">
            <div
                style="padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.06); display: flex; justify-content: space-between; align-items: center;">
                <div style="font-size: 15px; font-weight: 700; color: #f1f5f9;">GenieACS Fault Log</div>
                @if(count($genie['faults']) > 0)
                    <form action="{{ route('acs-devices.genie.faults.clear') }}" method="POST" style="margin:0;"
                        onsubmit="return confirm('Clear all TR-069 faults from GenieACS?');">
                        @csrf @method('DELETE')
                        <button type="submit"
                            style="padding: 6px 12px; background: rgba(239,68,68,0.14); color: #f87171; border: 1px solid rgba(239,68,68,0.3); border-radius: 8px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                            Clear All Faults
                        </button>
                    </form>
                @endif
            </div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr
                            style="border-bottom: 1px solid rgba(255,255,255,0.06); color: #94a3b8; font-size: 11.5px; text-transform: uppercase;">
                            <th style="padding: 12px 20px; text-align: left;">Device</th>
                            <th style="padding: 12px 20px; text-align: left;">Fault Code / Message</th>
                            <th style="padding: 12px 20px; text-align: left;">Retries</th>
                            <th style="padding: 12px 20px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($genie['faults'] as $f)
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                <td style="padding: 12px 20px; font-family: monospace; color: #f8fafc;">
                                    {{ $f['device'] ?? '-' }}</td>
                                <td style="padding: 12px 20px; color: #f87171; font-size: 13px;">
                                    <strong>{{ $f['code'] ?? 'Fault' }}</strong> —
                                    {{ $f['message'] ?? data_get($f, 'detail.faultString', '') }}
                                </td>
                                <td style="padding: 12px 20px; color: #94a3b8;">{{ $f['retries'] ?? 0 }}</td>
                                <td style="padding: 12px 20px; text-align: right;">
                                    @if(!empty($f['_id']))
                                        <form action="{{ route('acs-devices.genie.faults.destroy', $f['_id']) }}" method="POST"
                                            style="margin:0;">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                style="padding: 5px 10px; background: rgba(239,68,68,0.12); color: #f87171; border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; cursor: pointer; font-size: 12px;">Clear</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 40px; text-align: center; color: #4ade80;">No active TR-069
                                    faults.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 5: Presets, Provisions & VirtualParameters -->
    <div id="acs-pane-provisions" class="acs-pane">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <div class="glass-card"
                style="background: var(--card-bg); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 18px;">
                <h3 style="margin: 0 0 12px; font-size: 15px; color: #f8fafc;">Active Presets</h3>
                @forelse($genie['presets'] as $p)
                    <div
                        style="padding: 10px 12px; border-radius: 10px; background: rgba(15,23,42,0.5); border: 1px solid rgba(255,255,255,0.05); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: 700; color: #38bdf8; font-size: 13.5px;">{{ $p['_id'] ?? '-' }}</div>
                            <div style="font-size: 12px; color: #94a3b8;">Channel: {{ $p['channel'] ?? 'default' }} · Weight:
                                {{ $p['weight'] ?? 0 }}</div>
                        </div>
                        <span class="acs-pill" style="background:rgba(34,197,94,0.14);color:#4ade80;">Active</span>
                    </div>
                @empty
                    <div style="color: #64748b; font-size: 13px;">No presets fetched.</div>
                @endforelse
            </div>

            <div class="glass-card"
                style="background: var(--card-bg); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 18px;">
                <h3 style="margin: 0 0 12px; font-size: 15px; color: #f8fafc;">Provisions</h3>
                @forelse($genie['provisions'] as $pr)
                    @php
                        $pid = $pr['_id'] ?? '-';
                        $isSafe = in_array($pid, ['default', 'inform', 'bootstrap'], true);
                    @endphp
                    <div
                        style="padding: 10px 12px; border-radius: 10px; background: rgba(15,23,42,0.5); border: 1px solid rgba(255,255,255,0.05); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div style="font-weight: 700; color: {{ $isSafe ? '#f8fafc' : '#f87171' }}; font-size: 13.5px;">
                            {{ $pid }}</div>
                        <span class="acs-pill"
                            style="background:{{ $isSafe ? 'rgba(56,189,248,0.14)' : 'rgba(239,68,68,0.16)' }};color:{{ $isSafe ? '#38bdf8' : '#f87171' }};">
                            {{ $isSafe ? 'Verified' : 'Unknown' }}
                        </span>
                    </div>
                @empty
                    <div style="color: #64748b; font-size: 13px;">No provisions fetched.</div>
                @endforelse
            </div>

            <div class="glass-card"
                style="background: var(--card-bg); border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 18px;">
                <h3 style="margin: 0 0 12px; font-size: 15px; color: #f8fafc;">Virtual Parameters</h3>
                @forelse($virtualParams as $vp)
                    <div
                        style="padding: 10px 12px; border-radius: 10px; background: rgba(15,23,42,0.5); border: 1px solid rgba(255,255,255,0.05); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div style="font-weight: 700; color: #c084fc; font-size: 13.5px;">
                            VirtualParameters.{{ $vp['_id'] ?? '-' }}</div>
                        <span class="acs-pill" style="background:rgba(168,85,247,0.16);color:#c084fc;">TR-098 / TR-181</span>
                    </div>
                @empty
                    <div style="color: #64748b; font-size: 13px;">No virtual parameters defined.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Quick Wi-Fi Modal -->
    <div id="quickWifiModal" class="acs-modal-backdrop" onclick="if(event.target === this) closeQuickWifiModal()">
        <div
            style="background: #0f172a; border: 1px solid rgba(255,255,255,0.12); border-radius: 16px; padding: 22px; width: 100%; max-width: 420px; box-shadow: 0 20px 45px rgba(0,0,0,0.45);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h3 style="margin:0;color:#f8fafc;font-size:17px;">Quick Wi-Fi Update — <span id="qwSerial"
                        style="color:#38bdf8;font-family:monospace;"></span></h3>
                <button type="button" onclick="closeQuickWifiModal()"
                    style="background:transparent;border:none;color:#94a3b8;font-size:18px;cursor:pointer;">&times;</button>
            </div>
            <form id="quickWifiForm" method="POST">
                @csrf
                <div style="margin-bottom: 12px;">
                    <label style="display:block;font-size:12.5px;color:#cbd5e1;margin-bottom:5px;font-weight:600;">WLAN
                        Index</label>
                    <select name="wlan_idx"
                        style="width:100%;padding:9px 12px;background:rgba(30,41,59,0.85);border:1px solid rgba(255,255,255,0.12);border-radius:8px;color:#f8fafc;">
                        <option value="1">2.4 GHz (WLANConfiguration.1)</option>
                        <option value="5">5 GHz (WLANConfiguration.5)</option>
                    </select>
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display:block;font-size:12.5px;color:#cbd5e1;margin-bottom:5px;font-weight:600;">New Wi-Fi
                        SSID</label>
                    <input type="text" name="ssid" required maxlength="32" placeholder="Enter Wi-Fi Name"
                        style="width:100%;padding:9px 12px;background:rgba(30,41,59,0.85);border:1px solid rgba(255,255,255,0.12);border-radius:8px;color:#f8fafc;box-sizing:border-box;">
                </div>
                <div style="margin-bottom: 16px;">
                    <label style="display:block;font-size:12.5px;color:#cbd5e1;margin-bottom:5px;font-weight:600;">New
                        Password (optional, min 8 chars)</label>
                    <input type="text" name="password" minlength="8" maxlength="63"
                        placeholder="Leave blank to keep existing password"
                        style="width:100%;padding:9px 12px;background:rgba(30,41,59,0.85);border:1px solid rgba(255,255,255,0.12);border-radius:8px;color:#f8fafc;box-sizing:border-box;">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" onclick="closeQuickWifiModal()"
                        style="padding:9px 14px;background:rgba(148,163,184,0.12);color:#cbd5e1;border:none;border-radius:8px;cursor:pointer;font-weight:600;">Cancel</button>
                    <button type="submit"
                        style="padding:9px 16px;background:linear-gradient(135deg,#0ea5e9,#6366f1);color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:700;">Push
                        to CPE</button>
                </div>
            </form>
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
        function toggleAllAcs(master) {
            document.querySelectorAll('.acs-row-cb').forEach(cb => cb.checked = master.checked);
            updateAcsBulkBar();
        }
        function updateAcsBulkBar() {
            const checked = document.querySelectorAll('.acs-row-cb:checked').length;
            const bar = document.getElementById('acsBulkBar');
            const cnt = document.getElementById('acsSelectedCount');
            if (cnt) cnt.innerText = checked;
            if (bar) bar.classList.toggle('visible', checked > 0);
        }
        function openQuickWifiModal(actionUrl, serial) {
            const form = document.getElementById('quickWifiForm');
            const label = document.getElementById('qwSerial');
            if (form) form.action = actionUrl;
            if (label) label.innerText = serial;
            document.getElementById('quickWifiModal').classList.add('open');
        }
        function closeQuickWifiModal() {
            document.getElementById('quickWifiModal').classList.remove('open');
        }
    </script>
@endsection
