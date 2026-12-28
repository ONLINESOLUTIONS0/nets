@extends('layouts.app')

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 1.8rem; color: var(--text-primary);">Add Network Device</h1>
        <p style="color: var(--text-secondary); margin-top: 4px; font-size: 0.9rem;">Register Wireless AP/PTP or Fiber infrastructure devices by Service Area</p>
    </div>
    <a href="{{ route('devices.index') }}" class="btn" style="background: var(--surface-subtle); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px; padding: 10px 18px; text-decoration: none;"><i class="fas fa-arrow-left"></i> Back to Device List</a>
</div>

<div class="glass-card" style="max-width: 820px; margin: 0 auto; background: var(--card-bg); border: 1px solid var(--glass-border); border-radius: 14px; padding: 28px;">
    @if($errors->any())
        <div style="background: rgba(225, 29, 72, 0.1); color: #f43f5e; padding: 16px; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(225, 29, 72, 0.2);">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $initialMedium = old('connection_type', 'Wireless');
        $initialCategory = old('device_type', $initialMedium === 'Wireless' ? 'Wireless AP' : 'OLT / Headend');
    @endphp

    <form action="{{ route('devices.store') }}" method="POST">
        @csrf

        <!-- 1. Network Medium Option ABOVE Device Category -->
        <div style="margin-bottom: 20px;">
            <label style="color: var(--text-primary); font-size: 0.9rem; font-weight: 700; display: block; margin-bottom: 10px;">
                Network Connection Type * <span style="color: var(--text-secondary); font-weight: 400; font-size: 0.8rem;">(Select Wireless or Fiber first)</span>
            </label>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <label id="card-wireless" style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 12px; border: 2px solid rgba(56,189,248,0.45); background: rgba(56,189,248,0.10); cursor: pointer;">
                    <input type="radio" name="connection_type" value="Wireless" {{ $initialMedium === 'Wireless' ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: #38bdf8;">
                    <div>
                        <div style="color: var(--text-primary); font-weight: 700; font-size: 1rem;"><i class="fas fa-broadcast-tower" style="color: var(--accent-blue); margin-right: 6px;"></i> Wireless</div>
                        <div style="color: var(--text-secondary); font-size: 0.78rem;">Base Station AP / Wireless PTP Backhaul</div>
                    </div>
                </label>
                <label id="card-fiber" style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: 12px; border: 1px solid var(--border-color); background: var(--surface-subtle); cursor: pointer;">
                    <input type="radio" name="connection_type" value="Fiber" {{ $initialMedium === 'Fiber' ? 'checked' : '' }} style="width: 18px; height: 18px; accent-color: #10b981;">
                    <div>
                        <div style="color: var(--text-primary); font-weight: 700; font-size: 1rem;"><i class="fas fa-network-wired" style="color: #10b981; margin-right: 6px;"></i> Fiber</div>
                        <div style="color: var(--text-secondary); font-size: 0.78rem;">OLT / Core Router / Switch / Edge Gateway</div>
                    </div>
                </label>
            </div>
        </div>

        <!-- 2. Filtered Device Category + Name -->
        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <div class="form-group">
                <label style="color: var(--text-primary); font-size: 0.9rem; font-weight: 600;">Device Category *</label>
                <select id="device_type" name="device_type" required data-initial="{{ $initialCategory }}" style="width: 100%; padding: 11px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px;">
                </select>
            </div>
            <div class="form-group">
                <label style="color: var(--text-primary); font-size: 0.9rem; font-weight: 600;">Device Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Pulwama-Tower-AP1" style="width: 100%; padding: 11px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px;">
            </div>
        </div>

        <!-- 3. Service Area & Location -->
        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <div class="form-group">
                <label style="color: var(--text-primary); font-size: 0.9rem; font-weight: 600;">Service Area / Zone</label>
                <select name="zone_id" style="width: 100%; padding: 11px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px;">
                    <option value="">-- All Areas / Unassigned --</option>
                    @foreach(($zones ?? \App\Models\OltZone::orderBy('name')->get()) as $z)
                        <option value="{{ $z->id }}" {{ (int) old('zone_id') === (int) $z->id ? 'selected' : '' }}>{{ $z->name }} ({{ $z->code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label style="color: var(--text-primary); font-size: 0.9rem; font-weight: 600;">POP / Tower Location</label>
                <input type="text" name="location" value="{{ old('location') }}" placeholder="e.g. Main Tower - Sector North" style="width: 100%; padding: 11px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px;">
            </div>
        </div>

        <!-- 4. Network IP, MAC & Vendor -->
        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <div class="form-group">
                <label style="color: var(--text-primary); font-size: 0.9rem; font-weight: 600;">IP Address *</label>
                <input type="text" name="ip_address" value="{{ old('ip_address') }}" required placeholder="e.g. 10.99.2.10" style="width: 100%; padding: 11px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px;">
            </div>
            <div class="form-group">
                <label style="color: var(--text-primary); font-size: 0.9rem; font-weight: 600;">MAC Address</label>
                <div style="display: flex; gap: 8px;">
                    <input type="text" id="mac_address" name="mac_address" value="{{ old('mac_address') }}" placeholder="00:1A:2B:3C:4D:5E" style="flex: 1; padding: 11px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px;">
                    <button type="button" id="fetch-mac-btn" class="btn" style="background: rgba(56, 189, 248, 0.15); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.3); white-space: nowrap; border-radius: 8px; cursor: pointer;">Fetch MAC</button>
                </div>
            </div>
        </div>

        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px;">
            <div class="form-group">
                <label style="color: var(--text-primary); font-size: 0.9rem; font-weight: 600;">Vendor / Make</label>
                <div style="display: flex; gap: 8px;">
                    <input type="text" id="vendor_input" name="vendor" value="{{ old('vendor') }}" placeholder="e.g. Ubiquiti, MikroTik, Cambium, Huawei..." style="flex: 1; padding: 11px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px;">
                    <button type="button" id="detect-vendor-btn" class="btn" style="background: rgba(168, 85, 247, 0.15); color: var(--accent-purple); border: 1px solid rgba(168, 85, 247, 0.3); white-space: nowrap; border-radius: 8px; cursor: pointer;"><i class="fas fa-magic"></i> Auto Detect</button>
                </div>
            </div>
            <div class="form-group" style="display: flex; align-items: center; padding-top: 24px;">
                <label style="display: flex; align-items: center; cursor: pointer; color: var(--text-primary); font-size: 0.9rem; font-weight: 600;">
                    <input type="checkbox" name="enable_alerts" value="1" {{ old('enable_alerts', true) ? 'checked' : '' }} style="width: 18px; height: 18px; margin-right: 10px; accent-color: var(--accent-blue);">
                    Enable Outage Notifications
                </label>
            </div>
        </div>

        <!-- 5. Conditional Wireless Radio Section -->
        <div id="wireless-fields" style="padding: 16px; border-radius: 10px; background: rgba(56,189,248,0.06); border: 1px solid rgba(56,189,248,0.2); margin-bottom: 22px;">
            <div style="color: var(--accent-blue); font-weight: 700; font-size: 0.9rem; margin-bottom: 12px;">
                <i class="fas fa-wifi"></i> Wireless Sector / AP Settings
            </div>
            <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="color: var(--text-primary); font-size: 0.85rem; font-weight: 600;">Wireless SSID</label>
                    <input type="text" name="ssid" value="{{ old('ssid') }}" placeholder="e.g. ABSNET-Sector-North" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px;">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="color: var(--text-primary); font-size: 0.85rem; font-weight: 600;">Frequency / Channel</label>
                    <input type="text" name="frequency" value="{{ old('frequency') }}" placeholder="e.g. 5.8 GHz / Ch 149" style="width: 100%; padding: 10px 14px; background: var(--card-bg); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px;">
                </div>
            </div>
        </div>

        <div style="text-align: right;">
            <button type="submit" class="btn btn-primary" style="padding: 12px 32px; font-size: 1rem; font-weight: 600; background: var(--accent-blue); border: none; border-radius: 8px; color: white; cursor: pointer; box-shadow: 0 4px 14px rgba(56,189,248,0.3);">
                <i class="fas fa-save" style="margin-right: 8px;"></i> Save Network Device
            </button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const categoriesByMedium = {
        Wireless: [
            { value: 'Wireless AP', label: 'Wireless AP (Customer Base Station)' },
            { value: 'Wireless PTP', label: 'Wireless PTP (Backhaul Link)' },
            { value: 'Router / Switch', label: 'Tower Router / Switch' }
        ],
        Fiber: [
            { value: 'OLT / Headend', label: 'OLT / GPON Headend' },
            { value: 'Core Router', label: 'Core Router (MikroTik / BNG / CCR)' },
            { value: 'Distribution Switch', label: 'Distribution / Aggregation Switch' },
            { value: 'Access Switch', label: 'Access Switch' },
            { value: 'Edge Gateway', label: 'Edge Gateway / Firewall' },
            { value: 'Server Host', label: 'Server / DNS / ACS Host' }
        ]
    };

    const radios = document.querySelectorAll('input[name="connection_type"]');
    const categorySelect = document.getElementById('device_type');
    const wirelessFields = document.getElementById('wireless-fields');
    const cardWireless = document.getElementById('card-wireless');
    const cardFiber = document.getElementById('card-fiber');

    function syncMediumUi(medium, preferredCategory) {
        const opts = categoriesByMedium[medium] || categoriesByMedium.Fiber;
        const currentVal = preferredCategory || categorySelect.value;
        categorySelect.innerHTML = '';
        let matched = false;
        opts.forEach(function(item) {
            const o = document.createElement('option');
            o.value = item.value;
            o.textContent = item.label;
            if (currentVal === item.value) {
                o.selected = true;
                matched = true;
            }
            categorySelect.appendChild(o);
        });
        if (!matched && opts.length > 0) {
            categorySelect.value = opts[0].value;
        }

        const isWireless = medium === 'Wireless';
        wirelessFields.style.display = isWireless ? 'block' : 'none';
        cardWireless.style.borderColor = isWireless ? 'rgba(56,189,248,0.65)' : 'var(--border-color)';
        cardWireless.style.background = isWireless ? 'rgba(56,189,248,0.12)' : 'var(--card-bg-hover)';
        cardFiber.style.borderColor = !isWireless ? 'rgba(16,185,129,0.65)' : 'var(--border-color)';
        cardFiber.style.background = !isWireless ? 'rgba(16,185,129,0.12)' : 'var(--card-bg-hover)';
    }

    const checked = document.querySelector('input[name="connection_type"]:checked');
    syncMediumUi(checked ? checked.value : 'Wireless', categorySelect.dataset.initial);
    radios.forEach(function(r) {
        r.addEventListener('change', function() { syncMediumUi(this.value, ''); });
    });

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
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ ip_address: ipInput.value.trim(), mac_address: macInput.value.trim(), name: nameInput ? nameInput.value.trim() : '' })
            });
            const data = await response.json();
            if (data.success && data.vendor) vendorInput.value = data.vendor;
        } catch (err) {
            console.error(err);
        } finally {
            if (detectVendorBtn) {
                detectVendorBtn.innerHTML = '<i class="fas fa-magic"></i> Auto Detect';
                detectVendorBtn.disabled = false;
            }
        }
    }

    if (detectVendorBtn) detectVendorBtn.addEventListener('click', triggerVendorDetection);

    if (fetchBtn) {
        fetchBtn.addEventListener('click', async function() {
            const ip = ipInput.value.trim();
            if (!ip) { alert('Please enter an IP Address first.'); return; }
            fetchBtn.textContent = 'Fetching...';
            fetchBtn.disabled = true;
            try {
                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const response = await fetch('{{ route("devices.fetch-mac") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: JSON.stringify({ ip_address: ip, name: nameInput ? nameInput.value : '' })
                });
                const data = await response.json();
                if (data.success && data.mac) {
                    macInput.value = data.mac;
                    if (data.vendor) vendorInput.value = data.vendor; else triggerVendorDetection();
                } else {
                    alert(data.error || 'Failed to fetch MAC address.');
                }
            } catch (error) {
                alert('An error occurred while fetching the MAC address.');
            } finally {
                fetchBtn.textContent = 'Fetch MAC';
                fetchBtn.disabled = false;
            }
        });
    }

    [nameInput, macInput].forEach(elem => {
        if (elem) elem.addEventListener('blur', function() { if (!vendorInput.value.trim()) triggerVendorDetection(); });
    });
});
</script>
@endsection
