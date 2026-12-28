@extends('layouts.app')

@section('title', 'SmartOLT Diagnostics & Outages')

@section('content')
@include('olts.partials.nav')

<div style="margin-bottom:18px;">
    <h1 style="font-size:24px;font-weight:800;color:var(--text-primary);margin:0;">Optical Diagnostics & Probable Fiber Cuts</h1>
    <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Correlates mass LOS / Dying Gasp events by PON port and highlights degraded fiber runs</p>
</div>

<!-- Tier 1: F1 Feeder / Probable PON Cuts -->
<div class="solt-card" style="margin-bottom:18px;">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
        <h3 style="margin:0;font-size:14.5px;font-weight:700;"><i class="fas fa-cut" style="color:var(--accent-red);margin-right:8px;"></i>Tier 1 — F1 Feeder / Whole-PON Outages</h3>
        <span class="solt-pill {{ $probableCuts->isEmpty() ? 'g' : 'r' }}">{{ $probableCuts->count() }} PON(s)</span>
    </div>
    <table class="solt-table">
        <thead><tr><th>OLT</th><th>PON Port</th><th>ONUs Down</th><th>FATs Affected</th><th>LOS vs Dying Gasp</th><th>Diagnosis</th><th>Action</th></tr></thead>
        <tbody>
            @forelse($probableCuts as $cut)
                <tr>
                    <td><strong>{{ $cut['olt']->name ?? 'OLT' }}</strong></td>
                    <td style="font-family:monospace;color:var(--accent-blue);font-weight:700;">{{ $cut['pon_port'] }}</td>
                    <td><span class="solt-pill r">{{ $cut['count'] }} / {{ $cut['total'] ?? $cut['count'] }} ONUs</span></td>
                    <td>{{ $cut['fat_count'] ?? 0 }} FAT(s)</td>
                    <td>{{ $cut['los'] }} LOS / {{ $cut['gasp'] }} Dying Gasp</td>
                    <td>{{ $cut['reason'] ?? ($cut['gasp'] > $cut['los'] ? 'Area Power Outage' : 'F1 Feeder / PON Cut') }}</td>
                    <td><a href="{{ route('olts.configured', ['olt_id' => $cut['olt']->id ?? null, 'q' => $cut['pon_port']]) }}" class="solt-btn bl">Inspect ONUs</a></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-secondary);">No whole-PON feeder outages detected.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Tier 2: F2 Distribution / Isolated FAT Box Cuts -->
<div class="solt-card" style="margin-bottom:18px;">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
        <h3 style="margin:0;font-size:14.5px;font-weight:700;"><i class="fas fa-box-open" style="color:var(--accent-purple);margin-right:8px;"></i>Tier 2 — F2 / FAT Box Outages (Pinpointed Primary Leg &amp; Pole)</h3>
        <span class="solt-pill {{ $fatOutages->isEmpty() ? 'g' : 'r' }}">{{ $fatOutages->count() }} FAT(s) Down</span>
    </div>
    <table class="solt-table">
        <thead><tr><th>OLT / PON</th><th>Primary JC &amp; Leg</th><th>FAT Box &amp; Location</th><th>ONUs Down</th><th>LOS / Gasp</th><th>Fault Isolation</th><th></th></tr></thead>
        <tbody>
            @forelse($fatOutages as $fo)
                <tr>
                    <td><strong>{{ $fo['olt']->name ?? 'OLT' }}</strong> &bull; <span style="font-family:monospace;">{{ $fo['pon_port'] }}</span></td>
                    <td>{{ $fo['primary_name'] ? ($fo['primary_name'] . ($fo['primary_port'] ? ' • Leg #' . $fo['primary_port'] : '')) : 'Direct PON' }}</td>
                    <td><strong>{{ $fo['odb']->fat_name ?: $fo['odb']->name }}</strong><div style="font-size:11px;color:var(--text-secondary);">{{ $fo['odb']->fat_location ?: 'Location not set' }}</div></td>
                    <td><span class="solt-pill r">{{ $fo['count'] }} / {{ $fo['total'] }}</span></td>
                    <td>{{ $fo['los'] }} LOS / {{ $fo['gasp'] }} Gasp</td>
                    <td style="color:{{ $fo['is_power'] ? '#fbbf24' : '#f87171' }};font-weight:600;">{{ $fo['reason'] }}</td>
                    <td style="text-align:right;"><a href="{{ route('olts.configured', ['odb_id' => $fo['odb']->id]) }}" class="solt-btn bl">Inspect FAT</a></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-secondary);">No multi-ONU FAT box outages detected.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Tier 3: High-Attenuation FAT Boxes vs Airtel Optical Budget -->
<div class="solt-card" style="margin-bottom:18px;">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
        <h3 style="margin:0;font-size:14.5px;font-weight:700;"><i class="fas fa-wave-square" style="color:var(--accent-amber);margin-right:8px;"></i>Tier 3 — High-Loss FAT Boxes (Excess Fiber Attenuation vs Optical Budget)</h3>
        <span class="solt-pill {{ $degradedFats->isEmpty() ? 'g' : 'y' }}">{{ $degradedFats->count() }} FAT(s) Degraded</span>
    </div>
    <table class="solt-table">
        <thead><tr><th>OLT / PON</th><th>Primary &rarr; FAT Box</th><th>Active ONUs</th><th>Budget Est Rx</th><th>Actual Avg / Worst</th><th>Excess Loss</th><th></th></tr></thead>
        <tbody>
            @forelse($degradedFats as $df)
                <tr>
                    <td><strong>{{ $df['olt']->name ?? 'OLT' }}</strong> &bull; <span style="font-family:monospace;">{{ $df['pon_port'] }}</span></td>
                    <td>{{ $df['primary'] ? $df['primary']->name . ($df['odb']->parent_port ? ' Leg #' . $df['odb']->parent_port . ' → ' : ' → ') : '' }}<strong>{{ $df['odb']->fat_name ?: $df['odb']->name }}</strong><div style="font-size:11px;color:var(--text-secondary);">{{ $df['odb']->fat_location ?: '' }}</div></td>
                    <td>{{ $df['onu_count'] }}</td>
                    <td style="font-family:monospace;">{{ $df['budget']['expected_rx_dbm'] }} dBm ({{ $df['budget']['grade_label'] }})</td>
                    <td style="font-family:monospace;color:var(--accent-red);">{{ $df['budget']['actual_avg_rx_dbm'] }} dBm <span style="color:var(--text-secondary);">/ worst {{ $df['budget']['actual_worst_rx_dbm'] }} dBm</span></td>
                    <td><span class="solt-pill r">{{ $df['budget']['excess_loss_db'] }} dB excess</span></td>
                    <td style="text-align:right;"><a href="{{ route('olts.configured', ['odb_id' => $df['odb']->id]) }}" class="solt-btn yl">Check Drops</a></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-secondary);">All active FAT boxes match expected Airtel optical power budgets.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Degraded Optical Power -->
<div class="solt-card" style="margin-bottom:18px;">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
        <h3 style="margin:0;font-size:14.5px;font-weight:700;"><i class="fas fa-exclamation-triangle" style="color:var(--accent-amber);margin-right:8px;"></i>Degraded Optical Signal ONUs (Rx &lt; -25.0 dBm)</h3>
        <span class="solt-pill y">{{ $lowSignalOnus->count() }} ONUs</span>
    </div>
    <table class="solt-table">
        <thead><tr><th>Serial Number</th><th>Subscriber</th><th>OLT / PON Port</th><th>Zone / ODB</th><th>ONT Rx</th><th>OLT Rx</th><th>Distance</th><th></th></tr></thead>
        <tbody>
            @forelse($lowSignalOnus as $onu)
                @php $tier = $onu->signalHealth(); @endphp
                <tr>
                    <td style="font-family:monospace;font-weight:700;">{{ $onu->serial_number }}</td>
                    <td>{{ $onu->subscriber->full_name ?? 'Unassigned' }}</td>
                    <td>{{ $onu->olt->name ?? '' }} • <span style="font-family:monospace;">{{ $onu->pon_port }}</span></td>
                    <td>{{ $onu->zone->name ?? '—' }}{{ $onu->odb ? ' / ' . $onu->odb->name : '' }}</td>
                    <td><span class="solt-pill {{ $tier === 'critical' ? 'r' : 'y' }}" style="font-family:monospace;">{{ $onu->rx_power ?: $onu->signal_strength }}</span></td>
                    <td style="font-family:monospace;">{{ $onu->olt_rx_power ?: 'N/A' }}</td>
                    <td style="font-family:monospace;">{{ $onu->distance ?: 'N/A' }}</td>
                    <td style="text-align:right;"><a href="{{ route('olts.onus.show', [$onu->olt_id, $onu->id]) }}" class="solt-btn bl">Open ONU</a></td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:24px;color:var(--text-secondary);">All active ONUs are within healthy optical thresholds (&ge; -25 dBm).</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Individual LOS & Power Fail List -->
<div class="solt-card">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
        <h3 style="margin:0;font-size:14.5px;font-weight:700;"><i class="fas fa-bell" style="color:var(--accent-red);margin-right:8px;"></i>Offline / LOS / Dying Gasp ONUs</h3>
        <span class="solt-pill r">{{ $losOnus->count() + $powerFailOnus->count() }} Offline</span>
    </div>
    <table class="solt-table">
        <thead><tr><th>Type</th><th>Serial Number</th><th>Subscriber</th><th>OLT / PON</th><th>Reason</th><th>Last Seen</th><th></th></tr></thead>
        <tbody>
            @forelse($powerFailOnus->concat($losOnus) as $onu)
                <tr>
                    <td><span class="solt-pill {{ $onu->oper_status === 'power_fail' ? 'y' : 'r' }}">{{ $onu->oper_status === 'power_fail' ? 'POWER FAIL' : 'LOS' }}</span></td>
                    <td style="font-family:monospace;font-weight:700;">{{ $onu->serial_number }}</td>
                    <td>{{ $onu->subscriber->full_name ?? 'Unassigned' }}</td>
                    <td style="font-family:monospace;">{{ $onu->olt->name ?? '' }} • {{ $onu->pon_port }}</td>
                    <td>{{ $onu->offline_reason ?? 'Signal lost' }}</td>
                    <td>{{ $onu->last_offline_at ? $onu->last_offline_at->diffForHumans() : '—' }}</td>
                    <td style="text-align:right;"><a href="{{ route('olts.onus.show', [$onu->olt_id, $onu->id]) }}" class="solt-btn bl">Inspect</a></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--text-secondary);">All ONUs are online.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
