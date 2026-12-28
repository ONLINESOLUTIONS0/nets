@extends('layouts.app')
@section('content')
    <style>
        .acs-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
        }

        .acs-status-strip {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            padding: 8px 12px;
            margin-bottom: 10px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
        }

        .acs-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 10px;
        }

        .acs-analytics-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 10px;
        }

        .acs-kpi,
        .acs-analytic-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 10px 12px;
        }

        .acs-kpi {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .acs-kpi-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        .acs-tabs {
            display: inline-flex;
            gap: 4px;
            padding: 3px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }

        .acs-tab-btn {
            background: transparent;
            border: none;
            color: var(--text-muted);
            padding: 5px 10px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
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
            background: var(--card-bg);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .acs-modal-backdrop.open {
            display: flex;
        }

        .code-preview-box {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 12px;
            font-family: monospace;
            font-size: 12px;
            color: var(--accent-blue);
            max-height: 140px;
            overflow-y: auto;
            white-space: pre-wrap;
            margin-top: 8px;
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
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 6px;
            }
            .acs-kpi {
                padding: 8px 9px;
            }
            .acs-kpi-icon {
                width: 28px;
                height: 28px;
                font-size: 12px;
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
        $presetsList = $genie['presets'] ?? [];
        $provisionsList = $genie['provisions'] ?? [];
        $permissionsList = $genie['permissions'] ?? [];
    @endphp

    <div class="acs-header">
        <div>
            <h1
                style="font-size: 26px; font-weight: 800; color: var(--text-primary); margin: 0; letter-spacing: -0.02em;">
                <i class="fas fa-satellite-dish" style="color: var(--accent-blue); margin-right: 8px;"></i>TR-069 / GenieACS Control
                Center
            </h1>
            <p style="color: var(--text-muted); margin: 4px 0 0; font-size: 13.5px;">Visual CPE provisioning
                studio, optical diagnostics, automated presets, and live telemetry.</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            @if(!empty($genie['ui_url']))
                <a href="{{ $genie['ui_url'] }}" target="_blank" rel="noopener"
                    style="padding: 9px 14px; background: rgba(14,165,233,0.12); color: var(--accent-blue); border: 1px solid rgba(14,165,233,0.28); border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-external-link-alt"></i> GenieACS Portal
                </a>
            @endif
            <a href="{{ route('settings.acs-server') }}"
                style="padding: 9px 14px; background: var(--surface-subtle); color: var(--text-secondary); border: 1px solid var(--border-color); border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fas fa-cog"></i> Config
            </a>
            <form action="{{ route('acs-devices.auto-link') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit"
                    style="background: rgba(168,85,247,0.14); color: var(--accent-purple); border: 1px solid rgba(168,85,247,0.3); padding: 9px 14px; border-radius: 10px; cursor: pointer; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-link"></i> Auto-Link Customers
                </button>
            </form>
            <form action="{{ route('acs-devices.sync') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit"
                    style="background: rgba(56,189,248,0.16); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.32); padding: 9px 15px; border-radius: 10px; cursor: pointer; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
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
            style="background: rgba(34, 197, 94, 0.12); border-left: 4px solid #22c55e; padding: 14px 18px; border-radius: 10px; color: var(--accent-green); margin-bottom: 16px; font-weight: 600; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div
            style="background: rgba(239, 68, 68, 0.12); border-left: 4px solid #ef4444; padding: 14px 18px; border-radius: 10px; color: var(--accent-red); margin-bottom: 16px; font-weight: 600; display: flex; align-items: center; gap: 10px;">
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
            <span class="acs-pill" style="background: rgba(168,85,247,0.14); color: var(--accent-purple);">
                <i class="fas fa-magic"></i> {{ count($presetsList) }} Presets
            </span>
            <span class="acs-pill" style="background: rgba(14,165,233,0.14); color: var(--accent-blue);">
                <i class="fas fa-code"></i> {{ count($provisionsList) }} Provisions
            </span>
            <span class="acs-pill" style="background: rgba(34,197,94,0.14); color: var(--accent-green);">
                <i class="fas fa-sliders-h"></i> {{ count($virtualParams) }} VirtualParams
            </span>
            <span class="acs-pill" style="background: rgba(245,158,11,0.14); color: var(--accent-amber);">
                <i class="fas fa-user-shield"></i> {{ count($permissionsList) }} Permissions
            </span>
            @if($genie['error'])
                <span style="font-size: 12px; color: var(--accent-red);">{{ $genie['error'] }}</span>
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span style="font-size: 12px; color: var(--text-muted); font-weight: 600;">CPE Inform URL:</span>
            <code id="acsInformUrl"
                style="padding: 5px 10px; background: var(--surface-subtle); border: 1px solid var(--border-color); border-radius: 7px; color: var(--accent-blue); font-size: 12.5px;">{{ $genie['cwmp_url'] }}</code>
            <button type="button" onclick="copyTextValue('acsInformUrl')"
                style="padding: 5px 10px; background: rgba(56,189,248,0.12); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.25); border-radius: 7px; cursor: pointer; font-size: 12px; font-weight: 600;">
                <i class="fas fa-copy"></i> Copy
            </button>
        </div>
    </div>

    <!-- 4 KPI Overview Cards -->
    <div class="acs-kpi-grid">
        <div class="acs-kpi">
            <div>
                <div
                    style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 700;">
                    Live in GenieACS</div>
                <div style="font-size: 26px; font-weight: 800; color: var(--text-primary); margin-top: 4px;">{{ $genie['live_total'] }}
                </div>
                <div style="font-size: 12px; color: var(--accent-green); margin-top: 2px;">{{ $genie['live_online'] }} informing now
                </div>
            </div>
            <div class="acs-kpi-icon" style="background: rgba(56,189,248,0.14); color: var(--accent-blue);"><i
                    class="fas fa-server"></i></div>
        </div>

        <div class="acs-kpi">
            <div>
                <div
                    style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 700;">
                    Synced CPEs (DB)</div>
                <div style="font-size: 26px; font-weight: 800; color: var(--accent-green); margin-top: 4px;">{{ $stats['online'] }}
                    <span style="font-size: 14px; color: #64748b;">/ {{ $stats['total'] }}</span>
                </div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">{{ $stats['offline'] }} offline</div>
            </div>
            <div class="acs-kpi-icon" style="background: rgba(34,197,94,0.14); color: var(--accent-green);"><i class="fas fa-wifi"></i>
            </div>
        </div>

        <div class="acs-kpi">
            <div>
                <div
                    style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 700;">
                    Queued ACS Tasks</div>
                <div style="font-size: 26px; font-weight: 800; color: #818cf8; margin-top: 4px;">
                    {{ count($genie['tasks']) }}
                </div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">Pending on GenieACS</div>
            </div>
            <div class="acs-kpi-icon" style="background: rgba(129,140,248,0.14); color: #818cf8;"><i
                    class="fas fa-tasks"></i></div>
        </div>

        <div class="acs-kpi">
            <div>
                <div
                    style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); font-weight: 700;">
                    Active Faults</div>
                <div
                    style="font-size: 26px; font-weight: 800; color: {{ count($genie['faults']) > 0 ? '#f87171' : '#4ade80' }}; margin-top: 4px;">
                    {{ count($genie['faults']) }}
                </div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">{{ count($presetsList) }} active presets
                </div>
            </div>
            <div class="acs-kpi-icon"
                style="background: {{ count($genie['faults']) > 0 ? 'rgba(239,68,68,0.14)' : 'rgba(34,197,94,0.14)' }}; color: {{ count($genie['faults']) > 0 ? '#f87171' : '#4ade80' }};">
                <i class="fas fa-shield-alt"></i>
            </div>
        </div>
    </div>

    <!-- Live Fleet Telemetry Breakdown -->
    <div class="acs-analytics-grid">
        <div class="acs-analytic-card">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 10px;">
                <i class="fas fa-globe" style="color:var(--accent-blue);margin-right:6px;"></i>WAN &amp; PPPoE Readiness
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                <span style="color:var(--text-secondary);">WAN Connected</span>
                <strong style="color:var(--accent-green);">{{ $analytics['wan_connected'] }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                <span style="color:var(--text-secondary);">PPPoE User Configured</span>
                <strong style="color:var(--accent-blue);">{{ $analytics['pppoe_configured'] }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px;">
                <span style="color:var(--text-secondary);">Disconnected / Unknown</span>
                <strong style="color:#f59e0b;">{{ $analytics['wan_disconnected'] }}</strong>
            </div>
        </div>

        <div class="acs-analytic-card">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 10px;">
                <i class="fas fa-wave-square" style="color:#22c55e;margin-right:6px;"></i>Optical RX Signal Health
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                <span style="color:var(--accent-green);">Optimal (&ge; -24 dBm)</span>
                <strong style="color:var(--accent-green);">{{ $analytics['optical_optimal'] }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                <span style="color:var(--accent-amber);">Warning (-27 to -24 dBm)</span>
                <strong style="color:var(--accent-amber);">{{ $analytics['optical_warning'] }}</strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 13px;">
                <span style="color:var(--accent-red);">Critical (&lt; -27 dBm) / N/A</span>
                <strong style="color:var(--accent-red);">{{ $analytics['optical_critical'] }} <span
                        style="color:#64748b;font-weight:500;">/ {{ $analytics['optical_unknown'] }}</span></strong>
            </div>
        </div>

        <div class="acs-analytic-card">
            <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 10px;">
                <i class="fas fa-microchip" style="color:#a855f7;margin-right:6px;"></i>CPE Vendor Fleet
            </div>
            @if(count($analytics['vendors']) > 0)
                @foreach(array_slice($analytics['vendors'], 0, 3, true) as $vendor => $vCount)
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                        <span style="color:var(--text-secondary);">{{ $vendor }}</span>
                        <strong style="color:var(--accent-purple);">{{ $vCount }}</strong>
                    </div>
                @endforeach
            @else
                <div style="font-size: 13px; color: #64748b; line-height: 1.5;">
                    Waiting for first CPE inform on <code style="color:var(--accent-blue);">:7547</code>.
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
        <button type="button" class="acs-tab-btn" onclick="switchAcsTab('presets', this)">
            <i class="fas fa-magic"></i> Presets Studio ({{ count($presetsList) }})
        </button>
        <button type="button" class="acs-tab-btn" onclick="switchAcsTab('provisions', this)">
            <i class="fas fa-code"></i> Provisions Studio ({{ count($provisionsList) }})
        </button>
        <button type="button" class="acs-tab-btn" onclick="switchAcsTab('vparams', this)">
            <i class="fas fa-sliders-h"></i> Virtual Parameters ({{ count($virtualParams) }})
        </button>
        <button type="button" class="acs-tab-btn" onclick="switchAcsTab('uiconfig', this)">
            <i class="fas fa-table"></i> UI Layout &amp; Config
        </button>
        <button type="button" class="acs-tab-btn" onclick="switchAcsTab('permissions', this)">
            <i class="fas fa-user-shield"></i> Permissions &amp; Roles ({{ count($permissionsList) }})
        </button>
    </div>

    <!-- TAB 1: Synced CPE Devices -->
    <div id="acs-pane-devices" class="acs-pane active">
        <form id="bulkAcsForm" action="{{ route('acs-devices.bulk') }}" method="POST" style="margin:0;">
            @csrf
        </form>
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden;">
            <div
                style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                <div style="font-size: 15px; font-weight: 700; color: var(--text-primary);">Managed Routers &amp; ONTs</div>
                <form action="{{ route('acs-devices.index') }}" method="GET"
                    style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Search serial, MAC, IP, customer..."
                        style="padding: 8px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 13px; min-width: 220px;">
                    <select name="status"
                        style="padding: 8px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 13px;">
                        <option value="">All Status</option>
                        <option value="online" {{ request('status') === 'online' ? 'selected' : '' }}>Online</option>
                        <option value="offline" {{ request('status') === 'offline' ? 'selected' : '' }}>Offline</option>
                    </select>
                    <button type="submit"
                        style="padding: 8px 14px; background: rgba(99,102,241,0.2); color: #818cf8; border: 1px solid rgba(99,102,241,0.3); border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;">Filter</button>
                    @if(request('search') || request('status'))
                        <a href="{{ route('acs-devices.index') }}"
                            style="padding: 8px 12px; color: var(--text-muted); font-size: 13px; text-decoration: none;">Reset</a>
                    @endif
                </form>
            </div>

            <!-- Bulk Actions Bar -->
            <div id="acsBulkBar" class="acs-bulk-bar">
                <div style="font-size: 13px; font-weight: 700; color: var(--accent-blue);">
                    <span id="acsSelectedCount">0</span> CPE(s) selected
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="submit" form="bulkAcsForm" name="action" value="refresh"
                        style="padding: 6px 12px; background: rgba(16,185,129,0.16); color: var(--accent-green); border: 1px solid rgba(16,185,129,0.3); border-radius: 7px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                        <i class="fas fa-sync"></i> Refresh Selected
                    </button>
                    <button type="submit" form="bulkAcsForm" name="action" value="reboot"
                        onclick="return confirm('Reboot selected CPEs?');"
                        style="padding: 6px 12px; background: rgba(245,158,11,0.16); color: var(--accent-amber); border: 1px solid rgba(245,158,11,0.3); border-radius: 7px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                        <i class="fas fa-power-off"></i> Reboot Selected
                    </button>
                    <button type="submit" form="bulkAcsForm" name="action" value="delete"
                        onclick="return confirm('Remove selected CPEs from NetMon DB?');"
                        style="padding: 6px 12px; background: rgba(239,68,68,0.16); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.3); border-radius: 7px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                        <i class="fas fa-trash"></i> Delete Selected
                    </button>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr
                            style="border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 11.5px; text-transform: uppercase;">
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
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 14px 12px 14px 18px;">
                                    <input type="checkbox" class="acs-row-cb" name="device_ids[]" value="{{ $item->id }}"
                                        form="bulkAcsForm" onchange="updateAcsBulkBar()">
                                </td>
                                <td style="padding: 14px 16px;">
                                    <div style="font-weight: 700; color: var(--text-primary); font-size: 14px; font-family: monospace;">
                                        {{ $item->serial_number }}
                                    </div>
                                    <div style="color: var(--text-muted); font-size: 12px; margin-top: 2px;">
                                        {{ $item->manufacturer ?? 'Unknown' }} · {{ $item->model_name ?? 'CPE' }}
                                        @if($item->software_version)
                                            <span style="color:#64748b;margin-left:4px;">({{ $item->software_version }})</span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding: 14px 16px;">
                                    @if($item->subscriber)
                                        <div style="font-weight: 600; color: var(--text-primary); font-size: 13.5px;">
                                            {{ $item->subscriber->full_name }}
                                        </div>
                                        <a href="{{ route('subscribers.view', $item->subscriber->id) }}"
                                            style="color: var(--accent-blue); font-size: 12px; text-decoration: none;">{{ $item->subscriber->pppoe_username ?? $item->subscriber->username }}
                                            ↗</a>
                                    @else
                                        <span style="color: #64748b; font-size: 13px; font-style: italic;">Unassigned</span>
                                    @endif
                                </td>
                                <td style="padding: 14px 16px; font-family: monospace; font-size: 13px;">
                                    <div style="color: var(--text-primary);">{{ $item->ip_address ?? 'N/A' }}</div>
                                    <div style="color: var(--text-muted); font-size: 11.5px;">{{ $item->mac_address ?? 'N/A' }}</div>
                                </td>
                                <td style="padding: 14px 16px;">
                                    @if(strtolower($item->status) === 'online')
                                        <span class="acs-pill" style="background: rgba(34, 197, 94, 0.15); color: var(--accent-green);">●
                                            Online</span>
                                    @elseif(strtolower($item->status) === 'rebooting')
                                        <span class="acs-pill" style="background: rgba(234, 179, 8, 0.15); color: #facc15;"><i
                                                class="fas fa-sync fa-spin"></i> Rebooting</span>
                                    @else
                                        <span class="acs-pill" style="background: rgba(239, 68, 68, 0.15); color: var(--accent-red);">●
                                            Offline</span>
                                    @endif
                                </td>
                                <td style="padding: 14px 16px; color: var(--text-secondary); font-size: 13px;">
                                    {{ $item->last_inform ? $item->last_inform->diffForHumans() : 'Never' }}
                                </td>
                                <td style="padding: 6px 8px; text-align: right;">
                                    <div style="display: inline-flex; gap: 4px; flex-wrap: nowrap; align-items: center; justify-content: flex-end; white-space: nowrap;">
                                        <a href="{{ route('acs-devices.show', $item) }}" class="btn"
                                            style="height: 24px; min-height: 24px; padding: 0 8px; display: inline-flex; align-items: center; gap: 4px; line-height: 1; background: rgba(56, 189, 248, 0.12); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.25); border-radius: 6px; font-size: 0.72rem; font-weight: 600; text-decoration: none; white-space: nowrap;"><i
                                                class="fas fa-sliders-h"></i> Manage</a>
                                        <button type="button" title="Quick Wi-Fi Change"
                                            onclick="openQuickWifiModal('{{ route('acs-devices.quick-wifi', $item) }}', '{{ $item->serial_number }}')"
                                            style="height: 24px; min-height: 24px; padding: 0 7px; display: inline-flex; align-items: center; justify-content: center; background: rgba(168,85,247,0.12); color: var(--accent-purple); border: 1px solid rgba(168,85,247,0.25); border-radius: 6px; cursor: pointer; font-size: 0.72rem;"><i
                                                class="fas fa-wifi"></i></button>
                                        <form action="{{ route('acs-devices.refresh', $item) }}" method="POST"
                                            style="margin:0;">
                                            @csrf
                                            <button type="submit" title="Sync Params"
                                                style="height: 24px; min-height: 24px; padding: 0 7px; display: inline-flex; align-items: center; justify-content: center; background: rgba(16,185,129,0.12); color: var(--accent-green); border: 1px solid rgba(16,185,129,0.25); border-radius: 6px; cursor: pointer; font-size: 0.72rem;"><i
                                                    class="fas fa-sync"></i></button>
                                        </form>
                                        <form action="{{ route('acs-devices.reboot', $item) }}" method="POST" style="margin:0;"
                                            onsubmit="return confirm('Reboot {{ $item->serial_number }}?');">
                                            @csrf
                                            <button type="submit" title="Reboot CPE"
                                                style="height: 24px; min-height: 24px; padding: 0 7px; display: inline-flex; align-items: center; justify-content: center; background: rgba(245,158,11,0.12); color: var(--accent-amber); border: 1px solid rgba(245,158,11,0.25); border-radius: 6px; cursor: pointer; font-size: 0.72rem;"><i
                                                    class="fas fa-power-off"></i></button>
                                        </form>
                                        <a href="{{ route('acs-devices.edit', $item) }}" class="btn" title="Edit Device"
                                            style="height: 24px; min-height: 24px; padding: 0 7px; display: inline-flex; align-items: center; justify-content: center; line-height: 1; background: rgba(148,163,184,0.1); color: var(--text-secondary); border: 1px solid var(--border-color); border-radius: 6px; text-decoration: none; font-size: 0.72rem;"><i
                                                class="fas fa-pen"></i></a>
                                        <form action="{{ route('acs-devices.destroy', $item) }}" method="POST" style="margin:0;"
                                            onsubmit="return confirm('Delete {{ $item->serial_number }}?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" title="Delete Device"
                                                style="height: 24px; min-height: 24px; padding: 0 7px; display: inline-flex; align-items: center; justify-content: center; background: rgba(239,68,68,0.1); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.2); border-radius: 6px; cursor: pointer; font-size: 0.72rem;"><i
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
                                        style="color:var(--accent-blue);">{{ $genie['cwmp_url'] }}</code> and click <strong>Sync from
                                        GenieACS</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div style="padding: 14px 20px; border-top: 1px solid var(--border-color);">
                    {{ $items->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 2: Live GenieACS Devices -->
    <div id="acs-pane-live" class="acs-pane">
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden;">
            <div
                style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div style="font-size: 15px; font-weight: 700; color: var(--text-primary);">Direct Live GenieACS Registry</div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <form action="{{ route('acs-devices.genie.refresh-all') }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit"
                            style="padding: 7px 14px; background: rgba(16,185,129,0.14); color: var(--accent-green); border: 1px solid rgba(16,185,129,0.3); border-radius: 8px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                            <i class="fas fa-sync"></i> Refresh All Live CPEs
                        </button>
                    </form>
                    <form action="{{ route('acs-devices.sync') }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit"
                            style="padding: 7px 14px; background: rgba(56,189,248,0.14); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.3); border-radius: 8px; cursor: pointer; font-size: 12.5px; font-weight: 600;">
                            Import All to NetMon Pro
                        </button>
                    </form>
                </div>
            </div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr
                            style="border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 11.5px; text-transform: uppercase;">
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
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 18px;">
                                    <div style="font-family: monospace; font-weight: 700; color: var(--text-primary);">{{ $ld['serial'] }}
                                    </div>
                                    <div style="font-family: monospace; font-size: 11.5px; color: #64748b;">{{ $ld['id'] }}
                                    </div>
                                </td>
                                <td style="padding: 12px 18px; color: var(--text-secondary);">
                                    <div>{{ $ld['manufacturer'] }} · {{ $ld['model'] }}</div>
                                    <div style="font-size: 11.5px; color: var(--text-muted);">FW: {{ $ld['sw_version'] ?? 'N/A' }}</div>
                                </td>
                                <td style="padding: 12px 18px; font-family: monospace; font-size: 12.5px;">
                                    <div style="color:var(--text-primary);">{{ $ld['wan_ip'] ?? 'N/A' }}</div>
                                    <div style="color:var(--accent-blue);font-size:11.5px;">{{ $ld['pppoe_user'] ?? 'No PPPoE user' }}
                                    </div>
                                </td>
                                <td style="padding: 12px 18px; font-size: 12.5px;">
                                    <span
                                        style="color: {{ $rxColor }}; font-weight: 700;">{{ $rx !== null ? $rx . ' dBm' : 'N/A' }}</span>
                                    <div style="font-size: 11.5px; color: var(--text-muted);">Clients: {{ $ld['active_hosts'] ?? 'N/A' }}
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
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden;">
            <div
                style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); font-size: 15px; font-weight: 700; color: var(--text-primary);">
                Queued GenieACS Tasks</div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr
                            style="border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 11.5px; text-transform: uppercase;">
                            <th style="padding: 12px 20px; text-align: left;">Device</th>
                            <th style="padding: 12px 20px; text-align: left;">Task</th>
                            <th style="padding: 12px 20px; text-align: left;">Queued At</th>
                            <th style="padding: 12px 20px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($genie['tasks'] as $t)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 20px; font-family: monospace; color: var(--text-primary);">
                                    {{ $t['device'] ?? '-' }}
                                </td>
                                <td style="padding: 12px 20px;"><span class="acs-pill"
                                        style="background:rgba(129,140,248,0.14);color:#818cf8;">{{ $t['name'] ?? 'task' }}</span>
                                </td>
                                <td style="padding: 12px 20px; color: var(--text-muted); font-size: 13px;">
                                    {{ isset($t['timestamp']) ? \Carbon\Carbon::parse($t['timestamp'])->diffForHumans() : '-' }}
                                </td>
                                <td style="padding: 12px 20px; text-align: right;">
                                    @if(!empty($t['_id']))
                                        <form action="{{ route('acs-devices.genie.tasks.destroy', $t['_id']) }}" method="POST"
                                            style="margin:0;">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                style="padding: 5px 10px; background: rgba(239,68,68,0.12); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; cursor: pointer; font-size: 12px;">Cancel</button>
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
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden;">
            <div
                style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                <div style="font-size: 15px; font-weight: 700; color: var(--text-primary);">GenieACS Fault Log</div>
                @if(count($genie['faults']) > 0)
                    <form action="{{ route('acs-devices.genie.faults.clear') }}" method="POST" style="margin:0;"
                        onsubmit="return confirm('Clear all TR-069 faults from GenieACS?');">
                        @csrf @method('DELETE')
                        <button type="submit"
                            style="padding: 6px 12px; background: rgba(239,68,68,0.14); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.3); border-radius: 8px; cursor: pointer; font-size: 12.5px; font-weight: 600;">Clear
                            All Faults</button>
                    </form>
                @endif
            </div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr
                            style="border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 11.5px; text-transform: uppercase;">
                            <th style="padding: 12px 20px; text-align: left;">Device</th>
                            <th style="padding: 12px 20px; text-align: left;">Fault Code / Message</th>
                            <th style="padding: 12px 20px; text-align: left;">Retries</th>
                            <th style="padding: 12px 20px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($genie['faults'] as $f)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 20px; font-family: monospace; color: var(--text-primary);">
                                    {{ $f['device'] ?? '-' }}
                                </td>
                                <td style="padding: 12px 20px; color: var(--accent-red); font-size: 13px;">
                                    <strong>{{ $f['code'] ?? 'Fault' }}</strong> —
                                    {{ $f['message'] ?? data_get($f, 'detail.faultString', '') }}
                                </td>
                                <td style="padding: 12px 20px; color: var(--text-muted);">{{ $f['retries'] ?? 0 }}</td>
                                <td style="padding: 12px 20px; text-align: right;">
                                    @if(!empty($f['_id']))
                                        <form action="{{ route('acs-devices.genie.faults.destroy', $f['_id']) }}" method="POST"
                                            style="margin:0;">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                style="padding: 5px 10px; background: rgba(239,68,68,0.12); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; cursor: pointer; font-size: 12px;">Clear</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 40px; text-align: center; color: var(--accent-green);">No active TR-069
                                    faults.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 5: Presets Studio (Visual Preset Creator / Editor) -->
    <div id="acs-pane-presets" class="acs-pane">
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                <div>
                    <h3 style="margin: 0; font-size: 18px; color: var(--text-primary);"><i class="fas fa-magic"
                            style="color:#a855f7;margin-right:8px;"></i>Visual Presets Studio</h3>
                    <p style="margin: 4px 0 0; font-size: 13px; color: var(--text-muted);">Full GUI management for GenieACS Presets:
                        automated triggers, events, device targeting, parameter updates, tags, and provisions.</p>
                </div>
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <div style="position: relative;">
                        <input type="text" id="presetSearchInput" onkeyup="filterPresetsList()"
                            placeholder="Search presets..."
                            style="padding: 8px 12px 8px 32px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 12.5px; width: 200px;">
                        <i class="fas fa-search"
                            style="position: absolute; left: 10px; top: 11px; color: #64748b; font-size: 12px;"></i>
                    </div>
                    <button type="button" onclick="openPresetModal()"
                        style="padding: 9px 18px; background: linear-gradient(135deg, #a855f7, #6366f1); color: #fff; border: none; border-radius: 9px; cursor: pointer; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 7px; box-shadow: 0 4px 14px rgba(168,85,247,0.35);">
                        <i class="fas fa-plus"></i> New Preset
                    </button>
                </div>
            </div>

            <!-- Stats Bar -->
            <div
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 20px;">
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 12px 16px;">
                    <div style="font-size: 11.5px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Total
                        Presets</div>
                    <div style="font-size: 22px; font-weight: 800; color: var(--text-primary); margin-top: 2px;">
                        {{ count($presetsList) }}
                    </div>
                </div>
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 12px 16px;">
                    <div style="font-size: 11.5px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Bootstrap
                        Presets</div>
                    <div style="font-size: 22px; font-weight: 800; color: var(--accent-blue); margin-top: 2px;">
                        {{ collect($presetsList)->filter(fn($p) => isset($p['events']['0 BOOTSTRAP']))->count() }}
                    </div>
                </div>
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 12px 16px;">
                    <div style="font-size: 11.5px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Active
                        Channels</div>
                    <div style="font-size: 22px; font-weight: 800; color: #a855f7; margin-top: 2px;">
                        {{ collect($presetsList)->pluck('channel')->unique()->count() }}
                    </div>
                </div>
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 12px 16px;">
                    <div style="font-size: 11.5px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Targeted
                        Filters</div>
                    <div style="font-size: 22px; font-weight: 800; color: var(--accent-green); margin-top: 2px;">
                        {{ collect($presetsList)->filter(fn($p) => !empty(trim((string) ($p['precondition'] ?? ''))))->count() }}
                    </div>
                </div>
            </div>

            <!-- Presets Grid -->
            <div id="presetsGrid"
                style="display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 16px;">
                @forelse($presetsList as $p)
                    @php
                        $pid = $p['_id'] ?? 'unknown';
                        $weight = (int) ($p['weight'] ?? 0);
                        $channel = $p['channel'] ?? 'default';
                        $events = is_array($p['events'] ?? null) ? array_keys($p['events']) : (is_string($p['events'] ?? null) ? explode(',', $p['events']) : []);
                        $precond = trim((string) ($p['precondition'] ?? ''));
                        $configs = is_array($p['configurations'] ?? null) ? $p['configurations'] : [];

                        $weightColor = $weight >= 10 ? '#c084fc' : ($weight > 0 ? '#38bdf8' : '#94a3b8');
                        $weightBg = $weight >= 10 ? 'rgba(168,85,247,0.16)' : ($weight > 0 ? 'rgba(56,189,248,0.14)' : 'rgba(148,163,184,0.12)');
                    @endphp
                    <div class="preset-card-item" data-preset-id="{{ strtolower($pid) }}"
                        data-channel="{{ strtolower($channel) }}"
                        style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 14px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.2s ease;">
                        <div>
                            <!-- Header -->
                            <div
                                style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                                <div>
                                    <div
                                        style="font-weight: 800; color: var(--text-primary); font-size: 16px; font-family: monospace; letter-spacing: -0.3px;">
                                        {{ $pid }}
                                    </div>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Channel: <strong
                                            style="color:var(--accent-blue);">{{ $channel }}</strong></div>
                                </div>
                                <span class="acs-pill"
                                    style="background: {{ $weightBg }}; color: {{ $weightColor }}; font-weight: 700; font-size: 11.5px;">
                                    Weight {{ $weight }}
                                </span>
                            </div>

                            <!-- Events Chips -->
                            <div style="margin-bottom: 10px;">
                                <div style="font-size: 11.5px; color: var(--text-muted); font-weight: 600; margin-bottom: 4px;">Trigger
                                    Events:</div>
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    @if(count($events) > 0)
                                        @foreach($events as $ev)
                                            <span
                                                style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 7px; background: rgba(56,189,248,0.12); color: var(--accent-blue); border-radius: 5px; font-size: 11px; font-weight: 600;">
                                                <i class="fas fa-bolt" style="font-size: 9px;"></i> {{ $ev }}
                                            </span>
                                        @endforeach
                                    @else
                                        <span
                                            style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 7px; background: rgba(148,163,184,0.12); color: var(--text-secondary); border-radius: 5px; font-size: 11px; font-style: italic;">
                                            <i class="fas fa-asterisk" style="font-size: 9px;"></i> All Informs (Catch-All)
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Target Filter Precondition -->
                            <div style="margin-bottom: 12px;">
                                <div style="font-size: 11.5px; color: var(--text-muted); font-weight: 600; margin-bottom: 4px;">Device
                                    Targeting:</div>
                                @if($precond)
                                    <div
                                        style="background: var(--surface-subtle); border: 1px solid rgba(251,191,36,0.25); border-radius: 6px; padding: 6px 10px; font-family: monospace; font-size: 11.5px; color: var(--accent-amber); word-break: break-all;">
                                        {{ $precond }}
                                    </div>
                                @else
                                    <div
                                        style="background: var(--surface-subtle); border: 1px dashed var(--border-color); border-radius: 6px; padding: 5px 10px; font-size: 11.5px; color: #64748b;">
                                        <i class="fas fa-globe" style="margin-right: 4px;"></i> All Devices (Unconditional)
                                    </div>
                                @endif
                            </div>

                            <!-- Configurations / Actions -->
                            <div>
                                <div style="font-size: 11.5px; color: var(--text-muted); font-weight: 600; margin-bottom: 6px;">
                                    Actions Executed ({{ count($configs) }}):
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 5px;">
                                    @forelse($configs as $cfg)
                                        @php $cfgType = $cfg['type'] ?? 'provision'; @endphp
                                        <div
                                            style="display: flex; align-items: center; justify-content: space-between; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; padding: 5px 9px; font-size: 11.5px;">
                                            @if($cfgType === 'provision')
                                                <div style="color: var(--accent-green); display: inline-flex; align-items: center; gap: 6px;">
                                                    <i class="fas fa-file-code" style="color: var(--accent-green);"></i>
                                                    <span>Run Provision: <strong>{{ $cfg['name'] ?? 'default' }}</strong></span>
                                                </div>
                                                @if(!empty($cfg['args']))
                                                    <span
                                                        style="font-size: 10.5px; color: var(--text-muted); font-family: monospace;">({{ $cfg['args'] }})</span>
                                                @endif
                                            @elseif($cfgType === 'value')
                                                <div
                                                    style="color: var(--accent-blue); display: inline-flex; align-items: center; gap: 6px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 85%;">
                                                    <i class="fas fa-pen-nib"></i>
                                                    <span>Set <code>{{ \Illuminate\Support\Str::limit($cfg['name'] ?? '', 28) }}</code>
                                                        = <strong>{{ $cfg['value'] ?? '' }}</strong></span>
                                                </div>
                                            @elseif($cfgType === 'age')
                                                <div style="color: var(--accent-amber); display: inline-flex; align-items: center; gap: 6px;">
                                                    <i class="fas fa-stopwatch"></i>
                                                    <span>Refresh:
                                                        <code>{{ \Illuminate\Support\Str::limit($cfg['name'] ?? '', 25) }}</code>
                                                        ({{ $cfg['age'] ?? 0 }}s)</span>
                                                </div>
                                            @elseif($cfgType === 'add_tag')
                                                <div style="color: var(--accent-purple); display: inline-flex; align-items: center; gap: 6px;">
                                                    <i class="fas fa-tag"></i>
                                                    <span>+ Tag: <strong>{{ $cfg['tag'] ?? '' }}</strong></span>
                                                </div>
                                            @elseif($cfgType === 'remove_tag')
                                                <div style="color: var(--accent-red); display: inline-flex; align-items: center; gap: 6px;">
                                                    <i class="fas fa-backspace"></i>
                                                    <span>- Tag: <strong>{{ $cfg['tag'] ?? '' }}</strong></span>
                                                </div>
                                            @elseif($cfgType === 'reboot')
                                                <div style="color: var(--accent-red); display: inline-flex; align-items: center; gap: 6px;">
                                                    <i class="fas fa-power-off"></i>
                                                    <span>Reboot Device</span>
                                                </div>
                                            @elseif($cfgType === 'factory_reset')
                                                <div style="color: #ef4444; display: inline-flex; align-items: center; gap: 6px;">
                                                    <i class="fas fa-redo"></i>
                                                    <span>Factory Reset Device</span>
                                                </div>
                                            @elseif($cfgType === 'download')
                                                <div style="color: var(--accent-blue); display: inline-flex; align-items: center; gap: 6px;">
                                                    <i class="fas fa-cloud-download-alt"></i>
                                                    <span>Download: {{ \Illuminate\Support\Str::limit($cfg['url'] ?? '', 25) }}</span>
                                                </div>
                                            @else
                                                <div style="color: var(--text-secondary);">{{ ucfirst($cfgType) }}</div>
                                            @endif
                                        </div>
                                    @empty
                                        <div style="font-size: 11.5px; color: #64748b; font-style: italic;">No actions defined.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- Card Footer Actions -->
                        <div
                            style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                            <button type="button" onclick="clonePreset({{ json_encode($p) }})"
                                style="padding: 5px 9px; background: rgba(148,163,184,0.12); color: var(--text-secondary); border: 1px solid var(--border-color); border-radius: 6px; cursor: pointer; font-size: 11.5px; font-weight: 600;"
                                title="Clone preset as a template">
                                <i class="fas fa-clone"></i> Clone
                            </button>
                            <div style="display: flex; gap: 6px;">
                                <button type="button" onclick="editPreset({{ json_encode($p) }})"
                                    style="padding: 5px 12px; background: rgba(56,189,248,0.14); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.28); border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                                    <i class="fas fa-edit"></i> Edit GUI
                                </button>
                                <form action="{{ route('acs-devices.genie.presets.destroy', $pid) }}" method="POST"
                                    style="margin:0;"
                                    onsubmit="return confirm('Permanently delete preset {{ $pid }} from GenieACS?');">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                        style="padding: 5px 10px; background: rgba(239,68,68,0.12); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; cursor: pointer; font-size: 12px;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div
                        style="grid-column: 1 / -1; background: var(--card-bg); border: 1px dashed var(--border-color); border-radius: 12px; padding: 40px; text-align: center; color: #64748b;">
                        <i class="fas fa-magic"
                            style="font-size: 32px; color: #475569; margin-bottom: 12px; display: block;"></i>
                        <div style="font-size: 16px; font-weight: 600; color: var(--text-secondary);">No Presets Found</div>
                        <p style="margin: 4px 0 16px; font-size: 13px;">Create automated workflows to configure Wi-Fi, optical
                            thresholds, and provisions on device inform.</p>
                        <button type="button" onclick="openPresetModal()"
                            style="padding: 8px 16px; background: linear-gradient(135deg, #a855f7, #6366f1); color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">+
                            Create First Preset</button>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- TAB 6: Provisions Studio (Visual Script Editor) -->
    <div id="acs-pane-provisions" class="acs-pane">
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 20px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                <div>
                    <h3 style="margin: 0; font-size: 17px; color: var(--text-primary);"><i class="fas fa-code"
                            style="color:var(--accent-blue);margin-right:8px;"></i>Provisions Studio</h3>
                    <p style="margin: 4px 0 0; font-size: 13px; color: var(--text-muted);">Review, deploy, and customize CWMP
                        provisioning logic with live syntax preview.</p>
                </div>
                <button type="button" onclick="openProvisionModal()"
                    style="padding: 9px 16px; background: linear-gradient(135deg, #0ea5e9, #6366f1); color: #fff; border: none; border-radius: 9px; cursor: pointer; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 7px; box-shadow: 0 4px 12px rgba(14,165,233,0.3);">
                    <i class="fas fa-plus"></i> New Provision
                </button>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 14px;">
                @forelse($provisionsList as $pr)
                    @php
                        $prId = $pr['_id'] ?? 'unknown';
                        $script = $pr['script'] ?? '';
                        $isCore = in_array($prId, ['default', 'inform', 'bootstrap'], true);
                    @endphp
                    <div
                        style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div
                                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <div
                                    style="font-weight: 800; color: {{ $isCore ? '#38bdf8' : '#f8fafc' }}; font-size: 15px; font-family: monospace;">
                                    {{ $prId }}
                                </div>
                                <span class="acs-pill"
                                    style="background: {{ $isCore ? 'rgba(56,189,248,0.16)' : 'rgba(168,85,247,0.16)' }}; color: {{ $isCore ? '#38bdf8' : '#c084fc' }};">
                                    {{ $isCore ? 'Core Engine' : 'Automation' }}
                                </span>
                            </div>
                            <div class="code-preview-box">{{ Str::limit($script, 260) }}</div>
                        </div>

                        <div
                            style="display: flex; justify-content: flex-end; gap: 6px; margin-top: 14px; padding-top: 10px; border-top: 1px solid var(--border-color);">
                            <button type="button" onclick="editProvision({{ json_encode($prId) }}, {{ json_encode($script) }})"
                                style="padding: 5px 12px; background: rgba(56,189,248,0.12); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.25); border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600;">
                                <i class="fas fa-edit"></i> Edit Script
                            </button>
                            @if(!$isCore)
                                <form action="{{ route('acs-devices.genie.provisions.destroy', $prId) }}" method="POST"
                                    style="margin:0;" onsubmit="return confirm('Delete provision {{ $prId }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                        style="padding: 5px 10px; background: rgba(239,68,68,0.12); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; cursor: pointer; font-size: 12px;">Delete</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="color: #64748b; padding: 20px;">No provisions found.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- TAB 7: Virtual Parameters Studio -->
    <div id="acs-pane-vparams" class="acs-pane">
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 20px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
                <div>
                    <h3 style="margin: 0; font-size: 17px; color: var(--text-primary);"><i class="fas fa-sliders-h"
                            style="color:#10b981;margin-right:8px;"></i>Virtual Parameters Studio</h3>
                    <p style="margin: 4px 0 0; font-size: 13px; color: var(--text-muted);">Universal vendor-normalized parameters
                        across TR-098 and TR-181 data models.</p>
                </div>
                <button type="button" onclick="openVpModal()"
                    style="padding: 9px 16px; background: linear-gradient(135deg, #10b981, #0ea5e9); color: #fff; border: none; border-radius: 9px; cursor: pointer; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; gap: 7px; box-shadow: 0 4px 12px rgba(16,185,129,0.3);">
                    <i class="fas fa-plus"></i> New Virtual Parameter
                </button>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 14px;">
                @forelse($virtualParams as $vp)
                    @php
                        $vpId = $vp['_id'] ?? 'unknown';
                        $vpScript = $vp['script'] ?? '';
                    @endphp
                    <div
                        style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div
                                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <div style="font-weight: 800; color: var(--accent-green); font-size: 14.5px; font-family: monospace;">
                                    VirtualParameters.{{ $vpId }}</div>
                                <span class="acs-pill" style="background: rgba(34,197,94,0.16); color: var(--accent-green);">Active</span>
                            </div>
                            <div class="code-preview-box">{{ Str::limit($vpScript, 260) }}</div>
                        </div>

                        <div
                            style="display: flex; justify-content: flex-end; gap: 6px; margin-top: 14px; padding-top: 10px; border-top: 1px solid var(--border-color);">
                            <button type="button" onclick="editVp({{ json_encode($vpId) }}, {{ json_encode($vpScript) }})"
                                style="padding: 5px 12px; background: rgba(56,189,248,0.12); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.25); border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600;">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <form action="{{ route('acs-devices.genie.vp.destroy', $vpId) }}" method="POST" style="margin:0;"
                                onsubmit="return confirm('Delete VirtualParameter {{ $vpId }}?');">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    style="padding: 5px 10px; background: rgba(239,68,68,0.12); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; cursor: pointer; font-size: 12px;">Delete</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div style="color: #64748b; padding: 20px;">No virtual parameters configured.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- TAB 8: UI Layout & Page Configurator -->
    <div id="acs-pane-uiconfig" class="acs-pane">
        <div class="glass-card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 22px;">
            <div style="margin-bottom: 20px;">
                <h3 style="margin: 0; font-size: 18px; color: var(--text-primary);"><i class="fas fa-desktop"
                        style="color:#0ea5e9;margin-right:8px;"></i>GenieACS Visual Layout Configurator</h3>
                <p style="margin: 4px 0 0; font-size: 13.5px; color: var(--text-muted);">Adjust page size, table view attributes, and
                    overview analytics without viewing flattened dot-notation keys.</p>
            </div>

            <!-- Page Size Card -->
            <div
                style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 18px; margin-bottom: 18px;">
                <form action="{{ route('acs-devices.genie.page-size') }}" method="POST"
                    style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin: 0;">
                    @csrf
                    <div>
                        <div style="font-weight: 700; color: var(--text-primary); font-size: 14.5px;">Default Devices Per Page</div>
                        <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">Number of ONTs/routers listed
                            before paginating on <code>http://103.136.37.130:3000/#!/devices</code>.</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <select name="page_size"
                            style="padding: 8px 14px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 13px; font-weight: 600;">
                            <option value="10">10 devices</option>
                            <option value="25">25 devices</option>
                            <option value="50" selected>50 devices (Recommended)</option>
                            <option value="100">100 devices</option>
                            <option value="200">200 devices</option>
                        </select>
                        <button type="submit"
                            style="padding: 8px 16px; background: linear-gradient(135deg, #0ea5e9, #6366f1); color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 13px;">Save</button>
                    </div>
                </form>
            </div>

            <!-- Overview & Devices Table Summary -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 18px;">
                    <div style="font-weight: 700; color: var(--accent-blue); font-size: 14.5px; margin-bottom: 8px;">
                        <i class="fas fa-chart-pie" style="margin-right:6px;"></i>Active Overview Groups
                    </div>
                    <ul style="margin: 0; padding-left: 20px; color: var(--text-secondary); font-size: 13px; line-height: 1.8;">
                        <li><strong>Connectivity &amp; Health:</strong> Online Status, Inform Freshness, Uptime</li>
                        <li><strong>WAN, Wi-Fi &amp; PPPoE:</strong> Link Status, PPPoE User, Optical RX Signal, WLAN Radio
                        </li>
                        <li><strong>TR-069 &amp; Fleet Inventory:</strong> Periodic Inform, Firmware Known, Provisioning
                            Tags</li>
                    </ul>
                </div>

                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 18px;">
                    <div style="font-weight: 700; color: var(--accent-green); font-size: 14.5px; margin-bottom: 8px;">
                        <i class="fas fa-columns" style="margin-right:6px;"></i>Configured Devices Columns (13)
                    </div>
                    <p style="margin: 0 0 10px; font-size: 12.5px; color: var(--text-muted);">Columns displayed on
                        <code>#!/devices</code>:
                    </p>
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">Serial Number</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">Status /
                            Inform</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">PPPoE User</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">WAN IP</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">MAC Address</span>
                        <span class="acs-pill" style="background:rgba(34,197,94,0.12);color:var(--accent-green);">Optical RX
                            (dBm)</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">Wi-Fi SSID</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">Clients</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">Vendor</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">Model</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">Hardware</span>
                        <span class="acs-pill" style="background:rgba(56,189,248,0.12);color:var(--accent-blue);">Firmware</span>
                        <span class="acs-pill" style="background:rgba(168,85,247,0.12);color:var(--accent-purple);">Tags</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Wi-Fi Modal -->
    <div id="quickWifiModal" class="acs-modal-backdrop" onclick="if(event.target === this) closeQuickWifiModal()">
        <div
            style="background: var(--surface-subtle); border: 1px solid var(--border-color); border-radius: 16px; padding: 22px; width: 100%; max-width: 420px; box-shadow: 0 20px 45px rgba(0,0,0,0.45);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h3 style="margin:0;color:var(--text-primary);font-size:17px;">Quick Wi-Fi Update — <span id="qwSerial"
                        style="color:var(--accent-blue);font-family:monospace;"></span></h3>
                <button type="button" onclick="closeQuickWifiModal()"
                    style="background:transparent;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;">&times;</button>
            </div>
            <form id="quickWifiForm" method="POST">
                @csrf
                <div style="margin-bottom: 12px;">
                    <label style="display:block;font-size:12.5px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">WLAN
                        Index</label>
                    <select name="wlan_idx"
                        style="width:100%;padding:9px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--text-primary);">
                        <option value="1">2.4 GHz (WLANConfiguration.1)</option>
                        <option value="5">5 GHz (WLANConfiguration.5)</option>
                    </select>
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display:block;font-size:12.5px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">New Wi-Fi
                        SSID</label>
                    <input type="text" name="ssid" required maxlength="32" placeholder="Enter Wi-Fi Name"
                        style="width:100%;padding:9px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--text-primary);box-sizing:border-box;">
                </div>
                <div style="margin-bottom: 16px;">
                    <label style="display:block;font-size:12.5px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">New
                        Password (optional, min 8 chars)</label>
                    <input type="text" name="password" minlength="8" maxlength="63"
                        placeholder="Leave blank to keep existing password"
                        style="width:100%;padding:9px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--text-primary);box-sizing:border-box;">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" onclick="closeQuickWifiModal()"
                        style="padding:9px 14px;background:rgba(148,163,184,0.12);color:var(--text-secondary);border:none;border-radius:8px;cursor:pointer;font-weight:600;">Cancel</button>
                    <button type="submit"
                        style="padding:9px 16px;background:linear-gradient(135deg,#0ea5e9,#6366f1);color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:700;">Push
                        to CPE</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Preset Modal (Comprehensive Multi-Action GUI Builder) -->
    <div id="presetModal" class="acs-modal-backdrop" onclick="if(event.target === this) closePresetModal()">
        <div
            style="background: var(--surface-subtle); border: 1px solid var(--border-color); border-radius: 18px; padding: 24px; width: 100%; max-width: 820px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 60px rgba(0,0,0,0.65);">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div>
                    <h3 id="pmTitle"
                        style="margin:0;color:var(--text-primary);font-size:19px;font-weight:800;display:flex;align-items:center;gap:8px;">
                        <i class="fas fa-magic" style="color:#a855f7;"></i> <span>New Automation Preset</span>
                    </h3>
                    <p style="margin: 3px 0 0; font-size: 12.5px; color: var(--text-muted);">Visually configure event triggers, device
                        targeting filters, and execution actions synced to GenieACS NBI.</p>
                </div>
                <button type="button" onclick="closePresetModal()"
                    style="background:transparent;border:none;color:var(--text-muted);font-size:22px;cursor:pointer;line-height:1;">&times;</button>
            </div>

            <form id="presetForm" action="{{ route('acs-devices.genie.presets.store') }}" method="POST"
                onsubmit="return preparePresetSubmission()">
                @csrf
                <input type="hidden" name="configurations_json" id="pmConfigurationsJson">

                <!-- SECTION 1: Identity & Priority -->
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; margin-bottom: 16px;">
                    <div
                        style="font-size: 13.5px; font-weight: 700; color: var(--text-primary); margin-bottom: 12px; display: flex; align-items: center; gap: 6px;">
                        <span
                            style="width: 20px; height: 20px; background: rgba(168,85,247,0.2); color: var(--accent-purple); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">1</span>
                        Preset Identity &amp; Concurrency Channel
                    </div>
                    <div style="display: grid; grid-template-columns: 2fr 1fr 1.5fr; gap: 12px;">
                        <div>
                            <label
                                style="display:block;font-size:12px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">Preset
                                Identifier <span style="color:var(--accent-red);">*</span></label>
                            <input type="text" id="pmId" name="id" required placeholder="e.g. optical_warning, wifi_auto"
                                style="width:100%;padding:9px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--text-primary);box-sizing:border-box;font-family:monospace;font-size:13px;"
                                oninput="syncPresetPayload()">
                        </div>
                        <div>
                            <label
                                style="display:block;font-size:12px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">Weight
                                (Priority)</label>
                            <input type="number" id="pmWeight" name="weight" value="0"
                                style="width:100%;padding:9px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--text-primary);box-sizing:border-box;font-size:13px;"
                                oninput="syncPresetPayload()">
                            <div style="display: flex; gap: 4px; margin-top: 4px;">
                                <button type="button" onclick="setPmWeight(0)"
                                    style="padding: 2px 5px; background: var(--surface-subtle); color: var(--text-muted); border: none; border-radius: 3px; font-size: 10px; cursor: pointer;">0</button>
                                <button type="button" onclick="setPmWeight(5)"
                                    style="padding: 2px 5px; background: rgba(56,189,248,0.12); color: var(--accent-blue); border: none; border-radius: 3px; font-size: 10px; cursor: pointer;">5</button>
                                <button type="button" onclick="setPmWeight(10)"
                                    style="padding: 2px 5px; background: rgba(168,85,247,0.15); color: var(--accent-purple); border: none; border-radius: 3px; font-size: 10px; cursor: pointer;">10</button>
                                <button type="button" onclick="setPmWeight(50)"
                                    style="padding: 2px 5px; background: rgba(239,68,68,0.15); color: var(--accent-red); border: none; border-radius: 3px; font-size: 10px; cursor: pointer;">50</button>
                            </div>
                        </div>
                        <div>
                            <label
                                style="display:block;font-size:12px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">Rate
                                Limiting Channel</label>
                            <input type="text" id="pmChannel" name="channel" value="default" list="pmChannelList"
                                placeholder="e.g. default, bootstrap"
                                style="width:100%;padding:9px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--text-primary);box-sizing:border-box;font-size:13px;"
                                oninput="syncPresetPayload()">
                            <datalist id="pmChannelList">
                                <option value="default">Default Concurrency</option>
                                <option value="bootstrap">Bootstrap Queue</option>
                                <option value="inform">Routine Inform Channel</option>
                                <option value="reboot">Reboot Channel</option>
                                <option value="firmware">Firmware Update Channel</option>
                                <option value="optical">Optical Power Monitor</option>
                            </datalist>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: Trigger Events Matrix -->
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; margin-bottom: 16px;">
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 8px;">
                        <div
                            style="font-size: 13.5px; font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 6px;">
                            <span
                                style="width: 20px; height: 20px; background: rgba(56,189,248,0.2); color: var(--accent-blue); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">2</span>
                            Trigger Events (TR-069 Inform Codes)
                        </div>
                        <div style="display: flex; gap: 6px;">
                            <button type="button" onclick="setPmEventsAll(true)"
                                style="padding: 3px 8px; background: rgba(56,189,248,0.12); color: var(--accent-blue); border: none; border-radius: 4px; font-size: 11px; cursor: pointer; font-weight: 600;">Check
                                All</button>
                            <button type="button" onclick="setPmEventsAll(false)"
                                style="padding: 3px 8px; background: var(--surface-subtle); color: var(--text-secondary); border: none; border-radius: 4px; font-size: 11px; cursor: pointer;">Clear
                                All</button>
                            <button type="button" onclick="setPmEventsBootOnly()"
                                style="padding: 3px 8px; background: rgba(34,197,94,0.12); color: var(--accent-green); border: none; border-radius: 4px; font-size: 11px; cursor: pointer; font-weight: 600;">Boot
                                Only</button>
                            <button type="button" onclick="setPmEventsPeriodicOnly()"
                                style="padding: 3px 8px; background: rgba(168,85,247,0.12); color: var(--accent-purple); border: none; border-radius: 4px; font-size: 11px; cursor: pointer; font-weight: 600;">Periodic
                                Only</button>
                        </div>
                    </div>

                    <div
                        style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; background: var(--card-bg); padding: 12px; border-radius: 10px; border: 1px solid var(--border-color);">
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="0 BOOTSTRAP" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>0 BOOTSTRAP</strong> <span style="color:var(--text-muted);font-size:11px;">(First
                                    Inform)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="1 BOOT" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>1 BOOT</strong> <span style="color:var(--text-muted);font-size:11px;">(Reboot/Power
                                    cycle)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="2 PERIODIC" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>2 PERIODIC</strong> <span
                                    style="color:var(--text-muted);font-size:11px;">(Heartbeat)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="3 SCHEDULED" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>3 SCHEDULED</strong> <span
                                    style="color:var(--text-muted);font-size:11px;">(Scheduled)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="4 VALUE CHANGE" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>4 VALUE CHANGE</strong> <span
                                    style="color:var(--text-muted);font-size:11px;">(Monitored)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="5 KICKED" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>5 KICKED</strong> <span style="color:var(--text-muted);font-size:11px;">(Web
                                    Kick)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="6 CONNECTION REQUEST" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>6 CONNECTION REQ</strong> <span style="color:var(--text-muted);font-size:11px;">(ACS
                                    Polled)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="7 TRANSFER COMPLETE" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>7 TRANSFER COMPL</strong> <span
                                    style="color:var(--text-muted);font-size:11px;">(Download)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="8 DIAGNOSTICS COMPLETE" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>8 DIAGNOSTICS</strong> <span
                                    style="color:var(--text-muted);font-size:11px;">(Ping/Traceroute)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="M Reboot" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>M Reboot</strong> <span style="color:var(--text-muted);font-size:11px;">(Reboot
                                    Done)</span></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="M ScheduleInform" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>M ScheduleInform</strong></span>
                        </label>
                        <label style="color:var(--text-primary);font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="events[]" value="M Download" class="pm-ev"
                                onchange="syncPresetPayload()">
                            <span><strong>M Download</strong></span>
                        </label>
                    </div>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 6px; font-style: italic;">
                        * Note: If all event checkboxes are left unchecked, this preset acts as a catch-all and triggers on
                        <strong>every single inform</strong> from matching CPEs.
                    </div>
                </div>

                <!-- SECTION 3: Device Targeting Precondition Builder -->
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <div
                            style="font-size: 13.5px; font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 6px;">
                            <span
                                style="width: 20px; height: 20px; background: rgba(245,158,11,0.2); color: var(--accent-amber); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">3</span>
                            Device Targeting (Precondition Filter)
                        </div>
                    </div>

                    <!-- Quick Precondition Templates -->
                    <div style="margin-bottom: 10px;">
                        <div style="font-size: 11.5px; color: var(--text-muted); margin-bottom: 4px; font-weight: 600;">1-Click Target
                            Templates:</div>
                        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                            <button type="button" onclick="setPmFilter('')"
                                style="padding: 4px 8px; background: var(--surface-subtle); color: var(--text-secondary); border: none; border-radius: 5px; font-size: 11px; cursor: pointer;">All
                                Devices (No Filter)</button>
                            <button type="button" onclick="setPmFilter('VirtualParameters.OpticalRX < -27')"
                                style="padding: 4px 8px; background: rgba(239,68,68,0.15); color: var(--accent-red); border: none; border-radius: 5px; font-size: 11px; cursor: pointer; font-weight: 600;">Critical
                                Optical (&lt; -27 dBm)</button>
                            <button type="button"
                                onclick="setPmFilter('VirtualParameters.OpticalRX < -24 AND VirtualParameters.OpticalRX >= -27')"
                                style="padding: 4px 8px; background: rgba(245,158,11,0.15); color: var(--accent-amber); border: none; border-radius: 5px; font-size: 11px; cursor: pointer; font-weight: 600;">Low
                                Optical (-24 to -27 dBm)</button>
                            <button type="button" onclick="setPmFilter('VirtualParameters.OpticalRX >= -24')"
                                style="padding: 4px 8px; background: rgba(34,197,94,0.15); color: var(--accent-green); border: none; border-radius: 5px; font-size: 11px; cursor: pointer; font-weight: 600;">Healthy
                                Optical (&gt;= -24 dBm)</button>
                            <button type="button" onclick="setPmFilter('DeviceID.Manufacturer LIKE &quot;%TP-Link%&quot;')"
                                style="padding: 4px 8px; background: rgba(56,189,248,0.14); color: var(--accent-blue); border: none; border-radius: 5px; font-size: 11px; cursor: pointer;">TP-Link
                                ONTs</button>
                            <button type="button" onclick="setPmFilter('DeviceID.Manufacturer LIKE &quot;%Huawei%&quot;')"
                                style="padding: 4px 8px; background: rgba(56,189,248,0.14); color: var(--accent-blue); border: none; border-radius: 5px; font-size: 11px; cursor: pointer;">Huawei
                                ONTs</button>
                            <button type="button" onclick="setPmFilter('DeviceID.Manufacturer LIKE &quot;%ZTE%&quot;')"
                                style="padding: 4px 8px; background: rgba(56,189,248,0.14); color: var(--accent-blue); border: none; border-radius: 5px; font-size: 11px; cursor: pointer;">ZTE
                                ONTs</button>
                            <button type="button" onclick="setPmFilter('Tags.VIP = true')"
                                style="padding: 4px 8px; background: rgba(168,85,247,0.15); color: var(--accent-purple); border: none; border-radius: 5px; font-size: 11px; cursor: pointer;">VIP
                                Subscribers</button>
                        </div>
                    </div>

                    <!-- Visual Rule Builder Row -->
                    <div
                        style="background: var(--card-bg); padding: 10px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 10px;">
                        <div style="font-size: 11.5px; color: var(--text-muted); font-weight: 600; margin-bottom: 6px;">Visual Rule
                            Helper:</div>
                        <div
                            style="display: grid; grid-template-columns: 2fr 1fr 2fr auto auto; gap: 6px; align-items: center;">
                            <select id="pmRuleProp"
                                style="padding: 7px 10px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 12px;">
                                <option value="VirtualParameters.OpticalRX">VirtualParameters.OpticalRX (dBm)</option>
                                <option value="DeviceID.Manufacturer">DeviceID.Manufacturer</option>
                                <option value="DeviceID.ProductClass">DeviceID.ProductClass (Model)</option>
                                <option value="summary.softwareVersion">summary.softwareVersion (Firmware)</option>
                                <option value="summary.hardwareVersion">summary.hardwareVersion</option>
                                <option value="VirtualParameters.PPPoEUser">VirtualParameters.PPPoEUser</option>
                                <option value="VirtualParameters.WANIP">VirtualParameters.WANIP</option>
                                <option value="summary.mac">summary.mac (MAC Address)</option>
                                <option value="Tags.Auto_Provisioned">Tags.Auto_Provisioned</option>
                                <option value="Tags.VIP">Tags.VIP</option>
                            </select>
                            <select id="pmRuleOp"
                                style="padding: 7px 8px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 12px;">
                                <option value="=">=</option>
                                <option value="!=">!=</option>
                                <option value="<">&lt;</option>
                                <option value="<=">&lt;=</option>
                                <option value=">">&gt;</option>
                                <option value=">=">&gt;=</option>
                                <option value="LIKE">LIKE</option>
                            </select>
                            <input type="text" id="pmRuleVal" placeholder="value (e.g. -27, TP-Link)"
                                style="padding: 7px 10px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 12px; box-sizing: border-box;">
                            <button type="button" onclick="appendPmRule('AND')"
                                style="padding: 7px 12px; background: rgba(56,189,248,0.15); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.3); border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer; white-space: nowrap;">+
                                AND</button>
                            <button type="button" onclick="appendPmRule('OR')"
                                style="padding: 7px 12px; background: rgba(168,85,247,0.15); color: var(--accent-purple); border: 1px solid rgba(168,85,247,0.3); border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer; white-space: nowrap;">+
                                OR</button>
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-size:12px;color:var(--text-secondary);margin-bottom:4px;font-weight:600;">Active
                            Filter Expression:</label>
                        <textarea id="pmPrecondition" name="precondition" rows="2"
                            placeholder="e.g. VirtualParameters.OpticalRX < -27"
                            style="width:100%;padding:9px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--accent-amber);font-family:monospace;font-size:12.5px;box-sizing:border-box;"
                            oninput="syncPresetPayload()"></textarea>
                    </div>
                </div>

                <!-- SECTION 4: Configurations / Actions Multi-Action GUI Builder -->
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; margin-bottom: 16px;">
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                        <div>
                            <div
                                style="font-size: 13.5px; font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 6px;">
                                <span
                                    style="width: 20px; height: 20px; background: rgba(34,197,94,0.2); color: var(--accent-green); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">4</span>
                                Actions to Execute (Configurations Builder)
                            </div>
                            <div style="font-size: 11.5px; color: var(--text-muted); margin-top: 2px;">Chain multiple actions
                                together: provisions, parameter values, cache TTL, tags, or reboot.</div>
                        </div>
                        <div style="display: flex; gap: 6px;">
                            <button type="button" onclick="addActionRow('provision')"
                                style="padding: 6px 12px; background: rgba(34,197,94,0.14); color: var(--accent-green); border: 1px solid rgba(34,197,94,0.3); border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                                <i class="fas fa-plus"></i> Add Provision
                            </button>
                            <button type="button" onclick="addActionRow('value')"
                                style="padding: 6px 12px; background: rgba(56,189,248,0.14); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.3); border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                                <i class="fas fa-plus"></i> Set Parameter
                            </button>
                            <button type="button" onclick="addActionRow('age')"
                                style="padding: 6px 12px; background: rgba(245,158,11,0.14); color: var(--accent-amber); border: 1px solid rgba(245,158,11,0.3); border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                                <i class="fas fa-plus"></i> Refresh Age
                            </button>
                            <button type="button" onclick="addActionRow('add_tag')"
                                style="padding: 6px 12px; background: rgba(168,85,247,0.14); color: var(--accent-purple); border: 1px solid rgba(168,85,247,0.3); border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                                <i class="fas fa-plus"></i> Add Tag
                            </button>
                        </div>
                    </div>

                    <!-- Container for Action Cards -->
                    <div id="pmActionsContainer" style="display: flex; flex-direction: column; gap: 10px;">
                        <!-- Dynamically filled with action cards -->
                    </div>
                </div>

                <!-- SECTION 5: Live NBI JSON Payload Preview (Collapsible) -->
                <div
                    style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 12px; margin-bottom: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;"
                        onclick="document.getElementById('pmJsonPreviewWrap').classList.toggle('hidden')">
                        <div
                            style="font-size: 12px; color: var(--text-muted); font-weight: 600; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-terminal" style="color: var(--accent-blue);"></i> Live GenieACS NBI Payload (Real-Time
                            JSON Preview)
                        </div>
                        <span style="font-size: 11px; color: #64748b;">Click to toggle</span>
                    </div>
                    <div id="pmJsonPreviewWrap" class="hidden" style="margin-top: 10px;">
                        <pre id="pmJsonPreview"
                            style="margin: 0; padding: 10px; background: var(--surface-subtle); border-radius: 6px; color: var(--accent-blue); font-family: monospace; font-size: 11.5px; overflow-x: auto; max-height: 160px;"></pre>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 14px; border-top: 1px solid var(--border-color);">
                    <button type="button" onclick="closePresetModal()"
                        style="padding:10px 18px;background:rgba(148,163,184,0.12);color:var(--text-secondary);border:none;border-radius:9px;cursor:pointer;font-weight:600;font-size:13px;">Cancel</button>
                    <button type="submit"
                        style="padding:10px 22px;background:linear-gradient(135deg,#a855f7,#6366f1);color:#fff;border:none;border-radius:9px;cursor:pointer;font-weight:700;font-size:13.5px;display:inline-flex;align-items:center;gap:7px;box-shadow:0 4px 14px rgba(168,85,247,0.35);">
                        <i class="fas fa-save"></i> Save &amp; Sync Preset
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden Provision Options Template for JS -->
    <select id="pmProvisionsTemplate" class="hidden">
        @foreach($provisionsList as $prItem)
            <option value="{{ $prItem['_id'] }}">{{ $prItem['_id'] }}</option>
        @endforeach
    </select>

    <!-- Provision Modal (Create & Edit) -->
    <div id="provisionModal" class="acs-modal-backdrop" onclick="if(event.target === this) closeProvisionModal()">
        <div
            style="background: var(--surface-subtle); border: 1px solid var(--border-color); border-radius: 16px; padding: 22px; width: 100%; max-width: 620px; box-shadow: 0 20px 45px rgba(0,0,0,0.5);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h3 id="provTitle" style="margin:0;color:var(--text-primary);font-size:18px;">New Provision Script</h3>
                <button type="button" onclick="closeProvisionModal()"
                    style="background:transparent;border:none;color:var(--text-muted);font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <form id="provisionForm" action="{{ route('acs-devices.genie.provisions.store') }}" method="POST">
                @csrf
                <div style="margin-bottom: 12px;">
                    <label style="display:block;font-size:12.5px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">Provision
                        Name</label>
                    <input type="text" id="provId" name="id" required placeholder="e.g. wifi_baseline"
                        style="width:100%;padding:9px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--text-primary);box-sizing:border-box;">
                </div>
                <div style="margin-bottom: 16px;">
                    <label
                        style="display:block;font-size:12.5px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">JavaScript
                        Logic</label>
                    <textarea id="provScript" name="script" rows="10" required
                        placeholder="// declare TR-069 parameters or tags..."
                        style="width:100%;padding:10px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--accent-blue);font-family:monospace;font-size:12.5px;line-height:1.4;box-sizing:border-box;"></textarea>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" onclick="closeProvisionModal()"
                        style="padding:9px 14px;background:rgba(148,163,184,0.12);color:var(--text-secondary);border:none;border-radius:8px;cursor:pointer;font-weight:600;">Cancel</button>
                    <button type="submit"
                        style="padding:9px 16px;background:linear-gradient(135deg,#0ea5e9,#6366f1);color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:700;">Deploy
                        Provision</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Virtual Parameter Modal -->
    <div id="vpModal" class="acs-modal-backdrop" onclick="if(event.target === this) closeVpModal()">
        <div
            style="background: var(--surface-subtle); border: 1px solid var(--border-color); border-radius: 16px; padding: 22px; width: 100%; max-width: 620px; box-shadow: 0 20px 45px rgba(0,0,0,0.5);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h3 id="vpTitle" style="margin:0;color:var(--text-primary);font-size:18px;">Virtual Parameter</h3>
                <button type="button" onclick="closeVpModal()"
                    style="background:transparent;border:none;color:var(--text-muted);font-size:20px;cursor:pointer;">&times;</button>
            </div>
            <form id="vpForm" action="{{ route('acs-devices.genie.vp.store') }}" method="POST">
                @csrf
                <div style="margin-bottom: 12px;">
                    <label style="display:block;font-size:12.5px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">Parameter
                        Identifier (VirtualParameters.&lt;Name&gt;)</label>
                    <input type="text" id="vpIdInput" name="id" required placeholder="e.g. OpticalRX"
                        style="width:100%;padding:9px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--text-primary);box-sizing:border-box;">
                </div>
                <div style="margin-bottom: 16px;">
                    <label
                        style="display:block;font-size:12.5px;color:var(--text-secondary);margin-bottom:5px;font-weight:600;">Evaluation
                        Script (returns {writable: false, value: [val, type]})</label>
                    <textarea id="vpScriptInput" name="script" rows="10" required
                        placeholder="// calculate virtual parameter..."
                        style="width:100%;padding:10px 12px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:8px;color:var(--accent-green);font-family:monospace;font-size:12.5px;line-height:1.4;box-sizing:border-box;"></textarea>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" onclick="closeVpModal()"
                        style="padding:9px 14px;background:rgba(148,163,184,0.12);color:var(--text-secondary);border:none;border-radius:8px;cursor:pointer;font-weight:600;">Cancel</button>
                    <button type="submit"
                        style="padding:9px 16px;background:linear-gradient(135deg,#10b981,#0ea5e9);color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:700;">Save
                        Parameter</button>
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

        // Preset Studio Dynamic JS Logic
        function filterPresetsList() {
            const query = (document.getElementById('presetSearchInput').value || '').toLowerCase().trim();
            document.querySelectorAll('#presetsGrid .preset-card-item').forEach(card => {
                const text = card.innerText.toLowerCase();
                card.style.display = (query === '' || text.includes(query)) ? '' : 'none';
            });
        }

        function setPmWeight(w) {
            document.getElementById('pmWeight').value = w;
            syncPresetPayload();
        }

        function setPmEventsAll(check) {
            document.querySelectorAll('.pm-ev').forEach(cb => cb.checked = check);
            syncPresetPayload();
        }

        function setPmEventsBootOnly() {
            document.querySelectorAll('.pm-ev').forEach(cb => {
                cb.checked = (cb.value === '0 BOOTSTRAP' || cb.value === '1 BOOT');
            });
            syncPresetPayload();
        }

        function setPmEventsPeriodicOnly() {
            document.querySelectorAll('.pm-ev').forEach(cb => {
                cb.checked = (cb.value === '2 PERIODIC');
            });
            syncPresetPayload();
        }

        function setPmFilter(expr) {
            document.getElementById('pmPrecondition').value = expr;
            syncPresetPayload();
        }

        function appendPmRule(op) {
            const prop = document.getElementById('pmRuleProp').value;
            const opSign = document.getElementById('pmRuleOp').value;
            let val = document.getElementById('pmRuleVal').value.trim();
            if (!val) return;

            let clause = '';
            if (opSign === 'LIKE') {
                clause = `${prop} LIKE "%${val}%"`;
            } else if (isNaN(val) || val === '') {
                clause = `${prop} ${opSign} "${val}"`;
            } else {
                clause = `${prop} ${opSign} ${val}`;
            }

            const current = document.getElementById('pmPrecondition').value.trim();
            if (current) {
                document.getElementById('pmPrecondition').value = `(${current}) ${op} ${clause}`;
            } else {
                document.getElementById('pmPrecondition').value = clause;
            }
            syncPresetPayload();
        }

        function getProvisionsOptionsHtml(selectedVal) {
            const tmpl = document.getElementById('pmProvisionsTemplate');
            if (!tmpl) return `<option value="default">default</option>`;
            let html = '';
            for (let i = 0; i < tmpl.options.length; i++) {
                const opt = tmpl.options[i];
                const sel = (opt.value === selectedVal) ? 'selected' : '';
                html += `<option value="${opt.value}" ${sel}>${opt.text}</option>`;
            }
            return html;
        }

        function addActionRow(type = 'provision', data = {}) {
            const container = document.getElementById('pmActionsContainer');
            const rowId = 'pm_act_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            const row = document.createElement('div');
            row.id = rowId;
            row.className = 'pm-action-row';
            row.style.cssText = 'background: var(--surface-subtle); border: 1px solid var(--border-color); border-radius: 10px; padding: 12px; display: flex; flex-direction: column; gap: 8px;';

            row.innerHTML = `
                                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                                        <div style="display: flex; align-items: center; gap: 8px;">
                                                            <span style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Action Type:</span>
                                                            <select class="pm-act-type" onchange="onActionTypeChange('${rowId}', this.value)" style="padding: 5px 10px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 12px; font-weight: 600;">
                                                                <option value="provision" ${type === 'provision' ? 'selected' : ''}>Run Provision Script</option>
                                                                <option value="value" ${type === 'value' ? 'selected' : ''}>Set Parameter Value</option>
                                                                <option value="age" ${type === 'age' ? 'selected' : ''}>Enforce Cache Refresh (Age)</option>
                                                                <option value="add_tag" ${type === 'add_tag' ? 'selected' : ''}>Add Device Tag</option>
                                                                <option value="remove_tag" ${type === 'remove_tag' ? 'selected' : ''}>Remove Device Tag</option>
                                                                <option value="reboot" ${type === 'reboot' ? 'selected' : ''}>Reboot Device RPC</option>
                                                                <option value="factory_reset" ${type === 'factory_reset' ? 'selected' : ''}>Factory Reset Device RPC</option>
                                                                <option value="download" ${type === 'download' ? 'selected' : ''}>Download Firmware / File</option>
                                                            </select>
                                                        </div>
                                                        <button type="button" onclick="removeActionRow('${rowId}')" style="background: rgba(239,68,68,0.15); color: var(--accent-red); border: 1px solid rgba(239,68,68,0.25); border-radius: 6px; padding: 3px 8px; font-size: 11px; cursor: pointer;" title="Remove Action">&times; Remove</button>
                                                    </div>
                                                    <div id="${rowId}_fields" class="pm-act-fields">
                                                        <!-- Fields injected                                                                     below -->
                                                    </div>
                                                `;
            container.appendChild(row);
            renderActionFields(rowId, type, data);
            syncPresetPayload();
        }

        function onActionTypeChange(rowId, newType) {
            renderActionFields(rowId, newType, {});
            syncPresetPayload();
        }

        function renderActionFields(rowId, type, data = {}) {
            const fWrap = document.getElementById(rowId + '_fields');
            if (!fWrap) return;

            if (type === 'provision') {
                const provName = data.name || 'default';
                const provArgs = data.args || '';
                fWrap.innerHTML = `
                                                        <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 8px;">
                                                            <div>
                                                                <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">Provision Script</label>
                                                                <select class="pm-field-prov-name" onchange="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--accent-green);font-weight:600;font-size:12px;">
                                                                    ${getProvisionsOptionsHtml(provName)}
                                                                </select>
                                                            </div>
                                                            <div>
                                                                <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">Optional Arguments (string or JSON)</label>
                                                                <input type="text" class="pm-field-prov-args" value="${provArgs}" placeholder='e.g. {"reboot":false}' oninput="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--text-primary);font-size:12px;box-sizing:border-box;">
                                                            </div>
                                                        </div>
                                                    `;
            } else if (type === 'value') {
                const path = data.name || '';
                const val = data.value || '';
                const dtype = data.type || 'xsd:string';
                fWrap.innerHTML = `
                                                        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 8px;">
                                                            <div>
                                                                <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">Parameter Path</label>
                                                                <input type="text" class="pm-field-val-path" value="${path}" placeholder="InternetGatewayDevice.ManagementServer.PeriodicInformInterval" oninput="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--accent-blue);font-family:monospace;font-size:11.5px;box-sizing:border-box;">
                                                            </div>
                                                            <div>
                                                                <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">Value</label>
                                                                <input type="text" class="pm-field-val-val" value="${val}" placeholder="e.g. 300" oninput="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--text-primary);font-size:12px;box-sizing:border-box;">
                                                            </div>
                                                            <div>
                                                                <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">Data Type</label>
                                                                <select class="pm-field-val-type" onchange="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--text-primary);font-size:12px;">
                                                                    <option value="xsd:string" ${dtype === 'xsd:string' ? 'selected' : ''}>xsd:string</option>
                                                                    <option value="xsd:unsignedInt" ${dtype === 'xsd:unsignedInt' ? 'selected' : ''}>xsd:unsignedInt</option>
                                                                    <option value="xsd:boolean" ${dtype === 'xsd:boolean' ? 'selected' : ''}>xsd:boolean</option>
                                                                    <option value="xsd:int" ${dtype === 'xsd:int' ? 'selected' : ''}>xsd:int</option>
                                                                    <option value="xsd:dateTime" ${dtype === 'xsd:dateTime' ? 'selected' : ''}>xsd:dateTime</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    `;
            } else if (type === 'age') {
                const path = data.name || '';
                const age = data.age !== undefined ? data.age : 300;
                fWrap.innerHTML = `
                                                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 8px;">
                                                            <div>
                                                                <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">Parameter Path</label>
                                                                <input type="text" class="pm-field-age-path" value="${path}" placeholder="InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1..." oninput="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--accent-amber);font-family:monospace;font-size:11.5px;box-sizing:border-box;">
                                                            </div>
                                                            <div>
                                                                <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">Max Cache Age (Seconds)</label>
                                                                <input type="number" class="pm-field-age-sec" value="${age}" min="0" placeholder="0 = Always fresh" oninput="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--text-primary);font-size:12px;box-sizing:border-box;">
                                                            </div>
                                                        </div>
                                                    `;
            } else if (type === 'add_tag' || type === 'remove_tag') {
                const tag = data.tag || '';
                fWrap.innerHTML = `
                                                        <div>
                                                            <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">Tag Name</label>
                                                            <input type="text" class="pm-field-tag" value="${tag}" placeholder="e.g. Auto_Provisioned, Optical_Warning, VIP" oninput="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--accent-purple);font-weight:600;font-size:12px;box-sizing:border-box;">
                                                        </div>
                                                    `;
            } else if (type === 'reboot') {
                fWrap.innerHTML = `
                                                        <div style="padding: 6px 10px; background: rgba(239,68,68,0.1); border: 1px dashed rgba(239,68,68,0.3); border-radius: 6px; font-size: 11.5px; color: var(--accent-red);">
                                                            <i class="fas fa-exclamation-triangle" style="margin-right: 4px;"></i> Will issue TR-069 <strong>Reboot RPC</strong> to any CPE that matches this preset.
                                                        </div>
                                                    `;
            } else if (type === 'factory_reset') {
                fWrap.innerHTML = `
                                                        <div style="padding: 6px 10px; background: rgba(239,68,68,0.15); border: 1px dashed rgba(239,68,68,0.4); border-radius: 6px; font-size: 11.5px; color: var(--accent-red);">
                                                            <i class="fas fa-skull-crossbones" style="margin-right: 4px;"></i> Will issue TR-069 <strong>FactoryReset RPC</strong> wiping the matching device configuration to defaults.
                                                        </div>
                                                    `;
            } else if (type === 'download') {
                const url = data.url || '';
                const ftype = data.file_type || '1 Firmware Upgrade Image';
                fWrap.innerHTML = `
                                                        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 8px;">
                                                            <div>
                                                                <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">File Type</label>
                                                                <select class="pm-field-dl-type" onchange="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--text-primary);font-size:12px;">
                                                                    <option value="1 Firmware Upgrade Image" ${ftype === '1 Firmware Upgrade Image' ? 'selected' : ''}>1 Firmware Upgrade Image</option>
                                                                    <option value="2 Web Content" ${ftype === '2 Web Content' ? 'selected' : ''}>2 Web Content</option>
                                                                    <option value="3 Vendor Configuration File" ${ftype === '3 Vendor Configuration File' ? 'selected' : ''}>3 Vendor Configuration File</option>
                                                                </select>
                                                            </div>
                                                            <div>
                                                                <label style="display:block;font-size:11px;color:var(--text-secondary);margin-bottom:3px;">Download URL</label>
                                                                <input type="text" class="pm-field-dl-url" value="${url}" placeholder="http://103.136.37.130:7557/files/firmware.bin" oninput="syncPresetPayload()" style="width:100%;padding:7px 10px;background:var(--input-bg, var(--card-bg));border:1px solid var(--border-color);border-radius:6px;color:var(--accent-blue);font-size:12px;box-sizing:border-box;">
                                                            </div>
                                                        </div>
                                                    `;
            }
        }

        function removeActionRow(rowId) {
            const el = document.getElementById(rowId);
            if (el) el.remove();
            syncPresetPayload();
        }

        function syncPresetPayload() {
            const id = (document.getElementById('pmId').value || '').trim();
            const weight = parseInt(document.getElementById('pmWeight').value || '0', 10);
            const channel = (document.getElementById('pmChannel').value || 'default').trim();
            const precondition = (document.getElementById('pmPrecondition').value || '').trim();

            const events = {};
            document.querySelectorAll('.pm-ev:checked').forEach(cb => {
                events[cb.value] = true;
            });

            const configurations = [];
            document.querySelectorAll('.pm-action-row').forEach(row => {
                const typeEl = row.querySelector('.pm-act-type');
                if (!typeEl) return;
                const type = typeEl.value;

                if (type === 'provision') {
                    const name = row.querySelector('.pm-field-prov-name')?.value || 'default';
                    const args = row.querySelector('.pm-field-prov-args')?.value?.trim() || null;
                    configurations.push({ type: 'provision', name: name, args: args });
                } else if (type === 'value') {
                    const path = row.querySelector('.pm-field-val-path')?.value?.trim();
                    const val = row.querySelector('.pm-field-val-val')?.value;
                    const dtype = row.querySelector('.pm-field-val-type')?.value || 'xsd:string';
                    if (path) {
                        configurations.push({ type: 'value', name: path, value: val, type: dtype });
                    }
                } else if (type === 'age') {
                    const path = row.querySelector('.pm-field-age-path')?.value?.trim();
                    const sec = parseInt(row.querySelector('.pm-field-age-sec')?.value || '300', 10);
                    if (path) {
                        configurations.push({ type: 'age', name: path, age: sec });
                    }
                } else if (type === 'add_tag') {
                    const tag = row.querySelector('.pm-field-tag')?.value?.trim();
                    if (tag) configurations.push({ type: 'add_tag', tag: tag });
                } else if (type === 'remove_tag') {
                    const tag = row.querySelector('.pm-field-tag')?.value?.trim();
                    if (tag) configurations.push({ type: 'remove_tag', tag: tag });
                } else if (type === 'reboot') {
                    configurations.push({ type: 'reboot' });
                } else if (type === 'factory_reset') {
                    configurations.push({ type: 'factory_reset' });
                } else if (type === 'download') {
                    const url = row.querySelector('.pm-field-dl-url')?.value?.trim();
                    const ftype = row.querySelector('.pm-field-dl-type')?.value || '1 Firmware Upgrade Image';
                    if (url) {
                        configurations.push({ type: 'download', file_type: ftype, url: url });
                    }
                }
            });

            const payload = {
                _id: id,
                channel: channel,
                weight: weight,
                precondition: precondition,
                events: events,
                configurations: configurations
            };

            document.getElementById('pmConfigurationsJson').value = JSON.stringify(configurations);
            const previewEl = document.getElementById('pmJsonPreview');
            if (previewEl) {
                previewEl.innerText = JSON.stringify(payload, null, 2);
            }
        }

        function preparePresetSubmission() {
            syncPresetPayload();
            const id = (document.getElementById('pmId').value || '').trim();
            if (!id) {
                alert('Please specify a Preset Identifier.');
                return false;
            }
            const configs = JSON.parse(document.getElementById('pmConfigurationsJson').value || '[]');
            if (configs.length === 0) {
                alert('Please add at least one Action (e.g. Run Provision Script or Set Parameter) for this preset.');
                return false;
            }
            return true;
        }

        // Preset Modal Openers
        function openPresetModal() {
            document.getElementById('pmTitle').innerHTML = '<i class="fas fa-magic" style="color:#a855f7;"></i> <span>New Automation Preset</span>';
            document.getElementById('pmId').value = '';
            document.getElementById('pmId').readOnly = false;
            document.getElementById('pmWeight').value = '0';
            document.getElementById('pmChannel').value = 'default';
            document.getElementById('pmPrecondition').value = '';
            document.querySelectorAll('.pm-ev').forEach(cb => cb.checked = false);
            document.getElementById('pmActionsContainer').innerHTML = '';
            addActionRow('provision', { name: 'default' });
            syncPresetPayload();
            document.getElementById('presetModal').classList.add('open');
        }

        function editPreset(p) {
            document.getElementById('pmTitle').innerHTML = '<i class="fas fa-edit" style="color:var(--accent-blue);"></i> <span>Edit Preset: ' + (p._id || '') + '</span>';
            document.getElementById('pmId').value = p._id || '';
            document.getElementById('pmId').readOnly = true;
            document.getElementById('pmWeight').value = p.weight !== undefined ? p.weight : 0;
            document.getElementById('pmChannel').value = p.channel || 'default';
            document.getElementById('pmPrecondition').value = p.precondition || '';

            const evs = (p.events && typeof p.events === 'object') ? Object.keys(p.events) : [];
            document.querySelectorAll('.pm-ev').forEach(cb => {
                cb.checked = evs.includes(cb.value);
            });

            const container = document.getElementById('pmActionsContainer');
            container.innerHTML = '';

            const configs = Array.isArray(p.configurations) ? p.configurations : [];
            if (configs.length > 0) {
                configs.forEach(cfg => {
                    addActionRow(cfg.type || 'provision', cfg);
                });
            } else {
                addActionRow('provision', { name: p.provision || 'default' });
            }

            syncPresetPayload();
            document.getElementById('presetModal').classList.add('open');
        }

        function clonePreset(p) {
            document.getElementById('pmTitle').innerHTML = '<i class="fas fa-clone" style="color:var(--accent-purple);"></i> <span>Clone Preset: ' + (p._id || '') + '</span>';
            document.getElementById('pmId').value = (p._id || 'preset') + '_copy';
            document.getElementById('pmId').readOnly = false;
            document.getElementById('pmWeight').value = p.weight !== undefined ? p.weight : 0;
            document.getElementById('pmChannel').value = p.channel || 'default';
            document.getElementById('pmPrecondition').value = p.precondition || '';

            const evs = (p.events && typeof p.events === 'object') ? Object.keys(p.events) : [];
            document.querySelectorAll('.pm-ev').forEach(cb => {
                cb.checked = evs.includes(cb.value);
            });

            const container = document.getElementById('pmActionsContainer');
            container.innerHTML = '';

            const configs = Array.isArray(p.configurations) ? p.configurations : [];
            if (configs.length > 0) {
                configs.forEach(cfg => {
                    addActionRow(cfg.type || 'provision', cfg);
                });
            } else {
                addActionRow('provision', { name: p.provision || 'default' });
            }

            syncPresetPayload();
            document.getElementById('presetModal').classList.add('open');
        }

        function closePresetModal() {
            document.getElementById('presetModal').classList.remove('open');
        }
        function setPmFilter(expr) {
            document.getElementById('pmPrecondition').value = expr;
        }

        // Provision Modal
        function openProvisionModal() {
            document.getElementById('provTitle').innerText = 'New Provision Script';
            document.getElementById('provId').value = '';
            document.getElementById('provId').readOnly = false;
            document.getElementById('provScript').value = '';
            document.getElementById('provisionModal').classList.add('open');
        }
        function editProvision(id, script) {
            document.getElementById('provTitle').innerText = 'Edit Provision: ' + id;
            document.getElementById('provId').value = id;
            document.getElementById('provId').readOnly = true;
            document.getElementById('provScript').value = script;
            document.getElementById('provisionModal').classList.add('open');
        }
        function closeProvisionModal() {
            document.getElementById('provisionModal').classList.remove('open');
        }

        // Virtual Parameter Modal
        function openVpModal() {
            document.getElementById('vpTitle').innerText = 'New Virtual Parameter';
            document.getElementById('vpIdInput').value = '';
            document.getElementById('vpIdInput').readOnly = false;
            document.getElementById('vpScriptInput').value = '';
            document.getElementById('vpModal').classList.add('open');
        }
        function editVp(id, script) {
            document.getElementById('vpTitle').innerText = 'Edit Virtual Parameter: ' + id;
            document.getElementById('vpIdInput').value = id;
            document.getElementById('vpIdInput').readOnly = true;
            document.getElementById('vpScriptInput').value = script;
            document.getElementById('vpModal').classList.add('open');
        }
        function closeVpModal() {
            document.getElementById('vpModal').classList.remove('open');
        }
    </script>
@endsection