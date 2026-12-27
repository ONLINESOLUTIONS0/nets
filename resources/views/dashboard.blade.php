@extends('layouts.app')

@section('title', 'Central Command & NOC Telemetry')

@section('content')
<style>
    .noc-card {
        background: var(--card-bg, var(--card-bg));
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
        border-radius: var(--radius-lg, 14px);
        padding: 20px;
        box-shadow: var(--shadow-sm);
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        position: relative;
        overflow: hidden;
    }
    .noc-card:hover {
        transform: translateY(-2px);
        border-color: var(--accent-blue, rgba(255, 255, 255, 0.18));
        box-shadow: var(--shadow-lg, 0 8px 25px rgba(0, 0, 0, 0.35));
    }
    .noc-grid-2-1 {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 20px;
        margin-bottom: 25px;
    }
    .noc-grid-1-1 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 25px;
    }
    @media (max-width: 1024px) {
        .noc-grid-2-1, .noc-grid-1-1 { grid-template-columns: 1fr; }
    }
    .noc-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--card-accent, linear-gradient(90deg, #3b82f6, #60a5fa));
        border-radius: 14px 14px 0 0;
    }
    .stat-label {
        font-size: 0.76rem;
        color: var(--text-secondary, #94a3b8);
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.06em;
    }
    .stat-val {
        font-size: 1.65rem;
        font-weight: 800;
        color: var(--text-primary, #f8fafc);
        margin-top: 5px;
        line-height: 1.2;
    }
    .stat-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 20px;
        margin-top: 8px;
    }
    .badge-success { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
    .badge-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
    .badge-info { background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); }
    .badge-warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
    .badge-purple { background: rgba(168, 85, 247, 0.15); color: #c084fc; border: 1px solid rgba(168, 85, 247, 0.3); }

    .quick-act-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        background: var(--card-bg, rgba(255, 255, 255, 0.05));
        border: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
        border-radius: 8px;
        color: var(--text-primary, #f8fafc);
        font-weight: 600;
        font-size: 0.82rem;
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .quick-act-btn:hover {
        background: rgba(59, 130, 246, 0.16);
        border-color: var(--accent-blue, #3b82f6);
        color: var(--accent-blue, #60a5fa);
    }
    .pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #22c55e;
        box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
        animation: pulse 1.6s infinite;
        display: inline-block;
    }
    @keyframes pulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(34, 197, 94, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
    }
</style>

<!-- Header & Quick Actions Bar -->
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 25px;">
    <div>
        <h2 style="font-size: 1.6rem; font-weight: 800; color: var(--text-primary, #f8fafc); margin: 0; display: flex; align-items: center; gap: 10px;">
            <span class="pulse-dot"></span> Central Command & NOC Telemetry
        </h2>
        <p style="color: var(--text-secondary, #94a3b8); font-size: 0.88rem; margin: 4px 0 0 0;">
            Real-time ISP infrastructure observability, subscriber operations, traffic throughput, and hardware health
        </p>
    </div>

    <!-- Health Gauge Widget & Shortcuts -->
    <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 12px; background: var(--card-bg, var(--card-bg)); padding: 8px 16px; border-radius: 12px; border: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));">
            <div style="text-align: right;">
                <div style="font-size: 0.65rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 700;">NOC Health</div>
                <div id="healthPercent" style="font-size: 1.15rem; font-weight: 800; color: #4ade80;">100%</div>
            </div>
            <div style="width: 36px; height: 36px;"><canvas id="gaugeChart"></canvas></div>
        </div>

        <a href="{{ url('/financial/dashboard') }}" class="quick-act-btn">
            <i class="fas fa-chart-line" style="color: #3b82f6;"></i> Financial Hub
        </a>
        <a href="{{ url('/subscribers') }}" class="quick-act-btn">
            <i class="fas fa-users" style="color: #22c55e;"></i> Subscribers
        </a>
        <a href="{{ url('/tickets') }}" class="quick-act-btn">
            <i class="fas fa-life-ring" style="color: #f59e0b;"></i> Tickets
        </a>
    </div>
</div>

<!-- Primary 8 KPI Cards Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 25px;">
    
    <!-- 1. Active Subscribers -->
    <div class="noc-card" style="--card-accent: linear-gradient(90deg, #22c55e, #4ade80);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Active Subscribers</div>
                <div class="stat-val" style="color: #4ade80;">{{ number_format($totalActiveSubscribers) }}</div>
            </div>
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(34, 197, 94, 0.12); color: #22c55e; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-users"></i>
            </div>
        </div>
        <div class="stat-badge badge-success">
            <i class="fas fa-user-check"></i> {{ $totalSubscribersCount }} Total Base
        </div>
    </div>

    <!-- 2. Monthly Billed Revenue -->
    <div class="noc-card" style="--card-accent: linear-gradient(90deg, #3b82f6, #60a5fa);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Est. Billed Monthly</div>
                <div class="stat-val" style="color: #60a5fa;">₹{{ number_format($monthlyRevenue, 0) }}</div>
            </div>
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(59, 130, 246, 0.12); color: #3b82f6; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-wallet"></i>
            </div>
        </div>
        <div class="stat-badge badge-info">
            <i class="fas fa-coins"></i> ARPU: ₹{{ $totalActiveSubscribers > 0 ? number_format($monthlyRevenue / $totalActiveSubscribers, 0) : 0 }}
        </div>
    </div>

    <!-- 3. Open NOC Tickets -->
    <div class="noc-card" style="--card-accent: linear-gradient(90deg, #f59e0b, #fbbf24);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Open Support Tickets</div>
                <div class="stat-val" style="color: #fbbf24;">{{ number_format($openTickets) }}</div>
            </div>
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(245, 158, 11, 0.12); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-ticket-alt"></i>
            </div>
        </div>
        <div class="stat-badge badge-warning">
            <i class="fas fa-clock"></i> Active NOC SLA
        </div>
    </div>

    <!-- 4. Network Nodes Status -->
    <div class="noc-card" style="--card-accent: linear-gradient(90deg, #a855f7, #c084fc);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Nodes Online</div>
                <div class="stat-val" style="color: #c084fc;">{{ $onlineCount }} <span style="font-size: 0.9rem; color: var(--text-secondary);">/ {{ $totalDevicesCount }}</span></div>
            </div>
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(168, 85, 247, 0.12); color: #a855f7; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-server"></i>
            </div>
        </div>
        <div class="stat-badge {{ $offlineCount == 0 ? 'badge-success' : 'badge-danger' }}">
            <i class="fas fa-wifi"></i> {{ $totalDevicesCount > 0 ? round(($onlineCount / $totalDevicesCount) * 100) : 100 }}% Operational
        </div>
    </div>

    <!-- 5. Unpaid Invoice Debts -->
    <div class="noc-card" style="--card-accent: linear-gradient(90deg, #ef4444, #f87171);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Unpaid Invoices</div>
                <div class="stat-val" style="color: #f87171;">₹{{ number_format($unpaidInvoicesSum, 0) }}</div>
            </div>
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(239, 68, 68, 0.12); color: #ef4444; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>
        <div class="stat-badge badge-danger">
            <i class="fas fa-exclamation-circle"></i> {{ $unpaidInvoicesCount }} Pending Invoices
        </div>
    </div>

    <!-- 6. Today Download Throughput -->
    <div class="noc-card" style="--card-accent: linear-gradient(90deg, #06b6d4, #67e8f9);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Today's Download</div>
                <div class="stat-val" style="color: #67e8f9;">{{ number_format($todayDownload / 1073741824, 2) }} <span style="font-size: 0.9rem;">GB</span></div>
            </div>
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(6, 182, 212, 0.12); color: #06b6d4; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-cloud-download-alt"></i>
            </div>
        </div>
        <div class="stat-badge badge-info">
            <i class="fas fa-arrow-down"></i> Aggregate Download
        </div>
    </div>

    <!-- 7. Today Upload Throughput -->
    <div class="noc-card" style="--card-accent: linear-gradient(90deg, #14b8a6, #2dd4bf);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Today's Upload</div>
                <div class="stat-val" style="color: #2dd4bf;">{{ number_format($todayUpload / 1073741824, 2) }} <span style="font-size: 0.9rem;">GB</span></div>
            </div>
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(20, 184, 166, 0.12); color: #14b8a6; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-cloud-upload-alt"></i>
            </div>
        </div>
        <div class="stat-badge badge-success">
            <i class="fas fa-arrow-up"></i> Aggregate Upload
        </div>
    </div>

    <!-- 8. Hardware & ACS Topology -->
    <div class="noc-card" style="--card-accent: linear-gradient(90deg, #64748b, #cbd5e1);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Core Infrastructure</div>
                <div class="stat-val" style="color: #cbd5e1;">{{ $hardwareMikrotik }} Rtr / {{ $hardwareOlt }} OLT</div>
            </div>
            <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(100, 116, 139, 0.12); color: #94a3b8; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-network-wired"></i>
            </div>
        </div>
        <div class="stat-badge badge-purple">
            <i class="fas fa-microchip"></i> {{ $acsDevicesCount }} TR-069 ACS CPEs
        </div>
    </div>

</div>

<!-- Center Telemetry & Analytics Charts Grid -->
<div class="noc-grid-2-1">
    
    <div style="display: flex; flex-direction: column; gap: 20px;">
        <!-- Real-time Latency Telemetry Chart -->
        <div class="noc-card" style="--card-accent: #3b82f6;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                    <i class="fas fa-bolt" style="color: #3b82f6; margin-right: 8px;"></i> Network Latency Telemetry (Real-time NOC Trend)
                </h3>
                <span class="stat-badge badge-success"><i class="fas fa-signal"></i> Ping Monitor</span>
            </div>
            <div style="height: 240px;"><canvas id="latencyChart"></canvas></div>
        </div>

        <!-- 6-Month Subscriber & Revenue Growth Chart -->
        <div class="noc-card" style="--card-accent: #10b981;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                    <i class="fas fa-chart-line" style="color: #10b981; margin-right: 8px;"></i> Subscriber Growth & Collections Velocity
                </h3>
                <span style="font-size: 0.75rem; color: var(--text-secondary);">Last 6 Months</span>
            </div>
            <div style="height: 240px;"><canvas id="subscriberGrowthChart"></canvas></div>
        </div>
    </div>

    <!-- Side Visualizations & Expiring Feed -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
        <!-- Plan Distribution -->
        <div class="noc-card" style="--card-accent: #8b5cf6;">
            <h3 style="font-size: 1rem; font-weight: 700; color: var(--text-primary); margin-top: 0; margin-bottom: 15px;">
                <i class="fas fa-pie-chart" style="color: #8b5cf6; margin-right: 8px;"></i> Active Plan Distribution
            </h3>
            <div style="height: 190px; display: flex; align-items: center; justify-content: center;">
                <canvas id="planChart"></canvas>
            </div>
        </div>

        <!-- Expiring Soon (3 Days) -->
        <div class="noc-card" style="--card-accent: #f59e0b; flex: 1;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                    <i class="fas fa-clock" style="color: #f59e0b; margin-right: 6px;"></i> Expiring in 3 Days
                </h3>
                <span class="stat-badge badge-warning" style="margin:0;">{{ count($expiringSoon) }} Subs</span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 10px; max-height: 210px; overflow-y: auto;">
                @forelse($expiringSoon as $expSub)
                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(128,128,128,0.08); padding: 10px 12px; border-radius: 8px; border: 1px solid var(--border-color);">
                        <div>
                            <a href="{{ route('subscribers.view', $expSub->id) }}" style="font-weight: 600; font-size: 0.85rem; color: var(--text-primary); text-decoration: none;">
                                {{ $expSub->full_name ?: $expSub->username }}
                            </a>
                            <div style="font-size: 0.72rem; color: var(--text-secondary);">User: {{ $expSub->username }}</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-weight: 700; color: #f59e0b; font-size: 0.85rem;">
                                {{ \Carbon\Carbon::parse($expSub->expiry_date)->format('M d') }}
                            </div>
                            <div style="font-size: 0.68rem; color: var(--text-secondary);">
                                {{ \Carbon\Carbon::parse($expSub->expiry_date)->diffForHumans() }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="text-align: center; color: #4ade80; padding: 25px 10px; font-size: 0.85rem;">
                        <i class="fas fa-check-circle" style="font-size: 1.5rem; display: block; margin-bottom: 5px;"></i>
                        No subscriber accounts expiring in 3 days.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

</div>

<!-- Recent Feeds & NOC Alert Stream -->
<div class="noc-grid-1-1">
    
    <!-- Business Activity Stream -->
    <div class="noc-card" style="--card-accent: #22c55e;">
        <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin-top: 0; margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
            <i class="fas fa-briefcase" style="color: #22c55e; margin-right: 8px;"></i> Business & Collections Feed
        </h3>

        <div style="overflow-y: auto; max-height: 240px; display: flex; flex-direction: column; gap: 10px;">
            @foreach($recentPayments as $payment)
                <div style="background: rgba(128,128,128,0.08); padding: 10px 14px; border-radius: 8px; border-left: 3px solid #22c55e;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
                        <span style="font-weight: 700; color: #4ade80; font-size: 0.85rem;">[Payment] ₹{{ number_format($payment->amount, 2) }}</span>
                        <span style="color: var(--text-secondary); font-size: 0.72rem;">{{ $payment->created_at->diffForHumans() }}</span>
                    </div>
                    <div style="color: var(--text-primary); font-size: 0.82rem;">
                        <strong>{{ $payment->subscriber->full_name ?? $payment->subscriber->username ?? 'Subscriber' }}</strong> via {{ ucfirst($payment->payment_method ?? 'Cash') }}
                    </div>
                </div>
            @endforeach

            @foreach($recentSubscribers as $sub)
                <div style="background: rgba(128,128,128,0.08); padding: 10px 14px; border-radius: 8px; border-left: 3px solid #3b82f6;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
                        <span style="font-weight: 700; color: #60a5fa; font-size: 0.85rem;">[New Subscriber]</span>
                        <span style="color: var(--text-secondary); font-size: 0.72rem;">{{ $sub->created_at->diffForHumans() }}</span>
                    </div>
                    <div style="color: var(--text-primary); font-size: 0.82rem;">
                        <strong>{{ $sub->full_name ?: $sub->username }}</strong> joined the network on {{ $sub->plan_name ?: 'Standard Plan' }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- NOC Live Alert Stream -->
    <div class="noc-card" style="--card-accent: #0ea5e9;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
            <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                <i class="fas fa-satellite-dish" style="color: #0ea5e9; margin-right: 8px;"></i> NOC Live Alerts Stream
            </h3>
            <span class="stat-badge badge-success" style="margin:0;"><span class="pulse-dot"></span> LIVE</span>
        </div>

        <div id="liveFeed" style="overflow-y: auto; max-height: 240px; display: flex; flex-direction: column; gap: 10px;">
            <!-- Auto-populated via JS -->
        </div>
    </div>

</div>

<!-- Field Force, Online Leads & Optical Alert Center -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 25px;">
    <!-- Pending Online Leads -->
    <div class="noc-card" style="--card-accent: #06b6d4;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h3 style="font-size: 1rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                <i class="fas fa-bolt" style="color: #06b6d4; margin-right: 7px;"></i> Pending Area Leads ({{ $pendingLeadsCount ?? 0 }})
            </h3>
            <a href="{{ url('/leads') }}" style="color: #38bdf8; font-size: 0.78rem; font-weight: 700; text-decoration: none;">Open Leads &rarr;</a>
        </div>
        @forelse(($recentPendingLeads ?? collect()) as $lead)
            <div style="background: rgba(128,128,128,0.08); padding: 9px 12px; border-radius: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                <div style="min-width: 0;">
                    <div style="font-weight: 700; font-size: 0.85rem; color: var(--text-primary);">{{ $lead->full_name }}</div>
                    <div style="font-size: 0.74rem; color: var(--text-secondary);">{{ $lead->zone?->name ?: ($lead->area_text ?: 'Unassigned Zone') }} &bull; {{ $lead->phone }}</div>
                </div>
                <span class="stat-badge badge-info" style="margin:0;">{{ strtoupper($lead->status) }}</span>
            </div>
        @empty
            <div style="color: var(--text-secondary); font-size: 0.82rem; padding: 12px 0;">All online connection bookings assigned &amp; handled.</div>
        @endforelse
    </div>

    <!-- On-Duty HRMS Field Staff -->
    <div class="noc-card" style="--card-accent: #10b981;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h3 style="font-size: 1rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                <i class="fas fa-user-check" style="color: #10b981; margin-right: 7px;"></i> Active Staff On-Duty ({{ $onDutyStaffCount ?? 0 }})
            </h3>
            <a href="{{ route('hrms.index', ['tab' => 'tracking']) }}" style="color: #34d399; font-size: 0.78rem; font-weight: 700; text-decoration: none;">Live Map &rarr;</a>
        </div>
        @forelse(($onDutyStaff ?? collect()) as $att)
            <div style="background: rgba(128,128,128,0.08); padding: 9px 12px; border-radius: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                <div style="min-width: 0;">
                    <div style="font-weight: 700; font-size: 0.85rem; color: var(--text-primary);">{{ $att->user?->full_name ?: ($att->user?->username ?? 'Staff') }}</div>
                    <div style="font-size: 0.74rem; color: var(--text-secondary);">In: {{ $att->check_in_at?->format('h:i A') ?? 'Active' }}</div>
                </div>
                <span class="stat-badge badge-success" style="margin:0;"><span class="pulse-dot"></span> ON DUTY</span>
            </div>
        @empty
            <div style="color: var(--text-secondary); font-size: 0.82rem; padding: 12px 0;">No active field check-ins recorded yet today.</div>
        @endforelse
    </div>

    <!-- Critical Optical / ONT LOS Alerts -->
    <div class="noc-card" style="--card-accent: #f43f5e;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h3 style="font-size: 1rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                <i class="fas fa-exclamation-circle" style="color: #f43f5e; margin-right: 7px;"></i> Fiber Optical / LOS Alerts ({{ $criticalOpticalCount ?? 0 }})
            </h3>
            <a href="{{ route('olts.diagnostics') }}" style="color: #fb7185; font-size: 0.78rem; font-weight: 700; text-decoration: none;">Diagnostics &rarr;</a>
        </div>
        @forelse(($criticalOpticalOnus ?? collect()) as $onu)
            <div style="background: rgba(244,63,94,0.08); border-left: 3px solid #f43f5e; padding: 9px 12px; border-radius: 8px; margin-bottom: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <strong style="font-size: 0.84rem; color: var(--text-primary);">{{ $onu->subscriber?->full_name ?: $onu->serial_number }}</strong>
                    <span class="stat-badge badge-danger" style="margin:0;">{{ strtoupper($onu->oper_status ?: $onu->status ?: 'LOS') }}</span>
                </div>
                <div style="font-size: 0.73rem; color: var(--text-secondary); margin-top: 2px;">{{ $onu->olt?->name ?? 'OLT' }} &bull; Port {{ $onu->pon_port }} &bull; RX: {{ $onu->rx_power ?? 'N/A' }}</div>
            </div>
        @empty
            <div style="color: #4ade80; font-size: 0.82rem; padding: 12px 0;">All optical ONUs reporting healthy signal levels.</div>
        @endforelse
    </div>
</div>

<!-- Active Outages & Incident Command -->
<div class="noc-card" style="--card-accent: #ef4444; padding: 0;">
    <div style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: rgba(239, 68, 68, 0.05);">
        <h3 style="font-size: 1.1rem; margin: 0; color: #f87171; font-weight: 700; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-exclamation-triangle"></i> Incident Command (Network Outages & Alerts)
        </h3>
        <button class="quick-act-btn" onclick="location.reload()" style="cursor: pointer; background: rgba(239, 68, 68, 0.15); border-color: rgba(239, 68, 68, 0.4); color: #f87171;">
            <i class="fas fa-sync-alt"></i> Refresh NOC
        </button>
    </div>
    <div style="overflow-x: auto;">
        <table id="outageTable" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: rgba(128,128,128,0.08);">
                    <th style="padding: 12px 20px; text-align: left; color: var(--text-secondary); font-size: 0.75rem; text-transform: uppercase;">Device Name</th>
                    <th style="padding: 12px 20px; text-align: left; color: var(--text-secondary); font-size: 0.75rem; text-transform: uppercase;">IP Address</th>
                    <th style="padding: 12px 20px; text-align: left; color: var(--text-secondary); font-size: 0.75rem; text-transform: uppercase;">Location</th>
                    <th style="padding: 12px 20px; text-align: left; color: var(--text-secondary); font-size: 0.75rem; text-transform: uppercase;">Downtime Duration</th>
                    <th style="padding: 12px 20px; text-align: left; color: var(--text-secondary); font-size: 0.75rem; text-transform: uppercase;">Status</th>
                </tr>
            </thead>
            <tbody>
                <!-- Populated via JS -->
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const initialAnalytics = @json($analyticsData);
    const initialOutages = @json($outagesData);
    const themeStyles = getComputedStyle(document.documentElement);
    const chartText = themeStyles.getPropertyValue('--text-secondary').trim() || '#94a3b8';
    const chartGrid = themeStyles.getPropertyValue('--border-color').trim() || 'rgba(128,128,128,0.12)';
    const chartAccent = themeStyles.getPropertyValue('--accent-blue').trim() || '#3b82f6';
    const chartCardBg = themeStyles.getPropertyValue('--card-bg').trim() || '#0f172a';

    // 1. Latency Line Chart
    const ctxLat = document.getElementById('latencyChart');
    if (ctxLat) {
        const ctx = ctxLat.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 240);
        gradient.addColorStop(0, 'rgba(59, 130, 246, 0.35)');
        gradient.addColorStop(1, 'rgba(59, 130, 246, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: initialAnalytics.latency.map(i => i.time_label),
                datasets: [{
                    label: 'Latency (ms)',
                    data: initialAnalytics.latency.map(i => i.avg_latency),
                    borderColor: chartAccent,
                    borderWidth: 2.5,
                    pointRadius: 3,
                    pointBackgroundColor: chartAccent,
                    tension: 0.35,
                    fill: true,
                    backgroundColor: gradient
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) { return ' Latency: ' + context.parsed.y + ' ms'; }
                        }
                    }
                },
                scales: { 
                    y: {
                        grid: { color: chartGrid },
                        ticks: { color: chartText, font: { family: 'Inter', size: 11 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: chartText, font: { family: 'Inter', size: 11 } }
                    }
                }
            }
        });
    }

    // 2. Subscriber Growth Chart
    const ctxSub = document.getElementById('subscriberGrowthChart');
    if (ctxSub) {
        new Chart(ctxSub, {
            type: 'bar',
            data: {
                labels: {!! json_encode($trendMonths) !!},
                datasets: [
                    {
                        label: 'Total Active Base',
                        data: {!! json_encode($trendSubscribers) !!},
                        backgroundColor: 'rgba(34, 197, 94, 0.4)',
                        borderColor: '#22c55e',
                        borderWidth: 1.5,
                        borderRadius: 4,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Collections (₹)',
                        data: {!! json_encode($trendRevenue) !!},
                        type: 'line',
                        borderColor: chartAccent,
                        backgroundColor: 'rgba(96, 165, 250, 0.1)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        tension: 0.3,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: chartText, font: { family: 'Inter', size: 11 } } }
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        grid: { color: chartGrid },
                        ticks: { color: chartText }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: {
                            color: chartAccent,
                            callback: function(val) { return '₹' + val.toLocaleString('en-IN'); }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: chartText }
                    }
                }
            }
        });
    }

    // 3. Global Health Gauge
    const ctxGauge = document.getElementById('gaugeChart');
    if (ctxGauge) {
        new Chart(ctxGauge, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [initialAnalytics.uptime_index, 100 - initialAnalytics.uptime_index],
                    backgroundColor: ['#22c55e', 'rgba(128,128,128,0.18)'],
                    borderWidth: 0,
                    circumference: 180,
                    rotation: 270,
                    cutout: '78%'
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    // 4. Plan Distribution Chart
    const ctxPlan = document.getElementById('planChart');
    const planData = @json($planDistribution);
    if (ctxPlan && planData && planData.length > 0) {
        new Chart(ctxPlan, {
            type: 'doughnut',
            data: {
                labels: planData.map(p => p.plan_name),
                datasets: [{
                    data: planData.map(p => p.count),
                    backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
                    borderWidth: 2,
                    borderColor: chartCardBg
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { color: chartText, font: { family: 'Inter', size: 10 } } }
                },
                cutout: '65%'
            }
        });
    }

    // 5. Render Outages Table & Live Feed
    renderOutages(initialOutages);
    renderNOCFeed(initialAnalytics);
});

function renderNOCFeed(data) {
    document.getElementById('healthPercent').innerText = (data.uptime_index || 100) + '%';

    const feedContainer = document.getElementById('liveFeed');
    feedContainer.innerHTML = '';

    const events = (data.events && data.events.length > 0) ? data.events : [
        { status: 'Online', name: 'Core Gateway Router 01' },
        { status: 'Online', name: 'OLT-ZTE-Central-01' },
        { status: 'Online', name: 'TR069 ACS Server Node' }
    ];

    events.forEach(event => {
        const item = document.createElement('div');
        item.style.background = 'rgba(128,128,128,0.08)';
        item.style.padding = '10px 14px';
        item.style.borderRadius = '8px';
        item.style.borderLeft = `3px solid ${event.status === 'Online' ? '#22c55e' : '#ef4444'}`;
        item.innerHTML = `
            <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
                <span style="font-weight: 700; color: ${event.status === 'Online' ? '#4ade80' : '#f87171'}; font-size: 0.82rem;">[${event.status}]</span>
                <span style="color: var(--text-secondary); font-size: 0.7rem;">Live Ping</span>
            </div>
            <div style="color: var(--text-primary); font-size: 0.82rem;">${event.name} is running normally</div>
        `;
        feedContainer.appendChild(item);
    });
}

function renderOutages(devices) {
    const outages = (devices || []).filter(d => d.status === 'Offline').slice(0, 5);
    const tbody = document.querySelector('#outageTable tbody');
    
    if (outages.length > 0) {
        tbody.innerHTML = outages.map(dev => `
            <tr style="border-bottom: 1px solid var(--border-color);">
                <td style="padding: 12px 20px; font-weight: 600; color: var(--text-primary);">${dev.name}</td>
                <td style="padding: 12px 20px; color: var(--accent-blue, #60a5fa); font-family: monospace;">${dev.ip_address}</td>
                <td style="padding: 12px 20px; color: var(--text-secondary);">${dev.location || 'Central NOC'}</td>
                <td style="padding: 12px 20px; color: #f87171; font-weight: 600;">${dev.last_downtime ? dev.last_downtime : 'Detected Just Now'}</td>
                <td style="padding: 12px 20px;">
                    <span class="stat-badge badge-danger" style="margin:0;">
                        <i class="fas fa-exclamation-triangle"></i> Critical Offline
                    </span>
                </td>
            </tr>
        `).join('');
    } else {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" style="text-align: center; padding: 40px 0;">
                    <div style="font-size: 2.2rem; color: #4ade80; margin-bottom: 8px;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div style="font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">All Core Network Nodes Operational</div>
                    <div style="color: var(--text-secondary); font-size: 0.85rem;">Zero critical network outages detected across infrastructure.</div>
                </td>
            </tr>
        `;
    }
}
</script>
@endsection

