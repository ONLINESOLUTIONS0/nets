@extends('layouts.app')

@section('title', 'Devices - Network Monitor Pro')

@section('head')
<style>
.device-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
    flex-wrap: wrap;
    gap: 8px;
}

.device-header h1 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 800;
    color: var(--text-primary);
}

.device-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    margin-bottom: 10px;
}

.stat-card {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 9px;
    padding: 9px 10px;
    text-align: center;
}

.stat-card .stat-value {
    font-size: 1.35rem;
    font-weight: 700;
    margin-bottom: 2px;
}

.stat-card .stat-label {
    font-size: 0.72rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.stat-card.online .stat-value { color: var(--accent-green); }
.stat-card.offline .stat-value { color: var(--accent-red); }
.stat-card.total .stat-value { color: var(--accent-blue); }

.search-card {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    padding: 10px 12px;
    margin-bottom: 10px;
}

@media (max-width: 768px) {
    .device-stats {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 6px !important;
    }
    .search-form {
        grid-template-columns: 1fr !important;
        gap: 8px;
    }
}

.search-form {
    display: grid;
    grid-template-columns: 2fr 1fr auto;
    gap: 16px;
    align-items: end;
}

.search-form label {
    display: block;
    color: var(--text-secondary);
    font-size: 0.85rem;
    margin-bottom: 8px;
    font-weight: 500;
}

.search-form input,
.search-form select {
    width: 100%;
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid var(--border-color);
    background: var(--input-bg, var(--card-bg));
    color: var(--text-primary);
    font-family: inherit;
    font-size: 0.9rem;
    transition: border-color 0.14s ease;
}

.search-form input:focus,
.search-form select:focus {
    outline: none;
    border-color: var(--accent-blue);
}

.devices-table {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    overflow-x: auto;
    overflow-y: hidden;
}

.devices-table table {
    width: 100%;
    border-collapse: collapse;
}

.devices-table thead {
    background: var(--card-bg);
}

.devices-table th {
    padding: 16px 20px;
    text-align: left;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--text-secondary);
    font-weight: 600;
}

.devices-table td {
    padding: 16px 20px;
    border-bottom: 1px solid var(--border-color);
}

.devices-table tbody tr:hover {
    background: var(--surface-subtle);
}

.device-name {
    font-weight: 600;
    color: var(--text-primary);
    font-size: 0.95rem;
}

.device-vendor {
    font-size: 0.8rem;
    color: var(--text-secondary);
    margin-top: 2px;
}

.device-ip {
    font-family: 'JetBrains Mono', 'Fira Code', monospace;
    color: var(--accent-blue);
    font-size: 0.9rem;
}

.device-mac {
    font-family: 'JetBrains Mono', 'Fira Code', monospace;
    font-size: 0.75rem;
    color: var(--text-secondary);
    margin-top: 2px;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}

.status-badge.online {
    background: rgba(34, 197, 94, 0.15);
    color: var(--accent-green);
    border: 1px solid rgba(34, 197, 94, 0.3);
}

.status-badge.offline {
    background: rgba(239, 68, 68, 0.15);
    color: var(--accent-red);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
}

.status-badge.online .status-dot {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.action-buttons {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
}

.btn-edit {
    padding: 8px 16px;
    background: rgba(56, 189, 248, 0.15);
    color: var(--accent-blue);
    border: 1px solid rgba(56, 189, 248, 0.3);
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-edit:hover {
    background: rgba(56, 189, 248, 0.25);
}

.btn-delete {
    padding: 8px 16px;
    background: rgba(239, 68, 68, 0.15);
    color: var(--accent-red);
    border: 1px solid rgba(239, 68, 68, 0.3);
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-delete:hover {
    background: rgba(239, 68, 68, 0.25);
}

.btn-view {
    padding: 8px 16px;
    background: rgba(99, 102, 241, 0.12);
    color: #6366f1;
    border: 1px solid rgba(99, 102, 241, 0.2);
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 500;
    cursor: pointer;
}

.btn-view:hover { background: rgba(99,102,241,0.18); }

.device-side {
    position: fixed;
    right: 0;
    top: 0;
    height: 100vh;
    width: 380px;
    background: rgba(10, 14, 20, 0.95);
    border-left: 1px solid var(--border-color);
    z-index: 1100;
    padding: 20px;
    transform: translateX(100%);
    transition: transform 0.25s ease;
    overflow-y: auto;
}

.device-side.open { transform: translateX(0); }

.device-side h3 { margin-top: 0; }

.empty-state {
    text-align: center;
    padding: 24px 14px;
    color: var(--text-secondary);
    max-width: 100%;
    box-sizing: border-box;
}

.empty-state i {
    font-size: 2rem;
    margin-bottom: 8px;
    opacity: 0.5;
}

.btn-add {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 11px;
    background: linear-gradient(135deg, #38bdf8, #2563eb);
    color: #fff;
    border: none;
    border-radius: 7px;
    font-weight: 600;
    font-size: 0.78rem;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    white-space: nowrap;
}

.btn-add:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 16px rgba(56, 189, 248, 0.25);
}

@media (max-width: 768px) {
    .search-form {
        grid-template-columns: 1fr;
    }
    .empty-state {
        text-align: left;
        padding: 16px 10px;
        max-width: calc(100vw - 44px);
        white-space: normal;
    }
}
</style>
@endsection

@section('content')
<div class="device-header">
    <div>
        <h1 style="margin: 0; font-size: 1.25rem; color: var(--text-primary);"><i class="fas fa-network-wired" style="margin-right: 8px; color: var(--accent-blue);"></i> Network Infrastructure Monitoring (NOC)</h1>
        <p style="color: var(--text-secondary); margin-top: 2px; font-size: 0.78rem;">Real-time ping, telemetry, and uptime monitoring for Core Routers, Switches, OLTs, APs & Gateways</p>
    </div>
    <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
        <a href="{{ route('devices.sample') }}" class="btn" style="background: var(--card-bg); color: var(--accent-blue); padding: 10px 16px; border-radius: 8px; text-decoration: none; border: 1px solid rgba(56, 189, 248, 0.3); font-size: 0.85rem;">
            <i class="fas fa-file-csv"></i> Download Sample CSV
        </a>
        <a href="{{ route('devices.export') }}" class="btn" style="background: var(--card-bg); color: var(--text-primary); padding: 10px 16px; border-radius: 8px; text-decoration: none; border: 1px solid var(--border-color); font-size: 0.85rem;">
            <i class="fas fa-download"></i> Export CSV
        </a>
        <button onclick="document.getElementById('importModal').style.display='flex'" class="btn" style="background: var(--card-bg); color: var(--text-primary); padding: 10px 16px; border-radius: 8px; border: 1px solid var(--border-color); cursor: pointer; font-size: 0.85rem;">
            <i class="fas fa-upload"></i> Import CSV
        </button>
        <a href="{{ route('devices.create') }}" class="btn-add">
            <i class="fas fa-plus"></i> Add Network Device
        </a>
    </div>
</div>

<div class="device-stats">
    <div class="stat-card total">
        <div class="stat-value">{{ $devices->count() }}</div>
        <div class="stat-label">Network Devices</div>
    </div>
    <div class="stat-card online">
        <div class="stat-value">{{ $devices->where('status', 'Online')->count() }}</div>
        <div class="stat-label">Online</div>
    </div>
    <div class="stat-card offline">
        <div class="stat-value">{{ $devices->where('status', '!=', 'Online')->count() }}</div>
        <div class="stat-label">Offline / Outage</div>
    </div>
</div>

<div class="search-card">
    <form action="{{ route('devices.index') }}" method="GET" class="search-form">
        <div>
            <label>Search Devices</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Name, IP, MAC address, or Category...">
        </div>
        <div>
            <label>Location / POP</label>
            <select name="location">
                <option value="">All Locations</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc }}" {{ $location == $loc ? 'selected' : '' }}>{{ $loc }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary" style="height: 42px; padding: 0 24px;">
            <i class="fas fa-search"></i> Search
        </button>
    </form>
</div>

<div class="devices-table">
    <table>
        <thead>
            <tr>
                <th>Device Name & Category</th>
                <th>IP / MAC Address</th>
                <th>Protocol & Telemetry</th>
                <th>POP Location</th>
                <th>Status</th>
                <th>Alert Notifications</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($devices as $device)
            <tr>
                <td>
                    @php
                        $medium = $device->connection_type ?: (preg_match('/wireless|ap|ptp/i', (string) ($device->device_type ?? '')) || !empty($device->ssid) ? 'Wireless' : 'Fiber');
                        $isW = $medium === 'Wireless';
                    @endphp
                    <div class="device-name" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span>{{ $device->name }}</span>
                        <span style="background: {{ $isW ? 'rgba(99, 102, 241, 0.16)' : 'rgba(16, 185, 129, 0.14)' }}; color: {{ $isW ? '#818cf8' : '#34d399' }}; border: 1px solid {{ $isW ? 'rgba(99, 102, 241, 0.35)' : 'rgba(16, 185, 129, 0.35)' }}; padding: 2px 8px; border-radius: 6px; font-size: 0.72rem; font-weight: 700;">
                            {{ $medium }}
                        </span>
                        <span style="background: rgba(56, 189, 248, 0.12); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.25); padding: 2px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 500;">
                            {{ $device->device_type ?? 'Network Device' }}
                        </span>
                    </div>
                    <div class="device-vendor"><i class="fas fa-microchip" style="margin-right: 4px; opacity: 0.6;"></i> {{ $device->vendor ?? 'Unknown Vendor' }}{{ $device->ssid ? ' • SSID: ' . $device->ssid : '' }}</div>
                </td>
                <td>
                    <div class="device-ip">{{ $device->ip_address }}</div>
                    <div class="device-mac">{{ $device->mac_address ?? 'N/A' }}</div>
                </td>
                <td>
                    <div style="font-size: 0.85rem; color: var(--text-primary); font-weight: 500;">
                        <i class="fas fa-network-wired" style="color: var(--accent-blue); margin-right: 4px;"></i> {{ $device->monitoring_protocol ?? 'ICMP' }} {{ $device->monitoring_port ? '(' . $device->monitoring_port . ')' : '' }}
                    </div>
                    <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 2px;">
                        Interval: {{ $device->ping_interval ?? 60 }}s
                    </div>
                </td>
                <td style="color: var(--text-secondary); font-size: 0.9rem;">
                    <i class="fas fa-map-marker-alt" style="color: var(--accent-purple); margin-right: 4px;"></i> {{ $device->location ?? 'Main POP' }}
                </td>
                <td>
                    @php $lcStatus = strtolower($device->status); @endphp
                    <span class="status-badge {{ $lcStatus == 'online' ? 'online' : ($lcStatus == 'unknown' ? '' : 'offline') }}" style="{{ $lcStatus == 'unknown' ? 'background: rgba(156, 163, 175, 0.15); color: #9ca3af; border: 1px solid rgba(156, 163, 175, 0.3);' : '' }}">
                        <span class="status-dot"></span>
                        {{ $device->status ?: 'Unknown' }}
                    </span>
                </td>
                <td>
                    @php $alertsOn = (bool)($device->enable_alerts ?? true); @endphp
                    <button type="button" 
                            onclick="toggleDeviceAlerts({{ $device->id }}, this)" 
                            class="btn-toggle-alert {{ $alertsOn ? 'active' : '' }}" 
                            title="{{ $alertsOn ? 'Notifications Enabled - Click to Mute' : 'Notifications Muted - Click to Enable' }}"
                            style="padding: 6px 14px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; border: 1px solid {{ $alertsOn ? 'rgba(34, 197, 94, 0.4)' : 'rgba(239, 68, 68, 0.4)' }}; background: {{ $alertsOn ? 'rgba(34, 197, 94, 0.15)' : 'rgba(239, 68, 68, 0.15)' }}; color: {{ $alertsOn ? '#4ade80' : '#f87171' }}; transition: all 0.2s ease;">
                        <i class="fas {{ $alertsOn ? 'fa-bell' : 'fa-bell-slash' }}"></i>
                        <span>{{ $alertsOn ? 'ON' : 'OFF' }}</span>
                    </button>
                </td>
                <td>
                    <div class="action-buttons">
                            <button type="button" class="btn-view" data-id="{{ $device->id }}" title="View">
                                <i class="fas fa-eye"></i> View
                            </button>
                        <a href="{{ route('devices.edit', $device->id) }}" class="btn-edit">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <form action="{{ route('devices.destroy', $device->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this device?');" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @endforeach
            @if(count($devices) == 0)
            <tr>
                <td colspan="6">
                    <div class="empty-state">
                        <i class="fas fa-server"></i>
                        <p>No devices found. Add your first device to get started.</p>
                    </div>
                </td>
            </tr>
            @endif
        </tbody>
    </table>
</div>

<div id="device-side" class="device-side" aria-hidden="true">
    <div style="display:flex; gap:12px; align-items:center; justify-content:space-between">
        <h3>Device Details</h3>
        <button id="close-side" class="btn" style="background:transparent; color:var(--text-secondary); border:1px solid transparent;">Close</button>
    </div>
    <div id="device-content" style="margin-top:12px; color:#e6eef8;">
        <p class="muted">Loading...</p>
    </div>
    <hr style="border-color: var(--border-color); margin: 16px 0;">
    <div>
        <h4>Ping</h4>
        <div style="display:flex; gap:8px; align-items:center; margin-bottom:8px;">
            <input id="ping-count" type="number" value="4" min="1" style="width:80px; padding:8px; border-radius:6px; border:1px solid var(--border-color); background:transparent; color:var(--text-primary);">
            <button id="ping-now" class="btn btn-primary">Ping Now</button>
        </div>
        <pre id="ping-output" style="background: var(--surface-subtle); padding:10px; border-radius:8px; max-height:220px; overflow:auto; color:#d1f2ff;">-</pre>
    </div>
</div>

<div id="importModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(2,6,15,0.78); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:var(--card-bg); padding:24px; border-radius:12px; width:400px; max-width:90%; position:relative; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); border: 1px solid var(--border-color);">
        <h3 style="margin-top:0; color:var(--text-primary); font-size: 1.2rem; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-file-import" style="color: var(--accent-blue);"></i> Import Devices
        </h3>
        <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 20px;">Upload a CSV file to bulk import devices. Ensure it follows the required format.</p>
        <form action="{{ route('devices.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div style="margin-bottom:20px;">
                <label style="color:var(--text-secondary); display:block; margin-bottom:8px; font-weight: 500;">Select CSV File</label>
                <input type="file" name="file" accept=".csv" required style="width:100%; padding:10px; background:var(--card-bg); border:1px solid var(--border-color); border-radius:8px; color:var(--text-primary);">
            </div>
            <div style="display:flex; gap:12px; justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('importModal').style.display='none'" class="btn" style="padding:10px 18px; background:var(--surface-subtle); border:1px solid var(--border-color); color:var(--text-primary); border-radius:8px; cursor:pointer; font-weight: 500;">Cancel</button>
                <button type="submit" class="btn btn-primary" style="padding:10px 18px; background:#38bdf8; border:none; color:#0f172a; border-radius:8px; cursor:pointer; font-weight: 600;">
                    <i class="fas fa-upload"></i> Upload
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function(){
    const side = document.getElementById('device-side');
    const content = document.getElementById('device-content');
    const closeBtn = document.getElementById('close-side');
    const pingBtn = document.getElementById('ping-now');
    const pingCount = document.getElementById('ping-count');
    const pingOutput = document.getElementById('ping-output');
    let currentDeviceId = null;

    // compute a base path that respects subfolder (e.g. /nets/public)
    const basePath = (function(){
        try {
            const p = window.location.pathname;
            return p.split('/devices')[0] + '/devices';
        } catch(e) { return '/devices'; }
    })();

    function openSide(){ side.classList.add('open'); side.setAttribute('aria-hidden','false'); }
    function closeSide(){ side.classList.remove('open'); side.setAttribute('aria-hidden','true'); }

    document.querySelectorAll('.btn-view').forEach(btn => {
        btn.addEventListener('click', async function(){
            const id = this.dataset.id;
            currentDeviceId = id;
            if (pingBtn) pingBtn.dataset.deviceId = id;
            content.innerHTML = '<p class="muted">Loading...</p>';
            openSide();
            try {
                const res = await fetch(`${basePath}/${id}`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error(`${res.status} ${res.statusText}`);
                const data = await res.json();

                const labels = {
                    id: 'ID',
                    name: 'Name',
                    vendor: 'Vendor',
                    ip_address: 'IP Address',
                    mac_address: 'MAC Address',
                    location: 'Location',
                    status: 'Status',
                    last_seen: 'Last Seen',
                    ping_interval: 'Ping Interval (s)',
                    created_at: 'Created',
                    updated_at: 'Updated',
                    port_speed: 'Port Speed',
                    port_count: 'Port Count',
                    upstream_speed: 'Upstream Speed',
                    downstream_speed: 'Downstream Speed'
                };

                const order = ['id','name','vendor','ip_address','mac_address','location','status','last_seen','ping_interval','port_speed','port_count','upstream_speed','downstream_speed','created_at','updated_at'];

                function escapeHtml(str) {
                    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
                }

                let html = '<table style="width:100%; font-size:0.9rem; border-collapse:collapse">';
                order.forEach(k => {
                    const label = labels[k] || k;
                    let v = (data.hasOwnProperty(k) ? data[k] : null);
                    if (v === null || v === undefined || v === '') v = '-';
                    html += `<tr><td style="padding:6px 0; color:var(--text-secondary); width:40%;">${escapeHtml(label)}</td><td style="padding:6px 0;">${escapeHtml(v)}</td></tr>`;
                });
                html += '</table>';
                content.innerHTML = html;

                pingOutput.textContent = '-';
            } catch (err) {
                content.innerHTML = `<div style="color:#f88;">Unable to load device details. ${err.message || ''}</div>`;
            }
        });
    });

    closeBtn.addEventListener('click', closeSide);

    if (pingBtn) {
        pingBtn.addEventListener('click', async function(){
            const id = this.dataset.deviceId || currentDeviceId;
            if(!id) return alert('No device selected');
            const count = parseInt(pingCount.value) || 4;
            pingOutput.textContent = 'Pinging...';
            try {
                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const res = await fetch(`${basePath}/${id}/ping`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: JSON.stringify({ count })
                });
                const json = await res.json().catch(() => null);
                if (!res.ok) {
                    const msg = json && (json.error || json.message) ? (json.error || json.message) : `${res.status} ${res.statusText}`;
                    throw new Error(msg);
                }
                if (json && json.output) {
                    pingOutput.textContent = Array.isArray(json.output) ? json.output.join('\n') : json.output;
                } else if (json && json.error) {
                    pingOutput.textContent = 'Ping error: ' + json.error;
                } else {
                    pingOutput.textContent = JSON.stringify(json);
                }
            } catch(e){ pingOutput.textContent = 'Ping failed. ' + (e.message || ''); }
        });
    }
});

async function toggleDeviceAlerts(deviceId, btn) {
    const originalContent = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    
    try {
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const res = await fetch(`{{ url('/devices') }}/${deviceId}/toggle-alerts`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            }
        });
        const data = await res.json();
        if (data.success) {
            const isEnabled = data.enable_alerts;
            btn.className = `btn-toggle-alert ${isEnabled ? 'active' : ''}`;
            btn.style.borderColor = isEnabled ? 'rgba(34, 197, 94, 0.4)' : 'rgba(239, 68, 68, 0.4)';
            btn.style.background = isEnabled ? 'rgba(34, 197, 94, 0.15)' : 'rgba(239, 68, 68, 0.15)';
            btn.style.color = isEnabled ? '#4ade80' : '#f87171';
            btn.title = isEnabled ? 'Notifications Enabled - Click to Mute' : 'Notifications Muted - Click to Enable';
            btn.innerHTML = `<i class="fas ${isEnabled ? 'fa-bell' : 'fa-bell-slash'}"></i> <span>${isEnabled ? 'ON' : 'OFF'}</span>`;
        } else {
            alert('Failed to toggle notifications');
            btn.innerHTML = originalContent;
        }
    } catch (e) {
        alert('Network error while updating notification settings');
        btn.innerHTML = originalContent;
    } finally {
        btn.disabled = false;
    }
}
</script>
@endsection
