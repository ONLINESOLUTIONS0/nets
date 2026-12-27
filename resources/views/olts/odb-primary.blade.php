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
                {{ $primary->olt->name ?? 'OLT' }} &rsaquo; PON {{ $primary->ponPort->port_number ?? '—' }}{{ optional($primary->ponPort)->description ? ' (' . $primary->ponPort->description . ')' : '' }}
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
        <div class="solt-kpi-lbl">Primary Legs Wired</div>
        <div class="solt-kpi-val" style="color:#c084fc;">{{ $fatsByLeg->count() }} <span style="font-size:13px;color:var(--text-secondary);font-weight:600;">/ {{ $primary->total_ports }}</span></div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">FAT Boxes Inside</div>
        <div class="solt-kpi-val" style="color:#38bdf8;">{{ $fats->count() }}</div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">Free Drop Ports</div>
        <div class="solt-kpi-val" style="color:#4ade80;">{{ $sumFree }} <span style="font-size:13px;color:var(--text-secondary);font-weight:600;">/ {{ $sumTotal }}</span></div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">Used / Res / Faulty</div>
        <div class="solt-kpi-val" style="font-size:18px;">{{ $sumUsed }} <span style="font-size:13px;color:#fbbf24;">• {{ $sumRes }}R</span> <span style="font-size:13px;color:#f87171;">• {{ $sumFaulty }}F</span></div>
    </div>
</div>

<!-- Clean Primary Legs Selector Bar -->
<div class="solt-card-pad" style="margin-bottom:18px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
        <span style="font-size:13px;font-weight:700;color:var(--text-primary);">Primary Output Legs (1–{{ $primary->total_ports }})</span>
        <span style="font-size:12px;color:var(--text-secondary);">Click a wired leg to scroll to its FAT box, or click an open leg to add a FAT box on it.</span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px;">
        @for($leg = 1; $leg <= $primary->total_ports; $leg++)
            @php $child = $fatsByLeg->get($leg); @endphp
            @if($child)
                @php $cf = $child->feasibilitySummary(); @endphp
                <a href="#fat-card-{{ $child->id }}" style="text-decoration:none;padding:8px 10px;border-radius:8px;border:1px solid rgba(56,189,248,.35);background:rgba(56,189,248,.06);color:var(--text-primary);font-size:12px;">
                    <div style="font-family:monospace;font-size:11px;color:#38bdf8;font-weight:700;">Leg #{{ $leg }} &rarr; {{ $child->splitter_type }}</div>
                    <div style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $child->fat_name ?: $child->name }}</div>
                    <div style="font-size:11px;color:var(--text-secondary);">{{ $cf['free'] }} free / {{ $cf['used'] }} used</div>
                </a>
            @else
                <button type="button" onclick="openAddFatModal({{ $leg }})" style="text-align:left;cursor:pointer;padding:8px 10px;border-radius:8px;border:1px dashed var(--border-color);background:transparent;color:var(--text-secondary);font-size:12px;" onmouseover="this.style.borderColor='#4ade80';" onmouseout="this.style.borderColor='var(--border-color)';">
                    <div style="font-family:monospace;font-size:11px;color:#c084fc;font-weight:700;">Leg #{{ $leg }} &bull; Open</div>
                    <div>+ Add FAT Box</div>
                </button>
            @endif
        @endfor
    </div>
</div>

<!-- Filter Bar for THIS Primary's FATs -->
@if($fats->isNotEmpty())
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
    <h2 style="margin:0;font-size:17px;font-weight:800;color:var(--text-primary);">FAT Boxes inside {{ $primary->name }} ({{ $fats->count() }})</h2>
    <input type="text" id="fatSearch" oninput="filterFats()" class="solt-input" style="width:240px;padding:7px 11px;" placeholder="Filter FAT name, location, port…">
</div>
@endif

<!-- Clean Cards: ONLY This Primary's FAT Boxes -->
<div style="display:flex;flex-direction:column;gap:16px;" id="fatsContainer">
@forelse($fats as $odb)
    @php
        $usedByPort = $odb->onus->where('removal_pending', false)->keyBy(fn ($o) => (int) $o->odb_port);
        $labelsMap = $odb->port_labels ?: new \stdClass;
        $usedMap = $usedByPort->map(fn ($o) => $o->subscriber->full_name ?? $o->name ?? $o->serial_number);
        $namedCount = collect($odb->port_labels ?? [])->filter(fn ($v) => trim((string) $v) !== '')->count();
        $feas = $odb->feasibilitySummary();
        $budget = $odb->opticalBudget();
    @endphp
    <div class="solt-card-pad fat-card" id="fat-card-{{ $odb->id }}" data-search="{{ strtolower($odb->name . ' ' . $odb->fat_name . ' ' . $odb->fat_location . ' leg ' . $odb->parent_port) }}" style="{{ $budget['high_loss'] ? 'border-color:rgba(239,68,68,.45);' : '' }}">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px;flex-wrap:wrap;">
            <div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    @if($odb->parent_port)<span class="solt-pill p" style="font-family:monospace;">Leg #{{ $odb->parent_port }}</span>@endif
                    <h3 style="margin:0;font-size:16.5px;font-weight:800;">{{ $odb->fat_name ?: $odb->name }}</h3>
                    @if($odb->fat_name && $odb->fat_name !== $odb->name)<span style="font-family:monospace;font-size:12px;color:var(--text-secondary);">({{ $odb->name }})</span>@endif
                    <span class="solt-pill b">{{ $odb->splitter_type }} ({{ $odb->total_ports }} ports)</span>
                    <span class="solt-pill {{ $feas['free'] > 0 ? 'g' : 'r' }}">{{ $feas['free'] }} Free / {{ $odb->total_ports }}</span>
                    @if($feas['reserved'] > 0)<span class="solt-pill y">{{ $feas['reserved'] }} Reserved</span>@endif
                    @if($feas['faulty'] > 0)<span class="solt-pill r">{{ $feas['faulty'] }} Faulty</span>@endif
                    <span class="solt-pill {{ $odb->install_status === 'installed' ? 'g' : 'y' }}">{{ $odb->install_status === 'installed' ? 'Installed' : 'Planned' }}</span>
                </div>
                <div style="font-size:12.5px;color:var(--text-secondary);margin-top:6px;display:flex;gap:12px;flex-wrap:wrap;">
                    <span><i class="fas fa-map-marker-alt" style="color:#f87171;"></i> {{ $odb->fat_location ?: 'Location not set' }}</span>
                    @if($odb->feeder_cable)<span><i class="fas fa-ethernet" style="color:#38bdf8;"></i> {{ $odb->feeder_cable }}</span>@endif
                    <span style="font-family:monospace;">{{ $budget['grade_label'] }} • Est {{ $budget['expected_rx_dbm'] }} dBm{{ $budget['actual_avg_rx_dbm'] !== null ? ' • Avg ' . $budget['actual_avg_rx_dbm'] . ' dBm' : '' }}</span>
                </div>
            </div>

            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                <button type="button" class="solt-btn bl" style="padding:6px 10px;"
                    data-id="{{ $odb->id }}" data-name="{{ $odb->name }}" data-total="{{ $odb->total_ports }}" data-role="fat"
                    data-labels="{{ json_encode($labelsMap) }}" data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}"
                    data-used="{{ json_encode($usedMap) }}" data-children="{}"
                    onclick="openOdbPortsFromBtn(this)"><i class="fas fa-tags"></i> Name ports ({{ $namedCount }}/{{ $odb->total_ports }})</button>
                <button type="button" class="solt-btn gr" style="padding:6px 10px;"
                    data-id="{{ $odb->id }}" data-name="{{ $odb->name }}" data-role="fat" data-type="{{ $odb->splitter_type }}" data-total="{{ $odb->total_ports }}"
                    data-parent="{{ $odb->parent_id }}" data-parent-port="{{ $odb->parent_port }}" data-fat-name="{{ $odb->fat_name }}"
                    data-fat-location="{{ $odb->fat_location }}" data-cable="{{ $odb->feeder_cable }}" data-status="{{ $odb->install_status }}"
                    onclick="openEditOdbModal(this)"><i class="fas fa-sliders-h"></i> Ratio / Edit</button>
                <form action="{{ route('olts.odbs.destroy', $odb->id) }}" method="POST" onsubmit="return confirm('Delete FAT box {{ $odb->fat_name ?: $odb->name }}?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="solt-btn rd" style="padding:6px 9px;"><i class="fas fa-trash"></i></button>
                </form>
            </div>
        </div>

        <!-- Clean Drop Port Grid (1..total_ports) -->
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
                    <div style="position:relative;padding:9px 10px;border-radius:8px;background:{{ $isLos ? 'rgba(239,68,68,.1)' : 'rgba(34,197,94,.09)' }};border:1px solid {{ $isLos ? 'rgba(239,68,68,.42)' : 'rgba(34,197,94,.32)' }};font-size:11.5px;">
                        <button type="button" title="Edit {{ $pCode }}"
                            data-id="{{ $odb->id }}" data-name="{{ $odb->name }}" data-total="{{ $odb->total_ports }}" data-role="fat"
                            data-labels="{{ json_encode($labelsMap) }}" data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}"
                            data-used="{{ json_encode($usedMap) }}" data-children="{}"
                            onclick="openOdbPortsFromBtn(this, {{ $p }})"
                            style="position:absolute;top:6px;right:6px;background:rgba(15,23,42,.55);border:1px solid rgba(148,163,184,.3);border-radius:4px;color:#38bdf8;font-size:10px;padding:2px 5px;cursor:pointer;"><i class="fas fa-pen"></i></button>
                        <a href="{{ route('olts.onus.show', [$occ->olt_id, $occ->id]) }}" style="display:block;text-decoration:none;color:inherit;padding-right:24px;">
                            <div style="display:flex;align-items:center;gap:5px;">
                                <span style="font-family:monospace;font-weight:800;font-size:12px;color:{{ $isLos ? '#f87171' : '#4ade80' }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $pCode }}</span>
                                <span style="font-family:monospace;font-size:9.5px;padding:1px 4px;border-radius:4px;background:rgba(255,255,255,.08);color:var(--text-secondary);">P{{ $p }}</span>
                            </div>
                            <div style="font-weight:700;color:var(--text-primary);font-size:12px;margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                <i class="fas fa-user" style="font-size:10px;color:{{ $isLos ? '#f87171' : '#4ade80' }};margin-right:3px;"></i>{{ $custName }}
                            </div>
                            <div style="font-family:monospace;font-size:10.5px;color:var(--text-secondary);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                {{ $occ->serial_number }} &bull; {{ $occ->rx_power ?: strtoupper($occ->oper_status) }}
                            </div>
                        </a>
                    </div>
                @else
                    @php
                        $bCol = $pState === 'faulty' ? 'rgba(239,68,68,.5)' : ($pState === 'reserved' ? 'rgba(251,191,36,.5)' : 'var(--border-color)');
                        $bgCol = $pState === 'faulty' ? 'rgba(239,68,68,.07)' : ($pState === 'reserved' ? 'rgba(251,191,36,.06)' : 'transparent');
                    @endphp
                    <button type="button"
                        data-id="{{ $odb->id }}" data-name="{{ $odb->name }}" data-total="{{ $odb->total_ports }}" data-role="fat"
                        data-labels="{{ json_encode($labelsMap) }}" data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}"
                        data-used="{{ json_encode($usedMap) }}" data-children="{}"
                        onclick="openOdbPortsFromBtn(this, {{ $p }})"
                        style="text-align:left;width:100%;cursor:pointer;background:{{ $bgCol }};padding:9px 10px;border-radius:8px;border:1px {{ $pState === 'free' ? 'dashed' : 'solid' }} {{ $bCol }};color:var(--text-secondary);font-size:11.5px;"
                        onmouseover="this.style.borderColor='#38bdf8';"
                        onmouseout="this.style.borderColor='{{ $bCol }}';">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                            <span style="font-family:monospace;font-weight:700;font-size:12px;color:{{ $pState === 'faulty' ? '#f87171' : ($pState === 'reserved' ? '#fbbf24' : 'var(--text-primary)') }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $pCode }}</span>
                            <span style="font-family:monospace;font-size:9.5px;padding:1px 4px;border-radius:4px;background:rgba(255,255,255,.06);color:var(--text-secondary);flex-shrink:0;">P{{ $p }}</span>
                        </div>
                        <div style="font-size:11px;margin-top:3px;opacity:.85;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            @if($pState === 'faulty') <span style="color:#f87171;font-weight:600;">FAULTY</span>{{ $pNote ? ' • ' . $pNote : '' }}
                            @elseif($pState === 'reserved') <span style="color:#fbbf24;font-weight:600;">RESERVED</span>{{ $pNote ? ' • ' . $pNote : '' }}
                            @else <span>No customer &bull; Via App</span>
                            @endif
                        </div>
                    </button>
                @endif
            @endfor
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
            <h3 style="margin:0;"><i class="fas fa-box-open" style="color:#4ade80;margin-right:7px;"></i>Add FAT Box inside {{ $primary->name }}</h3>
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
            <div id="afm-seq-preview" style="font-size:11.5px;color:#c084fc;margin-top:-4px;"></div>

            <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:10px;">
                <div>
                    <label class="solt-label">FAT Size / Ratio</label>
                    <select name="splitter_type" id="afm-ratio" class="solt-select" onchange="if(this.value)document.getElementById('afm-manual').value='';afmUpdateHint();">
                        @foreach($allRatios as $r)
                            <option value="{{ $r }}" {{ $r === $recFat ? 'selected' : '' }}>{{ $r }} ({{ \App\Services\AirtelFibreArchitecture::ratioDenominator($r) }} ports)</option>
                        @endforeach
                        <option value="">Custom ports →</option>
                    </select>
                </div>
                <div>
                    <label class="solt-label">Or Manual Ports</label>
                    <input type="number" name="manual_ports" id="afm-manual" min="1" max="64" class="solt-input" placeholder="1–64" oninput="afmUpdateHint()">
                </div>
            </div>
            <div id="afm-hint" style="font-size:11.5px;color:#38bdf8;margin-top:-4px;"></div>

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
            <h3 style="margin:0;"><i class="fas fa-sliders-h" style="color:#fbbf24;margin-right:7px;"></i>Edit FAT Box</h3>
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
            <div style="display:grid;grid-template-columns:100px 1fr 1fr;gap:10px;">
                <div><label class="solt-label">Leg #</label><input type="number" name="parent_port" id="eom-parent-port" min="1" max="{{ $primary->total_ports }}" class="solt-input"></div>
                <div><label class="solt-label">FAT Label</label><input type="text" name="fat_name" id="eom-fat-name" class="solt-input"></div>
                <div><label class="solt-label">Status</label><select name="install_status" id="eom-status" class="solt-select"><option value="installed">Installed</option><option value="not_installed">Planned</option></select></div>
            </div>
            <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:10px;">
                <div><label class="solt-label">Location</label><input type="text" name="fat_location" id="eom-fat-location" class="solt-input"></div>
                <div><label class="solt-label">F2 Cable</label><input type="text" name="feeder_cable" id="eom-cable" class="solt-input"></div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:6px;">
                <button type="button" class="solt-btn gr" onclick="document.getElementById('editOdbModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="solt-btn primary"><i class="fas fa-save"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

@include('olts.partials.odb-ports-modal')

<script>
function filterFats() {
    var q = (document.getElementById('fatSearch').value || '').toLowerCase();
    document.querySelectorAll('#fatsContainer .fat-card').forEach(function (c) {
        c.style.display = (!q || (c.dataset.search || '').indexOf(q) !== -1) ? 'block' : 'none';
    });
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
function openEditOdbModal(btn) {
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
