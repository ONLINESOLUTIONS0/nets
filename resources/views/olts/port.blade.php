@extends('layouts.app')

@section('title', 'PON Port Management')

@section('content')
<div class="header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 28px; font-weight: 700; color: #f8fafc; margin: 0;">PON Port: {{ $port->name }}</h1>
        <p style="color: #94a3b8; margin: 5px 0 0 0; font-size: 14px;">OLT: {{ $olt->name }} • IP: {{ $olt->ip_address }}</p>
    </div>
    <div>
        <a href="{{ route('olts.show', $olt->id) }}" class="btn btn-secondary" style="background: rgba(148, 163, 184, 0.1); color: #cbd5e1; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: all 0.2s;">
            <i class="fas fa-arrow-left"></i> Back to OLT Console
        </a>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.1); border-left: 4px solid #22c55e; padding: 16px 20px; border-radius: 8px; color: #22c55e; margin-bottom: 24px; font-weight: 500; display: flex; align-items: center; gap: 12px;">
    <i class="fas fa-check-circle" style="font-size: 20px;"></i> {{ session('success') }}
</div>
@endif

<!-- Split Ratio Info & Search -->
<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px; margin-bottom: 24px;">
    <div class="glass-card" style="background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 12px; padding: 20px; margin-bottom: 0; display: flex; align-items: center; justify-content: space-between;">
        <div>
            <div style="color: #94a3b8; font-size: 12px; font-weight: 600; text-transform: uppercase;">Active Split Ratio</div>
            <div style="color: #f1f5f9; font-size: 22px; font-weight: 700; margin-top: 4px;">{{ $onus->count() }} / {{ $port->max_onus }} ONTs</div>
            <div style="width: 150px; height: 6px; background: rgba(15,23,42,0.6); border-radius: 3px; overflow: hidden; margin-top: 10px;">
                <div style="width: {{ ($onus->count() / $port->max_onus) * 100 }}%; height: 100%; background: linear-gradient(90deg, #38bdf8, #2563eb); border-radius: 3px;"></div>
            </div>
        </div>
    </div>
    
    <div class="glass-card" style="background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255, 255, 255, 0.05); border-radius: 12px; padding: 20px; display: flex; align-items: center;">
        <div style="position: relative; width: 100%;">
            <i class="fas fa-search" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 16px;"></i>
            <input type="text" id="ontSearch" onkeyup="filterONTs()" placeholder="Search ONTs by Serial Number, MAC, or Subscriber Name..." style="width: 100%; padding: 12px 16px 12px 48px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; color: #f8fafc; font-family: 'Inter', sans-serif; font-size: 14px;">
        </div>
    </div>
</div>

<!-- Active ONTs Table -->
<div class="glass-card" style="padding: 0; overflow: hidden; border-radius: 12px; background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255, 255, 255, 0.05);">
    <div style="padding: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); background: rgba(15, 23, 42, 0.3); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">Active Authorized ONTs</h3>
        <span style="font-size: 12px; color: #94a3b8;"><i class="fas fa-exclamation-triangle" style="color: #fbbf24;"></i> Real-Time GPON CLI Monitor</span>
    </div>
    
    <div style="overflow-x: auto;">
        <table id="ontTable" style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: rgba(15, 23, 42, 0.6); color: #94a3b8; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em;">
                    <th style="padding: 16px 20px; font-weight: 600;">ONT ID</th>
                    <th style="padding: 16px 20px; font-weight: 600;">Hardware / Serial</th>
                    <th style="padding: 16px 20px; font-weight: 600;">Subscriber</th>
                    <th style="padding: 16px 20px; font-weight: 600;">VLAN / Profile</th>
                    <th style="padding: 16px 20px; font-weight: 600;">Optics (Rx/Tx)</th>
                    <th style="padding: 16px 20px; font-weight: 600;">Distance</th>
                    <th style="padding: 16px 20px; font-weight: 600;">Alarms</th>
                    <th style="padding: 16px 20px; font-weight: 600;">Admin Status</th>
                    <th style="padding: 16px 20px; font-weight: 600; text-align: right;">Remote Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($onus as $onu)
                <tr class="ont-row" style="border-bottom: 1px solid rgba(255, 255, 255, 0.05); transition: all 0.2s;" onmouseover="this.style.background='rgba(255, 255, 255, 0.02)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 16px 20px; font-weight: 600; color: #f1f5f9; font-family: monospace;">
                        {{ $onu->ont_id }}
                    </td>
                    <td style="padding: 16px 20px;">
                        <div class="search-serial" style="font-weight: 600; color: #f1f5f9; font-family: monospace;">{{ $onu->serial_number }}</div>
                        <div class="search-mac" style="font-size: 11px; color: #64748b; font-family: monospace; margin-top: 2px;">MAC: {{ $onu->mac_address ?? 'N/A' }}</div>
                    </td>
                    <td style="padding: 16px 20px;">
                        @if($onu->subscriber_full_name)
                            <div class="search-sub" style="color: #cbd5e1; font-weight: 600;"><i class="fas fa-user" style="color: #64748b; margin-right: 6px;"></i>{{ $onu->subscriber_full_name }}</div>
                            <div style="font-size: 11px; color: #38bdf8; margin-top: 2px;">Mode: {{ $onu->connection_mode }}</div>
                        @else
                            <span style="color: #64748b; font-style: italic;">Unassigned</span>
                        @endif
                    </td>
                    <td style="padding: 16px 20px;">
                        <div style="color: #f1f5f9; font-size: 13px; font-weight: 500;">
                            @if($onu->vlan)
                                VLAN: <span style="font-family:monospace;">{{ $onu->vlan }}</span>
                            @else
                                <span style="color:#64748b;font-style:italic;font-size:11px;">VLAN not set</span>
                            @endif
                        </div>
                        @if($onu->bandwidth_profile)
                            <span style="background: rgba(56, 189, 248, 0.1); color: #38bdf8; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 600; font-family: monospace; display: inline-block; margin-top: 3px;">{{ $onu->bandwidth_profile }}</span>
                        @else
                            <span style="background: rgba(100,116,139,0.1); color: #64748b; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 600; display: inline-block; margin-top: 3px;">No Profile</span>
                        @endif
                    </td>
                    <td style="padding: 16px 20px; font-family: monospace; font-size: 13px;">
                        <div style="color: #4ade80;">ONT Rx: {{ $onu->rx_power ?? 'N/A' }}</div>
                        <div style="color: #94a3b8; font-size: 11px; margin-top: 2px;">ONT Tx: {{ $onu->tx_power ?? 'N/A' }}</div>
                        @if($onu->olt_rx_power ?? null)
                        <div style="color: #fbbf24; font-size: 11px; margin-top: 2px;">OLT Rx: {{ $onu->olt_rx_power }}</div>
                        @endif
                        @if($onu->ont_temperature ?? null)
                        <div style="color: #f97316; font-size: 11px; margin-top: 2px;">Temp: {{ $onu->ont_temperature }}</div>
                        @endif
                    </td>
                    <td style="padding: 16px 20px; color: #cbd5e1; font-family: monospace; font-size: 13px;">
                        @if($onu->distance)
                            <span title="Estimated from optical loss (Tx - OLT Rx) / 0.35 dB/km">{{ $onu->distance }}</span>
                            <div style="font-size:10px;color:#4b5563;margin-top:2px;">estimated</div>
                        @else
                            <span style="color:#64748b;font-style:italic;">N/A</span>
                        @endif
                    </td>
                    <td style="padding: 16px 20px;">
                        @if($onu->los_alarm)
                            <span style="background: rgba(239, 68, 68, 0.15); color: #f87171; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="fas fa-exclamation-circle"></i> LOS
                            </span>
                        @endif
                        @if($onu->dying_gasp)
                            <span style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; margin-left: 4px;">
                                <i class="fas fa-power-off"></i> GASP
                            </span>
                        @endif
                        @if(!$onu->los_alarm && !$onu->dying_gasp)
                            <span style="color: #64748b; font-size: 12px;">None</span>
                        @endif
                    </td>
                    <td style="padding: 16px 20px;">
                        @if($onu->admin_status === 'enabled')
                            <span style="background: rgba(34, 197, 94, 0.15); color: #4ade80; padding: 4px 10px; border-radius: 6px; font-size: 10px; font-weight: 600;">ENABLED</span>
                        @else
                            <span style="background: rgba(239, 68, 68, 0.15); color: #f87171; padding: 4px 10px; border-radius: 6px; font-size: 10px; font-weight: 600;">DISABLED</span>
                        @endif
                    </td>
                    <td style="padding: 16px 20px; text-align: right;">
                        <div style="display: flex; gap: 6px; justify-content: flex-end; align-items: center;">
                            <!-- Reboot ONT -->
                            <form action="{{ route('olts.ports.reboot-ont', [$olt->id, $port->id, $onu->id]) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn" style="padding: 6px 10px; background: rgba(251, 191, 36, 0.1); color: #fbbf24; border: 1px solid rgba(251, 191, 36, 0.2); border-radius: 6px; cursor: pointer; transition: 0.2s;" title="Reboot ONT">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </form>

                            <!-- Change Profile -->
                            <button onclick="changeProfile({{ $onu->id }}, '{{ $onu->bandwidth_profile }}')" class="btn" style="padding: 6px 10px; background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2); border-radius: 6px; cursor: pointer;" title="Configure Profile">
                                <i class="fas fa-tachometer-alt"></i>
                            </button>

                            <!-- Change VLAN -->
                            <button onclick="changeVlan({{ $onu->id }}, {{ $onu->vlan }})" class="btn" style="padding: 6px 10px; background: rgba(168, 85, 247, 0.1); color: #a855f7; border: 1px solid rgba(168, 85, 247, 0.2); border-radius: 6px; cursor: pointer;" title="Configure VLAN">
                                <i class="fas fa-network-wired"></i>
                            </button>

                            <!-- Enable / Disable -->
                            <form action="{{ route('olts.ports.toggle-admin', [$olt->id, $port->id, $onu->id]) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn" style="padding: 6px 10px; background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; cursor: pointer;" title="{{ $onu->admin_status === 'enabled' ? 'Disable' : 'Enable' }} ONT">
                                    <i class="fas {{ $onu->admin_status === 'enabled' ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                </button>
                            </form>

                            <!-- Factory Reset -->
                            <form action="{{ route('olts.ports.factory-reset', [$olt->id, $port->id, $onu->id]) }}" method="POST" onsubmit="return confirm('Initiate Nokia OLT Factory Reset command for this ONT?');">
                                @csrf
                                <button type="submit" class="btn" style="padding: 6px 10px; background: rgba(244, 63, 94, 0.1); color: #fb7185; border: 1px solid rgba(244, 63, 94, 0.2); border-radius: 6px; cursor: pointer;" title="Factory Reset">
                                    <i class="fas fa-undo"></i>
                                </button>
                            </form>

                            <!-- De-authorize -->
                            <form action="{{ route('olts.ports.deauthorize-ont', [$olt->id, $port->id, $onu->id]) }}" method="POST" onsubmit="return confirm('De-authorize and delete this ONT interface?');">
                                @csrf
                                <button type="submit" class="btn" style="padding: 6px 10px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; border-radius: 6px; cursor: pointer;" title="De-authorize (Delete)">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="padding: 40px; text-align: center; color: #64748b;">
                        <i class="fas fa-broadcast-tower" style="font-size: 40px; margin-bottom: 12px; opacity: 0.5;"></i>
                        <p style="margin: 0; font-size: 14px;">No ONTs authorized on this PON port yet.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Forms for quick action prompts -->
<form id="profileForm" method="POST" style="display: none;">
    @csrf
    <input type="hidden" name="bandwidth_profile" id="profileInput">
</form>

<form id="vlanForm" method="POST" style="display: none;">
    @csrf
    <input type="hidden" name="vlan" id="vlanInput">
</form>

<script>
    function filterONTs() {
        const query = document.getElementById('ontSearch').value.toLowerCase();
        const rows = document.querySelectorAll('.ont-row');
        
        rows.forEach(row => {
            const serial = row.querySelector('.search-serial').textContent.toLowerCase();
            const mac = row.querySelector('.search-mac').textContent.toLowerCase();
            const sub = row.querySelector('.search-sub') ? row.querySelector('.search-sub').textContent.toLowerCase() : '';
            
            if (serial.includes(query) || mac.includes(query) || sub.includes(query)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function changeProfile(onuId, currentProfile) {
        const newProfile = prompt("Enter new Bandwidth Profile (e.g. 10M, 20M, 50M, 100M):", currentProfile);
        if (newProfile && newProfile.trim() !== '') {
            const form = document.getElementById('profileForm');
            form.action = `/olts/{{ $olt->id }}/ports/{{ $port->id }}/change-profile/` + onuId;
            document.getElementById('profileInput').value = newProfile.trim();
            form.submit();
        }
    }

    function changeVlan(onuId, currentVlan) {
        const newVlan = prompt("Enter new VLAN ID (1-4094):", currentVlan);
        if (newVlan && !isNaN(newVlan)) {
            const form = document.getElementById('vlanForm');
            form.action = `/olts/{{ $olt->id }}/ports/{{ $port->id }}/change-vlan/` + onuId;
            document.getElementById('vlanInput').value = parseInt(newVlan);
            form.submit();
        }
    }
</script>
@endsection
