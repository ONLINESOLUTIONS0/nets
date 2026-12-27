@extends('layouts.app')

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 1.8rem; background: linear-gradient(135deg, #fff 0%, #38bdf8 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Edit Network Device: {{ $device->name }}</h1>
        <p style="color: var(--text-secondary); margin-top: 4px; font-size: 0.9rem;">Manage configuration, monitoring protocol, telemetry, and hardware capacity</p>
    </div>
    <a href="{{ route('devices.index') }}" class="btn" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); color: white; border-radius: 8px; padding: 10px 18px; text-decoration: none;"><i class="fas fa-arrow-left"></i> Back to Network Devices</a>
</div>

<div class="glass-card" style="max-width: 900px; margin: 0 auto; background: var(--card-bg); backdrop-filter: blur(12px); border: 1px solid var(--glass-border); border-radius: 12px; padding: 28px;">
    @if($errors->any())
        <div style="background: rgba(225, 29, 72, 0.1); color: #f43f5e; padding: 16px; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(225, 29, 72, 0.2);">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('devices.update', $device->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <!-- Section 1: Basic Identity -->
        <h3 style="color: var(--accent-blue); font-size: 1.05rem; margin-top: 0; margin-bottom: 16px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 8px;"><i class="fas fa-server"></i> Device Identity & Location</h3>
        
        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">Device Name *</label>
                <input type="text" name="name" value="{{ old('name', $device->name) }}" required placeholder="e.g. Core-Router-MikroTik-01" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">Device Category / Type *</label>
                <select name="device_type" required style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
                    <option value="Core Router" {{ old('device_type', $device->device_type ?? 'Core Router') == 'Core Router' ? 'selected' : '' }}>Core Router (CCR / Cisco / Juniper)</option>
                    <option value="Distribution Switch" {{ old('device_type', $device->device_type) == 'Distribution Switch' ? 'selected' : '' }}>Distribution / Aggregation Switch</option>
                    <option value="Access Switch" {{ old('device_type', $device->device_type) == 'Access Switch' ? 'selected' : '' }}>Access Switch</option>
                    <option value="OLT / Headend" {{ old('device_type', $device->device_type) == 'OLT / Headend' ? 'selected' : '' }}>OLT / GPON Headend (Huawei / VSOL / Syrotech / Fiberhome)</option>
                    <option value="Wireless AP / PTP" {{ old('device_type', $device->device_type) == 'Wireless AP / PTP' ? 'selected' : '' }}>Wireless Access Point / Backhaul PTP</option>
                    <option value="Edge Gateway" {{ old('device_type', $device->device_type) == 'Edge Gateway' ? 'selected' : '' }}>Edge Gateway / Firewall</option>
                    <option value="Server Host" {{ old('device_type', $device->device_type) == 'Server Host' ? 'selected' : '' }}>Server / VM Host / DNS Server</option>
                    <option value="UPS / Power System" {{ old('device_type', $device->device_type) == 'UPS / Power System' ? 'selected' : '' }}>UPS / Rectifier / Power Unit</option>
                </select>
            </div>
        </div>

        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">IP Address *</label>
                <input type="text" name="ip_address" value="{{ old('ip_address', $device->ip_address) }}" required placeholder="e.g. 192.168.1.1 or 10.0.0.1" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">MAC Address</label>
                <div style="display: flex; gap: 8px;">
                    <input type="text" id="mac_address" name="mac_address" value="{{ old('mac_address', $device->mac_address) }}" placeholder="e.g. 00:1A:2B:3C:4D:5E" style="flex: 1; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
                    <button type="button" id="fetch-mac-btn" class="btn" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); white-space: nowrap; border-radius: 8px; cursor: pointer;">Fetch MAC</button>
                </div>
            </div>
        </div>

        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">Vendor / Manufacturer</label>
                <div style="display: flex; gap: 8px;">
                    <input type="text" id="vendor_input" name="vendor" value="{{ old('vendor', $device->vendor) }}" placeholder="e.g. MikroTik, Huawei, Cisco..." style="flex: 1; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
                    <button type="button" id="detect-vendor-btn" class="btn" style="background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3); white-space: nowrap; border-radius: 8px; cursor: pointer;"><i class="fas fa-magic"></i> Auto Detect</button>
                </div>
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">POP / Tower Location</label>
                <input type="text" name="location" value="{{ old('location', $device->location) }}" placeholder="e.g. Main POP - Rack 02" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
        </div>

        <div class="grid" style="grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 24px;">
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">Service Area / Zone</label>
                <select name="zone_id" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
                    <option value="">-- All Areas / Unassigned --</option>
                    @foreach(($zones ?? \App\Models\OltZone::orderBy('name')->get()) as $z)
                        <option value="{{ $z->id }}" {{ (int) old('zone_id', $device->zone_id) === (int) $z->id ? 'selected' : '' }}>{{ $z->name }} ({{ $z->code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">Wireless SSID (if AP/Sector)</label>
                <input type="text" name="ssid" value="{{ old('ssid', $device->ssid) }}" placeholder="e.g. ABSNET-Sector-North" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">Frequency / Channel</label>
                <input type="text" name="frequency" value="{{ old('frequency', $device->frequency) }}" placeholder="e.g. 5.8 GHz / Ch 149" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
        </div>

        <!-- Section 2: Monitoring Telemetry Settings -->
        <h3 style="color: var(--accent-blue); font-size: 1.05rem; margin-top: 24px; margin-bottom: 16px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 8px;"><i class="fas fa-chart-line"></i> Monitoring & Telemetry Settings</h3>
        
        <div class="grid" style="grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">Monitoring Protocol</label>
                <select name="monitoring_protocol" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
                    <option value="ICMP" {{ old('monitoring_protocol', $device->monitoring_protocol ?? 'ICMP') == 'ICMP' ? 'selected' : '' }}>ICMP Ping (Fast Check)</option>
                    <option value="SNMP" {{ old('monitoring_protocol', $device->monitoring_protocol) == 'SNMP' ? 'selected' : '' }}>SNMP Telemetry (v2c/v3)</option>
                    <option value="TCP" {{ old('monitoring_protocol', $device->monitoring_protocol) == 'TCP' ? 'selected' : '' }}>TCP Port Socket Probe</option>
                    <option value="HTTP" {{ old('monitoring_protocol', $device->monitoring_protocol) == 'HTTP' ? 'selected' : '' }}>HTTP / HTTPS Web Service</option>
                </select>
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">Target Port</label>
                <input type="number" name="monitoring_port" value="{{ old('monitoring_port', $device->monitoring_port ?? 80) }}" placeholder="e.g. 80, 8728, 161, 443" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">Ping Check Interval (Sec)</label>
                <input type="number" name="ping_interval" value="{{ old('ping_interval', $device->ping_interval ?? 60) }}" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
        </div>

        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
            <div class="form-group">
                <label style="color: #fff; font-size: 0.9rem; font-weight: 600;">SNMP Community String</label>
                <input type="text" name="snmp_community" value="{{ old('snmp_community', $device->snmp_community ?? 'public') }}" placeholder="e.g. public or private" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
            <div class="form-group" style="display: flex; align-items: center; margin-top: 24px;">
                <label style="display: flex; align-items: center; cursor: pointer; color: #fff; font-size: 0.9rem; font-weight: 600;">
                    <input type="checkbox" name="enable_alerts" value="1" {{ old('enable_alerts', $device->enable_alerts ?? true) ? 'checked' : '' }} style="width: 18px; height: 18px; margin-right: 10px; accent-color: var(--accent-blue);">
                    Enable Outage & Latency Notifications
                </label>
            </div>
        </div>

        <!-- Section 3: Hardware Specifications -->
        <h3 style="color: var(--accent-blue); font-size: 1.05rem; margin-top: 24px; margin-bottom: 16px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 8px;"><i class="fas fa-network-wired"></i> Interface & Bandwidth Capacity</h3>

        <div class="grid" style="grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-bottom: 24px;">
            <div class="form-group">
                <label style="color: #fff; font-size: 0.85rem; font-weight: 600;">Port Count</label>
                <input type="number" name="port_count" value="{{ old('port_count', $device->port_count ?? 24) }}" placeholder="e.g. 24" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.85rem; font-weight: 600;">Port Speed</label>
                <input type="text" name="port_speed" value="{{ old('port_speed', $device->port_speed ?? '1G / 10G SFP+') }}" placeholder="e.g. 1G / 10G SFP+" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.85rem; font-weight: 600;">Upstream Link</label>
                <input type="text" name="upstream_speed" value="{{ old('upstream_speed', $device->upstream_speed) }}" placeholder="e.g. 10 Gbps" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
            <div class="form-group">
                <label style="color: #fff; font-size: 0.85rem; font-weight: 600;">Downstream Capacity</label>
                <input type="text" name="downstream_speed" value="{{ old('downstream_speed', $device->downstream_speed) }}" placeholder="e.g. 10 Gbps" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: #fff; border-radius: 8px;">
            </div>
        </div>

        <div style="margin-top: 30px; text-align: right;">
            <button type="submit" class="btn btn-primary" style="padding: 12px 32px; font-size: 1rem; font-weight: 600; background: var(--accent-blue); border: none; border-radius: 8px; color: white; cursor: pointer; box-shadow: 0 4px 14px rgba(56,189,248,0.3);">
                <i class="fas fa-save" style="margin-right: 8px;"></i> Update Network Device
            </button>
    </form>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fetchBtn = document.getElementById('fetch-mac-btn');
    const detectVendorBtn = document.getElementById('detect-vendor-btn');
    const nameInput = document.querySelector('input[name="name"]');
    const ipInput = document.querySelector('input[name="ip_address"]');
    const macInput = document.getElementById('mac_address');
    const vendorInput = document.getElementById('vendor_input');

    async function triggerVendorDetection() {
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        if (detectVendorBtn) {
            detectVendorBtn.textContent = 'Detecting...';
            detectVendorBtn.disabled = true;
        }

        try {
            const response = await fetch('{{ route("devices.detect-vendor") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    ip_address: ipInput.value.trim(),
                    mac_address: macInput.value.trim(),
                    name: nameInput.value.trim()
                })
            });

            const data = await response.json();
            if (data.success && data.vendor) {
                vendorInput.value = data.vendor;
            }
        } catch (err) {
            console.error('Vendor detection error:', err);
        } finally {
            if (detectVendorBtn) {
                detectVendorBtn.innerHTML = '<i class="fas fa-magic"></i> Auto Detect';
                detectVendorBtn.disabled = false;
            }
        }
    }

    if (detectVendorBtn) {
        detectVendorBtn.addEventListener('click', triggerVendorDetection);
    }

    if (fetchBtn) {
        fetchBtn.addEventListener('click', async function() {
            const ip = ipInput.value.trim();
            if (!ip) {
                alert('Please enter an IP Address first.');
                return;
            }

            fetchBtn.textContent = 'Fetching...';
            fetchBtn.disabled = true;

            try {
                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const response = await fetch('{{ route("devices.fetch-mac") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ip_address: ip, name: nameInput ? nameInput.value : '' })
                });

                const data = await response.json();
                if (data.success && data.mac) {
                    macInput.value = data.mac;
                    if (data.vendor) {
                        vendorInput.value = data.vendor;
                    } else {
                        triggerVendorDetection();
                    }
                } else {
                    alert(data.error || 'Failed to fetch MAC address.');
                }
            } catch (error) {
                alert('An error occurred while fetching the MAC address.');
                console.error(error);
            } finally {
                fetchBtn.textContent = 'Fetch MAC';
                fetchBtn.disabled = false;
            }
        });
    }

    // Auto-detect vendor when typing name or MAC if vendor is currently blank
    [nameInput, macInput].forEach(elem => {
        if (elem) {
            elem.addEventListener('blur', function() {
                if (!vendorInput.value.trim()) {
                    triggerVendorDetection();
                }
            });
        }
    });
});
</script>
@endsection
