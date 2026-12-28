@extends('layouts.app')

@section('title', 'Configured ONUs — SmartOLT')

@section('content')
@include('olts.partials.nav')

<div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:16px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:24px;font-weight:800;color:var(--text-primary);margin:0;">Configured ONUs Inventory</h1>
        <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Filter by operational state, optical signal health, zone, ODB splitter, VLAN, or speed profile</p>
    </div>
</div>

<!-- SmartOLT Quick Status & Optical Health Filter Strip -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
    @php
        $st = request('oper_status');
        $sig = request('signal');
    @endphp
    <a href="{{ route('olts.configured', request()->except('oper_status', 'signal', 'page')) }}" class="solt-btn {{ !$st && !$sig ? 'bl' : 'gr' }}">
        All ({{ $counters['all'] }})
    </a>
    <a href="{{ route('olts.configured', array_merge(request()->except('page', 'signal'), ['oper_status' => 'online'])) }}" class="solt-btn {{ $st === 'online' ? 'gn' : 'gr' }}">
        <span class="solt-dot g"></span> Online ({{ $counters['online'] }})
    </a>
    <a href="{{ route('olts.configured', array_merge(request()->except('page', 'signal'), ['oper_status' => 'los'])) }}" class="solt-btn {{ $st === 'los' ? 'rd' : 'gr' }}">
        <span class="solt-dot r"></span> LOS ({{ $counters['los'] }})
    </a>
    <a href="{{ route('olts.configured', array_merge(request()->except('page', 'signal'), ['oper_status' => 'power_fail'])) }}" class="solt-btn {{ $st === 'power_fail' ? 'yl' : 'gr' }}">
        <span class="solt-dot y"></span> Power Fail ({{ $counters['power_fail'] }})
    </a>
    <a href="{{ route('olts.configured', array_merge(request()->except('page', 'signal'), ['oper_status' => 'disabled'])) }}" class="solt-btn {{ $st === 'disabled' ? 'rd' : 'gr' }}">
        <i class="fas fa-ban"></i> Disabled ({{ $counters['disabled'] }})
    </a>

    <span style="width:1px;background:var(--border-color);margin:0 4px;"></span>

    <a href="{{ route('olts.configured', array_merge(request()->except('page', 'oper_status'), ['signal' => 'good'])) }}" class="solt-btn {{ $sig === 'good' ? 'gn' : 'gr' }}">
        Signal Good ({{ $counters['good'] }})
    </a>
    <a href="{{ route('olts.configured', array_merge(request()->except('page', 'oper_status'), ['signal' => 'warning'])) }}" class="solt-btn {{ $sig === 'warning' ? 'yl' : 'gr' }}">
        Warning ({{ $counters['warning'] }})
    </a>
    <a href="{{ route('olts.configured', array_merge(request()->except('page', 'oper_status'), ['signal' => 'critical'])) }}" class="solt-btn {{ $sig === 'critical' ? 'rd' : 'gr' }}">
        Critical ({{ $counters['critical'] }})
    </a>
</div>

<!-- Advanced SmartOLT Filters -->
<form method="GET" action="{{ route('olts.configured') }}" class="solt-card-pad" style="margin-bottom:16px;display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr 1fr auto;gap:10px;align-items:center;">
    @if(request('oper_status'))<input type="hidden" name="oper_status" value="{{ request('oper_status') }}">@endif
    @if(request('signal'))<input type="hidden" name="signal" value="{{ request('signal') }}">@endif
    <input type="text" name="q" value="{{ request('q') }}" class="solt-input" placeholder="Search SN, label, subscriber, PPPoE, MAC, port…">
    <select name="olt_id" class="solt-select">
        <option value="">All OLTs</option>
        @foreach($olts as $o)<option value="{{ $o->id }}" {{ request('olt_id') == $o->id ? 'selected' : '' }}>{{ $o->name }}</option>@endforeach
    </select>
    <select name="zone_id" class="solt-select">
        <option value="">All Zones</option>
        @foreach($zones as $z)<option value="{{ $z->id }}" {{ request('zone_id') == $z->id ? 'selected' : '' }}>{{ $z->name }}</option>@endforeach
    </select>
    <select name="odb_id" class="solt-select">
        <option value="">All ODBs</option>
        @foreach($odbs as $odb)<option value="{{ $odb->id }}" {{ request('odb_id') == $odb->id ? 'selected' : '' }}>{{ $odb->name }}</option>@endforeach
    </select>
    <select name="vlan" class="solt-select">
        <option value="">All VLANs</option>
        @foreach($vlans as $v)<option value="{{ $v->vlan_id }}" {{ request('vlan') == $v->vlan_id ? 'selected' : '' }}>VLAN {{ $v->vlan_id }}</option>@endforeach
    </select>
    <select name="profile" class="solt-select">
        <option value="">All Profiles</option>
        @foreach($speedProfiles as $sp)<option value="{{ $sp->name }}" {{ request('profile') == $sp->name ? 'selected' : '' }}>{{ $sp->name }}</option>@endforeach
    </select>
    <div style="display:flex;gap:6px;">
        <button type="submit" class="solt-btn primary"><i class="fas fa-search"></i></button>
        @if(request()->query())<a href="{{ route('olts.configured') }}" class="solt-btn gr">Clear</a>@endif
    </div>
</form>

<!-- Bulk Operations + Table -->
<form method="POST" action="{{ route('olts.configured.bulk') }}" id="bulkOnuForm">
    @csrf
    <div class="solt-card-pad" style="margin-bottom:12px;padding:10px 14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;justify-content:space-between;">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <span style="font-size:12px;font-weight:700;color:var(--text-secondary);">Bulk Selected (<span id="bulkCount">0</span>):</span>
            <select name="action" id="bulkActionSelect" class="solt-select" style="width:170px;" onchange="toggleBulkExtra(this.value)">
                <option value="reboot">Reboot ONUs</option>
                <option value="enable">Enable Admin State</option>
                <option value="disable">Disable Admin State</option>
                <option value="change_vlan">Change VLAN</option>
                <option value="change_profile">Change Speed Profile</option>
            </select>
            <input type="number" name="bulk_vlan" id="bulkVlanInp" class="solt-input" style="width:110px;display:none;" placeholder="VLAN ID" value="4002">
            <select name="bulk_profile" id="bulkProfSel" class="solt-select" style="width:130px;display:none;">
                @foreach($speedProfiles as $sp)<option value="{{ $sp->name }}">{{ $sp->name }}</option>@endforeach
            </select>
            <button type="submit" class="solt-btn bl" onclick="return document.querySelectorAll('.onu-chk:checked').length > 0 || (alert('Select at least one ONU.'), false);"><i class="fas fa-play"></i> Apply Bulk</button>
        </div>
        <div style="font-size:12px;color:var(--text-secondary);">Showing {{ $onus->firstItem() ?? 0 }}–{{ $onus->lastItem() ?? 0 }} of {{ $onus->total() }}</div>
    </div>

    <div class="solt-card">
        <div style="overflow-x:auto;">
            <table class="solt-table">
                <thead>
                    <tr>
                        <th style="width:30px;"><input type="checkbox" onclick="document.querySelectorAll('.onu-chk').forEach(c=>{c.checked=this.checked;});updateBulkCount();"></th>
                        <th>Status</th>
                        <th>Serial / Name / Model</th>
                        <th>Subscriber</th>
                        <th>OLT / PON : ONT</th>
                        <th>Zone / ODB</th>
                        <th>Rx / OLT-Rx</th>
                        <th>VLAN / Mode</th>
                        <th>Speed</th>
                        <th style="text-align:right;">Manage</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($onus as $onu)
                    @php
                        $health = $onu->signalHealth();
                        $sigCol = $health === 'good' ? '#4ade80' : ($health === 'warning' ? '#fbbf24' : ($health === 'critical' ? '#f87171' : 'var(--text-secondary)'));
                        $op = $onu->oper_status ?? ($onu->los_alarm ? 'los' : 'online');
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="onu-chk" name="onu_ids[]" value="{{ $onu->id }}" onchange="updateBulkCount()"></td>
                        <td>
                            @if($op === 'online')
                                <span class="solt-pill g"><span class="solt-dot g"></span>Online</span>
                            @elseif($op === 'power_fail')
                                <span class="solt-pill y"><i class="fas fa-plug"></i> Power Fail</span>
                            @elseif($op === 'disabled')
                                <span class="solt-pill gray"><i class="fas fa-ban"></i> Disabled</span>
                            @else
                                <span class="solt-pill r"><i class="fas fa-exclamation-triangle"></i> LOS</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('olts.onus.show', [$onu->olt_id, $onu->id]) }}" style="font-family:monospace;font-weight:800;color:var(--accent-blue);text-decoration:none;">{{ $onu->serial_number }}</a>
                            <div style="font-size:11.5px;color:var(--text-primary);margin-top:2px;">{{ $onu->name ?: ($onu->onu_model ?: ($onu->vendor . ' ONT')) }}</div>
                        </td>
                        <td>
                            @if($onu->subscriber)
                                <a href="{{ route('subscribers.view', $onu->subscriber_id) }}" style="color:var(--text-primary);font-weight:600;text-decoration:none;">{{ $onu->subscriber->full_name }}</a>
                                <div style="font-size:11px;color:var(--text-secondary);font-family:monospace;">{{ $onu->subscriber->pppoe_username ?: $onu->subscriber->phone }}</div>
                            @else
                                @if($onu->removal_pending)
                                    <span class="solt-pill r" title="{{ $onu->removal_reason }}"><i class="fas fa-user-times"></i> Removal pending</span>
                                    <div style="font-size:11px;color:var(--text-secondary);">{{ $onu->removed_subscriber_name }}</div>
                                @else
                                    <span style="color:var(--text-secondary);font-style:italic;font-size:12px;">Unassigned</span>
                                    <button type="button" class="solt-btn gr" style="padding:2px 8px;font-size:11px;margin-left:4px;" onclick="openLinkModal({{ $onu->olt_id }}, {{ $onu->id }}, '{{ $onu->serial_number }}')"><i class="fas fa-link"></i> Link</button>
                                @endif
                            @endif
                        </td>
                        <td>
                            <div style="font-size:12px;font-weight:700;">{{ $onu->olt->name ?? 'OLT' }}</div>
                            <div style="font-family:monospace;font-size:11.5px;color:var(--text-secondary);">{{ $onu->pon_port }} : #{{ $onu->ont_id ?? '—' }}</div>
                        </td>
                        <td>
                            <div style="font-size:12px;">{{ $onu->zone->name ?? '—' }}</div>
                            @if($onu->odb)
                                <div style="font-size:11px;color:var(--accent-purple);">{{ $onu->odb->name }}{{ $onu->odb_port ? ' (P' . $onu->odb_port . ')' : '' }}</div>
                            @endif
                        </td>
                        <td style="font-family:monospace;font-size:12px;">
                            <div style="color:{{ $sigCol }};font-weight:700;">{{ $onu->rx_power ?: ($onu->signal_strength ?: 'N/A') }}</div>
                            @if($onu->olt_rx_power && $onu->olt_rx_power !== 'N/A')
                                <div style="font-size:11px;color:var(--text-secondary);">OLT: {{ $onu->olt_rx_power }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="solt-pill p" style="font-family:monospace;">{{ $onu->vlan ?: '—' }}</span>
                            <div style="font-size:11px;color:var(--text-secondary);margin-top:2px;">{{ $onu->connection_mode }} / {{ strtoupper($onu->wan_mode ?? 'pppoe') }}</div>
                        </td>
                        <td>
                            <span class="solt-pill b" style="font-family:monospace;">{{ $onu->download_profile ?: ($onu->bandwidth_profile ?: '50M') }}</span>
                        </td>
                        <td style="text-align:right;">
                            <a href="{{ route('olts.onus.show', [$onu->olt_id, $onu->id]) }}" class="solt-btn bl"><i class="fas fa-sliders-h"></i> View / Config</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="10" style="padding:40px;text-align:center;color:var(--text-secondary);">No configured ONUs match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>

@if($onus->hasPages())
    <div style="margin-top:14px;">{{ $onus->links() }}</div>
@endif

<div id="linkModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:440px;">
        <h3 style="margin:0 0 6px;">Link ONU to subscriber</h3>
        <p id="linkModalSn" style="font-family:monospace;color:var(--accent-blue);margin:0 0 10px;font-size:13px;"></p>
        <p style="font-size:12px;color:var(--text-secondary);margin:0 0 12px;">If this subscriber is later deleted, this ONT is removed from the OLT (after a safety check).</p>
        <form id="linkForm" method="POST">
            @csrf
            <select name="subscriber_id" class="solt-select" required style="margin-bottom:14px;">
                <option value="">— Select subscriber —</option>
                @foreach($subscribers as $sub)
                    <option value="{{ $sub->id }}">{{ $sub->full_name }}{{ $sub->pppoe_username ? ' (' . $sub->pppoe_username . ')' : '' }}{{ $sub->phone ? ' • ' . $sub->phone : '' }}</option>
                @endforeach
            </select>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" class="solt-btn gr" onclick="document.getElementById('linkModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="solt-btn primary">Link</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
function openLinkModal(oltId, onuId, sn) {
    document.getElementById('linkForm').action = '{{ url('/olts') }}/' + oltId + '/onus/' + onuId + '/link';
    document.getElementById('linkModalSn').textContent = sn;
    document.getElementById('linkModal').classList.add('show');
}
function updateBulkCount() {
    document.getElementById('bulkCount').textContent = document.querySelectorAll('.onu-chk:checked').length;
}
function toggleBulkExtra(val) {
    document.getElementById('bulkVlanInp').style.display = val === 'change_vlan' ? 'inline-block' : 'none';
    document.getElementById('bulkProfSel').style.display = val === 'change_profile' ? 'inline-block' : 'none';
}
</script>
@endsection
