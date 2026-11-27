@extends('layouts.app')
@section('title', 'ACS Server Configurations – NetMon Pro')

@section('content')
<div style="max-width: 820px; margin: 0 auto; padding-top: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
        <div>
            <h1 style="font-size:2rem; font-weight:800; letter-spacing:-0.03em; margin: 0;">ACS Server Configurations</h1>
            <p style="color: var(--text-secondary); margin: 6px 0 0; font-size: 0.92rem;">Configure GenieACS Northbound API (NBI) connection and test reachability.</p>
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
        <div style="background: rgba(239,68,68,0.15); border-left: 4px solid #ef4444; color: #f87171; padding: 12px 20px; border-radius: var(--radius-sm); margin-bottom: 20px;">
            <i class="fas fa-exclamation-triangle" style="margin-right: 6px;"></i> {{ session('error') }}
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div style="background: rgba(239,68,68,0.15); border-left: 4px solid #ef4444; color: #f87171; padding: 12px 20px; border-radius: var(--radius-sm); margin-bottom: 20px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 30px; margin-bottom: 20px;">
        <form id="acsConfigForm" action="{{ route('settings.acs-server.update') }}" method="POST">
            @csrf
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; color: var(--text-secondary);">GenieACS API Base URL *</label>
                <input type="url" id="acs_url" name="acs_url" value="{{ old('acs_url', $settings['acs_url'] ?? '') }}" placeholder="http://192.168.1.100:7557" required style="width: 100%; padding: 12px; background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--text-primary); box-sizing: border-box;">
                <small style="color: var(--text-secondary); display: block; margin-top: 5px;">The base URL for the GenieACS NBI (Northbound API), usually on port 7557.</small>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; color: var(--text-secondary);">API Username</label>
                    <input type="text" id="acs_username" name="acs_username" value="{{ old('acs_username', $settings['acs_username'] ?? '') }}" placeholder="Leave blank if no auth" style="width: 100%; padding: 12px; background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--text-primary); box-sizing: border-box;">
                </div>

                <div>
                    <label style="display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; color: var(--text-secondary);">API Password</label>
                    <div style="position: relative;">
                        <input type="password" id="acs_password" name="acs_password" value="{{ old('acs_password', $settings['acs_password'] ?? '') }}" placeholder="Leave blank if no auth" style="width: 100%; padding: 12px 42px 12px 12px; background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--text-primary); box-sizing: border-box;">
                        <button type="button" onclick="toggleAcsPassword()" title="Show/Hide Password" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-secondary); cursor: pointer;">
                            <i id="acsPassIcon" class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div id="acsTestResult" style="display: none; padding: 12px 16px; border-radius: var(--radius-sm); margin-bottom: 20px; font-size: 0.9rem; font-weight: 500;"></div>

            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                <button type="submit" class="btn-primary" style="background: var(--accent-blue); color: white; border: none; padding: 12px 24px; border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> Save Configurations
                </button>
                <button type="button" id="testAcsBtn" onclick="testAcsConnection()" style="background: rgba(255,255,255,0.06); color: var(--text-primary); border: 1px solid var(--border-color); padding: 12px 20px; border-radius: var(--radius-sm); font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-plug"></i> Test Connection
                </button>
            </div>
        </form>
    </div>

    <div style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 20px 24px;">
        <div style="font-size: 0.85rem; font-weight: 700; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 8px;">Built-in CWMP (TR-069) Inform Endpoint</div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <code id="cwmpEndpoint" style="flex: 1; padding: 10px 12px; background: rgba(0,0,0,0.25); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: #38bdf8; font-size: 0.9rem;">{{ url('/api/cwmp') }}</code>
            <button type="button" onclick="copyCwmpUrl()" style="padding: 10px 14px; background: rgba(56,189,248,0.12); color: #38bdf8; border: 1px solid rgba(56,189,248,0.25); border-radius: var(--radius-sm); cursor: pointer; font-weight: 600; font-size: 0.85rem;">
                <i class="fas fa-copy"></i> Copy
            </button>
        </div>
    </div>
</div>

<script>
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

function copyCwmpUrl() {
    const text = document.getElementById('cwmpEndpoint').innerText;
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
