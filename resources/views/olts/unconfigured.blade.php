@extends('layouts.app')

@section('title', 'Unconfigured ONUs — SmartOLT')

@section('olt_header_actions')
    @foreach($olts as $oltItem)
        <form action="{{ route('olts.sync', $oltItem->id) }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit" class="solt-btn bl"><i class="fas fa-sync-alt"></i> Rescan {{ $oltItem->name }}</button>
        </form>
    @endforeach
@endsection

@section('content')
@include('olts.partials.nav')

<div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:18px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:24px;font-weight:800;color:var(--text-primary);margin:0;">Unconfigured / New ONUs</h1>
        <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Plug-and-play ONTs discovered on PON ports awaiting authorization and provisioning</p>
    </div>
    <span class="solt-pill {{ $unconfiguredOnus->count() > 0 ? 'y' : 'g' }}" style="font-size:12px;padding:6px 12px;">
        {{ $unconfiguredOnus->count() }} Pending Discovery
    </span>
</div>

<!-- Filters -->
<form method="GET" action="{{ route('olts.unconfigured') }}" class="solt-card-pad" style="margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
    <input type="text" name="q" value="{{ request('q') }}" class="solt-input" style="flex:1;min-width:220px;" placeholder="Search serial number, PON port, or vendor…">
    <select name="olt_id" class="solt-select" style="width:200px;">
        <option value="">All OLTs</option>
        @foreach($olts as $o)
            <option value="{{ $o->id }}" {{ request('olt_id') == $o->id ? 'selected' : '' }}>{{ $o->name }} ({{ $o->vendor }})</option>
        @endforeach
    </select>
    <input type="text" name="pon_port" value="{{ request('pon_port') }}" class="solt-input" style="width:160px;" placeholder="PON Port filter…">
    <button type="submit" class="solt-btn primary"><i class="fas fa-filter"></i> Filter</button>
    @if(request()->hasAny(['q', 'olt_id', 'pon_port']))
        <a href="{{ route('olts.unconfigured') }}" class="solt-btn gr">Reset</a>
    @endif
</form>

<div class="solt-card">
    <div style="overflow-x:auto;">
        <table class="solt-table">
            <thead>
                <tr>
                    <th>OLT</th>
                    <th>Board / PON Port</th>
                    <th>PON Type</th>
                    <th>Serial Number</th>
                    <th>Detected Model / Vendor</th>
                    <th>Rx Signal</th>
                    <th>Matched Subscriber</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($unconfiguredOnus as $onu)
                @php
                    $matchingAcs = $acsDevices->firstWhere('serial_number', $onu->serial_number);
                    $matchedSub = $onu->subscriber ?: ($matchingAcs?->subscriber);
                    $matchedSubId = $matchedSub?->id ?? $onu->subscriber_id ?? ($matchingAcs?->subscriber_id);
                    $matchedName = $onu->name ?: ($matchedSub?->full_name ?? '');
                @endphp
                <tr>
                    <td>
                        @if($onu->olt)
                            <a href="{{ route('olts.show', $onu->olt_id) }}" style="color:var(--accent-blue);font-weight:700;text-decoration:none;">{{ $onu->olt->name }}</a>
                        @else
                            <span style="color:var(--text-secondary);">—</span>
                        @endif
                    </td>
                    <td><span style="font-family:monospace;font-weight:700;color:var(--text-primary);">{{ $onu->pon_port }}</span></td>
                    <td><span class="solt-pill p">{{ $onu->pon_type ?? 'GPON' }}</span></td>
                    <td>
                        <div style="font-family:monospace;font-weight:700;color:var(--text-primary);">{{ $onu->serial_number }}</div>
                        <div style="font-size:11px;color:var(--text-secondary);font-family:monospace;">MAC: {{ $onu->mac_address ?? 'N/A' }}</div>
                    </td>
                    <td>
                        <div style="font-weight:600;">{{ $onu->onuType->name ?? $onu->onu_model ?? ($onu->vendor . ' ONT') }}</div>
                        <div style="font-size:11px;color:var(--text-secondary);">{{ $onu->vendor }}</div>
                    </td>
                    <td><span style="font-family:monospace;color:var(--accent-amber);">{{ $onu->signal_strength ?? 'N/A' }}</span></td>
                    <td>
                        @if($matchedSub)
                            <a href="{{ route('subscribers.view', $matchedSub->id) }}" class="solt-pill g" style="text-decoration:none;"><i class="fas fa-link"></i> {{ $matchedSub->full_name }}</a>
                        @elseif($matchingAcs)
                            <span class="solt-pill b"><i class="fas fa-satellite-dish"></i> Found in ACS</span>
                        @else
                            <span style="color:var(--text-secondary);font-size:12px;">—</span>
                        @endif
                    </td>
                    <td style="text-align:right;">
                        <button type="button"
                            class="solt-btn gn"
                            data-olt-id="{{ $onu->olt_id }}"
                            data-olt-name="{{ $onu->olt->name ?? 'OLT' }}"
                            data-onu-id="{{ $onu->id }}"
                            data-pon-port="{{ $onu->pon_port }}"
                            data-serial="{{ $onu->serial_number }}"
                            data-sub-id="{{ $matchedSubId }}"
                            data-name="{{ $matchedName }}"
                            data-type-id="{{ $onu->onu_type_id }}"
                            onclick="openSmartAuthWizard(this)">
                            <i class="fas fa-magic"></i> Authorize
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="padding:48px;text-align:center;color:var(--text-secondary);">
                        <i class="fas fa-check-circle" style="font-size:34px;color:var(--accent-green);margin-bottom:10px;display:block;"></i>
                        <div style="font-weight:700;color:var(--text-primary);margin-bottom:4px;">No Unconfigured ONUs Found</div>
                        <div style="font-size:12.5px;">All discovered ONTs are already authorized, or click <strong>Rescan</strong> above to query OLTs for newly connected devices.</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('olts.partials.auth-wizard')
@endsection
