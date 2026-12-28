@extends('layouts.app')
@section('content')
<style>
    .sidebar-link {
        padding: 12px 16px 12px 42px;
        color: var(--text-muted);
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.2s;
        display: block;
        border-left: 3px solid transparent;
    }
    .sidebar-link:hover {
        background: var(--surface-subtle);
        color: var(--text-primary);
    }
    .sidebar-link.active {
        background: rgba(56, 189, 248, 0.1);
        color: #38bdf8;
        border-left: 3px solid #38bdf8;
    }
    .tab-pane {
        display: none;
        animation: fadeIn 0.3s ease;
    }
    .tab-pane.active {
        display: block;
    }
    .acs-show-layout {
        display: flex;
        gap: 14px;
        align-items: start;
    }
    .acs-show-sidebar {
        width: 225px;
        flex-shrink: 0;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }
    .acs-show-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
    }
    .acs-show-2col {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    #pane-overview table {
        display: block;
        overflow-x: auto;
    }
    .tab-pane .glass-card {
        padding: 12px 14px !important;
    }
    .tab-pane .glass-card[style*="overflow: hidden"] {
        padding: 0 !important;
    }
    @media (max-width: 900px) {
        .acs-show-layout {
            flex-direction: column;
            gap: 8px;
        }
        .acs-show-sidebar {
            width: 100%;
            border-radius: 10px;
        }
        #tr069-menu {
            flex-direction: row !important;
            flex-wrap: wrap !important;
            gap: 4px;
            padding: 6px !important;
        }
        .sidebar-link {
            padding: 5px 9px !important;
            font-size: 11.5px !important;
            border-left: none !important;
            border: 1px solid var(--border-color);
            border-radius: 7px;
            white-space: nowrap;
        }
        .sidebar-link.active {
            border-left: none !important;
            border-color: #38bdf8;
        }
        .acs-show-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 6px !important;
        }
        .acs-show-2col,
        .tab-pane [style*="grid-template-columns: 1fr 1fr"] {
            grid-template-columns: 1fr !important;
            gap: 8px !important;
        }
        .tab-pane table {
            display: block;
            width: 100%;
            overflow-x: auto;
        }
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
    <div>
        <h1 style="font-size: 1.25rem; font-weight: 700; color: var(--text-primary); margin: 0;">Device Dashboard</h1>
        <div style="display: flex; align-items: center; gap: 8px; margin-top: 2px; flex-wrap: wrap;">
            <p style="color: var(--text-muted); margin: 0; font-size: 0.78rem;">TR-069 CPE • {{ $acs_device->serial_number }}</p>
            @if(strtolower($acs_device->status) === 'online')
                <span style="background: rgba(34, 197, 94, 0.15); color: var(--accent-green); padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #4ade80; box-shadow: 0 0 8px #4ade80;"></span> ONLINE
                </span>
            @elseif(strtolower($acs_device->status) === 'rebooting')
                <span style="background: rgba(234, 179, 8, 0.15); color: #facc15; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                    <i class="fas fa-sync fa-spin"></i> REBOOTING
                </span>
            @else
                <span style="background: rgba(239, 68, 68, 0.15); color: var(--accent-red); padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #f87171;"></span> OFFLINE
                </span>
            @endif
        </div>
    </div>
    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
        <a href="{{ route('acs-devices.edit', $acs_device->id) }}" class="btn btn-primary" style="background: #4f46e5; color: #ffffff; padding: 5px 10px; border-radius: 7px; text-decoration: none; font-weight: 600;">
            <i class="fas fa-edit"></i> Edit Details
        </a>
        <a href="{{ route('acs-devices.index') }}" class="btn btn-secondary" style="background: var(--surface-subtle, rgba(148, 163, 184, 0.14)); color: var(--text-primary); padding: 5px 10px; border-radius: 7px; text-decoration: none; font-weight: 600;">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.1); border-left: 4px solid #22c55e; padding: 16px 20px; border-radius: 8px; color: #22c55e; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; gap: 12px;">
    <i class="fas fa-check-circle" style="font-size: 20px;"></i> {{ session('success') }}
</div>

@php
    $autoWaitCommands = [
        'RunPing' => ['time' => 10, 'tab' => 'ping', 'msg' => 'Ping started', 'refresh_cmd' => 'RefreshPing'],
        'RunTraceRoute' => ['time' => 15, 'tab' => 'traceroute', 'msg' => 'Trace route started', 'refresh_cmd' => 'RefreshTraceRoute'],
        'RunSpeedTest' => ['time' => 25, 'tab' => 'speedtest', 'msg' => 'Speed test started', 'refresh_cmd' => 'RefreshSpeedTest']
    ];
    
    $activeCmd = null;
    $isRefresh = str_contains(session('success'), "Command 'RefreshParams'") || str_contains(session('success'), "Command 'RefreshPing'") || str_contains(session('success'), "Command 'RefreshTraceRoute'") || str_contains(session('success'), "Command 'RefreshSpeedTest'");
    
    foreach($autoWaitCommands as $cmd => $opts) {
        if(str_contains(session('success'), "Command '{$cmd}'")) {
            $activeCmd = $opts;
            break;
        }
    }
@endphp

@if($activeCmd)
<script>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            let tabLink = document.querySelector('[data-target="{{ $activeCmd['tab'] }}"]');
            if(tabLink) tabLink.click();
            
            let pane = document.getElementById('pane-{{ $activeCmd['tab'] }}');
            if(pane) {
                let countdown = {{ $activeCmd['time'] }};
                let banner = document.createElement('div');
                banner.style = "background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.2); padding: 16px; border-radius: 8px; color: #38bdf8; margin-bottom: 16px; font-weight: 600;";
                let card = pane.querySelector('.glass-card');
                card.insertBefore(banner, card.firstChild);
                
                let interval = setInterval(() => {
                    banner.innerHTML = `<i class="fas fa-spinner fa-spin"></i> {{ $activeCmd['msg'] }}. Waiting for router to finish... ${countdown}s remaining`;
                    countdown--;
                    if(countdown < 0) {
                        clearInterval(interval);
                        banner.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Fetching results from ACS...`;
                        setTimeout(() => {
                            executeCommand('{{ $activeCmd["refresh_cmd"] }}');
                        }, 500);
                    }
                }, 1000);
            }
        }, 100);
    });
</script>
@endif

@if($isRefresh)
<script>
    document.addEventListener('DOMContentLoaded', function() {
        let banner = document.createElement('div');
        banner.style = "background: rgba(56, 189, 248, 0.95); border: 1px solid rgba(56, 189, 248, 1); padding: 16px 24px; border-radius: 8px; color: #fff; margin-bottom: 16px; font-weight: 600; text-align: center; box-shadow: 0 4px 12px rgba(0,0,0,0.3);";
        document.body.appendChild(banner);
        banner.style.position = 'fixed';
        banner.style.top = '20px';
        banner.style.right = '20px';
        banner.style.zIndex = '9999';
        
        let countdown = 3;
        let interval = setInterval(() => {
            banner.innerHTML = `<i class="fas fa-sync fa-spin"></i> Updating dashboard with new data in ${countdown}s...`;
            countdown--;
            if(countdown < 0) {
                clearInterval(interval);
                window.location.reload();
            }
        }, 1000);
    });
</script>
@endif

@endif

<div class="acs-show-layout">
    
    <!-- Sidebar -->
    <div class="acs-show-sidebar">
        <div style="padding: 10px 12px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; gap: 8px; color: var(--text-primary); cursor: pointer;">
            <i class="fas fa-network-wired" style="color: var(--accent-blue);"></i>
            <span style="font-weight: 600; font-size: 13px;">TR-069</span>
            <i class="fas fa-chevron-up" style="margin-left: auto; font-size: 11px; color: #64748b;"></i>
        </div>
        <div style="display: flex; flex-direction: column; padding-bottom: 6px;" id="tr069-menu">
            <a href="#" class="sidebar-link active" data-target="overview">Overview</a>
            <a href="#" class="sidebar-link" data-target="wifi">Wi-Fi</a>
            <a href="#" class="sidebar-link" data-target="lan">LAN</a>
            <a href="#" class="sidebar-link" data-target="wan">WAN</a>
            <a href="#" class="sidebar-link" data-target="voip">VOIP</a>
            <a href="#" class="sidebar-link" data-target="dhcp">DHCP Settings</a>
            <a href="#" class="sidebar-link" data-target="ping">Ping Diagnostic</a>
            <a href="#" class="sidebar-link" data-target="traceroute">Trace Route Diagnostic</a>
            <a href="#" class="sidebar-link" data-target="speedtest">Speed Test</a>
            <a href="#" class="sidebar-link" data-target="neighboring">Neighboring Wi-Fi Diagnostic</a>
            <a href="#" class="sidebar-link" data-target="hosts">Associated Hosts</a>
            <a href="#" class="sidebar-link" data-target="portmapping">Port Mapping</a>
            <a href="#" class="sidebar-link" data-target="actions">Actions</a>
        </div>
        
        <div style="padding: 16px; border-top: 1px solid var(--border-color); display: flex; align-items: center; gap: 10px; color: var(--text-primary); cursor: pointer; opacity: 0.7;">
            <i class="fas fa-cogs" style="color: var(--text-secondary);"></i>
            <span style="font-weight: 600; font-size: 14px;">Administration</span>
            <i class="fas fa-chevron-down" style="margin-left: auto; font-size: 12px; color: #64748b;"></i>
        </div>
    </div>

    <!-- Main Content Area -->
    <div style="flex-grow: 1; min-width: 0; width: 100%;">
        
        <!-- PANE: OVERVIEW -->
        <div id="pane-overview" class="tab-pane active">
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <!-- Health & Status -->
                <div class="acs-show-kpi-grid">
                    <div class="glass-card" style="padding: 10px 12px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0;"><i class="fas fa-microchip"></i></div>
                        <div style="min-width:0;">
                            <div style="color: var(--text-muted); font-size: 10px; font-weight: 600; text-transform: uppercase;">CPU Usage</div>
                            <div style="color: var(--text-primary); font-size: 15px; font-weight: 700; margin-top: 1px;">{{ $extracted['cpu_usage'] }}</div>
                        </div>
                    </div>
                    <div class="glass-card" style="padding: 10px 12px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(168, 85, 247, 0.1); color: #a855f7; display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0;"><i class="fas fa-memory"></i></div>
                        <div style="min-width:0;">
                            <div style="color: var(--text-muted); font-size: 10px; font-weight: 600; text-transform: uppercase;">Memory Usage</div>
                            <div style="color: var(--text-primary); font-size: 15px; font-weight: 700; margin-top: 1px;">{{ $extracted['memory_usage'] }}</div>
                        </div>
                    </div>
                    <div class="glass-card" style="padding: 10px 12px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(34, 197, 94, 0.1); color: var(--accent-green); display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0;"><i class="fas fa-signal"></i></div>
                        <div style="min-width:0;">
                            <div style="color: var(--text-muted); font-size: 10px; font-weight: 600; text-transform: uppercase;">Optical Signal</div>
                            <div style="color: var(--text-primary); font-size: 15px; font-weight: 700; margin-top: 1px;">{{ $extracted['optical_signal'] }}</div>
                        </div>
                    </div>
                    <div class="glass-card" style="padding: 10px 12px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: rgba(249, 115, 22, 0.1); color: #f97316; display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0;"><i class="fas fa-clock"></i></div>
                        <div style="min-width:0;">
                            <div style="color: var(--text-muted); font-size: 10px; font-weight: 600; text-transform: uppercase;">Uptime</div>
                            <div style="color: var(--text-primary); font-size: 15px; font-weight: 700; margin-top: 1px;">{{ $extracted['uptime'] }}</div>
                        </div>
                    </div>
                </div>

                <!-- Identity & Network Settings Grid -->
                <div class="acs-show-2col">
                    
                    <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden;">
                        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-fingerprint" style="color: #818cf8;"></i>
                            <h3 style="margin: 0; font-size: 14px; font-weight: 600; color: var(--text-primary);">Hardware Identity</h3>
                        </div>
                        <div style="padding: 20px;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <tr><td style="padding: 8px 0; color:var(--text-muted); font-size: 13px;">Manufacturer</td><td style="text-align: right; color:var(--text-primary); font-weight: 500;">{{ $acs_device->manufacturer ?? 'Unknown' }}</td></tr>
                                <tr><td style="padding: 8px 0; color:var(--text-muted); font-size: 13px; border-top: 1px solid var(--border-color);">Model</td><td style="text-align: right; color:var(--text-primary); font-weight: 500; border-top: 1px solid var(--border-color);">{{ $acs_device->model_name ?? 'Unknown' }}</td></tr>
                                <tr><td style="padding: 8px 0; color:var(--text-muted); font-size: 13px; border-top: 1px solid var(--border-color);">Serial</td><td style="text-align: right; color:var(--text-primary); font-weight: 500; border-top: 1px solid var(--border-color);">{{ $acs_device->serial_number }}</td></tr>
                                <tr><td style="padding: 8px 0; color:var(--text-muted); font-size: 13px; border-top: 1px solid var(--border-color);">MAC</td><td style="text-align: right; color:var(--text-primary); font-family: monospace; border-top: 1px solid var(--border-color);">{{ $extracted['mac_address'] ?? $acs_device->mac_address ?? 'N/A' }}</td></tr>
                                <tr><td style="padding: 8px 0; color:var(--text-muted); font-size: 13px; border-top: 1px solid var(--border-color);">Firmware</td><td style="text-align: right; color:var(--accent-green); font-family: monospace; border-top: 1px solid var(--border-color);">{{ $acs_device->software_version ?? 'V1.0.0' }}</td></tr>
                            </table>
                        </div>
                    </div>

                    <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; box-shadow: var(--shadow-sm);">
                        <div style="padding: 16px 20px; border-bottom: 1px solid var(--border-color);">
                            <h3 style="margin: 0; font-size: 14px; font-weight: 600; color: var(--text-primary);"><i class="fas fa-history" style="color: var(--text-muted); margin-right: 6px;"></i> Connection Log</h3>
                        </div>
                        <div style="padding: 20px;">
                            <div style="display: flex; flex-direction: column; gap: 16px;">
                                <div style="display: flex; gap: 12px;">
                                    <div style="display: flex; flex-direction: column; align-items: center;">
                                        <div style="width: 10px; height: 10px; border-radius: 50%; background: #4ade80;"></div>
                                        <div style="width: 2px; height: 30px; background: var(--surface-subtle); margin-top: 4px;"></div>
                                    </div>
                                    <div>
                                        <div style="color: var(--text-secondary); font-size: 12px; font-weight: 500;">Periodic Inform Received</div>
                                        <div style="color: #64748b; font-size: 11px; margin-top: 2px;">{{ $acs_device->last_inform ? $acs_device->last_inform->diffForHumans() : 'Just now' }}</div>
                                    </div>
                                </div>
                                <div style="display: flex; gap: 12px;">
                                    <div style="display: flex; flex-direction: column; align-items: center;">
                                        <div style="width: 10px; height: 10px; border-radius: 50%; background: #60a5fa;"></div>
                                    </div>
                                    <div>
                                        <div style="color: var(--text-secondary); font-size: 12px; font-weight: 500;">Device Provisioned</div>
                                        <div style="color: #64748b; font-size: 11px; margin-top: 2px;">{{ $acs_device->created_at->format('M d, Y') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- PANE: WIFI -->
        <div id="pane-wifi" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-wifi" style="color: var(--accent-blue); margin-right: 8px;"></i> Wi-Fi Settings</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                    <div>
                                                                        <h4 style="color: #818cf8; font-size: 13px; text-transform: uppercase; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">2.4 GHz Network</h4>
                        @php $w = $extracted['wifi_2g'] ?? null; $b = '2g'; @endphp
                        @if($w)
                        <input type="hidden" id="wifi_idx_{{$b}}" value="{{ $w['idx'] }}">
                        <div style="margin-top: 12px; margin-bottom: 12px;">
                            <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Enable WLAN</label>
                            <select id="wifi_enable_{{$b}}" onchange="toggleWiFiSettings('{{$b}}')" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                <option value="1" {{ $w['enable'] == '1' ? 'selected' : '' }}>Enabled</option>
                                <option value="0" {{ $w['enable'] == '0' ? 'selected' : '' }}>Disabled</option>
                            </select>
                        </div>
                        <div id="wifi_settings_{{$b}}" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; transition: opacity 0.3s; opacity: {{ $w['enable'] == '1' ? '1' : '0.4' }}; pointer-events: {{ $w['enable'] == '1' ? 'auto' : 'none' }};">
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Band Mode</label>
                                <select id="wifi_standard_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="b,g,n" {{ str_contains($w['standard'], 'n') ? 'selected' : '' }}>802.11 b/g/n</option>
                                    <option value="b,g" {{ $w['standard'] == 'b,g' ? 'selected' : '' }}>802.11 b/g</option>
                                </select>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">SSID Name</label>
                                <input type="text" id="wifi_ssid_{{$b}}" value="{{ $w['ssid'] }}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Hidden SSID</label>
                                <select id="wifi_hidden_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="0" {{ $w['hidden'] == '0' ? 'selected' : '' }}>No</option>
                                    <option value="1" {{ $w['hidden'] == '1' ? 'selected' : '' }}>Yes</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Channel</label>
                                <select id="wifi_channel_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="0">Auto</option>
                                    @for($ch=1; $ch<=13; $ch++)
                                    <option value="{{$ch}}" {{ $w['channel'] == $ch ? 'selected' : '' }}>{{$ch}}</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Radio Power</label>
                                <select id="wifi_power_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="100" {{ $w['power'] == '100' ? 'selected' : '' }}>100%</option>
                                    <option value="70" {{ $w['power'] == '70' ? 'selected' : '' }}>70%</option>
                                    <option value="50" {{ $w['power'] == '50' ? 'selected' : '' }}>50%</option>
                                    <option value="35" {{ $w['power'] == '35' ? 'selected' : '' }}>35%</option>
                                    <option value="15" {{ $w['power'] == '15' ? 'selected' : '' }}>15%</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Authentication</label>
                                <select id="wifi_beacon_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="None" {{ $w['beacon_type'] == 'None' ? 'selected' : '' }}>Open</option>
                                    <option value="11i" {{ $w['beacon_type'] == '11i' ? 'selected' : '' }}>WPA2 Personal</option>
                                    <option value="WPAand11i" {{ $w['beacon_type'] == 'WPAand11i' ? 'selected' : '' }}>WPA/WPA2 Mixed</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Cipher Suite</label>
                                <select id="wifi_cipher_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="AESEncryption" {{ $w['wpa_cipher'] == 'AESEncryption' ? 'selected' : '' }}>AES</option>
                                    <option value="TKIPEncryption" {{ $w['wpa_cipher'] == 'TKIPEncryption' ? 'selected' : '' }}>TKIP</option>
                                    <option value="TKIPandAESEncryption" {{ $w['wpa_cipher'] == 'TKIPandAESEncryption' ? 'selected' : '' }}>TKIP+AES</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Password</label>
                                <input type="text" id="wifi_pass_{{$b}}" value="{{ $w['password'] }}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                            </div>
                        </div>
                        @else
                        <div style="color: var(--text-muted); font-size: 13px; margin-top: 12px;">Not Available</div>
                        @endif
                        <button onclick="saveWiFi('2G')" class="btn" style="margin-top: 16px; width: 100%; padding: 10px; background: rgba(96, 165, 250, 0.1); border: 1px solid rgba(96, 165, 250, 0.2); color: var(--accent-blue); border-radius: 8px; cursor: pointer; font-weight: 500;">Save 2.4G Settings</button>
                    </div>
                    <div>
                        <h4 style="color: #818cf8; font-size: 13px; text-transform: uppercase; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">5 GHz Network</h4>
                        @php $w = $extracted['wifi_5g'] ?? null; $b = '5g'; @endphp
                        @if($w)
                        <input type="hidden" id="wifi_idx_{{$b}}" value="{{ $w['idx'] }}">
                        <div style="margin-top: 12px; margin-bottom: 12px;">
                            <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Enable WLAN</label>
                            <select id="wifi_enable_{{$b}}" onchange="toggleWiFiSettings('{{$b}}')" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                <option value="1" {{ $w['enable'] == '1' ? 'selected' : '' }}>Enabled</option>
                                <option value="0" {{ $w['enable'] == '0' ? 'selected' : '' }}>Disabled</option>
                            </select>
                        </div>
                        <div id="wifi_settings_{{$b}}" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; transition: opacity 0.3s; opacity: {{ $w['enable'] == '1' ? '1' : '0.4' }}; pointer-events: {{ $w['enable'] == '1' ? 'auto' : 'none' }};">
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Band Mode</label>
                                <select id="wifi_standard_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="a,n,ac" {{ str_contains($w['standard'], 'ac') ? 'selected' : '' }}>802.11 a/n/ac</option>
                                    <option value="a,n" {{ str_contains($w['standard'], 'a,n') && !str_contains($w['standard'], 'ac') ? 'selected' : '' }}>802.11 a/n</option>
                                </select>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">SSID Name</label>
                                <input type="text" id="wifi_ssid_{{$b}}" value="{{ $w['ssid'] }}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Hidden SSID</label>
                                <select id="wifi_hidden_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="0" {{ $w['hidden'] == '0' ? 'selected' : '' }}>No</option>
                                    <option value="1" {{ $w['hidden'] == '1' ? 'selected' : '' }}>Yes</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Channel</label>
                                <select id="wifi_channel_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="0">Auto</option>
                                    @foreach([36,40,44,48,52,56,60,64,100,104,108,112,116,136,140,149,153,157,161] as $ch)
                                    <option value="{{$ch}}" {{ $w['channel'] == $ch ? 'selected' : '' }}>{{$ch}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Radio Power</label>
                                <select id="wifi_power_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="100" {{ $w['power'] == '100' ? 'selected' : '' }}>100%</option>
                                    <option value="70" {{ $w['power'] == '70' ? 'selected' : '' }}>70%</option>
                                    <option value="50" {{ $w['power'] == '50' ? 'selected' : '' }}>50%</option>
                                    <option value="35" {{ $w['power'] == '35' ? 'selected' : '' }}>35%</option>
                                    <option value="15" {{ $w['power'] == '15' ? 'selected' : '' }}>15%</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Authentication</label>
                                <select id="wifi_beacon_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="None" {{ $w['beacon_type'] == 'None' ? 'selected' : '' }}>Open</option>
                                    <option value="11i" {{ $w['beacon_type'] == '11i' ? 'selected' : '' }}>WPA2 Personal</option>
                                    <option value="WPAand11i" {{ $w['beacon_type'] == 'WPAand11i' ? 'selected' : '' }}>WPA/WPA2 Mixed</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Cipher Suite</label>
                                <select id="wifi_cipher_{{$b}}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                                    <option value="AESEncryption" {{ $w['wpa_cipher'] == 'AESEncryption' ? 'selected' : '' }}>AES</option>
                                    <option value="TKIPEncryption" {{ $w['wpa_cipher'] == 'TKIPEncryption' ? 'selected' : '' }}>TKIP</option>
                                    <option value="TKIPandAESEncryption" {{ $w['wpa_cipher'] == 'TKIPandAESEncryption' ? 'selected' : '' }}>TKIP+AES</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Password</label>
                                <input type="text" id="wifi_pass_{{$b}}" value="{{ $w['password'] }}" style="width: 100%; padding: 8px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                            </div>
                        </div>
                        @else
                        <div style="color: var(--text-muted); font-size: 13px; margin-top: 12px;">Not Available</div>
                        @endif
                        <button onclick="saveWiFi('5G')" class="btn" style="margin-top: 16px; width: 100%; padding: 10px; background: rgba(96, 165, 250, 0.1); border: 1px solid rgba(96, 165, 250, 0.2); color: var(--accent-blue); border-radius: 8px; cursor: pointer; font-weight: 500;">Save 5G Settings</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- PANE: LAN -->
        <div id="pane-lan" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-network-wired" style="color: var(--accent-blue); margin-right: 8px;"></i> LAN Settings</h3>
                <div style="margin-top: 12px; max-width: 500px;">
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">LAN IP Address</label>
                        <input type="text" id="lan_ip_input" value="{{ $extracted['lan_ip'] !== 'N/A' ? $extracted['lan_ip'] : '' }}" placeholder="e.g., 192.168.1.1" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box; font-family: monospace;">
                    </div>
                    <button onclick="saveLAN()" class="btn" style="width: 100%; padding: 10px; background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.2); color: var(--accent-blue); border-radius: 8px; cursor: pointer; font-weight: 500;">Update LAN IP</button>
                </div>
            </div>
        </div>

        <!-- PANE: WAN -->
        <div id="pane-wan" class="tab-pane">
            <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-globe" style="color: var(--accent-amber); margin-right: 8px;"></i> WAN Connections</h3>
            
            @if(count($extracted['wan_connections']) === 0)
                <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; padding: 24px; text-align: center; color: var(--text-muted);">
                    No WAN connections found on this device.
                </div>
            @else
                @foreach($extracted['wan_connections'] as $index => $conn)
                @if(!$conn['enable'])
                    @continue
                @endif
                <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                        <div style="font-weight: 600; color: var(--text-primary); font-size: 16px;">
                            {{ $conn['name'] }}
                        </div>
                        <div style="font-size: 12px; padding: 4px 8px; border-radius: 4px; background: {{ $conn['status'] === 'Connected' ? 'rgba(74, 222, 128, 0.1)' : 'rgba(248, 113, 113, 0.1)' }}; color: {{ $conn['status'] === 'Connected' ? '#4ade80' : '#f87171' }}; border: 1px solid {{ $conn['status'] === 'Connected' ? 'rgba(74, 222, 128, 0.2)' : 'rgba(248, 113, 113, 0.2)' }};">
                            {{ $conn['status'] ?: 'Unknown Status' }}
                        </div>
                    </div>

                    <div style="margin-top: 12px; max-width: 500px;">
                        <input type="hidden" id="wan_path_{{ $index }}" value="{{ $conn['path'] }}">
                        
                        <!-- Admin Status -->
                        <div style="margin-bottom: 16px;">
                            <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Admin Status</label>
                            <select id="wan_enable_{{ $index }}" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none;">
                                <option value="1" {{ $conn['enable'] ? 'selected' : '' }}>Enable</option>
                                <option value="0" {{ !$conn['enable'] ? 'selected' : '' }}>Disable</option>
                            </select>
                        </div>

                        <!-- Channel Mode -->
                        <div style="margin-bottom: 16px;">
                            <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Channel Mode</label>
                            <select id="wan_channel_mode_{{ $index }}" onchange="toggleWanFields({{ $index }})" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none;">
                                <option value="IP_Routed" {{ $conn['channel_mode'] === 'IP_Routed' ? 'selected' : '' }}>Routed</option>
                                <option value="IP_Bridged" {{ $conn['channel_mode'] === 'IP_Bridged' ? 'selected' : '' }}>Bridged</option>
                            </select>
                        </div>

                        <div id="wan_ip_mode_{{ $index }}" style="display: {{ $conn['channel_mode'] === 'IP_Routed' ? 'block' : 'none' }}">
                            <!-- IP Connection Type (Static/DHCP/PPPoE) -->
                            <div style="margin-bottom: 16px;">
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">IP Connection Mode</label>
                                <select id="wan_conn_type_{{ $index }}" onchange="toggleWanFields({{ $index }})" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box; appearance: auto;">
                                    <option value="PPPoE" {{ $conn['type'] === 'PPPoE' ? 'selected' : '' }}>PPPoE</option>
                                    <option value="Static" {{ $conn['type'] === 'Static' ? 'selected' : '' }}>Static IP</option>
                                    <option value="DHCP" {{ $conn['type'] === 'DHCP' ? 'selected' : '' }}>Dynamic IP (DHCP)</option>
                                </select>
                            </div>
                        </div>

                        <!-- VLAN ID -->
                        <div style="margin-bottom: 16px;">
                            <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">VLAN ID <span style="color: #64748b;">(Optional)</span></label>
                            <input type="number" id="wan_vlan_{{ $index }}" value="{{ $conn['vlan'] }}" placeholder="e.g., 100" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                        </div>

                        <div id="wan_routed_extras_{{ $index }}" style="display: {{ $conn['channel_mode'] === 'IP_Routed' ? 'block' : 'none' }}">
                            <!-- Checkboxes: NAPT, IGMP -->
                            <div style="margin-bottom: 16px; display: flex; gap: 20px;">
                                <label style="color: var(--text-muted); font-size: 12px; display: flex; align-items: center; cursor: pointer;">
                                    <input type="checkbox" id="wan_napt_{{ $index }}" {{ $conn['nat_enabled'] ? 'checked' : '' }} style="margin-right: 8px;"> Enable NAPT
                                </label>
                                <label style="color: var(--text-muted); font-size: 12px; display: flex; align-items: center; cursor: pointer;">
                                    <input type="checkbox" id="wan_igmp_{{ $index }}" {{ $conn['igmp_proxy'] ? 'checked' : '' }} style="margin-right: 8px;"> Enable IGMP-Proxy
                                </label>
                            </div>
                        </div>

                        <!-- Service Type -->
                        <div style="margin-bottom: 16px;">
                            <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Service Connection Type</label>
                            <select id="wan_service_{{ $index }}" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none;">
                                <option value="1" {{ $conn['service_type'] == 1 ? 'selected' : '' }}>INTERNET</option>
                                <option value="2" {{ $conn['service_type'] == 2 ? 'selected' : '' }}>TR069</option>
                                <option value="3" {{ $conn['service_type'] == 3 ? 'selected' : '' }}>VOIP</option>
                                <option value="4" {{ $conn['service_type'] == 4 ? 'selected' : '' }}>IPTV</option>
                            </select>
                        </div>

                        <!-- PPPoE Fields -->
                        <div id="wan_pppoe_fields_{{ $index }}" style="display: {{ $conn['type'] === 'PPPoE' ? 'block' : 'none' }}; border-left: 2px solid #6366f1; padding-left: 16px; margin-bottom: 16px;">
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">PPPoE Username</label>
                                <input type="text" id="wan_pppoe_user_{{ $index }}" value="{{ $conn['user'] ?? '' }}" placeholder="Username" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">PPPoE Password</label>
                                <input type="text" id="wan_pppoe_pass_{{ $index }}" value="{{ $conn['pass'] ?? '' }}" placeholder="Leave empty to keep unchanged" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box;">
                            </div>
                        </div>

                        <!-- Static IP Fields -->
                        <div id="wan_static_fields_{{ $index }}" style="display: {{ $conn['type'] === 'Static' ? 'block' : 'none' }}; border-left: 2px solid #10b981; padding-left: 16px; margin-bottom: 16px;">
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">IP Address</label>
                                <input type="text" id="wan_ip_{{ $index }}" value="{{ $conn['type'] === 'Static' ? $conn['ip'] : '' }}" placeholder="e.g., 192.168.100.2" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box; font-family: monospace;">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Subnet Mask</label>
                                <input type="text" id="wan_subnet_{{ $index }}" value="{{ $conn['subnet'] ?? '' }}" placeholder="e.g., 255.255.255.0" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box; font-family: monospace;">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Default Gateway</label>
                                <input type="text" id="wan_gateway_{{ $index }}" value="{{ $conn['gateway'] ?? '' }}" placeholder="e.g., 192.168.100.1" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box; font-family: monospace;">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">DNS Servers</label>
                                <input type="text" id="wan_dns_{{ $index }}" value="{{ $conn['dns'] ?? '' }}" placeholder="e.g., 8.8.8.8, 8.8.4.4" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box; font-family: monospace;">
                            </div>
                        </div>

                        <!-- Read-Only Active IP Display -->
                        @if($conn['ip'] && $conn['ip'] !== '0.0.0.0' && $conn['type'] !== 'Static')
                        <div style="margin-bottom: 16px; padding: 12px; background: var(--surface-subtle); border-radius: 6px; border: 1px solid var(--border-color);">
                            <div style="color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Currently Assigned IP</div>
                            <div style="color: var(--text-primary); font-family: monospace; font-size: 14px;">{{ $conn['ip'] }}</div>
                        </div>
                        @endif

                        <button onclick="saveWAN({{ $index }})" class="btn" style="width: 100%; padding: 12px; background: rgba(251, 146, 60, 0.1); border: 1px solid rgba(251, 146, 60, 0.2); color: var(--accent-amber); border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px;">Save Configuration</button>
                    </div>
                </div>
                @endforeach
            @endif

            <div style="margin-top: 20px;">
                <button onclick="addNewWAN()" class="btn" style="padding: 10px 20px; background: rgba(56, 189, 248, 0.1); border: 1px solid rgba(56, 189, 248, 0.2); color: var(--accent-blue); border-radius: 8px; cursor: pointer; font-weight: 500;">
                    <i class="fas fa-plus"></i> Add New WAN Connection
                </button>
            </div>
        </div>

        <!-- PANE: VOIP -->
        <div id="pane-voip" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-phone-alt" style="color: #a855f7; margin-right: 8px;"></i> VOIP Configuration</h3>
                <table style="width: 100%; max-width: 500px; border-collapse: collapse;">
                    <tr><td style="padding: 12px 0; color:var(--text-muted); font-size: 14px;">SIP Username</td><td style="text-align: right; color:var(--text-primary); font-weight: 500;">{{ $extracted['voip_user'] }}</td></tr>
                    <tr><td style="padding: 12px 0; color:var(--text-muted); font-size: 14px; border-top: 1px solid var(--border-color);">SIP Password</td><td style="text-align: right; color:var(--text-primary); font-family: monospace; border-top: 1px solid var(--border-color);">{{ $extracted['voip_pass'] }}</td></tr>
                </table>
                <button onclick="executeCommand('UpdateVOIP')" class="btn" style="margin-top: 20px; padding: 10px 20px; background: rgba(168, 85, 247, 0.1); border: 1px solid rgba(168, 85, 247, 0.2); color: #a855f7; border-radius: 8px; cursor: pointer; font-weight: 500;">Update VOIP Settings</button>
            </div>
        </div>

        <!-- PANE: DHCP SETTINGS -->
        <div id="pane-dhcp" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-server" style="color: var(--accent-green); margin-right: 8px;"></i> DHCP Settings</h3>
                
                <div style="margin-top: 12px; max-width: 500px;">
                    <div style="margin-bottom: 16px;">
                        <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">DHCP Server Status</label>
                        <select id="dhcp_enable" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box; appearance: auto;">
                            <option value="1" {{ ($extracted['dhcp_enabled'] === '1' || $extracted['dhcp_enabled'] === 'true') ? 'selected' : '' }}>Enabled</option>
                            <option value="0" {{ ($extracted['dhcp_enabled'] !== '1' && $extracted['dhcp_enabled'] !== 'true') ? 'selected' : '' }}>Disabled</option>
                        </select>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Min Address</label>
                        <input type="text" id="dhcp_min" value="{{ $extracted['dhcp_min'] !== 'N/A' ? $extracted['dhcp_min'] : '' }}" placeholder="e.g., 192.168.1.100" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box; font-family: monospace;">
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display: block; color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Max Address</label>
                        <input type="text" id="dhcp_max" value="{{ $extracted['dhcp_max'] !== 'N/A' ? $extracted['dhcp_max'] : '' }}" placeholder="e.g., 192.168.1.200" style="width: 100%; padding: 10px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); outline: none; box-sizing: border-box; font-family: monospace;">
                    </div>

                    <button onclick="saveDHCP()" class="btn" style="width: 100%; padding: 10px; background: rgba(52, 211, 153, 0.1); border: 1px solid rgba(52, 211, 153, 0.2); color: var(--accent-green); border-radius: 8px; cursor: pointer; font-weight: 500;">Update DHCP Settings</button>
                </div>
            </div>
        </div>

        <!-- PANE: PING DIAGNOSTIC -->
        <div id="pane-ping" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-network-wired" style="color: var(--accent-blue); margin-right: 8px;"></i> Ping Diagnostic</h3>
                <div style="background: var(--card-bg); padding: 16px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 20px;">
                    <div style="color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Last Status</div>
                    <div style="color: {{ $extracted['ping_status'] === 'Complete' ? '#4ade80' : '#f1f5f9' }}; font-weight: 600; font-size: 16px;">{{ $extracted['ping_status'] }}</div>
                    
                    @if($extracted['ping_status'] === 'Complete')
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                        <div>
                            <div style="color: var(--text-muted); font-size: 12px;">Success Count</div>
                            <div style="color: var(--text-primary); font-weight: 500;">{{ $extracted['ping_success'] }} / 4</div>
                        </div>
                        <div>
                            <div style="color: var(--text-muted); font-size: 12px;">Avg Response Time</div>
                            <div style="color: var(--text-primary); font-weight: 500;">{{ $extracted['ping_avg'] }} ms</div>
                        </div>
                    </div>
                    @endif
                </div>
                <button onclick="executeCommand('RunPing')" class="btn" style="padding: 10px 20px; background: rgba(96, 165, 250, 0.1); border: 1px solid rgba(96, 165, 250, 0.2); color: var(--accent-blue); border-radius: 8px; cursor: pointer; font-weight: 500;">Run New Ping</button>
                <p style="color: #64748b; font-size: 12px; margin-top: 12px;"><i class="fas fa-info-circle"></i> Diagnostics are asynchronous. Wait a few seconds and click 'Refresh Parameters' in Actions to see results.</p>
            </div>
        </div>

        <!-- PANE: TRACE ROUTE DIAGNOSTIC -->
        <div id="pane-traceroute" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-route" style="color: #f43f5e; margin-right: 8px;"></i> Trace Route Diagnostic</h3>
                <div style="background: var(--card-bg); padding: 16px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 20px;">
                    <div style="color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Last Status</div>
                    <div style="color: {{ $extracted['traceroute_status'] === 'Complete' ? '#4ade80' : '#f1f5f9' }}; font-weight: 600; font-size: 16px;">{{ $extracted['traceroute_status'] }}</div>
                </div>
                <button onclick="executeCommand('RunTraceRoute')" class="btn" style="padding: 10px 20px; background: rgba(244, 63, 94, 0.1); border: 1px solid rgba(244, 63, 94, 0.2); color: #f43f5e; border-radius: 8px; cursor: pointer; font-weight: 500;">Run Trace Route</button>
            </div>
        </div>

        <!-- PANE: ASSOCIATED HOSTS -->
        <div id="pane-hosts" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-desktop" style="color: #818cf8; margin-right: 8px;"></i> Associated Hosts</h3>
                @if(count($extracted['hosts']) > 0)
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 13px;">
                            <th style="padding: 12px 8px;">Hostname</th>
                            <th style="padding: 12px 8px;">IP Address</th>
                            <th style="padding: 12px 8px;">MAC Address</th>
                            <th style="padding: 12px 8px;">Status</th>
                            <th style="padding: 12px 8px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($extracted['hosts'] as $host)
                        @php $isBlocked = !empty($host['blocked']); @endphp
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 12px 8px; color: var(--text-primary);">{{ $host['name'] }}</td>
                            <td style="padding: 12px 8px; color: var(--text-secondary); font-family: monospace;">{{ $host['ip'] }}</td>
                            <td style="padding: 12px 8px; color: var(--text-secondary); font-family: monospace;">{{ $host['mac'] }}</td>
                            <td style="padding: 12px 8px;" id="status_{{ str_replace(':', '', $host['mac']) }}" data-original-status="{{ ($host['active'] == 1 || $host['active'] === 'true' || $host['active'] === true) ? 'active' : 'inactive' }}">
                                @if($isBlocked)
                                    <span style="color: #ef4444; font-size: 12px;"><i class="fas fa-ban" style="font-size: 10px; margin-right: 4px;"></i>Blocked</span>
                                @elseif($host['active'] == 1 || $host['active'] === 'true' || $host['active'] === true)
                                    <span style="color: var(--accent-green); font-size: 12px;"><i class="fas fa-circle" style="font-size: 8px; margin-right: 4px;"></i>Active</span>
                                @else
                                    <span style="color: #64748b; font-size: 12px;"><i class="fas fa-circle" style="font-size: 8px; margin-right: 4px;"></i>Inactive</span>
                                @endif
                            </td>
                            <td style="padding: 12px 8px; text-align: right;">
                                @if($isBlocked)
                                    <button onclick='toggleBlockHost(this, @json($host["mac"]), "unblock", @json($host["name"]), @json($host["ip"]))' class="btn" style="padding: 6px 12px; background: rgba(16, 185, 129, 0.14); border: 1px solid rgba(16, 185, 129, 0.3); color: #10b981; border-radius: 6px; cursor: pointer; font-size: 12px;">Unblock</button>
                                @else
                                    <button onclick='toggleBlockHost(this, @json($host["mac"]), "block", @json($host["name"]), @json($host["ip"]))' class="btn" style="padding: 6px 12px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; border-radius: 6px; cursor: pointer; font-size: 12px;">Block</button>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <div style="padding: 30px; background: var(--surface-subtle); border-radius: 8px; border: 1px dashed var(--border-color); color: var(--text-muted); text-align: center;">
                    No associated hosts found on this device.
                </div>
                @endif
            </div>
        </div>

        <!-- PANE: SPEED TEST -->
        <div id="pane-speedtest" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-tachometer-alt" style="color: #f59e0b; margin-right: 8px;"></i> Speed Test (TR-143)</h3>
                <div style="background: var(--card-bg); padding: 16px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 20px;">
                    <div style="color: var(--text-muted); font-size: 12px; margin-bottom: 4px;">Diagnostics State</div>
                    <div style="color: {{ $extracted['speedtest_status'] === 'Completed' ? '#4ade80' : '#f1f5f9' }}; font-weight: 600; font-size: 16px;">{{ $extracted['speedtest_status'] }}</div>
                    
                    @if($extracted['speedtest_status'] === 'Completed')
                    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                        <div style="color: var(--text-muted); font-size: 12px;">Download Speed</div>
                        <div style="color: #f59e0b; font-weight: 600; font-size: 24px;">{{ $extracted['speedtest_speed'] }}</div>
                    </div>
                    @endif
                </div>
                <button onclick="executeCommand('RunSpeedTest')" class="btn" style="padding: 10px 20px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2); color: #f59e0b; border-radius: 8px; cursor: pointer; font-weight: 500;">Run Speed Test</button>
            </div>
        </div>

        <!-- PANE: NEIGHBORING WI-FI -->
        <div id="pane-neighboring" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-wifi" style="color: #10b981; margin-right: 8px;"></i> Neighboring Wi-Fi Scan</h3>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                    <div style="color: var(--text-muted); font-size: 13px;">Last Scan Status: <strong style="color: var(--text-primary);">{{ $extracted['wifi_scan_status'] }}</strong></div>
                    <button onclick="executeCommand('RunWifiScan')" class="btn" style="padding: 8px 16px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; border-radius: 8px; cursor: pointer; font-weight: 500; font-size: 13px;">Start Scan</button>
                </div>
                
                @if(count($extracted['wifi_neighbors']) > 0)
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 13px;">
                            <th style="padding: 12px 8px;">SSID</th>
                            <th style="padding: 12px 8px;">BSSID</th>
                            <th style="padding: 12px 8px;">Channel</th>
                            <th style="padding: 12px 8px;">Signal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($extracted['wifi_neighbors'] as $net)
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 12px 8px; color: var(--text-primary); font-weight: 500;">{{ $net['ssid'] }}</td>
                            <td style="padding: 12px 8px; color: var(--text-secondary); font-family: monospace;">{{ $net['bssid'] }}</td>
                            <td style="padding: 12px 8px; color: var(--text-secondary);">{{ $net['channel'] }}</td>
                            <td style="padding: 12px 8px; color: {{ $net['signal'] > -60 ? '#4ade80' : ($net['signal'] > -80 ? '#fbbf24' : '#f87171') }};">{{ $net['signal'] }} dBm</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <div style="padding: 30px; background: var(--surface-subtle); border-radius: 8px; border: 1px dashed var(--border-color); color: var(--text-muted); text-align: center;">
                    No neighboring networks found. Run a scan to populate.
                </div>
                @endif
            </div>
        </div>

        <!-- PANE: PORT MAPPING -->
        <div id="pane-portmapping" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; padding: 24px;">
                <h3 style="color: var(--text-primary); margin-top: 0; margin-bottom: 20px;"><i class="fas fa-network-wired" style="color: #ec4899; margin-right: 8px;"></i> Port Mapping (Forwarding)</h3>
                
                @if(count($extracted['port_mappings']) > 0)
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 13px;">
                            <th style="padding: 12px 8px;">Description</th>
                            <th style="padding: 12px 8px;">External Port</th>
                            <th style="padding: 12px 8px;">Internal IP & Port</th>
                            <th style="padding: 12px 8px;">Protocol</th>
                            <th style="padding: 12px 8px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($extracted['port_mappings'] as $pm)
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 12px 8px; color: var(--text-primary);">{{ $pm['description'] }}</td>
                            <td style="padding: 12px 8px; color: var(--text-secondary); font-family: monospace;">{{ $pm['external'] }}</td>
                            <td style="padding: 12px 8px; color: var(--text-secondary); font-family: monospace;">{{ $pm['ip'] }}:{{ $pm['internal'] }}</td>
                            <td style="padding: 12px 8px; color: var(--text-secondary);">{{ $pm['protocol'] }}</td>
                            <td style="padding: 12px 8px;">
                                <button onclick="executeCommand('DeletePortMapping', '{{ $pm['id'] }}')" style="background: transparent; border: none; color: #f43f5e; cursor: pointer; padding: 4px;" title="Delete Rule">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <div style="padding: 30px; background: var(--surface-subtle); border-radius: 8px; border: 1px dashed var(--border-color); color: var(--text-muted); text-align: center;">
                    No port forwarding rules are configured.
                </div>
                @endif
                <div style="margin-top: 16px; font-size: 12px; color: #64748b;"><i class="fas fa-info-circle"></i> Note: Creating new port mapping rules via TR-069 typically requires provisioning script support on the ACS server. Existing rules can be viewed and deleted here.</div>
            </div>
        </div>

        <!-- PANE: ACTIONS -->
        <div id="pane-actions" class="tab-pane">
            <div class="glass-card" style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 10px; overflow: hidden; box-shadow: var(--shadow-sm);">
                <div style="padding: 16px 20px; border-bottom: 1px solid var(--border-color);">
                    <h3 style="margin: 0; font-size: 14px; font-weight: 600; color: var(--text-primary);"><i class="fas fa-bolt" style="color: var(--accent-amber); margin-right: 6px;"></i> Remote Actions</h3>
                </div>
                
                <!-- Quick Actions Grid -->
                <div style="padding: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px; border-bottom: 1px solid var(--border-color);">
                    <form action="{{ route('acs-devices.reboot', $acs_device->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn" style="width: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; padding: 20px; background: rgba(234, 179, 8, 0.1); border: 1px solid rgba(234, 179, 8, 0.2); color: #facc15; border-radius: 12px; font-weight: 600; font-size: 13px; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(234, 179, 8, 0.15)'" onmouseout="this.style.background='rgba(234, 179, 8, 0.1)'">
                            <i class="fas fa-power-off" style="font-size: 24px;"></i>
                            Reboot Device
                        </button>
                    </form>

                    <form action="{{ route('acs-devices.reset', $acs_device->id) }}" method="POST" onsubmit="return confirm('WARNING: This will factory reset the CPE. All configuration will be lost! Are you sure?');">
                        @csrf
                        <button type="submit" class="btn" style="width: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; padding: 20px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: var(--accent-red); border-radius: 12px; font-weight: 600; font-size: 13px; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(239, 68, 68, 0.15)'" onmouseout="this.style.background='rgba(239, 68, 68, 0.1)'">
                            <i class="fas fa-exclamation-triangle" style="font-size: 24px;"></i>
                            Factory Reset
                        </button>
                    </form>
                </div>

                <!-- List of Commands -->
                <div style="padding: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    @php
                        $commands = [
                            'Refresh Parameters' => ['icon' => 'sync', 'cmd' => 'RefreshParams', 'color' => '#38bdf8'],
                            'Zero Touch Provision' => ['icon' => 'magic', 'cmd' => 'ZTP', 'color' => '#a855f7'],
                            'Upgrade Firmware' => ['icon' => 'upload', 'cmd' => 'FirmwareUpgrade', 'color' => '#4ade80'],
                            'Backup Configuration' => ['icon' => 'download', 'cmd' => 'BackupConfig', 'color' => '#94a3b8'],
                            'Set Custom Parameter' => ['icon' => 'sliders-h', 'cmd' => 'setParameterValues', 'color' => '#f43f5e'],
                        ];
                    @endphp

                    @foreach($commands as $label => $opts)
                    <form action="{{ route('acs-devices.command', $acs_device->id) }}" method="POST" id="form-{{ $opts['cmd'] }}">
                        @csrf
                        <input type="hidden" name="command" value="{{ $opts['cmd'] }}">
                        <input type="hidden" name="payload" id="payload-{{ $opts['cmd'] }}" value="">
                        <button type="button" onclick="executeCommand('{{ $opts['cmd'] }}')" class="btn" style="width: 100%; display: flex; align-items: center; gap: 12px; padding: 16px; background: var(--surface-subtle); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='var(--card-bg-hover)'" onmouseout="this.style.background='var(--surface-subtle)'">
                            <div style="width: 24px; text-align: center; color: {{ $opts['color'] }}; font-size: 16px;">
                                <i class="fas fa-{{ $opts['icon'] }}"></i>
                            </div>
                            {{ $label }}
                            <i class="fas fa-chevron-right" style="margin-left: auto; font-size: 10px; color: #64748b;"></i>
                        </button>
                    </form>
                    @endforeach
                </div>
            </div>

            <form id="commandForm" action="{{ route('acs-devices.command', $acs_device->id) }}" method="POST" style="display: none;">
                @csrf
                <input type="hidden" name="command" id="commandInput" value="">
                <input type="hidden" name="payload" id="payloadInput" value="">
            </form>

            <script>
                                                function toggleWiFiSettings(band) {
                    let isEnabled = document.getElementById('wifi_enable_' + band).value === '1';
                    let settingsDiv = document.getElementById('wifi_settings_' + band);
                    if (settingsDiv) {
                        settingsDiv.style.opacity = isEnabled ? '1' : '0.4';
                        settingsDiv.style.pointerEvents = isEnabled ? 'auto' : 'none';
                    }
                }

                function saveWiFi(band) {
                    let b = band === '2G' ? '2g' : '5g';
                    let el = (id) => document.getElementById(id);
                    if (!el('wifi_ssid_' + b)) return;
                    
                    let payload = {
                        idx: el('wifi_idx_' + b) ? el('wifi_idx_' + b).value : (band === '2G' ? 1 : 5),
                        enable: el('wifi_enable_' + b).value,
                        ssid: el('wifi_ssid_' + b).value.trim(),
                        hidden: el('wifi_hidden_' + b).value,
                        standard: el('wifi_standard_' + b).value,
                        channel: el('wifi_channel_' + b).value,
                        power: el('wifi_power_' + b).value,
                        beacon_type: el('wifi_beacon_' + b).value,
                        wpa_cipher: el('wifi_cipher_' + b).value,
                        password: el('wifi_pass_' + b).value.trim()
                    };
                    
                    if (!payload.ssid) {
                        alert("SSID cannot be empty.");
                        return;
                    }
                    if (payload.beacon_type !== 'None' && payload.password.length < 8) {
                        alert("Password must be at least 8 characters long for WPA/WPA2.");
                        return;
                    }
                    
                    document.getElementById('commandInput').value = band === '2G' ? 'ChangeWiFi2G' : 'ChangeWiFi5G';
                    document.getElementById('payloadInput').value = JSON.stringify(payload);
                    document.getElementById('commandForm').submit();
                }


                function saveLAN() {
                    let ip = document.getElementById('lan_ip_input').value.trim();
                    if (!ip) {
                        alert("Please enter a valid LAN IP Address.");
                        return;
                    }
                    let payload = { ip: ip };
                    document.getElementById('commandInput').value = 'UpdateLAN';
                    document.getElementById('payloadInput').value = JSON.stringify(payload);
                    document.getElementById('commandForm').submit();
                }

                function toggleBlockHost(btn, mac, actionOverride, hostName, hostIp) {
                    const action = actionOverride || (btn.innerText.trim() === 'Block' ? 'block' : 'unblock');
                    const msg = action === 'block'
                        ? ("Are you sure you want to block " + (hostName || mac) + " (" + mac + ") from connecting to Wi-Fi & internet?")
                        : ("Are you sure you want to unblock " + (hostName || mac) + " (" + mac + ")?");
                    if (!confirm(msg)) return;
                    document.getElementById('commandInput').value = 'BlockHost';
                    document.getElementById('payloadInput').value = JSON.stringify({
                        mac: mac,
                        action: action,
                        name: hostName || '',
                        ip: hostIp || ''
                    });
                    document.getElementById('commandForm').submit();
                }

                function addNewWAN() {
                    if (confirm("Are you sure you want to create a new WAN connection? This will instruct the router to build a new TR-069 profile. You will need to wait a few moments and refresh the page to configure its specific details.")) {
                        document.getElementById('commandInput').value = 'AddWANConnection';
                        document.getElementById('payloadInput').value = '{}';
                        document.getElementById('commandForm').submit();
                    }
                }

                function toggleWanFields(index) {
                    let channel = document.getElementById('wan_channel_mode_' + index).value;
                    let type = document.getElementById('wan_conn_type_' + index).value;
                    
                    document.getElementById('wan_ip_mode_' + index).style.display = channel === 'IP_Routed' ? 'block' : 'none';
                    document.getElementById('wan_routed_extras_' + index).style.display = channel === 'IP_Routed' ? 'block' : 'none';
                    
                    document.getElementById('wan_pppoe_fields_' + index).style.display = (channel === 'IP_Routed' && type === 'PPPoE') ? 'block' : 'none';
                    document.getElementById('wan_static_fields_' + index).style.display = (channel === 'IP_Routed' && type === 'Static') ? 'block' : 'none';
                }

                function saveWAN(index) {
                    let enable = document.getElementById('wan_enable_' + index).value;
                    let channelMode = document.getElementById('wan_channel_mode_' + index).value;
                    let type = document.getElementById('wan_conn_type_' + index).value;
                    let vlan = document.getElementById('wan_vlan_' + index).value.trim();
                    let service = document.getElementById('wan_service_' + index).value;
                    let napt = document.getElementById('wan_napt_' + index).checked;
                    let igmp = document.getElementById('wan_igmp_' + index).checked;
                    let path = document.getElementById('wan_path_' + index).value;
                    
                    let payload = { 
                        enable: enable,
                        channel_mode: channelMode,
                        type: type, 
                        vlan: vlan, 
                        service: service,
                        napt: napt,
                        igmp: igmp,
                        path: path 
                    };
                    
                    if (channelMode === 'IP_Routed') {
                        if (type === 'PPPoE') {
                            let user = document.getElementById('wan_pppoe_user_' + index).value.trim();
                            let pass = document.getElementById('wan_pppoe_pass_' + index).value.trim();
                            if (!user) { alert("PPPoE Username is required."); return; }
                            payload.pppoe_user = user;
                            payload.pppoe_pass = pass;
                        } else if (type === 'Static') {
                            let ip = document.getElementById('wan_ip_' + index).value.trim();
                            let subnet = document.getElementById('wan_subnet_' + index).value.trim();
                            let gateway = document.getElementById('wan_gateway_' + index).value.trim();
                            let dns = document.getElementById('wan_dns_' + index).value.trim();
                            if (!ip || !subnet) { alert("IP Address and Subnet Mask are required for Static IP."); return; }
                            payload.ip = ip;
                            payload.subnet = subnet;
                            payload.gateway = gateway;
                            payload.dns = dns;
                        }
                    }
                    
                    document.getElementById('commandInput').value = 'UpdateWAN';
                    document.getElementById('payloadInput').value = JSON.stringify(payload);
                    document.getElementById('commandForm').submit();
                }

                function saveDHCP() {
                    let enable = document.getElementById('dhcp_enable').value;
                    let min = document.getElementById('dhcp_min').value.trim();
                    let max = document.getElementById('dhcp_max').value.trim();
                    
                    if (enable === '1' && (!min || !max)) {
                        alert("Min Address and Max Address are required when DHCP is enabled.");
                        return;
                    }

                    let payload = { enable: enable, min: min, max: max };
                    document.getElementById('commandInput').value = 'UpdateDHCP';
                    document.getElementById('payloadInput').value = JSON.stringify(payload);
                    document.getElementById('commandForm').submit();
                }

                function executeCommand(cmd, arg1, arg2) {
                    let payload = {};
                    if (cmd === 'UpdatePPPoE') {
                        let username = prompt("Enter new PPPoE Username:");
                        if (username === null) return;
                        let pass = prompt("Enter new PPPoE Password:");
                        if (pass === null) return;
                        payload = { username: username, password: pass };
                    } else if (cmd === 'UpdateDHCP') {
                        // Handled by saveDHCP()
                    } else if (cmd === 'UpdateVOIP') {
                        let username = prompt("Enter new SIP Username:");
                        if (username === null) return;
                        let pass = prompt("Enter new SIP Password:");
                        if (pass === null) return;
                        payload = { user: username, pass: pass };
                        let min = prompt("Enter new DHCP Min Address (e.g. 192.168.1.2):");
                        if (min === null) return;
                        let max = prompt("Enter new DHCP Max Address (e.g. 192.168.1.254):");
                        if (max === null) return;
                        let enabled = confirm("Enable DHCP Server?") ? 'true' : 'false';
                        payload = { min: min, max: max, enabled: enabled };
                    } else if (cmd === 'RunPing') {
                        let host = prompt("Enter Host/IP to Ping (e.g. 8.8.8.8):");
                        if (host === null || host.trim() === "") return;
                        payload = { host: host.trim() };
                    } else if (cmd === 'RunTraceRoute') {
                        let host = prompt("Enter Host/IP to Trace Route (e.g. 8.8.8.8):");
                        if (host === null || host.trim() === "") return;
                        payload = { host: host.trim() };
                    } else if (cmd === 'RunSpeedTest') {
                        let url = prompt("Enter the HTTP/FTP file URL to download for the speed test:");
                        if (url === null || url.trim() === "") return;
                        payload = { url: url.trim() };
                    } else if (cmd === 'RunWifiScan') {
                        if (!confirm("Start Neighboring Wi-Fi scan? This may take several seconds.")) return;
                    } else if (cmd === 'DeletePortMapping') {
                        if (!confirm("Delete this port mapping rule?")) return;
                        payload = { id: arg1 };
                    } else if (cmd === 'FirmwareUpgrade') {
                        let url = prompt("Enter the URL of the firmware (e.g. http://your-ip:8000/storage/firmwares/update.bin):");
                        if (url === null || url.trim() === "") return;
                        payload = { url: url.trim() };
                    } else if (cmd === 'setParameterValues') {
                        let paramPath = prompt("Enter Parameter Path (e.g. InternetGatewayDevice.ManagementServer.PeriodicInformInterval):");
                        if (paramPath === null || paramPath.trim() === "") return;
                        let paramValue = prompt("Enter Parameter Value:");
                        if (paramValue === null) return;
                        let paramType = prompt("Enter Parameter Type (e.g. xsd:string, xsd:unsignedInt, xsd:boolean):", "xsd:string");
                        if (paramType === null || paramType.trim() === "") return;
                        
                        payload = [
                            [paramPath.trim(), paramValue, paramType.trim()]
                        ];
                    }
                    
                    let payloadElem = document.getElementById('payload-' + cmd);
                    let formElem = document.getElementById('form-' + cmd);
                    if (payloadElem && formElem) {
                        payloadElem.value = JSON.stringify(payload);
                        formElem.submit();
                    } else {
                        document.getElementById('commandInput').value = cmd;
                        document.getElementById('payloadInput').value = JSON.stringify(payload);
                        document.getElementById('commandForm').submit();
                    }
                }
            </script>
        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const links = document.querySelectorAll('.sidebar-link');
        const panes = document.querySelectorAll('.tab-pane');

        links.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active class from all links
                links.forEach(l => l.classList.remove('active'));
                
                // Add active class to clicked link
                this.classList.add('active');
                
                // Hide all panes
                panes.forEach(p => p.classList.remove('active'));
                
                // Show target pane
                const targetId = 'pane-' + this.getAttribute('data-target');
                document.getElementById(targetId).classList.add('active');
                
                // Save active tab
                sessionStorage.setItem('activeAcsTab', this.getAttribute('data-target'));
            });
        });
        
        // Restore active tab on load
        let activeTab = sessionStorage.getItem('activeAcsTab');
        if(activeTab) {
            let link = document.querySelector('.sidebar-link[data-target="' + activeTab + '"]');
            if(link) {
                link.click();
            }
        }
    });
</script>

@endsection
