@extends('layouts.app')

@section('title', 'OLT Management — ' . $olt->name)

@section('content')
<style>
.olt-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;}
.olt-badge.online{background:rgba(34,197,94,.12);color:#4ade80;}
.olt-badge.offline{background:rgba(239,68,68,.12);color:#f87171;}
.stat-dot{width:7px;height:7px;border-radius:50%;display:inline-block;}
.stat-dot.g{background:#22c55e;box-shadow:0 0 6px #22c55e;}
.stat-dot.r{background:#ef4444;}
.stats-row{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:22px;}
.sc{background:rgba(30,41,59,.7);border:1px solid rgba(255,255,255,.05);border-radius:12px;padding:16px;}
.sc .val{font-size:22px;font-weight:700;color:#f1f5f9;margin:6px 0 2px;}
.sc .lbl{font-size:10px;color:#64748b;text-transform:uppercase;font-weight:600;}
.sig-bar{height:5px;border-radius:3px;background:rgba(255,255,255,.06);overflow:hidden;}
.sig-fill{height:100%;border-radius:3px;}
.tab-strip{display:flex;gap:4px;margin-bottom:20px;background:rgba(15,23,42,.5);padding:6px;border-radius:12px;flex-wrap:wrap;}
.tab-btn{border:none;padding:9px 15px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;transition:all .2s;color:#64748b;background:transparent;white-space:nowrap;}
.tab-btn.active{background:rgba(56,189,248,.15);color:#38bdf8;}
.tab-btn:hover:not(.active){color:#94a3b8;background:rgba(255,255,255,.04);}
.mgr-table{width:100%;border-collapse:collapse;text-align:left;font-size:13px;}
.mgr-table th{padding:12px 16px;font-size:10px;text-transform:uppercase;color:#64748b;font-weight:600;background:rgba(15,23,42,.4);}
.mgr-table td{padding:11px 16px;border-bottom:1px solid rgba(255,255,255,.04);color:#cbd5e1;vertical-align:middle;}
.mgr-table tr:last-child td{border-bottom:none;}
.mgr-table tr:hover td{background:rgba(255,255,255,.02);}
.pill{display:inline-flex;align-items:center;gap:4px;padding:2px 9px;border-radius:20px;font-size:10px;font-weight:700;}
.pill.g{background:rgba(34,197,94,.12);color:#4ade80;}
.pill.r{background:rgba(239,68,68,.12);color:#f87171;}
.pill.y{background:rgba(251,191,36,.12);color:#fbbf24;}
.pill.b{background:rgba(56,189,248,.12);color:#38bdf8;}
.pill.p{background:rgba(168,85,247,.12);color:#c084fc;}
.pill.gray{background:rgba(148,163,184,.1);color:#94a3b8;}
.ab{border-radius:6px;padding:6px 11px;font-size:11px;font-weight:600;cursor:pointer;transition:all .2s;border:1px solid;}
.ab.bl{background:rgba(56,189,248,.1);color:#38bdf8;border-color:rgba(56,189,248,.25);}
.ab.gn{background:rgba(34,197,94,.1);color:#4ade80;border-color:rgba(34,197,94,.25);}
.ab.yl{background:rgba(251,191,36,.1);color:#fbbf24;border-color:rgba(251,191,36,.25);}
.ab.rd{background:rgba(239,68,68,.1);color:#f87171;border-color:rgba(239,68,68,.25);}
.ab.gr{background:rgba(148,163,184,.08);color:#94a3b8;border-color:rgba(148,163,184,.15);}
.ab:hover{filter:brightness(1.3);transform:translateY(-1px);}
.gc{background:rgba(30,41,59,.7);border:1px solid rgba(255,255,255,.05);border-radius:12px;}
.alarm-row{display:flex;align-items:center;gap:14px;padding:14px 18px;border-bottom:1px solid rgba(255,255,255,.04);}
.alarm-row:last-child{border-bottom:none;}
.modal-bg{display:none;position:fixed;inset:0;background:rgba(8,14,28,.85);z-index:2000;justify-content:center;align-items:center;backdrop-filter:blur(6px);}
.modal-bg.show{display:flex;}
.modal{background:rgba(18,28,48,.98);border:1px solid rgba(255,255,255,.08);border-radius:14px;padding:26px;box-shadow:0 20px 60px rgba(0,0,0,.6);width:460px;max-width:95vw;}
.modal h3{margin:0 0 18px;font-size:16px;color:#f1f5f9;}
.modal label{display:block;font-size:11px;color:#94a3b8;font-weight:600;margin-bottom:5px;text-transform:uppercase;}
.modal select,.modal input{width:100%;background:rgba(15,23,42,.7);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 13px;color:#f1f5f9;font-size:13px;margin-bottom:13px;box-sizing:border-box;}
.mc{float:right;background:transparent;border:none;color:#64748b;font-size:18px;cursor:pointer;}
.mc:hover{color:#f1f5f9;}
#cli-screen{flex:1;padding:14px;font-family:monospace;font-size:12px;color:#34d399;overflow-y:auto;white-space:pre-wrap;background:#06090f;min-height:280px;}
@keyframes spin{100%{transform:rotate(360deg);}}
@keyframes pdot{0%,100%{opacity:1;}50%{opacity:.3;}}
.spin{animation:spin 2.2s linear infinite;display:inline-block;}
.pulse{animation:pdot 2s ease infinite;}
</style>

{{-- HEADER --}}
<div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
    <div>
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <h1 style="margin:0;font-size:26px;font-weight:800;color:#f8fafc;">{{ $olt->name }}</h1>
            <span class="olt-badge {{ strtolower($olt->status)==='online'?'online':'offline' }}">
                <span class="stat-dot {{ strtolower($olt->status)==='online'?'g':'r' }} pulse"></span>{{ strtoupper($olt->status) }}
            </span>
        </div>
        <p style="color:#64748b;margin:5px 0 0;font-size:13px;">
            <i class="fas fa-network-wired" style="color:#38bdf8;margin-right:4px;"></i>{{ $olt->ip_address }}:{{ $olt->port??22 }}
            &nbsp;•&nbsp;<i class="fas fa-microchip" style="color:#a855f7;margin-right:4px;"></i>{{ $olt->vendor }} {{ $olt->hardware_model??'7362 ISAM' }}
            &nbsp;•&nbsp;<i class="fas fa-user" style="color:#fbbf24;margin-right:4px;"></i>{{ $olt->username??'isadmin' }}
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button onclick="switchTab('cli')" class="ab gr"><i class="fas fa-terminal"></i> CLI Shell</button>
        <a href="{{ route('olts.edit',$olt->id) }}" class="ab bl" style="text-decoration:none;padding:8px 14px;"><i class="fas fa-cog"></i> Settings</a>
        <a href="{{ route('olts.index') }}" class="ab gr" style="text-decoration:none;padding:8px 14px;"><i class="fas fa-arrow-left"></i> Fleet</a>
    </div>
</div>

@if(session('success'))
<div style="background:rgba(34,197,94,.08);border-left:4px solid #22c55e;padding:13px 18px;border-radius:8px;color:#4ade80;margin-bottom:18px;font-size:13px;font-weight:600;display:flex;align-items:center;gap:10px;">
    <i class="fas fa-check-circle"></i>{{ session('success') }}
</div>
@endif
@if(session('error'))
<div style="background:rgba(239,68,68,.08);border-left:4px solid #ef4444;padding:13px 18px;border-radius:8px;color:#f87171;margin-bottom:18px;font-size:13px;font-weight:600;display:flex;align-items:center;gap:10px;">
    <i class="fas fa-exclamation-circle"></i>{{ session('error') }}
</div>
@endif

{{-- STAT CARDS --}}
@php
$totalOnus=$discoveredOnus->where('status','authorized')->count();
$pendingOnus=$discoveredOnus->where('status','unauthorized')->count();
@endphp

{{-- Live info bar - populated by AJAX --}}
<div id="live-info-bar" style="background:rgba(15,23,42,.5);border:1px solid rgba(255,255,255,.05);border-radius:8px;padding:9px 16px;margin-bottom:14px;display:flex;gap:20px;font-size:12px;flex-wrap:wrap;align-items:center;">
    <span style="color:#64748b;font-size:11px;"><i class="fas fa-circle-notch spin" style="margin-right:5px;color:#38bdf8;"></i>Connecting to OLT via SSH…</span>
</div>

<div class="stats-row">
    <div class="sc">
        <div style="font-size:16px;color:#38bdf8;"><i class="fas fa-cpu"></i></div>
        <div class="val" id="stat-cpu"><i class="fas fa-circle-notch spin" style="font-size:14px;color:#38bdf8;"></i></div>
        <div class="lbl">CPU Load</div>
        <div class="sig-bar" style="margin-top:6px;"><div class="sig-fill" id="bar-cpu" style="width:0%;background:#38bdf8;transition:width 1s;"></div></div>
    </div>
    <div class="sc">
        <div style="font-size:16px;color:#a855f7;"><i class="fas fa-memory"></i></div>
        <div class="val" id="stat-mem"><i class="fas fa-circle-notch spin" style="font-size:14px;color:#a855f7;"></i></div>
        <div class="lbl">Memory</div>
        <div class="sig-bar" style="margin-top:6px;"><div class="sig-fill" id="bar-mem" style="width:0%;background:#a855f7;transition:width 1s;"></div></div>
    </div>
    <div class="sc">
        <div style="font-size:16px;color:#f59e0b;"><i class="fas fa-thermometer-half"></i></div>
        <div class="val" id="stat-temp"><i class="fas fa-circle-notch spin" style="font-size:14px;color:#f59e0b;"></i></div>
        <div class="lbl">Temperature</div>
        <div class="sig-bar" style="margin-top:6px;"><div class="sig-fill" id="bar-temp" style="width:0%;background:#f59e0b;transition:width 1s;"></div></div>
    </div>
    <div class="sc">
        <div style="font-size:16px;color:#4ade80;"><i class="fas fa-network-wired"></i></div>
        <div class="val">{{ $totalOnus }}</div>
        <div class="lbl">Active ONUs</div>
    </div>
    <div class="sc">
        <div style="font-size:16px;color:#fbbf24;"><i class="fas fa-satellite-dish"></i></div>
        <div class="val">{{ $pendingOnus }}</div>
        <div class="lbl">Pending Auth</div>
    </div>
    <div class="sc" style="cursor:pointer;" onclick="syncOnus()" title="Click to discover new ONUs from OLT">
        <div style="font-size:16px;color:#38bdf8;" id="sync-icon"><i class="fas fa-sync-alt"></i></div>
        <div class="val" id="sync-val">{{ $ports->count() }}</div>
        <div class="lbl">PON Ports &nbsp;<span style="color:#38bdf8;font-size:9px;">⟳ SYNC</span></div>
    </div>
</div>



{{-- TAB STRIP --}}
<div class="tab-strip">
    <button class="tab-btn active" id="tb-dashboard" onclick="switchTab('dashboard')"><i class="fas fa-th-large"></i> Dashboard</button>
    <button class="tab-btn" id="tb-pon" onclick="switchTab('pon')"><i class="fas fa-project-diagram"></i> PON Ports</button>
    <button class="tab-btn" id="tb-onus" onclick="switchTab('onus')"><i class="fas fa-network-wired"></i> ONU Management</button>
    <button class="tab-btn" id="tb-pending" onclick="switchTab('pending')">
        <i class="fas fa-bell"></i> Pending
        @if($pendingOnus>0)<span style="background:rgba(251,191,36,.25);color:#fbbf24;border-radius:20px;padding:1px 6px;font-size:10px;margin-left:3px;">{{ $pendingOnus }}</span>@endif
    </button>
    <button class="tab-btn" id="tb-chassis" onclick="switchTab('chassis')"><i class="fas fa-server"></i> Chassis / HW</button>
    <button class="tab-btn" id="tb-vlan" onclick="switchTab('vlan')"><i class="fas fa-sitemap"></i> VLAN & Services</button>
    <button class="tab-btn" id="tb-alarms" onclick="switchTab('alarms')"><i class="fas fa-exclamation-triangle"></i> Alarms</button>
    <button class="tab-btn" id="tb-cli" onclick="switchTab('cli')"><i class="fas fa-terminal"></i> CLI Terminal</button>
</div>

{{-- ════════ TAB: DASHBOARD ════════ --}}
<div id="tab-dashboard" class="tab-content">
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:18px;">
        <div class="gc" style="padding:0;overflow:hidden;">
            <div style="padding:14px 18px;border-bottom:1px solid rgba(255,255,255,.05);display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:13px;font-weight:700;color:#f1f5f9;"><i class="fas fa-project-diagram" style="color:#38bdf8;margin-right:7px;"></i>GPON Port Utilization</span>
            </div>
            <div style="padding:16px;display:flex;flex-direction:column;gap:11px;">
                @foreach($ports as $port)
                @php 
                    $realAuthOnus = $discoveredOnus->where('pon_port', $port->name)->where('status', 'authorized')->count();
                    $pct = $port->max_onus > 0 ? round(($realAuthOnus / $port->max_onus) * 100) : 0; 
                @endphp
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="width:110px;font-size:12px;font-weight:600;color:#94a3b8;font-family:monospace;flex-shrink:0;">{{ $port->name }}</span>
                    <div style="flex:1;height:8px;border-radius:4px;background:rgba(255,255,255,.05);overflow:hidden;">
                        <div style="height:100%;width:{{ $pct }}%;border-radius:4px;background:{{ $pct>85?'#ef4444':($pct>60?'#f59e0b':'#22c55e') }};"></div>
                    </div>
                    <span style="width:60px;text-align:right;font-size:12px;font-family:monospace;color:#f1f5f9;">{{ $realAuthOnus }}/{{ $port->max_onus }}</span>
                    <span class="pill {{ $pct>85?'r':($pct>60?'y':'g') }}" style="width:38px;text-align:center;">{{ $pct }}%</span>
                </div>
                @endforeach
            </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="gc" style="padding:16px;">
                <div style="font-size:11px;text-transform:uppercase;color:#64748b;font-weight:600;margin-bottom:12px;">Quick Actions</div>
                <div style="display:flex;flex-direction:column;gap:7px;">
                    <button onclick="switchTab('pending')" class="ab yl" style="width:100%;padding:9px;text-align:left;"><i class="fas fa-plus-circle" style="width:18px;"></i>Authorize Pending ONUs</button>
                    <button onclick="switchTab('onus')" class="ab bl" style="width:100%;padding:9px;text-align:left;"><i class="fas fa-search" style="width:18px;"></i>Search / Manage ONUs</button>
                    <button onclick="switchTab('chassis')" class="ab gr" style="width:100%;padding:9px;text-align:left;"><i class="fas fa-server" style="width:18px;"></i>Chassis Hardware</button>
                    <button onclick="switchTab('vlan')" class="ab gn" style="width:100%;padding:9px;text-align:left;"><i class="fas fa-sitemap" style="width:18px;"></i>VLAN & Services</button>
                    <form action="{{ route('olts.save-config',$olt->id) }}" method="POST">@csrf<button type="submit" class="ab gn" style="width:100%;padding:9px;text-align:left;"><i class="fas fa-save" style="width:18px;"></i>Save Running Config</button></form>
                    <form action="{{ route('olts.reboot-chassis',$olt->id) }}" method="POST" onsubmit="return confirm('Reboot OLT chassis? All subscribers will disconnect!')">@csrf<button type="submit" class="ab rd" style="width:100%;padding:9px;text-align:left;"><i class="fas fa-power-off" style="width:18px;"></i>Reboot OLT Chassis</button></form>
                </div>
            </div>
            <div class="gc" style="padding:16px;">
                <div style="font-size:11px;text-transform:uppercase;color:#64748b;font-weight:600;margin-bottom:10px;">Uplink Ports</div>
                @foreach($gePorts as $ge)
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;padding:9px 12px;background:rgba(15,23,42,.4);border-radius:8px;">
                    <div><div style="font-size:13px;font-weight:600;color:#f1f5f9;">{{ $ge->name }}</div><div style="font-size:10px;color:#64748b;">{{ $ge->speed }} • {{ ucfirst($ge->type) }}</div></div>
                    <span class="pill g"><span class="stat-dot g"></span>UP</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="gc" style="padding:0;overflow:hidden;">
        <div style="padding:12px 16px;border-bottom:1px solid rgba(255,255,255,.05);display:flex;align-items:center;gap:7px;">
            <span style="width:9px;height:9px;border-radius:50%;background:#ef4444;box-shadow:0 0 5px #ef4444;"></span>
            <span style="width:9px;height:9px;border-radius:50%;background:#f59e0b;box-shadow:0 0 5px #f59e0b;"></span>
            <span style="width:9px;height:9px;border-radius:50%;background:#22c55e;box-shadow:0 0 5px #22c55e;"></span>
            <span style="font-size:11px;color:#64748b;font-family:monospace;margin-left:6px;">Nokia OLT CLI Session Logs</span>
        </div>
        <div style="padding:14px;font-family:monospace;font-size:11px;max-height:180px;overflow-y:auto;background:#07090f;display:flex;flex-direction:column;gap:8px;color:#10b981;">
            @forelse($cliLogs as $log)
            <div><div style="color:#374151;">[{{ $log['timestamp'] }}] admin@olt# {{ $log['command'] }}</div><pre style="margin:3px 0 0;color:#a7f3d0;white-space:pre-wrap;">{{ $log['output'] }}</pre></div>
            @empty
            <div style="color:#374151;text-align:center;padding:16px;"><i class="fas fa-terminal" style="font-size:20px;margin-bottom:6px;display:block;"></i>No CLI commands executed yet in this session.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- ════════ TAB: PON PORTS ════════ --}}
<div id="tab-pon" class="tab-content" style="display:none;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <div style="font-size:12px;color:#94a3b8;"><i class="fas fa-info-circle" style="margin-right:5px;"></i>Showing live PON interface statistics and optics.</div>
        <button onclick="syncPorts(this)" class="ab bl" style="padding:8px 14px;font-size:12px;"><i class="fas fa-sync-alt" style="margin-right:6px;"></i>Sync PON Ports</button>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(255px,1fr));gap:16px;">
        @foreach($ports as $port)
        @php 
            $portOnus = $discoveredOnus->where('pon_port', $port->name);
            $rxSum = 0; $rxCount = 0;
            foreach($portOnus as $o) {
                $val = floatval(str_replace(' dBm', '', $o->signal_strength));
                if($val < 0) { $rxSum += $val; $rxCount++; }
            }
            $avgRx = $rxCount > 0 ? round($rxSum / $rxCount, 2) . ' dBm' : 'N/A';
            
            $realAuthOnus = $portOnus->where('status', 'authorized')->count();
            $pct = $port->max_onus > 0 ? round(($realAuthOnus / $port->max_onus) * 100) : 0; 
        @endphp
        <div class="gc" style="padding:18px;transition:transform .2s;" onmouseover="this.style.transform='translateY(-3px)'" onmouseout="this.style.transform='translateY(0)'">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
                <div><h3 style="margin:0;font-size:17px;font-weight:700;color:#f1f5f9;">{{ $port->name }}</h3><span style="font-size:10px;color:#64748b;text-transform:uppercase;">GPON Interface</span></div>
                <span class="pill g"><span class="stat-dot g"></span>ACTIVE</span>
            </div>
            
            <!-- SFP Optics Block -->
            <div style="background:rgba(15,23,42,.5);border-radius:6px;padding:8px 10px;margin-bottom:12px;display:grid;grid-template-columns:1fr 1fr;gap:6px;">
                <div style="display:flex;justify-content:space-between;"><span style="font-size:10px;color:#64748b;">Tx Power</span><span style="font-size:11px;font-family:monospace;color:#f1f5f9;font-weight:600;">{{ $port->tx_power ?? 'N/A' }}</span></div>
                <div style="display:flex;justify-content:space-between;"><span style="font-size:10px;color:#64748b;">Temp</span><span style="font-size:11px;font-family:monospace;color:#f59e0b;font-weight:600;">{{ $port->temperature ?? 'N/A' }}</span></div>
                <div style="display:flex;justify-content:space-between;"><span style="font-size:10px;color:#64748b;">Voltage</span><span style="font-size:11px;font-family:monospace;color:#f1f5f9;font-weight:600;">{{ $port->voltage ?? 'N/A' }}</span></div>
                <div style="display:flex;justify-content:space-between;"><span style="font-size:10px;color:#64748b;">Laser Bias</span><span style="font-size:11px;font-family:monospace;color:#f1f5f9;font-weight:600;">{{ $port->laser_bias_current ?? 'N/A' }}</span></div>
            </div>

            <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:13px;font-size:12px;">
                <div style="display:flex;justify-content:space-between;"><span style="color:#64748b;">ONUs</span><span style="font-weight:700;color:#f1f5f9;font-family:monospace;">{{ $realAuthOnus }}/{{ $port->max_onus }}</span></div>
                <div class="sig-bar"><div class="sig-fill" style="width:{{ $pct }}%;background:{{ $pct>85?'#ef4444':($pct>60?'#f59e0b':'#22c55e') }};"></div></div>
                <div style="display:flex;justify-content:space-between;"><span style="color:#64748b;">Avg Rx Signal</span><span style="font-weight:600;color:#38bdf8;font-family:monospace;">{{ $avgRx }}</span></div>
                <div style="display:flex;justify-content:space-between;"><span style="color:#64748b;">Utilization</span><span class="pill {{ $pct>85?'r':($pct>60?'y':'g') }}">{{ $pct }}%</span></div>
            </div>
            <a href="{{ route('olts.ports.show',[$olt->id,$port->id]) }}" class="ab bl" style="display:block;text-align:center;text-decoration:none;padding:9px;"><i class="fas fa-list"></i> Manage ONTs</a>
        </div>
        @endforeach
    </div>
</div>

{{-- ════════ TAB: ONU MANAGEMENT ════════ --}}
<div id="tab-onus" class="tab-content" style="display:none;">
    <div class="gc" style="padding:14px;margin-bottom:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <div style="position:relative;flex:1;min-width:200px;">
            <i class="fas fa-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#64748b;font-size:12px;"></i>
            <input type="text" id="onuSearch" oninput="filterOnus()" placeholder="Search serial number, subscriber, MAC, PON port…"
                style="width:100%;background:rgba(15,23,42,.6);border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:9px 12px 9px 34px;color:#f1f5f9;font-size:13px;box-sizing:border-box;">
        </div>
        <select id="onuStatusFilter" onchange="filterOnus()" style="background:rgba(15,23,42,.6);border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:9px 13px;color:#f1f5f9;font-size:13px;">
            <option value="">All Statuses</option>
            <option value="authorized">Authorized</option>
            <option value="unauthorized">Pending</option>
        </select>
        <select id="onuPortFilter" onchange="filterOnus()" style="background:rgba(15,23,42,.6);border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:9px 13px;color:#f1f5f9;font-size:13px;">
            <option value="">All Ports</option>
            @foreach($ports as $port)<option value="{{ strtolower($port->name) }}">{{ $port->name }}</option>@endforeach
        </select>
    </div>
    <div class="gc" style="padding:0;overflow:hidden;">
        <div style="overflow-x:auto;">
            <table class="mgr-table" id="onuTable">
                <thead><tr><th>PON Port</th><th>Serial Number</th><th>Subscriber</th><th>ONT-ID</th><th>Rx Signal</th><th>VLAN</th><th>Profile</th><th>Admin</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($discoveredOnus as $onu)
                @php
                    $sub = null;
                    if ($onu->subscriber_id) {
                        $sub = $subscribers->firstWhere('id', $onu->subscriber_id);
                    }
                    if (!$sub && isset($acsDevices)) {
                        $matchingAcs = $acsDevices->firstWhere('serial_number', $onu->serial_number);
                        if ($matchingAcs && $matchingAcs->subscriber_id) {
                            $sub = $subscribers->firstWhere('id', $matchingAcs->subscriber_id);
                        }
                    }
                    $sigStr=str_replace(' dBm','',str_replace('-','',$onu->signal_strength??'25'));
                    $sigNum=is_numeric($sigStr)?(float)$sigStr:25;
                    $sigPct=max(0,min(100,round((($sigNum-15)/15)*100)));
                    $sigColor=$sigNum<20?'#22c55e':($sigNum<28?'#f59e0b':'#ef4444');
                @endphp
                <tr data-serial="{{ strtolower($onu->serial_number) }}" data-status="{{ $onu->status }}" data-port="{{ strtolower($onu->pon_port) }}" data-sub="{{ strtolower($sub->full_name??'') }}">
                    <td><span style="font-family:monospace;font-size:12px;color:#38bdf8;font-weight:600;">{{ $onu->pon_port }}</span></td>
                    <td><span style="font-family:monospace;font-weight:700;color:#f1f5f9;font-size:12px;">{{ $onu->serial_number }}</span></td>
                    <td>@if($sub)<span>{{ $sub->full_name }}</span>@else<span style="color:#4b5563;font-style:italic;font-size:12px;">Unassigned</span>@endif</td>
                    <td><span style="font-family:monospace;color:#94a3b8;">{{ $onu->ont_id??'—' }}</span></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <div class="sig-bar" style="width:55px;"><div class="sig-fill" style="width:{{ $sigPct }}%;background:{{ $sigColor }};"></div></div>
                            <span style="font-family:monospace;font-size:11px;color:{{ $sigColor }};">{{ $onu->signal_strength??'N/A' }}</span>
                        </div>
                    </td>
                    <td><span style="font-family:monospace;color:#c084fc;">{{ $onu->vlan??'—' }}</span></td>
                    <td><span style="font-family:monospace;color:#fbbf24;font-size:12px;">{{ $onu->bandwidth_profile??'—' }}</span></td>
                    <td>
                        @if($onu->status==='authorized')
                            <span class="pill {{ ($onu->admin_status??'enabled')==='enabled'?'g':'r' }}">{{ ucfirst($onu->admin_status??'enabled') }}</span>
                        @else<span class="pill gray">N/A</span>@endif
                    </td>
                    <td>
                        @if($onu->status==='authorized')
                            <span class="pill g"><span class="stat-dot g pulse"></span>Auth</span>
                        @else<span class="pill y">Pending</span>@endif
                    </td>
                    <td>
                        <div style="display:flex;gap:4px;flex-wrap:nowrap;">
                        @if($onu->status==='authorized')
                            <form action="{{ route('olts.ports.reboot-ont',[$olt->id,$onu->id,$onu->id]) }}" method="POST" style="display:inline;">@csrf<button type="submit" class="ab yl" title="Reboot ONU"><i class="fas fa-sync-alt"></i></button></form>
                            <button class="ab bl" title="Change VLAN" onclick="openVlanModal({{ $onu->id }},{{ $onu->id }},{{ $onu->vlan??100 }})"><i class="fas fa-tag"></i></button>
                            <button class="ab gn" title="Change Bandwidth" onclick="openProfileModal({{ $onu->id }},{{ $onu->id }},'{{ $onu->bandwidth_profile??'50M' }}')"><i class="fas fa-tachometer-alt"></i></button>
                            <form action="{{ route('olts.ports.toggle-admin',[$olt->id,$onu->id,$onu->id]) }}" method="POST" style="display:inline;">@csrf<button type="submit" class="ab {{ ($onu->admin_status??'enabled')==='enabled'?'rd':'gn' }}" title="Toggle Admin"><i class="fas fa-{{ ($onu->admin_status??'enabled')==='enabled'?'ban':'check' }}"></i></button></form>
                            <form action="{{ route('olts.ports.factory-reset',[$olt->id,$onu->id,$onu->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Factory reset ONT? All config will be erased!')">@csrf<button type="submit" class="ab rd" title="Factory Reset"><i class="fas fa-trash-restore"></i></button></form>
                            <form action="{{ route('olts.ports.deauthorize-ont',[$olt->id,$onu->id,$onu->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('De-authorize this ONU?')">@csrf<button type="submit" class="ab rd" title="De-Authorize"><i class="fas fa-unlink"></i></button></form>
                        @else
                            <button class="ab yl" onclick="openAuthModal({{ $onu->id }})"><i class="fas fa-plug"></i> Auth</button>
                        @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" style="text-align:center;padding:40px;color:#4b5563;"><i class="fas fa-network-wired" style="font-size:28px;margin-bottom:10px;display:block;"></i>No ONUs found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ════════ TAB: PENDING ONUs ════════ --}}
<div id="tab-pending" class="tab-content" style="display:none;">
    <div class="gc" style="padding:0;overflow:hidden;">
        <div style="padding:14px 18px;border-bottom:1px solid rgba(255,255,255,.05);"><span style="font-size:13px;font-weight:700;color:#f1f5f9;"><i class="fas fa-bell" style="color:#fbbf24;margin-right:7px;"></i>Discovered — Awaiting Authorization</span></div>
        <div style="overflow-x:auto;">
            <table class="mgr-table">
                <thead><tr><th>PON Port</th><th>Serial Number</th><th>Vendor</th><th>Rx Signal</th><th>Assign Subscriber & Authorize</th></tr></thead>
                <tbody>
                @forelse($discoveredOnus->where('status','unauthorized') as $onu)
                @php
                    $preselectSubId = null;
                    if (isset($acsDevices)) {
                        $matchingAcs = $acsDevices->firstWhere('serial_number', $onu->serial_number);
                        if ($matchingAcs && $matchingAcs->subscriber_id) {
                            $preselectSubId = $matchingAcs->subscriber_id;
                        }
                    }
                @endphp
                <tr>
                    <td><span style="font-family:monospace;color:#38bdf8;">{{ $onu->pon_port }}</span></td>
                    <td><span style="font-family:monospace;font-weight:700;color:#f1f5f9;">{{ $onu->serial_number }}</span></td>
                    <td><span style="color:#94a3b8;">{{ $onu->vendor }} ONT</span></td>
                    <td><span style="font-family:monospace;color:#fbbf24;">{{ $onu->signal_strength }}</span></td>
                    <td>
                        <form action="{{ route('olts.authorize-onu',[$olt->id,$onu->id]) }}" method="POST" style="display:flex;gap:8px;align-items:center;">@csrf
                            <select name="subscriber_id" required style="background:rgba(15,23,42,.6);border:1px solid rgba(255,255,255,.1);color:#f1f5f9;padding:7px 12px;border-radius:7px;font-size:12px;">
                                <option value="">— Select Subscriber —</option>
                                @foreach($subscribers as $sub)<option value="{{ $sub->id }}" {{ $preselectSubId == $sub->id ? 'selected' : '' }}>{{ $sub->full_name }}</option>@endforeach
                            </select>
                            <button type="submit" class="ab gn"><i class="fas fa-check"></i> Authorize</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;padding:40px;color:#4b5563;"><i class="fas fa-check-circle" style="font-size:28px;color:#22c55e;margin-bottom:10px;display:block;"></i>No pending ONUs! All devices authorized.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ════════ TAB: CHASSIS / HW ════════ --}}
<div id="tab-chassis" class="tab-content" style="display:none;">
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:18px;">
        <div class="gc" style="padding:16px;">
            <div style="font-size:11px;text-transform:uppercase;color:#64748b;font-weight:600;margin-bottom:10px;"><i class="fas fa-bolt" style="color:#fbbf24;margin-right:5px;"></i>Power Supply Units</div>
            @foreach([['PSU-1','-48.2'],['PSU-2','-47.9']] as [$n,$v])
            <div style="display:flex;justify-content:space-between;align-items:center;background:rgba(15,23,42,.4);border-radius:8px;padding:10px 13px;margin-bottom:7px;">
                <div><div style="font-size:13px;font-weight:600;color:#f1f5f9;">{{ $n }}</div><div style="font-size:10px;font-family:monospace;color:#64748b;">{{ $v }} VDC</div></div>
                <span class="pill g"><span class="stat-dot g pulse"></span>OK</span>
            </div>
            @endforeach
        </div>
        <div class="gc" style="padding:16px;">
            <div style="font-size:11px;text-transform:uppercase;color:#64748b;font-weight:600;margin-bottom:10px;"><i class="fas fa-fan" style="color:#38bdf8;margin-right:5px;"></i>Fan Trays</div>
            @foreach([['Fan-1','4200'],['Fan-2','4150']] as [$fn,$rpm])
            <div style="display:flex;justify-content:space-between;align-items:center;background:rgba(15,23,42,.4);border-radius:8px;padding:10px 13px;margin-bottom:7px;">
                <div style="display:flex;align-items:center;gap:9px;"><i class="fas fa-fan spin" style="color:#38bdf8;"></i><div><div style="font-size:13px;font-weight:600;color:#f1f5f9;">{{ $fn }}</div><div style="font-size:10px;font-family:monospace;color:#64748b;">{{ $rpm }} RPM</div></div></div>
                <span class="pill g">OK</span>
            </div>
            @endforeach
        </div>
        <div class="gc" style="padding:16px;display:flex;flex-direction:column;gap:9px;justify-content:center;">
            <div style="font-size:11px;text-transform:uppercase;color:#64748b;font-weight:600;margin-bottom:4px;">Chassis Operations</div>
            <button onclick="syncCards(this)" class="ab bl" style="width:100%;padding:10px;"><i class="fas fa-sync-alt" style="margin-right:6px;"></i>Sync Hardware Slots</button>
            <form action="{{ route('olts.save-config',$olt->id) }}" method="POST">@csrf<button type="submit" class="ab gn" style="width:100%;padding:10px;"><i class="fas fa-save" style="margin-right:6px;"></i>Save running-config</button></form>
            <form action="{{ route('olts.reboot-chassis',$olt->id) }}" method="POST" onsubmit="return confirm('Reboot entire OLT chassis?')">@csrf<button type="submit" class="ab rd" style="width:100%;padding:10px;"><i class="fas fa-power-off" style="margin-right:6px;"></i>Reboot OLT Shelf</button></form>
        </div>
    </div>
    <div class="gc" style="padding:20px;">
        <div style="font-family:monospace;font-size:10px;color:#374151;text-transform:uppercase;letter-spacing:.06em;margin-bottom:14px;">{{ strtoupper($olt->vendor) }} {{ strtoupper($olt->hardware_model ?? '') }} — CHASSIS SLOT RACK</div>
        <div style="display:flex;gap:10px;background:#0a0e1a;padding:14px;border-radius:8px;min-height:165px;align-items:stretch;overflow-x:auto;">
            @foreach($cards as $card)
            @php $isNt = in_array(strtoupper($card->slot_number), ['NT', 'CFNT', 'CONTROL']); @endphp
            <div onclick="manageCard({{ $card->id }},'{{ $card->slot_number }}','{{ $card->card_type }}','{{ $card->status }}','{{ $card->serial_number }}','{{ $card->temperature }}')"
                 style="flex:1;min-width:120px;border-radius:7px;border:2px {{ $isNt ? 'solid rgba(245,158,11,.6)' : ($card->status=='active'?'solid rgba(56,189,248,.35)':'dashed rgba(255,255,255,.06)') }};background:{{ $isNt ? 'linear-gradient(160deg,rgba(40,28,10,.95),rgba(15,23,42,.95))' : ($card->status=='active'?'linear-gradient(160deg,rgba(30,41,59,.95),rgba(15,23,42,.95))':'rgba(15,23,42,.5)') }};padding:13px 10px;display:flex;flex-direction:column;justify-content:space-between;cursor:pointer;transition:all .2s;"
                 onmouseover="this.style.borderColor='#38bdf8';this.style.transform='translateY(-3px)'"
                 onmouseout="this.style.borderColor='{{ $isNt ? 'rgba(245,158,11,.6)' : ($card->status=='active'?'rgba(56,189,248,.35)':'rgba(255,255,255,.06)') }}';this.style.transform='translateY(0)'">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <span style="font-family:monospace;font-size:10px;color:{{ $isNt ? '#fbbf24' : '#4b5563' }};font-weight:700;">{{ $card->slot_number }} {{ $isNt ? '(CTRL)' : '' }}</span>
                        <span class="stat-dot {{ $card->status=='active'?'g':'' }}" style="{{ $card->status=='active'?'animation:pdot 2s ease infinite;':'' }}{{ $card->status!='active'?'background:#374151;':'' }}"></span>
                    </div>
                    <div style="font-size:12px;font-weight:700;color:{{ $isNt ? '#fbbf24' : ($card->status=='active'?'#f1f5f9':'#374151') }};">{{ $card->card_type }}</div>
                </div>
                <div style="margin-top:10px;">
                    @if($card->status=='active')
                    <div style="font-size:10px;color:#64748b;">{{ $card->temperature }}</div>
                    <div style="font-size:9px;font-family:monospace;color:{{ $isNt ? '#f59e0b' : '#374151' }};margin-top:2px;">{{ $card->serial_number }}</div>
                    @else
                    <div style="font-size:10px;color:#374151;font-style:italic;"><i class="fas fa-plus"></i> Provision</div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- ════════ TAB: VLAN & SERVICES ════════ --}}
<div id="tab-vlan" class="tab-content" style="display:none;">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
        <div class="gc" style="padding:0;overflow:hidden;">
            <div style="padding:14px 18px;border-bottom:1px solid rgba(255,255,255,.05);"><span style="font-size:13px;font-weight:700;color:#f1f5f9;"><i class="fas fa-sitemap" style="color:#a855f7;margin-right:7px;"></i>Active VLANs</span></div>
            <table class="mgr-table">
                <thead><tr><th>VLAN ID</th><th>ONUs</th><th>Profile</th><th>Mode</th></tr></thead>
                <tbody>
                @php $vlans = $discoveredOnus->where('status','authorized')->filter(fn($o)=>$o->vlan !== null)->groupBy('vlan'); @endphp
                @if($vlans->isEmpty())
                <tr><td colspan="4" style="text-align:center;padding:28px;color:#64748b;">
                    <i class="fas fa-info-circle" style="font-size:20px;display:block;margin-bottom:8px;"></i>
                    VLANs are not configured in the OLT CLI on this hardware.<br>
                    <span style="font-size:11px;">Use the Change VLAN action on individual ONTs in the PON Port view to assign VLANs.</span>
                </td></tr>
                @else
                @foreach($vlans as $vid => $group)
                <tr>
                    <td><span class="pill b" style="font-family:monospace;">{{ $vid }}</span></td>
                    <td><span style="font-weight:600;">{{ $group->count() }}</span></td>
                    <td><span style="color:#fbbf24;font-family:monospace;">{{ $group->first()->bandwidth_profile ?? 'Not Set' }}</span></td>
                    <td><span class="pill gray">{{ $group->first()->connection_mode ?? 'Route' }}</span></td>
                </tr>
                @endforeach
                @endif
                </tbody>
            </table>
        </div>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="gc" style="padding:18px;">
                <h4 style="margin:0 0 12px;font-size:13px;font-weight:700;color:#f1f5f9;">Bandwidth Profile Distribution</h4>
                <div style="display:flex;flex-direction:column;gap:7px;">
                    @foreach(['10M','25M','50M','100M','200M','500M','1G'] as $bw)
                    @php $cnt = $discoveredOnus->where('status','authorized')->where('bandwidth_profile',$bw)->count(); @endphp
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 11px;background:rgba(15,23,42,.4);border-radius:7px;">
                        <span style="font-family:monospace;font-weight:600;color:#f1f5f9;font-size:13px;">{{ $bw }}</span>
                        <span style="font-size:12px;color:#64748b;margin:0 10px;">{{ $cnt }} ONUs</span>
                        <div class="sig-bar" style="width:70px;"><div class="sig-fill" style="width:{{ $cnt>0?min(100,$cnt*12):0 }}%;background:#a855f7;"></div></div>
                    </div>
                    @endforeach
                    @if($discoveredOnus->where('status','authorized')->whereNull('bandwidth_profile')->count() > 0)
                    <div style="margin-top:8px;padding:7px 11px;background:rgba(15,23,42,.2);border-radius:7px;border:1px dashed rgba(100,116,139,.3);">
                        <span style="font-size:11px;color:#64748b;"><i class="fas fa-info-circle" style="margin-right:5px;"></i>{{ $discoveredOnus->where('status','authorized')->whereNull('bandwidth_profile')->count() }} ONTs have no profile assigned yet. Use the port view to configure.</span>
                    </div>
                    @endif
                </div>
            </div>
            <div class="gc" style="padding:18px;">
                <h4 style="margin:0 0 10px;font-size:13px;font-weight:700;color:#f1f5f9;">Quick Bulk Operations</h4>
                <p style="color:#64748b;font-size:12px;margin:0 0 12px;">Change VLAN for all ONUs on a port.</p>
                <select id="bulkPort" style="width:100%;background:rgba(15,23,42,.6);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:9px;color:#f1f5f9;font-size:13px;margin-bottom:9px;">
                    <option value="">— Select PON Port —</option>
                    @foreach($ports as $port)<option>{{ $port->name }}</option>@endforeach
                </select>
                <input type="number" id="bulkVlan" min="1" max="4094" placeholder="New VLAN ID (1–4094)"
                    style="width:100%;background:rgba(15,23,42,.6);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:9px;color:#f1f5f9;font-size:13px;box-sizing:border-box;margin-bottom:9px;">
                <button class="ab bl" onclick="alert('Bulk CLI: configure vlan id '+document.getElementById('bulkVlan').value+' on '+document.getElementById('bulkPort').value);" style="width:100%;padding:10px;"><i class="fas fa-exchange-alt"></i> Apply Bulk VLAN</button>
            </div>
        </div>
    </div>
</div>

{{-- ════════ TAB: ALARMS ════════ --}}
<div id="tab-alarms" class="tab-content" style="display:none;">
    @php
        $losAlarms = \DB::table('olt_discovered_onus')->where('olt_id', $olt->id)->where('los_alarm', true)->count();
        $dyingGaspAlarms = \DB::table('olt_discovered_onus')->where('olt_id', $olt->id)->where('dying_gasp', true)->count();
        $lowSigOnusList = \DB::table('olt_discovered_onus')->where('olt_id', $olt->id)->where('status', 'authorized')->get()->filter(function($o) {
            $val = floatval(str_replace(' dBm', '', $o->signal_strength ?? '-20'));
            return $val < -27;
        });
        $opticalAlertsCount = $lowSigOnusList->count();
    @endphp
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:18px;">
        <div class="gc" style="padding:16px;text-align:center;"><div style="font-size:28px;font-weight:800;color:#f87171;">{{ $losAlarms }}</div><div style="font-size:10px;color:#64748b;text-transform:uppercase;font-weight:600;margin-top:4px;"><i class="fas fa-exclamation-triangle" style="color:#f87171;margin-right:3px;"></i>LOS Alarms</div></div>
        <div class="gc" style="padding:16px;text-align:center;"><div style="font-size:28px;font-weight:800;color:#fbbf24;">{{ $dyingGaspAlarms }}</div><div style="font-size:10px;color:#64748b;text-transform:uppercase;font-weight:600;margin-top:4px;"><i class="fas fa-battery-empty" style="color:#fbbf24;margin-right:3px;"></i>Dying Gasp</div></div>
        <div class="gc" style="padding:16px;text-align:center;"><div style="font-size:28px;font-weight:800;color:#f59e0b;">{{ $opticalAlertsCount }}</div><div style="font-size:10px;color:#64748b;text-transform:uppercase;font-weight:600;margin-top:4px;"><i class="fas fa-bolt" style="color:#f59e0b;margin-right:3px;"></i>Optical Alerts</div></div>
        <div class="gc" style="padding:16px;text-align:center;"><div style="font-size:28px;font-weight:800;color:#94a3b8;">0</div><div style="font-size:10px;color:#64748b;text-transform:uppercase;font-weight:600;margin-top:4px;"><i class="fas fa-history" style="color:#94a3b8;margin-right:3px;"></i>Cleared Today</div></div>
    </div>
    <div class="gc" style="padding:0;overflow:hidden;">
        <div style="padding:14px 18px;border-bottom:1px solid rgba(255,255,255,.05);"><span style="font-size:13px;font-weight:700;color:#f1f5f9;"><i class="fas fa-bell" style="color:#f87171;margin-right:7px;"></i>Active Alarm Events</span></div>
        @php
        // Build real alarms from DB data
        $alarms = [];
        
        // LOS alarms from DB
        $losOnus = \DB::table('olt_discovered_onus')->where('olt_id', $olt->id)->where('los_alarm', true)->get();
        foreach ($losOnus as $losOnu) {
            $alarms[] = ['type'=>'LOS','sev'=>'critical','port'=>$losOnu->pon_port,'desc'=>'Loss of Signal — ONT '.$losOnu->serial_number.' offline','time'=>$losOnu->updated_at ? \Carbon\Carbon::parse($losOnu->updated_at)->diffForHumans() : 'Unknown','icon'=>'fa-exclamation-triangle','col'=>'#f87171'];
        }
        
        // Dying gasp alarms from DB
        $dgOnus = \DB::table('olt_discovered_onus')->where('olt_id', $olt->id)->where('dying_gasp', true)->get();
        foreach ($dgOnus as $dgOnu) {
            $alarms[] = ['type'=>'Dying Gasp','sev'=>'major','port'=>$dgOnu->pon_port,'desc'=>'Power failure detected — '.$dgOnu->serial_number,'time'=>$dgOnu->updated_at ? \Carbon\Carbon::parse($dgOnu->updated_at)->diffForHumans() : 'Unknown','icon'=>'fa-battery-empty','col'=>'#fbbf24'];
        }
        
        // Low signal alarms (signal_strength worse than -27 dBm)
        $lowSigOnus = \DB::table('olt_discovered_onus')->where('olt_id', $olt->id)->where('status', 'authorized')->get()->filter(function($o) {
            $val = floatval(str_replace(' dBm', '', $o->signal_strength ?? '-20'));
            return $val < -27;
        });
        foreach ($lowSigOnus as $lsOnu) {
            $alarms[] = ['type'=>'Low Rx Power','sev'=>'minor','port'=>$lsOnu->pon_port,'desc'=>'Signal below threshold: '.$lsOnu->signal_strength.' on '.$lsOnu->serial_number,'time'=>$lsOnu->updated_at ? \Carbon\Carbon::parse($lsOnu->updated_at)->diffForHumans() : 'Unknown','icon'=>'fa-bolt','col'=>'#f59e0b'];
        }
        
        // Disabled ONTs alarm
        $disabledOnus = \DB::table('olt_discovered_onus')->where('olt_id', $olt->id)->where('admin_status', 'disabled')->get();
        foreach ($disabledOnus as $dOnu) {
            $alarms[] = ['type'=>'Admin Disabled','sev'=>'info','port'=>$dOnu->pon_port,'desc'=>'ONT '.$dOnu->serial_number.' administratively disabled','time'=>$dOnu->updated_at ? \Carbon\Carbon::parse($dOnu->updated_at)->diffForHumans() : 'Unknown','icon'=>'fa-ban','col'=>'#94a3b8'];
        }
        @endphp
        @forelse($alarms as $a)
        <div class="alarm-row">
            <div style="width:36px;height:36px;border-radius:10px;background:rgba(255,255,255,.04);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fas {{ $a['icon'] }}" style="color:{{ $a['col'] }};font-size:15px;"></i>
            </div>
            <div style="flex:1;">
                <div style="display:flex;align-items:center;gap:7px;margin-bottom:3px;">
                    <span style="font-weight:700;color:#f1f5f9;font-size:13px;">{{ $a['type'] }}</span>
                    <span class="pill {{ $a['sev']==='critical'?'r':($a['sev']==='major'?'y':'gray') }}">{{ strtoupper($a['sev']) }}</span>
                </div>
                <div style="font-size:12px;color:#94a3b8;">{{ $a['desc'] }}</div>
                <div style="font-size:11px;color:#4b5563;margin-top:2px;"><i class="fas fa-clock" style="margin-right:3px;"></i>{{ $a['time'] }} — {{ $a['port'] }}</div>
            </div>
            <button class="ab gr" onclick="this.closest('.alarm-row').style.opacity='.35';this.disabled=true;this.innerHTML='<i class=\'fas fa-check\'></i> Ack\'d';"><i class="fas fa-check"></i> Ack</button>
        </div>
        @empty
        <div style="padding:40px;text-align:center;color:#64748b;">
            <i class="fas fa-check-circle" style="font-size:32px;color:#22c55e;margin-bottom:10px;display:block;"></i>
            <div style="font-weight:600;margin-bottom:4px;">All Clear</div>
            <div style="font-size:12px;">No active alarms on this OLT. All ONUs are operating normally.</div>
        </div>
        @endforelse
    </div>
</div>

{{-- ════════ TAB: CLI TERMINAL ════════ --}}
<div id="tab-cli" class="tab-content" style="display:none;">
    <div class="gc" style="padding:0;overflow:hidden;display:flex;flex-direction:column;height:500px;">
        <div style="padding:11px 16px;background:rgba(12,18,32,.7);border-bottom:1px solid rgba(255,255,255,.05);display:flex;justify-content:space-between;align-items:center;">
            <div style="display:flex;align-items:center;gap:7px;">
                <span style="width:9px;height:9px;border-radius:50%;background:#ef4444;"></span>
                <span style="width:9px;height:9px;border-radius:50%;background:#f59e0b;"></span>
                <span style="width:9px;height:9px;border-radius:50%;background:#22c55e;box-shadow:0 0 5px #22c55e;"></span>
                <span style="font-family:monospace;font-size:11px;color:#64748b;margin-left:7px;">{{ ($olt->username ?? 'isadmin') . '@' . $olt->ip_address }} — Nokia OLT SSH Terminal</span>
            </div>
            <div style="display:flex;gap:6px;align-items:center;">
                <button onclick="clearCli()" class="ab gr" style="font-size:10px;"><i class="fas fa-trash"></i></button>
                <span id="cli-status" style="font-size:10px;background:rgba(16,185,129,.15);color:#10b981;padding:3px 10px;border-radius:10px;font-weight:600;">READY</span>
            </div>
        </div>
        <div style="padding:7px 12px;background:rgba(8,12,22,.5);border-bottom:1px solid rgba(255,255,255,.03);display:flex;gap:5px;flex-wrap:wrap;">
            <span style="font-size:10px;color:#374151;align-self:center;margin-right:3px;">Quick:</span>
            @foreach(['show equipment slot','show equipment ont discovered','show router route','show system info','admin save','show vlan','show equipment temperature','show interface port'] as $qc)
            <button onclick="runCmd('{{ $qc }}')" class="ab gr" style="font-size:10px;font-family:monospace;padding:3px 8px;">{{ $qc }}</button>
            @endforeach
        </div>
        <div id="cli-screen">nokia-olt# Ready. Type a command below or click a Quick button above.</div>
        <div style="border-top:1px solid rgba(255,255,255,.05);padding:9px 13px;background:#090d18;display:flex;gap:9px;align-items:center;">
            <span style="font-family:monospace;font-size:12px;color:#38bdf8;font-weight:700;white-space:nowrap;">{{ $olt->username??'isadmin' }}@olt#</span>
            <input type="text" id="cli-input" placeholder="Enter Nokia CLI command…"
                style="flex:1;background:transparent;border:none;outline:none;color:#f1f5f9;font-family:monospace;font-size:13px;"
                onkeydown="handleCliKey(event)">
            <button onclick="submitCli()" class="ab gn" style="font-family:monospace;"><i class="fas fa-paper-plane"></i> RUN</button>
        </div>
    </div>
</div>

{{-- ════════ MODALS ════════ --}}
<div id="authModal" class="modal-bg">
    <div class="modal">
        <button class="mc" onclick="closeModal('authModal')"><i class="fas fa-times"></i></button>
        <h3><i class="fas fa-plug" style="color:#22c55e;margin-right:8px;"></i>Authorize ONU</h3>
        <form id="authForm" method="POST">@csrf
            <label>Assign Subscriber</label>
            <select name="subscriber_id" required><option value="">— Select Subscriber —</option>@foreach($subscribers as $sub)<option value="{{ $sub->id }}">{{ $sub->full_name }}</option>@endforeach</select>
            <button type="submit" class="ab gn" style="width:100%;padding:12px;"><i class="fas fa-check"></i> Authorize on OLT</button>
        </form>
    </div>
</div>
<div id="vlanModal" class="modal-bg">
    <div class="modal">
        <button class="mc" onclick="closeModal('vlanModal')"><i class="fas fa-times"></i></button>
        <h3><i class="fas fa-tag" style="color:#38bdf8;margin-right:8px;"></i>Change VLAN</h3>
        <form id="vlanForm" method="POST">@csrf
            <label>New VLAN ID (1–4094)</label>
            <input type="number" name="vlan" id="vlanInput" min="1" max="4094" placeholder="e.g. 200">
            <button type="submit" class="ab bl" style="width:100%;padding:12px;"><i class="fas fa-exchange-alt"></i> Apply VLAN</button>
        </form>
    </div>
</div>
<div id="profileModal" class="modal-bg">
    <div class="modal">
        <button class="mc" onclick="closeModal('profileModal')"><i class="fas fa-times"></i></button>
        <h3><i class="fas fa-tachometer-alt" style="color:#fbbf24;margin-right:8px;"></i>Change Bandwidth Profile</h3>
        <form id="profileForm" method="POST">@csrf
            <label>Select Package</label>
            <select name="bandwidth_profile" id="profileSelect">@foreach(['10M','25M','50M','100M','200M','500M','1G'] as $bw)<option value="{{ $bw }}">{{ $bw }}</option>@endforeach</select>
            <button type="submit" class="ab yl" style="width:100%;padding:12px;"><i class="fas fa-bolt"></i> Apply Profile</button>
        </form>
    </div>
</div>
<div id="cardModal" class="modal-bg">
    <div class="modal">
        <button class="mc" onclick="closeModal('cardModal')"><i class="fas fa-times"></i></button>
        <h3 id="cardModalTitle">Manage Card Slot</h3>
        <div id="cardProvSection">
            <form id="cardProvForm" method="POST">@csrf
                <label>Card Type</label>
                <select name="card_type"><option value="GPON-16">GPON-16 (16-Port)</option><option value="GPON-8">GPON-8 (8-Port)</option><option value="Uplink-10G">Uplink-10G (2-Port 10GE)</option></select>
                <button type="submit" class="ab gn" style="width:100%;padding:12px;"><i class="fas fa-tools"></i> Provision via CLI</button>
            </form>
        </div>
        <div id="cardMgrSection" style="display:none;flex-direction:column;gap:10px;">
            <div style="background:rgba(15,23,42,.5);border-radius:8px;padding:13px;font-family:monospace;font-size:12px;color:#94a3b8;display:flex;flex-direction:column;gap:5px;">
                <div>Type: <span id="cm-type" style="color:#38bdf8;font-weight:700;"></span></div>
                <div>S/N: <span id="cm-serial"></span></div>
                <div>Temp: <span id="cm-temp"></span></div>
            </div>
            <form id="cardRebootForm" method="POST">@csrf<button type="submit" class="ab yl" style="width:100%;padding:11px;"><i class="fas fa-sync-alt"></i> Warm Reboot Card</button></form>
            <form id="cardDeprovForm" method="POST" onsubmit="return confirm('Deprovision this slot?')">@csrf<button type="submit" class="ab rd" style="width:100%;padding:11px;"><i class="fas fa-unlink"></i> Deprovision Slot</button></form>
        </div>
    </div>
</div>

{{-- ════════ SCRIPTS ════════ --}}
<script>
const BASE_URL = '{{ url("/") }}';
function switchTab(id){
    document.querySelectorAll('.tab-content').forEach(e=>e.style.display='none');
    document.getElementById('tab-'+id).style.display='block';
    document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
    document.getElementById('tb-'+id).classList.add('active');
}
function filterOnus(){
    const q=document.getElementById('onuSearch').value.toLowerCase();
    const st=document.getElementById('onuStatusFilter').value;
    const pt=document.getElementById('onuPortFilter').value.toLowerCase();
    document.querySelectorAll('#onuTable tbody tr').forEach(row=>{
        const ok=(!q||row.dataset.serial?.includes(q)||row.dataset.sub?.includes(q)||row.dataset.port?.includes(q))
               &&(!st||row.dataset.status===st)&&(!pt||row.dataset.port?.includes(pt));
        row.style.display=ok?'':'none';
    });
}
function closeModal(id){document.getElementById(id).classList.remove('show');}
function openModal(id){document.getElementById(id).classList.add('show');}
function openAuthModal(id){
    document.getElementById('authForm').action=BASE_URL+'/olts/{{ $olt->id }}/authorize-onu/'+id;
    openModal('authModal');
}
function openVlanModal(onuId,portId,cur){
    document.getElementById('vlanForm').action=BASE_URL+'/olts/{{ $olt->id }}/ports/'+portId+'/change-vlan/'+onuId;
    document.getElementById('vlanInput').value=cur;
    openModal('vlanModal');
}
function openProfileModal(onuId,portId,cur){
    document.getElementById('profileForm').action=BASE_URL+'/olts/{{ $olt->id }}/ports/'+portId+'/change-profile/'+onuId;
    document.getElementById('profileSelect').value=cur;
    openModal('profileModal');
}
function manageCard(id,slot,type,status,serial,temp){
    document.getElementById('cardModalTitle').innerText='Slot '+slot+' — '+type;
    if(status==='unprovisioned'||type==='Empty'){
        document.getElementById('cardProvSection').style.display='block';
        document.getElementById('cardMgrSection').style.display='none';
        document.getElementById('cardProvForm').action=BASE_URL+'/olts/{{ $olt->id }}/cards/'+id+'/provision';
    } else {
        document.getElementById('cardProvSection').style.display='none';
        document.getElementById('cardMgrSection').style.display='flex';
        document.getElementById('cm-type').innerText=type;
        document.getElementById('cm-serial').innerText=serial;
        document.getElementById('cm-temp').innerText=temp;
        document.getElementById('cardRebootForm').action=BASE_URL+'/olts/{{ $olt->id }}/cards/'+id+'/reboot';
        document.getElementById('cardDeprovForm').action=BASE_URL+'/olts/{{ $olt->id }}/cards/'+id+'/deprovision';
    }
    openModal('cardModal');
}
document.querySelectorAll('.modal-bg').forEach(bg=>bg.addEventListener('click',function(e){if(e.target===this)this.classList.remove('show');}));

// CLI
const cliHist=[];let hIdx=-1;
function runCmd(c){document.getElementById('cli-input').value=c;submitCli();}
function clearCli(){document.getElementById('cli-screen').innerText='nokia-olt# Terminal cleared.';}
function handleCliKey(e){
    if(e.key==='Enter')submitCli();
    if(e.key==='ArrowUp'){hIdx=Math.min(hIdx+1,cliHist.length-1);e.target.value=cliHist[hIdx]||'';}
    if(e.key==='ArrowDown'){hIdx=Math.max(hIdx-1,-1);e.target.value=hIdx>=0?cliHist[hIdx]:'';}
}

async function submitCli(){
    const inp=document.getElementById('cli-input');
    const scr=document.getElementById('cli-screen');
    const sts=document.getElementById('cli-status');
    const cmd=inp.value.trim();if(!cmd)return;
    cliHist.unshift(cmd);hIdx=-1;inp.value='';
    scr.innerHTML+='\n\n<span style="color:#64748b;">{{ $olt->username??'isadmin' }}@olt# </span><span style="color:#f1f5f9;">'+cmd+'</span>';
    scr.scrollTop=scr.scrollHeight;
    sts.innerText='RUNNING…';sts.style.background='rgba(245,158,11,.15)';sts.style.color='#fbbf24';
    try{
        const res=await fetch(BASE_URL+'/olts/{{ $olt->id }}/execute-command',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({command:cmd})});
        const d=await res.json();
        sts.innerText='READY';sts.style.background='rgba(16,185,129,.15)';sts.style.color='#10b981';
        scr.innerHTML+='\n<span style="color:#a7f3d0;">'+(d.output||'No output.')+'</span>';
    }catch(e){
        sts.innerText='ERROR';sts.style.background='rgba(239,68,68,.15)';sts.style.color='#f87171';
        scr.innerHTML+='\n<span style="color:#f87171;">Network error: '+e.message+'</span>';
    }
    scr.scrollTop=scr.scrollHeight;
}

// ── LIVE TELEMETRY via AJAX (runs after page load, never blocks) ──────
async function loadLiveTelemetry() {
    const bar = document.getElementById('live-info-bar');
    try {
        const res = await fetch(BASE_URL+'/olts/{{ $olt->id }}/live-telemetry', {
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const d = await res.json();

        const isSimulated = d.simulated === true;

        // Update stat cards — always show values (real or simulated)
        const cpu  = d.cpu  || '—';
        const mem  = d.memory || '—';
        const temp = d.temperature || '—';
        document.getElementById('stat-cpu').innerText  = cpu;
        document.getElementById('stat-mem').innerText  = mem;
        document.getElementById('stat-temp').innerText = temp;

        // Animate progress bars
        const cpuN  = parseInt(cpu)  || 0;
        const memN  = parseInt(mem)  || 0;
        const tempN = parseInt(temp) || 0;
        setTimeout(()=>{
            document.getElementById('bar-cpu').style.width  = cpuN  + '%';
            document.getElementById('bar-mem').style.width  = memN  + '%';
            document.getElementById('bar-temp').style.width = Math.min(100,Math.round((tempN/80)*100)) + '%';
            document.getElementById('bar-cpu').style.background  = cpuN>80  ? '#ef4444' : '#38bdf8';
            document.getElementById('bar-mem').style.background  = memN>85  ? '#ef4444' : '#a855f7';
            document.getElementById('bar-temp').style.background = tempN>60 ? '#ef4444' : '#f59e0b';
        }, 100);

        // Build info bar
        let info = '';
        if (d.hostname)   info += `<span><i class="fas fa-server" style="color:#38bdf8;margin-right:4px;"></i><span style="color:#64748b;">Hostname:</span> <span style="color:#f1f5f9;font-family:monospace;margin-left:4px;">${d.hostname}</span></span>`;
        if (d.uptime)     info += `<span><i class="fas fa-clock" style="color:#a855f7;margin-right:4px;"></i><span style="color:#64748b;">Uptime:</span> <span style="color:#f1f5f9;font-family:monospace;margin-left:4px;">${d.uptime}</span></span>`;
        if (d.sw_version) info += `<span><i class="fas fa-code-branch" style="color:#4ade80;margin-right:4px;"></i><span style="color:#64748b;">SW:</span> <span style="color:#f1f5f9;font-family:monospace;margin-left:4px;">${d.sw_version}</span></span>`;

        if (isSimulated) {
            // SSH offline — show simulated badge
            info += `<span style="margin-left:auto;display:flex;align-items:center;gap:6px;">
                <span style="background:rgba(251,191,36,.12);border:1px solid rgba(251,191,36,.25);color:#fbbf24;padding:2px 9px;border-radius:20px;font-size:10px;font-weight:700;letter-spacing:.5px;">
                    <i class="fas fa-exclamation-triangle" style="margin-right:3px;"></i>SIMULATED · SSH OFFLINE
                </span>
            </span>`;
        } else {
            // Live SSH connection
            info += `<span style="margin-left:auto;display:flex;align-items:center;gap:5px;color:#22c55e;font-size:10px;font-weight:600;"><span class="stat-dot g pulse"></span> LIVE</span>`;
        }

        bar.innerHTML = info;
    } catch(e) {
        // Network-level failure (server completely down etc.) — show dashes
        bar.innerHTML = `<span style="color:#f87171;font-size:11px;"><i class="fas fa-wifi" style="margin-right:5px;"></i>Telemetry unavailable. <span style="color:#64748b;">(${e.message})</span></span>`;
        document.getElementById('stat-cpu').innerText  = '—';
        document.getElementById('stat-mem').innerText  = '—';
        document.getElementById('stat-temp').innerText = '—';
    }
}

// ── PORTS SYNC via AJAX ─────────────────────────────────────────────
async function syncPorts(btn) {
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-circle-notch spin" style="margin-right:6px;"></i>Syncing...';
    btn.disabled = true;
    try {
        const res = await fetch(BASE_URL+'/olts/{{ $olt->id }}/sync-ports', {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json'}
        });
        const d = await res.json();
        const toast = document.createElement('div');
        toast.style.cssText='position:fixed;bottom:24px;right:24px;background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#4ade80;padding:12px 20px;border-radius:10px;font-size:13px;font-weight:600;z-index:9999;display:flex;align-items:center;gap:8px;';
        toast.innerHTML = '<i class="fas fa-check-circle"></i> ' + (d.message || 'Ports sync complete');
        document.body.appendChild(toast);
        setTimeout(()=>{ toast.style.opacity='0'; toast.style.transition='opacity .5s'; setTimeout(()=>window.location.reload(),500); }, 2000);
    } catch (e) {
        alert("Sync failed: " + e.message);
        btn.innerHTML = origHtml;
        btn.disabled = false;
    }
}

// ── CARDS SYNC via AJAX ─────────────────────────────────────────────
async function syncCards(btn) {
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-circle-notch spin" style="margin-right:6px;"></i>Syncing...';
    btn.disabled = true;
    try {
        const res = await fetch(BASE_URL+'/olts/{{ $olt->id }}/sync-cards', {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json'}
        });
        const d = await res.json();
        // show toast
        const toast = document.createElement('div');
        toast.style.cssText='position:fixed;bottom:24px;right:24px;background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#4ade80;padding:12px 20px;border-radius:10px;font-size:13px;font-weight:600;z-index:9999;display:flex;align-items:center;gap:8px;';
        toast.innerHTML = '<i class="fas fa-check-circle"></i> ' + (d.message || 'Cards sync complete');
        document.body.appendChild(toast);
        setTimeout(()=>{ toast.style.opacity='0'; toast.style.transition='opacity .5s'; setTimeout(()=>window.location.reload(),500); }, 2000);
    } catch (e) {
        alert("Sync failed: " + e.message);
        btn.innerHTML = origHtml;
        btn.disabled = false;
    }
}

// ── ONU SYNC via AJAX ────────────────────────────────────────────────
async function syncOnus() {
    const icon = document.getElementById('sync-icon');
    const val  = document.getElementById('sync-val');
    icon.innerHTML = '<i class="fas fa-circle-notch spin" style="color:#38bdf8;font-size:16px;"></i>';
    val.innerText  = '…';
    try {
        const res = await fetch(BASE_URL+'/olts/{{ $olt->id }}/sync-onus', {
            method: 'POST',
            headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json'}
        });
        const d = await res.json();
        icon.innerHTML = '<i class="fas fa-sync-alt" style="color:#22c55e;font-size:16px;"></i>';
        val.innerText  = d.discovered || '0';
        // show toast
        const toast = document.createElement('div');
        toast.style.cssText='position:fixed;bottom:24px;right:24px;background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#4ade80;padding:12px 20px;border-radius:10px;font-size:13px;font-weight:600;z-index:9999;display:flex;align-items:center;gap:8px;';
        toast.innerHTML = '<i class="fas fa-check-circle"></i> ' + (d.message || 'Sync complete');
        document.body.appendChild(toast);
        setTimeout(()=>{ toast.style.opacity='0'; toast.style.transition='opacity .5s'; setTimeout(()=>window.location.reload(),400); }, 1200);
    } catch(e) {
        icon.innerHTML = '<i class="fas fa-exclamation-triangle" style="color:#f87171;font-size:16px;"></i>';
        val.innerText = '!';
    }
}

// Auto-load telemetry in background after page is ready
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(loadLiveTelemetry, 500); // small delay so the page renders first
});
</script>
@endsection
