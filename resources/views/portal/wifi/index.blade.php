@extends('portal.layouts.app')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h2 style="margin:0; font-size:1.8rem;">WiFi & Devices</h2>
        <div style="color:var(--text-secondary); margin-top:4px;">Manage your home network settings and associated devices.</div>
    </div>
</div>

@if(session('success'))
    <div style="background:rgba(16,185,129,0.1); border-left:4px solid var(--success); color:var(--success); padding:16px; border-radius:8px; margin-bottom:24px;">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div style="background:rgba(239, 68, 68, 0.1); border-left:4px solid var(--danger); color:#fca5a5; padding:16px; border-radius:8px; margin-bottom:24px;">
        <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
    </div>
@endif

@if($errors->any())
    <div style="background:rgba(239, 68, 68, 0.1); border-left:4px solid var(--danger); color:#fca5a5; padding:16px; border-radius:8px; margin-bottom:24px;">
        <i class="fas fa-exclamation-triangle"></i> {{ $errors->first() }}
    </div>
@endif

<style>
@media (max-width: 768px) {
    .wifi-grid-container {
        grid-template-columns: 1fr !important;
        gap: 16px !important;
    }
    .wifi-form-grid {
        grid-template-columns: 1fr !important;
    }
    .wifi-form-grid div[style*="grid-column: span 2"] {
        grid-column: span 1 !important;
    }
}
</style>

@if(!$acsDevice)
<div class="card" style="text-align:center; padding:48px 24px;">
    <i class="fas fa-router" style="font-size:3rem; color:var(--text-secondary); margin-bottom:16px; opacity:0.5;"></i>
    <h3 style="margin-bottom:8px;">No Router Linked</h3>
    <p style="color:var(--text-secondary); font-size:0.95rem; max-width:400px; margin:0 auto;">Your account currently does not have a managed router linked to it. Please contact support to link your device.</p>
</div>
@else

    <!-- WI-FI GRID -->
    <div class="glass-card" style="background: rgba(30, 41, 59, 0.7); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 16px; overflow: hidden; padding: 24px;">
                <h3 style="color: #f1f5f9; margin-top: 0; margin-bottom: 20px;"><i class="fas fa-wifi" style="color: #60a5fa; margin-right: 8px;"></i> Wi-Fi Settings</h3>
                <div class="wifi-grid-container" style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                    <div>
                                                                        <h4 style="color: #818cf8; font-size: 13px; text-transform: uppercase; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">2.4 GHz Network</h4>
                        @php $w = $extracted['wifi_2g'] ?? null; $b = '2g'; @endphp
                        @if($w)
                        <input type="hidden" id="wifi_idx_{{$b}}" value="{{ $w['idx'] }}">
                        <div style="margin-top: 12px; margin-bottom: 12px;">
                            <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Enable WLAN</label>
                            <select id="wifi_enable_{{$b}}" onchange="toggleWiFiSettings('{{$b}}')" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                <option value="1" {{ $w['enable'] == '1' ? 'selected' : '' }}>Enabled</option>
                                <option value="0" {{ $w['enable'] == '0' ? 'selected' : '' }}>Disabled</option>
                            </select>
                        </div>
                        <div id="wifi_settings_{{$b}}" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; transition: opacity 0.3s; opacity: {{ $w['enable'] == '1' ? '1' : '0.4' }}; pointer-events: {{ $w['enable'] == '1' ? 'auto' : 'none' }};">
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Band Mode</label>
                                <select id="wifi_standard_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="b,g,n" {{ str_contains($w['standard'], 'n') ? 'selected' : '' }}>802.11 b/g/n</option>
                                    <option value="b,g" {{ $w['standard'] == 'b,g' ? 'selected' : '' }}>802.11 b/g</option>
                                </select>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">SSID Name</label>
                                <input type="text" id="wifi_ssid_{{$b}}" value="{{ $w['ssid'] }}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Hidden SSID</label>
                                <select id="wifi_hidden_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="0" {{ $w['hidden'] == '0' ? 'selected' : '' }}>No</option>
                                    <option value="1" {{ $w['hidden'] == '1' ? 'selected' : '' }}>Yes</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Channel</label>
                                <select id="wifi_channel_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="0">Auto</option>
                                    @for($ch=1; $ch<=13; $ch++)
                                    <option value="{{$ch}}" {{ $w['channel'] == $ch ? 'selected' : '' }}>{{$ch}}</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Radio Power</label>
                                <select id="wifi_power_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="100" {{ $w['power'] == '100' ? 'selected' : '' }}>100%</option>
                                    <option value="70" {{ $w['power'] == '70' ? 'selected' : '' }}>70%</option>
                                    <option value="50" {{ $w['power'] == '50' ? 'selected' : '' }}>50%</option>
                                    <option value="35" {{ $w['power'] == '35' ? 'selected' : '' }}>35%</option>
                                    <option value="15" {{ $w['power'] == '15' ? 'selected' : '' }}>15%</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Authentication</label>
                                <select id="wifi_beacon_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="None" {{ $w['beacon_type'] == 'None' ? 'selected' : '' }}>Open</option>
                                    <option value="11i" {{ $w['beacon_type'] == '11i' ? 'selected' : '' }}>WPA2 Personal</option>
                                    <option value="WPAand11i" {{ $w['beacon_type'] == 'WPAand11i' ? 'selected' : '' }}>WPA/WPA2 Mixed</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Cipher Suite</label>
                                <select id="wifi_cipher_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="AESEncryption" {{ $w['wpa_cipher'] == 'AESEncryption' ? 'selected' : '' }}>AES</option>
                                    <option value="TKIPEncryption" {{ $w['wpa_cipher'] == 'TKIPEncryption' ? 'selected' : '' }}>TKIP</option>
                                    <option value="TKIPandAESEncryption" {{ $w['wpa_cipher'] == 'TKIPandAESEncryption' ? 'selected' : '' }}>TKIP+AES</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Password</label>
                                <input type="text" id="wifi_pass_{{$b}}" value="{{ $w['password'] }}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                            </div>
                        </div>
                        @else
                        <div style="color: #94a3b8; font-size: 13px; margin-top: 12px;">Not Available</div>
                        @endif
                        <div style="display: flex; gap: 10px; margin-top: 16px;">
                            <button onclick="saveWiFi('2G')" class="btn" style="flex: 1; padding: 10px; background: rgba(96, 165, 250, 0.1); border: 1px solid rgba(96, 165, 250, 0.2); color: #60a5fa; border-radius: 8px; cursor: pointer; font-weight: 500;">Save 2.4G</button>
                            <button onclick="showWiFiQR('2g')" class="btn" style="flex: 1; padding: 10px; background: rgba(129, 140, 248, 0.12); border: 1px solid rgba(129, 140, 248, 0.3); color: #818cf8; border-radius: 8px; cursor: pointer; font-weight: 500;"><i class="fas fa-qrcode"></i> Share QR</button>
                        </div>
                    </div>
                    <div>
                        <h4 style="color: #818cf8; font-size: 13px; text-transform: uppercase; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 8px;">5 GHz Network</h4>
                        @php $w = $extracted['wifi_5g'] ?? null; $b = '5g'; @endphp
                        @if($w)
                        <input type="hidden" id="wifi_idx_{{$b}}" value="{{ $w['idx'] }}">
                        <div style="margin-top: 12px; margin-bottom: 12px;">
                            <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Enable WLAN</label>
                            <select id="wifi_enable_{{$b}}" onchange="toggleWiFiSettings('{{$b}}')" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                <option value="1" {{ $w['enable'] == '1' ? 'selected' : '' }}>Enabled</option>
                                <option value="0" {{ $w['enable'] == '0' ? 'selected' : '' }}>Disabled</option>
                            </select>
                        </div>
                        <div id="wifi_settings_{{$b}}" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; transition: opacity 0.3s; opacity: {{ $w['enable'] == '1' ? '1' : '0.4' }}; pointer-events: {{ $w['enable'] == '1' ? 'auto' : 'none' }};">
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Band Mode</label>
                                <select id="wifi_standard_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="a,n,ac" {{ str_contains($w['standard'], 'ac') ? 'selected' : '' }}>802.11 a/n/ac</option>
                                    <option value="a,n" {{ str_contains($w['standard'], 'a,n') && !str_contains($w['standard'], 'ac') ? 'selected' : '' }}>802.11 a/n</option>
                                </select>
                            </div>
                            <div style="grid-column: span 2;">
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">SSID Name</label>
                                <input type="text" id="wifi_ssid_{{$b}}" value="{{ $w['ssid'] }}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Hidden SSID</label>
                                <select id="wifi_hidden_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="0" {{ $w['hidden'] == '0' ? 'selected' : '' }}>No</option>
                                    <option value="1" {{ $w['hidden'] == '1' ? 'selected' : '' }}>Yes</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Channel</label>
                                <select id="wifi_channel_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="0">Auto</option>
                                    @foreach([36,40,44,48,52,56,60,64,100,104,108,112,116,136,140,149,153,157,161] as $ch)
                                    <option value="{{$ch}}" {{ $w['channel'] == $ch ? 'selected' : '' }}>{{$ch}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Radio Power</label>
                                <select id="wifi_power_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="100" {{ $w['power'] == '100' ? 'selected' : '' }}>100%</option>
                                    <option value="70" {{ $w['power'] == '70' ? 'selected' : '' }}>70%</option>
                                    <option value="50" {{ $w['power'] == '50' ? 'selected' : '' }}>50%</option>
                                    <option value="35" {{ $w['power'] == '35' ? 'selected' : '' }}>35%</option>
                                    <option value="15" {{ $w['power'] == '15' ? 'selected' : '' }}>15%</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Authentication</label>
                                <select id="wifi_beacon_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="None" {{ $w['beacon_type'] == 'None' ? 'selected' : '' }}>Open</option>
                                    <option value="11i" {{ $w['beacon_type'] == '11i' ? 'selected' : '' }}>WPA2 Personal</option>
                                    <option value="WPAand11i" {{ $w['beacon_type'] == 'WPAand11i' ? 'selected' : '' }}>WPA/WPA2 Mixed</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Cipher Suite</label>
                                <select id="wifi_cipher_{{$b}}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                                    <option value="AESEncryption" {{ $w['wpa_cipher'] == 'AESEncryption' ? 'selected' : '' }}>AES</option>
                                    <option value="TKIPEncryption" {{ $w['wpa_cipher'] == 'TKIPEncryption' ? 'selected' : '' }}>TKIP</option>
                                    <option value="TKIPandAESEncryption" {{ $w['wpa_cipher'] == 'TKIPandAESEncryption' ? 'selected' : '' }}>TKIP+AES</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; color: #94a3b8; font-size: 12px; margin-bottom: 4px;">Password</label>
                                <input type="text" id="wifi_pass_{{$b}}" value="{{ $w['password'] }}" style="width: 100%; padding: 8px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; color: white; outline: none; box-sizing: border-box;">
                            </div>
                        </div>
                        @else
                        <div style="color: #94a3b8; font-size: 13px; margin-top: 12px;">Not Available</div>
                        @endif
                        <div style="display: flex; gap: 10px; margin-top: 16px;">
                            <button onclick="saveWiFi('5G')" class="btn" style="flex: 1; padding: 10px; background: rgba(96, 165, 250, 0.1); border: 1px solid rgba(96, 165, 250, 0.2); color: #60a5fa; border-radius: 8px; cursor: pointer; font-weight: 500;">Save 5G</button>
                            <button onclick="showWiFiQR('5g')" class="btn" style="flex: 1; padding: 10px; background: rgba(129, 140, 248, 0.12); border: 1px solid rgba(129, 140, 248, 0.3); color: #818cf8; border-radius: 8px; cursor: pointer; font-weight: 500;"><i class="fas fa-qrcode"></i> Share QR</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        

    <!-- ASSOCIATED HOSTS -->
    <div style="margin-top: 24px;">
            <div class="glass-card" style="background: rgba(30, 41, 59, 0.7); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 16px; overflow: hidden; padding: 24px;">
                <h3 style="color: #f1f5f9; margin-top: 0; margin-bottom: 20px;"><i class="fas fa-desktop" style="color: #818cf8; margin-right: 8px;"></i> Associated Hosts</h3>
                @if(count($extracted['hosts']) > 0)
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); color: #94a3b8; font-size: 13px;">
                            <th style="padding: 12px 8px;">Hostname</th>
                            <th style="padding: 12px 8px;">IP Address</th>
                            <th style="padding: 12px 8px;">MAC Address</th>
                            <th style="padding: 12px 8px;">Status</th>
                            <th style="padding: 12px 8px; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($extracted['hosts'] as $host)
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                            <td style="padding: 12px 8px; color: white;">{{ $host['name'] }}</td>
                            <td style="padding: 12px 8px; color: #cbd5e1; font-family: monospace;">{{ $host['ip'] }}</td>
                            <td style="padding: 12px 8px; color: #cbd5e1; font-family: monospace;">{{ $host['mac'] }}</td>
                            <td style="padding: 12px 8px;" id="status_{{ str_replace(':', '', $host['mac']) }}" data-original-status="{{ ($host['active'] == 1 || $host['active'] === 'true' || $host['active'] === true) ? 'active' : 'inactive' }}">
                                @if($host['active'] == 1 || $host['active'] === 'true' || $host['active'] === true)
                                    <span style="color: #4ade80; font-size: 12px;"><i class="fas fa-circle" style="font-size: 8px; margin-right: 4px;"></i>Active</span>
                                @else
                                    <span style="color: #64748b; font-size: 12px;"><i class="fas fa-circle" style="font-size: 8px; margin-right: 4px;"></i>Inactive</span>
                                @endif
                            </td>
                            <td style="padding: 12px 8px; text-align: right;">
                                <button onclick="toggleBlockHost(this, '{{ $host['mac'] }}')" class="btn" style="padding: 6px 12px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; border-radius: 6px; cursor: pointer; font-size: 12px;">Block</button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <div style="padding: 30px; background: rgba(255,255,255,0.02); border-radius: 8px; border: 1px dashed rgba(255,255,255,0.1); color: #94a3b8; text-align: center;">
                    No associated hosts found on this device.
                </div>
                @endif
            </div>
        </div>

    <!-- COMMAND FORM -->
    <form id="commandForm" action="{{ route('portal.wifi.update') }}" method="POST" style="display: none;">
        @csrf
        <input type="hidden" name="command" id="commandInput" value="">
        <input type="hidden" name="payload" id="payloadInput" value="">
    </form>

    <!-- WiFi QR Code Modal -->
    <div id="wifiQrModal" class="modal">
        <div class="modal-content" style="text-align: center;">
            <h2 style="justify-content: center;"><i class="fas fa-qrcode" style="color: var(--accent-blue);"></i> Wi-Fi Quick Connect</h2>
            <p style="color: var(--text-secondary); font-size: 0.88rem; margin-bottom: 16px;" id="qrNetworkName">Scan with phone camera to connect</p>

            <div style="background: #ffffff; padding: 16px; border-radius: 16px; display: inline-block; margin-bottom: 16px; box-shadow: 0 8px 24px rgba(0,0,0,0.4);">
                <img id="wifiQrImage" src="" alt="WiFi QR Code" style="width: 200px; height: 200px; display: block;">
            </div>

            <div style="background: rgba(0,0,0,0.2); border: 1px solid var(--glass-border); padding: 12px; border-radius: 10px; margin-bottom: 20px; text-align: left;">
                <div style="font-size: 0.78rem; color: var(--text-secondary); text-transform: uppercase; margin-bottom: 2px;">SSID</div>
                <div style="font-weight: 700; color: #fff; font-size: 0.95rem;" id="qrSsidVal">-</div>
                <div style="font-size: 0.78rem; color: var(--text-secondary); text-transform: uppercase; margin-top: 8px; margin-bottom: 2px;">Password</div>
                <div style="font-weight: 700; color: var(--accent-blue); font-size: 0.95rem; font-family: monospace;" id="qrPassVal">-</div>
            </div>

            <button onclick="hideModal('wifiQrModal')" class="btn secondary" style="width: 100%;">Close</button>
        </div>
    </div>

    <script>
    function showWiFiQR(band) {
        let ssid = document.getElementById('wifi_ssid_' + band) ? document.getElementById('wifi_ssid_' + band).value : '';
        let pass = document.getElementById('wifi_pass_' + band) ? document.getElementById('wifi_pass_' + band).value : '';
        let auth = document.getElementById('wifi_beacon_' + band) ? document.getElementById('wifi_beacon_' + band).value : 'WPA';
        
        let type = (auth === 'None') ? 'nopass' : 'WPA';
        let qrData = `WIFI:T:${type};S:${ssid};P:${pass};;`;
        
        document.getElementById('qrNetworkName').innerText = `Scan to join ${band.toUpperCase()} network`;
        document.getElementById('qrSsidVal').innerText = ssid || 'N/A';
        document.getElementById('qrPassVal').innerText = pass || '(No Password)';
        document.getElementById('wifiQrImage').src = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=10&data=${encodeURIComponent(qrData)}`;
        
        showModal('wifiQrModal');
    }

    function saveWiFi(band) {
        let b = band === '2G' ? '2g' : '5g';
        let el = (id) => document.getElementById(id);
        if (!el('wifi_ssid_' + b)) return;
        
        let payload = {
            idx: el('wifi_idx_' + b) ? el('wifi_idx_' + b).value : (band === '2G' ? 1 : 5),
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
        
        if (!payload.ssid) {
            alert("SSID cannot be empty.");
            return;
        }
        if (payload.beacon_type !== 'None' && payload.password.length < 8) {
            alert("Password must be at least 8 characters long for WPA/WPA2.");
            return;
        }
        
        document.getElementById('commandInput').value = band === '2G' ? 'ChangeWiFi2G' : 'ChangeWiFi5G';
        document.getElementById('payloadInput').value = JSON.stringify(payload);
        document.getElementById('commandForm').submit();
    }

    function toggleWiFiSettings(band) {
        let isEnabled = document.getElementById('wifi_enable_' + band).value === '1';
        let settingsDiv = document.getElementById('wifi_settings_' + band);
        if (settingsDiv) {
            settingsDiv.style.opacity = isEnabled ? '1' : '0.4';
            settingsDiv.style.pointerEvents = isEnabled ? 'auto' : 'none';
        }
    }

    function toggleBlockHost(btn, mac) {
        let cleanMac = mac.replace(/:/g, '');
        let statusTd = document.getElementById('status_' + cleanMac);
        
        if (btn.innerText === 'Block') {
            if(confirm("Are you sure you want to block the MAC Address: " + mac + "?")) {
                btn.innerText = 'Unblock';
                btn.style.background = 'rgba(16, 185, 129, 0.1)';
                btn.style.border = '1px solid rgba(16, 185, 129, 0.2)';
                btn.style.color = '#10b981';
                
                if (statusTd) {
                    statusTd.innerHTML = '<span style="color: #ef4444; font-size: 12px;"><i class="fas fa-ban" style="font-size: 10px; margin-right: 4px;"></i>Blocked</span>';
                }
                
                let payload = { mac: mac, action: 'block' };
                document.getElementById('commandInput').value = 'BlockHost';
                document.getElementById('payloadInput').value = JSON.stringify(payload);
            }
        } else {
            if(confirm("Are you sure you want to unblock the MAC Address: " + mac + "?")) {
                btn.innerText = 'Block';
                btn.style.background = 'rgba(239, 68, 68, 0.1)';
                btn.style.border = '1px solid rgba(239, 68, 68, 0.2)';
                btn.style.color = '#ef4444';
                
                if (statusTd) {
                    let origStatus = statusTd.getAttribute('data-original-status');
                    if (origStatus === 'active') {
                        statusTd.innerHTML = '<span style="color: #4ade80; font-size: 12px;"><i class="fas fa-circle" style="font-size: 8px; margin-right: 4px;"></i>Active</span>';
                    } else {
                        statusTd.innerHTML = '<span style="color: #64748b; font-size: 12px;"><i class="fas fa-circle" style="font-size: 8px; margin-right: 4px;"></i>Inactive</span>';
                    }
                }
                
                let payload = { mac: mac, action: 'unblock' };
                document.getElementById('commandInput').value = 'BlockHost';
                document.getElementById('payloadInput').value = JSON.stringify(payload);
            }
        }
    }
    </script>
@endif

@endsection