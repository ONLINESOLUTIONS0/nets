@extends('layouts.app')

@section('title', 'OLT Console — ' . $olt->name)

@section('olt_header_actions')
    <button type="button" onclick="pollLiveTelemetry(this)" class="solt-btn bl"><i class="fas fa-heartbeat"></i> Poll Live</button>
    <form action="{{ route('olts.sync', $olt->id) }}" method="POST" style="display:inline;">
        @csrf
        <button type="submit" class="solt-btn gn"><i class="fas fa-sync-alt"></i> Full OLT Sync</button>
    </form>
    <a href="{{ route('olts.edit', $olt->id) }}" class="solt-btn gr"><i class="fas fa-cog"></i> Settings</a>
@endsection

@section('content')
@include('olts.partials.nav')

<style>
.olt-tab-strip{display:flex;gap:4px;margin-bottom:18px;background:var(--card-bg);padding:6px;border-radius:10px;border:1px solid var(--border-color);flex-wrap:wrap;}
.olt-tab-btn{border:none;padding:8px 13px;border-radius:7px;font-size:12px;font-weight:600;cursor:pointer;color:var(--text-secondary);background:transparent;}
.olt-tab-btn.active{background:rgba(56,189,248,.14);color:#38bdf8;}
.olt-tab-btn:hover:not(.active){color:var(--text-primary);background:rgba(255,255,255,.04);}
#cli-screen{flex:1;padding:14px;font-family:monospace;font-size:12px;color:#34d399;overflow-y:auto;white-space:pre-wrap;background:#06090f;min-height:280px;}
</style>

@php
    $authOnus = $discoveredOnus->where('status', 'authorized');
    $pendingOnusList = $discoveredOnus->where('status', 'unauthorized');
    $totalOnus = $authOnus->count();
    $onlineOnus = $authOnus->where('oper_status', 'online')->count();
    $losOnusCount = $authOnus->where('oper_status', 'los')->count();
    $pendingCount = $pendingOnusList->count();
@endphp

<!-- OLT Title & Live Status Strip -->
<div class="solt-card-pad" style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <h1 style="margin:0;font-size:23px;font-weight:800;color:var(--text-primary);">{{ $olt->name }}</h1>
            <span class="solt-pill {{ strtolower($olt->status) === 'online' ? 'g' : 'r' }}">
                <span class="solt-dot {{ strtolower($olt->status) === 'online' ? 'g' : 'r' }}"></span> {{ strtoupper($olt->status) }}
            </span>
            <span class="solt-pill p">{{ $olt->vendor }} {{ $olt->hardware_model ?? 'Chassis' }} • {{ $ports->count() }}/{{ $olt->pon_port_capacity ?: 16 }} PON</span>
            <a href="{{ route('olts.odbs', ['olt_id' => $olt->id]) }}" class="solt-btn bl" style="padding:4px 10px;font-size:11.5px;"><i class="fas fa-box-open"></i> ODN &amp; Splitters</a>
        </div>
        <div style="font-size:12.5px;color:var(--text-secondary);margin-top:5px;" id="live-info-bar">
            <span style="font-family:monospace;color:var(--accent-blue);">{{ $olt->ip_address }}:{{ $olt->port ?? 22 }}</span>
            • User: <strong>{{ $olt->username ?? 'isadmin' }}</strong>
            • Hostname: <strong id="olt-hostname">{{ $olt->hostname ?? '—' }}</strong>
            • SW: <strong id="olt-sw">{{ $olt->sw_version ?? '—' }}</strong>
            • Uptime: <strong id="olt-uptime">{{ $olt->uptime ?? '—' }}</strong>
            • Last Sync: <strong id="olt-lastpoll">{{ $olt->last_polled_at ? $olt->last_polled_at->diffForHumans() : 'Cached' }}</strong>
            @if($olt->last_poll_status === 'unreachable' && $olt->last_poll_error)
                <span class="solt-pill r" style="margin-left:6px;" title="{{ $olt->last_poll_error }}">CLI Offline</span>
            @endif
        </div>
    </div>
</div>

<!-- KPI Row -->
<div class="solt-kpi-grid">
    <div class="solt-kpi"><div class="solt-kpi-lbl">CPU Load</div><div class="solt-kpi-val" id="stat-cpu" style="color:var(--accent-blue);">{{ $olt->cpu_usage ?? '—' }}</div></div>
    <div class="solt-kpi"><div class="solt-kpi-lbl">Memory</div><div class="solt-kpi-val" id="stat-mem" style="color:var(--accent-purple);">{{ $olt->memory_usage ?? '—' }}</div></div>
    <div class="solt-kpi"><div class="solt-kpi-lbl">Chassis Temp</div><div class="solt-kpi-val" id="stat-temp" style="color:var(--accent-amber);">{{ $olt->temperature ?? '—' }}</div></div>
    <div class="solt-kpi"><div class="solt-kpi-lbl">Online / Active ONUs</div><div class="solt-kpi-val" style="color:var(--accent-green);">{{ $onlineOnus }} <span style="font-size:14px;color:var(--text-secondary);">/ {{ $totalOnus }}</span></div></div>
    <div class="solt-kpi"><div class="solt-kpi-lbl">LOS / Offline</div><div class="solt-kpi-val" style="color:var(--accent-red);">{{ $losOnusCount }}</div></div>
    <div class="solt-kpi" style="cursor:pointer;" onclick="switchOltTab('pending')"><div class="solt-kpi-lbl">Unconfigured</div><div class="solt-kpi-val" style="color:var(--accent-amber);">{{ $pendingCount }}</div></div>
</div>

<!-- Tabs -->
<div class="olt-tab-strip">
    <button class="olt-tab-btn active" id="tb-dashboard" onclick="switchOltTab('dashboard')"><i class="fas fa-th-large"></i> Overview</button>
    <button class="olt-tab-btn" id="tb-pon" onclick="switchOltTab('pon')"><i class="fas fa-project-diagram"></i> PON Ports ({{ $ports->count() }})</button>
    <button class="olt-tab-btn" id="tb-layout" onclick="switchOltTab('layout')"><i class="fas fa-box-open"></i> Ports &amp; Splitters / FAT</button>
    <button class="olt-tab-btn" id="tb-onus" onclick="switchOltTab('onus')"><i class="fas fa-network-wired"></i> ONUs ({{ $totalOnus }})</button>
    <button class="olt-tab-btn" id="tb-pending" onclick="switchOltTab('pending')"><i class="fas fa-plug"></i> Unconfigured @if($pendingCount > 0)<span class="solt-badge-count">{{ $pendingCount }}</span>@endif</button>
    <button class="olt-tab-btn" id="tb-chassis" onclick="switchOltTab('chassis')"><i class="fas fa-server"></i> OLT Cards</button>
    <button class="olt-tab-btn" id="tb-vlan" onclick="switchOltTab('vlan')"><i class="fas fa-sitemap"></i> VLAN & Bulk</button>
    <button class="olt-tab-btn" id="tb-alarms" onclick="switchOltTab('alarms')"><i class="fas fa-exclamation-triangle"></i> Alarms</button>
    <button class="olt-tab-btn" id="tb-backups" onclick="switchOltTab('backups')"><i class="fas fa-archive"></i> Backups ({{ $backups->count() }})</button>
    <button class="olt-tab-btn" id="tb-cli" onclick="switchOltTab('cli')"><i class="fas fa-terminal"></i> CLI Terminal</button>
</div>

<!-- TAB: OVERVIEW -->
<div id="tab-dashboard" class="olt-tab-content">
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:16px;margin-bottom:16px;">
        <div class="solt-card">
            <div style="padding:14px 16px;border-bottom:1px solid var(--border-color);font-weight:700;font-size:14px;"><i class="fas fa-project-diagram" style="color:var(--accent-blue);margin-right:7px;"></i>GPON Port Utilization</div>
            <div style="padding:16px;display:flex;flex-direction:column;gap:10px;">
                @if($ports->isEmpty())
            <div class="solt-card-pad" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-color:rgba(56,189,248,.35);">
                <div style="font-size:13px;">No PON ports have been created on <strong>{{ $olt->name }}</strong> yet (OLT capacity: <strong>{{ $olt->pon_port_capacity ?: 16 }} PON Ports</strong>). Add PON ports manually or run Full OLT Sync.</div>
                <a href="{{ route('olts.odbs', ['olt_id' => $olt->id]) }}" class="solt-btn primary"><i class="fas fa-plus-circle"></i> Add PON Ports in ODN &amp; Splitters</a>
            </div>
        @endif

        @foreach($ports as $port)
                    @php $cnt = $port->authorized_onus; $pct = $port->max_onus > 0 ? round(($cnt / $port->max_onus) * 100) : 0; @endphp
                    <div style="display:flex;align-items:center;gap:10px;">
                        <a href="{{ route('olts.ports.show', [$olt->id, $port->id]) }}" style="width:125px;font-family:monospace;font-size:12px;font-weight:700;color:var(--accent-blue);text-decoration:none;">{{ $port->name }}</a>
                        <div style="flex:1;height:8px;border-radius:4px;background:var(--surface-subtle);overflow:hidden;">
                            <div style="height:100%;width:{{ $pct }}%;background:{{ $pct > 80 ? '#dc2626' : ($pct > 55 ? '#d97706' : '#059669') }};"></div>
                        </div>
                        <span style="width:60px;text-align:right;font-family:monospace;font-size:12px;">{{ $cnt }}/{{ $port->max_onus }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <div class="solt-card-pad">
                <div class="solt-label" style="margin-bottom:10px;">Quick Actions</div>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <button onclick="switchOltTab('pending')" class="solt-btn yl"><i class="fas fa-plug"></i> Authorize Unconfigured ONUs ({{ $pendingCount }})</button>
                    <button onclick="syncOnus(this)" class="solt-btn bl"><i class="fas fa-sync-alt"></i> Discover ONUs & Optics</button>
                    <form action="{{ route('olts.backups.capture', $olt->id) }}" method="POST">@csrf<button type="submit" class="solt-btn bl" style="width:100%;"><i class="fas fa-archive"></i> Capture Config Backup</button></form>
                    <form action="{{ route('olts.save-config', $olt->id) }}" method="POST">@csrf<button type="submit" class="solt-btn gn" style="width:100%;"><i class="fas fa-save"></i> Save Running Config</button></form>
                    <form action="{{ route('olts.reboot-chassis', $olt->id) }}" method="POST" onsubmit="var t = prompt('This reboots the WHOLE OLT and drops every subscriber on it.\nType REBOOT to confirm:'); if (t !== 'REBOOT') { return false; } this.confirm.value = t; return true;">@csrf<input type="hidden" name="confirm" value=""><button type="submit" class="solt-btn rd" style="width:100%;"><i class="fas fa-power-off"></i> Reboot Chassis</button></form>
                </div>
            </div>
            <div class="solt-card-pad">
                <div class="solt-label" style="margin-bottom:10px;">Uplink GE / XGE Ports</div>
                @foreach($gePorts as $ge)
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border:1px solid var(--border-color);border-radius:8px;margin-bottom:6px;">
                        <div><div style="font-weight:700;font-size:13px;">{{ $ge->name }}</div><div style="font-size:11px;color:var(--text-secondary);">{{ $ge->speed }} • {{ ucfirst($ge->type) }}</div></div>
                        <span class="solt-pill g">UP</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- TAB: PON PORTS -->
<div id="tab-pon" class="olt-tab-content" style="display:none;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <span style="font-size:13px;color:var(--text-secondary);">Click any port to view ONTs, configure default VLAN, Rx threshold, or autofind</span>
        <button onclick="syncPorts(this)" class="solt-btn bl"><i class="fas fa-sync-alt"></i> Sync PON Optics</button>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(265px,1fr));gap:14px;">
        @if($ports->isEmpty())
            <div class="solt-card-pad" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-color:rgba(56,189,248,.35);">
                <div style="font-size:13px;">No PON ports have been created on <strong>{{ $olt->name }}</strong> yet (OLT capacity: <strong>{{ $olt->pon_port_capacity ?: 16 }} PON Ports</strong>). Add PON ports manually or run Full OLT Sync.</div>
                <a href="{{ route('olts.odbs', ['olt_id' => $olt->id]) }}" class="solt-btn primary"><i class="fas fa-plus-circle"></i> Add PON Ports in ODN &amp; Splitters</a>
            </div>
        @endif

        @foreach($ports as $port)
            @php
                $portOnus = $authOnus->where('pon_port', $port->name);
                $pct = $port->max_onus > 0 ? round(($portOnus->count() / $port->max_onus) * 100) : 0;
            @endphp
            <div class="solt-card-pad">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;">
                    <div>
                        <h3 style="margin:0;font-size:16px;font-weight:800;">{{ $port->display_name }}</h3>
                        <div style="font-size:11px;color:var(--text-secondary);">{{ $port->description ? $port->name : ($port->pon_type . ' Interface') }} <a href="#" onclick="renamePort({{ $port->id }});return false;" style="color:var(--accent-blue);margin-left:6px;"><i class="fas fa-pen"></i> rename</a></div>
                    </div>
                    <span class="solt-pill {{ ($port->admin_status ?? 'enabled') === 'enabled' ? 'g' : 'r' }}">{{ strtoupper($port->admin_status ?? 'enabled') }}</span>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;font-size:11.5px;padding:8px;border-radius:8px;background:rgba(0,0,0,.15);margin-bottom:10px;font-family:monospace;">
                    <div>Tx: <strong>{{ $port->tx_power ?? 'N/A' }}</strong></div>
                    <div>Temp: <strong>{{ $port->temperature ?? 'N/A' }}</strong></div>
                    <div>Volt: <strong>{{ $port->voltage ?? 'N/A' }}</strong></div>
                    <div>Bias: <strong>{{ $port->laser_bias_current ?? 'N/A' }}</strong></div>
                </div>
                <div style="font-size:12px;display:flex;justify-content:space-between;margin-bottom:5px;">
                    <span>ONUs: <strong>{{ $portOnus->count() }}/{{ $port->max_onus }}</strong></span>
                    <span style="color:{{ $port->offline_onus > 0 ? '#f87171' : '#4ade80' }};">{{ $port->offline_onus }} offline</span>
                </div>
                <div style="height:6px;border-radius:3px;background:rgba(255,255,255,.07);overflow:hidden;margin-bottom:12px;">
                    <div style="width:{{ $pct }}%;height:100%;background:{{ $pct > 80 ? '#ef4444' : '#4ade80' }};"></div>
                </div>
                <a href="{{ route('olts.ports.show', [$olt->id, $port->id]) }}" class="solt-btn bl" style="width:100%;justify-content:center;"><i class="fas fa-list"></i> Manage Port & ONTs</a>
            </div>
        @endforeach
    </div>
</div>

<!-- TAB: PORTS & SPLITTERS / FAT -->
@php
    $allLayout = $layoutOdbs->flatten(1);
    $cntInstalled = $allLayout->where('install_status', 'installed')->count();
    $cntNotInstalled = $allLayout->count() - $cntInstalled;
    $allRatios = \App\Services\AirtelFibreArchitecture::splitRatios();
@endphp
<div id="tab-layout" class="olt-tab-content" style="display:none;">
    <!-- Step 1 -> Step 2: Dynamic PON -> Primary Splitter Initializer -->
    <div class="solt-card-pad" style="margin-bottom:14px;border-color:rgba(192,132,252,.35);background:linear-gradient(135deg,rgba(168,85,247,.07),rgba(56,189,248,.05));">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
            <div>
                <h3 style="margin:0;font-size:15px;font-weight:800;"><i class="fas fa-sitemap" style="color:var(--accent-purple);margin-right:7px;"></i>ABSNET ODN Setup: PON Port &rarr; Dynamic Primary Splitter &rarr; FAT Boxes Inside</h3>
                <div style="font-size:12px;color:var(--text-secondary);margin-top:4px;">
                    <strong>1.</strong> Add Primary Splitter (<span style="color:var(--accent-purple);font-family:monospace;">1:16</span>, <span style="color:var(--accent-purple);font-family:monospace;">1:8</span>, <span style="color:var(--accent-purple);font-family:monospace;">1:32</span>) on each PON &rarr;
                    <strong>2.</strong> Inside that Primary's open ports (<span style="font-family:monospace;">Leg 1..N</span>), create named <strong>FAT Boxes</strong> choosing <span style="color:var(--accent-green);font-family:monospace;">1:8</span> / <span style="color:var(--accent-green);font-family:monospace;">1:16</span> / <span style="color:var(--accent-green);font-family:monospace;">1:32</span> &rarr;
                    <strong>3.</strong> Mobile installers select FAT Port <span style="font-family:monospace;">1..N</span> on site.
                </div>
            </div>
            <div style="display:flex;gap:8px;font-size:12px;flex-wrap:wrap;align-items:center;">
                <span class="solt-pill p">{{ $allLayout->where('splitter_role', 'primary')->count() }} Primary</span>
                <span class="solt-pill b">{{ $allLayout->where('splitter_role', '!=', 'primary')->count() }} FAT boxes</span>
                <span class="solt-pill g">{{ $cntInstalled }} installed</span>
                <a href="{{ route('olts.installer') }}" class="solt-btn gn" style="padding:4px 10px;"><i class="fas fa-mobile-alt"></i> Mobile Installer</a>
            </div>
        </div>
        <form action="{{ route('olts.layout.deploy-airtel', $olt->id) }}" method="POST" onsubmit="if(window.__oltMarkLayoutRestore)window.__oltMarkLayoutRestore();">
            @csrf
            <div style="display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr 1fr;gap:10px;align-items:end;margin-bottom:10px;">
                <div>
                    <label class="solt-label">Primary Splitter Ratio (per PON)</label>
                    <select name="primary_type" id="airPriType" class="solt-select" onchange="syncPrimaryInitHint()">
                        @foreach($allRatios as $r)
                            @php $d = \App\Services\AirtelFibreArchitecture::ratioDenominator($r); @endphp
                            <option value="{{ $r }}" {{ $r === '1:16' ? 'selected' : '' }}>{{ $r }} Primary (opens {{ $d }} Primary legs)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">Naming Prefix</label>
                    <input type="text" name="prefix" value="{{ $olt->name }}" class="solt-input" style="font-family:monospace;" placeholder="{{ $olt->name }}">
                </div>
                <div>
                    <label class="solt-label">Pre-create FATs / PON</label>
                    <input type="number" name="fat_count" id="airFatCount" value="0" min="0" max="64" class="solt-input" title="Leave 0 to create Primary first and add custom FAT boxes individually inside it">
                </div>
                <div>
                    <label class="solt-label">FAT Ratio (if &gt; 0)</label>
                    <select name="fat_type" id="airFatType" class="solt-select">
                        <option value="">Auto Complementary</option>
                        @foreach($allRatios as $r)<option value="{{ $r }}">{{ $r }} ({{ \App\Services\AirtelFibreArchitecture::ratioDenominator($r) }} drops)</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">Initial Field Status</label>
                    <select name="install_status" class="solt-select"><option value="not_installed">Not installed</option><option value="installed">Installed</option></select>
                </div>
            </div>
            <div id="airPriHint" style="font-size:11.5px;color:var(--accent-purple);margin-bottom:8px;">Recommended FAT inside 1:16 Primary: <strong>1:8 FAT</strong> (16×8 = 128 total PON capacity). Keep "Pre-create FATs" = 0 to add each named FAT box manually inside its Primary.</div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-bottom:12px;">
                <span class="solt-label" style="margin:0 6px 0 0;">PON Ports:</span>
                <label style="font-size:12px;margin-right:8px;"><input type="checkbox" checked onclick="document.querySelectorAll('.air-port').forEach(c=>c.checked=this.checked)"> <strong>All</strong></label>
                @if($ports->isEmpty())
            <div class="solt-card-pad" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-color:rgba(56,189,248,.35);">
                <div style="font-size:13px;">No PON ports have been created on <strong>{{ $olt->name }}</strong> yet (OLT capacity: <strong>{{ $olt->pon_port_capacity ?: 16 }} PON Ports</strong>). Add PON ports manually or run Full OLT Sync.</div>
                <a href="{{ route('olts.odbs', ['olt_id' => $olt->id]) }}" class="solt-btn primary"><i class="fas fa-plus-circle"></i> Add PON Ports in ODN &amp; Splitters</a>
            </div>
        @endif

        @foreach($ports as $port)
                    <label style="font-size:12px;padding:3px 8px;border-radius:6px;border:1px solid var(--border-color);"><input type="checkbox" class="air-port" name="port_ids[]" value="{{ $port->id }}" checked> {{ $port->port_number }}</label>
                @endforeach
            </div>
            <button type="submit" class="solt-btn primary"><i class="fas fa-plus-circle"></i> Create Primary Splitter(s) on Selected PONs</button>
        </form>
    </div>

    <details class="solt-card-pad" style="margin-bottom:14px;">
        <summary style="cursor:pointer;font-size:13.5px;font-weight:700;color:var(--text-secondary);"><i class="fas fa-magic" style="color:var(--accent-blue);margin-right:7px;"></i>Advanced: Custom Batch Splitter Generator</summary>
        <div style="margin-top:12px;">
        <form action="{{ route('olts.layout.generate', $olt->id) }}" method="POST" onsubmit="if(window.__oltMarkLayoutRestore)window.__oltMarkLayoutRestore();">
            @csrf
            <div style="display:grid;grid-template-columns:90px 90px 1.5fr 110px 130px 1fr;gap:10px;align-items:end;margin-bottom:10px;">
                <div><label class="solt-label">Per port</label><input type="number" name="count" value="{{ old('count', 8) }}" min="1" max="32" class="solt-input" required></div>
                <div><label class="solt-label">Start at</label><input type="number" name="start" value="{{ old('start', 1) }}" min="1" max="99" class="solt-input"></div>
                <div><label class="solt-label">Name pattern</label><input type="text" id="genPattern" name="pattern" value="{{ old('pattern', '{olt}-P{port}-S{n}') }}" class="solt-input" style="font-family:monospace;" oninput="genPreview()" required></div>
                <div><label class="solt-label">Splitter</label><select name="splitter_type" class="solt-select">@foreach($allRatios as $r)<option value="{{ $r }}" {{ $r === '1:16' ? 'selected' : '' }}>{{ $r }}</option>@endforeach</select></div>
                <div><label class="solt-label">Role</label><select name="splitter_role" class="solt-select"><option value="fat" selected>FAT box</option><option value="primary">Primary</option></select></div>
                <div><label class="solt-label">Zone (optional)</label><select name="zone_id" class="solt-select"><option value="">—</option>@foreach($zones as $z)<option value="{{ $z->id }}">{{ $z->name }}</option>@endforeach</select></div>
            </div>
            <div style="font-size:11.5px;color:var(--text-secondary);margin-bottom:8px;">Placeholders: <code>{olt}</code>, <code>{port}</code>, <code>{label}</code>, <code>{n}</code>. Example: <strong id="genExample" style="font-family:monospace;color:var(--accent-green);"></strong></div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-bottom:12px;">
                <span class="solt-label" style="margin:0 6px 0 0;">Ports:</span>
                <label style="font-size:12px;margin-right:8px;"><input type="checkbox" checked onclick="document.querySelectorAll('.gen-port').forEach(c=>c.checked=this.checked)"> <strong>All</strong></label>
                @if($ports->isEmpty())
            <div class="solt-card-pad" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-color:rgba(56,189,248,.35);">
                <div style="font-size:13px;">No PON ports have been created on <strong>{{ $olt->name }}</strong> yet (OLT capacity: <strong>{{ $olt->pon_port_capacity ?: 16 }} PON Ports</strong>). Add PON ports manually or run Full OLT Sync.</div>
                <a href="{{ route('olts.odbs', ['olt_id' => $olt->id]) }}" class="solt-btn primary"><i class="fas fa-plus-circle"></i> Add PON Ports in ODN &amp; Splitters</a>
            </div>
        @endif

        @foreach($ports as $port)
                    <label style="font-size:12px;padding:3px 8px;border-radius:6px;border:1px solid var(--border-color);"><input type="checkbox" class="gen-port" name="port_ids[]" value="{{ $port->id }}" checked> {{ $port->port_number }}</label>
                @endforeach
            </div>
            <button type="submit" class="solt-btn primary" onclick="return confirm('Create these splitters on the selected ports?');"><i class="fas fa-plus-circle"></i> Create splitters</button>
        </form>
        </div>
    </details>

    <form action="{{ route('olts.layout.save', $olt->id) }}" method="POST" onsubmit="if(window.__oltMarkLayoutRestore)window.__oltMarkLayoutRestore();">
        @csrf
        <div class="solt-card-pad" style="margin-bottom:12px;padding:10px 14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;position:sticky;top:0;z-index:5;">
            <input type="text" id="lf-q" oninput="layoutFilter()" class="solt-input" style="max-width:260px;" placeholder="Find Primary / FAT / location…">
            <select id="lf-status" onchange="layoutFilter()" class="solt-select" style="max-width:190px;">
                <option value="">All splitters</option>
                <option value="installed">Installed only</option>
                <option value="not_installed">Not installed only</option>
            </select>
            <span style="font-size:12px;color:var(--text-secondary);">Manage each PON port, its Primary splitter(s), and nested FAT boxes below.</span>
            <button type="submit" class="solt-btn primary" style="margin-left:auto;"><i class="fas fa-save"></i> Save all changes</button>
        </div>

        @if($ports->isEmpty())
            <div class="solt-card-pad" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-color:rgba(56,189,248,.35);">
                <div style="font-size:13px;">No PON ports have been created on <strong>{{ $olt->name }}</strong> yet (OLT capacity: <strong>{{ $olt->pon_port_capacity ?: 16 }} PON Ports</strong>). Add PON ports manually or run Full OLT Sync.</div>
                <a href="{{ route('olts.odbs', ['olt_id' => $olt->id]) }}" class="solt-btn primary"><i class="fas fa-plus-circle"></i> Add PON Ports in ODN &amp; Splitters</a>
            </div>
        @endif

        @foreach($ports as $port)
            @php
                $rows = $layoutOdbs->get($port->id, collect());
                $primaries = $rows->where('splitter_role', 'primary')->values();
                $allFatsOnPort = $rows->where('splitter_role', '!=', 'primary');
                $fatsByParent = $allFatsOnPort->groupBy('parent_id');
                $unlinkedFats = $fatsByParent->get('', collect())->merge($fatsByParent->get(null, collect()));
            @endphp
            <div class="solt-card layout-port" style="margin-bottom:14px;">
                <div style="padding:12px 16px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:rgba(56,189,248,.04);">
                    <span class="solt-pill p" style="font-size:12px;">PON Port {{ $port->port_number }}</span>
                    <span style="font-family:monospace;font-size:12px;color:var(--text-secondary);">{{ $port->name }}</span>
                    <span class="solt-pill b" style="font-family:monospace;">Tx {{ $port->tx_power ?? '+4.0 dBm est' }}</span>
                    <input type="text" id="port-label-{{ $port->id }}" name="ports[{{ $port->id }}][label]" value="{{ old('ports.' . $port->id . '.label', $port->description) }}" class="solt-input" style="max-width:260px;" placeholder="Feeder name, e.g. Main Market line">
                    <button type="button" class="solt-btn bl" style="padding:5px 10px;"
                        data-role="primary"
                        data-olt="{{ $olt->id }}"
                        data-port="{{ $port->id }}"
                        data-port-num="{{ $port->port_number }}"
                        data-default-name="{{ $olt->name }}-P{{ $port->port_number }}-PRI{{ $primaries->count() ? ($primaries->count() + 1) : '' }}"
                        data-default-ratio="1:16"
                        onclick="openAddSplitterModal(this)"><i class="fas fa-plus"></i> Add Primary</button>
                    <span style="margin-left:auto;font-size:12px;color:var(--text-secondary);">
                        {{ $primaries->count() }} Primary • {{ $allFatsOnPort->count() }} FAT • <span style="color:var(--accent-green);">{{ $rows->where('install_status', 'installed')->count() }} installed</span>
                    </span>
                </div>

                <div style="padding:12px 14px;display:flex;flex-direction:column;gap:12px;">
                    @if($rows->isEmpty())
                        <div style="padding:10px 6px;font-size:12.5px;color:var(--text-secondary);">No Primary splitter on PON Port {{ $port->port_number }} yet — click <strong>+ Add Primary</strong> (e.g. 1:16 or 1:8) to begin.</div>
                    @endif

                    @foreach($primaries as $pri)
                        @php
                            $priChildren = $fatsByParent->get($pri->id, collect())->sortBy('parent_port')->values();
                            $priLabels = $pri->port_labels ?: new \stdClass;
                            $priUsed = $pri->onus->whereNotNull('odb_port')->keyBy('odb_port')->map(fn($o) => $o->subscriber->full_name ?? $o->serial_number);
                            $priChildrenMap = $priChildren->whereNotNull('parent_port')->mapWithKeys(fn($c) => [$c->parent_port => ($c->fat_name ?: $c->name)]);
                            $usedLegs = $priChildren->pluck('parent_port')->filter()->map(fn($v) => (int) $v)->all();
                            $recFatRatio = \App\Services\AirtelFibreArchitecture::recommendedFatType($pri->splitter_type);
                        @endphp
                        <div class="lay-row" data-status="{{ $pri->install_status }}" data-text="{{ strtolower($pri->name . ' ' . ($pri->fat_location ?? '') . ' ' . $priChildren->pluck('name')->implode(' ') . ' ' . $priChildren->pluck('fat_name')->implode(' ')) }}" style="border:1px solid rgba(192,132,252,.38);border-radius:10px;background:rgba(168,85,247,.04);overflow:hidden;">
                            <!-- Primary Header & Inline Edit -->
                            <div style="padding:10px 14px;border-bottom:1px solid rgba(192,132,252,.22);display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <span class="solt-pill p">PRIMARY {{ $pri->splitter_type }}</span>
                                <input type="text" name="odbs[{{ $pri->id }}][name]" value="{{ old('odbs.' . $pri->id . '.name', $pri->name) }}" class="solt-input" style="max-width:190px;font-weight:700;" required>
                                <input type="hidden" name="odbs[{{ $pri->id }}][splitter_role]" value="primary">
                                <select name="odbs[{{ $pri->id }}][splitter_type]" class="solt-select" style="width:125px;" title="Primary ratio opens this many legs">
                                    @foreach($allRatios as $r)<option value="{{ $r }}" {{ $pri->splitter_type === $r ? 'selected' : '' }}>{{ $r }} ({{ \App\Services\AirtelFibreArchitecture::ratioDenominator($r) }} legs)</option>@endforeach
                                    @if(!in_array($pri->splitter_type, $allRatios, true))
                                        <option value="{{ $pri->splitter_type }}" selected>{{ $pri->splitter_type }} ({{ $pri->total_ports }} legs)</option>
                                    @endif
                                </select>
                                <input type="text" name="odbs[{{ $pri->id }}][fat_location]" value="{{ old('odbs.' . $pri->id . '.fat_location', $pri->fat_location) }}" class="solt-input" style="max-width:190px;" placeholder="FDT / JC location">
                                <input type="hidden" name="odbs[{{ $pri->id }}][fat_name]" value="{{ $pri->fat_name }}">
                                <input type="hidden" name="odbs[{{ $pri->id }}][feeder_cable]" value="{{ $pri->feeder_cable }}">
                                <select name="odbs[{{ $pri->id }}][install_status]" class="solt-select" style="width:125px;">
                                    <option value="installed" {{ $pri->install_status === 'installed' ? 'selected' : '' }}>✅ Installed</option>
                                    <option value="not_installed" {{ $pri->install_status !== 'installed' ? 'selected' : '' }}>⬜ Planned</option>
                                </select>
                                <span style="font-size:11.5px;color:var(--accent-purple);font-weight:700;">{{ $priChildren->count() }}/{{ $pri->total_ports }} legs used</span>
                                <div style="margin-left:auto;display:flex;gap:6px;flex-wrap:wrap;">
                                    <a href="{{ route('olts.odbs.primary', $pri->id) }}" class="solt-btn primary" style="padding:5px 10px;"><i class="fas fa-arrow-right"></i> Open FATs ({{ $priChildren->count() }})</a>
                                    <button type="button" class="solt-btn gn" style="padding:5px 10px;"
                                        data-role="fat"
                                        data-olt="{{ $olt->id }}"
                                        data-port="{{ $port->id }}"
                                        data-port-num="{{ $port->port_number }}"
                                        data-parent-id="{{ $pri->id }}"
                                        data-parent-name="{{ $pri->name }}"
                                        data-parent-type="{{ $pri->splitter_type }}"
                                        data-parent-total="{{ $pri->total_ports }}"
                                        data-used-legs="{{ json_encode($usedLegs) }}"
                                        data-default-ratio="{{ $recFatRatio }}"
                                        data-default-name="{{ $pri->name }}-FAT{{ $priChildren->count() + 1 }}"
                                        onclick="openAddSplitterModal(this)"><i class="fas fa-plus"></i> Add FAT inside Primary</button>
                                    <button type="button" class="solt-btn bl" style="padding:5px 9px;"
                                        data-id="{{ $pri->id }}" data-name="{{ $pri->name }}" data-total="{{ $pri->total_ports }}"
                                        data-role="primary" data-labels="{{ json_encode($priLabels) }}" data-meta="{{ json_encode($pri->port_meta ?: new \stdClass) }}"
                                        data-used="{{ json_encode($priUsed) }}" data-children="{{ json_encode($priChildrenMap) }}"
                                        onclick="if(window.__oltMarkLayoutRestore)window.__oltMarkLayoutRestore();openOdbPortsFromBtn(this)"><i class="fas fa-tags"></i> Legs ({{ $pri->total_ports }})</button>
                                    <button type="button" class="solt-btn rd" style="padding:5px 8px;" data-url="{{ route('olts.odbs.destroy', $pri->id) }}" data-name="{{ $pri->name }}" data-used="{{ $pri->onus_count }}" onclick="if(window.__oltMarkLayoutRestore)window.__oltMarkLayoutRestore();deleteSplitterFromBtn(this)"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>

                            <!-- Nested FAT Boxes inside this Primary -->
                            @if($priChildren->isNotEmpty())
                            <div style="overflow-x:auto;">
                                <table class="solt-table">
                                    <thead><tr><th style="width:90px;">Primary Leg</th><th style="min-width:155px;">FAT Box Name / ID</th><th style="min-width:160px;">FAT Ratio (1:8 / 1:16 / …)</th><th style="min-width:155px;">FAT Label &amp; F2 Cable</th><th style="min-width:170px;">Pole / Installed Location</th><th>Status</th><th>Drops</th><th></th></tr></thead>
                                    <tbody>
                                    @foreach($priChildren as $odb)
                                        @include('olts.partials.layout-fat-row', ['odb' => $odb, 'port' => $port, 'primaries' => $primaries, 'allRatios' => $allRatios, 'insidePrimary' => true])
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @else
                                <div style="padding:12px 16px;font-size:12px;color:var(--text-secondary);">Primary <strong>{{ $pri->name }}</strong> ({{ $pri->splitter_type }}) opened <strong>{{ $pri->total_ports }} output legs</strong>. Click <strong>+ Add FAT inside Primary</strong> above to create named FAT boxes (`1:8`, `1:16`, `1:32`, etc.).</div>
                            @endif

                            <!-- Quick clickable empty primary leg pills -->
                            @if($priChildren->count() < $pri->total_ports)
                            <div style="padding:8px 14px;border-top:1px solid rgba(192,132,252,.18);display:flex;gap:5px;flex-wrap:wrap;align-items:center;font-size:11px;">
                                <span style="color:var(--text-secondary);margin-right:4px;">Open Primary Legs:</span>
                                @for($leg = 1; $leg <= $pri->total_ports; $leg++)
                                    @if(!in_array($leg, $usedLegs, true))
                                        <button type="button" class="solt-btn gr" style="padding:2px 7px;font-size:10.5px;"
                                            data-role="fat"
                                            data-olt="{{ $olt->id }}" data-port="{{ $port->id }}" data-port-num="{{ $port->port_number }}"
                                            data-parent-id="{{ $pri->id }}" data-parent-name="{{ $pri->name }}" data-parent-type="{{ $pri->splitter_type }}" data-parent-total="{{ $pri->total_ports }}"
                                            data-used-legs="{{ json_encode($usedLegs) }}" data-pick-leg="{{ $leg }}"
                                            data-default-ratio="{{ $recFatRatio }}" data-default-name="{{ $pri->name }}-FAT{{ $leg }}"
                                            onclick="openAddSplitterModal(this)">+ Leg {{ $leg }}</button>
                                    @endif
                                @endfor
                            </div>
                            @endif
                        </div>
                    @endforeach

                    @if($unlinkedFats->isNotEmpty())
                        <div style="border:1px dashed rgba(251,191,36,.45);border-radius:10px;overflow:hidden;">
                            <div style="padding:8px 14px;background:rgba(251,191,36,.07);font-size:12px;font-weight:700;color:var(--accent-amber);">
                                Standalone / Unlinked FAT Boxes on PON {{ $port->port_number }} (attach to a Primary Splitter Leg if fed via a Primary)
                            </div>
                            <div style="overflow-x:auto;">
                                <table class="solt-table">
                                    <thead><tr><th style="min-width:160px;">Splitter Name</th><th style="min-width:210px;">Role &amp; Link to Primary Leg</th><th style="min-width:155px;">Ratio &amp; Budget</th><th style="min-width:155px;">FAT Label &amp; Cable</th><th style="min-width:170px;">Location</th><th>Status</th><th>Drops</th><th></th></tr></thead>
                                    <tbody>
                                    @foreach($unlinkedFats as $odb)
                                        @include('olts.partials.layout-fat-row', ['odb' => $odb, 'port' => $port, 'primaries' => $primaries, 'allRatios' => $allRatios, 'insidePrimary' => false])
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach

        @php $unassigned = $layoutOdbs->get('', collect()); @endphp
        @if($unassigned->isNotEmpty())
            <div class="solt-card-pad" style="font-size:12.5px;color:var(--accent-amber);">{{ $unassigned->count() }} splitter(s) of this OLT are not attached to a PON port. Manage them on the <a href="{{ route('olts.odbs', ['olt_id' => $olt->id]) }}" style="color:var(--accent-blue);">ODB / Splitters page</a>.</div>
        @endif

        <div style="text-align:right;margin:6px 0 20px;"><button type="submit" class="solt-btn primary" style="padding:11px 22px;"><i class="fas fa-save"></i> Save all changes</button></div>
    </form>
</div>

<!-- TAB: ONUs -->
<div id="tab-onus" class="olt-tab-content" style="display:none;">
    <div class="solt-card-pad" style="margin-bottom:14px;display:flex;gap:10px;flex-wrap:wrap;">
        <input type="text" id="onuSearch" oninput="filterOltOnus()" class="solt-input" style="flex:1;min-width:200px;" placeholder="Search serial, subscriber, name, port…">
        <select id="onuStatusFilter" onchange="filterOltOnus()" class="solt-select" style="width:160px;">
            <option value="">All States</option>
            <option value="online">Online</option>
            <option value="los">LOS</option>
            <option value="power_fail">Power Fail</option>
            <option value="disabled">Disabled</option>
        </select>
        <select id="onuPortFilter" onchange="filterOltOnus()" class="solt-select" style="width:180px;">
            <option value="">All PON Ports</option>
            @if($ports->isEmpty())
            <div class="solt-card-pad" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-color:rgba(56,189,248,.35);">
                <div style="font-size:13px;">No PON ports have been created on <strong>{{ $olt->name }}</strong> yet (OLT capacity: <strong>{{ $olt->pon_port_capacity ?: 16 }} PON Ports</strong>). Add PON ports manually or run Full OLT Sync.</div>
                <a href="{{ route('olts.odbs', ['olt_id' => $olt->id]) }}" class="solt-btn primary"><i class="fas fa-plus-circle"></i> Add PON Ports in ODN &amp; Splitters</a>
            </div>
        @endif

        @foreach($ports as $port)<option value="{{ strtolower($port->name) }}">{{ $port->name }}</option>@endforeach
        </select>
    </div>
    <div class="solt-card">
        <div style="overflow-x:auto;">
            <table class="solt-table" id="oltOnuTable">
                <thead><tr><th>Port : ONT</th><th>Serial / Name</th><th>Subscriber</th><th>Rx Power</th><th>VLAN / Mode</th><th>Speed</th><th>State</th><th style="text-align:right;">Manage</th></tr></thead>
                <tbody>
                    @forelse($authOnus as $onu)
                    @php
                        $op = $onu->oper_status ?? ($onu->los_alarm ? 'los' : 'online');
                        $health = $onu->signalHealth();
                        $sigCol = $health === 'good' ? '#4ade80' : ($health === 'warning' ? '#fbbf24' : ($health === 'critical' ? '#f87171' : 'var(--text-secondary)'));
                        $portRec = $ports->firstWhere('name', $onu->pon_port);
                        $portParam = $portRec ? $portRec->id : $onu->id;
                    @endphp
                    <tr data-serial="{{ strtolower($onu->serial_number) }}" data-name="{{ strtolower((string)$onu->name) }}" data-sub="{{ strtolower($onu->subscriber->full_name ?? '') }}" data-port="{{ strtolower($onu->pon_port) }}" data-op="{{ $op }}">
                        <td style="font-family:monospace;color:var(--accent-blue);font-weight:700;">{{ $onu->pon_port }} : {{ $onu->ont_id ?? '—' }}</td>
                        <td>
                            <a href="{{ route('olts.onus.show', [$olt->id, $onu->id]) }}" style="font-family:monospace;font-weight:800;color:var(--text-primary);text-decoration:none;">{{ $onu->serial_number }}</a>
                            <div style="font-size:11px;color:var(--text-secondary);">{{ $onu->name ?: ($onu->onu_model ?: $onu->vendor) }}</div>
                        </td>
                        <td>{{ $onu->subscriber->full_name ?? 'Unassigned' }}</td>
                        <td style="font-family:monospace;color:{{ $sigCol }};font-weight:700;">{{ $onu->rx_power ?: ($onu->signal_strength ?: 'N/A') }}</td>
                        <td><span class="solt-pill p" style="font-family:monospace;">{{ $onu->vlan ?? '—' }}</span> <span style="font-size:11px;color:var(--text-secondary);">{{ $onu->connection_mode }}</span></td>
                        <td><span class="solt-pill b" style="font-family:monospace;">{{ $onu->download_profile ?: $onu->bandwidth_profile ?: '50M' }}</span></td>
                        <td><span class="solt-pill {{ $op === 'online' ? 'g' : ($op === 'power_fail' ? 'y' : ($op === 'disabled' ? 'gray' : 'r')) }}">{{ strtoupper($op) }}</span></td>
                        <td style="text-align:right;">
                            <div style="display:flex;gap:4px;justify-content:flex-end;">
                                <a href="{{ route('olts.onus.show', [$olt->id, $onu->id]) }}" class="solt-btn bl" title="ONU Detail"><i class="fas fa-eye"></i></a>
                                <form action="{{ route('olts.ports.reboot-ont', [$olt->id, $portParam, $onu->id]) }}" method="POST" style="display:inline;">@csrf<button class="solt-btn yl" title="Reboot"><i class="fas fa-redo"></i></button></form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-secondary);">No authorized ONUs on this OLT yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- TAB: UNCONFIGURED -->
<div id="tab-pending" class="olt-tab-content" style="display:none;">
    <div class="solt-card">
        <div style="padding:14px 16px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
            <span style="font-weight:700;font-size:14px;"><i class="fas fa-plug" style="color:var(--accent-amber);margin-right:7px;"></i>Unconfigured ONUs on {{ $olt->name }}</span>
            <button onclick="syncOnus(this)" class="solt-btn bl"><i class="fas fa-sync-alt"></i> Rescan PON Ports</button>
        </div>
        <table class="solt-table">
            <thead><tr><th>PON Port</th><th>Serial Number</th><th>Model / Vendor</th><th>Signal</th><th>Matched Subscriber</th><th style="text-align:right;">Authorize</th></tr></thead>
            <tbody>
                @forelse($pendingOnusList as $onu)
                    @php
                        $matchingAcs = $acsDevices->firstWhere('serial_number', $onu->serial_number);
                        $matchedSub = $onu->subscriber ?: ($matchingAcs?->subscriber);
                        $matchedSubId = $matchedSub?->id ?? $onu->subscriber_id ?? ($matchingAcs?->subscriber_id);
                        $matchedName = $onu->name ?: ($matchedSub?->full_name ?? '');
                    @endphp
                    <tr>
                        <td style="font-family:monospace;color:var(--accent-blue);font-weight:700;">{{ $onu->pon_port }}</td>
                        <td style="font-family:monospace;font-weight:800;">{{ $onu->serial_number }}</td>
                        <td>{{ $onu->onuType->name ?? $onu->onu_model ?? $onu->vendor }}</td>
                        <td style="font-family:monospace;color:var(--accent-amber);">{{ $onu->signal_strength }}</td>
                        <td>
                            @if($matchedSub)
                                <a href="{{ route('subscribers.view', $matchedSub->id) }}" class="solt-pill g" style="text-decoration:none;"><i class="fas fa-link"></i> {{ $matchedSub->full_name }}</a>
                            @elseif($matchingAcs)
                                <span class="solt-pill b"><i class="fas fa-satellite-dish"></i> Found in ACS</span>
                            @else
                                —
                            @endif
                        </td>
                        <td style="text-align:right;">
                            <button type="button" class="solt-btn gn"
                                data-olt-id="{{ $olt->id }}"
                                data-olt-name="{{ $olt->name }}"
                                data-onu-id="{{ $onu->id }}"
                                data-pon-port="{{ $onu->pon_port }}"
                                data-serial="{{ $onu->serial_number }}"
                                data-sub-id="{{ $matchedSubId }}"
                                data-name="{{ $matchedName }}"
                                data-type-id="{{ $onu->onu_type_id }}"
                                onclick="openSmartAuthWizard(this)">
                                <i class="fas fa-magic"></i> Authorize Wizard
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-secondary);">No pending ONUs on this OLT.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- TAB: CHASSIS CARDS -->
<div id="tab-chassis" class="olt-tab-content" style="display:none;">
    <div class="solt-card-pad" style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <div style="font-weight:700;font-size:15px;">{{ strtoupper($olt->vendor) }} {{ strtoupper($olt->hardware_model ?? 'CHASSIS') }} — Slot Rack</div>
            <div style="font-size:12px;color:var(--text-secondary);">Click any slot to provision, warm-reboot, or deprovision a line card</div>
        </div>
        <button onclick="syncCards(this)" class="solt-btn bl"><i class="fas fa-sync-alt"></i> Sync Slots from OLT</button>
    </div>
    <div class="solt-card-pad">
        <div style="display:flex;gap:10px;overflow-x:auto;padding:12px;border-radius:10px;background:rgba(0,0,0,.25);">
            @foreach($cards as $card)
                @php $isCtrl = in_array(strtoupper($card->slot_number), ['NT', 'CFNT', 'CONTROL', '0/0', 'SLOT-0'], true); @endphp
                <div onclick="openCardModal({{ $card->id }}, '{{ $card->slot_number }}', '{{ $card->card_type }}', '{{ $card->status }}', '{{ $card->serial_number }}', '{{ $card->temperature }}')"
                     style="flex:1;min-width:125px;padding:14px 12px;border-radius:8px;cursor:pointer;border:2px {{ $isCtrl ? 'solid rgba(251,191,36,.55)' : ($card->status === 'active' ? 'solid rgba(56,189,248,.35)' : 'dashed var(--border-color)') }};background:var(--card-bg);">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <span style="font-family:monospace;font-size:11px;font-weight:800;color:{{ $isCtrl ? '#fbbf24' : 'var(--text-secondary)' }};">{{ $card->slot_number }}</span>
                        <span class="solt-dot {{ $card->status === 'active' ? 'g' : '' }}" style="{{ $card->status !== 'active' ? 'background:#475569;' : '' }}"></span>
                    </div>
                    <div style="font-weight:800;font-size:13px;">{{ $card->card_type }}</div>
                    <div style="font-size:11px;color:var(--text-secondary);margin-top:8px;">{{ $card->status === 'active' ? ($card->temperature . ' • ' . ($card->serial_number ?? '')) : 'Click to Provision' }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- TAB: VLAN & BULK -->
<div id="tab-vlan" class="olt-tab-content" style="display:none;">
    <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:16px;">
        <div class="solt-card">
            <div style="padding:14px 16px;border-bottom:1px solid var(--border-color);font-weight:700;">Active VLAN Usage on {{ $olt->name }}</div>
            <table class="solt-table">
                <thead><tr><th>VLAN</th><th>ONUs</th><th>Profiles</th><th>Mode</th></tr></thead>
                <tbody>
                    @forelse($authOnus->filter(fn($o) => $o->vlan !== null)->groupBy('vlan') as $vid => $grp)
                        <tr>
                            <td><span class="solt-pill b" style="font-family:monospace;">{{ $vid }}</span></td>
                            <td><strong>{{ $grp->count() }}</strong></td>
                            <td style="font-family:monospace;">{{ $grp->pluck('bandwidth_profile')->filter()->unique()->implode(', ') ?: 'Default' }}</td>
                            <td>{{ $grp->first()->connection_mode }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--text-secondary);">No VLAN mappings recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="solt-card-pad">
            <h3 style="margin:0 0 8px;font-size:14.5px;font-weight:700;"><i class="fas fa-exchange-alt" style="color:var(--accent-blue);margin-right:7px;"></i>Bulk Change VLAN on PON Port</h3>
            <p style="font-size:12px;color:var(--text-secondary);margin:0 0 14px;">Updates all authorized ONUs on the selected port in DB and pushes CLI bridge-port VLAN commands.</p>
            <form action="{{ route('olts.bulk-vlan', $olt->id) }}" method="POST" style="display:flex;flex-direction:column;gap:11px;" onsubmit="return confirm('Apply new VLAN to all ONUs on this PON port?');">
                @csrf
                <div>
                    <label class="solt-label">PON Port</label>
                    <select name="pon_port" class="solt-select" required>
                        @if($ports->isEmpty())
            <div class="solt-card-pad" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-color:rgba(56,189,248,.35);">
                <div style="font-size:13px;">No PON ports have been created on <strong>{{ $olt->name }}</strong> yet (OLT capacity: <strong>{{ $olt->pon_port_capacity ?: 16 }} PON Ports</strong>). Add PON ports manually or run Full OLT Sync.</div>
                <a href="{{ route('olts.odbs', ['olt_id' => $olt->id]) }}" class="solt-btn primary"><i class="fas fa-plus-circle"></i> Add PON Ports in ODN &amp; Splitters</a>
            </div>
        @endif

        @foreach($ports as $port)<option value="{{ $port->name }}">{{ $port->name }} ({{ $port->authorized_onus }} ONUs)</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">Target VLAN ID</label>
                    <input type="number" name="vlan" min="1" max="4094" value="4002" class="solt-input" required>
                </div>
                <button type="submit" class="solt-btn primary"><i class="fas fa-bolt"></i> Push Bulk VLAN to Port</button>
            </form>
        </div>
    </div>
</div>

<!-- TAB: ALARMS -->
<div id="tab-alarms" class="olt-tab-content" style="display:none;">
    <div class="solt-card">
        <div style="padding:14px 16px;border-bottom:1px solid var(--border-color);font-weight:700;">Active OLT & ONU Alarm Events</div>
        <table class="solt-table">
            <thead><tr><th>Severity</th><th>PON Port</th><th>Serial</th><th>Subscriber</th><th>Condition</th><th></th></tr></thead>
            <tbody>
                @php $alarmOnus = $authOnus->filter(fn($o) => $o->oper_status !== 'online' || in_array($o->signalHealth(), ['warning', 'critical'], true)); @endphp
                @forelse($alarmOnus as $ao)
                    <tr>
                        <td><span class="solt-pill {{ $ao->oper_status === 'los' ? 'r' : 'y' }}">{{ strtoupper($ao->oper_status === 'online' ? 'LOW RX' : $ao->oper_status) }}</span></td>
                        <td style="font-family:monospace;">{{ $ao->pon_port }}</td>
                        <td style="font-family:monospace;font-weight:700;">{{ $ao->serial_number }}</td>
                        <td>{{ $ao->subscriber->full_name ?? 'Unassigned' }}</td>
                        <td>{{ $ao->offline_reason ?: ('Signal ' . ($ao->rx_power ?: $ao->signal_strength)) }}</td>
                        <td style="text-align:right;"><a href="{{ route('olts.onus.show', [$olt->id, $ao->id]) }}" class="solt-btn bl">Inspect</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--text-secondary);">All ONUs on this OLT are healthy.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- TAB: BACKUPS -->
<div id="tab-backups" class="olt-tab-content" style="display:none;">
    <div class="solt-card">
        <div style="padding:14px 16px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
            <span style="font-weight:700;">Configuration Backups for {{ $olt->name }}</span>
            <form action="{{ route('olts.backups.capture', $olt->id) }}" method="POST">@csrf<button class="solt-btn primary"><i class="fas fa-download"></i> Capture Backup Now</button></form>
        </div>
        <table class="solt-table">
            <thead><tr><th>Filename</th><th>Size</th><th>Type</th><th>Notes</th><th>Captured</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                @forelse($backups as $b)
                    <tr>
                        <td style="font-family:monospace;font-weight:700;">{{ $b->filename }}</td>
                        <td>{{ number_format($b->size_bytes) }} B</td>
                        <td><span class="solt-pill gray">{{ strtoupper($b->backup_type) }}</span></td>
                        <td style="font-size:12px;color:var(--text-secondary);">{{ $b->notes }}</td>
                        <td>{{ $b->created_at->diffForHumans() }}</td>
                        <td style="text-align:right;">
                            <a href="{{ route('olts.backups.download', [$olt->id, $b->id]) }}" class="solt-btn bl" data-no-spa><i class="fas fa-file-download"></i> Download</a>
                            <form action="{{ route('olts.backups.destroy', [$olt->id, $b->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete backup?');">@csrf @method('DELETE')<button class="solt-btn rd"><i class="fas fa-trash"></i></button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--text-secondary);">No configuration backups stored for this OLT yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- TAB: CLI TERMINAL -->
<div id="tab-cli" class="olt-tab-content" style="display:none;">
    <div class="solt-card" style="display:flex;flex-direction:column;height:510px;">
        <div style="padding:10px 14px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
            <span style="font-family:monospace;font-size:12px;">{{ ($olt->username ?? 'isadmin') . '@' . $olt->ip_address }} — {{ $olt->vendor }} CLI Console</span>
            <div style="display:flex;gap:8px;align-items:center;">
                <button onclick="document.getElementById('cli-screen').innerText='Ready.'" class="solt-btn gr" style="padding:4px 8px;">Clear</button>
                <span id="cli-status" class="solt-pill g">READY</span>
            </div>
        </div>
        <div style="padding:8px 12px;border-bottom:1px solid var(--border-color);display:flex;gap:6px;flex-wrap:wrap;">
            @foreach($cliPresets as $qc)
                <button type="button" onclick="runOltCmd('{{ $qc }}')" class="solt-btn gr" style="font-family:monospace;font-size:11px;padding:4px 8px;">{{ $qc }}</button>
            @endforeach
        </div>
        <div id="cli-screen">Ready. Select a quick command above or enter any {{ $olt->vendor }} CLI command below.</div>
        <div style="border-top:1px solid var(--border-color);padding:10px 12px;display:flex;gap:8px;align-items:center;background:#090d18;">
            <span style="font-family:monospace;color:var(--accent-blue);font-weight:700;">{{ $olt->username ?? 'isadmin' }}@olt#</span>
            <input type="text" id="cli-input" placeholder="Enter CLI command…" style="flex:1;background:transparent;border:none;outline:none;color:var(--text-primary);font-family:monospace;font-size:13px;" onkeydown="if(event.key==='Enter')submitOltCli();">
            <button type="button" onclick="submitOltCli()" class="solt-btn gn">RUN</button>
        </div>
    </div>
</div>

<!-- Card Modal -->
<div id="cardModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:430px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3 id="cardModalTitle" style="margin:0;">Manage Slot</h3>
            <button type="button" onclick="document.getElementById('cardModal').classList.remove('show')" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <div id="cardProvSection">
            <div style="padding:12px;border-radius:8px;background:rgba(251,191,36,.08);border:1px solid rgba(251,191,36,.3);font-size:12.5px;color:var(--accent-amber);">
                <i class="fas fa-lock"></i> Empty slot. Line-card provisioning is deliberately not available from the panel — a wrong card type can take a whole PON card out of service. Provision it from the OLT CLI, then press <strong>Sync Slots</strong>.
            </div>
        </div>
        <div id="cardMgrSection" style="display:none;flex-direction:column;gap:10px;">
            <div style="padding:10px;border-radius:8px;background:rgba(0,0,0,.18);font-family:monospace;font-size:12px;">
                <div>Type: <strong id="cm-type"></strong></div>
                <div>S/N: <span id="cm-serial"></span></div>
                <div>Temp: <span id="cm-temp"></span></div>
            </div>
            <div style="padding:10px;border-radius:8px;background:rgba(251,191,36,.08);border:1px solid rgba(251,191,36,.3);font-size:12px;color:var(--accent-amber);"><i class="fas fa-lock"></i> Card reboot / de-provision are disabled in the panel (they drop every subscriber on the card). Use the OLT CLI.</div>
        </div>
    </div>
</div>

<!-- Add Primary or FAT Splitter Modal -->
<div id="addSplitterModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:520px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h3 id="asm-title" style="margin:0;">Add Splitter</h3>
            <button type="button" onclick="document.getElementById('addSplitterModal').classList.remove('show')" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <div id="asm-subtitle" style="font-size:12px;color:var(--accent-blue);margin-bottom:12px;font-family:monospace;"></div>
        <form action="{{ route('olts.odbs.store') }}" method="POST" onsubmit="if(window.__oltMarkLayoutRestore)window.__oltMarkLayoutRestore();" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
            <input type="hidden" name="olt_id" id="asm-olt">
            <input type="hidden" name="pon_port_id" id="asm-port">
            <input type="hidden" name="splitter_role" id="asm-role" value="fat">
            <input type="hidden" name="parent_id" id="asm-parent">
            <div style="display:grid;grid-template-columns:1.3fr 1fr 90px;gap:10px;">
                <div><label class="solt-label" id="asm-name-lbl">Splitter Name</label><input type="text" name="name" id="asm-name" class="solt-input" required></div>
                <div>
                    <label class="solt-label">Splitter Ratio</label>
                    <select name="splitter_type" id="asm-ratio" class="solt-select" onchange="asmRatioChanged()">
                        @foreach($allRatios as $r)
                            <option value="{{ $r }}">{{ $r }} ({{ \App\Services\AirtelFibreArchitecture::ratioDenominator($r) }} ports)</option>
                        @endforeach
                        <option value="">Custom ports →</option>
                    </select>
                </div>
                <div>
                    <label class="solt-label">Or Ports #</label>
                    <input type="number" name="manual_ports" id="asm-manual-ports" min="1" max="64" class="solt-input" placeholder="1–64" oninput="asmUpdateCascade()">
                </div>
            </div>
            <div id="asm-fat-fields" style="display:flex;flex-direction:column;gap:11px;">
                <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:10px;">
                    <div>
                        <label class="solt-label">Primary Leg # (Output Port)</label>
                        <select name="parent_port" id="asm-parent-port" class="solt-select"></select>
                    </div>
                    <div><label class="solt-label">FAT Short Label</label><input type="text" name="fat_name" id="asm-fat-name" class="solt-input" placeholder="e.g. FAT-GDC-01"></div>
                </div>
                <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:10px;">
                    <div><label class="solt-label">Installed Location / Pole</label><input type="text" name="fat_location" class="solt-input" placeholder="Pole 14, Near Bus Stand"></div>
                    <div><label class="solt-label">F2 Cable / Core</label><input type="text" name="feeder_cable" class="solt-input" placeholder="F2-Blue-Core3"></div>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;align-items:center;">
                <div><label class="solt-label">Install Status</label><select name="install_status" class="solt-select"><option value="installed">Installed</option><option value="not_installed">Not installed (Planned)</option></select></div>
                <div id="asm-cascade-badge" style="font-size:11.5px;padding:8px 10px;border-radius:8px;background:rgba(56,189,248,.08);border:1px solid rgba(56,189,248,.25);color:var(--accent-blue);"></div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:6px;">
                <button type="button" class="solt-btn gr" onclick="document.getElementById('addSplitterModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="solt-btn primary"><i class="fas fa-save"></i> Create Splitter</button>
            </div>
        </form>
    </div>
</div>

@include('olts.partials.auth-wizard')
@include('olts.partials.odb-ports-modal')
@endsection

@section('scripts')
<script>
function renamePort(id) {
    switchOltTab('layout');
    var el = document.getElementById('port-label-' + id);
    if (el) { el.scrollIntoView({behavior: 'smooth', block: 'center'}); el.focus(); el.select(); }
}
function layoutFilter() {
    var q = (document.getElementById('lf-q').value || '').toLowerCase();
    var st = document.getElementById('lf-status').value;
    document.querySelectorAll('.lay-row').forEach(function (r) {
        r.style.display = ((!q || r.dataset.text.indexOf(q) !== -1) && (!st || r.dataset.status === st)) ? '' : 'none';
    });
}
function toggleLayoutParent(sel, id) {
    var wrap = document.getElementById('parent-wrap-' + id);
    var pri = document.getElementById('pri-info-' + id);
    if (wrap) wrap.style.display = sel.value === 'primary' ? 'none' : 'grid';
    if (pri) pri.style.display = sel.value === 'primary' ? 'block' : 'none';
}
window.__oltMarkLayoutRestore = function () {
    try { sessionStorage.setItem('olt_restore_tab_{{ $olt->id }}', 'layout'); } catch (e) {}
};
function syncPrimaryInitHint() {
    var sel = document.getElementById('airPriType');
    var hint = document.getElementById('airPriHint');
    if (!sel || !hint) return;
    var map = { '1:2':'1:32', '1:4':'1:16', '1:8':'1:16', '1:16':'1:8', '1:32':'1:4', '1:64':'1:2' };
    var p = sel.value || '1:16';
    var rec = map[p] || '1:8';
    var pDen = parseInt((p.split(':')[1] || '16'), 10);
    var rDen = parseInt((rec.split(':')[1] || '8'), 10);
    hint.innerHTML = 'Recommended FAT inside <strong>' + p + '</strong> Primary (' + pDen + ' legs): <strong>' + rec + ' FAT</strong> (' + pDen + '×' + rDen + ' = ' + (pDen * rDen) + ' drops). Leave "Pre-create FATs" = 0 to add named FATs individually inside the Primary.';
}
function openAddSplitterModal(btn) {
    var d = btn.dataset;
    var role = d.role || 'fat';
    document.getElementById('asm-role').value = role;
    document.getElementById('asm-olt').value = d.olt || '';
    document.getElementById('asm-port').value = d.port || '';
    document.getElementById('asm-parent').value = role === 'fat' ? (d.parentId || '') : '';
    document.getElementById('asm-name').value = d.defaultName || '';
    document.getElementById('asm-fat-name').value = role === 'fat' ? (d.defaultName || '') : '';
    document.getElementById('asm-ratio').value = d.defaultRatio || (role === 'primary' ? '1:16' : '1:8');
    if (document.getElementById('asm-manual-ports')) document.getElementById('asm-manual-ports').value = '';
    document.getElementById('asm-fat-fields').style.display = role === 'fat' ? 'flex' : 'none';
    document.getElementById('asm-title').textContent = role === 'primary' ? 'Add Primary Splitter on PON ' + (d.portNum || '') : 'Add FAT Box inside ' + (d.parentName || 'Primary');
    document.getElementById('asm-subtitle').textContent = role === 'primary'
        ? ('PON Port ' + (d.portNum || '') + ' • Opens output legs matching your chosen ratio (1:8, 1:16, 1:32...)')
        : ('Upstream Primary: ' + (d.parentName || '') + ' (' + (d.parentType || '') + ')');
    document.getElementById('asm-name-lbl').textContent = role === 'primary' ? 'Primary Splitter Code' : 'FAT Box Unique ID';

    var legSel = document.getElementById('asm-parent-port');
    legSel.innerHTML = '';
    if (role === 'fat') {
        var total = parseInt(d.parentTotal || '16', 10) || 16;
        var used = [];
        try { used = JSON.parse(d.usedLegs || '[]') || []; } catch (e) {}
        var pickLeg = d.pickLeg ? parseInt(d.pickLeg, 10) : 0;
        var chosen = false;
        for (var i = 1; i <= total; i++) {
            var opt = document.createElement('option');
            opt.value = i;
            var busy = used.indexOf(i) !== -1;
            opt.textContent = 'Leg #' + i + (busy ? ' (already has FAT)' : ' (open)');
            if (busy) opt.disabled = true;
            else if ((pickLeg === i) || (!pickLeg && !chosen)) { opt.selected = true; chosen = true; }
            legSel.appendChild(opt);
        }
    }
    window.__asmParentDenom = role === 'fat' ? parseInt(((d.parentType || '1:16').split(':')[1] || '16'), 10) : 1;
    asmUpdateCascade();
    document.getElementById('addSplitterModal').classList.add('show');
}
function asmRatioChanged() {
    if (document.getElementById('asm-ratio').value) {
        document.getElementById('asm-manual-ports').value = '';
    }
    asmUpdateCascade();
}
function asmUpdateCascade() {
    var mp = parseInt((document.getElementById('asm-manual-ports') ? document.getElementById('asm-manual-ports').value : '') || '0', 10);
    var r = document.getElementById('asm-ratio').value || '1:8';
    var d = (mp >= 1 && mp <= 64) ? mp : parseInt((r.split(':')[1] || '8'), 10);
    var badge = document.getElementById('asm-cascade-badge');
    var role = document.getElementById('asm-role').value;
    if (role === 'primary') {
        badge.innerHTML = 'Opens <strong>' + d + ' Primary Legs</strong> (Leg 1–' + d + ') on this PON.';
        return;
    }
    var p = window.__asmParentDenom || 1;
    var tot = p * d;
    badge.style.color = tot <= 128 ? '#4ade80' : '#fbbf24';
    badge.innerHTML = 'Opens <strong>' + d + ' drop ports</strong> (Port 1–' + d + ')<br>Total PON Split: <strong>1:' + tot + '</strong>' + (tot > 128 ? ' (>128 PON limit)' : ' ✓');
}
function genPreview() {
    var inp = document.getElementById('genPattern');
    var out = document.getElementById('genExample');
    if (!inp || !out) return;
    var p = inp.value || '';
    out.textContent = p.replace('{olt}', @json($olt->name)).replace('{port}', '1').replace('{label}', 'Port 1').replace('{n}', '1');
}
function deleteSplitterFromBtn(btn) {
    return deleteSplitter(btn.dataset.url || '', btn.dataset.name || '', parseInt(btn.dataset.used || '0', 10) || 0);
}
function deleteSplitter(url, name, used) {
    var msg = 'Delete splitter ' + name + '?' + (used > 0 ? '\n\n' + used + ' ONU(s) are assigned to it; they stay on the OLT but lose their splitter link.' : '');
    if (!confirm(msg)) return;
    var f = document.createElement('form');
    f.method = 'POST'; f.action = url;
    f.innerHTML = '<input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="DELETE">';
    document.body.appendChild(f); f.submit();
}
function switchOltTab(id) {
    document.querySelectorAll('.olt-tab-content').forEach(e => e.style.display = 'none');
    document.getElementById('tab-' + id).style.display = 'block';
    document.querySelectorAll('.olt-tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tb-' + id).classList.add('active');
}
function filterOltOnus() {
    var q = (document.getElementById('onuSearch').value || '').toLowerCase();
    var st = document.getElementById('onuStatusFilter').value;
    var pt = (document.getElementById('onuPortFilter').value || '').toLowerCase();
    document.querySelectorAll('#oltOnuTable tbody tr[data-serial]').forEach(row => {
        var match = (!q || row.dataset.serial.includes(q) || row.dataset.name.includes(q) || row.dataset.sub.includes(q) || row.dataset.port.includes(q))
                 && (!st || row.dataset.op === st)
                 && (!pt || row.dataset.port.includes(pt));
        row.style.display = match ? '' : 'none';
    });
}
function openCardModal(id, slot, type, status, serial, temp) {
    document.getElementById('cardModalTitle').innerText = 'Slot ' + slot + ' — ' + type;
    if (status === 'unprovisioned' || type === 'Empty') {
        document.getElementById('cardProvSection').style.display = 'block';
        document.getElementById('cardMgrSection').style.display = 'none';
    } else {
        document.getElementById('cardProvSection').style.display = 'none';
        document.getElementById('cardMgrSection').style.display = 'flex';
        document.getElementById('cm-type').innerText = type;
        document.getElementById('cm-serial').innerText = serial || 'N/A';
        document.getElementById('cm-temp').innerText = temp || 'N/A';
    }
    document.getElementById('cardModal').classList.add('show');
}
function runOltCmd(cmd) {
    document.getElementById('cli-input').value = cmd;
    submitOltCli();
}
async function submitOltCli(confirmText) {
    var inp = document.getElementById('cli-input');
    var scr = document.getElementById('cli-screen');
    var sts = document.getElementById('cli-status');
    var cmd = (typeof confirmText === 'string' && window.__pendingCliCmd) ? window.__pendingCliCmd : inp.value.trim();
    if (!cmd) return;
    if (typeof confirmText !== 'string') { inp.value = ''; scr.textContent += '\n\n# ' + cmd; }
    window.__pendingCliCmd = null;
    sts.textContent = 'RUNNING...';
    try {
        var res = await fetch('{{ route("olts.execute-command", $olt->id) }}', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
            body: JSON.stringify({command: cmd, confirm: (typeof confirmText === 'string' ? confirmText : '')})
        });
        var d = await res.json();
        if (d.needs_confirm) {
            var t = prompt('DESTRUCTIVE command:\n' + cmd + '\n\nType CONFIRM to run it on the OLT:');
            if (t === 'CONFIRM') { window.__pendingCliCmd = cmd; return submitOltCli('CONFIRM'); }
            sts.textContent = 'READY';
            scr.textContent += '\nCancelled.';
            return;
        }
        sts.textContent = d.success ? 'READY' : (d.dry_run ? 'DRY-RUN' : 'BLOCKED');
        scr.textContent += '\n' + (d.output || 'No output.');
    } catch (e) {
        sts.textContent = 'ERROR';
        scr.textContent += '\nError: ' + e.message;
    }
    scr.scrollTop = scr.scrollHeight;
}
async function pollLiveTelemetry(btn) {
    var orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Polling…';
    btn.disabled = true;
    try {
        var res = await fetch('{{ route("olts.live-telemetry", $olt->id) }}');
        var d = await res.json();
        document.getElementById('stat-cpu').innerText = d.cpu || '—';
        document.getElementById('stat-mem').innerText = d.memory || '—';
        document.getElementById('stat-temp').innerText = d.temperature || '—';
        document.getElementById('olt-hostname').innerText = d.hostname || '—';
        document.getElementById('olt-sw').innerText = d.sw_version || '—';
        document.getElementById('olt-uptime').innerText = d.uptime || '—';
        document.getElementById('olt-lastpoll').innerText = 'just now';
        if (typeof toast === 'function') {
            toast(d.ssh_offline ? ('OLT unreachable: ' + (d.error || 'offline')) : 'Live OLT telemetry updated', !!d.ssh_offline);
        }
    } finally {
        btn.innerHTML = orig;
        btn.disabled = false;
    }
}
async function syncPorts(btn) { return runAjaxSync('{{ route("olts.sync-ports", $olt->id) }}', btn); }
async function syncCards(btn) { return runAjaxSync('{{ route("olts.sync-cards", $olt->id) }}', btn); }
async function syncOnus(btn) { return runAjaxSync('{{ route("olts.sync-onus", $olt->id) }}', btn); }
async function runAjaxSync(url, btn) {
    var orig = btn ? btn.innerHTML : '';
    if (btn) { btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Syncing…'; btn.disabled = true; }
    try {
        var res = await fetch(url, { method: 'POST', headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json'} });
        var d = await res.json();
        if (typeof toast === 'function') toast(d.message || 'Done', !d.success);
        if (d.success) setTimeout(() => window.location.reload(), 900);
    } finally {
        if (btn) { btn.innerHTML = orig; btn.disabled = false; }
    }
}
if (document.getElementById('genPattern')) genPreview();
(function () {
    try {
        var key = 'olt_restore_tab_{{ $olt->id }}';
        var rt = sessionStorage.getItem(key);
        if (rt && document.getElementById('tab-' + rt) && document.getElementById('tb-' + rt)) {
            sessionStorage.removeItem(key);
            switchOltTab(rt);
        }
    } catch (e) {}
})();
</script>
@endsection
