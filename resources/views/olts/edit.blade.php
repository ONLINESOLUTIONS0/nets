@extends('layouts.app')

@section('title', 'Edit OLT — ' . $olt->name)

@section('content')
@include('olts.partials.nav')

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
        <h1 style="font-size:24px;font-weight:800;color:var(--text-primary);margin:0;">Edit OLT Settings — {{ $olt->name }}</h1>
        <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Update SSH, Telnet, SNMP, and TR-069 parameters</p>
    </div>
    <a href="{{ route('olts.show', $olt->id) }}" class="solt-btn gr"><i class="fas fa-arrow-left"></i> Back to OLT Console</a>
</div>

<div class="solt-card-pad" style="max-width:740px;margin:0 auto;">
    @if ($errors->any())
        <div style="background:rgba(239,68,68,.12);border-left:4px solid #ef4444;padding:12px 16px;border-radius:8px;color:var(--accent-red);margin-bottom:18px;font-size:13px;">
            <ul style="margin:0;padding-left:18px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('olts.update', $olt->id) }}" method="POST" autocomplete="off" style="display:flex;flex-direction:column;gap:16px;">
        @csrf @method('PUT')
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div>
                <label class="solt-label">OLT Name / Location Alias</label>
                <input type="text" name="name" value="{{ $olt->name }}" class="solt-input" required>
            </div>
            <div>
                <label class="solt-label">District / Service Zone</label>
                <select name="zone_id" class="solt-input">
                    <option value="">-- Select District / Zone --</option>
                    @foreach(($zones ?? \App\Models\OltZone::orderBy('district')->orderBy('name')->get()) as $z)
                        <option value="{{ $z->id }}" {{ (int) old('zone_id', $olt->zone_id) === (int) $z->id ? 'selected' : '' }}>{{ $z->district_label }} &bull; {{ $z->name }} ({{ $z->code }})</option>
                    @endforeach
                </select>
                <div style="margin-top:5px;">
                    <a href="javascript:void(0)" onclick="var d=document.getElementById('edit-inline-zone-box');d.style.display=d.style.display==='none'?'grid':'none';" style="font-size:11.5px;color:var(--accent-blue);text-decoration:none;"><i class="fas fa-plus-circle"></i> Or create new District / Zone</a>
                </div>
                <div id="edit-inline-zone-box" style="display:none;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px;">
                    <input type="text" name="new_zone_district" class="solt-input" placeholder="District (e.g. Pulwama)">
                    <input type="text" name="new_zone_name" class="solt-input" placeholder="Zone Name">
                </div>
            </div>
            <div>
                <label class="solt-label">Management IP Address</label>
                <input type="text" name="ip_address" value="{{ $olt->ip_address }}" class="solt-input" required style="font-family:monospace;">
            </div>
        </div>

        <div style="padding:12px 14px;border-radius:10px;border:1px solid rgba(192,132,252,.3);background:rgba(168,85,247,.06);">
            <input type="hidden" name="engineers_submitted" value="1">
            <label class="solt-label" style="color:var(--accent-purple);margin-bottom:8px;">Assigned Field Engineers (Multiple Supported)</label>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px;max-height:130px;overflow-y:auto;">
                @foreach(($engineers ?? []) as $eng)
                    @php $checked = in_array((int) $eng->id, $assignedEngineerIds ?? [], true); @endphp
                    <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--text-primary);cursor:pointer;padding:4px 6px;border-radius:6px;background:rgba(255,255,255,.03);">
                        <input type="checkbox" name="engineer_ids[]" value="{{ $eng->id }}" {{ $checked ? 'checked' : '' }}>
                        <span>{{ $eng->full_name ?: $eng->username }} <small style="color:var(--text-secondary);">({{ $eng->role }})</small></span>
                    </label>
                @endforeach
            </div>
            <div style="font-size:11px;color:var(--text-secondary);margin-top:6px;">Engineers selected here will see this OLT along with all other OLTs assigned to them.</div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 140px 1fr;gap:14px;">
            <div>
                <label class="solt-label">Vendor</label>
                <select name="vendor" class="solt-select" required>
                    @foreach(['Nokia', 'Huawei', 'ZTE', 'VSOL', 'BDCOM', 'Fiberhome', 'Generic'] as $v)
                        <option value="{{ $v }}" {{ strcasecmp($olt->vendor, $v) === 0 ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="solt-label">Hardware Model</label>
                <input type="text" name="hardware_model" value="{{ $olt->hardware_model }}" class="solt-input">
            </div>
            <div>
                <label class="solt-label">OLT PON Ports</label>
                <input type="number" id="olt-pon-cap" name="pon_port_capacity" value="{{ old('pon_port_capacity', $olt->pon_port_capacity ?: 16) }}" min="1" max="64" class="solt-input" required style="font-family:monospace;font-weight:700;">
                <div style="display:flex;gap:4px;margin-top:4px;">
                    @foreach([4, 8, 16, 32] as $pc)
                        <button type="button" onclick="document.getElementById('olt-pon-cap').value={{ $pc }};" class="solt-btn gr" style="padding:2px 6px;font-size:10.5px;">{{ $pc }}P</button>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="solt-label">CLI Transport Protocol</label>
                <select name="protocol" class="solt-select">
                    @foreach(['auto' => 'Auto (SSH → Telnet)', 'python_ssh' => 'Legacy SSH (Nokia ISAM)', 'ssh' => 'Standard SSH2', 'telnet' => 'Telnet'] as $k => $lbl)
                        <option value="{{ $k }}" {{ ($olt->protocol ?? 'auto') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 110px 110px;gap:14px;">
            <div>
                <label class="solt-label">CLI Username</label>
                <input type="text" name="username" value="{{ $olt->username }}" class="solt-input" autocomplete="off" spellcheck="false">
            </div>
            <div>
                <label class="solt-label">CLI Password (blank keeps current)</label>
                <div style="position:relative;">
                    <input type="password" id="olt-cli-password-edit" name="password" class="solt-input" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="Leave blank to keep saved CLI password" style="padding-right:34px;">
                    <button type="button" onclick="var i=document.getElementById('olt-cli-password-edit');i.removeAttribute('readonly');i.type=i.type==='password'?'text':'password';" title="Show / Hide password" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:0;color:var(--text-secondary);cursor:pointer;padding:2px 4px;"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <div>
                <label class="solt-label">SSH Port</label>
                <input type="number" name="port" value="{{ $olt->port ?? 22 }}" class="solt-input" required style="font-family:monospace;">
            </div>
            <div>
                <label class="solt-label">Telnet Port</label>
                <input type="number" name="telnet_port" value="{{ $olt->telnet_port ?? 23 }}" class="solt-input" style="font-family:monospace;">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 110px 110px;gap:14px;">
            <div>
                <label class="solt-label">SNMP Read Community</label>
                <input type="text" name="snmp_read_community" value="{{ $olt->snmp_read_community }}" class="solt-input" required style="font-family:monospace;">
            </div>
            <div>
                <label class="solt-label">SNMP Write Community</label>
                <input type="text" name="snmp_write_community" value="{{ $olt->snmp_write_community }}" class="solt-input" style="font-family:monospace;">
            </div>
            <div>
                <label class="solt-label">SNMP Ver</label>
                <select name="snmp_version" class="solt-select">
                    @foreach(['2c', '1', '3'] as $sv)
                        <option value="{{ $sv }}" {{ ($olt->snmp_version ?? '2c') === $sv ? 'selected' : '' }}>v{{ $sv }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="solt-label">SNMP Port</label>
                <input type="number" name="snmp_port" value="{{ $olt->snmp_port ?? 161 }}" class="solt-input" style="font-family:monospace;">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div>
                <label class="solt-label">VPN Tunnel / Gateway IP</label>
                <input type="text" name="vpn_tunnel_ip" value="{{ $olt->vpn_tunnel_ip }}" class="solt-input" style="font-family:monospace;">
            </div>
            <div>
                <label class="solt-label">TR-069 / ACS Profile</label>
                <input type="text" name="tr069_profile" value="{{ $olt->tr069_profile }}" class="solt-input">
            </div>
        </div>

        <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-primary);cursor:pointer;">
            <input type="checkbox" name="iptv_enabled" value="1" {{ $olt->iptv_enabled ? 'checked' : '' }}> Enable IPTV / Multicast VLAN support
        </label>

        <div style="display:grid;grid-template-columns:1fr 2fr;gap:14px;padding:12px;border-radius:10px;background:rgba(56,189,248,.06);border:1px solid rgba(56,189,248,.2);">
            <div>
                <label class="solt-label">Default OLT bandwidth profile</label>
                <input type="text" name="default_qos_profile" value="{{ $olt->default_qos_profile ?: 'HSI' }}" class="solt-input" style="font-family:monospace;">
            </div>
            <label style="display:flex;align-items:flex-start;gap:8px;font-size:12.5px;"><input type="checkbox" name="qos_push" value="1" {{ $olt->qos_push ? 'checked' : '' }}> <span><strong>Push per-speed profiles to this OLT</strong> (HSI_50M, HSI_100M …). Leave OFF if your OLT uses one shared profile and speed is limited on the router. When ON, the profiles must already exist on the OLT (checked before every change).</span></label>
        </div>

        <button type="submit" class="solt-btn primary" style="justify-content:center;padding:12px 18px;font-size:14px;">
            <i class="fas fa-save"></i> Save OLT Configuration
        </button>
    </form>
</div>
@endsection
