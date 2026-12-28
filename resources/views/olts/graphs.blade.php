@extends('layouts.app')

@section('title', 'SmartOLT Optical & Utilization Graphs')

@section('content')
@include('olts.partials.nav')

<div style="margin-bottom:18px;">
    <h1 style="font-size:24px;font-weight:800;color:var(--text-primary);margin:0;">Optical & PON Utilization Analytics</h1>
    <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Fleet-wide optical signal quality distribution, time-series average Rx power, and busiest PON ports</p>
</div>

<div class="solt-kpi-grid">
    <div class="solt-kpi"><div class="solt-kpi-lbl">Signal Good (&ge; -25 dBm)</div><div class="solt-kpi-val" style="color:var(--accent-green);">{{ $healthBuckets['good'] }}</div></div>
    <div class="solt-kpi"><div class="solt-kpi-lbl">Warning (-25 to -27.5 dBm)</div><div class="solt-kpi-val" style="color:var(--accent-amber);">{{ $healthBuckets['warning'] }}</div></div>
    <div class="solt-kpi"><div class="solt-kpi-lbl">Critical (&lt; -27.5 dBm)</div><div class="solt-kpi-val" style="color:var(--accent-red);">{{ $healthBuckets['critical'] }}</div></div>
    <div class="solt-kpi"><div class="solt-kpi-lbl">No Signal / LOS</div><div class="solt-kpi-val" style="color:var(--text-secondary);">{{ $healthBuckets['unknown'] }}</div></div>
</div>

<div style="display:grid;grid-template-columns:1.2fr 1fr;gap:18px;">
    <div class="solt-card-pad">
        <h3 style="margin:0 0 12px;font-size:14.5px;font-weight:700;"><i class="fas fa-chart-line" style="color:var(--accent-blue);margin-right:7px;"></i>Fleet Average ONT Rx Signal Trend (dBm)</h3>
        @if($recentTrend->count() > 0)
            @php
                $w = 600; $h = 200; $p = 28; $minY = -30; $maxY = -12;
                $cnt = max(1, $recentTrend->count() - 1);
                $avgPts = []; $minPts = [];
                foreach ($recentTrend as $idx => $pt) {
                    $x = $p + ($recentTrend->count() === 1 ? ($w - 2 * $p) / 2 : ($idx / $cnt) * ($w - 2 * $p));
                    $yAvg = $p + (($maxY - max($minY, min($maxY, $pt['avg']))) / ($maxY - $minY)) * ($h - 2 * $p);
                    $yMin = $p + (($maxY - max($minY, min($maxY, $pt['min']))) / ($maxY - $minY)) * ($h - 2 * $p);
                    $avgPts[] = round($x, 1) . ',' . round($yAvg, 1);
                    $minPts[] = round($x, 1) . ',' . round($yMin, 1);
                }
            @endphp
            <svg viewBox="0 0 {{ $w }} {{ $h }}" style="width:100%;height:210px;background:var(--surface-subtle);border:1px solid var(--border-color);border-radius:8px;">
                @foreach([-15, -20, -25, -28] as $ref)
                    @php $ry = $p + (($maxY - $ref) / ($maxY - $minY)) * ($h - 2 * $p); @endphp
                    <line x1="{{ $p }}" y1="{{ $ry }}" x2="{{ $w - 10 }}" y2="{{ $ry }}" stroke="rgba(148,163,184,.22)" stroke-dasharray="4 4"/>
                    <text x="4" y="{{ $ry + 3 }}" fill="#64748b" font-size="9" font-family="monospace">{{ $ref }}</text>
                @endforeach
                @if(count($minPts) > 1)<polyline fill="none" stroke="#d97706" stroke-width="1.8" stroke-dasharray="4 3" points="{{ implode(' ', $minPts) }}"/>@endif
                @if(count($avgPts) > 1)<polyline fill="none" stroke="#059669" stroke-width="2.5" points="{{ implode(' ', $avgPts) }}"/>@endif
            </svg>
            <div style="display:flex;gap:14px;font-size:11.5px;color:var(--text-secondary);margin-top:8px;">
                <span><span style="display:inline-block;width:10px;height:3px;background:#059669;vertical-align:middle;margin-right:4px;"></span> Fleet Avg Rx (dBm)</span>
                <span><span style="display:inline-block;width:10px;height:3px;background:#d97706;vertical-align:middle;margin-right:4px;"></span> Worst Rx (dBm)</span>
            </div>
        @else
            <div style="padding:36px;text-align:center;color:var(--text-secondary);">No signal history samples available yet.</div>
        @endif
    </div>

    <div class="solt-card-pad">
        <h3 style="margin:0 0 12px;font-size:14.5px;font-weight:700;"><i class="fas fa-project-diagram" style="color:var(--accent-purple);margin-right:7px;"></i>Top Utilized PON Ports</h3>
        <div style="display:flex;flex-direction:column;gap:10px;">
            @foreach($topPorts as $tp)
                @php $pct = $tp->max_onus > 0 ? round(($tp->authorized_onus / $tp->max_onus) * 100) : 0; @endphp
                <div style="display:flex;align-items:center;gap:10px;font-size:12px;">
                    <a href="{{ route('olts.ports.show', [$tp->olt_id, $tp->id]) }}" style="width:155px;color:var(--accent-blue);text-decoration:none;font-family:monospace;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $tp->olt->name ?? '' }} • {{ $tp->name }}</a>
                    <div style="flex:1;height:8px;border-radius:4px;background:var(--surface-subtle);overflow:hidden;">
                        <div style="width:{{ $pct }}%;height:100%;background:{{ $pct > 80 ? '#dc2626' : ($pct > 55 ? '#d97706' : '#059669') }};"></div>
                    </div>
                    <span style="width:58px;text-align:right;font-family:monospace;">{{ $tp->authorized_onus }}/{{ $tp->max_onus }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
