@extends('layouts.app')

@section('title', 'Add New OLT — SmartOLT')

@section('content')
@include('olts.partials.nav')

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
        <h1 style="font-size:24px;font-weight:800;color:var(--text-primary);margin:0;">Add New GPON / EPON OLT</h1>
        <p style="color:var(--text-secondary);margin:4px 0 0;font-size:13px;">Configure SSH, Telnet, SNMP, and TR-069 connectivity for your OLT chassis</p>
    </div>
    <a href="{{ route('olts.index') }}" class="solt-btn gr"><i class="fas fa-arrow-left"></i> Back to Fleet</a>
</div>

<div class="solt-card-pad" style="max-width:740px;margin:0 auto;">
    @if ($errors->any())
        <div style="background:rgba(239,68,68,.12);border-left:4px solid #ef4444;padding:12px 16px;border-radius:8px;color:var(--accent-red);margin-bottom:18px;font-size:13px;">
            <ul style="margin:0;padding-left:18px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('olts.store') }}" method="POST" autocomplete="off" style="display:flex;flex-direction:column;gap:16px;">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div>
                <label class="solt-label">OLT Name / Location Alias</label>
                <input type="text" name="name" class="solt-input" placeholder="e.g. Pulwama Core OLT" required>
            </div>
            <div>
                <label class="solt-label">District / Service Zone</label>
                <select name="zone_id" id="olt-zone-select" class="solt-input">
                    <option value="">-- Select District / Zone --</option>
                    @foreach(($zones ?? \App\Models\OltZone::orderBy('district')->orderBy('name')->get()) as $z)
                        <option value="{{ $z->id }}">{{ $z->district_label }} &bull; {{ $z->name }} ({{ $z->code }})</option>
                    @endforeach
                </select>
                <div style="margin-top:5px;">
                    <a href="javascript:void(0)" onclick="var d=document.getElementById('inline-zone-box');d.style.display=d.style.display==='none'?'grid':'none';" style="font-size:11.5px;color:var(--accent-blue);text-decoration:none;"><i class="fas fa-plus-circle"></i> Or create new District / Zone here</a>
                </div>
                <div id="inline-zone-box" style="display:none;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px;">
                    <input type="text" name="new_zone_district" class="solt-input" placeholder="District (e.g. Pulwama)">
                    <input type="text" name="new_zone_name" class="solt-input" placeholder="Zone Name (e.g. Pulwama North)">
                </div>
            </div>
            <div>
                <label class="solt-label">Management IP Address</label>
                <input type="text" name="ip_address" class="solt-input" placeholder="e.g. 192.168.77.250" required style="font-family:monospace;">
            </div>
        </div>

        <div style="padding:12px 14px;border-radius:10px;border:1px solid rgba(192,132,252,.3);background:rgba(168,85,247,.06);">
            <label class="solt-label" style="color:var(--accent-purple);margin-bottom:8px;">Assign Field Engineers to this OLT (Select 1 or Multiple Engineers)</label>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px;max-height:130px;overflow-y:auto;">
                @foreach(($engineers ?? []) as $eng)
                    <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--text-primary);cursor:pointer;padding:4px 6px;border-radius:6px;background:rgba(255,255,255,.03);">
                        <input type="checkbox" name="engineer_ids[]" value="{{ $eng->id }}">
                        <span>{{ $eng->full_name ?: $eng->username }} <small style="color:var(--text-secondary);">({{ $eng->role }})</small></span>
                    </label>
                @endforeach
            </div>
            <div style="font-size:11px;color:var(--text-secondary);margin-top:6px;">One engineer can be checked on multiple OLTs so all their assigned OLTs appear directly in their Mobile App.</div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 140px 1fr;gap:14px;">
            <div>
                <label class="solt-label">Vendor</label>
                <select name="vendor" class="solt-select" required>
                    <option value="Nokia">Nokia (ISAM 7360/7362)</option>
                    <option value="Huawei">Huawei (MA5608T/MA5800)</option>
                    <option value="ZTE">ZTE (ZXA10 C300/C320)</option>
                    <option value="VSOL">VSOL</option>
                    <option value="BDCOM">BDCOM</option>
                    <option value="Fiberhome">Fiberhome</option>
                    <option value="Generic">Generic</option>
                </select>
            </div>
            <div>
                <label class="solt-label">Hardware Model</label>
                <input type="text" name="hardware_model" class="solt-input" placeholder="e.g. 7362 ISAM FX-8">
            </div>
            <div>
                <label class="solt-label">OLT PON Ports</label>
                <input type="number" id="olt-pon-cap" name="pon_port_capacity" value="{{ old('pon_port_capacity', 16) }}" min="1" max="64" class="solt-input" required style="font-family:monospace;font-weight:700;" title="Total PON ports on this OLT chassis (e.g. 4, 8, 16, 32)">
                <div style="display:flex;gap:4px;margin-top:4px;">
                    @foreach([4, 8, 16, 32] as $pc)
                        <button type="button" onclick="document.getElementById('olt-pon-cap').value={{ $pc }};" class="solt-btn gr" style="padding:2px 6px;font-size:10.5px;">{{ $pc }}P</button>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="solt-label">CLI Transport Protocol</label>
                <select name="protocol" class="solt-select">
                    <option value="auto">Auto (SSH → Telnet)</option>
                    <option value="python_ssh">Legacy SSH (Nokia ISAM)</option>
                    <option value="ssh">Standard SSH2</option>
                    <option value="telnet">Telnet</option>
                </select>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 110px 110px;gap:14px;">
            <div>
                <label class="solt-label">CLI Username</label>
                <input type="text" name="username" class="solt-input" autocomplete="off" spellcheck="false" placeholder="isadmin / root / zte">
            </div>
            <div>
                <label class="solt-label">CLI Password</label>
                <div style="position:relative;">
                    <input type="password" id="olt-cli-password-create" name="password" class="solt-input" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" placeholder="••••••••" style="padding-right:34px;">
                    <button type="button" onclick="var i=document.getElementById('olt-cli-password-create');i.removeAttribute('readonly');i.type=i.type==='password'?'text':'password';" title="Show / Hide password" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:0;color:var(--text-secondary);cursor:pointer;padding:2px 4px;"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <div>
                <label class="solt-label">SSH Port</label>
                <input type="number" name="port" value="22" class="solt-input" required style="font-family:monospace;">
            </div>
            <div>
                <label class="solt-label">Telnet Port</label>
                <input type="number" name="telnet_port" value="23" class="solt-input" style="font-family:monospace;">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 110px 110px;gap:14px;">
            <div>
                <label class="solt-label">SNMP Read Community</label>
                <input type="text" name="snmp_read_community" value="public" class="solt-input" required style="font-family:monospace;">
            </div>
            <div>
                <label class="solt-label">SNMP Write Community</label>
                <input type="text" name="snmp_write_community" value="private" class="solt-input" style="font-family:monospace;">
            </div>
            <div>
                <label class="solt-label">SNMP Ver</label>
                <select name="snmp_version" class="solt-select">
                    <option value="2c" selected>v2c</option>
                    <option value="1">v1</option>
                    <option value="3">v3</option>
                </select>
            </div>
            <div>
                <label class="solt-label">SNMP Port</label>
                <input type="number" name="snmp_port" value="161" class="solt-input" style="font-family:monospace;">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div>
                <label class="solt-label">VPN Tunnel / Gateway IP (Optional)</label>
                <input type="text" name="vpn_tunnel_ip" class="solt-input" placeholder="e.g. 10.99.0.1" style="font-family:monospace;">
            </div>
            <div>
                <label class="solt-label">TR-069 / ACS Profile</label>
                <input type="text" name="tr069_profile" class="solt-input" placeholder="e.g. GenieACS-Default">
            </div>
        </div>

        <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-primary);cursor:pointer;">
            <input type="checkbox" name="iptv_enabled" value="1"> Enable IPTV / Multicast VLAN support on this OLT
        </label>

        <button type="submit" class="solt-btn primary" style="justify-content:center;padding:12px 18px;font-size:14px;">
            <i class="fas fa-save"></i> Register OLT & Run Initial Sync
        </button>
    </form>
</div>
@endsection
