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
        <div style="background:rgba(239,68,68,.12);border-left:4px solid #ef4444;padding:12px 16px;border-radius:8px;color:#f87171;margin-bottom:18px;font-size:13px;">
            <ul style="margin:0;padding-left:18px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('olts.store') }}" method="POST" style="display:flex;flex-direction:column;gap:16px;">
        @csrf
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div>
                <label class="solt-label">OLT Name / Location Alias</label>
                <input type="text" name="name" class="solt-input" placeholder="e.g. Pulwama Core OLT" required>
            </div>
            <div>
                <label class="solt-label">Service Area / Zone</label>
                <select name="zone_id" class="solt-input">
                    <option value="">-- Select Service Area --</option>
                    @foreach(($zones ?? \App\Models\OltZone::orderBy('name')->get()) as $z)
                        <option value="{{ $z->id }}">{{ $z->name }} ({{ $z->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="solt-label">Management IP Address</label>
                <input type="text" name="ip_address" class="solt-input" placeholder="e.g. 192.168.77.250" required style="font-family:monospace;">
            </div>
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
                <input type="text" name="username" class="solt-input" placeholder="isadmin / root / zte">
            </div>
            <div>
                <label class="solt-label">CLI Password</label>
                <input type="password" name="password" class="solt-input" placeholder="••••••••">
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
