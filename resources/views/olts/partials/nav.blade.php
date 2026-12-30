<style>
.solt-nav-bar{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;background:var(--card-bg);border:1px solid var(--border-color);border-radius:10px;padding:6px 10px;margin-bottom:10px;}
.solt-nav-links{display:flex;align-items:center;gap:4px;flex-wrap:wrap;}
.solt-nav-link{display:inline-flex;align-items:center;gap:5px;padding:5px 9px;border-radius:7px;font-size:11.5px;font-weight:600;color:var(--text-secondary);text-decoration:none;transition:all .16s ease;border:1px solid transparent;}
.solt-nav-link:hover{color:var(--text-primary);background:rgba(255,255,255,.05);}
.solt-nav-link.active{color:var(--accent-blue,#38bdf8);background:rgba(56,189,248,.12);border-color:rgba(56,189,248,.28);}
.solt-badge-count{padding:1px 6px;border-radius:999px;font-size:10px;font-weight:700;background:rgba(251,191,36,.18);color:var(--accent-amber);}
.solt-card{background:var(--card-bg);border:1px solid var(--border-color);border-radius:10px;overflow:hidden;}
.solt-card-pad{background:var(--card-bg);border:1px solid var(--border-color);border-radius:10px;padding:12px;}
.solt-kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:6px;margin-bottom:10px;}
.solt-kpi{background:var(--card-bg);border:1px solid var(--border-color);border-radius:9px;padding:7px 10px;}
.solt-kpi-lbl{font-size:10px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.03em;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.solt-kpi-val{font-size:18px;font-weight:800;color:var(--text-primary);margin-top:2px;font-variant-numeric:tabular-nums;}
.solt-table{width:100%;border-collapse:collapse;text-align:left;font-size:12px;}
.solt-table th{padding:6px 8px;font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:var(--text-secondary);font-weight:700;border-bottom:1px solid var(--border-color);background:var(--table-head-bg, rgba(0,0,0,.12));}
.solt-table td{padding:6px 8px;border-bottom:1px solid var(--border-color);color:var(--text-primary);vertical-align:middle;}
.solt-table tr:last-child td{border-bottom:none;}
.solt-table tbody tr:hover td{background:rgba(255,255,255,.025);}
.solt-pill{display:inline-flex;align-items:center;gap:4px;padding:2px 7px;border-radius:999px;font-size:10.5px;font-weight:700;white-space:nowrap;}
.solt-pill.g{background:rgba(34,197,94,.14);color:var(--accent-green);border:1px solid rgba(34,197,94,.25);}
.solt-pill.r{background:rgba(239,68,68,.14);color:var(--accent-red);border:1px solid rgba(239,68,68,.25);}
.solt-pill.y{background:rgba(251,191,36,.14);color:var(--accent-amber);border:1px solid rgba(251,191,36,.25);}
.solt-pill.b{background:rgba(56,189,248,.14);color:var(--accent-blue);border:1px solid rgba(56,189,248,.25);}
.solt-pill.p{background:rgba(168,85,247,.14);color:var(--accent-purple);border:1px solid rgba(168,85,247,.25);}
.solt-pill.gray{background:rgba(148,163,184,.12);color:var(--text-secondary);border:1px solid rgba(148,163,184,.2);}
.solt-btn{display:inline-flex;align-items:center;justify-content:center;gap:4px;border-radius:6px;height:24px;padding:0 7px;font-size:11.5px;line-height:1;font-weight:600;cursor:pointer;border:1px solid transparent;text-decoration:none;transition:all .15s ease;background:transparent;box-sizing:border-box;white-space:nowrap;}
@media (max-width:768px){.solt-kpi-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:5px;}.solt-kpi{padding:6px 7px;}.solt-kpi-val{font-size:15px;}.solt-table th,.solt-table td{padding:5px 6px;font-size:11.5px;}}
.solt-btn.bl{background:rgba(56,189,248,.12);color:var(--accent-blue);border-color:rgba(56,189,248,.28);}
.solt-btn.gn{background:rgba(34,197,94,.12);color:var(--accent-green);border-color:rgba(34,197,94,.28);}
.solt-btn.yl{background:rgba(251,191,36,.12);color:var(--accent-amber);border-color:rgba(251,191,36,.28);}
.solt-btn.rd{background:rgba(239,68,68,.12);color:var(--accent-red);border-color:rgba(239,68,68,.28);}
.solt-btn.gr{background:rgba(148,163,184,.08);color:var(--text-secondary);border-color:var(--border-color);}
.solt-btn.primary{background:linear-gradient(135deg,#38bdf8,#2563eb);color:#fff;border:none;box-shadow:0 4px 14px rgba(56,189,248,.28);}
.solt-btn:hover{filter:brightness(1.12);}
.solt-input,.solt-select{width:100%;background:var(--input-bg, var(--bg-color,#0f1115));border:1px solid var(--border-color);border-radius:8px;padding:9px 12px;color:var(--text-primary);font-size:13px;box-sizing:border-box;}
.solt-label{display:block;font-size:11px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.04em;margin-bottom:5px;}
.solt-modal-bg{display:none;position:fixed;inset:0;background:rgba(6,10,20,.82);z-index:99999;justify-content:center;align-items:flex-start;padding:24px 16px;overflow-y:auto;box-sizing:border-box;}
.solt-modal-bg.show{display:flex;}
.solt-modal{background:var(--card-bg);border:1px solid var(--border-color);border-radius:14px;padding:24px;width:580px;max-width:96vw;max-height:calc(100vh - 48px);overflow-y:auto;margin:auto;box-shadow:0 24px 60px rgba(0,0,0,.55);position:relative;}
.solt-dot{width:7px;height:7px;border-radius:50%;display:inline-block;}
.solt-dot.g{background:#22c55e;box-shadow:0 0 6px #22c55e;}
.solt-dot.r{background:#ef4444;}
.solt-dot.y{background:#fbbf24;}
</style>

@php
    $__pendingNavCount = \Illuminate\Support\Facades\DB::table('olt_discovered_onus')->where('status', 'unauthorized')->count();
    $__pendingRemovals = \Illuminate\Support\Facades\DB::table('olt_discovered_onus')->where('removal_pending', true)->count();
    $__authNavCount = \Illuminate\Support\Facades\DB::table('olt_discovered_onus')->where('status', 'authorized')->count();
    $__oltLive = \App\Services\OltSettings::isLive();
@endphp

@if(!$__oltLive)
<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;padding:9px 14px;border-radius:10px;background:rgba(251,191,36,.10);border:1px solid rgba(251,191,36,.35);color:var(--accent-amber);font-size:12.5px;">
    <i class="fas fa-shield-alt"></i>
    <strong>SAFE MODE (dry-run)</strong>
    <span style="color:var(--text-secondary);">Syncing, polling and diagnostics work normally, but configuration changes are <strong>not sent</strong> to any OLT.</span>
    <a href="{{ route('olts.settings', ['tab' => 'automation']) }}" style="margin-left:auto;color:var(--accent-amber);font-weight:700;">Safety settings →</a>
</div>
@else
<div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;padding:7px 14px;border-radius:10px;background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.3);color:var(--accent-red);font-size:12px;">
    <span class="solt-dot r"></span><strong>LIVE MODE</strong>
    <span style="color:var(--text-secondary);">Changes are applied to real OLTs and logged in the command audit.</span>
    <a href="{{ route('olts.settings', ['tab' => 'audit']) }}" style="margin-left:auto;color:var(--accent-red);font-weight:700;">Command audit →</a>
</div>
@endif

@if($__pendingRemovals > 0)
<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;padding:9px 14px;border-radius:10px;background:rgba(168,85,247,.10);border:1px solid rgba(168,85,247,.35);color:var(--accent-purple);font-size:12.5px;">
    <i class="fas fa-user-times"></i>
    <strong>{{ $__pendingRemovals }} ONT(s) of deleted subscribers {{ $__pendingRemovals === 1 ? 'is' : 'are' }} waiting to be removed from the OLT</strong>
    <a href="{{ route('olts.settings', ['tab' => 'automation']) }}" style="margin-left:auto;color:var(--accent-purple);font-weight:700;">Review &amp; remove →</a>
</div>
@endif

@if(session('dry_run'))
<div style="margin-bottom:14px;padding:12px 16px;border-radius:10px;background:rgba(251,191,36,.10);border:1px solid rgba(251,191,36,.38);">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
        <div style="color:var(--accent-amber);font-weight:700;font-size:13px;"><i class="fas fa-vial"></i> {{ session('dry_run') }}</div>
        <a href="{{ route('olts.settings', ['tab' => 'automation']) }}" class="solt-btn yl" style="text-decoration:none;"><i class="fas fa-bolt"></i> Enable Live Mode →</a>
    </div>
    @if(!empty(session('dry_run_cmds')))
        <div style="font-size:11.5px;color:var(--text-secondary);margin:6px 0 4px;">Commands that WOULD have been sent (enable Live Mode in Safety &amp; Automation to apply them to the OLT):</div>
        <pre style="margin:0;max-height:220px;overflow:auto;padding:10px;border-radius:8px;background:#06090f;color:#34d399;font-size:11.5px;">@foreach(session('dry_run_cmds') as $__c){{ $__c }}
@endforeach</pre>
    @endif
</div>
@endif
@if(session('error'))
<div style="margin-bottom:14px;padding:11px 16px;border-radius:10px;background:rgba(239,68,68,.10);border:1px solid rgba(239,68,68,.35);color:var(--accent-red);font-size:13px;"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
@endif
@if(session('warning'))
<div style="margin-bottom:14px;padding:11px 16px;border-radius:10px;background:rgba(251,191,36,.10);border:1px solid rgba(251,191,36,.35);color:var(--accent-amber);font-size:13px;"><i class="fas fa-exclamation-triangle"></i> {{ session('warning') }}</div>
@endif

<div class="solt-nav-bar">
    <div class="solt-nav-links">
        <a href="{{ route('olts.index') }}" class="solt-nav-link {{ request()->routeIs('olts.index') || request()->routeIs('olts.show') || request()->routeIs('olts.ports.*') || request()->routeIs('olts.onus.*') ? 'active' : '' }}">
            <i class="fas fa-th-large"></i> Dashboard & OLTs
        </a>
        <a href="{{ route('olts.unconfigured') }}" class="solt-nav-link {{ request()->routeIs('olts.unconfigured') ? 'active' : '' }}">
            <i class="fas fa-plug"></i> Unconfigured
            @if($__pendingNavCount > 0)
                <span class="solt-badge-count">{{ $__pendingNavCount }}</span>
            @endif
        </a>
        <a href="{{ route('olts.configured') }}" class="solt-nav-link {{ request()->routeIs('olts.configured') ? 'active' : '' }}">
            <i class="fas fa-network-wired"></i> Configured ONUs
            <span style="font-size:11px;opacity:.75;">({{ $__authNavCount }})</span>
        </a>
        <a href="{{ route('olts.diagnostics') }}" class="solt-nav-link {{ request()->routeIs('olts.diagnostics') ? 'active' : '' }}">
            <i class="fas fa-stethoscope"></i> Diagnostics
        </a>
        <a href="{{ route('olts.graphs') }}" class="solt-nav-link {{ request()->routeIs('olts.graphs') ? 'active' : '' }}">
            <i class="fas fa-chart-area"></i> Graphs
        </a>
        <a href="{{ route('olts.odbs') }}" class="solt-nav-link {{ request()->routeIs('olts.odbs*') ? 'active' : '' }}">
            <i class="fas fa-box-open"></i> ODB / Splitters
        </a>
        <a href="{{ route('olts.settings', ['tab' => 'zones']) }}" class="solt-nav-link {{ request()->routeIs('olts.settings') && request('tab', 'zones') === 'zones' ? 'active' : '' }}">
            <i class="fas fa-map-marked-alt"></i> Zones / Districts
        </a>
        <a href="{{ route('olts.installer') }}" class="solt-nav-link {{ request()->routeIs('olts.installer') ? 'active' : '' }}">
            <i class="fas fa-mobile-alt"></i> Field Installer
        </a>
        <a href="{{ route('olts.settings', ['tab' => 'profiles']) }}" class="solt-nav-link {{ request()->routeIs('olts.settings') && request('tab', 'zones') !== 'zones' ? 'active' : '' }}">
            <i class="fas fa-sliders-h"></i> OLT Settings
        </a>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
        @yield('olt_header_actions')
    </div>
</div>
