@extends('layouts.app')

@section('title', 'SmartOLT Settings â€” Profiles, Zones, ONU Types')

@section('content')
@include('olts.partials.nav')

<div style="margin-bottom:16px;">
    <h1 style="font-size:24px;font-weight:800;color:var(--text-primary);margin:0;">SmartOLT Global Settings</h1>
    <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Manage Zones, Speed / T-CONT Profiles, ONU Hardware Types, Service VLANs, Authorization Presets, and OLT Backups</p>
</div>

<!-- Settings Sub-Tabs -->
<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:18px;background:var(--card-bg);padding:6px;border-radius:10px;border:1px solid var(--border-color);">
    @foreach([
        'zones' => ['Zones', 'fa-map-marked-alt'],
        'profiles' => ['Speed Profiles', 'fa-tachometer-alt'],
        'onu-types' => ['ONU Types', 'fa-router'],
        'vlans' => ['VLANs', 'fa-sitemap'],
        'presets' => ['Auth Presets', 'fa-magic'],
        'backups' => ['OLT Backups', 'fa-archive'],
        'automation' => ['Safety & Automation', 'fa-shield-alt'],
        'audit' => ['Command Audit', 'fa-clipboard-list'],
    ] as $tk => [$tl, $ti])
        <a href="{{ route('olts.settings', ['tab' => $tk]) }}" class="solt-nav-link {{ $tab === $tk ? 'active' : '' }}">
            <i class="fas {{ $ti }}"></i> {{ $tl }}
        </a>
    @endforeach
</div>

@if($tab === 'zones')
<div style="display:grid;grid-template-columns:1fr 2fr;gap:18px;align-items:start;">
    <div class="solt-card-pad">
        <h3 style="margin:0 0 12px;font-size:15px;font-weight:700;">Add District / Distribution Zone</h3>
        <form action="{{ route('olts.settings.zones.store') }}" method="POST" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
            <div><label class="solt-label">District Name</label><input type="text" name="district" class="solt-input" placeholder="e.g. Pulwama, Shopian, Anantnag"></div>
            <div><label class="solt-label">Zone / Area Name</label><input type="text" name="name" class="solt-input" required placeholder="e.g. Pulwama North"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">Code</label><input type="text" name="code" class="solt-input" placeholder="PUL-N"></div>
                <div><label class="solt-label">Default VLAN</label><input type="number" name="default_vlan" class="solt-input" value="4002"></div>
            </div>
            <div><label class="solt-label">Description</label><input type="text" name="description" class="solt-input"></div>
            <div>
                <label class="solt-label">Assign OLTs to this District Zone (Optional)</label>
                <div style="max-height:95px;overflow-y:auto;padding:8px;border:1px solid var(--border-color);border-radius:8px;display:flex;flex-direction:column;gap:5px;">
                    @foreach($olts as $zo)
                        <label style="display:flex;align-items:center;gap:7px;font-size:12px;cursor:pointer;">
                            <input type="checkbox" name="olt_ids[]" value="{{ $zo->id }}">
                            <span>{{ $zo->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="solt-label">Assign Engineers (Optional)</label>
                <div style="max-height:95px;overflow-y:auto;padding:8px;border:1px solid var(--border-color);border-radius:8px;display:flex;flex-direction:column;gap:5px;">
                    @foreach(($engineers ?? []) as $ze)
                        <label style="display:flex;align-items:center;gap:7px;font-size:12px;cursor:pointer;">
                            <input type="checkbox" name="engineer_ids[]" value="{{ $ze->id }}">
                            <span>{{ $ze->full_name ?: $ze->username }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <button type="submit" class="solt-btn primary" style="justify-content:center;">Create District Zone</button>
        </form>
    </div>
    <div class="solt-card">
        <table class="solt-table">
            <thead><tr><th>District</th><th>Zone / Area</th><th>OLTs in Zone</th><th>Engineers</th><th>Default VLAN</th><th>ODBs / ONUs</th><th></th></tr></thead>
            <tbody>
                @foreach($zones as $z)
                    @php
                        $zOltIds = $z->olts->pluck('id')->map(fn($v)=>(int)$v)->values()->all();
                        $zEngIds = $z->engineers->pluck('id')->map(fn($v)=>(int)$v)->values()->all();
                    @endphp
                    <tr>
                        <td><span class="solt-pill b">{{ $z->district ?: ($z->city ?: '—') }}</span></td>
                        <td><strong>{{ $z->name }}</strong><div style="font-size:11px;font-family:monospace;color:var(--text-secondary);">{{ $z->code ?? '—' }}</div></td>
                        <td>
                            @forelse($z->olts as $zo)
                                <span class="solt-pill g" style="font-size:10.5px;padding:1px 7px;">{{ $zo->name }}</span>
                            @empty
                                <span style="font-size:11.5px;color:var(--text-secondary);">None</span>
                            @endforelse
                        </td>
                        <td>
                            @forelse($z->engineers as $ze)
                                <span class="solt-pill p" style="font-size:10.5px;padding:1px 7px;">{{ $ze->full_name ?: $ze->username }}</span>
                            @empty
                                <span style="font-size:11.5px;color:var(--text-secondary);">—</span>
                            @endforelse
                        </td>
                        <td style="font-family:monospace;">{{ $z->default_vlan ?? '—' }}</td>
                        <td>{{ $z->odbs_count }} / {{ $z->onus_count }}</td>
                        <td style="text-align:right;white-space:nowrap;">
                            <button type="button" class="solt-btn gr" style="padding:4px 8px;" title="Edit District Zone"
                                data-id="{{ $z->id }}"
                                data-name="{{ $z->name }}"
                                data-district="{{ $z->district ?: $z->city }}"
                                data-code="{{ $z->code }}"
                                data-vlan="{{ $z->default_vlan }}"
                                data-desc="{{ $z->description }}"
                                data-olts="{{ json_encode($zOltIds) }}"
                                data-engineers="{{ json_encode($zEngIds) }}"
                                onclick="openEditZoneModal(this)"><i class="fas fa-pen"></i></button>
                            <form action="{{ route('olts.settings.zones.destroy', $z->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete zone?');">@csrf @method('DELETE')<button class="solt-btn rd" style="padding:4px 8px;"><i class="fas fa-trash"></i></button></form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div id="editZoneModal" class="solt-modal-bg">
    <div class="solt-modal" style="width:520px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h3 style="margin:0;"><i class="fas fa-map-marked-alt" style="color:var(--accent-blue);margin-right:7px;"></i>Edit District / Zone</h3>
            <button type="button" onclick="document.getElementById('editZoneModal').classList.remove('show')" style="background:none;border:none;color:var(--text-secondary);font-size:18px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <form id="editZoneForm" method="POST" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
            <input type="hidden" name="olt_ids_submitted" value="1">
            <input type="hidden" name="engineer_ids_submitted" value="1">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">District</label><input type="text" name="district" id="ez-district" class="solt-input"></div>
                <div><label class="solt-label">Zone / Area Name</label><input type="text" name="name" id="ez-name" class="solt-input" required></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">Code</label><input type="text" name="code" id="ez-code" class="solt-input"></div>
                <div><label class="solt-label">Default VLAN</label><input type="number" name="default_vlan" id="ez-vlan" class="solt-input"></div>
            </div>
            <div><label class="solt-label">Description</label><input type="text" name="description" id="ez-desc" class="solt-input"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                    <label class="solt-label">OLTs in this Zone</label>
                    <div style="max-height:115px;overflow-y:auto;padding:8px;border:1px solid var(--border-color);border-radius:8px;display:flex;flex-direction:column;gap:5px;">
                        @foreach($olts as $zo)
                            <label style="display:flex;align-items:center;gap:7px;font-size:12px;cursor:pointer;">
                                <input type="checkbox" class="ez-olt-cb" name="olt_ids[]" value="{{ $zo->id }}">
                                <span>{{ $zo->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="solt-label">Assigned Engineers</label>
                    <div style="max-height:115px;overflow-y:auto;padding:8px;border:1px solid var(--border-color);border-radius:8px;display:flex;flex-direction:column;gap:5px;">
                        @foreach(($engineers ?? []) as $ze)
                            <label style="display:flex;align-items:center;gap:7px;font-size:12px;cursor:pointer;">
                                <input type="checkbox" class="ez-eng-cb" name="engineer_ids[]" value="{{ $ze->id }}">
                                <span>{{ $ze->full_name ?: $ze->username }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:6px;">
                <button type="button" class="solt-btn gr" onclick="document.getElementById('editZoneModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="solt-btn primary"><i class="fas fa-save"></i> Save District Zone</button>
            </div>
        </form>
    </div>
</div>
<script>
function openEditZoneModal(btn) {
    var d = btn.dataset;
    document.getElementById('editZoneForm').action = '{{ url('/olts/settings/zones') }}/' + d.id + '/update';
    document.getElementById('ez-district').value = d.district || '';
    document.getElementById('ez-name').value = d.name || '';
    document.getElementById('ez-code').value = d.code || '';
    document.getElementById('ez-vlan').value = d.vlan || '';
    document.getElementById('ez-desc').value = d.desc || '';
    var olts = []; try { olts = JSON.parse(d.olts || '[]'); } catch(e) {}
    var engs = []; try { engs = JSON.parse(d.engineers || '[]'); } catch(e) {}
    document.querySelectorAll('.ez-olt-cb').forEach(function (c) { c.checked = olts.indexOf(Number(c.value)) !== -1; });
    document.querySelectorAll('.ez-eng-cb').forEach(function (c) { c.checked = engs.indexOf(Number(c.value)) !== -1; });
    document.getElementById('editZoneModal').classList.add('show');
}
</script>
@elseif($tab === 'profiles')
<div style="display:grid;grid-template-columns:1fr 2fr;gap:18px;align-items:start;">
    <div class="solt-card-pad">
        <h3 style="margin:0 0 12px;font-size:15px;font-weight:700;">Add Speed / T-CONT Profile</h3>
        <form action="{{ route('olts.settings.profiles.store') }}" method="POST" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
            <div><label class="solt-label">Profile Name</label><input type="text" name="name" class="solt-input" required placeholder="e.g. 150M"></div>
            <div><label class="solt-label">OLT CLI Profile Name</label><input type="text" name="olt_profile_name" class="solt-input" placeholder="e.g. HSI_150M"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">Direction</label><select name="direction" class="solt-select"><option value="both">Both</option><option value="download">Download</option><option value="upload">Upload</option></select></div>
                <div><label class="solt-label">Traffic Type</label><select name="traffic_type" class="solt-select"><option value="internet">Internet</option><option value="iptv">IPTV</option><option value="voip">VoIP</option><option value="tr069">TR-069</option></select></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">PON Type</label><select name="pon_type" class="solt-select"><option value="any">Any</option><option value="gpon">GPON</option><option value="xg">XG-PON</option><option value="xgs">XGS-PON</option></select></div>
                <div><label class="solt-label">T-CONT Type</label><select name="tcont_type" class="solt-select"><option value="4" selected>Type 4 (Best Effort)</option><option value="3">Type 3</option><option value="2">Type 2</option><option value="1">Type 1</option></select></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                <div><label class="solt-label">CIR (kbps)</label><input type="number" name="cir_kbps" value="1024" class="solt-input"></div>
                <div><label class="solt-label">AIR (kbps)</label><input type="number" name="air_kbps" value="10240" class="solt-input"></div>
                <div><label class="solt-label">EIR / Max</label><input type="number" name="eir_kbps" value="153600" class="solt-input" required></div>
            </div>
            <label style="font-size:12.5px;display:flex;align-items:center;gap:6px;"><input type="checkbox" name="is_default" value="1"> Set as default profile</label>
            <button type="submit" class="solt-btn primary" style="justify-content:center;">Create Speed Profile</button>
        </form>
    </div>
    <div class="solt-card">
        <table class="solt-table">
            <thead><tr><th>Name</th><th>OLT Profile</th><th>Direction / Type</th><th>CIR / AIR / EIR (kbps)</th><th>T-CONT</th><th></th></tr></thead>
            <tbody>
                @foreach($speedProfiles as $sp)
                    <tr>
                        <td><strong>{{ $sp->name }}</strong> @if($sp->is_default)<span class="solt-pill g">Default</span>@endif</td>
                        <td style="font-family:monospace;color:var(--accent-blue);">{{ $sp->olt_profile_name }}</td>
                        <td>{{ ucfirst($sp->direction) }} â€¢ {{ strtoupper($sp->traffic_type) }}</td>
                        <td style="font-family:monospace;font-size:12px;">{{ number_format($sp->cir_kbps) }} / {{ number_format($sp->air_kbps) }} / <strong>{{ number_format($sp->eir_kbps) }}</strong></td>
                        <td>Type {{ $sp->tcont_type }}</td>
                        <td style="text-align:right;"><form action="{{ route('olts.settings.profiles.destroy', $sp->id) }}" method="POST">@csrf @method('DELETE')<button class="solt-btn rd" style="padding:4px 8px;"><i class="fas fa-trash"></i></button></form></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@elseif($tab === 'onu-types')
<div style="display:grid;grid-template-columns:1fr 2fr;gap:18px;align-items:start;">
    <div class="solt-card-pad">
        <h3 style="margin:0 0 12px;font-size:15px;font-weight:700;">Add ONU Model Type</h3>
        <form action="{{ route('olts.settings.onu-types.store') }}" method="POST" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
            <div><label class="solt-label">Model Name</label><input type="text" name="name" class="solt-input" required placeholder="e.g. Nokia G-2425G-B"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">Vendor</label><input type="text" name="vendor" class="solt-input" required placeholder="Nokia / Huawei"></div>
                <div><label class="solt-label">SN Prefix Hint</label><input type="text" name="default_profile_hint" class="solt-input" placeholder="ALCL / HWTC"></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">PON Type</label><select name="pon_type" class="solt-select"><option value="GPON">GPON</option><option value="EPON">EPON</option><option value="XGS-PON">XGS-PON</option></select></div>
                <div><label class="solt-label">Capability</label><select name="capability" class="solt-select"><option value="Bridge/Route">Bridge/Route</option><option value="Bridge">Bridge Only</option><option value="Route">Route Only</option></select></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                <div><label class="solt-label">ETH Ports</label><input type="number" name="ethernet_ports" value="4" class="solt-input"></div>
                <div><label class="solt-label">Wi-Fi SSIDs</label><input type="number" name="wifi_ssids" value="2" class="solt-input"></div>
                <div><label class="solt-label">VoIP Ports</label><input type="number" name="voip_ports" value="1" class="solt-input"></div>
            </div>
            <label style="font-size:12.5px;display:flex;align-items:center;gap:6px;"><input type="checkbox" name="has_catv" value="1"> Supports CATV RF</label>
            <button type="submit" class="solt-btn primary" style="justify-content:center;">Add ONU Type</button>
        </form>
    </div>
    <div class="solt-card">
        <table class="solt-table">
            <thead><tr><th>Model</th><th>Vendor / Prefix</th><th>Ports (ETH/WiFi/VoIP)</th><th>Mode</th><th>ONUs</th><th></th></tr></thead>
            <tbody>
                @foreach($onuTypes as $t)
                    <tr>
                        <td><strong>{{ $t->name }}</strong></td>
                        <td>{{ $t->vendor }} <span style="font-family:monospace;color:var(--text-secondary);">({{ $t->default_profile_hint ?? 'â€”' }})</span></td>
                        <td>{{ $t->ethernet_ports }} LAN â€¢ {{ $t->wifi_ssids }} WiFi â€¢ {{ $t->voip_ports }} VoIP {{ $t->has_catv ? 'â€¢ CATV' : '' }}</td>
                        <td><span class="solt-pill p">{{ $t->capability }}</span></td>
                        <td>{{ $t->onus_count }}</td>
                        <td style="text-align:right;"><form action="{{ route('olts.settings.onu-types.destroy', $t->id) }}" method="POST">@csrf @method('DELETE')<button class="solt-btn rd" style="padding:4px 8px;"><i class="fas fa-trash"></i></button></form></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@elseif($tab === 'vlans')
<div style="display:grid;grid-template-columns:1fr 2fr;gap:18px;align-items:start;">
    <div class="solt-card-pad">
        <h3 style="margin:0 0 12px;font-size:15px;font-weight:700;">Add Service VLAN</h3>
        <form action="{{ route('olts.settings.vlans.store') }}" method="POST" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">VLAN ID</label><input type="number" name="vlan_id" class="solt-input" required min="1" max="4094"></div>
                <div><label class="solt-label">S-VLAN (QinQ Opt)</label><input type="number" name="svlan" class="solt-input" min="1" max="4094"></div>
            </div>
            <div><label class="solt-label">VLAN Name</label><input type="text" name="name" class="solt-input" required placeholder="e.g. FTTH-PPPoE"></div>
            <div><label class="solt-label">Scope OLT</label><select name="olt_id" class="solt-select"><option value="">Global (All OLTs)</option>@foreach($olts as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
            <div><label class="solt-label">Service Type</label><select name="service_type" class="solt-select"><option value="internet">Internet</option><option value="management">TR-069 / Mgmt</option><option value="iptv">IPTV</option><option value="voip">VoIP</option></select></div>
            <div style="display:flex;gap:14px;font-size:12.5px;">
                <label><input type="checkbox" name="dhcp_snooping" value="1" checked> DHCP Snooping</label>
                <label><input type="checkbox" name="igmp_snooping" value="1"> IGMP Snooping</label>
            </div>
            <button type="submit" class="solt-btn primary" style="justify-content:center;">Save VLAN</button>
        </form>
    </div>
    <div class="solt-card">
        <table class="solt-table">
            <thead><tr><th>VLAN ID</th><th>Name</th><th>OLT Scope</th><th>Service</th><th>Features</th><th></th></tr></thead>
            <tbody>
                @foreach($vlans as $v)
                    <tr>
                        <td><span class="solt-pill b" style="font-family:monospace;">{{ $v->vlan_id }}</span></td>
                        <td><strong>{{ $v->name }}</strong></td>
                        <td>{{ $v->olt->name ?? 'Global' }}</td>
                        <td>{{ strtoupper($v->service_type) }}</td>
                        <td style="font-size:11.5px;color:var(--text-secondary);">{{ $v->dhcp_snooping ? 'DHCP-Snoop ' : '' }}{{ $v->igmp_snooping ? 'IGMP ' : '' }}{{ $v->svlan ? 'S-VLAN:' . $v->svlan : '' }}</td>
                        <td style="text-align:right;"><form action="{{ route('olts.settings.vlans.destroy', $v->id) }}" method="POST">@csrf @method('DELETE')<button class="solt-btn rd" style="padding:4px 8px;"><i class="fas fa-trash"></i></button></form></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@elseif($tab === 'presets')
<div style="display:grid;grid-template-columns:1fr 2fr;gap:18px;align-items:start;">
    <div class="solt-card-pad">
        <h3 style="margin:0 0 12px;font-size:15px;font-weight:700;">Create Authorization Preset</h3>
        <form action="{{ route('olts.settings.presets.store') }}" method="POST" style="display:flex;flex-direction:column;gap:11px;">
            @csrf
            <div><label class="solt-label">Preset Name</label><input type="text" name="name" class="solt-input" required placeholder="e.g. Pulwama Standard 50M PPPoE"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">Zone</label><select name="zone_id" class="solt-select"><option value="">Any</option>@foreach($zones as $z)<option value="{{ $z->id }}">{{ $z->name }}</option>@endforeach</select></div>
                <div><label class="solt-label">ONU Type</label><select name="onu_type_id" class="solt-select"><option value="">Any</option>@foreach($onuTypes as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                <div><label class="solt-label">Mode</label><select name="connection_mode" class="solt-select"><option value="Route">Route</option><option value="Bridge">Bridge</option></select></div>
                <div><label class="solt-label">WAN</label><select name="wan_mode" class="solt-select"><option value="pppoe">PPPoE</option><option value="dhcp">DHCP</option><option value="bridge">Bridge</option></select></div>
                <div><label class="solt-label">VLAN</label><input type="number" name="vlan_id" value="4002" class="solt-input" required></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div><label class="solt-label">Down Profile</label><select name="download_profile" class="solt-select">@foreach($speedProfiles as $sp)<option value="{{ $sp->name }}">{{ $sp->name }}</option>@endforeach</select></div>
                <div><label class="solt-label">Up Profile</label><select name="upload_profile" class="solt-select">@foreach($speedProfiles as $sp)<option value="{{ $sp->name }}">{{ $sp->name }}</option>@endforeach</select></div>
            </div>
            <label style="font-size:12.5px;"><input type="checkbox" name="tr069_enabled" value="1" checked> Enable TR-069</label>
            <button type="submit" class="solt-btn primary" style="justify-content:center;">Save Preset</button>
        </form>
    </div>
    <div class="solt-card">
        <table class="solt-table">
            <thead><tr><th>Preset</th><th>Zone / Model</th><th>Mode / WAN</th><th>VLAN</th><th>Speed</th><th></th></tr></thead>
            <tbody>
                @forelse($presets as $pr)
                    <tr>
                        <td><strong>{{ $pr->name }}</strong></td>
                        <td>{{ $pr->zone->name ?? 'Any' }} â€¢ {{ $pr->onuType->name ?? 'Any' }}</td>
                        <td>{{ $pr->connection_mode }} / {{ strtoupper($pr->wan_mode) }}</td>
                        <td style="font-family:monospace;">{{ $pr->vlan_id }}</td>
                        <td style="font-family:monospace;">{{ $pr->download_profile }} / {{ $pr->upload_profile }}</td>
                        <td style="text-align:right;"><form action="{{ route('olts.settings.presets.destroy', $pr->id) }}" method="POST">@csrf @method('DELETE')<button class="solt-btn rd" style="padding:4px 8px;"><i class="fas fa-trash"></i></button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--text-secondary);">No authorization presets configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@elseif($tab === 'backups')
<div class="solt-card">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <h3 style="margin:0;font-size:15px;font-weight:700;">OLT Running Configuration Backups</h3>
        <div style="display:flex;gap:8px;">
            @foreach($olts as $o)
                <form action="{{ route('olts.backups.capture', $o->id) }}" method="POST">@csrf<button class="solt-btn bl"><i class="fas fa-download"></i> Backup {{ $o->name }}</button></form>
            @endforeach
        </div>
    </div>
    <table class="solt-table">
        <thead><tr><th>OLT</th><th>Filename</th><th>Size</th><th>Type</th><th>Captured</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>
            @forelse($backups as $b)
                <tr>
                    <td><strong>{{ $b->olt->name ?? 'OLT' }}</strong></td>
                    <td style="font-family:monospace;">{{ $b->filename }}</td>
                    <td>{{ number_format($b->size_bytes) }} B</td>
                    <td><span class="solt-pill gray">{{ strtoupper($b->backup_type) }}</span></td>
                    <td>{{ $b->created_at->diffForHumans() }}</td>
                    <td style="text-align:right;">
                        <a href="{{ route('olts.backups.download', [$b->olt_id, $b->id]) }}" class="solt-btn bl" data-no-spa><i class="fas fa-file-download"></i> Download</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:26px;color:var(--text-secondary);">No OLT configuration backups captured yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@elseif($tab === 'automation')
@php $canAdmin = Auth::user() && Auth::user()->hasPermission('manage_settings'); $A = $automation; @endphp
<form action="{{ route('olts.settings.automation.update') }}" method="POST" style="display:grid;grid-template-columns:1fr 1fr;gap:18px;align-items:start;">
    @csrf
    <div style="display:flex;flex-direction:column;gap:18px;">
        <div class="solt-card-pad" style="border-color:{{ $A['olt_write_mode'] === 'live' ? 'rgba(239,68,68,.45)' : 'rgba(251,191,36,.45)' }};">
            <h3 style="margin:0 0 6px;font-size:15px;font-weight:700;"><i class="fas fa-shield-alt" style="color:var(--accent-amber);margin-right:7px;"></i>Write Mode (master safety switch)</h3>
            <p style="margin:0 0 12px;font-size:12.5px;color:var(--text-secondary);">In <strong>Dry-run</strong> the panel reads from OLTs but never changes them: every authorize / delete / VLAN / enable / disable is only previewed and logged, and the database is not touched. Switch to <strong>Live</strong> only after testing on a spare ONU.</p>
            <select name="olt_write_mode" class="solt-select" {{ $canAdmin ? '' : 'disabled' }}>
                <option value="dry_run" {{ $A['olt_write_mode'] !== 'live' ? 'selected' : '' }}>Dry-run â€” preview only (SAFE)</option>
                <option value="live" {{ $A['olt_write_mode'] === 'live' ? 'selected' : '' }}>Live â€” apply changes to real OLTs</option>
            </select>
            @if($A['olt_write_mode'] !== 'live')
                <label class="solt-label" style="margin-top:10px;">To enable Live, type LIVE here</label>
                <input type="text" name="confirm_live" class="solt-input" placeholder="LIVE" autocomplete="off" {{ $canAdmin ? '' : 'disabled' }}>
            @endif
            <div style="margin-top:12px;display:flex;flex-direction:column;gap:8px;font-size:12.5px;">
                <label style="display:flex;gap:8px;align-items:flex-start;"><input type="checkbox" name="olt_cli_write_enabled" value="1" {{ $A['olt_cli_write_enabled'] === '1' ? 'checked' : '' }} {{ $canAdmin ? '' : 'disabled' }}> <span>Allow <strong>configuration</strong> commands in the CLI terminal (administrators only; destructive commands also need a typed confirmation). Off = read-only terminal.</span></label>
                <label style="display:flex;gap:8px;align-items:flex-start;"><input type="checkbox" name="olt_allow_unverified_vendors" value="1" {{ $A['olt_allow_unverified_vendors'] === '1' ? 'checked' : '' }} {{ $canAdmin ? '' : 'disabled' }}> <span>Allow writes to vendors whose driver was <strong>never tested on real hardware</strong> (Huawei / ZTE / VSOL / BDCOM). Keep off until verified.</span></label>
            </div>
        </div>

        <div class="solt-card-pad">
            <h3 style="margin:0 0 6px;font-size:15px;font-weight:700;"><i class="fas fa-user-times" style="color:var(--accent-purple);margin-right:7px;"></i>Remove ONT from OLT when a subscriber is deleted</h3>
            <p style="margin:0 0 12px;font-size:12.5px;color:var(--text-secondary);">When a subscriber is deleted in the panel, the ONT linked to that subscriber is queued for removal from the OLT. Before deleting, the panel re-reads the OLT and refuses if the ONT slot now holds a <em>different</em> serial. It obeys the write mode above (in Dry-run the removals just wait in the review list below). Billing is not involved &mdash; suspension/expiry never touches the OLT.</p>
            <label style="display:flex;gap:8px;align-items:center;font-size:13px;margin-bottom:10px;"><input type="checkbox" name="olt_remove_onu_on_subscriber_delete" value="1" {{ $A['olt_remove_onu_on_subscriber_delete'] === '1' ? 'checked' : '' }} {{ $canAdmin ? '' : 'disabled' }}> Remove the ONT from the OLT when its subscriber is deleted</label>
            <div style="max-width:260px;"><label class="solt-label">Max ONTs removed automatically per run</label><input type="number" name="olt_removal_max_per_run" min="1" max="200" value="{{ $A['olt_removal_max_per_run'] }}" class="solt-input" {{ $canAdmin ? '' : 'disabled' }}><div style="font-size:11px;color:var(--text-secondary);margin-top:4px;">More than this waiting at once (e.g. a bulk delete) = nothing is removed automatically; an operator must review and approve.</div></div>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:18px;">
        <div class="solt-card-pad">
            <h3 style="margin:0 0 6px;font-size:15px;font-weight:700;"><i class="fas fa-bell" style="color:var(--accent-red);margin-right:7px;"></i>Alerts (Telegram / SMS / WhatsApp / Email)</h3>
            <p style="margin:0 0 12px;font-size:12.5px;color:var(--text-secondary);">Delivered through <a href="{{ url('/settings/notifications') }}" style="color:var(--accent-blue);">Notification settings</a> (event: <em>OLT &amp; ONU Alerts</em>). Each condition alerts once, reminds periodically, and sends a recovery message.</p>
            <div style="display:flex;flex-direction:column;gap:8px;font-size:13px;margin-bottom:12px;">
                <label style="display:flex;gap:8px;align-items:center;"><input type="checkbox" name="olt_alerts_enabled" value="1" {{ $A['olt_alerts_enabled'] === '1' ? 'checked' : '' }} {{ $canAdmin ? '' : 'disabled' }}> Enable OLT / ONU alerts</label>
                <label style="display:flex;gap:8px;align-items:center;"><input type="checkbox" name="olt_alert_new_onu" value="1" {{ $A['olt_alert_new_onu'] === '1' ? 'checked' : '' }} {{ $canAdmin ? '' : 'disabled' }}> Alert when a new ONU is waiting for authorization</label>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div><label class="solt-label">PON outage: min ONUs down</label><input type="number" name="olt_alert_pon_threshold" min="2" max="64" value="{{ $A['olt_alert_pon_threshold'] }}" class="solt-input" {{ $canAdmin ? '' : 'disabled' }}></div>
                <div><label class="solt-label">OLT unreachable after N failed polls</label><input type="number" name="olt_alert_failures_before_down" min="1" max="20" value="{{ $A['olt_alert_failures_before_down'] }}" class="solt-input" {{ $canAdmin ? '' : 'disabled' }}></div>
                <div><label class="solt-label">Chassis temp limit (Â°C)</label><input type="number" name="olt_alert_temp_c" min="30" max="120" value="{{ $A['olt_alert_temp_c'] }}" class="solt-input" {{ $canAdmin ? '' : 'disabled' }}></div>
                <div><label class="solt-label">CPU limit (%)</label><input type="number" name="olt_alert_cpu_pct" min="30" max="100" value="{{ $A['olt_alert_cpu_pct'] }}" class="solt-input" {{ $canAdmin ? '' : 'disabled' }}></div>
                <div><label class="solt-label">Memory limit (%)</label><input type="number" name="olt_alert_mem_pct" min="30" max="100" value="{{ $A['olt_alert_mem_pct'] }}" class="solt-input" {{ $canAdmin ? '' : 'disabled' }}></div>
                <div><label class="solt-label">Reminder every (minutes)</label><input type="number" name="olt_alert_reminder_minutes" min="5" max="10080" value="{{ $A['olt_alert_reminder_minutes'] }}" class="solt-input" {{ $canAdmin ? '' : 'disabled' }}></div>
            </div>
        </div>

        @if($canAdmin)
            <button type="submit" class="solt-btn primary" style="justify-content:center;padding:12px;"><i class="fas fa-save"></i> Save Safety & Automation Settings</button>
        @else
            <div class="solt-card-pad" style="font-size:12.5px;color:var(--text-secondary);">Only administrators (permission <em>manage_settings</em>) can change these settings.</div>
        @endif

        <div class="solt-card">
            <div style="padding:12px 16px;border-bottom:1px solid var(--border-color);font-weight:700;font-size:14px;">Alert state</div>
            <table class="solt-table">
                <thead><tr><th>Condition</th><th>OLT</th><th>State</th><th>Since</th></tr></thead>
                <tbody>
                    @forelse($alertStates as $as)
                        <tr>
                            <td style="font-family:monospace;font-size:11.5px;">{{ $as->alert_key }}</td>
                            <td>{{ $as->olt->name ?? 'â€”' }}</td>
                            <td><span class="solt-pill {{ $as->active ? 'r' : 'g' }}">{{ $as->active ? 'ACTIVE' : 'resolved' }}</span></td>
                            <td style="font-size:12px;color:var(--text-secondary);">{{ optional($as->active ? $as->first_triggered_at : $as->resolved_at)->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align:center;padding:18px;color:var(--text-secondary);">No alerts have fired yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>

<div class="solt-card" style="margin-top:18px;">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <div style="font-weight:700;font-size:15px;"><i class="fas fa-user-times" style="color:var(--accent-purple);margin-right:7px;"></i>ONTs waiting to be removed from the OLT</div>
            <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">ONTs whose subscriber was deleted. Removal is verified against the OLT and audited.</div>
        </div>
        @if($pendingRemovals->count() > 0)
        <form action="{{ route('olts.removals.process') }}" method="POST" onsubmit="return confirm('Remove {{ $pendingRemovals->count() }} ONT(s) from the OLT now?\n(In Dry-run mode this only shows what would be sent.)');">
            @csrf
            <button type="submit" class="solt-btn rd"><i class="fas fa-trash-alt"></i> Remove all {{ $pendingRemovals->count() }} from OLT now</button>
        </form>
        @endif
    </div>
    <table class="solt-table">
        <thead><tr><th>Deleted subscriber</th><th>ONT</th><th>OLT / Port</th><th>Queued</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody>
            @forelse($pendingRemovals as $pr)
                <tr>
                    <td><strong>{{ $pr->removed_subscriber_name ?: '—' }}</strong></td>
                    <td style="font-family:monospace;">{{ $pr->serial_number }} <span style="color:var(--text-secondary);">#{{ $pr->ont_id }}</span></td>
                    <td>{{ $pr->olt->name ?? '—' }} • <span style="font-family:monospace;">{{ $pr->pon_port }}</span></td>
                    <td style="font-size:12px;">{{ optional($pr->removal_requested_at)->diffForHumans() }}</td>
                    <td style="font-size:12px;">
                        @if($pr->removal_last_error)<span style="color:var(--accent-amber);">{{ $pr->removal_last_error }}</span>@else<span style="color:var(--text-secondary);">waiting</span>@endif
                        @if($pr->removal_attempts > 0)<div style="color:var(--text-secondary);">attempts: {{ $pr->removal_attempts }}</div>@endif
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <form action="{{ route('olts.removals.process') }}" method="POST" style="display:inline;">@csrf<input type="hidden" name="onu_ids[]" value="{{ $pr->id }}"><button class="solt-btn rd" title="Delete this ONT from the OLT"><i class="fas fa-trash-alt"></i> Remove</button></form>
                        <form action="{{ route('olts.removals.cancel', $pr->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Keep this ONT on the OLT?');">@csrf<button class="solt-btn gr" title="Keep on OLT (stop queueing)"><i class="fas fa-times"></i> Keep</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;padding:22px;color:var(--text-secondary);">Nothing waiting. When a subscriber that has a linked ONU is deleted, the ONT appears here (and is removed automatically in Live mode).</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@elseif($tab === 'audit')
<div class="solt-card">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border-color);font-weight:700;">Every configuration command (live, dry-run or blocked) â€” newest first</div>
    <div style="overflow-x:auto;">
    <table class="solt-table">
        <thead><tr><th>Time</th><th>OLT</th><th>User</th><th>Source</th><th>Mode</th><th>Risk</th><th>Command</th><th>Result</th></tr></thead>
        <tbody>
            @forelse($commandLog as $cl)
                <tr>
                    <td style="white-space:nowrap;font-size:12px;">{{ \Carbon\Carbon::parse($cl->created_at)->format('m-d H:i:s') }}</td>
                    <td>{{ $cl->olt_name ?? 'â€”' }}</td>
                    <td>{{ $cl->user_name ?? 'system' }}</td>
                    <td><span class="solt-pill gray">{{ $cl->source }}</span></td>
                    <td><span class="solt-pill {{ $cl->mode === 'live' ? 'r' : ($cl->mode === 'dry_run' ? 'b' : 'y') }}">{{ strtoupper($cl->mode) }}</span></td>
                    <td><span class="solt-pill {{ $cl->risk === 'danger' ? 'r' : 'p' }}">{{ $cl->risk }}</span></td>
                    <td style="font-family:monospace;font-size:11.5px;max-width:420px;word-break:break-all;">{{ $cl->command }}</td>
                    <td style="font-size:11.5px;">@if($cl->mode === 'dry_run')<span style="color:var(--text-secondary);">not sent</span>@else<span style="color:{{ $cl->success ? '#4ade80' : '#f87171' }};">{{ $cl->success ? 'OK' : 'FAILED' }}</span>@endif @if($cl->output)<div style="color:var(--text-secondary);max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $cl->output }}">{{ $cl->output }}</div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--text-secondary);">No configuration commands have been attempted yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
@endif
@endsection
