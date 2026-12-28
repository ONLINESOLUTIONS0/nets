@extends('portal.layouts.app')

@section('content')
@php
    if (!function_exists('formatBytes')) {
        function formatBytes($bytes, $precision = 2) {
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $bytes = max($bytes, 0);
            $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
            $pow = min($pow, count($units) - 1);
            $bytes /= pow(1024, $pow);
            return round($bytes, $precision) . ' ' . $units[$pow];
        }
    }

    $plan = $subscriber->plan;
    $planName = $subscriber->plan_name ?? ($plan->plan_name ?? 'Standard Broadband');
    $dlSpeed = $plan->download_mbps ?? 0;
    $ulSpeed = $plan->upload_mbps ?? 0;
    $dataCapGb = $plan->data_cap_gb ?? 0;

    $expiryDate = $subscriber->expiry_date ?? $subscriber->expires_at;
    $formattedExpiry = $expiryDate ? \Carbon\Carbon::parse($expiryDate)->format('d M, Y') : 'N/A';

    $isExpired = false;
    $daysLeftString = 'Active';
    $daysLeftNum = 999;
    if ($expiryDate) {
        $carbonExpiry = \Carbon\Carbon::parse($expiryDate);
        $isExpired = $carbonExpiry->isPast();
        $diff = now()->diff($carbonExpiry);
        $daysLeftNum = $diff->days;
        $daysLeftString = $isExpired ? 'Expired' : ($diff->days > 0 ? $diff->days . 'd left' : $diff->h . 'h left');
    }

    $usagePercent = 0;
    if ($dataCapGb > 0) {
        $capBytes = $dataCapGb * 1024 * 1024 * 1024;
        $usagePercent = min(100, round(($totalUsageBytes / max(1, $capBytes)) * 100));
    }
@endphp

<style>
.m-hero {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 12px 14px;
    margin-bottom: 10px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.14);
}
.m-hero::after {
    content: '';
    position: absolute;
    top: -40px;
    right: -40px;
    width: 160px;
    height: 160px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(56, 189, 248, 0.16) 0%, transparent 70%);
    pointer-events: none;
}
.m-hero-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 8px;
}
.m-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 12px;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 700;
    white-space: nowrap;
}
.pulse-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.pulse-dot.online { background: #10b981; animation: pulseGlow 2s infinite; }
.pulse-dot.offline { background: #ef4444; }
@keyframes pulseGlow {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { box-shadow: 0 0 0 7px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

.m-hero-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-top: 8px;
}

.m-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    margin-bottom: 10px;
}
.m-kpi-card {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 12px;
    padding: 10px 12px;
}

.m-quick-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 6px;
}
.m-quick-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 9px 6px;
    border-radius: 12px;
    background: rgba(128, 128, 128, 0.07);
    border: 1px solid var(--border-color);
    text-decoration: none;
    color: var(--text-primary);
    transition: transform 0.15s ease, border-color 0.15s ease;
}
.m-quick-tile:active { transform: scale(0.95); }
.m-quick-tile:hover { border-color: var(--accent-blue); }
.m-quick-icon {
    width: 40px;
    height: 40px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
    margin-bottom: 7px;
}

.speed-widget {
    margin-bottom: 16px;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 20px;
    overflow: hidden;
}
.sw-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 14px 16px;
    border-bottom: 1px solid var(--border-color);
}
.sw-gauges { display: grid; grid-template-columns: 1fr 1fr; }
.sw-card { padding: 14px 12px; text-align: center; position: relative; }
.sw-card-dl { border-right: 1px solid var(--border-color); }
.sw-arc { width: 100%; max-width: 145px; margin: 0 auto 4px; }
.sw-arc svg { width: 100%; height: auto; }
.sw-pill {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 10px;
    border-radius: 10px;
    font-size: 0.72rem;
    background: rgba(128, 128, 128, 0.08);
    border: 1px solid var(--border-color);
}
.sw-footer {
    padding: 10px 16px;
    border-top: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.72rem;
    color: var(--text-secondary);
}

.m-2col {
    display: grid;
    grid-template-columns: 1.7fr 1fr;
    gap: 10px;
    margin-bottom: 10px;
}
.m-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 6px;
}

@media (max-width: 900px) {
    .m-kpi-grid { grid-template-columns: repeat(2, 1fr); gap: 6px; }
    .m-quick-grid { grid-template-columns: repeat(3, 1fr); gap: 6px; }
    .m-2col { grid-template-columns: 1fr; gap: 10px; }
}
@media (max-width: 480px) {
    .m-hero { padding: 10px 12px; border-radius: 14px; }
    .m-kpi-card { padding: 9px 10px; border-radius: 11px; }
    .sw-arc { max-width: 104px; }
    .sw-pill { padding: 4px 7px; font-size: 0.66rem; }
}
</style>

<!-- Urgent Bill / Expiry Alert -->
@if(isset($totalUnpaidAmount) && $totalUnpaidAmount > 0)
<div style="background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.35); border-radius: 16px; padding: 14px 16px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
    <div style="display:flex; align-items:center; gap:10px;">
        <div style="width:36px; height:36px; border-radius:12px; background:rgba(239,68,68,0.2); color:#ef4444; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div>
            <div style="font-weight:700; font-size:0.92rem; color:var(--text-primary);">Unpaid Balance: ₹{{ number_format($totalUnpaidAmount, 2) }}</div>
            <div style="font-size:0.78rem; color:var(--text-secondary);">{{ count($unpaidInvoices) }} pending invoice(s) — pay to avoid interruption</div>
        </div>
    </div>
    <a href="{{ route('portal.billing') }}" class="btn" style="background:#ef4444; color:#fff; padding:8px 16px; border-radius:12px; font-size:0.84rem; text-decoration:none;">Pay Now</a>
</div>
@elseif($isExpired || $daysLeftNum <= 3)
<div style="background: rgba(245, 158, 11, 0.14); border: 1px solid rgba(245, 158, 11, 0.35); border-radius: 16px; padding: 14px 16px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
    <div style="display:flex; align-items:center; gap:10px;">
        <div style="width:36px; height:36px; border-radius:12px; background:rgba(245,158,11,0.2); color:#f59e0b; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <i class="fas fa-clock"></i>
        </div>
        <div>
            <div style="font-weight:700; font-size:0.92rem; color:var(--text-primary);">Plan {{ $isExpired ? 'Expired' : 'Expiring Soon' }}</div>
            <div style="font-size:0.78rem; color:var(--text-secondary);">Status: <strong>{{ $daysLeftString }}</strong> ({{ $formattedExpiry }})</div>
        </div>
    </div>
    <a href="{{ route('portal.billing') }}" class="btn" style="background:#f59e0b; color:#0f172a; padding:8px 16px; border-radius:12px; font-size:0.84rem; font-weight:700; text-decoration:none;">Recharge</a>
</div>
@endif

<!-- Modern Hero Connection Card -->
<div class="m-hero">
    <div class="m-hero-top">
        <div style="min-width:0;">
            <div style="font-size:0.78rem; color:var(--text-secondary); font-weight:600; text-transform:uppercase; letter-spacing:0.06em;">
                Subscriber #{{ str_pad($subscriber->id, 5, '0', STR_PAD_LEFT) }}
            </div>
            <h1 style="margin:4px 0 4px; font-size:1.35rem; font-weight:800; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                Hi, {{ $subscriber->full_name ?? $subscriber->username }}
            </h1>
            <div style="font-size:0.82rem; color:var(--text-secondary);">
                {{ $planName }} · <span style="color:var(--accent-blue); font-family:monospace;">{{ $subscriber->pppoe_username ?? $subscriber->username }}</span>
            </div>
        </div>
        <div id="heroStatusPill" class="m-status-pill" style="background: {{ $isOnline ? 'rgba(16,185,129,0.14)' : 'rgba(239,68,68,0.14)' }}; color: {{ $isOnline ? '#10b981' : '#ef4444' }};">
            <span id="heroStatusDot" class="pulse-dot {{ $isOnline ? 'online' : 'offline' }}"></span>
            <span id="heroStatusText">{{ $isOnline ? 'Online' : 'Offline' }}</span>
        </div>
    </div>

    <div class="m-hero-actions">
        <a href="{{ route('portal.billing') }}" class="btn primary" style="text-align:center; text-decoration:none; border-radius:14px; padding:11px 14px; display:flex; align-items:center; justify-content:center; gap:7px;">
            <i class="fas fa-bolt"></i> Recharge Plan
        </a>
        <a href="https://wa.me/917006706169?text=Hello%2C%20I%20need%20assistance%20with%20my%20Customer%20Portal%20account." target="_blank" rel="noopener noreferrer" class="btn" style="text-align:center; text-decoration:none; border-radius:14px; padding:11px 14px; background:rgba(37, 211, 102, 0.14); color:#22c55e; border:1px solid rgba(37, 211, 102, 0.3); display:flex; align-items:center; justify-content:center; gap:7px;">
            <i class="fab fa-whatsapp"></i> WhatsApp Help
        </a>
    </div>
</div>

@if(isset($activeComplaints) && $activeComplaints->isNotEmpty())
<div class="card" style="margin-bottom:14px; padding:12px 14px; border-left:4px solid #ef4444; background:rgba(239,68,68,0.08);">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
        <div style="font-weight:800; font-size:0.9rem; color:#ef4444;"><i class="fas fa-tools" style="margin-right:6px;"></i>Active Service Complaint ({{ $activeComplaints->count() }})</div>
        <a href="{{ route('portal.support') }}" style="font-size:0.76rem; font-weight:700; color:var(--accent-blue); text-decoration:none;">View Support →</a>
    </div>
    <div style="display:flex; flex-direction:column; gap:6px;">
        @foreach($activeComplaints as $cmp)
        <div class="portal-surface" style="padding:8px 10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div>
                <div style="font-weight:800; font-size:0.84rem; color:var(--text-primary);">Complaint #{{ $cmp->id }} · {{ $cmp->subject }}</div>
                <div style="font-size:0.74rem; color:var(--text-secondary);">
                    Status: <strong>{{ $cmp->status }}</strong>
                    @if($cmp->assignee)
                        · Assigned: {{ $cmp->assignee->full_name ?: $cmp->assignee->username }}
                    @endif
                </div>
            </div>
            <span style="background:rgba(239,68,68,0.16); color:#ef4444; padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:700;">#{{ $cmp->id }}</span>
        </div>
        @endforeach
    </div>
</div>
@endif

<!-- 4-Card KPI Grid (2x2 on mobile) -->
<div class="m-kpi-grid">
    <div class="m-kpi-card">
        <div style="font-size:0.72rem; color:var(--text-secondary); font-weight:700; text-transform:uppercase;">Account</div>
        <div style="font-size:1.2rem; font-weight:800; margin-top:6px; color: {{ strtolower($subscriber->status) === 'active' ? '#10b981' : '#ef4444' }};">
            {{ ucfirst($subscriber->status) }}
        </div>
        <div id="kpiSessionStatus" style="font-size:0.75rem; color:var(--text-secondary); margin-top:4px;">{{ $isOnline ? 'Session Live' : 'Disconnected' }}</div>
    </div>

    <div class="m-kpi-card">
        <div style="font-size:0.72rem; color:var(--text-secondary); font-weight:700; text-transform:uppercase;">Plan Speed</div>
        <div style="font-size:1.2rem; font-weight:800; margin-top:6px; color:var(--accent-blue);">
            {{ $dlSpeed > 0 ? $dlSpeed . ' Mbps' : 'Unlimited' }}
        </div>
        <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:4px;">Up: {{ $ulSpeed > 0 ? $ulSpeed . ' Mbps' : 'Auto' }}</div>
    </div>

    <div class="m-kpi-card">
        <div style="font-size:0.72rem; color:var(--text-secondary); font-weight:700; text-transform:uppercase;">Month Usage</div>
        <div style="font-size:1.2rem; font-weight:800; margin-top:6px; color:var(--text-primary);">{{ formatBytes($totalUsageBytes) }}</div>
        @if($dataCapGb > 0)
            <div style="height:5px; border-radius:4px; background:rgba(128,128,128,0.2); margin-top:6px; overflow:hidden;">
                <div style="height:100%; width:{{ $usagePercent }}%; background:var(--accent-blue);"></div>
            </div>
        @else
            <div style="font-size:0.75rem; color:#10b981; margin-top:4px;">Unlimited FUP</div>
        @endif
    </div>

    <div class="m-kpi-card">
        <div style="font-size:0.72rem; color:var(--text-secondary); font-weight:700; text-transform:uppercase;">Renewal</div>
        <div style="font-size:1.1rem; font-weight:800; margin-top:6px; color: {{ $isExpired ? '#ef4444' : 'var(--text-primary)' }};">{{ $formattedExpiry }}</div>
        <div style="font-size:0.75rem; color: {{ $isExpired ? '#ef4444' : '#f59e0b' }}; font-weight:700; margin-top:4px;">{{ $daysLeftString }} · ₹{{ number_format($subscriber->monthly_price, 0) }}</div>
    </div>
</div>

<!-- Real-Time Live Speedometer -->
<div class="speed-widget">
    <div class="sw-header">
        <div style="display:flex; align-items:center; gap:10px; min-width:0;">
            <div style="width:34px; height:34px; border-radius:10px; background:rgba(56,189,248,0.14); color:var(--accent-blue); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <i class="fas fa-tachometer-alt"></i>
            </div>
            <div>
                <div style="font-size:0.9rem; font-weight:800; color:var(--text-primary);">Live Speedometer</div>
                <div style="font-size:0.72rem; color:var(--text-secondary);">Auto-updates every 3s</div>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <span id="liveMeterBadge" style="background:{{ $isOnline ? 'rgba(16,185,129,0.14)' : 'rgba(239,68,68,0.14)' }}; color:{{ $isOnline ? '#10b981' : '#ef4444' }}; font-size:0.68rem; font-weight:700; padding:4px 9px; border-radius:999px; display:inline-flex; align-items:center; gap:5px;">
                <span id="liveMeterDot" class="pulse-dot {{ $isOnline ? 'online' : 'offline' }}" style="width:6px; height:6px;"></span>
                <span id="liveMeterText">{{ $isOnline ? 'LIVE' : 'OFFLINE' }}</span>
            </span>
            <a href="https://fast.com" target="_blank" rel="noopener noreferrer" class="btn" style="padding:6px 10px; font-size:0.74rem; background:rgba(239,68,68,0.14); color:#ef4444; border-radius:10px; text-decoration:none;">
                <i class="fas fa-bolt"></i> Test
            </a>
        </div>
    </div>

    <div class="sw-gauges">
        <div class="sw-card sw-card-dl">
            <div style="font-size:0.7rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; margin-bottom:6px;">
                <i class="fas fa-arrow-down" style="color:var(--accent-blue);"></i> Download
            </div>
            <div class="sw-arc">
                <svg viewBox="0 0 160 96" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="dlGrad" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0%" stop-color="#0ea5e9"/>
                            <stop offset="100%" stop-color="#34d399"/>
                        </linearGradient>
                    </defs>
                    <path d="M 14 88 A 66 66 0 0 1 146 88" fill="none" stroke="rgba(128,128,128,0.18)" stroke-width="10" stroke-linecap="round"/>
                    <path id="dlArcPath" d="M 14 88 A 66 66 0 0 1 146 88" fill="none" stroke="url(#dlGrad)" stroke-width="10" stroke-linecap="round"
                          stroke-dasharray="207" stroke-dashoffset="{{ 207 - (207 * min(100, round((($speedData['current_download'] ?? 0) / max(1, $speedData['download_mbps'] ?? 1)) * 100)) / 100) }}"/>
                    <text x="80" y="66" text-anchor="middle" fill="#38bdf8" font-size="26" font-weight="900" font-family="Inter,sans-serif" id="liveDlSpeedVal">{{ number_format($speedData['download_mbps'] ?? $subscriber->plan->download_mbps ?? 0, 0) }}</text>
                    <text x="80" y="79" text-anchor="middle" fill="#94a3b8" font-size="9.5" font-weight="600" font-family="Inter,sans-serif">Mbps</text>
                    <text x="80" y="93" text-anchor="middle" fill="#38bdf8" font-size="9" font-weight="700" font-family="Inter,sans-serif" id="dlArcPct">{{ round((($speedData['current_download'] ?? 0) / max(1, $speedData['download_mbps'] ?? 1)) * 100) }}%</text>
                </svg>
            </div>
            <div class="sw-pill">
                <span style="color:var(--text-secondary);">Live</span>
                <strong style="color:#10b981;" id="liveCurrentDl">{{ number_format($speedData['current_download'] ?? 0, 2) }} Mbps</strong>
            </div>
        </div>

        <div class="sw-card">
            <div style="font-size:0.7rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase; margin-bottom:6px;">
                <i class="fas fa-arrow-up" style="color:var(--accent-green);"></i> Upload
            </div>
            <div class="sw-arc">
                <svg viewBox="0 0 160 96" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="ulGrad" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0%" stop-color="#34d399"/>
                            <stop offset="100%" stop-color="#818cf8"/>
                        </linearGradient>
                    </defs>
                    <path d="M 14 88 A 66 66 0 0 1 146 88" fill="none" stroke="rgba(128,128,128,0.18)" stroke-width="10" stroke-linecap="round"/>
                    <path id="ulArcPath" d="M 14 88 A 66 66 0 0 1 146 88" fill="none" stroke="url(#ulGrad)" stroke-width="10" stroke-linecap="round"
                          stroke-dasharray="207" stroke-dashoffset="{{ 207 - (207 * min(100, round((($speedData['current_upload'] ?? 0) / max(1, $speedData['upload_mbps'] ?? 1)) * 100)) / 100) }}"/>
                    <text x="80" y="66" text-anchor="middle" fill="#34d399" font-size="26" font-weight="900" font-family="Inter,sans-serif" id="liveUlSpeedVal">{{ number_format($speedData['upload_mbps'] ?? $subscriber->plan->upload_mbps ?? 0, 0) }}</text>
                    <text x="80" y="79" text-anchor="middle" fill="#94a3b8" font-size="9.5" font-weight="600" font-family="Inter,sans-serif">Mbps</text>
                    <text x="80" y="93" text-anchor="middle" fill="#34d399" font-size="9" font-weight="700" font-family="Inter,sans-serif" id="ulArcPct">{{ round((($speedData['current_upload'] ?? 0) / max(1, $speedData['upload_mbps'] ?? 1)) * 100) }}%</text>
                </svg>
            </div>
            <div class="sw-pill">
                <span style="color:var(--text-secondary);">Live</span>
                <strong style="color:#818cf8;" id="liveCurrentUl">{{ number_format($speedData['current_upload'] ?? 0, 2) }} Mbps</strong>
            </div>
        </div>
    </div>

    <div class="sw-footer">
        <span><i class="fas fa-server" style="color:var(--accent-blue); margin-right:4px;"></i>{{ $router->name ?? 'Core Router' }}</span>
        <span id="speedLastUpdated">Just now</span>
    </div>
</div>

<!-- Quick Shortcuts -->
<div class="card" style="padding:16px; margin-bottom:16px;">
    <div style="font-size:0.85rem; font-weight:800; color:var(--text-primary); margin-bottom:12px;">Quick Actions</div>
    <div class="m-quick-grid">
        <a href="{{ route('portal.usage') }}" class="m-quick-tile">
            <div class="m-quick-icon" style="background:rgba(56,189,248,0.14); color:var(--accent-blue);"><i class="fas fa-chart-area"></i></div>
            <span style="font-size:0.76rem; font-weight:700;">Usage</span>
        </a>
        <a href="{{ route('portal.plans') }}" class="m-quick-tile">
            <div class="m-quick-icon" style="background:rgba(16,185,129,0.14); color:#10b981;"><i class="fas fa-layer-group"></i></div>
            <span style="font-size:0.76rem; font-weight:700;">Plans</span>
        </a>
        <a href="{{ route('portal.wifi') }}" class="m-quick-tile">
            <div class="m-quick-icon" style="background:rgba(129,140,248,0.14); color:#818cf8;"><i class="fas fa-wifi"></i></div>
            <span style="font-size:0.76rem; font-weight:700;">Wi-Fi</span>
        </a>
        <a href="{{ route('portal.billing') }}" class="m-quick-tile">
            <div class="m-quick-icon" style="background:rgba(245,158,11,0.14); color:#f59e0b;"><i class="fas fa-wallet"></i></div>
            <span style="font-size:0.76rem; font-weight:700;">Billing</span>
        </a>
        <a href="{{ route('portal.support') }}" class="m-quick-tile">
            <div class="m-quick-icon" style="background:rgba(239,68,68,0.14); color:#ef4444;"><i class="fas fa-headset"></i></div>
            <span style="font-size:0.76rem; font-weight:700;">Support</span>
        </a>
        <a href="https://wa.me/917006706169?text=Hello%2C%20I%20need%20assistance%20with%20my%20Customer%20Portal%20account." target="_blank" class="m-quick-tile">
            <div class="m-quick-icon" style="background:rgba(37,211,102,0.14); color:#25D366;"><i class="fab fa-whatsapp"></i></div>
            <span style="font-size:0.76rem; font-weight:700;">Chat</span>
        </a>
    </div>
</div>

<!-- Promo Advertisements -->
@if(isset($advertisements) && count($advertisements) > 0)
<div style="margin-bottom: 16px;">
    @foreach($advertisements as $index => $ad)
    <div id="ad-banner-{{ $ad->id }}" class="card" style="display: {{ $index === 0 ? 'block' : 'none' }}; padding: 0; overflow: hidden; margin-bottom: 0; position: relative;">
        <button type="button" onclick="document.getElementById('ad-banner-{{ $ad->id }}').style.display='none'" style="position:absolute; top:10px; right:10px; background:var(--surface-subtle); border:none; color:var(--text-primary); width:28px; height:28px; border-radius:50%; cursor:pointer; z-index:5;">✕</button>
        @if($ad->image_path)
            <img src="{{ asset($ad->image_path) }}" alt="{{ $ad->title }}" style="width:100%; max-height:260px; object-fit:cover; display:block;">
        @endif
        @if($ad->title || $ad->subtitle || $ad->target_url)
        <div style="padding:14px 16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div>
                <div style="font-weight:700; font-size:0.95rem; color:var(--text-primary);">{{ $ad->title }}</div>
                @if($ad->subtitle)<div style="font-size:0.8rem; color:var(--text-secondary);">{{ $ad->subtitle }}</div>@endif
            </div>
            @if($ad->target_url)
                <a href="{{ $ad->target_url }}" target="_blank" class="btn primary" style="padding:7px 14px; font-size:0.82rem; border-radius:10px; text-decoration:none;">View Offer</a>
            @endif
        </div>
        @endif
    </div>
    @endforeach
</div>
@endif

<!-- Analytics Graph + Support Summary -->
<div class="m-2col">
    <div class="card" style="margin-bottom:0; padding:12px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <div style="font-weight:800; font-size:0.92rem; color:var(--text-primary);"><i class="fas fa-chart-line" style="color:var(--accent-blue); margin-right:6px;"></i>Bandwidth Analytics</div>
            <a href="{{ route('portal.usage') }}" style="color:var(--accent-blue); text-decoration:none; font-size:0.78rem; font-weight:700;">Details →</a>
        </div>

        <div class="portal-seg-tabs" style="margin-bottom:8px;">
            <button type="button" onclick="switchSpeedGraph('daily')" id="tabSpeed_daily" class="portal-seg-btn active">Daily</button>
            <button type="button" onclick="switchSpeedGraph('weekly')" id="tabSpeed_weekly" class="portal-seg-btn">Weekly</button>
            <button type="button" onclick="switchSpeedGraph('monthly')" id="tabSpeed_monthly" class="portal-seg-btn">Monthly</button>
            <button type="button" onclick="switchSpeedGraph('yearly')" id="tabSpeed_yearly" class="portal-seg-btn">Yearly</button>
        </div>

        <div style="height:185px; position:relative;">
            <canvas id="dashSpeedChartCanvas" style="width:100%; height:100%; display:block;"></canvas>
            <img id="dashMrtgImg" alt="Bandwidth Usage Graph" style="display:none; width:100%; max-height:185px; object-fit:contain;" onerror="this.style.display='none'; document.getElementById('dashSpeedChartCanvas').style.display='block';">
        </div>
    </div>

    <div class="card" style="margin-bottom:0; padding:12px; display:flex; flex-direction:column; justify-content:space-between;">
        <div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <div style="font-weight:800; font-size:0.92rem; color:var(--text-primary);"><i class="fas fa-headset" style="color:var(--accent-purple); margin-right:6px;"></i>24/7 Support</div>
                @if(isset($openTicketsCount) && $openTicketsCount > 0)
                    <span style="background:rgba(245,158,11,0.18); color:#f59e0b; padding:3px 9px; border-radius:999px; font-size:0.74rem; font-weight:700;">{{ $openTicketsCount }} Open</span>
                @endif
            </div>
            <p style="font-size:0.8rem; color:var(--text-secondary); line-height:1.45; margin-bottom:10px;">
                Need help with speed, Wi-Fi router, or billing? Raise a ticket or message our NOC team anytime.
            </p>
        </div>
        <div style="display:flex; flex-direction:column; gap:6px;">
            <a href="{{ route('portal.support') }}" class="btn primary" style="text-align:center; text-decoration:none; border-radius:10px; padding:8px 12px;">
                <i class="fas fa-ticket-alt"></i> Raise Ticket
            </a>
        </div>
    </div>
</div>

<!-- Connection Details + Recent Bills -->
<div class="m-2col" style="margin-bottom:0;">
    <div class="card" style="margin-bottom:0; padding:12px;">
        <div style="font-weight:800; font-size:0.92rem; color:var(--text-primary); margin-bottom:8px;"><i class="fas fa-network-wired" style="color:var(--accent-blue); margin-right:6px;"></i>Connection Details</div>
        <div class="m-info-grid">
            <div class="portal-surface" style="padding:8px 10px;">
                <div style="font-size:0.66rem; color:var(--text-secondary); text-transform:uppercase;">Type</div>
                <div style="font-weight:700; font-size:0.84rem; color:var(--text-primary); margin-top:2px;">{{ $subscriber->connection_type ?? 'PPPoE' }}</div>
            </div>
            <div class="portal-surface" style="padding:8px 10px;">
                <div style="font-size:0.66rem; color:var(--text-secondary); text-transform:uppercase;">IP Address</div>
                <div style="font-weight:700; font-size:0.84rem; color:var(--accent-blue); font-family:monospace; margin-top:2px;">{{ $subscriber->static_ip ?? $subscriber->public_ip ?? 'Dynamic' }}</div>
            </div>
            <div class="portal-surface" style="padding:8px 10px;">
                <div style="font-size:0.66rem; color:var(--text-secondary); text-transform:uppercase;">MAC Address</div>
                <div style="font-weight:700; font-size:0.84rem; color:var(--text-primary); font-family:monospace; margin-top:2px;">{{ $subscriber->mac_address ?: 'Auto Bound' }}</div>
            </div>
            <div class="portal-surface" style="padding:8px 10px;">
                <div style="font-size:0.66rem; color:var(--text-secondary); text-transform:uppercase;">Gateway</div>
                <div style="font-weight:700; font-size:0.84rem; color:var(--text-primary); margin-top:2px;">{{ $router->name ?? 'Core Gateway' }}</div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom:0; padding:12px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <div style="font-weight:800; font-size:0.92rem; color:var(--text-primary);"><i class="fas fa-receipt" style="color:var(--success); margin-right:6px;"></i>Recent Bills</div>
            <a href="{{ route('portal.billing') }}" style="color:var(--accent-blue); text-decoration:none; font-size:0.78rem; font-weight:700;">All →</a>
        </div>
        @forelse($recentInvoices as $invoice)
            <div class="portal-surface" style="padding:7px 10px; margin-bottom:6px; display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <div style="font-weight:700; font-family:monospace; color:var(--accent-blue); font-size:0.86rem;">{{ $invoice->invoice_number }}</div>
                    <div style="font-size:0.72rem; color:{{ strtolower($invoice->status) === 'paid' ? '#10b981' : '#ef4444' }}; font-weight:700;">{{ ucfirst($invoice->status) }}</div>
                </div>
                <div style="font-weight:800; color:var(--text-primary);">₹{{ number_format($invoice->total_amount, 2) }}</div>
            </div>
        @empty
            <div style="text-align:center; padding:24px 8px; color:var(--text-secondary); font-size:0.84rem;">No recent invoices.</div>
        @endforelse
    </div>
</div>

<script>
var ARC_LEN = 207;
function setArcProgress(pathId, pct) {
    const el = document.getElementById(pathId);
    if (!el) return;
    const offset = ARC_LEN - (ARC_LEN * Math.min(100, pct) / 100);
    el.style.transition = 'stroke-dashoffset 0.6s cubic-bezier(0.4,0,0.2,1)';
    el.setAttribute('stroke-dashoffset', offset.toFixed(2));
}

function fetchLiveSpeed() {
    if (!document.getElementById('liveDlSpeedVal')) return;
    fetch("{{ route('portal.live-speed') }}?t=" + Date.now())
        .then(res => {
            if (res.status === 401) {
                window.location.href = "{{ route('portal.login') }}";
                return null;
            }
            return res.ok ? res.json() : null;
        })
        .then(data => {
            if (!data) return;
            const lineDl = parseFloat(data.download_mbps || {{ $subscriber->plan->download_mbps ?? 50 }});
            const lineUl = parseFloat(data.upload_mbps  || {{ $subscriber->plan->upload_mbps  ?? 50 }});
            const currDl = parseFloat(data.current_download || 0);
            const currUl = parseFloat(data.current_upload   || 0);

            const dlPct = Math.min(100, Math.round((currDl / Math.max(1, lineDl)) * 100));
            const ulPct = Math.min(100, Math.round((currUl / Math.max(1, lineUl)) * 100));

            const setText = (id, txt) => { const e = document.getElementById(id); if (e) e.textContent = txt; };
            setText('liveDlSpeedVal', lineDl.toFixed(0));
            setText('liveUlSpeedVal', lineUl.toFixed(0));
            setText('liveCurrentDl', currDl.toFixed(2) + ' Mbps');
            setText('liveCurrentUl', currUl.toFixed(2) + ' Mbps');
            setText('dlArcPct', dlPct + '%');
            setText('ulArcPct', ulPct + '%');
            setText('speedLastUpdated', 'Updated ' + new Date().toLocaleTimeString());

            setArcProgress('dlArcPath', dlPct);
            setArcProgress('ulArcPath', ulPct);

            if (data.status) {
                const isUp = String(data.status).toLowerCase() === 'online';
                const pill = document.getElementById('heroStatusPill');
                const dot = document.getElementById('heroStatusDot');
                const stText = document.getElementById('heroStatusText');
                const kpiSt = document.getElementById('kpiSessionStatus');
                if (pill) {
                    pill.style.background = isUp ? 'rgba(16,185,129,0.14)' : 'rgba(239,68,68,0.14)';
                    pill.style.color = isUp ? '#10b981' : '#ef4444';
                }
                if (dot) dot.className = 'pulse-dot ' + (isUp ? 'online' : 'offline');
                if (stText) stText.textContent = isUp ? 'Online' : 'Offline';
                if (kpiSt) kpiSt.textContent = isUp ? 'Session Live' : 'Disconnected';
                const meterBadge = document.getElementById('liveMeterBadge');
                const meterDot = document.getElementById('liveMeterDot');
                const meterText = document.getElementById('liveMeterText');
                if (meterBadge) {
                    meterBadge.style.background = isUp ? 'rgba(16,185,129,0.14)' : 'rgba(239,68,68,0.14)';
                    meterBadge.style.color = isUp ? '#10b981' : '#ef4444';
                }
                if (meterDot) meterDot.className = 'pulse-dot ' + (isUp ? 'online' : 'offline');
                if (meterText) meterText.textContent = isUp ? 'LIVE' : 'OFFLINE';
            }
        })
        .catch(() => {});
}

(function () {
    var datasets = @json($chartData ?? []);
    var fallbackUrl = "{{ url('portal/usage/graph') }}";

    window.switchSpeedGraph = function (typeKey) {
        var key = String(typeKey || 'daily').toLowerCase();
        ['daily', 'weekly', 'monthly', 'yearly'].forEach(function (t) {
            var btn = document.getElementById('tabSpeed_' + t);
            if (btn) btn.classList.toggle('active', t === key);
        });

        if (typeof window.renderPortalUsageChart === 'function') {
            window.renderPortalUsageChart({
                canvasId: 'dashSpeedChartCanvas',
                imgId: 'dashMrtgImg',
                datasets: datasets,
                typeKey: key,
                fallbackBaseUrl: fallbackUrl
            });
        }
    };

    function initDashboard() {
        fetchLiveSpeed();
        if (window.__portalSpeedTimer) clearInterval(window.__portalSpeedTimer);
        window.__portalSpeedTimer = setInterval(fetchLiveSpeed, 3000);
        window.switchSpeedGraph('daily');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboard);
    } else {
        initDashboard();
    }
})();
</script>
@endsection
