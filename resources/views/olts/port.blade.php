@extends('layouts.app')

@section('title', 'PON Port ' . $port->name . ' — SmartOLT')

@section('olt_header_actions')
    <a href="{{ route('olts.show', $olt->id) }}" class="solt-btn gr"><i class="fas fa-arrow-left"></i> Back to {{ $olt->name }}</a>
@endsection

@section('content')
@include('olts.partials.nav')

<div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:18px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:24px;font-weight:800;color:var(--text-primary);margin:0;">PON Port: {{ $port->name }}</h1>
        <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">OLT: {{ $olt->name }} ({{ $olt->ip_address }}) • Split: {{ $onus->count() }} / {{ $port->max_onus }}</p>
    </div>
</div>

<!-- Port Config + Search -->
<div style="display:grid;grid-template-columns:1.3fr 1fr;gap:16px;margin-bottom:18px;">
    <form action="{{ route('olts.ports.update', [$olt->id, $port->id]) }}" method="POST" class="solt-card-pad" style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;align-items:end;">
        @csrf
        <div><label class="solt-label">Description</label><input type="text" name="description" value="{{ $port->description }}" class="solt-input" placeholder="Area / Feeder label"></div>
        <div>
            <label class="solt-label">Zone</label>
            <select name="zone_id" class="solt-select">
                <option value="">— None —</option>
                @foreach($zones as $z)<option value="{{ $z->id }}" {{ $port->zone_id == $z->id ? 'selected' : '' }}>{{ $z->name }}</option>@endforeach
            </select>
        </div>
        <div><label class="solt-label">Default VLAN</label><input type="number" name="default_vlan" value="{{ $port->default_vlan }}" min="1" max="4094" class="solt-input" placeholder="4002"></div>
        <div>
            <label class="solt-label">PON Type</label>
            <select name="pon_type" class="solt-select">
                @foreach(['GPON', 'EPON', 'XGS-PON'] as $pt)<option value="{{ $pt }}" {{ ($port->pon_type ?? 'GPON') === $pt ? 'selected' : '' }}>{{ $pt }}</option>@endforeach
            </select>
        </div>
        <div><label class="solt-label">Min Rx Threshold</label><input type="number" step="0.5" name="min_rx_threshold" value="{{ $port->min_rx_threshold ?? -27 }}" class="solt-input"></div>
        <div>
            <label class="solt-label">Admin Status</label>
            <select name="admin_status" class="solt-select">
                <option value="enabled" {{ ($port->admin_status ?? 'enabled') === 'enabled' ? 'selected' : '' }}>Enabled</option>
                <option value="disabled" {{ ($port->admin_status ?? 'enabled') === 'disabled' ? 'selected' : '' }}>Disabled</option>
            </select>
        </div>
        <div style="grid-column:span 2;"><label style="font-size:12.5px;"><input type="checkbox" name="autofind_enabled" value="1" {{ ($port->autofind_enabled ?? true) ? 'checked' : '' }}> Auto-find unconfigured ONUs on this port</label></div>
        <button type="submit" class="solt-btn primary" style="justify-content:center;"><i class="fas fa-save"></i> Save Port</button>
    </form>

    <div class="solt-card-pad" style="display:flex;flex-direction:column;justify-content:space-between;gap:12px;">
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;font-family:monospace;font-size:12px;">
            <div><div class="solt-label">SFP Tx</div><strong>{{ $port->tx_power ?? 'N/A' }}</strong></div>
            <div><div class="solt-label">Temp</div><strong>{{ $port->temperature ?? 'N/A' }}</strong></div>
            <div><div class="solt-label">Voltage</div><strong>{{ $port->voltage ?? 'N/A' }}</strong></div>
            <div><div class="solt-label">Bias</div><strong>{{ $port->laser_bias_current ?? 'N/A' }}</strong></div>
        </div>
        <input type="text" id="portOntSearch" oninput="filterPortOnts()" class="solt-input" placeholder="Search serial number, MAC, or subscriber…">
    </div>
</div>

<!-- ONTs Table -->
<div class="solt-card">
    <div style="overflow-x:auto;">
        <table class="solt-table" id="portOntTable">
            <thead>
                <tr>
                    <th>ONT ID</th>
                    <th>Serial / Model</th>
                    <th>Subscriber</th>
                    <th>ODB / Port</th>
                    <th>VLAN / Profile</th>
                    <th>Optics (ONT Rx / OLT Rx)</th>
                    <th>Distance</th>
                    <th>State</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($onus as $onu)
                @php
                    $op = $onu->oper_status ?? ($onu->los_alarm ? 'los' : 'online');
                    $health = $onu->signalHealth();
                    $sigCol = $health === 'good' ? '#4ade80' : ($health === 'warning' ? '#fbbf24' : ($health === 'critical' ? '#f87171' : 'var(--text-secondary)'));
                @endphp
                <tr data-search="{{ strtolower($onu->serial_number . ' ' . ($onu->mac_address ?? '') . ' ' . ($onu->subscriber->full_name ?? '')) }}">
                    <td style="font-family:monospace;font-weight:800;">{{ $onu->ont_id }}</td>
                    <td>
                        <a href="{{ route('olts.onus.show', [$olt->id, $onu->id]) }}" style="font-family:monospace;font-weight:800;color:var(--accent-blue);text-decoration:none;">{{ $onu->serial_number }}</a>
                        <div style="font-size:11px;color:var(--text-secondary);">{{ $onu->onuType->name ?? $onu->onu_model ?? $onu->vendor }}</div>
                    </td>
                    <td>{{ $onu->subscriber->full_name ?? 'Unassigned' }}</td>
                    <td>{{ $onu->odb ? ($onu->odb->name . ($onu->odb_port ? ' #' . $onu->odb_port : '')) : '—' }}</td>
                    <td>
                        <span class="solt-pill p" style="font-family:monospace;">{{ $onu->vlan ?? '—' }}</span>
                        <span class="solt-pill b" style="font-family:monospace;">{{ $onu->download_profile ?: $onu->bandwidth_profile ?: '50M' }}</span>
                    </td>
                    <td style="font-family:monospace;font-size:12px;">
                        <div style="color:{{ $sigCol }};font-weight:700;">ONT: {{ $onu->rx_power ?: 'N/A' }}</div>
                        <div style="color:var(--text-secondary);">OLT: {{ $onu->olt_rx_power ?: 'N/A' }}</div>
                    </td>
                    <td style="font-family:monospace;">{{ $onu->distance ?: 'N/A' }}</td>
                    <td><span class="solt-pill {{ $op === 'online' ? 'g' : ($op === 'power_fail' ? 'y' : ($op === 'disabled' ? 'gray' : 'r')) }}">{{ strtoupper($op) }}</span></td>
                    <td style="text-align:right;">
                        <div style="display:flex;gap:4px;justify-content:flex-end;">
                            <a href="{{ route('olts.onus.show', [$olt->id, $onu->id]) }}" class="solt-btn bl" title="ONU Detail"><i class="fas fa-eye"></i></a>
                            <button type="button" class="solt-btn bl" title="Change VLAN" onclick="openPortVlanModal({{ $onu->id }}, '{{ $onu->vlan ?? 4002 }}')"><i class="fas fa-tag"></i></button>
                            <button type="button" class="solt-btn gn" title="Change Speed Profile" onclick="openPortProfileModal({{ $onu->id }}, '{{ $onu->download_profile ?: $onu->bandwidth_profile ?: '50M' }}')"><i class="fas fa-tachometer-alt"></i></button>
                            <form action="{{ route('olts.ports.reboot-ont', [$olt->id, $port->id, $onu->id]) }}" method="POST" style="display:inline;">@csrf<button class="solt-btn yl" title="Reboot ONT"><i class="fas fa-redo"></i></button></form>
                            <form action="{{ route('olts.ports.deauthorize-ont', [$olt->id, $port->id, $onu->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('De-authorize ONT?');">@csrf<button class="solt-btn rd" title="De-authorize"><i class="fas fa-unlink"></i></button></form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" style="text-align:center;padding:34px;color:var(--text-secondary);">No ONTs authorized on this PON port.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Port VLAN Modal -->
<div id="portVlanModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:380px;">
        <h3 style="margin:0 0 14px;">Change ONT VLAN</h3>
        <form id="portVlanForm" method="POST">@csrf
            <label class="solt-label">VLAN ID</label>
            <input type="number" name="vlan" id="portVlanInput" min="1" max="4094" class="solt-input" style="margin-bottom:14px;" required>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('portVlanModal').classList.remove('show')" class="solt-btn gr">Cancel</button>
                <button type="submit" class="solt-btn primary">Apply VLAN</button>
            </div>
        </form>
    </div>
</div>

<!-- Port Profile Modal -->
<div id="portProfileModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:380px;">
        <h3 style="margin:0 0 14px;">Change Speed Profile</h3>
        <form id="portProfileForm" method="POST">@csrf
            <label class="solt-label">Download / Upload Profile</label>
            <select name="download_profile" id="portProfileInput" class="solt-select" style="margin-bottom:14px;">
                @foreach($speedProfiles as $sp)<option value="{{ $sp->name }}">{{ $sp->name }} ({{ $sp->olt_profile_name }})</option>@endforeach
            </select>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('portProfileModal').classList.remove('show')" class="solt-btn gr">Cancel</button>
                <button type="submit" class="solt-btn primary">Apply Profile</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
function filterPortOnts() {
    var q = (document.getElementById('portOntSearch').value || '').toLowerCase();
    document.querySelectorAll('#portOntTable tbody tr[data-search]').forEach(r => {
        r.style.display = r.dataset.search.includes(q) ? '' : 'none';
    });
}
function openPortVlanModal(onuId, cur) {
    document.getElementById('portVlanForm').action = '{{ url("/olts/" . $olt->id . "/ports/" . $port->id . "/change-vlan") }}/' + onuId;
    document.getElementById('portVlanInput').value = cur;
    document.getElementById('portVlanModal').classList.add('show');
}
function openPortProfileModal(onuId, cur) {
    document.getElementById('portProfileForm').action = '{{ url("/olts/" . $olt->id . "/ports/" . $port->id . "/change-profile") }}/' + onuId;
    document.getElementById('portProfileInput').value = cur;
    document.getElementById('portProfileModal').classList.add('show');
}
</script>
@endsection
