@extends('layouts.app')
@section('title', 'ACS Server Configurations – NetMon Pro')

@section('content')
<div style="max-width: 820px; margin: 0 auto; padding-top: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
        <div>
            <h1 style="font-size:2rem; font-weight:800; letter-spacing:-0.03em; margin: 0;">ACS Server Configurations</h1>
            <p style="color: var(--text-secondary); margin: 6px 0 0; font-size: 0.92rem;">Run the built-in TR-069 ACS on this portal, or connect an external GenieACS server.</p>
        </div>
        <a href="{{ route('acs-devices.index') }}" style="padding: 10px 18px; background: rgba(99,102,241,0.12); color: #818cf8; border: 1px solid rgba(99,102,241,0.25); border-radius: var(--radius-sm); text-decoration: none; font-weight: 600; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 8px;">
            <i class="fas fa-satellite-dish"></i> ACS Devices
        </a>
    </div>
    
    @if(session('success'))
        <div style="background: rgba(34,197,94,0.15); border-left: 4px solid #22c55e; color: #22c55e; padding: 12px 20px; border-radius: var(--radius-sm); margin-bottom: 20px;">
            <i class="fas fa-check-circle" style="margin-right: 6px;"></i> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background: rgba(239,68,68,0.15); border-left: 4px solid #ef4444; color: var(--accent-red); padding: 12px 20px; border-radius: var(--radius-sm); margin-bottom: 20px;">
            <i class="fas fa-exclamation-triangle" style="margin-right: 6px;"></i> {{ session('error') }}
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div style="background: rgba(239,68,68,0.15); border-left: 4px solid #ef4444; color: var(--accent-red); padding: 12px 20px; border-radius: var(--radius-sm); margin-bottom: 20px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $acsMode = old('acs_mode', $settings['acs_mode'] ?? 'auto');
        $inputStyle = 'width: 100%; padding: 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--text-primary); box-sizing: border-box;';
        $labelStyle = 'display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; color: var(--text-secondary);';
    @endphp

    <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 20px 24px; margin-bottom: 20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <div style="font-size: 0.85rem; font-weight: 700; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em;">Active ACS Engine</div>
            <span style="padding:5px 12px; border-radius:999px; font-size:0.8rem; font-weight:700; background: {{ $effectiveMode === 'builtin' ? 'rgba(79,70,229,0.14)' : 'rgba(16,185,129,0.14)' }}; color: {{ $effectiveMode === 'builtin' ? 'var(--accent-blue)' : 'var(--accent-green)' }};">
                {{ $effectiveMode === 'builtin' ? 'Built-in Laravel ACS' : 'External GenieACS' }}
            </span>
        </div>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap:12px;">
            <div><div style="font-size:0.75rem; color:var(--text-secondary);">CPEs registered</div><div style="font-size:1.4rem; font-weight:800;">{{ $builtinStats['devices_total'] }}</div></div>
            <div><div style="font-size:0.75rem; color:var(--text-secondary);">Informed (15 min)</div><div style="font-size:1.4rem; font-weight:800; color:var(--accent-green);">{{ $builtinStats['informed_15m'] }}</div></div>
            <div><div style="font-size:0.75rem; color:var(--text-secondary);">Informed (24 h)</div><div style="font-size:1.4rem; font-weight:800;">{{ $builtinStats['informed_24h'] }}</div></div>
            <div><div style="font-size:0.75rem; color:var(--text-secondary);">Tasks queued</div><div style="font-size:1.4rem; font-weight:800; color:#818cf8;">{{ $builtinStats['tasks_pending'] }}</div></div>
            <div><div style="font-size:0.75rem; color:var(--text-secondary);">Faults (24 h)</div><div style="font-size:1.4rem; font-weight:800; color: {{ $builtinStats['tasks_failed_24h'] > 0 ? '#f87171' : '#4ade80' }};">{{ $builtinStats['tasks_failed_24h'] }}</div></div>
            <div><div style="font-size:0.75rem; color:var(--text-secondary);">Last Inform</div><div style="font-size:0.95rem; font-weight:700; margin-top:6px;">{{ $builtinStats['last_inform'] ? \Carbon\Carbon::parse($builtinStats['last_inform'])->diffForHumans() : 'Never' }}</div></div>
        </div>
    </div>

    <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 30px; margin-bottom: 20px;">
        <form id="acsConfigForm" action="{{ route('settings.acs-server.update') }}" method="POST">
            @csrf

            <div style="margin-bottom: 20px;">
                <label style="{{ $labelStyle }}">ACS Mode</label>
                <select id="acs_mode" name="acs_mode" onchange="toggleGenieFields()" style="{{ $inputStyle }}">
                    <option value="builtin" @selected($acsMode === 'builtin')>Built-in Laravel ACS (/api/cwmp) — no external server</option>
                    <option value="auto" @selected($acsMode === 'auto')>Auto — use GenieACS when reachable, otherwise built-in</option>
                    <option value="genieacs" @selected($acsMode === 'genieacs')>External GenieACS only</option>
                </select>
                <small style="color: var(--text-secondary); display: block; margin-top: 5px;">Built-in mode stores CPE parameters in this portal and serves Admin, Customer App and Engineer App Wi-Fi / reboot / diagnostics directly.</small>
            </div>

            <div id="genieFields">
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; color: var(--text-secondary);">GenieACS API Base URL</label>
                <input type="url" id="acs_url" name="acs_url" value="{{ old('acs_url', $settings['acs_url'] ?? '') }}" placeholder="http://192.168.1.100:7557" style="width: 100%; padding: 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--text-primary); box-sizing: border-box;">
                <small style="color: var(--text-secondary); display: block; margin-top: 5px;">The base URL for the GenieACS NBI (Northbound API), usually on port 7557. Required only for External GenieACS mode.</small>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; color: var(--text-secondary);">API Username</label>
                    <input type="text" id="acs_username" name="acs_username" value="{{ old('acs_username', $settings['acs_username'] ?? '') }}" placeholder="Leave blank if no auth" style="width: 100%; padding: 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--text-primary); box-sizing: border-box;">
                </div>

                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; color: var(--text-secondary);">API Password</label>
                    <div style="position: relative;">
                        <input type="password" id="acs_password" name="acs_password" value="{{ old('acs_password', $settings['acs_password'] ?? '') }}" placeholder="Leave blank if no auth" style="width: 100%; padding: 12px 42px 12px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--text-primary); box-sizing: border-box;">
                        <button type="button" onclick="toggleAcsPassword()" title="Show/Hide Password" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-secondary); cursor: pointer;">
                            <i id="acsPassIcon" class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
            </div>

            <div style="border-top: 1px solid var(--border-color); padding-top: 20px; margin-bottom: 8px;">
                <div style="font-size: 0.85rem; font-weight: 700; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 14px;">Built-in ACS — CPE Provisioning</div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div>
                        <label style="{{ $labelStyle }}">Connection Request Username</label>
                        <input type="text" name="acs_cr_username" value="{{ old('acs_cr_username', $crUsername) }}" style="{{ $inputStyle }}">
                    </div>
                    <div>
                        <label style="{{ $labelStyle }}">Connection Request Password</label>
                        <input type="text" name="acs_cr_password" value="{{ old('acs_cr_password', $crPassword) }}" style="{{ $inputStyle }}">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 8px;">
                    <div>
                        <label style="{{ $labelStyle }}">Periodic Inform Interval (sec)</label>
                        <input type="number" min="60" max="86400" name="acs_inform_interval" value="{{ old('acs_inform_interval', $informInterval) }}" style="{{ $inputStyle }}">
                    </div>
                    <div>
                        <label style="{{ $labelStyle }}">CPE → ACS Username (optional)</label>
                        <input type="text" name="acs_cwmp_username" value="{{ old('acs_cwmp_username', $settings['acs_cwmp_username'] ?? '') }}" placeholder="No auth" style="{{ $inputStyle }}">
                    </div>
                    <div>
                        <label style="{{ $labelStyle }}">CPE → ACS Password (optional)</label>
                        <input type="text" name="acs_cwmp_password" value="{{ old('acs_cwmp_password', $settings['acs_cwmp_password'] ?? '') }}" placeholder="No auth" style="{{ $inputStyle }}">
                    </div>
                </div>
                <small style="color: var(--text-secondary); display: block; margin-bottom: 20px;">On first contact every CPE is provisioned with these Connection Request credentials and the Periodic Inform interval, so queued Wi-Fi / reboot tasks run instantly (or within one interval if the CPE is behind NAT). Leave CPE → ACS credentials empty unless the same username/password is set as ManagementServer.Username/Password on the ONTs.</small>
            </div>

            <div id="acsTestResult" style="display: none; padding: 12px 16px; border-radius: var(--radius-sm); margin-bottom: 20px; font-size: 0.9rem; font-weight: 500;"></div>

            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                <button type="submit" class="btn-primary" style="background: var(--accent-blue); color: white; border: none; padding: 12px 24px; border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> Save Configurations
                </button>
                <button type="button" id="testAcsBtn" onclick="testAcsConnection()" style="background: var(--surface-subtle); color: var(--text-primary); border: 1px solid var(--border-color); padding: 12px 20px; border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-plug"></i> Test Connection
                </button>
            </div>
        </form>
    </div>

    <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 20px 24px;">
        <div style="font-size: 0.85rem; font-weight: 700; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 8px;">ACS URL to set on ONTs (TR-069 ManagementServer.URL)</div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 10px;">
            <code id="cwmpEndpoint" style="flex: 1; padding: 10px 12px; background: var(--surface-subtle); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--accent-blue); font-size: 0.9rem;">{{ url('/api/cwmp') }}</code>
            <button type="button" onclick="copyCwmpUrl('cwmpEndpoint')" style="padding: 10px 14px; background: rgba(56,189,248,0.12); color: var(--accent-blue); border: 1px solid rgba(56,189,248,0.25); border-radius: var(--radius-sm); cursor: pointer; font-weight: 600; font-size: 0.85rem;">
                <i class="fas fa-copy"></i> Copy
            </button>
        </div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <code id="cwmpEndpointHttp" style="flex: 1; padding: 10px 12px; background: var(--surface-subtle); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--accent-amber); font-size: 0.9rem;">{{ preg_replace('#^https://#', 'http://', url('/api/cwmp')) }}</code>
            <button type="button" onclick="copyCwmpUrl('cwmpEndpointHttp')" style="padding: 10px 14px; background: rgba(251,191,36,0.12); color: var(--accent-amber); border: 1px solid rgba(251,191,36,0.25); border-radius: var(--radius-sm); cursor: pointer; font-weight: 600; font-size: 0.85rem;">
                <i class="fas fa-copy"></i> Copy
            </button>
        </div>
        <small style="color: var(--text-secondary); display: block; margin-top: 8px;">Use the HTTPS URL for modern ONTs; use the plain HTTP URL for older/budget GPON ONTs that fail TLS handshakes. Push it via the OLT TR-069 / OMCI profile, DHCP Option 43, or the ONT web GUI.</small>
    </div>
</div>

<script>
function toggleGenieFields() {
    const mode = document.getElementById('acs_mode').value;
    document.getElementById('genieFields').style.display = mode === 'builtin' ? 'none' : 'block';
}
document.addEventListener('DOMContentLoaded', toggleGenieFields);
toggleGenieFields();
function toggleAcsPassword() {
    const input = document.getElementById('acs_password');
    const icon = document.getElementById('acsPassIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye';
    }
}

function copyCwmpUrl(id) {
    const text = document.getElementById(id || 'cwmpEndpoint').innerText;
    navigator.clipboard.writeText(text).then(() => {
        if (typeof toast === 'function') toast('CWMP URL copied!');
    });
}

async function testAcsConnection() {
    const btn = document.getElementById('testAcsBtn');
    const box = document.getElementById('acsTestResult');
    const oldHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
    box.style.display = 'none';

    try {
        const res = await fetch('{{ route('settings.acs-server.test') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                acs_mode: document.getElementById('acs_mode').value,
                acs_url: document.getElementById('acs_url').value,
                acs_username: document.getElementById('acs_username').value,
                acs_password: document.getElementById('acs_password').value
            })
        });

        const data = await res.json();
        box.style.display = 'block';
        if (data.success) {
            box.style.background = 'rgba(34,197,94,0.15)';
            box.style.borderLeft = '4px solid #22c55e';
            box.style.color = '#22c55e';
            box.innerHTML = `<i class="fas fa-check-circle" style="margin-right:6px;"></i> ${data.message}`;
        } else {
            box.style.background = 'rgba(239,68,68,0.15)';
            box.style.borderLeft = '4px solid #ef4444';
            box.style.color = '#f87171';
            box.innerHTML = `<i class="fas fa-times-circle" style="margin-right:6px;"></i> ${data.message || 'Connection failed'}`;
        }
    } catch (e) {
        box.style.display = 'block';
        box.style.background = 'rgba(239,68,68,0.15)';
        box.style.borderLeft = '4px solid #ef4444';
        box.style.color = '#f87171';
        box.innerHTML = `<i class="fas fa-times-circle" style="margin-right:6px;"></i> Request failed: ${e.message}`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = oldHtml;
    }
}
</script>
@endsection
