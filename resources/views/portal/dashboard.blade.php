@extends('portal.layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

@php
    // Helper function to format bytes nicely
    function formatBytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    $plan = $subscriber->plan;
    $planName = $subscriber->plan_name ?? ($plan->plan_name ?? 'Standard Broadband');
    $dlSpeed = $plan->download_mbps ?? 0;
    $ulSpeed = $plan->upload_mbps ?? 0;
    $dataCapGb = $plan->data_cap_gb ?? 0;

    $expiryDate = $subscriber->expiry_date ?? $subscriber->expires_at;
    $formattedExpiry = $expiryDate ? \Carbon\Carbon::parse($expiryDate)->format('d M, Y') : 'N/A';
    
    $isExpired = false;
    $daysLeftString = 'Unknown';
    $daysLeftNum = 999;
    if ($expiryDate) {
        $carbonExpiry = \Carbon\Carbon::parse($expiryDate);
        $isExpired = $carbonExpiry->isPast();
        $diff = now()->diff($carbonExpiry);
        $daysLeftNum = $diff->days;
        if ($isExpired) {
            $daysLeftString = 'Expired';
        } else {
            $daysLeftString = $diff->days > 0 ? $diff->days . ' days left' : $diff->h . ' hours left';
        }
    }
@endphp

<style>
/* Dashboard Mobile App & Desktop Glass Styles */
.dash-welcome-banner {
    background: linear-gradient(135deg, rgba(30, 41, 59, 0.95), rgba(15, 23, 42, 0.95));
    border: 1px solid var(--glass-border);
    border-radius: 20px;
    padding: 24px 28px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.25);
}
.dash-welcome-banner::before {
    content: '';
    position: absolute;
    top: -40%;
    right: -10%;
    width: 320px;
    height: 320px;
    background: radial-gradient(circle, rgba(56,189,248,0.15) 0%, rgba(0,0,0,0) 70%);
    pointer-events: none;
}

/* Status Pulse Badge */
.pulse-indicator {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.82rem;
    font-weight: 600;
}
.pulse-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    position: relative;
}
.pulse-dot.online {
    background: #10b981;
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    animation: pulseGlow 2s infinite;
}
.pulse-dot.offline {
    background: #ef4444;
}

@keyframes pulseGlow {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

/* KPI Cards Grid */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 18px;
    margin-bottom: 24px;
}
.kpi-card {
    background: var(--card-bg);
    border: 1px solid var(--glass-border);
    border-radius: 16px;
    padding: 20px;
    position: relative;
    overflow: hidden;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(0,0,0,0.25);
    border-color: rgba(56, 189, 248, 0.3);
}
.kpi-icon-wrap {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

/* Progress Bar */
.progress-bar-bg {
    width: 100%;
    height: 8px;
    background: rgba(255,255,255,0.08);
    border-radius: 4px;
    overflow: hidden;
    margin-top: 10px;
}
.progress-bar-fill {
    height: 100%;
    border-radius: 4px;
    transition: width 0.5s ease;
}

/* App Action Grid */
.app-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 14px;
}
.app-action-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    background: rgba(0,0,0,0.2);
    border: 1px solid var(--border-color);
    padding: 18px 12px;
    border-radius: 14px;
    text-decoration: none;
    color: var(--text-primary);
    transition: all 0.2s ease;
}
.app-action-tile:hover {
    background: rgba(56, 189, 248, 0.12);
    border-color: var(--accent-blue);
    transform: translateY(-2px);
}
.app-action-tile .tile-icon {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    margin-bottom: 10px;
}

/* Urgent Alert Banner */
.urgent-alert-banner {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(185, 28, 28, 0.3));
    border: 1px solid rgba(239, 68, 68, 0.4);
    border-radius: 16px;
    padding: 16px 20px;
    margin-bottom: 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

/* Detail Box */
.detail-box {
    background: rgba(0,0,0,0.2);
    border: 1px solid var(--border-color);
    padding: 14px 16px;
    border-radius: 12px;
    transition: 0.2s;
}
.detail-box:hover {
    background: rgba(255,255,255,0.03);
    border-color: rgba(56,189,248,0.25);
}

.dash-2col-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 24px;
    margin-bottom: 24px;
}

@media (max-width: 768px) {
    .dash-welcome-banner {
        padding: 18px 16px;
        border-radius: 16px;
    }
    .kpi-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    .app-actions-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }
    .app-action-tile {
        padding: 14px 8px;
    }
    .app-action-tile .tile-icon {
        width: 38px;
        height: 38px;
        font-size: 1.1rem;
        margin-bottom: 6px;
    }
    .app-action-tile span {
        font-size: 0.78rem !important;
    }
    .dash-2col-grid {
        grid-template-columns: 1fr !important;
        gap: 16px !important;
    }
    .speed-tab-btn {
        padding: 10px 4px !important;
        font-size: 0.75rem !important;
    }
}
</style>

<!-- Urgent Unpaid / Expiry Payment Alert Banner -->
@if(isset($totalUnpaidAmount) && $totalUnpaidAmount > 0)
    <div class="urgent-alert-banner">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:40px; height:40px; border-radius:50%; background:rgba(239, 68, 68, 0.2); color:#f87171; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
                <h4 style="margin:0; font-size:1rem; font-weight:700; color:#fff;">Unpaid Bill Notice</h4>
                <p style="margin:2px 0 0 0; color:#fca5a5; font-size:0.85rem;">
                    You have {{ count($unpaidInvoices) }} unpaid invoice(s) totaling <strong style="color:#fff;">₹{{ number_format($totalUnpaidAmount, 2) }}</strong>. Please pay to avoid service interruption.
                </p>
            </div>
        </div>
        <a href="{{ route('portal.billing') }}" class="btn" style="background:#ef4444; color:#fff; padding:9px 18px; border-radius:10px; font-weight:700; text-decoration:none; white-space:nowrap; box-shadow:0 4px 14px rgba(239,68,68,0.4);">
            <i class="fas fa-credit-card"></i> Pay Bill Now
        </a>
    </div>
@elseif($isExpired || $daysLeftNum <= 3)
    <div class="urgent-alert-banner" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(217, 119, 6, 0.3)); border-color: rgba(245, 158, 11, 0.4);">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="width:40px; height:40px; border-radius:50%; background:rgba(245, 158, 11, 0.2); color:#fbbf24; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0;">
                <i class="fas fa-clock"></i>
            </div>
            <div>
                <h4 style="margin:0; font-size:1rem; font-weight:700; color:#fff;">Account Expiring Soon</h4>
                <p style="margin:2px 0 0 0; color:#fde68a; font-size:0.85rem;">
                    Your broadband plan is expiring in <strong style="color:#fff;">{{ $daysLeftString }}</strong>. Recharge today to stay connected!
                </p>
            </div>
        </div>
        <a href="{{ route('portal.billing') }}" class="btn" style="background:#f59e0b; color:#1e293b; padding:9px 18px; border-radius:10px; font-weight:800; text-decoration:none; white-space:nowrap; box-shadow:0 4px 14px rgba(245,158,11,0.4);">
            <i class="fas fa-bolt"></i> Recharge Account
        </a>
    </div>
@endif

<!-- Welcome Header Banner -->
<div class="dash-welcome-banner">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div>
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:6px;">
                <h1 style="margin:0; font-size:1.75rem; font-weight:800; color:#fff;">
                    Welcome back, {{ $subscriber->full_name ?? $subscriber->username }} 👋
                </h1>
            </div>
            <div style="color:var(--text-secondary); font-size:0.92rem; display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
                <span>Account ID: <strong style="color:var(--text-primary);">#{{ str_pad($subscriber->id, 5, '0', STR_PAD_LEFT) }}</strong></span>
                <span>•</span>
                <span>Username: <strong style="color:var(--accent-blue);">{{ $subscriber->pppoe_username ?? $subscriber->username }}</strong></span>
            </div>
        </div>

        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <div class="pulse-indicator" style="background: {{ $isOnline ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)' }}; color: {{ $isOnline ? 'var(--success)' : 'var(--danger)' }};">
                <span class="pulse-dot {{ $isOnline ? 'online' : 'offline' }}"></span>
                {{ $isOnline ? 'Connection Online' : 'Connection Offline' }}
            </div>
            <a href="https://wa.me/917006706169?text=Hello%2C%20I%20need%20assistance%20with%20my%20Customer%20Portal%20account." target="_blank" rel="noopener noreferrer" class="btn" style="background:linear-gradient(135deg, #25D366, #128C7E); color:#fff; padding:9px 16px; border-radius:10px; text-decoration:none; display:inline-flex; align-items:center; gap:8px; box-shadow:0 4px 15px rgba(37,211,102,0.35); font-weight:600; font-size:0.88rem;">
                <i class="fab fa-whatsapp" style="font-size:1.1rem;"></i> WhatsApp
            </a>
            <a href="{{ route('portal.billing') }}" class="btn primary" style="padding:9px 18px; border-radius:10px; text-decoration:none; display:inline-flex; align-items:center; gap:8px; box-shadow:0 4px 15px rgba(56,189,248,0.35); font-size:0.88rem;">
                <i class="fas fa-bolt"></i> Recharge
            </a>
        </div>
    </div>
</div>

<!-- Speed Widget Responsive Styles -->
<style>
.speed-widget{margin-bottom:24px;background:linear-gradient(135deg,#0a1628 0%,#0f1f3d 50%,#0d1b35 100%);border:1px solid rgba(56,189,248,0.2);border-radius:20px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.5),0 0 0 1px rgba(56,189,248,0.05) inset}
.sw-header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:14px 18px 12px;border-bottom:1px solid rgba(255,255,255,0.06);background:rgba(0,0,0,0.2)}
.sw-title{display:flex;align-items:center;gap:10px;min-width:0}
.sw-icon{width:36px;height:36px;flex-shrink:0;border-radius:10px;background:linear-gradient(135deg,rgba(56,189,248,0.25),rgba(56,189,248,0.08));border:1px solid rgba(56,189,248,0.3);color:#38bdf8;display:flex;align-items:center;justify-content:center;font-size:.95rem;box-shadow:0 4px 12px rgba(56,189,248,0.2)}
.sw-title-text h3{margin:0;font-size:.9rem;font-weight:800;color:#fff;letter-spacing:-.01em}
.sw-title-text p{margin:0;font-size:.68rem;color:#475569;margin-top:1px}
.sw-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
.sw-live-badge{background:rgba(16,185,129,0.12);color:#10b981;font-size:.65rem;font-weight:700;padding:4px 10px;border-radius:20px;border:1px solid rgba(16,185,129,0.2);display:inline-flex;align-items:center;gap:5px;letter-spacing:.04em}
.sw-live-dot{width:6px;height:6px;border-radius:50%;background:#10b981;animation:pulseGlow 2s infinite;display:inline-block}
.sw-test-btn{padding:6px 12px;border-radius:9px;font-weight:700;font-size:.75rem;display:inline-flex;align-items:center;gap:5px;background:linear-gradient(135deg,#e50914,#c1121f);border:none;text-decoration:none;color:#fff;cursor:pointer;box-shadow:0 4px 14px rgba(229,9,20,0.4);transition:transform .2s,box-shadow .2s;white-space:nowrap}
.sw-test-btn:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(229,9,20,0.5)}
.sw-gauges{display:grid;grid-template-columns:1fr 1fr;gap:0}
.sw-card{padding:16px 16px 14px;position:relative;overflow:hidden;text-align:center}
.sw-card-dl{border-right:1px solid rgba(255,255,255,0.06)}
.sw-glow-dl{position:absolute;top:-30px;left:50%;transform:translateX(-50%);width:180px;height:110px;background:radial-gradient(ellipse,rgba(56,189,248,0.08) 0%,transparent 70%);pointer-events:none}
.sw-glow-ul{position:absolute;top:-30px;left:50%;transform:translateX(-50%);width:180px;height:110px;background:radial-gradient(ellipse,rgba(52,211,153,0.07) 0%,transparent 70%);pointer-events:none}
.sw-dir-label{display:flex;align-items:center;justify-content:center;gap:5px;margin-bottom:8px;position:relative}
.sw-dir-icon{width:20px;height:20px;border-radius:5px;display:flex;align-items:center;justify-content:center;font-size:.6rem}
.sw-dir-dl{background:rgba(56,189,248,0.15);border:1px solid rgba(56,189,248,0.25);color:#38bdf8}
.sw-dir-ul{background:rgba(52,211,153,0.15);border:1px solid rgba(52,211,153,0.25);color:#34d399}
.sw-dir-label span{font-size:.65rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.08em}
.sw-arc{display:block;width:100%;max-width:160px;margin:0 auto 4px}
.sw-arc svg{width:100%;height:auto}
.sw-sublabel{font-size:.58rem;color:#334155;text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px}
.sw-pill{display:flex;align-items:center;gap:5px;border-radius:10px;padding:5px 10px;justify-content:space-between}
.sw-pill-dl{background:rgba(56,189,248,0.07);border:1px solid rgba(56,189,248,0.15)}
.sw-pill-ul{background:rgba(52,211,153,0.07);border:1px solid rgba(52,211,153,0.15)}
.sw-pill-dot{width:5px;height:5px;border-radius:50%;flex-shrink:0}
.sw-pill .lbl{font-size:.6rem;color:#64748b}
.sw-pill .val{font-size:.85rem;font-weight:800;font-variant-numeric:tabular-nums}
.sw-line{position:absolute;bottom:0;left:10%;right:10%;height:1px}
.sw-footer{padding:8px 16px;background:rgba(0,0,0,0.25);border-top:1px solid rgba(255,255,255,0.04);display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.sw-footer-meta{display:flex;align-items:center;gap:10px;font-size:.64rem;color:#475569;flex-wrap:wrap}
.sw-footer-meta i{opacity:.7;margin-right:3px}
/* ── 480px and below: keep 2-col but smaller gauges ── */
@media(max-width:480px){
  .sw-header{padding:11px 14px 9px;gap:7px}
  .sw-title-text h3{font-size:.78rem}
  .sw-title-text p{display:none}
  .sw-test-btn .btn-txt{display:none}
  .sw-test-btn{padding:6px 9px}
  .sw-card{padding:12px 8px 10px}
  .sw-arc{max-width:110px}
  .sw-pill .val{font-size:.75rem}
  .sw-footer-meta{gap:6px;font-size:.58rem}
  .sw-footer{padding:6px 12px}
}
/* ── 360px and below: stack vertically ── */
@media(max-width:360px){
  .sw-gauges{grid-template-columns:1fr}
  .sw-card-dl{border-right:none;border-bottom:1px solid rgba(255,255,255,0.06)}
  .sw-arc{max-width:140px}
}
</style>

<!-- Real-Time Live Speedometer & Bandwidth Telemetry Widget -->
<div class="speed-widget">
    <!-- Header -->
    <div class="sw-header">
        <div class="sw-title">
            <div class="sw-icon"><i class="fas fa-tachometer-alt"></i></div>
            <div class="sw-title-text">
                <h3>Real-Time Connection Speedometer</h3>
                <p>Live Mikrotik router throughput · Auto-refreshes every 3s</p>
            </div>
        </div>
        <div class="sw-actions">
            <span class="sw-live-badge"><span class="sw-live-dot"></span> LIVE</span>
            <a href="https://fast.com" target="_blank" rel="noopener noreferrer" class="sw-test-btn">
                <i class="fas fa-bolt"></i><span class="btn-txt">Speed Test</span>
            </a>
        </div>
    </div>

    <!-- Gauges -->
    <div class="sw-gauges">

        <!-- DOWNLOAD -->
        <div class="sw-card sw-card-dl">
            <div class="sw-glow-dl"></div>
            <div class="sw-dir-label">
                <div class="sw-dir-icon sw-dir-dl"><i class="fas fa-arrow-down"></i></div>
                <span>Download</span>
            </div>
            <div class="sw-arc">
                <svg viewBox="0 0 160 96" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="dlGrad" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0%" stop-color="#0ea5e9"/>
                            <stop offset="100%" stop-color="#34d399"/>
                        </linearGradient>
                    </defs>
                    <path d="M 14 88 A 66 66 0 0 1 146 88" fill="none" stroke="rgba(56,189,248,0.10)" stroke-width="10" stroke-linecap="round"/>
                    <path id="dlArcPath" d="M 14 88 A 66 66 0 0 1 146 88" fill="none" stroke="url(#dlGrad)" stroke-width="10" stroke-linecap="round"
                          stroke-dasharray="207" stroke-dashoffset="{{ 207 - (207 * min(100, round((($speedData['current_download'] ?? 0) / max(1, $speedData['download_mbps'] ?? 1)) * 100)) / 100) }}"
                          style="filter:drop-shadow(0 0 5px rgba(56,189,248,0.5));"/>
                    <text x="80" y="66" text-anchor="middle" fill="#38bdf8" font-size="26" font-weight="900" font-family="Inter,sans-serif" id="liveDlSpeedVal">{{ number_format($speedData['download_mbps'] ?? $subscriber->plan->download_mbps ?? 0, 0) }}</text>
                    <text x="80" y="79" text-anchor="middle" fill="#64748b" font-size="9.5" font-weight="600" font-family="Inter,sans-serif">Mbps</text>
                    <text x="80" y="93" text-anchor="middle" fill="#38bdf8" font-size="9" font-weight="700" font-family="Inter,sans-serif" id="dlArcPct" opacity="0.7">{{ round((($speedData['current_download'] ?? 0) / max(1, $speedData['download_mbps'] ?? 1)) * 100) }}%</text>
                </svg>
            </div>
            <div class="sw-sublabel">Line Speed · Provisioned</div>
            <div class="sw-pill sw-pill-dl">
                <div style="display:flex;align-items:center;gap:4px;">
                    <div class="sw-pill-dot" style="background:#34d399;animation:pulseGlow 1.5s infinite;"></div>
                    <span class="lbl">Live Traffic</span>
                </div>
                <span class="val" style="color:#34d399;" id="liveCurrentDl">{{ number_format($speedData['current_download'] ?? 0, 2) }} Mbps</span>
            </div>
            <div class="sw-line" style="background:linear-gradient(90deg,transparent,rgba(56,189,248,0.3),transparent);"></div>
        </div>

        <!-- UPLOAD -->
        <div class="sw-card">
            <div class="sw-glow-ul"></div>
            <div class="sw-dir-label">
                <div class="sw-dir-icon sw-dir-ul"><i class="fas fa-arrow-up"></i></div>
                <span>Upload</span>
            </div>
            <div class="sw-arc">
                <svg viewBox="0 0 160 96" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="ulGrad" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0%" stop-color="#34d399"/>
                            <stop offset="100%" stop-color="#818cf8"/>
                        </linearGradient>
                    </defs>
                    <path d="M 14 88 A 66 66 0 0 1 146 88" fill="none" stroke="rgba(52,211,153,0.10)" stroke-width="10" stroke-linecap="round"/>
                    <path id="ulArcPath" d="M 14 88 A 66 66 0 0 1 146 88" fill="none" stroke="url(#ulGrad)" stroke-width="10" stroke-linecap="round"
                          stroke-dasharray="207" stroke-dashoffset="{{ 207 - (207 * min(100, round((($speedData['current_upload'] ?? 0) / max(1, $speedData['upload_mbps'] ?? 1)) * 100)) / 100) }}"
                          style="filter:drop-shadow(0 0 5px rgba(52,211,153,0.5));"/>
                    <text x="80" y="66" text-anchor="middle" fill="#34d399" font-size="26" font-weight="900" font-family="Inter,sans-serif" id="liveUlSpeedVal">{{ number_format($speedData['upload_mbps'] ?? $subscriber->plan->upload_mbps ?? 0, 0) }}</text>
                    <text x="80" y="79" text-anchor="middle" fill="#64748b" font-size="9.5" font-weight="600" font-family="Inter,sans-serif">Mbps</text>
                    <text x="80" y="93" text-anchor="middle" fill="#34d399" font-size="9" font-weight="700" font-family="Inter,sans-serif" id="ulArcPct" opacity="0.7">{{ round((($speedData['current_upload'] ?? 0) / max(1, $speedData['upload_mbps'] ?? 1)) * 100) }}%</text>
                </svg>
            </div>
            <div class="sw-sublabel">Line Speed · Provisioned</div>
            <div class="sw-pill sw-pill-ul">
                <div style="display:flex;align-items:center;gap:4px;">
                    <div class="sw-pill-dot" style="background:#818cf8;animation:pulseGlow 1.5s infinite 0.3s;"></div>
                    <span class="lbl">Live Traffic</span>
                </div>
                <span class="val" style="color:#818cf8;" id="liveCurrentUl">{{ number_format($speedData['current_upload'] ?? 0, 2) }} Mbps</span>
            </div>
            <div class="sw-line" style="background:linear-gradient(90deg,transparent,rgba(52,211,153,0.3),transparent);"></div>
        </div>
    </div>

    <!-- Footer -->
    <div class="sw-footer">
        <div class="sw-footer-meta">
            <span><i class="fas fa-server" style="color:#38bdf8;"></i>{{ $router->name ?? 'Core ISP Router' }}</span>
            <span><i class="fas fa-network-wired" style="color:#34d399;"></i><code style="font-size:0.6rem;color:#64748b;">{{ $subscriber->mikrotik_queue ?? $subscriber->pppoe_username ?? $subscriber->username }}</code></span>
        </div>
        <div style="font-size:0.62rem;color:#334155;" id="speedLastUpdated">Just now</div>
    </div>
</div>

<script>
// SVG arc helper — total arc length = 207 for 180° arc with radius 66
const ARC_LEN = 207;

function setArcProgress(pathId, pct) {
    const el = document.getElementById(pathId);
    if (!el) return;
    const offset = ARC_LEN - (ARC_LEN * Math.min(100, pct) / 100);
    el.style.transition = 'stroke-dashoffset 0.7s cubic-bezier(0.4,0,0.2,1)';
    el.setAttribute('stroke-dashoffset', offset.toFixed(2));
}

function fetchLiveSpeed() {
    fetch("{{ route('portal.live-speed') }}?t=" + new Date().getTime())
        .then(res => res.json())
        .then(data => {
            if (!data) return;

            const lineDl = parseFloat(data.download_mbps || {{ $subscriber->plan->download_mbps ?? 50 }});
            const lineUl = parseFloat(data.upload_mbps  || {{ $subscriber->plan->upload_mbps  ?? 50 }});
            const currDl = parseFloat(data.current_download || 0);
            const currUl = parseFloat(data.current_upload   || 0);

            const dlPct = Math.min(100, Math.round((currDl / Math.max(1, lineDl)) * 100));
            const ulPct = Math.min(100, Math.round((currUl / Math.max(1, lineUl)) * 100));

            // Line speed (provisioned)
            const dlEl = document.getElementById('liveDlSpeedVal');
            const ulEl = document.getElementById('liveUlSpeedVal');
            if (dlEl) dlEl.textContent = lineDl.toFixed(0);
            if (ulEl) ulEl.textContent = lineUl.toFixed(0);

            // Live traffic
            const currDlEl = document.getElementById('liveCurrentDl');
            const currUlEl = document.getElementById('liveCurrentUl');
            if (currDlEl) currDlEl.textContent = currDl.toFixed(2) + ' Mbps';
            if (currUlEl) currUlEl.textContent = currUl.toFixed(2) + ' Mbps';

            // SVG arc gauges
            setArcProgress('dlArcPath', dlPct);
            setArcProgress('ulArcPath', ulPct);

            // Arc % labels
            const dlPctEl = document.getElementById('dlArcPct');
            const ulPctEl = document.getElementById('ulArcPct');
            if (dlPctEl) dlPctEl.textContent = dlPct + '%';
            if (ulPctEl) ulPctEl.textContent = ulPct + '%';

            // Last updated
            const upd = document.getElementById('speedLastUpdated');
            if (upd) upd.textContent = 'Last updated ' + new Date().toLocaleTimeString();
        })
        .catch(err => console.log('Live speed polling error:', err));
}

document.addEventListener("DOMContentLoaded", function() {
    fetchLiveSpeed();
    setInterval(fetchLiveSpeed, 3000);
});
</script>

<!-- Advertisements Banner Section -->
@if(isset($advertisements) && count($advertisements) > 0)
<div style="margin-bottom: 24px;">
    @foreach($advertisements as $index => $ad)
    <div id="ad-banner-{{ $ad->id }}" style="display: {{ $index === 0 ? 'block' : 'none' }}; position: relative; border-radius: 16px; overflow: hidden; background: linear-gradient(135deg, rgba(30, 41, 59, 0.9), rgba(15, 23, 42, 0.95)); border: 1px solid rgba(56, 189, 248, 0.35); box-shadow: 0 6px 20px rgba(0,0,0,0.3);">
        
        <button onclick="document.getElementById('ad-banner-{{ $ad->id }}').style.display='none'" style="position: absolute; top: 12px; right: 12px; background: rgba(0,0,0,0.65); border: 1px solid rgba(255,255,255,0.25); color: #fff; width: 28px; height: 28px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; z-index: 10; backdrop-filter: blur(4px);" title="Dismiss">
            ✕
        </button>

        @if($ad->image_path)
            <div style="width: 100%; max-height: 380px; overflow: hidden; background: rgba(0,0,0,0.25); display: flex; align-items: center; justify-content: center;">
                @if($ad->target_url)
                    <a href="{{ $ad->target_url }}" target="_blank" style="display: block; width: 100%; text-align: center;">
                        <img src="{{ asset($ad->image_path) }}" alt="{{ $ad->title }}" style="width: 100%; height: auto; max-height: 380px; object-fit: contain; display: block; margin: 0 auto;">
                    </a>
                @else
                    <img src="{{ asset($ad->image_path) }}" alt="{{ $ad->title }}" style="width: 100%; height: auto; max-height: 380px; object-fit: contain; display: block; margin: 0 auto;">
                @endif
            </div>
        @endif

        @if($ad->title || $ad->subtitle || $ad->target_url)
        <div style="background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(12px); padding: 12px 18px; border-top: 1px solid rgba(255,255,255,0.08); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; font-size: 0.65rem; font-weight: 800; padding: 3px 8px; border-radius: 6px; text-transform: uppercase;">
                    <i class="fas fa-bullhorn" style="font-size: 0.6rem;"></i> PROMO
                </span>
                <div>
                    <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #fff;">{{ $ad->title }}</h4>
                    @if($ad->subtitle)
                        <div style="color: var(--text-secondary); font-size: 0.82rem; margin-top: 2px;">{{ $ad->subtitle }}</div>
                    @endif
                </div>
            </div>

            @if($ad->target_url)
                <a href="{{ $ad->target_url }}" target="_blank" class="btn primary" style="padding: 7px 16px; font-size: 0.82rem; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 14px rgba(56, 189, 248, 0.4);">
                    View Offer <i class="fas fa-arrow-right" style="font-size: 0.72rem;"></i>
                </a>
            @endif
        </div>
        @endif
    </div>
    @endforeach
</div>
@endif

<!-- Key Metrics Grid -->
<div class="kpi-grid">
    
    <!-- KPI 1: Account Status -->
    <div class="kpi-card">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
            <span style="color:var(--text-secondary); font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em;">Account Status</span>
            <div class="kpi-icon-wrap" style="background:rgba(16, 185, 129, 0.12); color:var(--success);">
                <i class="fas fa-signal"></i>
            </div>
        </div>
        <div style="font-size:1.55rem; font-weight:800; color:var(--text-primary); margin-bottom:4px;">
            @if(strtolower($subscriber->status) === 'active')
                <span style="color:var(--success);"><i class="fas fa-check-circle" style="font-size:1.1rem; margin-right:4px;"></i> Active</span>
            @else
                <span style="color:var(--danger);"><i class="fas fa-exclamation-circle" style="font-size:1.1rem; margin-right:4px;"></i> {{ ucfirst($subscriber->status) }}</span>
            @endif
        </div>
        <div style="color:var(--text-secondary); font-size:0.82rem;">
            Connection: <strong style="color:{{ $isOnline ? 'var(--success)' : 'var(--danger)' }};">{{ $isOnline ? 'Online (Active)' : 'Disconnected' }}</strong>
        </div>
    </div>

    <!-- KPI 2: Internet Plan & Speed Profile -->
    <div class="kpi-card">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
            <span style="color:var(--text-secondary); font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em;">Speed & Plan</span>
            <div class="kpi-icon-wrap" style="background:rgba(56, 189, 248, 0.12); color:var(--accent-blue);">
                <i class="fas fa-tachometer-alt"></i>
            </div>
        </div>
        <div style="font-size:1.35rem; font-weight:800; color:var(--text-primary); margin-bottom:6px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $planName }}">
            {{ $planName }}
        </div>
        <div style="display:flex; gap:12px; font-size:0.82rem;">
            @if($dlSpeed > 0)
                <span style="color:var(--success); font-weight:700;"><i class="fas fa-arrow-down"></i> {{ $dlSpeed }} Mbps</span>
                <span style="color:var(--accent-blue); font-weight:700;"><i class="fas fa-arrow-up"></i> {{ $ulSpeed }} Mbps</span>
            @else
                <span style="color:var(--text-secondary);">Unlimited Speed Profile</span>
            @endif
        </div>
    </div>

    <!-- KPI 3: Data Usage This Month -->
    <div class="kpi-card">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
            <span style="color:var(--text-secondary); font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em;">Data Usage (This Month)</span>
            <div class="kpi-icon-wrap" style="background:rgba(129, 140, 248, 0.12); color:var(--accent-purple);">
                <i class="fas fa-chart-pie"></i>
            </div>
        </div>
        <div style="font-size:1.55rem; font-weight:800; color:var(--text-primary); margin-bottom:4px;">
            {{ formatBytes($totalUsageBytes) }}
        </div>
        @php
            $usagePercent = 0;
            if ($dataCapGb > 0) {
                $capBytes = $dataCapGb * 1024 * 1024 * 1024;
                $usagePercent = min(100, round(($totalUsageBytes / $capBytes) * 100));
            }
        @endphp
        @if($dataCapGb > 0)
            <div class="progress-bar-bg">
                <div class="progress-bar-fill" style="width: {{ $usagePercent }}%; background: linear-gradient(90deg, var(--accent-blue), var(--accent-purple));"></div>
            </div>
            <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:4px; display:flex; justify-content:space-between;">
                <span>{{ $usagePercent }}% of {{ $dataCapGb }} GB used</span>
                <span>{{ formatBytes(max(0, ($dataCapGb * 1024 * 1024 * 1024) - $totalUsageBytes)) }} left</span>
            </div>
        @else
            <div style="color:var(--success); font-size:0.82rem; font-weight:600;">
                <i class="fas fa-infinity" style="margin-right:4px;"></i> Unlimited High-Speed FUP
            </div>
        @endif
    </div>

    <!-- KPI 4: Next Renewal -->
    <div class="kpi-card" style="border-left:4px solid {{ $isExpired ? 'var(--danger)' : 'var(--warning)' }};">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
            <span style="color:var(--text-secondary); font-size:0.8rem; font-weight:700; text-transform:uppercase; letter-spacing:0.05em;">Next Renewal</span>
            <div class="kpi-icon-wrap" style="background:rgba(245, 158, 11, 0.12); color:var(--warning);">
                <i class="fas fa-calendar-alt"></i>
            </div>
        </div>
        <div style="font-size:1.35rem; font-weight:800; color:{{ $isExpired ? 'var(--danger)' : 'var(--text-primary)' }}; margin-bottom:4px;">
            {{ $formattedExpiry }}
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.82rem;">
            <span style="color:{{ $isExpired ? 'var(--danger)' : 'var(--warning)' }}; font-weight:700;">
                {{ $daysLeftString }}
            </span>
            <span style="color:var(--text-secondary);">Rate: ₹{{ number_format($subscriber->monthly_price, 2) }}</span>
        </div>
    </div>

</div>

<!-- Interactive Mobile App Shortcut Tiles Grid -->
<div class="card" style="margin-bottom:24px; padding:18px;">
    <h3 style="margin:0 0 16px 0; font-size:1.05rem; font-weight:700; border-bottom:1px solid var(--border-color); padding-bottom:10px; display:flex; align-items:center; gap:8px;">
        <i class="fas fa-th-large" style="color:var(--accent-blue);"></i> Mobile App Quick Shortcuts
    </h3>

    <div class="app-actions-grid">
        <a href="{{ route('portal.usage') }}" class="app-action-tile">
            <div class="tile-icon" style="background:rgba(56,189,248,0.12); color:var(--accent-blue);">
                <i class="fas fa-chart-area"></i>
            </div>
            <span style="font-weight:700; font-size:0.85rem;">Usage Graph</span>
        </a>

        <a href="{{ route('portal.plans') }}" class="app-action-tile">
            <div class="tile-icon" style="background:rgba(16,185,129,0.12); color:var(--success);">
                <i class="fas fa-layer-group"></i>
            </div>
            <span style="font-weight:700; font-size:0.85rem;">Browse Plans</span>
        </a>

        <a href="{{ route('portal.wifi') }}" class="app-action-tile">
            <div class="tile-icon" style="background:rgba(129,140,248,0.12); color:var(--accent-purple);">
                <i class="fas fa-wifi"></i>
            </div>
            <span style="font-weight:700; font-size:0.85rem;">Wi-Fi & Router</span>
        </a>

        <a href="{{ route('portal.billing') }}" class="app-action-tile">
            <div class="tile-icon" style="background:rgba(245,158,11,0.12); color:var(--warning);">
                <i class="fas fa-wallet"></i>
            </div>
            <span style="font-weight:700; font-size:0.85rem;">Pay & Bills</span>
        </a>

        <a href="{{ route('portal.support') }}" class="app-action-tile">
            <div class="tile-icon" style="background:rgba(239,68,68,0.12); color:#f87171;">
                <i class="fas fa-headset"></i>
            </div>
            <span style="font-weight:700; font-size:0.85rem;">Support Desk</span>
        </a>

        <a href="https://wa.me/917006706169?text=Hello%2C%20I%20need%20assistance%20with%20my%20Customer%20Portal%20account." target="_blank" class="app-action-tile">
            <div class="tile-icon" style="background:rgba(37,211,102,0.12); color:#25D366;">
                <i class="fab fa-whatsapp"></i>
            </div>
            <span style="font-weight:700; font-size:0.85rem;">WhatsApp Help</span>
        </a>
    </div>
</div>

<!-- Speed Graphs & Live Bandwidth Monitor Section -->
<div class="dash-2col-grid">
    
    <!-- Speed Graphs Tabbed Monitor -->
    <div class="card" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; padding:0; overflow:hidden;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid var(--border-color); background:rgba(0,0,0,0.2);">
            <div>
                <h3 style="margin:0; font-size:1.05rem; font-weight:700; display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-chart-line" style="color:var(--accent-blue);"></i> Speed & Bandwidth Telemetry Graphs
                </h3>
                <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:2px;">Real-time router speed monitoring & historical data consumption</div>
            </div>
            <a href="{{ route('portal.usage') }}" style="color:var(--accent-blue); text-decoration:none; font-size:0.82rem; font-weight:700; white-space:nowrap;">Full Analytics →</a>
        </div>

        <!-- Period Selection Tabs -->
        <div style="display:flex; border-bottom:1px solid rgba(255,255,255,0.08); background:rgba(15,23,42,0.6);">
            <button onclick="switchSpeedGraph('daily')" id="tabSpeed_daily" style="flex:1; background:transparent; color:#fff; border:none; padding:12px; cursor:pointer; font-weight:700; font-size:0.85rem; border-bottom:2px solid var(--accent-blue); transition:0.2s;">
                <i class="fas fa-clock" style="margin-right:4px;"></i> Daily (24h)
            </button>
            <button onclick="switchSpeedGraph('weekly')" id="tabSpeed_weekly" style="flex:1; background:transparent; color:var(--text-secondary); border:none; padding:12px; cursor:pointer; font-weight:700; font-size:0.85rem; border-bottom:2px solid transparent; transition:0.2s;">
                <i class="fas fa-calendar-week" style="margin-right:4px;"></i> Weekly
            </button>
            <button onclick="switchSpeedGraph('monthly')" id="tabSpeed_monthly" style="flex:1; background:transparent; color:var(--text-secondary); border:none; padding:12px; cursor:pointer; font-weight:700; font-size:0.85rem; border-bottom:2px solid transparent; transition:0.2s;">
                <i class="fas fa-calendar-alt" style="margin-right:4px;"></i> Monthly
            </button>
            <button onclick="switchSpeedGraph('yearly')" id="tabSpeed_yearly" style="flex:1; background:transparent; color:var(--text-secondary); border:none; padding:12px; cursor:pointer; font-weight:700; font-size:0.85rem; border-bottom:2px solid transparent; transition:0.2s;">
                <i class="fas fa-chart-bar" style="margin-right:4px;"></i> Yearly
            </button>
        </div>

        <!-- Graph View Container -->
        <div style="padding:20px; text-align:center; min-height:250px; display:flex; flex-direction:column; align-items:center; justify-content:center;">
            <div style="width:100%; height:230px; position:relative;">
                <canvas id="dashSpeedChartCanvas" style="width:100%; height:100%;"></canvas>
                <img id="dashMrtgImg" src="{{ route('portal.usage.graph', 'daily') }}" alt="Speed Graph" style="display:none; width:100%; max-height:220px; border-radius:6px; object-fit:contain;" onerror="this.style.display='none'; document.getElementById('dashSpeedChartCanvas').style.display='block';">
            </div>
        </div>
    </div>

    <!-- Help Desk & Support Ticket Card -->
    <div class="card" style="margin-bottom:0; background:linear-gradient(135deg, rgba(30,41,59,0.9), rgba(15,23,42,0.9)); border:1px solid rgba(129,140,248,0.25); display:flex; flex-direction:column; justify-content:space-between;">
        <div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <h3 style="margin:0; font-size:1.05rem; font-weight:700; display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-headset" style="color:var(--accent-purple);"></i> 24/7 Support Desk
                </h3>
                @if(isset($openTicketsCount) && $openTicketsCount > 0)
                    <span style="background:rgba(245,158,11,0.2); color:var(--warning); padding:2px 8px; border-radius:12px; font-size:0.75rem; font-weight:700;">
                        {{ $openTicketsCount }} Open Ticket{{ $openTicketsCount > 1 ? 's' : '' }}
                    </span>
                @endif
            </div>

            <p style="color:var(--text-secondary); font-size:0.86rem; margin-bottom:16px; line-height:1.5;">
                Need help with internet speed, router settings, or billing? Our NOC support engineers are available round the clock.
            </p>
        </div>

        <div style="display:flex; flex-direction:column; gap:10px;">
            <a href="https://wa.me/917006706169?text=Hello%2C%20I%20need%20assistance%20with%20my%20Customer%20Portal%20account." target="_blank" class="btn" style="width:100%; display:block; text-align:center; background:linear-gradient(135deg, #25D366, #128C7E); color:#fff; border:none; padding:11px; border-radius:10px; font-weight:700; text-decoration:none; box-shadow:0 4px 15px rgba(37,211,102,0.35); font-size:0.88rem;">
                <i class="fab fa-whatsapp" style="font-size:1.1rem; margin-right:6px;"></i> WhatsApp Support
            </a>
            <a href="{{ route('portal.support') }}" class="btn" style="width:100%; display:block; text-align:center; background:linear-gradient(135deg, var(--accent-purple), #6366f1); color:#fff; border:none; padding:11px; border-radius:10px; font-weight:700; text-decoration:none; box-shadow:0 4px 15px rgba(129,140,248,0.3); font-size:0.88rem;">
                <i class="fas fa-ticket-alt" style="margin-right:6px;"></i> Raise Ticket
            </a>
        </div>
    </div>

</div>

<!-- Interactive Speed & Usage Graph Switcher Script -->
<script>
const chartDatasets = @json($chartData ?? []);
let usageChart = null;

function switchSpeedGraph(typeKey) {
    const tabs = ['daily', 'weekly', 'monthly', 'yearly'];
    tabs.forEach(t => {
        const btn = document.getElementById('tabSpeed_' + t);
        if (btn) {
            btn.style.color = 'var(--text-secondary)';
            btn.style.borderBottomColor = 'transparent';
        }
    });

    const activeBtn = document.getElementById('tabSpeed_' + typeKey);
    if (activeBtn) {
        activeBtn.style.color = '#fff';
        activeBtn.style.borderBottomColor = 'var(--accent-blue)';
    }

    const imgEl = document.getElementById('dashMrtgImg');
    if (imgEl) {
        imgEl.src = "{{ url('portal/usage/graph') }}/" + typeKey + "?t=" + new Date().getTime();
    }

    const canvas = document.getElementById('dashSpeedChartCanvas');
    if (canvas && typeof Chart !== 'undefined') {
        const data = chartDatasets[typeKey] || { labels: [], download: [], upload: [] };
        const ctx = canvas.getContext('2d');
        if (usageChart) usageChart.destroy();

        usageChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Download (GB)',
                        data: data.download,
                        backgroundColor: 'rgba(56, 189, 248, 0.65)',
                        borderColor: '#38bdf8',
                        borderWidth: 1.5,
                        borderRadius: 4
                    },
                    {
                        label: 'Upload (GB)',
                        data: data.upload,
                        backgroundColor: 'rgba(52, 211, 153, 0.65)',
                        borderColor: '#34d399',
                        borderWidth: 1.5,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: '#cbd5e1', font: { family: 'Inter', size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: function(context) { return ' ' + context.dataset.label + ': ' + context.parsed.y + ' GB'; }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#94a3b8', font: { family: 'Inter', size: 10 } } },
                    y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8', font: { family: 'Inter', size: 10 }, callback: function(v) { return v + ' GB'; } } }
                }
            }
        });
    }
}

document.addEventListener("DOMContentLoaded", function() {
    switchSpeedGraph('daily');
});
</script>

<!-- Bottom Section: Connection & Network Details + Recent Billing -->
<div class="dash-2col-grid">
    
    <!-- Connection Network Details -->
    <div class="card" style="margin-bottom:0;">
        <h3 style="margin-top:0; margin-bottom:18px; font-size:1.05rem; font-weight:700; border-bottom:1px solid var(--border-color); padding-bottom:12px; display:flex; align-items:center; gap:8px;">
            <i class="fas fa-network-wired" style="color:var(--accent-blue);"></i> Connection & Technical Info
        </h3>
        
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:14px;">
            <div class="detail-box">
                <div style="font-size:0.75rem; color:var(--text-secondary); margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">Connection Type</div>
                <div style="font-weight:700; color:var(--text-primary); font-size:0.92rem;">
                    <i class="fas fa-plug" style="color:var(--accent-purple); margin-right:6px;"></i> {{ $subscriber->connection_type ?? 'PPPoE' }}
                </div>
            </div>

            <div class="detail-box">
                <div style="font-size:0.75rem; color:var(--text-secondary); margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">PPPoE Username</div>
                <div style="font-weight:700; color:var(--accent-blue); font-size:0.92rem; font-family:monospace;">
                    {{ $subscriber->pppoe_username ?? $subscriber->username }}
                </div>
            </div>

            <div class="detail-box">
                <div style="font-size:0.75rem; color:var(--text-secondary); margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">IP Address</div>
                <div style="font-weight:700; color:var(--text-primary); font-size:0.92rem;">
                    <span style="background:rgba(56,189,248,0.12); color:var(--accent-blue); padding:2px 8px; border-radius:4px; font-size:0.85rem; font-family:monospace;">
                        {{ $subscriber->static_ip ?? $subscriber->public_ip ?? 'Dynamic Assigned' }}
                    </span>
                </div>
            </div>

            <div class="detail-box">
                <div style="font-size:0.75rem; color:var(--text-secondary); margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">MAC Address</div>
                <div style="font-weight:700; color:var(--text-primary); font-size:0.92rem; font-family:monospace;">
                    {{ $subscriber->mac_address ?: 'Auto Bound' }}
                </div>
            </div>

            <div class="detail-box">
                <div style="font-size:0.75rem; color:var(--text-secondary); margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">Installation Address</div>
                <div style="font-weight:600; color:var(--text-primary); font-size:0.86rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                    {{ $subscriber->address ?: ($subscriber->area ?: 'N/A') }}
                </div>
            </div>

            <div class="detail-box">
                <div style="font-size:0.75rem; color:var(--text-secondary); margin-bottom:4px; text-transform:uppercase; letter-spacing:0.05em;">Gateway Node</div>
                <div style="font-weight:700; color:var(--text-primary); font-size:0.92rem;">
                    {{ $router->name ?? 'Core ISP Gateway' }}
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Billing History -->
    <div class="card" style="margin-bottom:0;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid var(--border-color); padding-bottom:12px;">
            <h3 style="margin:0; font-size:1.05rem; font-weight:700; display:flex; align-items:center; gap:8px;">
                <i class="fas fa-file-invoice-dollar" style="color:var(--success);"></i> Recent Bills
            </h3>
            <a href="{{ route('portal.billing') }}" style="color:var(--accent-blue); text-decoration:none; font-size:0.82rem; font-weight:700;">View All →</a>
        </div>

        @if(count($recentInvoices) > 0)
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                    <thead>
                        <tr style="color:var(--text-secondary); border-bottom:1px solid rgba(255,255,255,0.08); text-transform:uppercase; font-size:0.72rem; letter-spacing:0.05em;">
                            <th style="padding:8px 4px; text-align:left;">Invoice #</th>
                            <th style="padding:8px 4px; text-align:center;">Status</th>
                            <th style="padding:8px 4px; text-align:right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentInvoices as $invoice)
                        <tr style="border-bottom:1px solid rgba(255,255,255,0.04);">
                            <td style="padding:10px 4px; font-weight:700; font-family:monospace; color:var(--accent-blue);">{{ $invoice->invoice_number }}</td>
                            <td style="padding:10px 4px; text-align:center;">
                                @if(strtolower($invoice->status) === 'paid')
                                    <span style="background:rgba(16,185,129,0.15); color:var(--success); padding:2px 8px; border-radius:12px; font-size:0.75rem; font-weight:700;">
                                        Paid
                                    </span>
                                @else
                                    <span style="background:rgba(239,68,68,0.15); color:var(--danger); padding:2px 8px; border-radius:12px; font-size:0.75rem; font-weight:700;">
                                        Unpaid
                                    </span>
                                @endif
                            </td>
                            <td style="padding:10px 4px; text-align:right; font-weight:800; color:var(--text-primary);">₹{{ number_format($invoice->total_amount, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="text-align:center; padding:25px 10px; color:var(--text-secondary);">
                <i class="fas fa-receipt" style="font-size:2rem; opacity:0.3; margin-bottom:8px; display:block;"></i>
                <p style="margin:0; font-size:0.85rem;">No recent invoices recorded.</p>
            </div>
        @endif
    </div>

</div>

<!-- 7-Day Usage Interactive Chart script -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('past7DaysChart');
    if (ctx) {
        const chartCtx = ctx.getContext('2d');
        const dlGrad = chartCtx.createLinearGradient(0, 0, 0, 220);
        dlGrad.addColorStop(0, 'rgba(56, 189, 248, 0.4)');
        dlGrad.addColorStop(1, 'rgba(56, 189, 248, 0.0)');

        new Chart(chartCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($sparklineLabels) !!},
                datasets: [
                    {
                        label: 'Download (GB)',
                        data: {!! json_encode($sparklineDownload) !!},
                        backgroundColor: 'rgba(56, 189, 248, 0.45)',
                        borderColor: '#38bdf8',
                        borderWidth: 1.5,
                        borderRadius: 4
                    },
                    {
                        label: 'Upload (GB)',
                        data: {!! json_encode($sparklineUpload) !!},
                        backgroundColor: 'rgba(52, 211, 153, 0.45)',
                        borderColor: '#34d399',
                        borderWidth: 1.5,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: '#94a3b8', font: { family: 'Inter', size: 11 } } },
                    tooltip: {
                        callbacks: {
                            label: function(context) { return ' ' + context.dataset.label + ': ' + context.parsed.y + ' GB'; }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8', font: { family: 'Inter', size: 10 } }
                    },
                    y: {
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        ticks: {
                            color: '#94a3b8',
                            font: { family: 'Inter', size: 10 },
                            callback: function(v) { return v + ' GB'; }
                        }
                    }
                }
            }
        });
    }
});
</script>

@endsection

