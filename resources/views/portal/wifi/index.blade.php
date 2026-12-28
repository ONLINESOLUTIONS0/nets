@extends('portal.layouts.app')

@section('content')
<style>
.wifi-grid-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}
.wifi-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
.wifi-hosts-table { display: table; width: 100%; border-collapse: collapse; text-align: left; }
.wifi-hosts-mobile { display: none; }
@media (max-width: 768px) {
    .wifi-grid-container { grid-template-columns: 1fr; gap: 14px; }
    .wifi-form-grid { grid-template-columns: 1fr; }
    .wifi-form-grid .wifi-span-2 { grid-column: span 1 !important; }
    .wifi-hosts-table { display: none; }
    .wifi-hosts-mobile { display: flex; flex-direction: column; gap: 10px; }
}
</style>

<div class="portal-page-header">
    <div>
        <h2>WiFi &amp; Devices</h2>
        <p>Manage 2.4 GHz / 5 GHz SSIDs, passwords, QR sharing, and connected hosts.</p>
    </div>
</div>

@if(session('success'))
    <div style="background:rgba(16,185,129,0.12); border-left:4px solid #10b981; color:#10b981; padding:14px 16px; border-radius:10px; margin-bottom:16px;">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div style="background:rgba(239, 68, 68, 0.12); border-left:4px solid #ef4444; color:#ef4444; padding:14px 16px; border-radius:10px; margin-bottom:16px;">
        <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div style="background:rgba(239, 68, 68, 0.12); border-left:4px solid #ef4444; color:#ef4444; padding:14px 16px; border-radius:10px; margin-bottom:16px;">
        <i class="fas fa-exclamation-triangle"></i> {{ $errors->first() }}
    </div>
@endif

@if(!$acsDevice)
<div class="card" style="text-align:center; padding:44px 20px;">
    <i class="fas fa-router" style="font-size:2.6rem; color:var(--text-secondary); margin-bottom:12px; opacity:0.5; display:block;"></i>
    <h3 style="margin-bottom:6px; color:var(--text-primary);">No Router Linked</h3>
    <p style="color:var(--text-secondary); font-size:0.9rem; max-width:380px; margin:0 auto;">Your account does not currently have a managed TR-069 router linked. Please contact support.</p>
</div>
@else

<div class="wifi-grid-container" style="margin-bottom: 16px;">
    @foreach([['key' => 'wifi_2g', 'b' => '2g', 'label' => '2.4 GHz Network', 'btn' => '2G'], ['key' => 'wifi_5g', 'b' => '5g', 'label' => '5 GHz Network', 'btn' => '5G']] as $band)
    @php $w = $extracted[$band['key']] ?? null; $b = $band['b']; @endphp
    <div class="card" style="margin-bottom:0; padding:18px;">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border-color); padding-bottom:10px; margin-bottom:14px;">
            <h4 style="margin:0; color:var(--accent-blue); font-size:0.95rem; font-weight:800;"><i class="fas fa-wifi" style="margin-right:6px;"></i>{{ $band['label'] }}</h4>
            @if($w)
                <span style="font-size:0.72rem; font-weight:700; padding:3px 9px; border-radius:999px; background:{{ $w['enable'] == '1' ? 'rgba(16,185,129,0.14)' : 'rgba(128,128,128,0.16)' }}; color:{{ $w['enable'] == '1' ? '#10b981' : 'var(--text-secondary)' }};">
                    {{ $w['enable'] == '1' ? 'Enabled' : 'Disabled' }}
                </span>
            @endif
        </div>

        @if($w)
        <input type="hidden" id="wifi_idx_{{$b}}" value="{{ $w['idx'] }}">
        <div style="margin-bottom:12px;">
            <label style="display:block; color:var(--text-secondary); font-size:12px; font-weight:600; margin-bottom:4px;">Enable WLAN</label>
            <select id="wifi_enable_{{$b}}" onchange="toggleWiFiSettings('{{$b}}')" class="portal-input">
                <option value="1" {{ $w['enable'] == '1' ? 'selected' : '' }}>Enabled</option>
                <option value="0" {{ $w['enable'] == '0' ? 'selected' : '' }}>Disabled</option>
            </select>
        </div>

        <div id="wifi_settings_{{$b}}" class="wifi-form-grid" style="transition:opacity 0.2s; opacity:{{ $w['enable'] == '1' ? '1' : '0.4' }}; pointer-events:{{ $w['enable'] == '1' ? 'auto' : 'none' }};">
            <div class="wifi-span-2" style="grid-column: span 2;">
                <label style="display:block; color:var(--text-secondary); font-size:12px; font-weight:600; margin-bottom:4px;">SSID Name</label>
                <input type="text" id="wifi_ssid_{{$b}}" value="{{ $w['ssid'] }}" class="portal-input">
            </div>
            <div class="wifi-span-2" style="grid-column: span 2;">
                <label style="display:block; color:var(--text-secondary); font-size:12px; font-weight:600; margin-bottom:4px;">Password</label>
                <input type="text" id="wifi_pass_{{$b}}" value="{{ $w['password'] }}" class="portal-input">
            </div>
            <div>
                <label style="display:block; color:var(--text-secondary); font-size:12px; font-weight:600; margin-bottom:4px;">Band Mode</label>
                <select id="wifi_standard_{{$b}}" class="portal-input">
                    @if($b === '2g')
                        <option value="b,g,n" {{ str_contains($w['standard'], 'n') ? 'selected' : '' }}>802.11 b/g/n</option>
                        <option value="b,g" {{ $w['standard'] == 'b,g' ? 'selected' : '' }}>802.11 b/g</option>
                    @else
                        <option value="a,n,ac" {{ str_contains($w['standard'], 'ac') ? 'selected' : '' }}>802.11 a/n/ac</option>
                        <option value="a,n" {{ str_contains($w['standard'], 'a,n') && !str_contains($w['standard'], 'ac') ? 'selected' : '' }}>802.11 a/n</option>
                    @endif
                </select>
            </div>
            <div>
                <label style="display:block; color:var(--text-secondary); font-size:12px; font-weight:600; margin-bottom:4px;">Hidden SSID</label>
                <select id="wifi_hidden_{{$b}}" class="portal-input">
                    <option value="0" {{ $w['hidden'] == '0' ? 'selected' : '' }}>No</option>
                    <option value="1" {{ $w['hidden'] == '1' ? 'selected' : '' }}>Yes</option>
                </select>
            </div>
            <div>
                <label style="display:block; color:var(--text-secondary); font-size:12px; font-weight:600; margin-bottom:4px;">Channel</label>
                <select id="wifi_channel_{{$b}}" class="portal-input">
                    <option value="0">Auto</option>
                    @foreach(($b === '2g' ? range(1, 13) : [36,40,44,48,52,56,60,64,100,104,108,112,116,136,140,149,153,157,161]) as $ch)
                        <option value="{{$ch}}" {{ $w['channel'] == $ch ? 'selected' : '' }}>{{$ch}}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block; color:var(--text-secondary); font-size:12px; font-weight:600; margin-bottom:4px;">Radio Power</label>
                <select id="wifi_power_{{$b}}" class="portal-input">
                    @foreach([100, 70, 50, 35, 15] as $pwr)
                        <option value="{{$pwr}}" {{ $w['power'] == (string)$pwr ? 'selected' : '' }}>{{$pwr}}%</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block; color:var(--text-secondary); font-size:12px; font-weight:600; margin-bottom:4px;">Authentication</label>
                <select id="wifi_beacon_{{$b}}" class="portal-input">
                    <option value="None" {{ $w['beacon_type'] == 'None' ? 'selected' : '' }}>Open</option>
                    <option value="11i" {{ $w['beacon_type'] == '11i' ? 'selected' : '' }}>WPA2 Personal</option>
                    <option value="WPAand11i" {{ $w['beacon_type'] == 'WPAand11i' ? 'selected' : '' }}>WPA/WPA2 Mixed</option>
                </select>
            </div>
            <div>
                <label style="display:block; color:var(--text-secondary); font-size:12px; font-weight:600; margin-bottom:4px;">Cipher Suite</label>
                <select id="wifi_cipher_{{$b}}" class="portal-input">
                    <option value="AESEncryption" {{ $w['wpa_cipher'] == 'AESEncryption' ? 'selected' : '' }}>AES</option>
                    <option value="TKIPEncryption" {{ $w['wpa_cipher'] == 'TKIPEncryption' ? 'selected' : '' }}>TKIP</option>
                    <option value="TKIPandAESEncryption" {{ $w['wpa_cipher'] == 'TKIPandAESEncryption' ? 'selected' : '' }}>TKIP+AES</option>
                </select>
            </div>
        </div>

        <div style="display:flex; gap:10px; margin-top:16px;">
            <button type="button" onclick="saveWiFi('{{ $band['btn'] }}')" class="btn primary" style="flex:1; border-radius:12px;">Save {{ $band['btn'] }}</button>
            <button type="button" onclick="showWiFiQR('{{$b}}')" class="btn secondary" style="flex:1; border-radius:12px;"><i class="fas fa-qrcode"></i> QR Share</button>
        </div>
        @else
            <div style="color:var(--text-secondary); font-size:13px; padding:12px 0;">Band not available on this router.</div>
        @endif
    </div>
    @endforeach
</div>

<!-- Associated Hosts -->
<div class="card" style="padding:18px; margin-bottom:0;">
    <h3 style="color:var(--text-primary); margin-top:0; margin-bottom:14px; font-size:1.05rem; font-weight:800;">
        <i class="fas fa-desktop" style="color:var(--accent-purple); margin-right:6px;"></i> Connected Devices ({{ count($extracted['hosts']) }})
    </h3>
    @if(count($extracted['hosts']) > 0)
        <table class="wifi-hosts-table">
            <thead>
                <tr style="border-bottom:1px solid var(--border-color); color:var(--text-secondary); font-size:12px; text-transform:uppercase;">
                    <th style="padding:10px 8px;">Hostname</th>
                    <th style="padding:10px 8px;">IP Address</th>
                    <th style="padding:10px 8px;">MAC Address</th>
                    <th style="padding:10px 8px;">Status</th>
                    <th style="padding:10px 8px; text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($extracted['hosts'] as $host)
                @php
                    $isAct = ($host['active'] == 1 || $host['active'] === 'true' || $host['active'] === true);
                    $isBlocked = !empty($host['blocked']);
                @endphp
                <tr style="border-bottom:1px solid var(--border-color);">
                    <td style="padding:12px 8px; color:var(--text-primary); font-weight:600;">{{ $host['name'] }}</td>
                    <td style="padding:12px 8px; color:var(--text-secondary); font-family:monospace;">{{ $host['ip'] }}</td>
                    <td style="padding:12px 8px; color:var(--text-secondary); font-family:monospace;">{{ $host['mac'] }}</td>
                    <td style="padding:12px 8px;" id="status_{{ str_replace(':', '', $host['mac']) }}" data-original-status="{{ $isAct ? 'active' : 'inactive' }}">
                        @if($isBlocked)
                            <span style="color:#ef4444; font-size:12px; font-weight:700;"><i class="fas fa-ban" style="margin-right:4px;"></i>Blocked</span>
                        @else
                            <span style="color:{{ $isAct ? '#10b981' : 'var(--text-secondary)' }}; font-size:12px; font-weight:700;">{{ $isAct ? 'Active' : 'Inactive' }}</span>
                        @endif
                    </td>
                    <td style="padding:12px 8px; text-align:right;">
                        @if($isBlocked)
                            <button type="button" onclick='toggleBlockHost(this, @json($host["mac"]), "unblock", @json($host["name"]), @json($host["ip"]))' class="btn" style="padding:6px 12px; background:rgba(16,185,129,0.14); color:#10b981; border-radius:8px; font-size:12px;">Unblock</button>
                        @else
                            <button type="button" onclick='toggleBlockHost(this, @json($host["mac"]), "block", @json($host["name"]), @json($host["ip"]))' class="btn" style="padding:6px 12px; background:rgba(239,68,68,0.12); color:#ef4444; border-radius:8px; font-size:12px;">Block</button>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="wifi-hosts-mobile">
            @foreach($extracted['hosts'] as $host)
            @php
                $isAct = ($host['active'] == 1 || $host['active'] === 'true' || $host['active'] === true);
                $isBlocked = !empty($host['blocked']);
            @endphp
            <div class="portal-surface" style="padding:12px 14px; display:flex; justify-content:space-between; align-items:center; gap:10px; border-color:{{ $isBlocked ? 'rgba(239,68,68,0.38)' : 'var(--border-color)' }};">
                <div style="min-width:0;">
                    <div style="font-weight:700; color:var(--text-primary); font-size:0.9rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        {{ $host['name'] }}
                        @if($isBlocked)
                            <span style="margin-left:6px; font-size:0.68rem; background:rgba(239,68,68,0.14); color:#ef4444; padding:2px 7px; border-radius:999px;">Blocked</span>
                        @endif
                    </div>
                    <div style="font-size:0.74rem; color:var(--text-secondary); font-family:monospace; margin-top:2px;">{{ $host['ip'] }} · {{ $host['mac'] }}</div>
                </div>
                @if($isBlocked)
                    <button type="button" onclick='toggleBlockHost(this, @json($host["mac"]), "unblock", @json($host["name"]), @json($host["ip"]))' class="btn" style="padding:6px 12px; background:rgba(16,185,129,0.14); color:#10b981; border-radius:8px; font-size:0.78rem; flex-shrink:0;">Unblock</button>
                @else
                    <button type="button" onclick='toggleBlockHost(this, @json($host["mac"]), "block", @json($host["name"]), @json($host["ip"]))' class="btn" style="padding:6px 12px; background:rgba(239,68,68,0.12); color:#ef4444; border-radius:8px; font-size:0.78rem; flex-shrink:0;">Block</button>
                @endif
            </div>
            @endforeach
        </div>
    @else
        <div class="portal-surface" style="padding:28px; text-align:center; color:var(--text-secondary);">No connected devices found.</div>
    @endif
</div>

<form id="commandForm" action="{{ route('portal.wifi.update') }}" method="POST" style="display:none;">
    @csrf
    <input type="hidden" name="command" id="commandInput" value="">
    <input type="hidden" name="payload" id="payloadInput" value="">
</form>

<!-- WiFi QR Code Modal -->
<div id="wifiQrModal" class="modal">
    <div class="modal-content" style="text-align:center;">
        <h2 style="justify-content:center; color:var(--text-primary);"><i class="fas fa-qrcode" style="color:var(--accent-blue);"></i> Wi-Fi Quick Connect</h2>
        <p style="color:var(--text-secondary); font-size:0.86rem; margin-bottom:14px;" id="qrNetworkName">Scan with phone camera to connect</p>
        <div style="background:#ffffff; padding:14px; border-radius:16px; display:inline-block; margin-bottom:14px;">
            <img id="wifiQrImage" src="" alt="WiFi QR Code" style="width:190px; height:190px; display:block;">
        </div>
        <div class="portal-surface" style="padding:12px; margin-bottom:16px; text-align:left;">
            <div style="font-size:0.72rem; color:var(--text-secondary); text-transform:uppercase;">SSID</div>
            <div style="font-weight:700; color:var(--text-primary);" id="qrSsidVal">-</div>
            <div style="font-size:0.72rem; color:var(--text-secondary); text-transform:uppercase; margin-top:8px;">Password</div>
            <div style="font-weight:700; color:var(--accent-blue); font-family:monospace;" id="qrPassVal">-</div>
        </div>
        <button type="button" onclick="hideModal('wifiQrModal')" class="btn secondary" style="width:100%;">Close</button>
    </div>
</div>

<script>
function showWiFiQR(band) {
    const ssid = document.getElementById('wifi_ssid_' + band)?.value || '';
    const pass = document.getElementById('wifi_pass_' + band)?.value || '';
    const auth = document.getElementById('wifi_beacon_' + band)?.value || 'WPA';
    const type = (auth === 'None') ? 'nopass' : 'WPA';
    const qrData = `WIFI:T:${type};S:${ssid};P:${pass};;`;
    document.getElementById('qrNetworkName').innerText = `Scan to join ${band.toUpperCase()} network`;
    document.getElementById('qrSsidVal').innerText = ssid || 'N/A';
    document.getElementById('qrPassVal').innerText = pass || '(No Password)';
    document.getElementById('wifiQrImage').src = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=10&data=${encodeURIComponent(qrData)}`;
    showModal('wifiQrModal');
}

function saveWiFi(band) {
    const b = band === '2G' ? '2g' : '5g';
    const el = id => document.getElementById(id);
    if (!el('wifi_ssid_' + b)) return;
    const payload = {
        idx: el('wifi_idx_' + b)?.value || (band === '2G' ? 1 : 5),
        enable: el('wifi_enable_' + b).value,
        ssid: el('wifi_ssid_' + b).value.trim(),
        hidden: el('wifi_hidden_' + b).value,
        standard: el('wifi_standard_' + b).value,
        channel: el('wifi_channel_' + b).value,
        power: el('wifi_power_' + b).value,
        beacon_type: el('wifi_beacon_' + b).value,
        wpa_cipher: el('wifi_cipher_' + b).value,
        password: el('wifi_pass_' + b).value.trim()
    };
    if (!payload.ssid) { alert("SSID cannot be empty."); return; }
    if (payload.beacon_type !== 'None' && payload.password.length < 8) {
        alert("Password must be at least 8 characters long for WPA/WPA2.");
        return;
    }
    document.getElementById('commandInput').value = band === '2G' ? 'ChangeWiFi2G' : 'ChangeWiFi5G';
    document.getElementById('payloadInput').value = JSON.stringify(payload);
    document.getElementById('commandForm').submit();
}

function toggleWiFiSettings(band) {
    const isEnabled = document.getElementById('wifi_enable_' + band).value === '1';
    const settingsDiv = document.getElementById('wifi_settings_' + band);
    if (settingsDiv) {
        settingsDiv.style.opacity = isEnabled ? '1' : '0.4';
        settingsDiv.style.pointerEvents = isEnabled ? 'auto' : 'none';
    }
}

function toggleBlockHost(btn, mac, actionOverride, hostName, hostIp) {
    const action = actionOverride || (btn.innerText.trim() === 'Block' ? 'block' : 'unblock');
    const blocking = action === 'block';
    const promptMsg = blocking
        ? `Block ${hostName || mac} (${mac})? Its phone/device will be disconnected and blocked from connecting to Wi-Fi and internet.`
        : `Unblock ${hostName || mac} (${mac})? Wi-Fi and internet access will be restored.`;
    if (!confirm(promptMsg)) return;
    document.getElementById('commandInput').value = 'BlockHost';
    document.getElementById('payloadInput').value = JSON.stringify({
        mac,
        action,
        name: hostName || '',
        ip: hostIp || '',
    });
    document.getElementById('commandForm').submit();
}
</script>
@endif
@endsection
