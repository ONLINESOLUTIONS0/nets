@extends('layouts.app')

@section('title', $primary->name . ' — FAT Splitters')

@section('content')
@include('olts.partials.nav')

@php
    $allRatios = \App\Services\AirtelFibreArchitecture::splitRatios();
    $recFat = \App\Services\AirtelFibreArchitecture::recommendedFatType($primary->splitter_type);
    $fatsByLeg = $fats->whereNotNull('parent_port')->keyBy('parent_port');
    $usedLegs = $fatsByLeg->keys()->map(fn ($v) => (int) $v)->values()->all();

    $sumTotal = 0; $sumUsed = 0; $sumRes = 0; $sumFaulty = 0; $sumFree = 0;
    foreach ($fats as $__f) {
        $__fs = $__f->feasibilitySummary();
        $sumTotal += (int) $__f->total_ports;
        $sumUsed += $__fs['used'];
        $sumRes += $__fs['reserved'];
        $sumFaulty += $__fs['faulty'];
        $sumFree += $__fs['free'];
    }
    $openLegsCount = max(0, (int) $primary->total_ports - $fatsByLeg->count());
@endphp

<!-- Clean Breadcrumb & Switcher Bar -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:12px;">
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
        <a href="{{ route('olts.odbs', ['olt_id' => $primary->olt_id, 'pon_port_id' => $primary->pon_port_id]) }}" class="solt-btn gr" style="padding:7px 13px;">
            <i class="fas fa-arrow-left"></i> Back to Primary Splitters
        </a>
        <div>
            <div style="font-size:12px;color:var(--text-secondary);">
                {{ $primary->olt->name ?? 'OLT' }} &rsaquo; PON {{ $primary->ponPort->port_number ?? '—' }} ({{ $primary->ponPort->name ?? 'Unlinked' }}){{ optional($primary->ponPort)->description ? ' — ' . $primary->ponPort->description : '' }}
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <h1 style="font-size:22px;font-weight:800;color:var(--text-primary);margin:0;">{{ $primary->name }}</h1>
                <span class="solt-pill p">{{ $primary->splitter_type }} Primary ({{ $primary->total_ports }} legs)</span>
            </div>
        </div>
    </div>

    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        @if($siblingPrimaries->count() > 1)
            <select class="solt-select" style="width:auto;min-width:210px;padding:7px 11px;" onchange="if(this.value)window.location.href=this.value;" title="Jump to another Primary Splitter">
                @foreach($siblingPrimaries as $sp)
                    <option value="{{ route('olts.odbs.primary', $sp->id) }}" {{ $sp->id === $primary->id ? 'selected' : '' }}>
                        PON {{ $sp->ponPort->port_number ?? '?' }} • {{ $sp->name }} ({{ $sp->splitter_type }})
                    </option>
                @endforeach
            </select>
        @endif
        @if($openLegsCount > 0)
            <button type="button" class="solt-btn primary" onclick="openAddFatModal()"><i class="fas fa-plus"></i> Add FAT Box</button>
        @endif
    </div>
</div>

<!-- Compact Summary Strip (4 Metrics for THIS Primary Only) -->
<div class="solt-kpi-grid" style="margin-bottom:18px;">
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">FATs Connected</div>
        <div class="solt-kpi-val" style="color:var(--accent-purple);">{{ $fats->count() }} <span style="font-size:13px;color:var(--text-secondary);font-weight:600;">/ {{ $primary->total_ports }} legs</span></div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">Customers Connected</div>
        <div class="solt-kpi-val" style="color:var(--accent-blue);">{{ $sumUsed }} <span style="font-size:13px;color:var(--text-secondary);font-weight:600;">/ {{ $sumTotal }} ports</span></div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">Free Drop Ports</div>
        <div class="solt-kpi-val" style="color:var(--accent-green);">{{ $sumFree }} <span style="font-size:13px;color:var(--text-secondary);font-weight:600;">/ {{ $sumTotal }}</span></div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">OLT PON &bull; Status</div>
        <div class="solt-kpi-val" style="font-size:15px;">PON {{ $primary->ponPort->port_number ?? '—' }} <span style="font-size:12px;color:var(--accent-amber);">• {{ $sumRes }}R</span> <span style="font-size:12px;color:var(--accent-red);">• {{ $sumFaulty }}F</span></div>
    </div>
</div>

<!-- Clean Primary Legs Selector Bar -->
<div class="solt-card-pad" style="margin-bottom:18px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
        <span style="font-size:13px;font-weight:700;color:var(--text-primary);">Primary Output Legs (1–{{ $primary->total_ports }})</span>
        <span style="font-size:12px;color:var(--text-secondary);">Click a <strong>FAT Number</strong> to view its connected port numbers &amp; customers, or use <strong>Edit</strong> to change its splitter (`1:4`, `1:8`, `1:16`) or port numbers.</span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(195px,1fr));gap:9px;">
        @for($leg = 1; $leg <= $primary->total_ports; $leg++)
            @php
                $child = $fatsByLeg->get($leg);
                $legColors = ['1:4' => '#4ade80', '1:8' => '#38bdf8', '1:16' => '#c084fc', '1:32' => '#fbbf24'];
            @endphp
            @if($child)
                @php
                    $cf = $child->feasibilitySummary();
                    $lc = $legColors[$child->splitter_type] ?? '#38bdf8';
                    $cLabels = $child->port_labels ?: new \stdClass;
                    $cUsed = $child->onus->where('removal_pending', false)->keyBy(fn ($o) => (int) $o->odb_port)->map(fn ($o) => $o->subscriber?->full_name ?: ($o->name ?: $o->serial_number));
                @endphp
                <div style="padding:9px 10px;border-radius:9px;border:1px solid rgba(56,189,248,.38);background:rgba(56,189,248,.06);font-size:12px;display:flex;flex-direction:column;gap:5px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                        <span style="font-family:monospace;font-size:11px;font-weight:800;color:{{ $lc }};">Leg #{{ $leg }} &bull; {{ $child->splitter_type }}</span>
                        <div style="display:flex;gap:4px;">
                            <button type="button" title="Edit FAT &amp; Splitter ({{ $child->fat_name ?: $child->name }})"
                                data-id="{{ $child->id }}" data-name="{{ $child->name }}" data-role="fat" data-type="{{ $child->splitter_type }}" data-total="{{ $child->total_ports }}"
                                data-parent="{{ $child->parent_id }}" data-parent-port="{{ $child->parent_port }}" data-fat-name="{{ $child->fat_name }}"
                                data-fat-location="{{ $child->fat_location }}" data-cable="{{ $child->feeder_cable }}" data-status="{{ $child->install_status }}"
                                data-labels="{{ json_encode($cLabels) }}" data-meta="{{ json_encode($child->port_meta ?: new \stdClass) }}" data-used="{{ json_encode($cUsed) }}"
                                onclick="openEditOdbModal(this)"
                                style="background:var(--surface-subtle);border:1px solid var(--border-color);border-radius:5px;color:var(--accent-amber);font-size:10px;padding:2px 6px;cursor:pointer;"><i class="fas fa-pen"></i></button>
                            <button type="button" title="Edit Port Numbers"
                                data-id="{{ $child->id }}" data-name="{{ $child->name }}" data-total="{{ $child->total_ports }}" data-role="fat"
                                data-labels="{{ json_encode($cLabels) }}" data-meta="{{ json_encode($child->port_meta ?: new \stdClass) }}"
                                data-used="{{ json_encode($cUsed) }}" data-children="{}"
                                onclick="openOdbPortsFromBtn(this)"
                                style="background:var(--surface-subtle);border:1px solid var(--border-color);border-radius:5px;color:var(--accent-blue);font-size:10px;padding:2px 6px;cursor:pointer;"><i class="fas fa-tags"></i></button>
                        </div>
                    </div>
                    <button type="button" onclick="openFatPortsPanel({{ $child->id }})" style="background:none;border:none;padding:0;margin:0;text-align:left;cursor:pointer;color:var(--text-primary);font-weight:800;font-size:13.5px;display:flex;align-items:center;justify-content:space-between;gap:4px;">
                        <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--text-primary);">{{ $child->fat_name ?: $child->name }}</span>
                        <span style="font-size:10.5px;color:var(--accent-blue);white-space:nowrap;">Ports &rarr;</span>
                    </button>
                    <div style="font-size:11px;color:var(--text-secondary);">{{ $cf['used'] }} connected &bull; {{ $cf['free'] }} free / {{ $child->total_ports }}</div>
                </div>
            @else
                <button type="button" onclick="openAddFatModal({{ $leg }})" style="text-align:left;cursor:pointer;padding:9px 10px;border-radius:9px;border:1px dashed var(--border-color);background:transparent;color:var(--text-secondary);font-size:12px;" onmouseover="this.style.borderColor='#4ade80';" onmouseout="this.style.borderColor='var(--border-color)';">
                    <div style="font-family:monospace;font-size:11px;color:var(--accent-purple);font-weight:700;">Leg #{{ $leg }} &bull; Open</div>
                    <div style="font-weight:700;margin-top:2px;">+ Add FAT Splitter</div>
                    <div style="font-size:10.5px;opacity:.8;">1:4, 1:8, 1:16, Custom</div>
                </button>
            @endif
        @endfor
    </div>
</div>

<!-- Filter Bar for THIS Primary's FATs -->
@if($fats->isNotEmpty())
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
    <div>
        <h2 style="margin:0;font-size:17px;font-weight:800;color:var(--text-primary);">FAT Boxes inside {{ $primary->name }} ({{ $fats->count() }})</h2>
        <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">Click any <strong>FAT Number</strong> below to open its drop ports &amp; assigned customers.</div>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <button type="button" class="solt-btn gr" style="padding:7px 11px;font-size:12px;" onclick="toggleAllFatPorts()"><i class="fas fa-layer-group"></i> <span id="fatExpandAllLbl">Expand All</span></button>
        <input type="text" id="fatSearch" oninput="filterFats()" class="solt-input" style="width:240px;padding:7px 11px;" placeholder="Search FAT, customer, port…">
    </div>
</div>
@endif

<!-- Clean Cards: ONLY This Primary's FAT Boxes (Collapsed Ports Until FAT Clicked) -->
<div style="display:flex;flex-direction:column;gap:12px;" id="fatsContainer">
@forelse($fats as $odb)
    @php
        $usedByPort = $odb->onus->where('removal_pending', false)->keyBy(fn ($o) => (int) $o->odb_port);
        $labelsMap = $odb->port_labels ?: new \stdClass;
        $usedMap = $usedByPort->map(fn ($o) => $o->subscriber->full_name ?? $o->name ?? $o->serial_number);
        $namedCount = collect($odb->port_labels ?? [])->filter(fn ($v) => trim((string) $v) !== '')->count();
        $feas = $odb->feasibilitySummary();
        $budget = $odb->opticalBudget();
        $searchCustomer = $usedByPort->map(fn ($o) => ($o->subscriber?->full_name ?? $o->name ?? '') . ' ' . $o->serial_number)->implode(' ');
        $searchPorts = collect(range(1, (int) $odb->total_ports))->map(fn ($pn) => $odb->portCode($pn))->implode(' ');
    @endphp
    <div class="solt-card-pad fat-card" id="fat-card-{{ $odb->id }}" data-search="{{ strtolower($odb->name . ' ' . $odb->fat_name . ' ' . $odb->splitter_type . ' ' . $odb->fat_location . ' leg ' . $odb->parent_port . ' ' . $searchCustomer . ' ' . $searchPorts) }}" style="padding:14px 16px;{{ $budget['high_loss'] ? 'border-color:rgba(239,68,68,.45);' : '' }}">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    @if($odb->parent_port)<span class="solt-pill p" style="font-family:monospace;">Leg #{{ $odb->parent_port }}</span>@endif
                    <button type="button" onclick="toggleFatPorts({{ $odb->id }})" style="background:none;border:none;padding:0;margin:0;cursor:pointer;display:inline-flex;align-items:center;gap:7px;color:var(--text-primary);font-size:17px;font-weight:800;">
                        <span>{{ $odb->fat_name ?: $odb->name }}</span>
                        <span id="fat-chev-{{ $odb->id }}" style="font-size:12px;color:var(--accent-blue);font-family:monospace;">&#9656; Show {{ $odb->total_ports }} Ports</span>
                    </button>
                    @if($odb->fat_name && $odb->fat_name !== $odb->name)<span style="font-family:monospace;font-size:12px;color:var(--text-secondary);">({{ $odb->name }})</span>@endif
                    <span class="solt-pill b">{{ $odb->splitter_type }} Splitter ({{ $odb->total_ports }} ports)</span>
                    @if($feas['used'] > 0)<span class="solt-pill p">{{ $feas['used'] }} Connected</span>@endif
                    <span class="solt-pill {{ $feas['free'] > 0 ? 'g' : 'r' }}">{{ $feas['free'] }} Free / {{ $odb->total_ports }}</span>
                    @if($feas['reserved'] > 0)<span class="solt-pill y">{{ $feas['reserved'] }} Reserved</span>@endif
                    @if($feas['faulty'] > 0)<span class="solt-pill r">{{ $feas['faulty'] }} Faulty</span>@endif
                    <span class="solt-pill {{ $odb->install_status === 'installed' ? 'g' : 'y' }}">{{ $odb->install_status === 'installed' ? 'Installed' : 'Planned' }}</span>
                </div>
                <div style="font-size:12px;color:var(--text-secondary);margin-top:5px;display:flex;gap:12px;flex-wrap:wrap;">
                    <span><i class="fas fa-map-marker-alt" style="color:var(--accent-red);"></i> {{ $odb->fat_location ?: 'Location not set' }}</span>
                    @if($odb->latitude && $odb->longitude)
                        <a href="https://maps.google.com/?q={{ $odb->latitude }},{{ $odb->longitude }}" target="_blank" style="color:var(--accent-blue);font-family:monospace;text-decoration:none;">
                            <i class="fas fa-location-crosshairs"></i> {{ number_format((float) $odb->latitude, 6) }}, {{ number_format((float) $odb->longitude, 6) }}{{ $odb->gps_accuracy_m ? ' (±' . number_format((float) $odb->gps_accuracy_m, 1) . 'm)' : '' }}
                        </a>
                    @endif
                    @if($odb->feeder_cable)<span><i class="fas fa-ethernet" style="color:var(--accent-blue);"></i> {{ $odb->feeder_cable }}</span>@endif
                    <span style="font-family:monospace;">{{ $budget['grade_label'] }} &bull; Est {{ $budget['expected_rx_dbm'] }} dBm{{ $budget['actual_avg_rx_dbm'] !== null ? ' • Avg ' . $budget['actual_avg_rx_dbm'] . ' dBm' : '' }}</span>
                </div>
            </div>

            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                <button type="button" class="solt-btn bl" style="padding:6px 10px;" onclick="toggleFatPorts({{ $odb->id }})">
                    <i class="fas fa-sitemap"></i> Ports ({{ $odb->total_ports }})
                </button>
                <button type="button" class="solt-btn gr" style="padding:6px 10px;"
                    data-id="{{ $odb->id }}" data-name="{{ $odb->name }}" data-role="fat" data-type="{{ $odb->splitter_type }}" data-total="{{ $odb->total_ports }}"
                    data-parent="{{ $odb->parent_id }}" data-parent-port="{{ $odb->parent_port }}" data-fat-name="{{ $odb->fat_name }}"
                    data-fat-location="{{ $odb->fat_location }}" data-cable="{{ $odb->feeder_cable }}" data-status="{{ $odb->install_status }}"
                    data-labels="{{ json_encode($labelsMap) }}" data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}" data-used="{{ json_encode($usedMap) }}"
                    onclick="openEditOdbModal(this)"><i class="fas fa-pen"></i> Edit FAT</button>
                <button type="button" class="solt-btn gr" style="padding:6px 10px;"
                    data-id="{{ $odb->id }}" data-name="{{ $odb->name }}" data-total="{{ $odb->total_ports }}" data-role="fat"
                    data-labels="{{ json_encode($labelsMap) }}" data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}"
                    data-used="{{ json_encode($usedMap) }}" data-children="{}"
                    onclick="openOdbPortsFromBtn(this)"><i class="fas fa-tags"></i> Edit Ports ({{ $odb->total_ports }})</button>
                <form action="{{ route('olts.odbs.destroy', $odb->id) }}" method="POST" onsubmit="return confirm('Delete FAT box {{ $odb->fat_name ?: $odb->name }}?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="solt-btn rd" style="padding:6px 9px;" title="Delete FAT"><i class="fas fa-trash"></i></button>
                </form>
            </div>
        </div>

        <!-- Collapsible Drop Port Grid (Revealed when FAT Number is clicked) -->
        <div id="fat-ports-{{ $odb->id }}" class="fat-ports-panel" style="display:none;margin-top:12px;padding-top:12px;border-top:1px solid var(--border-color);">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                <button type="button" class="solt-btn bl fp-btn-{{ $odb->id }}" onclick="filterFatPortStatus({{ $odb->id }}, 'all', this)" style="padding:4px 10px;font-size:11.5px;">All ({{ $odb->total_ports }})</button>
                <button type="button" class="solt-btn gr fp-btn-{{ $odb->id }}" onclick="filterFatPortStatus({{ $odb->id }}, 'free', this)" style="padding:4px 10px;font-size:11.5px;color:var(--accent-green);">Free ({{ $feas['free'] }})</button>
                <button type="button" class="solt-btn gr fp-btn-{{ $odb->id }}" onclick="filterFatPortStatus({{ $odb->id }}, 'used', this)" style="padding:4px 10px;font-size:11.5px;color:var(--accent-purple);">Used ({{ $feas['used'] }})</button>
            </div>
            <span style="font-size:11px;color:var(--text-secondary);">Ports sync automatically when Field App assigns a customer</span>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:10px;">
            @for($p = 1; $p <= $odb->total_ports; $p++)
                @php
                    $occ = $usedByPort->get($p);
                    $pState = $odb->portState($p);
                    $pNote = $odb->portNote($p);
                    $pCode = $odb->portCode($p);
                    $custName = $occ ? ($occ->subscriber?->full_name ?: ($occ->name ?: 'Customer Assigned')) : null;
                @endphp
                @if($occ)
                    @php $isLos = in_array($occ->oper_status, ['los', 'power_fail'], true); @endphp
                    <div class="fat-port-tile" data-port-status="used" style="position:relative;padding:9px 10px;border-radius:8px;background:{{ $isLos ? 'rgba(239,68,68,.1)' : 'rgba(34,197,94,.09)' }};border:1px solid {{ $isLos ? 'rgba(239,68,68,.42)' : 'rgba(34,197,94,.32)' }};font-size:11.5px;">
                        <button type="button" title="Edit {{ $pCode }}"
                            data-id="{{ $odb->id }}" data-name="{{ $odb->name }}" data-total="{{ $odb->total_ports }}" data-role="fat"
                            data-labels="{{ json_encode($labelsMap) }}" data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}"
                            data-used="{{ json_encode($usedMap) }}" data-children="{}"
                            onclick="openOdbPortsFromBtn(this, {{ $p }})"
                            style="position:absolute;top:6px;right:6px;background:var(--surface-subtle);border:1px solid var(--border-color);border-radius:4px;color:var(--accent-blue);font-size:10px;padding:2px 5px;cursor:pointer;"><i class="fas fa-pen"></i></button>
                        <a href="{{ route('olts.onus.show', [$occ->olt_id, $occ->id]) }}" style="display:block;text-decoration:none;color:inherit;padding-right:24px;">
                            <div style="display:flex;align-items:center;gap:5px;">
                                <span style="font-family:monospace;font-weight:800;font-size:12px;color:{{ $isLos ? 'var(--accent-red)' : 'var(--accent-green)' }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $pCode }}</span>
                                <span style="font-family:monospace;font-size:9.5px;padding:1px 4px;border-radius:4px;background:var(--surface-subtle);border:1px solid var(--border-color);color:var(--text-secondary);">P{{ $p }}</span>
                                <span style="font-size:9.5px;font-weight:800;padding:1px 5px;border-radius:4px;background:{{ $isLos ? 'rgba(239,68,68,.18)' : 'rgba(79,70,229,.14)' }};color:{{ $isLos ? 'var(--accent-red)' : 'var(--accent-blue)' }};">USED</span>
                            </div>
                            <div style="font-weight:700;color:var(--text-primary);font-size:12px;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                <i class="fas fa-user" style="font-size:10px;color:{{ $isLos ? 'var(--accent-red)' : 'var(--accent-green)' }};margin-right:3px;"></i>{{ $custName }}
                            </div>
                            <div style="font-family:monospace;font-size:10.5px;color:var(--text-secondary);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                {{ $occ->serial_number }} &bull; {{ $occ->rx_power ?: strtoupper($occ->oper_status) }}
                            </div>
                            <div style="font-family:monospace;font-size:9.5px;color:var(--accent-blue);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                {{ $occ->pon_port }}@if($occ->ont_id) : ONT #{{ $occ->ont_id }}@endif
                            </div>
                        </a>
                    </div>
                @else
                    @php
                        $bCol = $pState === 'faulty' ? 'rgba(239,68,68,.5)' : ($pState === 'reserved' ? 'rgba(251,191,36,.5)' : 'var(--border-color)');
                        $bgCol = $pState === 'faulty' ? 'rgba(239,68,68,.07)' : ($pState === 'reserved' ? 'rgba(251,191,36,.06)' : 'transparent');
                    @endphp
                    <button type="button" class="fat-port-tile" data-port-status="{{ $pState === 'free' ? 'free' : $pState }}"
                        data-id="{{ $odb->id }}" data-name="{{ $odb->name }}" data-total="{{ $odb->total_ports }}" data-role="fat"
                        data-labels="{{ json_encode($labelsMap) }}" data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}"
                        data-used="{{ json_encode($usedMap) }}" data-children="{}"
                        onclick="openOdbPortsFromBtn(this, {{ $p }})"
                        style="text-align:left;width:100%;cursor:pointer;background:{{ $bgCol }};padding:9px 10px;border-radius:8px;border:1px {{ $pState === 'free' ? 'dashed' : 'solid' }} {{ $bCol }};color:var(--text-secondary);font-size:11.5px;"
                        onmouseover="this.style.borderColor='#38bdf8';"
                        onmouseout="this.style.borderColor='{{ $bCol }}';">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:5px;">
                            <span style="font-family:monospace;font-weight:700;font-size:12px;color:{{ $pState === 'faulty' ? '#f87171' : ($pState === 'reserved' ? '#fbbf24' : 'var(--text-primary)') }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $pCode }}</span>
                            <div style="display:flex;align-items:center;gap:4px;flex-shrink:0;">
                                <span style="font-family:monospace;font-size:9.5px;padding:1px 4px;border-radius:4px;background:rgba(255,255,255,.06);color:var(--text-secondary);">P{{ $p }}</span>
                                @if($pState === 'free')<span style="font-size:9.5px;font-weight:800;padding:1px 5px;border-radius:4px;background:rgba(34,197,94,.16);color:var(--accent-green);">FREE</span>@endif
                            </div>
                        </div>
                        <div style="font-size:11px;margin-top:3px;opacity:.85;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            @if($pState === 'faulty') <span style="color:var(--accent-red);font-weight:600;">FAULTY</span>{{ $pNote ? ' • ' . $pNote : '' }}
                            @elseif($pState === 'reserved') <span style="color:var(--accent-amber);font-weight:600;">RESERVED</span>{{ $pNote ? ' • ' . $pNote : '' }}
                            @else <span style="color:var(--accent-green);">Free Port</span> &bull; No customer (App)
                            @endif
                        </div>
                    </button>
                @endif
            @endfor
        </div>
        </div>
    </div>
@empty
    <div class="solt-card-pad" style="text-align:center;padding:42px 20px;">
        <div style="font-size:15px;font-weight:700;color:var(--text-primary);margin-bottom:6px;">No FAT Boxes inside {{ $primary->name }} yet</div>
        <p style="font-size:13px;color:var(--text-secondary);margin:0 0 14px;">Click any open leg above or press <strong>Add FAT Box</strong> to create a FAT splitter (`1:8`, `1:16`, or custom ports) fed from this Primary.</p>
        <button type="button" class="solt-btn primary" onclick="openAddFatModal()"><i class="fas fa-plus"></i> Add First FAT Box</button>
    </div>
@endforelse
</div>

<!-- Clean Modal: Add FAT Box inside THIS Primary -->
<div id="addFatModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:520px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h3 style="margin:0;"><i class="fas fa-box-open" style="color:var(--accent-green);margin-right:7px;"></i>Add FAT Box inside {{ $primary->name }}</h3>
            <button type="button" onclick="document.getElementById('addFatModal').classList.remove('show')" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('olts.odbs.store') }}" method="POST" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
            <input type="hidden" name="splitter_role" value="fat">
            <input type="hidden" name="olt_id" value="{{ $primary->olt_id }}">
            <input type="hidden" name="pon_port_id" value="{{ $primary->pon_port_id }}">
            <input type="hidden" name="parent_id" value="{{ $primary->id }}">

            <div style="display:grid;grid-template-columns:108px 132px 1fr;gap:10px;">
                <div>
                    <label class="solt-label">FATs to Add</label>
                    <input type="number" name="fat_count" id="afm-count" min="1" max="{{ max(1, $openLegsCount) }}" value="1" class="solt-input" oninput="afmCountChanged()">
                </div>
                <div>
                    <label class="solt-label" id="afm-leg-label">Primary Leg #</label>
                    <select name="parent_port" id="afm-leg" class="solt-select" onchange="afmLegChanged()">
                        <option value="">Auto Next Open</option>
                        @for($leg = 1; $leg <= $primary->total_ports; $leg++)
                            @php $busy = in_array($leg, $usedLegs, true); @endphp
                            <option value="{{ $leg }}" {{ $busy ? 'disabled' : '' }}>Leg #{{ $leg }}{{ $busy ? ' (wired)' : '' }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="solt-label" id="afm-name-label">FAT Box Name / Code</label>
                    <input type="text" name="name" id="afm-name" class="solt-input" placeholder="e.g. {{ $primary->name }}01" oninput="window.__afmNameEdited=true;afmUpdatePreview();" required>
                </div>
            </div>
            <div id="afm-seq-preview" style="font-size:11.5px;color:var(--accent-purple);margin-top:-4px;"></div>

            <div>
                <label class="solt-label">Splitter Inside This FAT</label>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:7px;">
                    @foreach(['1:4', '1:8', '1:16', '1:32'] as $qr)
                        <button type="button" class="solt-btn gr afm-qratio" data-ratio="{{ $qr }}" style="padding:4px 10px;font-size:11.5px;" onclick="afmPickQuickRatio('{{ $qr }}')">{{ $qr }}</button>
                    @endforeach
                </div>
                <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:10px;">
                    <div>
                        <select name="splitter_type" id="afm-ratio" class="solt-select" onchange="if(this.value)document.getElementById('afm-manual').value='';afmUpdateHint();">
                            @foreach($allRatios as $r)
                                <option value="{{ $r }}" {{ $r === $recFat ? 'selected' : '' }}>{{ $r }} ({{ \App\Services\AirtelFibreArchitecture::ratioDenominator($r) }} ports)</option>
                            @endforeach
                            <option value="">Custom ports →</option>
                        </select>
                    </div>
                    <div>
                        <input type="number" name="manual_ports" id="afm-manual" min="1" max="64" class="solt-input" placeholder="Custom 1–64 ports" oninput="afmUpdateHint()">
                    </div>
                </div>
            </div>
            <div id="afm-hint" style="font-size:11.5px;color:var(--accent-blue);margin-top:-4px;"></div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">FAT Short Label</label><input type="text" name="fat_name" id="afm-fat-name" class="solt-input" placeholder="Auto (= generated code)"></div>
                <div><label class="solt-label">Status</label><select name="install_status" class="solt-select"><option value="installed">Installed</option><option value="not_installed">Planned</option></select></div>
            </div>
            <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:10px;">
                <div><label class="solt-label">Pole / Location</label><input type="text" name="fat_location" class="solt-input" placeholder="e.g. Pole 14, Near Mosque"></div>
                <div><label class="solt-label">F2 Cable / Core</label><input type="text" name="feeder_cable" class="solt-input" placeholder="e.g. F2-Core-2"></div>
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:6px;">
                <button type="button" class="solt-btn gr" onclick="document.getElementById('addFatModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="solt-btn primary"><i class="fas fa-save"></i> <span id="afm-submit-label">Create FAT Box</span></button>
            </div>
        </form>
    </div>
</div>

<!-- Shared Edit Ratio & Splitter Modal -->
<div id="editOdbModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:520px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h3 style="margin:0;"><i class="fas fa-sliders-h" style="color:var(--accent-amber);margin-right:7px;"></i>Edit FAT Box</h3>
            <button type="button" onclick="document.getElementById('editOdbModal').classList.remove('show')" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <form id="editOdbForm" method="POST" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
            <input type="hidden" name="splitter_role" value="fat">
            <input type="hidden" name="parent_id" value="{{ $primary->id }}">
            <div style="display:grid;grid-template-columns:1.3fr 1fr 90px;gap:10px;">
                <div><label class="solt-label">Splitter Name</label><input type="text" name="name" id="eom-name" class="solt-input" required></div>
                <div>
                    <label class="solt-label">Ratio</label>
                    <select name="splitter_type" id="eom-type" class="solt-select" onchange="if(this.value)document.getElementById('eom-manual-ports').value='';">
                        @foreach($allRatios as $r)<option value="{{ $r }}">{{ $r }} ({{ \App\Services\AirtelFibreArchitecture::ratioDenominator($r) }} ports)</option>@endforeach
                        <option value="">Custom →</option>
                    </select>
                </div>
                <div><label class="solt-label">Or Ports</label><input type="number" name="manual_ports" id="eom-manual-ports" min="1" max="64" class="solt-input"></div>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:-2px;">
                <span style="font-size:11px;color:var(--text-secondary);align-self:center;">Quick Splitter:</span>
                @foreach(['1:4', '1:8', '1:16', '1:32'] as $qr)
                    <button type="button" class="solt-btn gr eom-qratio" data-ratio="{{ $qr }}" style="padding:3px 9px;font-size:11px;" onclick="document.getElementById('eom-type').value='{{ $qr }}';document.getElementById('eom-manual-ports').value='';">{{ $qr }}</button>
                @endforeach
            </div>
            <div style="display:grid;grid-template-columns:100px 1fr 1fr;gap:10px;">
                <div><label class="solt-label">Leg #</label><input type="number" name="parent_port" id="eom-parent-port" min="1" max="{{ $primary->total_ports }}" class="solt-input"></div>
                <div><label class="solt-label">FAT Label</label><input type="text" name="fat_name" id="eom-fat-name" class="solt-input"></div>
                <div><label class="solt-label">Status</label><select name="install_status" id="eom-status" class="solt-select"><option value="installed">Installed</option><option value="not_installed">Planned</option></select></div>
            </div>
            <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:10px;">
                <div><label class="solt-label">Location</label><input type="text" name="fat_location" id="eom-fat-location" class="solt-input"></div>
                <div><label class="solt-label">F2 Cable</label><input type="text" name="feeder_cable" id="eom-cable" class="solt-input"></div>
            </div>
            <div style="display:flex;gap:8px;justify-content:space-between;align-items:center;margin-top:6px;flex-wrap:wrap;">
                <button type="button" class="solt-btn bl" style="padding:7px 12px;" onclick="editModalOpenPorts()"><i class="fas fa-tags"></i> Edit Port Numbers</button>
                <div style="display:flex;gap:8px;">
                    <button type="button" class="solt-btn gr" onclick="document.getElementById('editOdbModal').classList.remove('show')">Cancel</button>
                    <button type="submit" class="solt-btn primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

@include('olts.partials.odb-ports-modal')

<script>
function toggleFatPorts(odbId, forceOpen) {
    var panel = document.getElementById('fat-ports-' + odbId);
    var chev = document.getElementById('fat-chev-' + odbId);
    if (!panel) return;
    var show = (typeof forceOpen === 'boolean') ? forceOpen : (panel.style.display === 'none');
    panel.style.display = show ? 'block' : 'none';
    if (chev) {
        var total = chev.textContent.replace(/[^0-9]/g, '') || '';
        chev.innerHTML = show ? ('&#9662; Hide ' + total + ' Ports') : ('&#9656; Show ' + total + ' Ports');
    }
}
function openFatPortsPanel(odbId) {
    toggleFatPorts(odbId, true);
    var card = document.getElementById('fat-card-' + odbId);
    if (card) {
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        card.style.boxShadow = '0 0 0 2px rgba(56,189,248,.45)';
        setTimeout(function () { card.style.boxShadow = ''; }, 1400);
    }
}
function toggleAllFatPorts() {
    var panels = document.querySelectorAll('#fatsContainer .fat-ports-panel');
    var anyClosed = false;
    panels.forEach(function (p) { if (p.style.display === 'none') anyClosed = true; });
    panels.forEach(function (p) {
        var oid = p.id.replace('fat-ports-', '');
        toggleFatPorts(oid, anyClosed);
    });
    var lbl = document.getElementById('fatExpandAllLbl');
    if (lbl) lbl.textContent = anyClosed ? 'Collapse All' : 'Expand All';
}
function filterFatPortStatus(odbId, mode, btnEl) {
    var panel = document.getElementById('fat-ports-' + odbId);
    if (!panel) return;
    panel.querySelectorAll('.fat-port-tile').forEach(function (t) {
        var st = t.dataset.portStatus || 'free';
        t.style.display = (mode === 'all' || st === mode) ? 'block' : 'none';
    });
    document.querySelectorAll('.fp-btn-' + odbId).forEach(function (b) {
        b.classList.toggle('bl', b === btnEl);
        b.classList.toggle('gr', b !== btnEl);
    });
}
function filterFats() {
    var q = (document.getElementById('fatSearch').value || '').toLowerCase();
    document.querySelectorAll('#fatsContainer .fat-card').forEach(function (c) {
        var hit = !q || (c.dataset.search || '').indexOf(q) !== -1;
        c.style.display = hit ? 'block' : 'none';
        if (q && hit) {
            toggleFatPorts(c.id.replace('fat-card-', ''), true);
        }
    });
}
function afmPickQuickRatio(r) {
    document.getElementById('afm-ratio').value = r;
    document.getElementById('afm-manual').value = '';
    document.querySelectorAll('.afm-qratio').forEach(function (b) {
        b.classList.toggle('bl', b.dataset.ratio === r);
        b.classList.toggle('gr', b.dataset.ratio !== r);
    });
    afmUpdateHint();
}
function afmUpdateHint() {
    var mp = parseInt(document.getElementById('afm-manual').value || '0', 10);
    var r = document.getElementById('afm-ratio').value || '1:8';
    var d = (mp >= 1 && mp <= 64) ? mp : parseInt((r.split(':')[1] || '8'), 10);
    var p = {{ (int) $primary->total_ports }};
    var tot = p * d;
    document.getElementById('afm-hint').textContent = 'Opens ' + d + ' drop ports (Port 1–' + d + '). Total PON split with ' + p + '-leg Primary = 1:' + tot + (tot > 128 ? ' (>128 limit warning)' : ' ✓');
}
window.__priName = @json($primary->name);
window.__existingFatNames = @json($fats->pluck('name')->values());
window.__openLegsMax = {{ max(1, (int) $openLegsCount) }};

function afmPad2(n) {
    return String(n).padStart(2, '0');
}

function afmEscapeRegex(s) {
    return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function afmHasName(candidate) {
    var low = candidate.toLowerCase();
    for (var i = 0; i < window.__existingFatNames.length; i++) {
        if (String(window.__existingFatNames[i] || '').toLowerCase() === low) return true;
    }
    return false;
}

function afmNextStartSeq(prefix) {
    var maxSeq = 0;
    var rx = new RegExp('^' + afmEscapeRegex(prefix) + '(\\d+)$', 'i');
    for (var i = 0; i < window.__existingFatNames.length; i++) {
        var m = rx.exec(String(window.__existingFatNames[i] || ''));
        if (m) {
            var n = parseInt(m[1], 10);
            if (n > maxSeq) maxSeq = n;
        }
    }
    var seq = maxSeq + 1;
    while (afmHasName(prefix + afmPad2(seq))) seq++;
    return seq;
}

function afmUpdatePreview() {
    var cnt = Math.max(1, Math.min(window.__openLegsMax, parseInt(document.getElementById('afm-count').value || '1', 10) || 1));
    var nameVal = (document.getElementById('afm-name').value || '').trim() || window.__priName;
    var previewEl = document.getElementById('afm-seq-preview');
    var btnEl = document.getElementById('afm-submit-label');
    if (cnt === 1) {
        if (btnEl) btnEl.textContent = 'Create FAT Box';
        if (previewEl) previewEl.textContent = 'Creates 1 FAT box: ' + nameVal;
        return;
    }
    if (btnEl) btnEl.textContent = 'Create ' + cnt + ' FAT Boxes';
    var seq = afmNextStartSeq(nameVal);
    var list = [];
    for (var i = 0; i < cnt; i++) {
        while (afmHasName(nameVal + afmPad2(seq))) seq++;
        list.push(nameVal + afmPad2(seq));
        seq++;
    }
    if (previewEl) {
        var shown = list.length > 5 ? (list.slice(0, 4).join(', ') + ' … ' + list[list.length - 1]) : list.join(', ');
        previewEl.textContent = 'Will auto-number ' + cnt + ' FATs: ' + shown;
    }
}

function afmCountChanged() {
    var cntInput = document.getElementById('afm-count');
    var cnt = Math.max(1, Math.min(window.__openLegsMax, parseInt(cntInput.value || '1', 10) || 1));
    document.getElementById('afm-name-label').textContent = cnt > 1 ? 'FAT Numbering Base (Prefix)' : 'FAT Box Name / Code';
    document.getElementById('afm-leg-label').textContent = cnt > 1 ? 'Start From Leg' : 'Primary Leg #';
    if (!window.__afmNameEdited) {
        if (cnt > 1) {
            document.getElementById('afm-name').value = window.__priName;
            document.getElementById('afm-fat-name').value = '';
        } else {
            var pick = parseInt(document.getElementById('afm-leg').value || '0', 10);
            var code = (pick > 0 && !afmHasName(window.__priName + afmPad2(pick)))
                ? (window.__priName + afmPad2(pick))
                : (window.__priName + afmPad2(afmNextStartSeq(window.__priName)));
            document.getElementById('afm-name').value = code;
            document.getElementById('afm-fat-name').value = code;
        }
    }
    afmUpdatePreview();
}

function afmLegChanged() {
    var cnt = Math.max(1, parseInt(document.getElementById('afm-count').value || '1', 10) || 1);
    if (cnt === 1 && !window.__afmNameEdited) {
        var pick = parseInt(document.getElementById('afm-leg').value || '0', 10);
        var code = (pick > 0 && !afmHasName(window.__priName + afmPad2(pick)))
            ? (window.__priName + afmPad2(pick))
            : (window.__priName + afmPad2(afmNextStartSeq(window.__priName)));
        document.getElementById('afm-name').value = code;
        document.getElementById('afm-fat-name').value = code;
    }
    afmUpdatePreview();
}

function openAddFatModal(pickLeg) {
    window.__afmNameEdited = false;
    var legSel = document.getElementById('afm-leg');
    document.getElementById('afm-count').value = '1';
    document.getElementById('afm-name-label').textContent = 'FAT Box Name / Code';
    document.getElementById('afm-leg-label').textContent = 'Primary Leg #';
    if (pickLeg) {
        legSel.value = String(pickLeg);
        var code = !afmHasName(window.__priName + afmPad2(pickLeg))
            ? (window.__priName + afmPad2(pickLeg))
            : (window.__priName + afmPad2(afmNextStartSeq(window.__priName)));
        document.getElementById('afm-name').value = code;
        document.getElementById('afm-fat-name').value = code;
    } else {
        legSel.value = '';
        var nextCode = window.__priName + afmPad2(afmNextStartSeq(window.__priName));
        document.getElementById('afm-name').value = nextCode;
        document.getElementById('afm-fat-name').value = nextCode;
    }
    document.getElementById('afm-manual').value = '';
    afmUpdateHint();
    afmUpdatePreview();
    document.getElementById('addFatModal').classList.add('show');
    setTimeout(function () { document.getElementById('afm-name').focus(); }, 60);
}
function editModalOpenPorts() {
    var btn = window.__editingOdbBtn;
    document.getElementById('editOdbModal').classList.remove('show');
    if (btn && window.openOdbPortsFromBtn) {
        window.openOdbPortsFromBtn(btn);
    }
}
function openEditOdbModal(btn) {
    window.__editingOdbBtn = btn;
    var d = btn.dataset;
    document.getElementById('editOdbForm').action = '{{ url('/olts/odbs') }}/' + d.id + '/update';
    document.getElementById('eom-name').value = d.name || '';
    var typeSel = document.getElementById('eom-type');
    var stdRatios = ['1:2', '1:4', '1:8', '1:16', '1:32', '1:64'];
    if (stdRatios.indexOf(d.type || '') !== -1) {
        typeSel.value = d.type;
        document.getElementById('eom-manual-ports').value = '';
    } else {
        typeSel.value = '';
        document.getElementById('eom-manual-ports').value = d.total || '';
    }
    document.getElementById('eom-status').value = d.status || 'not_installed';
    document.getElementById('eom-parent-port').value = d.parentPort || '';
    document.getElementById('eom-fat-name').value = d.fatName || '';
    document.getElementById('eom-fat-location').value = d.fatLocation || '';
    document.getElementById('eom-cable').value = d.cable || '';
    document.getElementById('editOdbModal').classList.add('show');
}
</script>
@endsection
