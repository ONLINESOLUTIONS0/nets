@extends('layouts.app')

@section('title', 'MikroTik Gateway - NetMon Pro')

@section('head')
<style>
/* ── MikroTik Page Scoped Styles ── */

.mk-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 28px;
    flex-wrap: wrap;
    gap: 18px;
}

.mk-header-title h1 {
    margin: 0;
    font-size: 2rem;
    font-weight: 800;
    letter-spacing: -0.03em;
    background: linear-gradient(135deg, #fff 0%, #c084fc 50%, #38bdf8 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.mk-header-title p {
    color: var(--text-secondary);
    margin: 4px 0 0 0;
    font-size: 0.88rem;
}

.mk-controls {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.mk-select {
    padding: 9px 14px;
    border-radius: 10px;
    border: 1px solid rgba(139, 92, 246, 0.25);
    background: var(--card-bg);
    color: #fff;
    font-size: 0.88rem;
    font-family: 'Inter', sans-serif;
    min-width: 210px;
    cursor: pointer;
    transition: border-color 0.3s, box-shadow 0.3s;
    -webkit-appearance: none;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2394a3b8' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    padding-right: 34px;
}

.mk-select:focus {
    outline: none;
    border-color: var(--accent-purple);
    box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
}

.mk-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 18px;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid transparent;
    white-space: nowrap;
}

.mk-btn-primary {
    background: linear-gradient(135deg, #8b5cf6, #6366f1);
    color: #fff;
    border-color: rgba(139, 92, 246, 0.4);
    box-shadow: 0 4px 15px rgba(139, 92, 246, 0.25);
}

.mk-btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(139, 92, 246, 0.35);
}

.mk-btn-ghost {
    background: rgba(255,255,255,0.04);
    color: var(--text-secondary);
    border-color: var(--border-color);
}

.mk-btn-ghost:hover {
    background: rgba(255,255,255,0.08);
    color: #fff;
    border-color: rgba(255,255,255,0.15);
}

/* ── Connection Status Banner ── */
.mk-conn-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 24px;
    margin-bottom: 24px;
    border-radius: 16px;
    background: var(--card-bg);
    backdrop-filter: blur(12px);
    border: 1px solid var(--glass-border);
    position: relative;
    overflow: hidden;
    transition: border-color 0.4s;
}

.mk-conn-banner::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 4px;
    border-radius: 4px 0 0 4px;
    background: var(--accent-blue);
    transition: background 0.4s;
}

.mk-conn-banner.online::before { background: var(--accent-green); }
.mk-conn-banner.offline::before { background: var(--accent-red); }

.mk-status-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: var(--text-secondary);
    flex-shrink: 0;
    transition: all 0.4s;
}

.mk-status-dot.online {
    background: var(--accent-green);
    box-shadow: 0 0 12px rgba(34,197,94,0.6);
    animation: mk-pulse 2s infinite;
}

.mk-status-dot.offline {
    background: var(--accent-red);
    box-shadow: 0 0 12px rgba(239,68,68,0.5);
}

@keyframes mk-pulse {
    0%, 100% { box-shadow: 0 0 12px rgba(34,197,94,0.6); }
    50% { box-shadow: 0 0 20px rgba(34,197,94,0.9), 0 0 40px rgba(34,197,94,0.3); }
}

.mk-conn-info {
    display: flex;
    align-items: center;
    gap: 14px;
}

.mk-conn-text h4 { margin: 0; font-size: 0.95rem; font-weight: 600; }
.mk-conn-text span { font-size: 0.78rem; color: var(--text-secondary); }

.mk-ip-badge {
    font-size: 0.82rem;
    color: var(--text-secondary);
    font-family: 'Inter', monospace;
    display: flex;
    align-items: center;
    gap: 6px;
    background: rgba(255,255,255,0.03);
    padding: 6px 14px;
    border-radius: 8px;
    border: 1px solid var(--border-color);
}

.mk-ip-badge strong { color: #fff; }

/* ── Resource Gauges ── */
.mk-resources-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 16px;
    margin-bottom: 28px;
}

@media (max-width: 1100px) {
    .mk-resources-grid { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 700px) {
    .mk-resources-grid { grid-template-columns: repeat(2, 1fr); }
}

.mk-res-card {
    background: var(--card-bg);
    backdrop-filter: blur(12px);
    border: 1px solid var(--glass-border);
    border-radius: 16px;
    padding: 20px;
    text-align: center;
    position: relative;
    overflow: hidden;
    transition: transform 0.25s, border-color 0.3s;
}

.mk-res-card:hover {
    transform: translateY(-3px);
    border-color: rgba(255,255,255,0.12);
}

.mk-res-card .mk-res-label {
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--text-secondary);
    margin-bottom: 10px;
    font-weight: 600;
}

.mk-res-card .mk-res-value {
    font-size: 1.35rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: -0.02em;
}

.mk-res-card .mk-res-value.purple { color: #c084fc; }
.mk-res-card .mk-res-value.green { color: #4ade80; }
.mk-res-card .mk-res-value.blue { color: #38bdf8; }

/* Circular gauge */
.mk-gauge-wrap {
    display: flex;
    justify-content: center;
    margin-bottom: 8px;
}

.mk-gauge {
    position: relative;
    width: 72px;
    height: 72px;
}

.mk-gauge svg {
    transform: rotate(-90deg);
    width: 72px;
    height: 72px;
}

.mk-gauge .mk-gauge-bg {
    fill: none;
    stroke: rgba(255,255,255,0.06);
    stroke-width: 6;
}

.mk-gauge .mk-gauge-fill {
    fill: none;
    stroke-width: 6;
    stroke-linecap: round;
    stroke-dasharray: 188.5;
    stroke-dashoffset: 188.5;
    transition: stroke-dashoffset 0.8s cubic-bezier(0.4, 0, 0.2, 1);
}

.mk-gauge .mk-gauge-fill.cpu { stroke: url(#cpuGrad); }
.mk-gauge .mk-gauge-fill.ram { stroke: url(#ramGrad); }

.mk-gauge-center {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
    font-weight: 700;
}

/* ── Tabs ── */
.mk-tabs {
    display: flex;
    gap: 4px;
    margin-bottom: 20px;
    background: var(--card-bg);
    border-radius: 12px;
    padding: 4px;
    border: 1px solid var(--border-color);
}

.mk-tab {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 16px;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--text-secondary);
    background: transparent;
    border: none;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    transition: all 0.25s;
    white-space: nowrap;
}

.mk-tab:hover {
    color: #fff;
    background: rgba(255,255,255,0.04);
}

.mk-tab.active {
    color: #fff;
    background: rgba(139, 92, 246, 0.18);
    box-shadow: 0 2px 12px rgba(139, 92, 246, 0.12);
}

/* ── Data Tables ── */
.mk-table-card {
    background: var(--card-bg);
    backdrop-filter: blur(12px);
    border: 1px solid var(--glass-border);
    border-radius: 16px;
    overflow: hidden;
    margin-bottom: 28px;
}

.mk-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 24px;
    border-bottom: 1px solid var(--border-color);
}

.mk-table-header h3 {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
}

.mk-table-header h3 i {
    font-size: 0.9rem;
    opacity: 0.7;
}

.mk-count-badge {
    background: rgba(34,197,94,0.12);
    color: #4ade80;
    padding: 4px 12px;
    border-radius: 20px;
    font-weight: 700;
    font-size: 0.78rem;
    border: 1px solid rgba(34,197,94,0.2);
}

.mk-table-wrap {
    overflow-x: auto;
}

.mk-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

.mk-table thead tr {
    border-bottom: 1px solid var(--border-color);
}

.mk-table th {
    padding: 12px 20px;
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: var(--text-secondary);
    font-weight: 600;
    background: rgba(255,255,255,0.015);
}

.mk-table td {
    padding: 13px 20px;
    font-size: 0.88rem;
    border-bottom: 1px solid rgba(255,255,255,0.03);
    transition: background 0.2s;
}

.mk-table tbody tr:hover td {
    background: rgba(255,255,255,0.02);
}

.mk-table .mono {
    font-family: 'JetBrains Mono', 'Fira Code', monospace;
    font-size: 0.82rem;
}

.mk-table .user-cell {
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}

.mk-table .user-cell i {
    color: var(--accent-blue);
    font-size: 0.85rem;
}

.mk-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 0.72rem;
    font-weight: 600;
}

.mk-status-pill.active {
    background: rgba(34,197,94,0.12);
    color: #4ade80;
    border: 1px solid rgba(34,197,94,0.2);
}

.mk-status-pill.disabled {
    background: rgba(239,68,68,0.12);
    color: #f87171;
    border: 1px solid rgba(239,68,68,0.2);
}

.mk-status-pill.running {
    background: rgba(34,197,94,0.12);
    color: #4ade80;
    border: 1px solid rgba(34,197,94,0.2);
}

.mk-status-pill.down {
    background: rgba(239,68,68,0.12);
    color: #f87171;
    border: 1px solid rgba(239,68,68,0.2);
}

.mk-empty-row td {
    padding: 40px 20px !important;
    text-align: center;
    color: var(--text-secondary);
}

.mk-empty-row i { display: block; margin-bottom: 8px; font-size: 1.5rem; opacity: 0.4; }

/* ── Section transitions ── */
.mk-section {
    animation: mk-fadeIn 0.3s ease;
}

@keyframes mk-fadeIn {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

/* ── Modal overrides for this page ── */
#manageRoutersModal .modal-content {
    max-width: 850px;
    background: linear-gradient(180deg, var(--card-bg), rgba(11,15,26,0.99));
    border: 1px solid rgba(139, 92, 246, 0.15);
    border-radius: 20px;
    box-shadow: 0 25px 60px rgba(0,0,0,0.5);
}

#manageRoutersModal h2 {
    color: #fff;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

#manageRoutersModal h2 i {
    color: var(--accent-purple);
}

.mk-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.mk-router-form {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid var(--border-color);
    animation: mk-fadeIn 0.3s ease;
}

.mk-router-form h3 {
    margin: 0 0 16px 0;
    font-size: 1rem;
    color: #c084fc;
    display: flex;
    align-items: center;
    gap: 8px;
}

.mk-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    margin-bottom: 16px;
}

.mk-form-grid .form-group { margin-bottom: 0; }

.mk-form-grid input,
.mk-form-grid select {
    width: 100%;
    padding: 10px 14px;
    border-radius: 10px;
    border: 1px solid var(--border-color);
    background: var(--card-bg);
    color: #fff;
    font-family: 'Inter', sans-serif;
    font-size: 0.88rem;
    transition: border-color 0.25s, box-shadow 0.25s;
    box-sizing: border-box;
}

.mk-form-grid input:focus,
.mk-form-grid select:focus {
    outline: none;
    border-color: var(--accent-purple);
    box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.12);
}

.mk-form-grid label {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--text-secondary);
    margin-bottom: 6px;
    display: block;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.mk-form-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

/* Router list in modal */
.mk-router-list-table {
    width: 100%;
    border-collapse: collapse;
}

.mk-router-list-table th {
    padding: 10px 16px;
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--text-secondary);
    font-weight: 600;
    border-bottom: 1px solid var(--border-color);
    text-align: left;
}

.mk-router-list-table td {
    padding: 12px 16px;
    font-size: 0.88rem;
    border-bottom: 1px solid rgba(255,255,255,0.03);
}

.mk-router-list-table tbody tr:hover td {
    background: rgba(139, 92, 246, 0.04);
}

.mk-router-actions {
    display: flex;
    gap: 6px;
    justify-content: flex-end;
}

.mk-router-actions button {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: 1px solid var(--border-color);
    background: rgba(255,255,255,0.03);
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.82rem;
}

.mk-router-actions button.edit-btn {
    color: var(--accent-blue);
}

.mk-router-actions button.edit-btn:hover {
    background: rgba(56,189,248,0.1);
    border-color: rgba(56,189,248,0.3);
}

.mk-router-actions button.del-btn {
    color: var(--accent-red);
}

.mk-router-actions button.del-btn:hover {
    background: rgba(239,68,68,0.1);
    border-color: rgba(239,68,68,0.3);
}

.mk-router-actions button.test-btn {
    color: var(--accent-green);
}

.mk-router-actions button.test-btn:hover {
    background: rgba(34,197,94,0.1);
    border-color: rgba(34,197,94,0.3);
}

/* Close button */
.mk-close {
    position: absolute;
    top: 18px;
    right: 20px;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: 1px solid var(--border-color);
    background: rgba(255,255,255,0.04);
    color: var(--text-secondary);
    font-size: 1.1rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.mk-close:hover {
    background: rgba(239,68,68,0.1);
    color: var(--accent-red);
    border-color: rgba(239,68,68,0.3);
}

/* SVG gradient defs */
.mk-svg-defs { position: absolute; width: 0; height: 0; }
</style>
@endsection

@section('content')
<!-- SVG gradient definitions -->
<svg class="mk-svg-defs">
    <defs>
        <linearGradient id="cpuGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#38bdf8"/>
            <stop offset="100%" stop-color="#8b5cf6"/>
        </linearGradient>
        <linearGradient id="ramGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#22c55e"/>
            <stop offset="100%" stop-color="#06b6d4"/>
        </linearGradient>
    </defs>
</svg>

<!-- Page Header -->
<div class="mk-header">
    <div class="mk-header-title">
        <h1><i class="fas fa-route" style="margin-right: 6px;"></i> MikroTik Gateway</h1>
        <p>Real-time RouterOS API analytics, active connections & bandwidth control</p>
    </div>
    <div class="mk-controls">
        <select id="routerSelector" class="mk-select" onchange="fetchMikroTikStatus()">
            <option value="">Default Router (Global Config)</option>
        </select>
        <button class="mk-btn mk-btn-ghost" onclick="fetchMikroTikStatus()"><i class="fas fa-sync-alt"></i> Refresh</button>
        <button class="mk-btn mk-btn-primary" onclick="openManageRoutersModal()"><i class="fas fa-server"></i> Manage Routers</button>
    </div>
</div>

<!-- Connection Status Banner -->
<div id="connectionStatusCard" class="mk-conn-banner">
    <div class="mk-conn-info">
        <div id="statusDot" class="mk-status-dot"></div>
        <div class="mk-conn-text">
            <h4 id="statusTitle">Connecting to RouterOS API...</h4>
            <span id="statusSubtitle">Initializing connection...</span>
        </div>
    </div>
    <div id="routerIpBadge" class="mk-ip-badge">
        <i class="fas fa-ethernet"></i> IP: <strong>--</strong>
    </div>
</div>

<!-- System Resources -->
<div class="mk-resources-grid">
    <!-- Board Name -->
    <div class="mk-res-card">
        <div class="mk-res-label">Board Name</div>
        <div class="mk-res-value" id="resBoard">--</div>
    </div>
    <!-- ROS Version -->
    <div class="mk-res-card">
        <div class="mk-res-label">RouterOS Version</div>
        <div class="mk-res-value purple" id="resVersion">--</div>
    </div>
    <!-- CPU Gauge -->
    <div class="mk-res-card">
        <div class="mk-res-label">CPU Load</div>
        <div class="mk-gauge-wrap">
            <div class="mk-gauge">
                <svg viewBox="0 0 72 72">
                    <circle class="mk-gauge-bg" cx="36" cy="36" r="30"/>
                    <circle id="cpuArc" class="mk-gauge-fill cpu" cx="36" cy="36" r="30"/>
                </svg>
                <div class="mk-gauge-center" id="resCpuVal">0%</div>
            </div>
        </div>
    </div>
    <!-- RAM Gauge -->
    <div class="mk-res-card">
        <div class="mk-res-label">Free Memory</div>
        <div class="mk-gauge-wrap">
            <div class="mk-gauge">
                <svg viewBox="0 0 72 72">
                    <circle class="mk-gauge-bg" cx="36" cy="36" r="30"/>
                    <circle id="ramArc" class="mk-gauge-fill ram" cx="36" cy="36" r="30"/>
                </svg>
                <div class="mk-gauge-center" id="resRamVal" style="font-size: 0.72rem;">--</div>
            </div>
        </div>
    </div>
    <!-- Uptime -->
    <div class="mk-res-card">
        <div class="mk-res-label">Uptime</div>
        <div class="mk-res-value green" id="resUptime" style="font-size: 1.1rem;">--</div>
    </div>
</div>

<!-- Section Tabs -->
<div class="mk-tabs">
    <button class="mk-tab active" onclick="switchSection(event, 'sec-active')">
        <i class="fas fa-users-cog"></i> Active PPPoE
    </button>
    <button class="mk-tab" onclick="switchSection(event, 'sec-secrets')">
        <i class="fas fa-key"></i> PPPoE Secrets
    </button>
    <button class="mk-tab" onclick="switchSection(event, 'sec-arp')">
        <i class="fas fa-network-wired"></i> Static IP (ARP)
    </button>
    <button class="mk-tab" onclick="switchSection(event, 'sec-queues')">
        <i class="fas fa-tachometer-alt"></i> Speed Queues
    </button>
    <button class="mk-tab" onclick="switchSection(event, 'sec-interfaces')">
        <i class="fas fa-project-diagram"></i> Interfaces
    </button>
    <button class="mk-tab" onclick="switchSection(event, 'sec-backups')">
        <i class="fas fa-save"></i> Backups
    </button>
</div>

<!-- Active PPPoE Section -->
<div id="sec-active" class="mk-section">
    <div class="mk-table-card">
        <div class="mk-table-header">
            <h3><i class="fas fa-users-cog" style="color: var(--accent-blue);"></i> Online Subscribers</h3>
            <span id="activeCount" class="mk-count-badge">0 Online</span>
        </div>
        <div class="mk-table-wrap">
            <table class="mk-table">
                <thead>
                    <tr>
                        <th>User (PPPoE)</th>
                        <th>Assigned IP</th>
                        <th>MAC / Caller ID</th>
                        <th>Session Uptime</th>
                        <th>Encoding / Protocol</th>
                    </tr>
                </thead>
                <tbody id="activeTableBody">
                    <tr class="mk-empty-row">
                        <td colspan="5">
                            <i class="fas fa-spinner fa-spin"></i>
                            Loading active sessions...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Configured Secrets Section -->
<div id="sec-secrets" class="mk-section" style="display: none;">
    <div class="mk-table-card">
        <div class="mk-table-header">
            <h3><i class="fas fa-key" style="color: var(--accent-teal);"></i> PPPoE Secrets</h3>
            <span id="secretsCount" class="mk-count-badge">0 Configured</span>
        </div>
        <div class="mk-table-wrap">
            <table class="mk-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Profile</th>
                        <th>Service</th>
                        <th>Comment</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="secretsTableBody">
                    <tr class="mk-empty-row">
                        <td colspan="5">
                            <i class="fas fa-spinner fa-spin"></i>
                            Loading configured secrets...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ARP Entries Section -->
<div id="sec-arp" class="mk-section" style="display: none;">
    <div class="mk-table-card">
        <div class="mk-table-header">
            <h3><i class="fas fa-network-wired" style="color: var(--accent-blue);"></i> Static IP (ARP) Users</h3>
            <span id="arpCount" class="mk-count-badge">0 Configured</span>
        </div>
        <div class="mk-table-wrap">
            <table class="mk-table">
                <thead>
                    <tr>
                        <th>IP Address</th>
                        <th>MAC Address</th>
                        <th>Interface</th>
                        <th>Comment</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="arpTableBody">
                    <tr class="mk-empty-row">
                        <td colspan="5">
                            <i class="fas fa-spinner fa-spin"></i>
                            Loading ARP entries...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Queues Section -->
<div id="sec-queues" class="mk-section" style="display: none;">
    <div class="mk-table-card">
        <div class="mk-table-header">
            <h3><i class="fas fa-tachometer-alt" style="color: var(--accent-purple);"></i> Simple Bandwidth Queues</h3>
        </div>
        <div class="mk-table-wrap">
            <table class="mk-table">
                <thead>
                    <tr>
                        <th>Queue Name</th>
                        <th>Target Address</th>
                        <th>Max Limits (UL/DL)</th>
                        <th>Priority</th>
                        <th>Total Bytes</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="queuesTableBody">
                    <tr class="mk-empty-row">
                        <td colspan="6">
                            <i class="fas fa-spinner fa-spin"></i>
                            Loading queues...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Interfaces Section -->
<div id="sec-interfaces" class="mk-section" style="display: none;">
    <div class="mk-table-card">
        <div class="mk-table-header">
            <h3><i class="fas fa-project-diagram" style="color: #06b6d4;"></i> Network Interfaces</h3>
        </div>
        <div class="mk-table-wrap">
            <table class="mk-table">
                <thead>
                    <tr>
                        <th>Interface</th>
                        <th>Type</th>
                        <th>MAC Address</th>
                        <th>MTU</th>
                        <th>TX Bytes</th>
                        <th>RX Bytes</th>
                        <th>Link Status</th>
                    </tr>
                </thead>
                <tbody id="interfacesTableBody">
                    <tr class="mk-empty-row">
                        <td colspan="7">
                            <i class="fas fa-spinner fa-spin"></i>
                            Loading interfaces...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Backups Section -->
<div id="sec-backups" class="mk-section" style="display: none;">
    <div class="mk-table-card">
        <div class="mk-table-header">
            <h3><i class="fas fa-save" style="color: #4ade80;"></i> Router Backups</h3>
        </div>
        <div class="mk-table-wrap">
            <table class="mk-table">
                <thead>
                    <tr>
                        <th>Filename</th>
                        <th>Date Saved</th>
                        <th>Size</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody id="backupsTableBody">
                    <tr class="mk-empty-row">
                        <td colspan="4">
                            <i class="fas fa-spinner fa-spin"></i>
                            Loading backups...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Manage Routers Modal -->
<div id="manageRoutersModal" class="modal">
    <div class="modal-content" style="position: relative;">
        <button class="mk-close" onclick="closeManageRoutersModal()">&times;</button>
        <div class="mk-modal-header">
            <h2><i class="fas fa-server"></i> Manage MikroTik Routers</h2>
            <button class="mk-btn mk-btn-primary" onclick="openAddRouterForm()" style="margin-left: auto; margin-right: 40px;">
                <i class="fas fa-plus"></i> Add Router
            </button>
        </div>

        <div style="overflow-x: auto; border-radius: 12px; border: 1px solid var(--border-color);">
            <table class="mk-router-list-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>IP Address</th>
                        <th>Port</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody id="routersListBody">
                    <tr><td colspan="6" style="padding: 24px; text-align: center; color: var(--text-secondary);">Loading routers...</td></tr>
                </tbody>
            </table>
        </div>

        <div id="routerFormContainer" style="display: none;">
            <div class="mk-router-form">
                <h3 id="routerFormTitle"><i class="fas fa-plus-circle"></i> Add New Router</h3>
                <form id="routerForm" onsubmit="handleRouterSubmit(event)">
                    <input type="hidden" id="routerId" name="routerId">
                    <div class="mk-form-grid">
                        <div class="form-group">
                            <label>Router Name</label>
                            <input type="text" id="routerName" name="routerName" required placeholder="Main Core Router">
                        </div>
                        <div class="form-group">
                            <label>IP Address / Host</label>
                            <input type="text" id="routerIp" name="routerIp" required placeholder="192.168.88.1">
                        </div>
                        <div class="form-group">
                            <label>API Port</label>
                            <input type="number" id="routerPort" name="routerPort" value="8728" required>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select id="routerActive" name="routerActive">
                                <option value="1">Active</option>
                                <option value="0">Disabled</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>API Username</label>
                            <input type="text" id="routerUser" name="routerUser" required placeholder="admin">
                        </div>
                        <div class="form-group">
                            <label>API Password</label>
                            <input type="password" id="routerPass" name="routerPass" placeholder="Leave blank to keep unchanged">
                        </div>
                    </div>
                    <div class="mk-form-actions">
                        <button type="button" class="mk-btn mk-btn-ghost" onclick="closeRouterForm()">Cancel</button>
                        <button type="submit" class="mk-btn mk-btn-primary">Save Router</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const CIRCUMFERENCE = 2 * Math.PI * 30; // r=30

function setGauge(elementId, percent) {
    const el = document.getElementById(elementId);
    if (!el) return;
    const offset = CIRCUMFERENCE - (percent / 100) * CIRCUMFERENCE;
    el.style.strokeDashoffset = offset;
}

async function fetchMikroTikStatus() {
    const banner = document.getElementById('connectionStatusCard');
    const dot = document.getElementById('statusDot');
    const title = document.getElementById('statusTitle');
    const sub = document.getElementById('statusSubtitle');
    const badge = document.getElementById('routerIpBadge');

    // Reset
    dot.className = 'mk-status-dot';
    banner.className = 'mk-conn-banner';
    title.innerText = 'Connecting to RouterOS API...';
    sub.innerText = 'Sending credentials...';

    try {
        const routerId = document.getElementById('routerSelector').value;
        const url = routerId ? `{{ url('/api') }}/mikrotik-routers/status?router_id=${routerId}` : '{{ url('/api/mikrotik-routers/status') }}';
        const res = await fetch(url);
        const data = await res.json();

        if (data.success) {
            if (data.settings && data.settings.id) {
                const sel = document.getElementById('routerSelector');
                if (sel && Array.from(sel.options).some(o => o.value === String(data.settings.id))) {
                    sel.value = String(data.settings.id);
                    try { sessionStorage.setItem('absnet_selected_router_id', String(data.settings.id)); } catch (_) {}
                }
            }
            dot.className = 'mk-status-dot online';
            banner.className = 'mk-conn-banner online';
            title.innerText = 'Online / Authenticated';
            sub.innerText = `Uptime: ${data.resources.uptime || 'Unknown'}`;
            badge.innerHTML = `<i class="fas fa-ethernet"></i> IP: <strong>${data.settings.ip}:${data.settings.port}</strong>`;

            // Resources
            document.getElementById('resBoard').innerText = data.resources['board-name'] || '--';
            document.getElementById('resVersion').innerText = data.resources.version || '--';

            const cpu = parseInt(data.resources['cpu-load']) || 0;
            document.getElementById('resCpuVal').innerText = `${cpu}%`;
            setGauge('cpuArc', cpu);

            const freeMem = parseInt(data.resources['free-memory']) || 0;
            const totalMem = parseInt(data.resources['total-memory']) || 1;
            const freeMemMb = Math.round(freeMem / (1024 * 1024));
            const totalMemMb = Math.round(totalMem / (1024 * 1024));
            const memPercent = Math.round((freeMem / totalMem) * 100);
            document.getElementById('resRamVal').innerText = `${freeMemMb}/${totalMemMb} MB`;
            setGauge('ramArc', memPercent);

            document.getElementById('resUptime').innerText = data.resources.uptime || '--';

            // Active PPPoE
            const activeBody = document.getElementById('activeTableBody');
            document.getElementById('activeCount').innerText = `${data.active_secrets.length} Online`;
            if (data.active_secrets.length === 0) {
                activeBody.innerHTML = `<tr class="mk-empty-row"><td colspan="5"><i class="fas fa-user-slash"></i>No active sessions found</td></tr>`;
            } else {
                activeBody.innerHTML = data.active_secrets.map(s => `
                    <tr>
                        <td><span class="user-cell"><i class="fas fa-user-circle" style="color: var(--accent-blue);"></i> ${s.name || '--'}</span></td>
                        <td class="mono">${s.address || '--'}</td>
                        <td class="mono">${s['caller-id'] || '--'}</td>
                        <td style="color: #4ade80; font-weight: 500;">${s.uptime || '--'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem;">${s.encoding || '--'} (${s.service || '--'})</td>
                    </tr>
                `).join('');
            }

            // Configured Secrets
            const secretsBody = document.getElementById('secretsTableBody');
            const secretsList = data.secrets || [];
            document.getElementById('secretsCount').innerText = `${secretsList.length} Configured`;
            if (secretsList.length === 0) {
                secretsBody.innerHTML = `<tr class="mk-empty-row"><td colspan="5"><i class="fas fa-user-slash"></i>No configured users found</td></tr>`;
            } else {
                secretsBody.innerHTML = secretsList.map(s => {
                    const dis = s.disabled === 'true';
                    return `
                    <tr style="opacity: ${dis ? 0.6 : 1};">
                        <td><span class="user-cell"><i class="fas fa-user" style="color: var(--accent-teal);"></i> ${s.name || '--'}</span></td>
                        <td style="font-weight: 500;">${s.profile || 'default'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem;">${s.service || 'any'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${s.comment || ''}">${s.comment || '--'}</td>
                        <td><span class="mk-status-pill ${dis ? 'disabled' : 'active'}">${dis ? 'Disabled' : 'Active'}</span></td>
                    </tr>
                `}).join('');
            }

            // ARP Entries
            const arpBody = document.getElementById('arpTableBody');
            const arpList = data.arps || [];
            document.getElementById('arpCount').innerText = `${arpList.length} Entries`;
            if (arpList.length === 0) {
                arpBody.innerHTML = `<tr class="mk-empty-row"><td colspan="5"><i class="fas fa-ban"></i>No ARP entries found</td></tr>`;
            } else {
                arpBody.innerHTML = arpList.map(s => {
                    const dis = s.disabled === 'true';
                    return `
                    <tr style="opacity: ${dis ? 0.6 : 1};">
                        <td class="mono" style="font-weight: 500;">${s.address || '--'}</td>
                        <td class="mono">${s['mac-address'] || '--'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem;">${s.interface || 'any'}</td>
                        <td style="color: var(--text-secondary); font-size: 0.82rem; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${s.comment || ''}">${s.comment || '--'}</td>
                        <td><span class="mk-status-pill ${dis ? 'disabled' : 'active'}">${dis ? 'Disabled' : 'Active'}</span></td>
                    </tr>
                `}).join('');
            }

            // Queues
            const queuesBody = document.getElementById('queuesTableBody');
            if (data.queues.length === 0) {
                queuesBody.innerHTML = `<tr class="mk-empty-row"><td colspan="6"><i class="fas fa-ban"></i>No simple queues configured</td></tr>`;
            } else {
                queuesBody.innerHTML = data.queues.map(q => {
                    const dis = q.disabled === 'true';
                    return `
                        <tr style="opacity: ${dis ? 0.55 : 1};">
                            <td><span class="user-cell"><i class="fas fa-tachometer-alt" style="color: var(--accent-purple);"></i> ${q.name || '--'}</span></td>
                            <td class="mono">${q.target || '--'}</td>
                            <td style="font-weight: 500;">${q['max-limit'] || '--'}</td>
                            <td>${q.priority || '--'}</td>
                            <td class="mono" style="color: var(--text-secondary);">${q.bytes || '0/0'}</td>
                            <td><span class="mk-status-pill ${dis ? 'disabled' : 'active'}">${dis ? 'Disabled' : 'Active'}</span></td>
                        </tr>
                    `;
                }).join('');
            }

            // Interfaces
            const ifBody = document.getElementById('interfacesTableBody');
            if (data.interfaces.length === 0) {
                ifBody.innerHTML = `<tr class="mk-empty-row"><td colspan="7"><i class="fas fa-ethernet"></i>No network interfaces found</td></tr>`;
            } else {
                ifBody.innerHTML = data.interfaces.map(i => {
                    const running = i.running === 'true';
                    const up = i.disabled === 'false';
                    return `
                        <tr style="opacity: ${up ? 1 : 0.45};">
                            <td><span class="user-cell"><i class="fas fa-ethernet" style="color: var(--accent-blue);"></i> ${i.name || '--'}</span></td>
                            <td style="color: var(--text-secondary); font-size: 0.82rem;">${i.type || '--'}</td>
                            <td class="mono">${i['mac-address'] || '--'}</td>
                            <td>${i.mtu || '--'}</td>
                            <td class="mono">${formatBytes(i['tx-byte'] || 0)}</td>
                            <td class="mono">${formatBytes(i['rx-byte'] || 0)}</td>
                            <td><span class="mk-status-pill ${running ? 'running' : 'down'}"><i class="fas fa-circle" style="font-size: 0.45rem;"></i> ${running ? 'Running' : 'Link Down'}</span></td>
                        </tr>
                    `;
                }).join('');
            }
        } else {
            dot.className = 'mk-status-dot offline';
            banner.className = 'mk-conn-banner offline';
            title.innerText = 'Disconnected / Offline';
            sub.innerText = data.message || 'Verification failed';

            const errHtml = `<tr class="mk-empty-row"><td colspan="10"><i class="fas fa-exclamation-triangle" style="color: var(--accent-red);"></i><span style="color: var(--accent-red);">Cannot fetch stats. ${data.message}</span></td></tr>`;
            document.getElementById('activeTableBody').innerHTML = errHtml;
            document.getElementById('secretsTableBody').innerHTML = errHtml;
            document.getElementById('arpTableBody').innerHTML = errHtml;
            document.getElementById('queuesTableBody').innerHTML = errHtml;
            document.getElementById('interfacesTableBody').innerHTML = errHtml;

            setGauge('cpuArc', 0);
            setGauge('ramArc', 0);
        }
    } catch (e) {
        dot.className = 'mk-status-dot offline';
        banner.className = 'mk-conn-banner offline';
        title.innerText = 'Network Error';
        sub.innerText = 'Failed to fetch API endpoint';
    }
}

function switchSection(event, sectionId) {
    document.querySelectorAll('.mk-tab').forEach(btn => btn.classList.remove('active'));
    event.currentTarget.classList.add('active');
    document.querySelectorAll('.mk-section').forEach(sec => sec.style.display = 'none');
    document.getElementById(sectionId).style.display = 'block';
}

function formatBytes(bytes) {
    bytes = parseInt(bytes) || 0;
    if (bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

async function fetchBackups() {
    try {
        const res = await fetch('{{ url('/api/mikrotik-routers/backups') }}');
        const data = await res.json();
        const tbody = document.getElementById('backupsTableBody');
        if (!data.backups || data.backups.length === 0) {
            tbody.innerHTML = `<tr class="mk-empty-row"><td colspan="4"><i class="fas fa-folder-open"></i>No backups found. Configure your router to upload them here.</td></tr>`;
        } else {
            tbody.innerHTML = data.backups.map(b => `
                <tr>
                    <td class="mono" style="font-weight: 500;">${b.name}</td>
                    <td>${b.date}</td>
                    <td class="mono">${formatBytes(b.size)}</td>
                    <td style="text-align: right;">
                        <a href="{{ url('/api/mikrotik-routers/backups/${b.name}') }}" class="mk-btn mk-btn-primary" style="padding: 6px 12px; font-size: 0.75rem;"><i class="fas fa-download"></i> Download</a>
                    </td>
                </tr>
            `).join('');
        }
    } catch (e) {
        console.error("Failed to fetch backups", e);
    }
}

// ── Router Management ──
async function fetchRoutersList() {
    try {
        const res = await fetch('{{ url('/api/mikrotik-routers?_t=') }}' + Date.now(), { cache: 'no-store' });
        const data = await res.json();

        const selector = document.getElementById('routerSelector');
        let opts = `<option value="">Default Router (Global Config)</option>`;
        if (data.routers && data.routers.length > 0) {
            data.routers.forEach(r => {
                opts += `<option value="${r.id}">${r.name} (${r.ip_address})</option>`;
            });
        }
        const cur = selector.value || (function() { try { return sessionStorage.getItem('absnet_selected_router_id') || ''; } catch (_) { return ''; } })();
        selector.innerHTML = opts;
        if (cur && Array.from(selector.options).some(o => o.value === cur)) {
            selector.value = cur;
        }

        const tbody = document.getElementById('routersListBody');
        if (!data.routers || data.routers.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" style="padding: 28px; text-align: center; color: var(--text-secondary);"><i class="fas fa-server" style="opacity: 0.3; margin-right: 8px;"></i> No custom routers configured. Click <strong>Add Router</strong> to get started.</td></tr>`;
        } else {
            tbody.innerHTML = data.routers.map(r => `
                <tr>
                    <td style="color: var(--text-secondary);">#${r.id}</td>
                    <td style="font-weight: 600;">${r.name}</td>
                    <td class="mono">${r.ip_address}</td>
                    <td class="mono" style="color: var(--text-secondary);">${r.port}</td>
                    <td>
                        <span class="mk-status-pill ${r.is_active ? 'active' : 'disabled'}">
                            <i class="fas fa-circle" style="font-size: 0.4rem;"></i> ${r.is_active ? 'Active' : 'Disabled'}
                        </span>
                    </td>
                    <td>
                        <div class="mk-router-actions">
                            <button class="test-btn" onclick="testRouterFromModal(${r.id})" title="Test Connection"><i class="fas fa-plug"></i></button>
                            <button class="edit-btn" onclick='editRouter(${JSON.stringify(r).replace(/'/g, "&#39;")})' title="Edit"><i class="fas fa-edit"></i></button>
                            <button class="del-btn" onclick="deleteRouter(${r.id})" title="Delete"><i class="fas fa-trash-alt"></i></button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }
    } catch (e) {
        console.error("Failed to load routers list", e);
    }
}

async function testRouterFromModal(id) {
    toast('Testing connection...');
    try {
        const res = await fetch(`{{ url('/api') }}/mikrotik-routers/${id}/test`, { method: 'POST' });
        const data = await res.json();
        toast(data.message || (data.success ? 'Connection successful!' : 'Connection failed'), !data.success);
    } catch (err) {
        toast('Network error testing router', true);
    }
}

function openManageRoutersModal() {
    showModal('manageRoutersModal');
    fetchRoutersList();
}

function closeManageRoutersModal() {
    hideModal('manageRoutersModal');
    closeRouterForm();
}

function openAddRouterForm() {
    document.getElementById('routerFormContainer').style.display = 'block';
    document.getElementById('routerFormTitle').innerHTML = '<i class="fas fa-plus-circle"></i> Add New Router';
    document.getElementById('routerForm').reset();
    document.getElementById('routerId').value = '';
    document.getElementById('routerPass').setAttribute('required', 'required');
    document.getElementById('routerPass').placeholder = 'Required for new router';
}

function editRouter(router) {
    document.getElementById('routerFormContainer').style.display = 'block';
    document.getElementById('routerFormTitle').innerHTML = `<i class="fas fa-edit"></i> Edit: ${router.name}`;
    document.getElementById('routerId').value = router.id;
    document.getElementById('routerName').value = router.name;
    document.getElementById('routerIp').value = router.ip_address;
    document.getElementById('routerPort').value = router.port;
    document.getElementById('routerUser').value = router.username;
    document.getElementById('routerActive').value = router.is_active ? "1" : "0";
    document.getElementById('routerPass').removeAttribute('required');
    document.getElementById('routerPass').value = '';
    document.getElementById('routerPass').placeholder = 'Leave blank to keep unchanged';
}

function closeRouterForm() {
    document.getElementById('routerFormContainer').style.display = 'none';
    document.getElementById('routerForm').reset();
}

async function handleRouterSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('routerId').value;
    const isEdit = !!id;
    const url = isEdit ? `{{ url('/api') }}/mikrotik-routers/${id}` : '{{ url('/api/mikrotik-routers') }}';
    const method = isEdit ? 'PUT' : 'POST';

    const payload = {
        name: document.getElementById('routerName').value,
        ip_address: document.getElementById('routerIp').value,
        port: parseInt(document.getElementById('routerPort').value),
        username: document.getElementById('routerUser').value,
        is_active: parseInt(document.getElementById('routerActive').value)
    };

    const pass = document.getElementById('routerPass').value;
    if (pass) payload.password = pass;

    try {
        const res = await fetch(url, {
            method,
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
            toast(data.message || 'Router saved successfully');
            closeRouterForm();
            await fetchRoutersList();
            fetchMikroTikStatus();
        } else {
            toast(data.message || 'Failed to save router', true);
        }
    } catch (err) {
        toast('Network error saving router', true);
    }
}

async function deleteRouter(id) {
    if (!confirm('Are you sure you want to delete this router?')) return;
    try {
        const res = await fetch(`{{ url('/api') }}/mikrotik-routers/${id}`, { method: 'DELETE' });
        const data = await res.json();
        if (data.success) {
            toast(data.message || 'Router deleted');
            const sel = document.getElementById('routerSelector');
            if (sel.value === id.toString()) {
                sel.value = '';
                fetchMikroTikStatus();
            }
            fetchRoutersList();
        } else {
            toast(data.message || 'Failed to delete router', true);
        }
    } catch (err) {
        toast('Network error deleting router', true);
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', async () => {
    await fetchRoutersList();
    fetchMikroTikStatus();
    fetchBackups();
});
</script>
@endsection
