@extends('layouts.app')

@section('title', 'ONU ' . $onu->serial_number . ' — SmartOLT')

@section('olt_header_actions')
    <a href="{{ route('olts.show', $olt->id) }}" class="solt-btn gr"><i class="fas fa-arrow-left"></i> {{ $olt->name }}</a>
    @if($port)
        <a href="{{ route('olts.ports.show', [$olt->id, $port->id]) }}" class="solt-btn gr"><i class="fas fa-project-diagram"></i> {{ $port->name }}</a>
    @endif
@endsection

@section('content')
@include('olts.partials.nav')

@php
    $op = $onu->oper_status ?? ($onu->los_alarm ? 'los' : 'online');
    $health = $onu->signalHealth();
    $sigColor = $health === 'good' ? '#4ade80' : ($health === 'warning' ? '#fbbf24' : ($health === 'critical' ? '#f87171' : 'var(--text-secondary)'));
    $portIdParam = $port ? $port->id : $onu->id;
    $ethPorts = $onu->eth_ports_json ?: [
        ['port' => 'LAN-1', 'index' => 1, 'admin' => 'up', 'link' => 'unknown'],
        ['port' => 'LAN-2', 'index' => 2, 'admin' => 'up', 'link' => 'unknown'],
        ['port' => 'LAN-3', 'index' => 3, 'admin' => 'up', 'link' => 'unknown'],
        ['port' => 'LAN-4', 'index' => 4, 'admin' => 'up', 'link' => 'unknown'],
    ];
    $macTable = $onu->mac_table_json ?: [];
@endphp

<!-- Top ONU Header + Remote Actions -->
<div class="solt-card-pad" style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <h1 style="margin:0;font-size:22px;font-weight:800;font-family:monospace;color:var(--text-primary);">{{ $onu->serial_number }}</h1>
            @if($op === 'online')
                <span class="solt-pill g"><span class="solt-dot g"></span> ONLINE</span>
            @elseif($op === 'power_fail')
                <span class="solt-pill y"><i class="fas fa-plug"></i> POWER FAIL (DYING GASP)</span>
            @elseif($op === 'disabled')
                <span class="solt-pill gray"><i class="fas fa-ban"></i> ADMIN DISABLED</span>
            @else
                <span class="solt-pill r"><i class="fas fa-exclamation-triangle"></i> LOS / OFFLINE</span>
            @endif
            @if($onu->name)
                <span class="solt-pill b">{{ $onu->name }}</span>
            @endif
        </div>
        <div style="font-size:12.5px;color:var(--text-secondary);margin-top:6px;">
            OLT: <strong>{{ $olt->name }}</strong> ({{ $olt->ip_address }})
            &nbsp;•&nbsp; Interface: <strong style="font-family:monospace;color:var(--accent-blue);">{{ $onu->pon_port }} : ONT #{{ $onu->ont_id ?? '—' }}</strong>
            &nbsp;•&nbsp; Model: <strong>{{ $onu->onuType->name ?? $onu->onu_model ?? $onu->vendor }}</strong>
            &nbsp;•&nbsp; Distance: <strong style="font-family:monospace;">{{ $onu->distance ?? 'N/A' }}</strong>
        </div>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <form action="{{ route('olts.onus.diagnostics', [$olt->id, $onu->id]) }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit" class="solt-btn bl"><i class="fas fa-sync-alt"></i> Refresh Live Signal & FDB</button>
        </form>
        <form action="{{ route('olts.ports.reboot-ont', [$olt->id, $portIdParam, $onu->id]) }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit" class="solt-btn yl"><i class="fas fa-redo"></i> Reboot ONU</button>
        </form>
        <form action="{{ route('olts.ports.toggle-admin', [$olt->id, $portIdParam, $onu->id]) }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit" class="solt-btn {{ $onu->admin_status === 'enabled' ? 'rd' : 'gn' }}">
                <i class="fas fa-{{ $onu->admin_status === 'enabled' ? 'ban' : 'check' }}"></i> {{ $onu->admin_status === 'enabled' ? 'Disable' : 'Enable' }}
            </button>
        </form>
        @if(in_array('factory_reset', $unsupported, true))
            @if($acsDevice)
                <a href="{{ route('acs-devices.show', $acsDevice->id) }}" class="solt-btn gr" title="This OLT cannot factory-reset HGU ONTs; use the TR-069 console"><i class="fas fa-undo"></i> Reset via TR-069</a>
            @endif
        @else
        <form action="{{ route('olts.ports.factory-reset', [$olt->id, $portIdParam, $onu->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Send Factory Reset command to ONT?');">
            @csrf
            <button type="submit" class="solt-btn rd"><i class="fas fa-undo"></i> Factory Reset</button>
        </form>
        @endif
        <form action="{{ route('olts.ports.deauthorize-ont', [$olt->id, $portIdParam, $onu->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('De-authorize and delete this ONU from the OLT?');">
            @csrf
            <button type="submit" class="solt-btn rd"><i class="fas fa-unlink"></i> Delete / Deauth</button>
        </form>
    </div>
</div>

<!-- Optical Signal KPI Cards -->
<div class="solt-kpi-grid">
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">ONT Rx Optical Power</div>
        <div class="solt-kpi-val" style="color:{{ $sigColor }};font-family:monospace;">{{ $onu->rx_power ?: ($onu->signal_strength ?: 'N/A') }}</div>
        <div style="font-size:11px;color:var(--text-secondary);margin-top:3px;">Health: {{ strtoupper($health) }}</div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">OLT Rx Optical Power</div>
        <div class="solt-kpi-val" style="font-family:monospace;color:var(--accent-blue);">{{ $onu->olt_rx_power ?: 'N/A' }}</div>
        <div style="font-size:11px;color:var(--text-secondary);margin-top:3px;">Upstream return</div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">ONT Tx Power</div>
        <div class="solt-kpi-val" style="font-family:monospace;">{{ $onu->tx_power ?: 'N/A' }}</div>
        <div style="font-size:11px;color:var(--text-secondary);margin-top:3px;">Laser transmit</div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">ONT Temperature</div>
        <div class="solt-kpi-val" style="font-family:monospace;color:var(--accent-amber);">{{ $onu->ont_temperature ?: 'N/A' }}</div>
        <div style="font-size:11px;color:var(--text-secondary);margin-top:3px;">Transceiver temp</div>
    </div>
    <div class="solt-kpi">
        <div class="solt-kpi-lbl">VLAN / Speed</div>
        <div class="solt-kpi-val" style="font-family:monospace;color:var(--accent-purple);">{{ $onu->vlan ?: '—' }} <span style="font-size:14px;color:var(--accent-blue);">{{ $onu->download_profile ?: $onu->bandwidth_profile ?: '50M' }}</span></div>
        <div style="font-size:11px;color:var(--text-secondary);margin-top:3px;">{{ $onu->connection_mode }} / {{ strtoupper($onu->wan_mode ?? 'pppoe') }}</div>
    </div>
</div>

<!-- ABSNET End-to-End Fiber Path Trace -->
<div class="solt-card-pad" style="margin-bottom:18px;border-color:rgba(56,189,248,.28);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
        <h3 style="margin:0;font-size:14px;font-weight:800;"><i class="fas fa-route" style="color:var(--accent-blue);margin-right:7px;"></i>ABSNET End-to-End FTTH Optical Path</h3>
        @if($onuBudget)
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;font-size:11.5px;">
                <span class="solt-pill {{ $onuBudget['grade'] === 'good' ? 'g' : ($onuBudget['grade'] === 'c_plus' ? 'y' : 'r') }}">{{ $onuBudget['grade_label'] }}</span>
                <span style="font-family:monospace;color:var(--text-secondary);">Expected Rx: <strong style="color:var(--accent-blue);">{{ $onuBudget['expected_rx_dbm'] }} dBm</strong></span>
                @if($onu->rxDbm() !== null)
                    @php $delta = round($onu->rxDbm() - $onuBudget['expected_rx_dbm'], 1); @endphp
                    <span class="solt-pill {{ $delta < -4.0 ? 'r' : 'g' }}" style="font-family:monospace;">Margin vs Budget: {{ $delta >= 0 ? '+' . $delta : $delta }} dB</span>
                @endif
            </div>
        @endif
    </div>
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:12px;">
        <div style="padding:7px 11px;border-radius:8px;background:rgba(56,189,248,.1);border:1px solid rgba(56,189,248,.3);">
            <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">OLT &amp; PON (F1)</div>
            <strong>{{ $olt->name }}</strong> &bull; <span style="font-family:monospace;color:var(--accent-blue);">{{ $onu->pon_port }}</span>
            <div style="font-size:10.5px;color:var(--text-secondary);">{{ optional($port)->description ? $port->description . ' • ' : '' }}Tx {{ optional($port)->tx_power ?? '+4.0 dBm est' }}</div>
        </div>
        <i class="fas fa-arrow-right" style="color:var(--text-secondary);"></i>
        <div style="padding:7px 11px;border-radius:8px;background:rgba(168,85,247,.1);border:1px solid rgba(168,85,247,.3);">
            <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Primary JC (Level 1)</div>
            @if($onu->odb && $onu->odb->parent)
                <strong>{{ $onu->odb->parent->name }}</strong> ({{ $onu->odb->parent->splitter_type }})
                <div style="font-size:10.5px;color:var(--accent-purple);">{{ $onu->odb->parent_port ? 'Primary Leg #' . $onu->odb->parent_port : 'Connected leg' }}{{ $onu->odb->feeder_cable ? ' • ' . $onu->odb->feeder_cable : '' }}</div>
            @elseif($onu->odb && $onu->odb->splitter_role === 'primary')
                <strong>{{ $onu->odb->name }}</strong> ({{ $onu->odb->splitter_type }})
                <div style="font-size:10.5px;color:var(--accent-purple);">Direct from Primary</div>
            @else
                <strong style="opacity:.7;">Direct / Unlinked</strong>
                <div style="font-size:10.5px;color:var(--text-secondary);">No Primary JC mapped</div>
            @endif
        </div>
        <i class="fas fa-arrow-right" style="color:var(--text-secondary);"></i>
        <div style="padding:7px 11px;border-radius:8px;background:rgba(251,191,36,.08);border:1px solid rgba(251,191,36,.3);">
            <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">FAT Box (Level 2)</div>
            @if($onu->odb)
                <a href="{{ route('olts.odbs') }}#odb-card-{{ $onu->odb->id }}" style="color:var(--text-primary);font-weight:700;text-decoration:none;">{{ $onu->odb->fat_name ?: $onu->odb->name }}</a> ({{ $onu->odb->splitter_type }})
                <div style="font-size:10.5px;color:var(--text-secondary);">{{ $onu->odb->fat_location ?: 'Location not set' }}</div>
            @else
                <strong style="color:var(--accent-amber);">Not assigned to FAT</strong>
                <div style="font-size:10.5px;color:var(--text-secondary);">Pick FAT box below</div>
            @endif
        </div>
        <i class="fas fa-arrow-right" style="color:var(--text-secondary);"></i>
        <div style="padding:7px 11px;border-radius:8px;background:rgba(34,197,94,.08);border:1px solid rgba(34,197,94,.3);">
            <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Drop Port &amp; ONT</div>
            <strong>{{ $onu->odb_port ? 'Port #' . $onu->odb_port : 'Port ?' }}</strong>{{ ($onu->odb && $onu->odb_port && $onu->odb->portLabel((int)$onu->odb_port)) ? ' — ' . $onu->odb->portLabel((int)$onu->odb_port) : '' }}
            <div style="font-size:10.5px;font-family:monospace;color:{{ $sigColor }};">{{ $onu->serial_number }} • {{ $onu->rx_power ?: 'N/A' }}</div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.35fr 1fr;gap:18px;margin-bottom:18px;">
    <!-- Left: Optical History Graph + Service Configuration Form -->
    <div style="display:flex;flex-direction:column;gap:18px;">
        <div class="solt-card-pad">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h3 style="margin:0;font-size:14.5px;font-weight:700;color:var(--text-primary);"><i class="fas fa-wave-square" style="color:var(--accent-blue);margin-right:7px;"></i>Optical Signal History (ONT Rx vs OLT Rx dBm)</h3>
                <span style="font-size:11px;color:var(--text-secondary);">{{ $signalLogs->count() }} samples</span>
            </div>
            @php
                $rxVals = $signalLogs->pluck('rx_power')->filter(fn($v) => $v !== null)->values();
                $svgW = 600; $svgH = 160; $pad = 24;
                $minY = -32; $maxY = -10;
            @endphp
            @if($rxVals->count() > 0)
                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" style="width:100%;height:170px;background:var(--surface-subtle);border:1px solid var(--border-color);border-radius:8px;">
                    @foreach([-15, -20, -25, -28] as $refDb)
                        @php $ry = $pad + (($maxY - $refDb) / ($maxY - $minY)) * ($svgH - 2 * $pad); @endphp
                        <line x1="{{ $pad }}" y1="{{ $ry }}" x2="{{ $svgW - 10 }}" y2="{{ $ry }}" stroke="rgba(148,163,184,0.22)" stroke-dasharray="4 4"/>
                        <text x="4" y="{{ $ry + 3 }}" fill="#64748b" font-size="9" font-family="monospace">{{ $refDb }}</text>
                    @endforeach
                    @php
                        $pts = [];
                        $oltPts = [];
                        $cnt = max(1, $signalLogs->count() - 1);
                        foreach ($signalLogs as $idx => $sample) {
                            $x = $pad + ($signalLogs->count() === 1 ? ($svgW - 2 * $pad) / 2 : ($idx / $cnt) * ($svgW - 2 * $pad));
                            if ($sample->rx_power !== null) {
                                $clamped = max($minY, min($maxY, $sample->rx_power));
                                $y = $pad + (($maxY - $clamped) / ($maxY - $minY)) * ($svgH - 2 * $pad);
                                $pts[] = round($x, 1) . ',' . round($y, 1);
                            }
                            if ($sample->olt_rx_power !== null) {
                                $clampedO = max($minY, min($maxY, $sample->olt_rx_power));
                                $yO = $pad + (($maxY - $clampedO) / ($maxY - $minY)) * ($svgH - 2 * $pad);
                                $oltPts[] = round($x, 1) . ',' . round($yO, 1);
                            }
                        }
                    @endphp
                    @if(count($oltPts) > 1)
                        <polyline fill="none" stroke="#38bdf8" stroke-width="2" points="{{ implode(' ', $oltPts) }}"/>
                    @endif
                    @if(count($pts) > 1)
                        <polyline fill="none" stroke="#4ade80" stroke-width="2.5" points="{{ implode(' ', $pts) }}"/>
                    @endif
                    @foreach($signalLogs as $idx => $sample)
                        @if($sample->rx_power !== null)
                            @php
                                $x = $pad + ($signalLogs->count() === 1 ? ($svgW - 2 * $pad) / 2 : ($idx / $cnt) * ($svgW - 2 * $pad));
                                $clamped = max($minY, min($maxY, $sample->rx_power));
                                $y = $pad + (($maxY - $clamped) / ($maxY - $minY)) * ($svgH - 2 * $pad);
                            @endphp
                            <circle cx="{{ round($x, 1) }}" cy="{{ round($y, 1) }}" r="3.5" fill="#4ade80">
                                <title>{{ $sample->recorded_at }} — ONT Rx: {{ $sample->rx_power }} dBm</title>
                            </circle>
                        @endif
                    @endforeach
                </svg>
                <div style="display:flex;gap:16px;font-size:11px;color:var(--text-secondary);margin-top:8px;">
                    <span><span style="display:inline-block;width:10px;height:3px;background:#4ade80;vertical-align:middle;margin-right:4px;"></span> ONT Rx Power</span>
                    <span><span style="display:inline-block;width:10px;height:3px;background:#38bdf8;vertical-align:middle;margin-right:4px;"></span> OLT Rx Power</span>
                </div>
            @else
                <div style="padding:26px;text-align:center;color:var(--text-secondary);font-size:12.5px;">No historical optical samples recorded yet. Click <strong>Refresh Live Signal</strong> or wait for the OLT poller.</div>
            @endif
        </div>

        <!-- Service Configuration -->
        <div class="solt-card-pad">
            <h3 style="margin:0 0 14px;font-size:14.5px;font-weight:700;color:var(--text-primary);"><i class="fas fa-sliders-h" style="color:var(--accent-purple);margin-right:7px;"></i>ONU Service & SmartOLT Provisioning</h3>
            <form action="{{ route('olts.onus.update', [$olt->id, $onu->id]) }}" method="POST" style="display:flex;flex-direction:column;gap:12px;">
                @csrf
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div>
                        <label class="solt-label">ONU Label / Name</label>
                        <input type="text" name="name" value="{{ $onu->name }}" class="solt-input" placeholder="Customer premises label">
                    </div>
                    <div>
                        <label class="solt-label">Linked Subscriber</label>
                        <select name="subscriber_id" class="solt-select">
                            <option value="">— Unassigned —</option>
                            @foreach($subscribers as $sub)
                                <option value="{{ $sub->id }}" {{ $onu->subscriber_id == $sub->id ? 'selected' : '' }}>{{ $sub->full_name }}{{ $sub->pppoe_username ? ' (' . $sub->pppoe_username . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                    <div>
                        <label class="solt-label">Zone</label>
                        <select name="zone_id" class="solt-select">
                            <option value="">— None —</option>
                            @foreach($zones as $z)<option value="{{ $z->id }}" {{ $onu->zone_id == $z->id ? 'selected' : '' }}>{{ $z->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="solt-label">ODB / FAT Splitter</label>
                        <select name="odb_id" id="onu-odb-id" onchange="onuFillOdbPorts()" class="solt-select">
                            <option value="">— None —</option>
                            @foreach($odbs as $odb)
                                <option value="{{ $odb->id }}"
                                    data-total="{{ $odb->total_ports }}"
                                    data-role="{{ $odb->splitter_role ?? 'fat' }}"
                                    data-labels="{{ json_encode($odb->port_labels ?: new \stdClass) }}"
                                    data-meta="{{ json_encode($odb->port_meta ?: new \stdClass) }}"
                                    data-used="{{ json_encode($odb->onus->whereNotNull('odb_port')->pluck('id', 'odb_port')) }}"
                                    {{ $onu->odb_id == $odb->id ? 'selected' : '' }}>
                                    {{ $odb->splitter_role === 'primary' ? '[Primary] ' : ($odb->parent ? $odb->parent->name . ($odb->parent_port ? ' P' . $odb->parent_port : '') . ' → ' : '') }}{{ $odb->name }} ({{ $odb->splitter_type }}{{ $odb->fat_name ? ' • ' . $odb->fat_name : '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="solt-label">Splitter Port #</label>
                        <select name="odb_port" id="onu-odb-port" data-initial="{{ $onu->odb_port }}" data-onu-id="{{ $onu->id }}" class="solt-select">
                            <option value="">— Auto / Select —</option>
                        </select>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                    <div>
                        <label class="solt-label">ONU Type</label>
                        <select name="onu_type_id" class="solt-select">
                            <option value="">— Auto —</option>
                            @foreach($onuTypes as $t)<option value="{{ $t->id }}" {{ $onu->onu_type_id == $t->id ? 'selected' : '' }}>{{ $t->vendor }} {{ $t->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="solt-label">Connection Mode</label>
                        <select name="connection_mode" class="solt-select">
                            <option value="Route" {{ $onu->connection_mode === 'Route' ? 'selected' : '' }}>Route</option>
                            <option value="Bridge" {{ $onu->connection_mode === 'Bridge' ? 'selected' : '' }}>Bridge</option>
                        </select>
                    </div>
                    <div>
                        <label class="solt-label">WAN Mode</label>
                        <select name="wan_mode" class="solt-select">
                            @foreach(['pppoe' => 'PPPoE', 'dhcp' => 'DHCP', 'static' => 'Static IP', 'bridge' => 'Bridge'] as $wk => $wl)
                                <option value="{{ $wk }}" {{ ($onu->wan_mode ?? 'pppoe') === $wk ? 'selected' : '' }}>{{ $wl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                    <div>
                        <label class="solt-label">Service VLAN</label>
                        <input type="number" name="vlan" value="{{ $onu->vlan }}" min="1" max="4094" class="solt-input" style="font-family:monospace;">
                    </div>
                    <div>
                        <label class="solt-label">Download Profile</label>
                        <select name="download_profile" class="solt-select">
                            @foreach($speedProfiles as $sp)
                                <option value="{{ $sp->name }}" {{ ($onu->download_profile ?: $onu->bandwidth_profile) === $sp->name ? 'selected' : '' }}>{{ $sp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="solt-label">Upload Profile</label>
                        <select name="upload_profile" class="solt-select">
                            @foreach($speedProfiles as $sp)
                                <option value="{{ $sp->name }}" {{ ($onu->upload_profile ?: $onu->bandwidth_profile) === $sp->name ? 'selected' : '' }}>{{ $sp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="solt-label">Location / Pole Note</label>
                    <input type="text" name="address_note" value="{{ $onu->address_note }}" class="solt-input" placeholder="e.g. Pole #14 near hospital gate">
                </div>

                <div style="display:flex;gap:18px;flex-wrap:wrap;font-size:12.5px;">
                    <label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="tr069_enabled" value="1" {{ $onu->tr069_enabled ? 'checked' : '' }}> TR-069 Enabled (VLAN {{ $onu->vlan ?: 4002 }})</label>
                    <label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="voip_enabled" value="1" {{ $onu->voip_enabled ? 'checked' : '' }}> VoIP Enabled</label>
                    <label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="catv_enabled" value="1" {{ $onu->catv_enabled ? 'checked' : '' }}> CATV RF Enabled</label>
                </div>
                <div style="font-size:11px;color:var(--text-secondary);margin-top:-6px;">TR-069 OMCI (<code style="font-family:monospace;">tr069serv</code>) binds VEIP to VLAN {{ $onu->vlan ?: 4002 }}; ACS URL is supplied by DHCP Option 43 / ONT config.</div>

                <button type="submit" class="solt-btn primary" style="align-self:flex-start;"><i class="fas fa-save"></i> Save & Push Changes to OLT</button>
            </form>
        </div>
    </div>

    <!-- Right: Linked Subscriber + ACS + UNI Ports + MAC Table -->
    <div style="display:flex;flex-direction:column;gap:18px;">
        <!-- Linked Subscriber & MikroTik -->
        <div class="solt-card-pad">
            <h3 style="margin:0 0 12px;font-size:14.5px;font-weight:700;color:var(--text-primary);"><i class="fas fa-user-check" style="color:var(--accent-green);margin-right:7px;"></i>Subscriber & Billing Link</h3>
            @if($onu->subscriber)
                <div style="display:flex;flex-direction:column;gap:6px;font-size:13px;">
                    <div><strong>{{ $onu->subscriber->full_name }}</strong> <span class="solt-pill {{ strtolower($onu->subscriber->status) === 'active' ? 'g' : 'r' }}">{{ $onu->subscriber->status }}</span></div>
                    <div style="color:var(--text-secondary);">Phone: {{ $onu->subscriber->phone ?? 'N/A' }} • Plan: {{ $onu->subscriber->plan_name ?? $onu->subscriber->package }}</div>
                    <div style="color:var(--text-secondary);font-family:monospace;">PPPoE: {{ $onu->subscriber->pppoe_username ?? '—' }} • Router: {{ $onu->subscriber->mikrotikRouter->name ?? '—' }}</div>
                    <div style="margin-top:6px;">
                        <a href="{{ route('subscribers.view', $onu->subscriber_id) }}" class="solt-btn bl"><i class="fas fa-external-link-alt"></i> Open Subscriber Profile</a>
                    </div>
                </div>
            @else
                <div style="font-size:12.5px;color:var(--text-secondary);">No subscriber linked yet. Select a subscriber in the Service Configuration form on the left.</div>
            @endif
        </div>

        <!-- TR-069 GenieACS Integration -->
        <div class="solt-card-pad">
            <h3 style="margin:0 0 12px;font-size:14.5px;font-weight:700;color:var(--text-primary);"><i class="fas fa-satellite-dish" style="color:var(--accent-blue);margin-right:7px;"></i>TR-069 / GenieACS CPE</h3>
            @if($acsDevice)
                <div style="display:flex;flex-direction:column;gap:6px;font-size:13px;">
                    <div><strong>{{ $acsDevice->manufacturer }} {{ $acsDevice->model_name }}</strong> <span class="solt-pill {{ $acsDevice->status === 'online' ? 'g' : 'gray' }}">{{ strtoupper($acsDevice->status) }}</span></div>
                    <div style="font-family:monospace;color:var(--text-secondary);">IP: {{ $acsDevice->ip_address ?? 'N/A' }} • SW: {{ $acsDevice->software_version ?? 'N/A' }}</div>
                    <div style="font-size:11.5px;color:var(--text-secondary);">Last Inform: {{ $acsDevice->last_inform ? $acsDevice->last_inform->diffForHumans() : 'Never' }}</div>
                    <div style="margin-top:6px;">
                        <a href="{{ route('acs-devices.show', $acsDevice->id) }}" class="solt-btn bl"><i class="fas fa-wifi"></i> Open ACS / Wi-Fi Console</a>
                    </div>
                </div>
            @else
                <div style="font-size:12.5px;color:var(--text-secondary);">No matching TR-069 device found in GenieACS for serial <span style="font-family:monospace;">{{ $onu->serial_number }}</span>.</div>
            @endif
        </div>

        <!-- Ethernet UNI / LAN Ports -->
        <div class="solt-card-pad">
            <h3 style="margin:0 0 12px;font-size:14.5px;font-weight:700;color:var(--text-primary);"><i class="fas fa-ethernet" style="color:var(--accent-amber);margin-right:7px;"></i>ONU Ethernet LAN Ports (UNI)</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                @foreach($ethPorts as $ep)
                    @php $isUp = ($ep['admin'] ?? 'up') === 'up'; $idx = (int) ($ep['index'] ?? 1); @endphp
                    <div style="padding:10px 12px;border-radius:8px;border:1px solid var(--border-color);background:rgba(0,0,0,.14);display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <div style="font-weight:700;font-size:13px;">{{ $ep['port'] ?? ('LAN-' . $idx) }}</div>
                            <div style="font-size:11px;color:var(--text-secondary);">Link: {{ $ep['link'] ?? 'unknown' }}</div>
                        </div>
                        @if(in_array('eth_toggle', $unsupported, true))
                            <span class="solt-pill gray" title="LAN ports of this ONU are managed via TR-069, not by the OLT">TR-069</span>
                        @else
                        <form action="{{ route('olts.onus.eth', [$olt->id, $onu->id, $idx]) }}" method="POST">
                            @csrf
                            <input type="hidden" name="enable" value="{{ $isUp ? '0' : '1' }}">
                            <button type="submit" class="solt-btn {{ $isUp ? 'gn' : 'rd' }}" style="padding:4px 9px;font-size:11px;">
                                {{ $isUp ? 'UP' : 'DOWN' }}
                            </button>
                        </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- MAC FDB Table -->
        <div class="solt-card">
            <div style="padding:12px 16px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
                <h3 style="margin:0;font-size:14px;font-weight:700;"><i class="fas fa-list" style="color:var(--accent-blue);margin-right:7px;"></i>Learned MAC Table (FDB)</h3>
                <span class="solt-pill gray">{{ count($macTable) }} MACs</span>
            </div>
            <table class="solt-table">
                <thead><tr><th>VLAN</th><th>MAC Address</th><th>Bridge Port</th></tr></thead>
                <tbody>
                    @forelse($macTable as $mac)
                        <tr>
                            <td style="font-family:monospace;">{{ $mac['vlan'] ?? '—' }}</td>
                            <td style="font-family:monospace;font-weight:700;">{{ $mac['mac'] ?? '—' }}</td>
                            <td style="font-family:monospace;font-size:11.5px;color:var(--text-secondary);">{{ $mac['port'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="text-align:center;color:var(--text-secondary);padding:18px;font-size:12px;">Click <strong>Refresh Live Signal & FDB</strong> above to fetch learned MAC addresses from the OLT.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
function onuFillOdbPorts() {
    var sel = document.getElementById('onu-odb-id');
    var portSel = document.getElementById('onu-odb-port');
    if (!sel || !portSel) return;
    var cur = portSel.value || portSel.dataset.initial || '';
    var myOnuId = String(portSel.dataset.onuId || '');
    var opt = sel.options[sel.selectedIndex];
    portSel.innerHTML = '<option value="">— Auto / Select —</option>';
    if (!opt || !opt.value) {
        portSel.dataset.initial = '';
        return;
    }
    var total = parseInt(opt.dataset.total || '8', 10) || 8;
    var labels = {}, used = {}, meta = {};
    try { labels = JSON.parse(opt.dataset.labels || '{}') || {}; } catch (e) {}
    try { used = JSON.parse(opt.dataset.used || '{}') || {}; } catch (e) {}
    try { meta = JSON.parse(opt.dataset.meta || '{}') || {}; } catch (e) {}
    for (var i = 1; i <= total; i++) {
        var o = document.createElement('option');
        o.value = i;
        var lbl = labels[i] ? (' — ' + labels[i]) : '';
        var usedBy = used[i] !== undefined && used[i] !== null ? String(used[i]) : '';
        var isOther = usedBy !== '' && usedBy !== myOnuId;
        var m = meta[i] || meta[String(i)] || {};
        var st = isOther ? 'used' : (m.state || 'free');
        var extra = isOther ? ' (used)' : (st === 'faulty' ? ' (FAULTY — blocked)' : (st === 'reserved' ? ' (Reserved)' : ''));
        o.textContent = 'Port ' + i + lbl + extra;
        if (isOther || (st === 'faulty' && String(i) !== String(cur))) o.disabled = true;
        if (String(i) === String(cur)) o.selected = true;
        portSel.appendChild(o);
    }
    portSel.dataset.initial = '';
}
onuFillOdbPorts();
</script>
@endsection
