@extends('layouts.app')

@section('title', 'ODN & Splitters — Select OLT, PON & Primary')

@section('content')
@include('olts.partials.nav')

@php
    $allRatios = \App\Services\AirtelFibreArchitecture::splitRatios();
    $selCap = $selectedOlt ? max(1, (int) ($selectedOlt->pon_port_capacity ?: 16)) : 0;
    $selPonCount = $selectedOltPorts->count();
    $selRemaining = max(0, $selCap - $selPonCount);
    $usedNumsSet = $selectedOltPorts->map(fn ($p) => (int) $p->port_number)->flip();
    $nextFreePortNum = 1;
    for ($__pn = 1; $__pn <= max(1, $selCap); $__pn++) {
        if (!$usedNumsSet->has($__pn)) {
            $nextFreePortNum = $__pn;
            break;
        }
    }

    $oltCodeById = [];
    foreach ($olts as $__o) {
        $__firstWord = preg_split('/\s+/', trim((string) $__o->name))[0] ?? $__o->name;
        $__clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $__firstWord));
        $oltCodeById[$__o->id] = $__clean !== '' ? substr($__clean, 0, 8) : 'ABS';
    }
    $priCountByPon = $allPrimaries->groupBy('pon_port_id')->map->count();

    $portsByOltJs = $ports->groupBy('olt_id')->map(function ($list) use ($oltCodeById, $priCountByPon) {
        return $list->map(fn ($p) => [
            'id'        => $p->id,
            'olt_id'    => $p->olt_id,
            'num'       => $p->port_number,
            'name'      => $p->name,
            'desc'      => $p->description,
            'olt_code'  => $oltCodeById[$p->olt_id] ?? 'ABS',
            'pri_count' => (int) $priCountByPon->get($p->id, 0),
        ])->values();
    });
    $activePonId = request('pon_port_id');
@endphp

<!-- Clean Page Header -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:23px;font-weight:800;color:var(--text-primary);margin:0;">ODN &amp; Splitters</h1>
        <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Select an OLT and PON port, then click any <strong>Primary Splitter</strong> to view and manage its FAT boxes.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('olts.create') }}" class="solt-btn gr"><i class="fas fa-plus"></i> Add New OLT</a>
        <a href="{{ route('olts.installer') }}" class="solt-btn gn"><i class="fas fa-mobile-alt"></i> Field Installer</a>
        @if($selectedOlt)
            <a href="{{ route('olts.show', $selectedOlt->id) }}" class="solt-btn gr"><i class="fas fa-server"></i> {{ $selectedOlt->name }} Console</a>
        @endif
    </div>
</div>

<!-- Step 1 & 2: OLT Selector + PON Ports Bar -->
<div class="solt-card-pad" style="margin-bottom:20px;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding-bottom:14px;border-bottom:1px solid var(--border-color);margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-secondary);margin-right:4px;">OLT:</span>
            @forelse($olts as $o)
                @php
                    $oCap = max(1, (int) ($o->pon_port_capacity ?: 16));
                    $isSel = !$showAllOlts && $selectedOlt && $selectedOlt->id === $o->id;
                @endphp
                <a href="{{ route('olts.odbs', ['olt_id' => $o->id]) }}"
                   class="solt-btn {{ $isSel ? 'primary' : 'gr' }}"
                   style="padding:6px 13px;font-size:12.5px;">
                    {{ $o->name }} <span style="opacity:.8;font-family:monospace;font-size:11px;">({{ $o->ports_count }}/{{ $oCap }})</span>
                </a>
            @empty
                <span style="color:var(--text-secondary);font-size:13px;">No OLTs found. <a href="{{ route('olts.create') }}" style="color:var(--accent-blue);font-weight:700;">Add an OLT &rarr;</a></span>
            @endforelse
            @if($olts->count() > 1)
                <a href="{{ route('olts.odbs', ['olt_id' => 'all']) }}" class="solt-btn {{ $showAllOlts ? 'primary' : 'gr' }}" style="padding:6px 12px;font-size:12.5px;">All OLTs</a>
            @endif
        </div>

        @if($selectedOlt && !$showAllOlts)
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <form action="{{ route('olts.pon-capacity.update', $selectedOlt->id) }}" method="POST" style="display:flex;align-items:center;gap:6px;">
                    @csrf
                    <span style="font-size:12px;color:var(--text-secondary);">Capacity:</span>
                    <input type="number" name="pon_port_capacity" value="{{ $selCap }}" min="1" max="64" class="solt-input" style="width:66px;padding:5px 8px;font-family:monospace;font-weight:700;text-align:center;">
                    <span style="font-size:12px;color:var(--text-secondary);">PON</span>
                    <button type="submit" class="solt-btn gr" style="padding:5px 10px;font-size:11.5px;">Save</button>
                </form>
                @if($selRemaining === 0)
                    <button type="button" class="solt-btn gr" style="padding:5px 10px;font-size:11.5px;" onclick="var el=document.getElementById('pon-manage-drawer');el.style.display=el.style.display==='none'?'block':'none';">
                        <i class="fas fa-sliders-h"></i> Manage PONs ({{ $selPonCount }}/{{ $selCap }})
                    </button>
                @endif
            </div>
        @endif
    </div>

    @if($selectedOlt && !$showAllOlts)
        <!-- Clean PON Port Filter Pills -->
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-secondary);margin-right:4px;">PON Ports ({{ $selPonCount }}/{{ $selCap }}):</span>
            <a href="{{ route('olts.odbs', ['olt_id' => $selectedOlt->id]) }}"
               class="solt-btn {{ !$activePonId ? 'bl' : 'gr' }}"
               style="padding:5px 11px;font-size:12px;">All PONs</a>
            @foreach($selectedOltPorts as $sp)
                @php
                    $spPrim = $sp->odbs->where('splitter_role', 'primary')->count();
                    $isPonSel = (string) $activePonId === (string) $sp->id;
                @endphp
                <a href="{{ route('olts.odbs', ['olt_id' => $selectedOlt->id, 'pon_port_id' => $sp->id]) }}"
                   class="solt-btn {{ $isPonSel ? 'bl' : 'gr' }}"
                   style="padding:5px 11px;font-size:12px;"
                   title="{{ $sp->name }}{{ $sp->description ? ' — ' . $sp->description : '' }}">
                    PON {{ $sp->port_number }}
                    @if($spPrim > 0)<span style="opacity:.75;font-size:11px;">• {{ $spPrim }}</span>@endif
                </a>
            @endforeach
        </div>

        <!-- PON Builder / Manager (expanded automatically when PON ports still need to be added, collapsed when full) -->
        <div id="pon-manage-drawer" style="display:{{ $selRemaining > 0 ? 'block' : 'none' }};margin-top:14px;padding-top:14px;border-top:1px solid var(--border-color);">
            @if($selRemaining > 0)
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:12px;">
                    <form action="{{ route('olts.pon-ports.store', $selectedOlt->id) }}" method="POST" style="padding:12px;border-radius:10px;border:1px solid var(--border-color);background:rgba(0,0,0,.15);display:flex;flex-direction:column;gap:9px;">
                        @csrf
                        <input type="hidden" name="mode" value="batch">
                        <div style="font-size:12.5px;font-weight:700;color:var(--accent-blue);">Add Multiple PON Ports ({{ $selRemaining }} slots open)</div>
                        <div style="display:grid;grid-template-columns:100px 1fr 95px;gap:8px;">
                            <div><label class="solt-label">Count</label><input type="number" name="count" value="{{ $selRemaining }}" min="1" max="{{ $selRemaining }}" class="solt-input" required></div>
                            <div><label class="solt-label">Area / Prefix (opt)</label><input type="text" name="description_prefix" class="solt-input" placeholder="e.g. Feeder"></div>
                            <div><label class="solt-label">Type</label><select name="pon_type" class="solt-select"><option value="GPON">GPON</option><option value="EPON">EPON</option><option value="XGS-PON">XGS-PON</option></select></div>
                        </div>
                        <button type="submit" class="solt-btn primary" style="align-self:flex-end;padding:6px 14px;"><i class="fas fa-plus"></i> Add {{ $selRemaining }} PON Ports</button>
                    </form>

                    <form action="{{ route('olts.pon-ports.store', $selectedOlt->id) }}" method="POST" style="padding:12px;border-radius:10px;border:1px solid var(--border-color);background:rgba(0,0,0,.15);display:flex;flex-direction:column;gap:9px;">
                        @csrf
                        <input type="hidden" name="mode" value="single">
                        <div style="font-size:12.5px;font-weight:700;color:var(--accent-green);">Add Single PON Port Manually</div>
                        <div style="display:grid;grid-template-columns:80px 1.2fr 95px;gap:8px;">
                            <div><label class="solt-label">Port #</label><input type="number" name="port_number" value="{{ $nextFreePortNum }}" min="1" max="{{ $selCap }}" class="solt-input" required></div>
                            <div><label class="solt-label">Line / Area Name</label><input type="text" name="description" class="solt-input" placeholder="e.g. Main Market"></div>
                            <div><label class="solt-label">Tx Power</label><input type="text" name="tx_power" class="solt-input" placeholder="+4.5 dBm"></div>
                        </div>
                        <button type="submit" class="solt-btn gn" style="align-self:flex-end;padding:6px 14px;"><i class="fas fa-plus"></i> Add Port</button>
                    </form>
                </div>
            @endif
            @if($selectedOltPorts->isNotEmpty())
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach($selectedOltPorts as $sp)
                        @php $spCount = $sp->odbs->count(); @endphp
                        <div style="display:inline-flex;align-items:center;gap:8px;padding:5px 10px;border-radius:8px;border:1px solid var(--border-color);font-size:12px;">
                            <span><strong>PON {{ $sp->port_number }}</strong> <span style="opacity:.7;font-family:monospace;">{{ $sp->name }}</span>{{ $sp->description ? ' • ' . $sp->description : '' }}</span>
                            @if($spCount === 0)
                                <form action="{{ route('olts.pon-ports.destroy', [$selectedOlt->id, $sp->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete empty PON {{ $sp->port_number }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Delete empty PON port" style="background:none;border:none;color:var(--accent-red);cursor:pointer;padding:0 2px;"><i class="fas fa-times"></i></button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>

<!-- Step 3: Clean PON-to-Primary Splitters Grid (1 PON = 1 Primary) -->
@php
    $primariesByPonId = $primaries->groupBy('pon_port_id');
    $ponsMissingPrimary = ($selectedOlt && !$showAllOlts && !$activePonId)
        ? $selectedOltPorts->filter(fn ($sp) => !$primariesByPonId->has($sp->id))
        : collect();
    $totalConnectedCustomersAll = $primaries->sum(function ($p) {
        return $p->children->sum(fn ($f) => $f->onus->where('removal_pending', false)->count());
    });
    $totalFatsAll = $primaries->sum(fn ($p) => $p->children->count());
@endphp
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <h2 style="margin:0;font-size:17px;font-weight:800;color:var(--text-primary);">PON &rarr; Primary Splitters</h2>
        <span class="solt-pill p">{{ $primaries->count() }} Primary</span>
        <span class="solt-pill b">{{ $totalFatsAll }} FATs</span>
        <span class="solt-pill g">{{ $totalConnectedCustomersAll }} Customers</span>
    </div>
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <input type="text" id="priSearch" oninput="filterPrimaries()" class="solt-input" style="width:220px;padding:7px 11px;" placeholder="Search primary or PON…">
        <button type="button" class="solt-btn primary" onclick="openAddPrimaryModal()"><i class="fas fa-plus"></i> Add Primary Splitter</button>
    </div>
</div>

@if($primaries->isNotEmpty() || $ponsMissingPrimary->isNotEmpty())
<div id="primaryGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:16px;margin-bottom:24px;">
    @foreach($primaries as $pri)
        @php
            $fats = $pri->children;
            $wiredCount = $fats->whereNotNull('parent_port')->count();
            $totalLegs = max(1, (int) $pri->total_ports);
            $pct = min(100, round(($wiredCount / $totalLegs) * 100));
            $totalFatPorts = (int) $fats->sum('total_ports');
            $usedDrops = $fats->sum(fn ($f) => $f->onus->where('removal_pending', false)->count());
            $labelsMap = $pri->port_labels ?: new \stdClass;
            $usedMap = new \stdClass;
            $childrenMap = $fats->whereNotNull('parent_port')->mapWithKeys(fn ($c) => [$c->parent_port => ($c->fat_name ?: $c->name)]);
        @endphp
        <div class="solt-card-pad pri-card" data-search="{{ strtolower($pri->name . ' ' . ($pri->olt->name ?? '') . ' pon ' . ($pri->ponPort->port_number ?? '') . ' ' . ($pri->ponPort->name ?? '') . ' ' . ($pri->fat_location ?? '')) }}" style="display:flex;flex-direction:column;gap:12px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                <div>
                    <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">
                        <span class="solt-pill b" style="font-family:monospace;">PON {{ $pri->ponPort->port_number ?? '—' }}</span>
                        <a href="{{ route('olts.odbs.primary', $pri->id) }}" style="font-size:16px;font-weight:800;color:var(--text-primary);text-decoration:none;">{{ $pri->name }}</a>
                        <span class="solt-pill p">{{ $pri->splitter_type }}</span>
                    </div>
                    <div style="font-size:12px;color:var(--text-secondary);margin-top:4px;">
                        {{ $pri->olt->name ?? 'OLT' }} &bull; <span style="font-family:monospace;">{{ $pri->ponPort->name ?? 'Unlinked PON' }}</span>{{ optional($pri->ponPort)->description ? ' (' . $pri->ponPort->description . ')' : '' }}
                        @if($pri->fat_location) &bull; {{ $pri->fat_location }}@endif
                    </div>
                </div>
                <span class="solt-pill {{ $pri->install_status === 'installed' ? 'g' : 'y' }}">{{ $pri->install_status === 'installed' ? 'Installed' : 'Planned' }}</span>
            </div>

            <div>
                <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px;gap:8px;">
                    <span style="color:var(--text-secondary);">FATs Connected: <strong style="color:var(--accent-purple);">{{ $fats->count() }} / {{ $totalLegs }}</strong></span>
                    <span style="font-family:monospace;color:var(--accent-green);font-weight:700;">{{ $usedDrops }} / {{ $totalFatPorts }} Customers</span>
                </div>
                <div style="height:5px;border-radius:3px;background:rgba(255,255,255,.08);overflow:hidden;">
                    <div style="height:100%;width:{{ $pct }}%;background:#a855f7;"></div>
                </div>
            </div>

            @if($fats->isNotEmpty())
                <div style="display:flex;flex-wrap:wrap;gap:5px;">
                    @foreach($fats->take(5) as $f)
                        @php $fCust = $f->onus->where('removal_pending', false)->count(); @endphp
                        <span class="solt-pill gray" style="font-size:11px;padding:2px 8px;">{{ $f->parent_port ? '#' . $f->parent_port . ' ' : '' }}{{ $f->fat_name ?: $f->name }} ({{ $f->splitter_type }} • {{ $fCust }}/{{ $f->total_ports }})</span>
                    @endforeach
                    @if($fats->count() > 5)
                        <span class="solt-pill gray" style="font-size:11px;padding:2px 8px;">+{{ $fats->count() - 5 }} more</span>
                    @endif
                </div>
            @else
                <div style="font-size:12px;color:var(--text-secondary);">No FAT boxes added inside this Primary yet.</div>
            @endif

            <div style="display:flex;gap:8px;align-items:center;padding-top:10px;border-top:1px solid var(--border-color);margin-top:auto;">
                <a href="{{ route('olts.odbs.primary', $pri->id) }}" class="solt-btn primary" style="flex:1;justify-content:center;padding:8px 12px;">
                    Open FATs ({{ $fats->count() }}) <i class="fas fa-arrow-right"></i>
                </a>
                <button type="button" class="solt-btn gr" style="padding:8px 10px;" title="Name Primary Legs"
                    data-id="{{ $pri->id }}" data-name="{{ $pri->name }}" data-total="{{ $pri->total_ports }}" data-role="primary"
                    data-labels="{{ json_encode($labelsMap) }}" data-meta="{{ json_encode($pri->port_meta ?: new \stdClass) }}"
                    data-used="{{ json_encode($usedMap) }}" data-children="{{ json_encode($childrenMap) }}"
                    onclick="openOdbPortsFromBtn(this)"><i class="fas fa-tags"></i></button>
                <button type="button" class="solt-btn gr" style="padding:8px 10px;" title="Edit Primary"
                    data-id="{{ $pri->id }}" data-name="{{ $pri->name }}" data-role="primary" data-type="{{ $pri->splitter_type }}" data-total="{{ $pri->total_ports }}"
                    data-fat-location="{{ $pri->fat_location }}" data-cable="{{ $pri->feeder_cable }}" data-status="{{ $pri->install_status }}"
                    onclick="openEditOdbModal(this)"><i class="fas fa-pen"></i></button>
                <form action="{{ route('olts.odbs.destroy', $pri->id) }}" method="POST" onsubmit="return confirm('Delete Primary splitter {{ $pri->name }}?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="solt-btn rd" style="padding:8px 10px;" title="Delete Primary"><i class="fas fa-trash"></i></button>
                </form>
            </div>
        </div>
    @endforeach

    @foreach($ponsMissingPrimary as $mp)
        <div class="solt-card-pad pri-card" data-search="{{ strtolower(($selectedOlt->name ?? '') . ' pon ' . $mp->port_number . ' ' . $mp->name) }}" style="border-style:dashed;opacity:.9;display:flex;flex-direction:column;gap:10px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="solt-pill gray" style="font-family:monospace;">PON {{ $mp->port_number }} &bull; {{ $mp->name }}</span>
                <span class="solt-pill y">No Primary Yet</span>
            </div>
            <div style="font-size:12.5px;color:var(--text-secondary);">Configure a 1:8 or 1:16 Primary Splitter on PON {{ $mp->port_number }} to connect FAT boxes under it.</div>
            <div style="display:flex;gap:8px;margin-top:auto;">
                <button type="button" class="solt-btn gn" style="flex:1;justify-content:center;padding:8px 12px;" onclick="openAddPrimaryForPon({{ $selectedOlt->id }}, {{ $mp->id }})">
                    <i class="fas fa-plus"></i> Setup Primary on PON {{ $mp->port_number }}
                </button>
            </div>
        </div>
    @endforeach
</div>
@else
<div class="solt-card-pad" style="text-align:center;padding:40px 20px;margin-bottom:24px;">
    <div style="font-size:15px;font-weight:700;color:var(--text-primary);margin-bottom:6px;">No Primary Splitters on {{ $selectedOlt->name ?? 'this OLT' }} yet</div>
    <p style="font-size:13px;color:var(--text-secondary);margin:0 0 14px;">
        @if($selectedOltPorts->isEmpty())
            First add PON ports above matching your OLT capacity, then add Primary Splitters.
        @else
            Click <strong>Add Primary Splitter</strong> to add a Primary (`1:8`, `1:16`, or custom ports) on a PON port, then click it to add its FAT boxes.
        @endif
    </p>
    @if($selectedOltPorts->isNotEmpty())
        <button type="button" class="solt-btn primary" onclick="openAddPrimaryModal()"><i class="fas fa-plus"></i> Add First Primary Splitter</button>
    @endif
</div>
@endif

@if($unlinkedFats->isNotEmpty())
<div class="solt-card-pad" style="margin-bottom:20px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
        <span style="font-size:14px;font-weight:700;color:var(--accent-amber);"><i class="fas fa-unlink" style="margin-right:6px;"></i>Unassigned FAT Boxes ({{ $unlinkedFats->count() }})</span>
        <span style="font-size:12px;color:var(--text-secondary);">Not linked to a Primary splitter yet — click Edit to attach one.</span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:10px;">
        @foreach($unlinkedFats as $uf)
            <div style="padding:10px 12px;border-radius:8px;border:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <div>
                    <div style="font-weight:700;font-size:13px;">{{ $uf->fat_name ?: $uf->name }} <span class="solt-pill b">{{ $uf->splitter_type }}</span></div>
                    <div style="font-size:11.5px;color:var(--text-secondary);">{{ $uf->olt->name ?? '' }} • PON {{ $uf->ponPort->port_number ?? '—' }}</div>
                </div>
                <div style="display:flex;gap:5px;">
                    <button type="button" class="solt-btn yl" style="padding:5px 9px;"
                        data-id="{{ $uf->id }}" data-name="{{ $uf->name }}" data-role="fat" data-type="{{ $uf->splitter_type }}" data-total="{{ $uf->total_ports }}"
                        data-parent="{{ $uf->parent_id }}" data-parent-port="{{ $uf->parent_port }}" data-fat-name="{{ $uf->fat_name }}"
                        data-fat-location="{{ $uf->fat_location }}" data-cable="{{ $uf->feeder_cable }}" data-status="{{ $uf->install_status }}"
                        onclick="openEditOdbModal(this)">Attach</button>
                    <form action="{{ route('olts.odbs.destroy', $uf->id) }}" method="POST" onsubmit="return confirm('Delete {{ $uf->name }}?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="solt-btn rd" style="padding:5px 8px;"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<!-- Clean Modal: Add Primary Splitter -->
<div id="addPrimaryModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:500px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h3 style="margin:0;"><i class="fas fa-code-branch" style="color:var(--accent-purple);margin-right:7px;"></i>Add Primary Splitter</h3>
            <button type="button" onclick="document.getElementById('addPrimaryModal').classList.remove('show')" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('olts.odbs.store') }}" method="POST" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <input type="hidden" name="splitter_role" value="primary">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                    <label class="solt-label">1. OLT</label>
                    <select name="olt_id" id="apm-olt" class="solt-select" onchange="apmOltChanged()" required>
                        @foreach($olts as $o)
                            <option value="{{ $o->id }}" {{ ($selectedOlt && $selectedOlt->id === $o->id) ? 'selected' : '' }}>{{ $o->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="solt-label">2. PON Port</label>
                    <select name="pon_port_id" id="apm-pon" class="solt-select" onchange="apmPonChanged()" required></select>
                </div>
            </div>
            <div>
                <label class="solt-label">3. Primary Splitter Name / Code</label>
                <input type="text" name="name" id="apm-name" class="solt-input" placeholder="e.g. ABS0101 or ABSNET01" oninput="window.__apmNameEdited=true;apmUpdateChildHint();" required>
                <div id="apm-fat-preview" style="font-size:11.5px;color:var(--accent-blue);margin-top:4px;"></div>
            </div>
            <div>
                <label class="solt-label">4. Primary Split Ratio</label>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:7px;">
                    @foreach(['1:4', '1:8', '1:16', '1:32'] as $qr)
                        <button type="button" class="solt-btn {{ $qr === '1:16' ? 'bl' : 'gr' }} apm-qratio" data-ratio="{{ $qr }}" style="padding:4px 10px;font-size:11.5px;" onclick="apmPickQuickRatio('{{ $qr }}')">{{ $qr }}</button>
                    @endforeach
                </div>
                <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:10px;">
                    <div>
                        <select name="splitter_type" id="apm-ratio" class="solt-select" onchange="if(this.value)document.getElementById('apm-manual').value='';apmUpdateChildHint();">
                            @foreach($allRatios as $r)
                                <option value="{{ $r }}" {{ $r === '1:16' ? 'selected' : '' }}>{{ $r }} ({{ \App\Services\AirtelFibreArchitecture::ratioDenominator($r) }} legs)</option>
                            @endforeach
                            <option value="">Custom ports →</option>
                        </select>
                    </div>
                    <div>
                        <input type="number" name="manual_ports" id="apm-manual" min="1" max="64" class="solt-input" placeholder="Or custom ports (e.g. 12)" oninput="apmUpdateChildHint()">
                    </div>
                </div>
            </div>
            <div style="padding:10px 11px;border-radius:9px;border:1px dashed var(--border-color);background:rgba(56,189,248,.04);">
                <label class="solt-label" style="color:var(--accent-blue);">5. Also Auto-Add FAT Splitters Now? (Optional)</label>
                <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:10px;">
                    <div>
                        <input type="number" name="auto_fat_count" id="apm-autofat-cnt" min="0" max="64" value="0" class="solt-input" placeholder="0 = add later" oninput="apmUpdateChildHint()">
                    </div>
                    <div>
                        <select name="auto_fat_type" id="apm-autofat-type" class="solt-select" onchange="apmUpdateChildHint()">
                            <option value="1:4">FAT Splitter: 1:4 (4 ports)</option>
                            <option value="1:8" selected>FAT Splitter: 1:8 (8 ports)</option>
                            <option value="1:16">FAT Splitter: 1:16 (16 ports)</option>
                            <option value="1:32">FAT Splitter: 1:32 (32 ports)</option>
                        </select>
                    </div>
                </div>
                <div id="apm-autofat-hint" style="font-size:11px;color:var(--text-secondary);margin-top:5px;">Leave 0 to add FATs individually on Leg 1..N later.</div>
            </div>
            <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:10px;">
                <div><label class="solt-label">JC / FDT Location (Optional)</label><input type="text" name="fat_location" class="solt-input" placeholder="e.g. Main Chowk Pole 2"></div>
                <div><label class="solt-label">Status</label><select name="install_status" class="solt-select"><option value="installed">Installed</option><option value="not_installed">Planned</option></select></div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:6px;">
                <button type="button" class="solt-btn gr" onclick="document.getElementById('addPrimaryModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="solt-btn primary"><i class="fas fa-save"></i> Create Primary</button>
            </div>
        </form>
    </div>
</div>

<!-- Shared Edit Ratio & Splitter Modal -->
<div id="editOdbModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:520px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h3 style="margin:0;"><i class="fas fa-sliders-h" style="color:var(--accent-amber);margin-right:7px;"></i>Edit Splitter</h3>
            <button type="button" onclick="document.getElementById('editOdbModal').classList.remove('show')" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <form id="editOdbForm" method="POST" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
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
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                    <label class="solt-label">Role</label>
                    <select name="splitter_role" id="eom-role" class="solt-select" onchange="document.getElementById('eom-parent-row').style.display = this.value === 'primary' ? 'none' : 'grid';">
                        <option value="primary">Primary Splitter</option>
                        <option value="fat">Secondary / FAT Box</option>
                    </select>
                </div>
                <div><label class="solt-label">Status</label><select name="install_status" id="eom-status" class="solt-select"><option value="installed">Installed</option><option value="not_installed">Planned</option></select></div>
            </div>
            <div id="eom-parent-row" style="display:grid;grid-template-columns:1.6fr 95px;gap:10px;">
                <div>
                    <label class="solt-label">Inside Primary</label>
                    <select name="parent_id" id="eom-parent" class="solt-select">
                        <option value="">— None —</option>
                        @foreach($allPrimaries as $pr)<option value="{{ $pr->id }}">{{ $pr->olt->name ?? '' }} • PON {{ $pr->ponPort->port_number ?? '?' }} • {{ $pr->name }} ({{ $pr->splitter_type }})</option>@endforeach
                    </select>
                </div>
                <div><label class="solt-label">Leg #</label><input type="number" name="parent_port" id="eom-parent-port" min="1" max="64" class="solt-input"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">FAT Label</label><input type="text" name="fat_name" id="eom-fat-name" class="solt-input"></div>
                <div><label class="solt-label">Cable / Feeder</label><input type="text" name="feeder_cable" id="eom-cable" class="solt-input"></div>
            </div>
            <div><label class="solt-label">Location</label><input type="text" name="fat_location" id="eom-fat-location" class="solt-input"></div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:6px;">
                <button type="button" class="solt-btn gr" onclick="document.getElementById('editOdbModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="solt-btn primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

@include('olts.partials.odb-ports-modal')

<script>
window.__portsByOlt = @json($portsByOltJs);

function filterPrimaries() {
    var q = (document.getElementById('priSearch').value || '').toLowerCase();
    document.querySelectorAll('#primaryGrid .pri-card').forEach(function (c) {
        c.style.display = (!q || (c.dataset.search || '').indexOf(q) !== -1) ? 'flex' : 'none';
    });
}

function apmPad2(n) {
    return String(n).padStart(2, '0');
}

function apmPickQuickRatio(r) {
    document.getElementById('apm-ratio').value = r;
    document.getElementById('apm-manual').value = '';
    document.querySelectorAll('.apm-qratio').forEach(function (b) {
        b.classList.toggle('bl', b.dataset.ratio === r);
        b.classList.toggle('gr', b.dataset.ratio !== r);
    });
    apmUpdateChildHint();
}

function apmUpdateChildHint() {
    var v = (document.getElementById('apm-name').value || '').trim();
    var el = document.getElementById('apm-fat-preview');
    var afCnt = parseInt((document.getElementById('apm-autofat-cnt') && document.getElementById('apm-autofat-cnt').value) || '0', 10) || 0;
    var afType = (document.getElementById('apm-autofat-type') && document.getElementById('apm-autofat-type').value) || '1:8';
    var afEl = document.getElementById('apm-autofat-hint');
    if (el) {
        el.textContent = !v
            ? 'Child FATs inside this Primary will append 01, 02, 03… automatically.'
            : ('Child FATs will auto-number as: ' + v + '01, ' + v + '02, ' + v + '03…');
    }
    if (afEl) {
        if (afCnt > 0 && v) {
            afEl.style.color = '#4ade80';
            afEl.textContent = 'Will create ' + afCnt + ' FAT box(es) (' + v + '01..' + v + apmPad2(afCnt) + ') with ' + afType + ' splitter inside each.';
        } else {
            afEl.style.color = 'var(--text-secondary)';
            afEl.textContent = 'Leave 0 to add FATs individually on Leg 1..N later.';
        }
    }
}

function apmPonChanged() {
    var oid = document.getElementById('apm-olt').value;
    var pid = document.getElementById('apm-pon').value;
    var list = (window.__portsByOlt && oid && window.__portsByOlt[oid]) ? window.__portsByOlt[oid] : [];
    var meta = null;
    for (var i = 0; i < list.length; i++) {
        if (String(list[i].id) === String(pid)) {
            meta = list[i];
            break;
        }
    }
    if (meta && !window.__apmNameEdited) {
        var code = (meta.olt_code || 'ABS') + apmPad2(meta.num || 1) + apmPad2((meta.pri_count || 0) + 1);
        document.getElementById('apm-name').value = code;
    }
    apmUpdateChildHint();
}

function apmOltChanged() {
    var oid = document.getElementById('apm-olt').value;
    var ponSel = document.getElementById('apm-pon');
    var list = (window.__portsByOlt && oid && window.__portsByOlt[oid]) ? window.__portsByOlt[oid] : [];
    ponSel.innerHTML = '';
    if (!list.length) {
        var empty = document.createElement('option');
        empty.value = '';
        empty.textContent = 'No PON ports added on this OLT yet';
        ponSel.appendChild(empty);
        apmPonChanged();
        return;
    }
    var activePon = '{{ $activePonId }}';
    list.forEach(function (p) {
        var o = document.createElement('option');
        o.value = p.id;
        o.textContent = 'PON ' + p.num + (p.desc ? ' — ' + p.desc : '') + ' (' + p.name + ')';
        if (activePon && String(p.id) === String(activePon)) o.selected = true;
        ponSel.appendChild(o);
    });
    apmPonChanged();
}

function openAddPrimaryModal() {
    window.__apmNameEdited = false;
    apmOltChanged();
    document.getElementById('addPrimaryModal').classList.add('show');
    setTimeout(function () { document.getElementById('apm-name').focus(); }, 60);
}

function openAddPrimaryForPon(oltId, ponPortId) {
    window.__apmNameEdited = false;
    var oltSel = document.getElementById('apm-olt');
    if (oltSel && oltId) oltSel.value = String(oltId);
    apmOltChanged();
    var ponSel = document.getElementById('apm-pon');
    if (ponSel && ponPortId) ponSel.value = String(ponPortId);
    apmPonChanged();
    document.getElementById('addPrimaryModal').classList.add('show');
    setTimeout(function () { document.getElementById('apm-name').focus(); }, 60);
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
    document.getElementById('eom-role').value = d.role || 'fat';
    document.getElementById('eom-status').value = d.status || 'not_installed';
    document.getElementById('eom-parent').value = d.parent || '';
    document.getElementById('eom-parent-port').value = d.parentPort || '';
    document.getElementById('eom-fat-name').value = d.fatName || '';
    document.getElementById('eom-fat-location').value = d.fatLocation || '';
    document.getElementById('eom-cable').value = d.cable || '';
    document.getElementById('eom-parent-row').style.display = (d.role === 'primary') ? 'none' : 'grid';
    document.getElementById('editOdbModal').classList.add('show');
}
</script>
@endsection
