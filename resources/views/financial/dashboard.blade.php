@extends('layouts.app')
@section('title', 'Financial & Revenue Command Center')

@section('content')
<style>
    .fin-card {
        background: var(--card-bg, #141b28);
        border: 1px solid var(--border-color, #273349);
        border-radius: var(--radius-lg, 10px);
        padding: 10px 12px;
        box-shadow: var(--shadow-sm);
        transition: border-color 0.14s ease, box-shadow 0.14s ease;
        position: relative;
        overflow: hidden;
    }
    .fin-card:hover {
        border-color: var(--accent-blue, #3b82f6);
        box-shadow: var(--shadow-md);
    }
    .fin-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 2px;
        background: var(--card-accent, linear-gradient(90deg, #3b82f6, #60a5fa));
        border-radius: 10px 10px 0 0;
    }
    .stat-label {
        font-size: 0.66rem;
        color: var(--text-secondary);
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.04em;
    }
    .stat-val {
        font-size: 1.25rem;
        font-weight: 800;
        color: var(--text-primary);
        margin-top: 2px;
        line-height: 1.1;
    }
    .stat-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.66rem;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 20px;
        margin-top: 5px;
    }
    .badge-success { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
    .badge-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
    .badge-info { background: rgba(56, 189, 248, 0.15); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.3); }
    .badge-warning { background: rgba(245, 158, 11, 0.15); color: var(--accent-amber); border: 1px solid rgba(245, 158, 11, 0.3); }
    .badge-purple { background: rgba(168, 85, 247, 0.15); color: var(--accent-purple); border: 1px solid rgba(168, 85, 247, 0.3); }
    
    .quick-act-btn {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        background: rgba(128, 128, 128, 0.06);
        border: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
        border-radius: 10px;
        color: var(--text-primary);
        font-weight: 600;
        font-size: 0.85rem;
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .quick-act-btn:hover {
        background: rgba(59, 130, 246, 0.15);
        border-color: var(--accent-blue, rgba(59, 130, 246, 0.4));
        color: var(--accent-blue, #60a5fa);
        transform: translateX(3px);
    }
    .fin-table {
        width: 100%;
        border-collapse: collapse;
    }
    .fin-table th {
        text-align: left;
        padding: 6px 8px;
        font-size: 0.7rem;
        text-transform: uppercase;
        color: var(--text-secondary);
        border-bottom: 1px solid var(--border-color, rgba(255, 255, 255, 0.08));
        font-weight: 700;
        letter-spacing: 0.04em;
    }
    .fin-table td {
        padding: 5px 8px;
        font-size: 0.8rem;
        border-bottom: 1px solid var(--border-color, rgba(255, 255, 255, 0.04));
        color: var(--text-primary);
    }
    .fin-table tr:last-child td {
        border-bottom: none;
    }
    .fin-table tr:hover td {
        background: rgba(128, 128, 128, 0.06);
    }
    .filter-btn {
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 0.82rem;
        font-weight: 600;
        background: var(--card-bg, rgba(255, 255, 255, 0.05));
        border: 1px solid var(--border-color, rgba(255, 255, 255, 0.1));
        color: var(--text-secondary);
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .filter-btn:hover, .filter-btn.active {
        background: rgba(59, 130, 246, 0.2);
        border-color: var(--accent-blue, #3b82f6);
        color: var(--accent-blue, #60a5fa);
    }
</style>

<!-- Header & Filter Bar -->
<div class="header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
    <div>
        <h2 style="font-size: 1.25rem; font-weight: 800; color: var(--text-primary); margin: 0; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-chart-line" style="color: #3b82f6;"></i> Financial & Revenue Command Center
        </h2>
        <p style="color: var(--text-secondary); font-size: 0.78rem; margin: 2px 0 0 0;">
            Real-time ISP revenue analytics, collections, operating expenses, and tax compliance overview
        </p>
    </div>

    <!-- Date Range Filter Actions -->
    <div style="display: flex; align-items: center; gap: 5px; flex-wrap: wrap;">
        <a href="{{ route('financial.dashboard', ['filter' => 'today']) }}" class="filter-btn {{ $filter === 'today' ? 'active' : '' }}">Today</a>
        <a href="{{ route('financial.dashboard', ['filter' => 'this_week']) }}" class="filter-btn {{ $filter === 'this_week' ? 'active' : '' }}">This Week</a>
        <a href="{{ route('financial.dashboard', ['filter' => 'this_month']) }}" class="filter-btn {{ $filter === 'this_month' ? 'active' : '' }}">This Month</a>
        <a href="{{ route('financial.dashboard', ['filter' => 'last_month']) }}" class="filter-btn {{ $filter === 'last_month' ? 'active' : '' }}">Last Month</a>
        <a href="{{ route('financial.dashboard', ['filter' => 'this_quarter']) }}" class="filter-btn {{ $filter === 'this_quarter' ? 'active' : '' }}">This Quarter</a>
        <a href="{{ route('financial.dashboard', ['filter' => 'this_year']) }}" class="filter-btn {{ $filter === 'this_year' ? 'active' : '' }}">This Year</a>

        <button type="button" onclick="document.getElementById('customRangeForm').style.display = document.getElementById('customRangeForm').style.display === 'none' ? 'flex' : 'none'" class="filter-btn {{ $filter === 'custom' ? 'active' : '' }}">
            <i class="fas fa-calendar-alt"></i> Custom
        </button>
    </div>
</div>

<!-- Custom Date Selector Form (Toggleable) -->
<form id="customRangeForm" action="{{ route('financial.dashboard') }}" method="GET" style="display: {{ $filter === 'custom' ? 'flex' : 'none' }}; gap: 10px; align-items: center; background: var(--card-bg); padding: 12px 18px; border-radius: 10px; border: 1px solid var(--border-color); margin-bottom: 20px;">
    <input type="hidden" name="filter" value="custom">
    <div style="display: flex; align-items: center; gap: 8px;">
        <span style="font-size: 0.85rem; color: var(--text-secondary);">Start:</span>
        <input type="date" name="start_date" value="{{ $startDateStr }}" style="background: var(--bg-color); border: 1px solid var(--border-color); color: var(--text-primary); padding: 6px 10px; border-radius: 6px; font-size: 0.85rem;">
    </div>
    <div style="display: flex; align-items: center; gap: 8px;">
        <span style="font-size: 0.85rem; color: var(--text-secondary);">End:</span>
        <input type="date" name="end_date" value="{{ $endDateStr }}" style="background: var(--bg-color); border: 1px solid var(--border-color); color: var(--text-primary); padding: 6px 10px; border-radius: 6px; font-size: 0.85rem;">
    </div>
    <button type="submit" style="background: var(--accent-blue, #3b82f6); color: #fff; border: none; padding: 6px 16px; border-radius: 6px; font-weight: 600; font-size: 0.85rem; cursor: pointer;">Apply Filter</button>
</form>

<!-- Primary 6-Card KPI Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 8px; margin-bottom: 10px;">
    
    <!-- 1. Billed Revenue -->
    <div class="fin-card" style="--card-accent: linear-gradient(90deg, #3b82f6, #60a5fa);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Billed Revenue</div>
                <div class="stat-val">₹{{ number_format($periodInvoiced, 2) }}</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(59, 130, 246, 0.12); color: #3b82f6; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>
        <div class="stat-badge badge-info">
            <i class="fas fa-chart-line"></i> Lifetime: ₹{{ number_format($totalLifetimeRevenue, 0) }}
        </div>
    </div>

    <!-- 2. Realized Cash Collected -->
    <div class="fin-card" style="--card-accent: linear-gradient(90deg, #22c55e, #4ade80);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Collections</div>
                <div class="stat-val" style="color: var(--accent-green);">₹{{ number_format($periodPayments, 2) }}</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(34, 197, 94, 0.12); color: #22c55e; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
        </div>
        <div class="stat-badge badge-success">
            <i class="fas fa-check-circle"></i> Eff: {{ $collectionRate }}%
        </div>
    </div>

    <!-- 3. Net Operating Profit -->
    <div class="fin-card" style="--card-accent: linear-gradient(90deg, #10b981, #34d399);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Net Operating Profit</div>
                <div class="stat-val" style="color: {{ $periodNetProfit >= 0 ? '#34d399' : '#f87171' }};">
                    ₹{{ number_format($periodNetProfit, 2) }}
                </div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(16, 185, 129, 0.12); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                <i class="fas fa-coins"></i>
            </div>
        </div>
        <div class="stat-badge {{ $periodProfitMargin >= 0 ? 'badge-success' : 'badge-danger' }}">
            <i class="fas fa-percentage"></i> Margin: {{ $periodProfitMargin }}%
        </div>
    </div>

    <!-- 4. Total Operating Expenses -->
    <div class="fin-card" style="--card-accent: linear-gradient(90deg, #f59e0b, #fbbf24);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Operating Expenses</div>
                <div class="stat-val" style="color: var(--accent-amber);">₹{{ number_format($periodExpenses, 2) }}</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(245, 158, 11, 0.12); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                <i class="fas fa-receipt"></i>
            </div>
        </div>
        <div class="stat-badge badge-warning">
            <i class="fas fa-shopping-cart"></i> Lifetime: ₹{{ number_format($totalLifetimeExpenses, 0) }}
        </div>
    </div>

    <!-- 5. Pending / Overdue Debts -->
    <div class="fin-card" style="--card-accent: linear-gradient(90deg, #ef4444, #f87171);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Pending Payments</div>
                <div class="stat-val" style="color: var(--accent-red);">₹{{ number_format($totalLifetimePending, 2) }}</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(239, 68, 68, 0.12); color: #ef4444; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
        <div class="stat-badge badge-danger">
            <i class="fas fa-user-clock"></i> Overdue Debtors
        </div>
    </div>

    <!-- 6. Total Bank Liquidity -->
    <div class="fin-card" style="--card-accent: linear-gradient(90deg, #8b5cf6, #c084fc);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <div class="stat-label">Liquid Bank Balance</div>
                <div class="stat-val" style="color: var(--accent-purple);">₹{{ number_format($totalBankBalance, 2) }}</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 10px; background: rgba(139, 92, 246, 0.12); color: #8b5cf6; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                <i class="fas fa-university"></i>
            </div>
        </div>
        <div class="stat-badge badge-purple">
            <i class="fas fa-building"></i> {{ $bankAccountsCount }} Accounts Connected
        </div>
    </div>

</div>

<!-- Secondary Insights Ribbon -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px; margin-bottom: 25px;">
    
    <!-- ARPU & Customer Metric Banner -->
    <div class="fin-card" style="--card-accent: #0284c7; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <div class="stat-label">Average Revenue Per User (ARPU)</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: var(--accent-blue); margin-top: 4px;">
                ₹{{ number_format($arpu, 2) }} <span style="font-size: 0.8rem; color: var(--text-secondary); font-weight: 500;">/ active sub/mo</span>
            </div>
            <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 4px;">
                Base: <strong style="color: var(--accent-green);">{{ $activeCustomers }} Active</strong> | <strong style="color: var(--accent-red);">{{ $suspendedCustomers }} Suspended</strong>
            </div>
        </div>
        <div style="font-size: 2.2rem; color: rgba(56, 189, 248, 0.25);">
            <i class="fas fa-users"></i>
        </div>
    </div>

    <!-- GST Compliance Summary -->
    <div class="fin-card" style="--card-accent: #f59e0b; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <div class="stat-label">GST Tax Liability Summary</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: var(--accent-amber); margin-top: 4px;">
                Net GST: ₹{{ number_format($netGstPayable, 2) }}
            </div>
            <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 4px;">
                Output GST: <strong>₹{{ number_format($outputGst, 2) }}</strong> | Input Credit: <strong>₹{{ number_format($inputGst, 2) }}</strong>
            </div>
        </div>
        <div style="font-size: 2.2rem; color: rgba(245, 158, 11, 0.25);">
            <i class="fas fa-landmark"></i>
        </div>
    </div>

    <!-- DoT AGR & License Fee Preview -->
    <div class="fin-card" style="--card-accent: #a855f7; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <div class="stat-label">ISP DoT License Fee (8% AGR)</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: var(--accent-purple); margin-top: 4px;">
                Est. Fee: ₹{{ number_format($dotLicenseFeeEst, 2) }}
            </div>
            <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 4px;">
                Est. AGR Revenue: <strong>₹{{ number_format($agrEst, 2) }}</strong> (Excl. Bandwidth)
            </div>
        </div>
        <div style="font-size: 2.2rem; color: rgba(168, 85, 247, 0.25);">
            <i class="fas fa-shield-alt"></i>
        </div>
    </div>

</div>

<!-- Interactive Charts Section -->
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 25px;">
    
    <!-- Chart 1: 12-Month Financial Performance Trend -->
    <div class="fin-card" style="--card-accent: #3b82f6;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                <i class="fas fa-chart-area" style="color: #3b82f6; margin-right: 8px;"></i> 12-Month Financial Performance Trend
            </h3>
            <div style="font-size: 0.75rem; color: var(--text-secondary);">Invoiced vs Collected vs Expenses</div>
        </div>
        <div style="height: 310px; position: relative;">
            <canvas id="monthlyTrendChart"></canvas>
        </div>
    </div>

    <!-- Chart 2: Payment Method Breakdown -->
    <div class="fin-card" style="--card-accent: #10b981;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                <i class="fas fa-pie-chart" style="color: #10b981; margin-right: 8px;"></i> Payment Methods
            </h3>
        </div>
        <div style="height: 310px; position: relative; display: flex; align-items: center; justify-content: center;">
            @if(count($paymentMethods) > 0)
                <canvas id="paymentMethodsChart"></canvas>
            @else
                <div style="text-align: center; color: var(--text-secondary); font-size: 0.85rem;">
                    <i class="fas fa-info-circle" style="font-size: 1.8rem; margin-bottom: 8px; display: block; opacity: 0.5;"></i>
                    No payments recorded in selected period
                </div>
            @endif
        </div>
    </div>

</div>

<!-- Quick Action Panel & Secondary Analytics Grid -->
<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px; margin-bottom: 25px;">
    
    <!-- Quick Financial Actions -->
    <div class="fin-card" style="--card-accent: #f59e0b;">
        <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin-top: 0; margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
            <i class="fas fa-bolt" style="color: #f59e0b; margin-right: 8px;"></i> Quick Actions & Links
        </h3>
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <a href="{{ route('invoices.index') }}" class="quick-act-btn">
                <i class="fas fa-file-invoice" style="color: #3b82f6;"></i> View & Billed Invoices
            </a>
            <a href="{{ route('expenses.index') }}" class="quick-act-btn">
                <i class="fas fa-receipt" style="color: #f59e0b;"></i> Log Operating Expense
            </a>
            <a href="{{ route('profit-loss.index') }}" class="quick-act-btn">
                <i class="fas fa-chart-pie" style="color: #10b981;"></i> Profit & Loss Statement
            </a>
            <a href="{{ url('/financial/gst') }}" class="quick-act-btn">
                <i class="fas fa-landmark" style="color: #eab308;"></i> GST Filing Report
            </a>
            <a href="{{ route('financial.agr') }}" class="quick-act-btn">
                <i class="fas fa-shield-alt" style="color: #a855f7;"></i> AGR & DoT License Report
            </a>
            <a href="{{ url('/financial/banks') }}" class="quick-act-btn">
                <i class="fas fa-university" style="color: #06b6d4;"></i> Bank Accounts & Liquidity
            </a>
            <a href="{{ url('/financial/outstanding') }}" class="quick-act-btn">
                <i class="fas fa-user-tag" style="color: #ef4444;"></i> Outstanding Debts List
            </a>
        </div>
    </div>

    <!-- Recent Payments Live Feed -->
    <div class="fin-card" style="--card-accent: #22c55e;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                <i class="fas fa-history" style="color: #22c55e; margin-right: 8px;"></i> Recent Collections Live Feed
            </h3>
            <a href="{{ route('invoices.index') }}" style="font-size: 0.8rem; color: #3b82f6; text-decoration: none; font-weight: 600;">View All</a>
        </div>
        <div style="overflow-x: auto;">
            <table class="fin-table">
                <thead>
                    <tr>
                        <th>Receipt #</th>
                        <th>Subscriber</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentPayments as $pay)
                        <tr>
                            <td style="font-weight: 700; color: var(--accent-blue);">{{ $pay->receipt_number ?: ('PAY-' . $pay->id) }}</td>
                            <td>
                                @if($pay->subscriber)
                                    <a href="{{ route('subscribers.view', $pay->subscriber->id) }}" style="color: var(--text-primary); text-decoration: none; font-weight: 600;">
                                        {{ $pay->subscriber->full_name ?: $pay->subscriber->username }}
                                    </a>
                                @else
                                    <span style="color: var(--text-muted);">General</span>
                                @endif
                            </td>
                            <td>
                                <span class="stat-badge badge-info" style="margin:0;">
                                    {{ ucfirst($pay->payment_method ?: 'Cash') }}
                                </span>
                            </td>
                            <td style="font-size: 0.82rem; color: var(--text-secondary);">
                                {{ \Carbon\Carbon::parse($pay->date)->format('M d, Y') }}
                            </td>
                            <td style="font-weight: 800; color: var(--accent-green);">₹{{ number_format($pay->amount, 2) }}</td>
                            <td>
                                @if($pay->invoice_id)
                                    <a href="{{ route('portal.billing.receipt.print', $pay->id) }}" target="_blank" style="color: var(--text-muted); font-size: 0.9rem;" title="Print Receipt">
                                        <i class="fas fa-print"></i>
                                    </a>
                                @else
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-secondary); padding: 25px;">
                                No recent collections recorded
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Bottom Row: Top Debtors & Top Revenue Plans -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
    
    <!-- Top Overdue Debtors -->
    <div class="fin-card" style="--card-accent: #ef4444;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                <i class="fas fa-exclamation-circle" style="color: #ef4444; margin-right: 8px;"></i> High Priority Debtors
            </h3>
            <a href="{{ url('/financial/outstanding') }}" style="font-size: 0.8rem; color: var(--accent-red); text-decoration: none; font-weight: 600;">Full Debtors Report</a>
        </div>
        <div style="overflow-x: auto;">
            <table class="fin-table">
                <thead>
                    <tr>
                        <th>Subscriber</th>
                        <th>Invoices</th>
                        <th>Overdue</th>
                        <th>Amount Due</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topDebtors as $d)
                        <tr>
                            <td>
                                <a href="{{ route('subscribers.view', $d->subscriber->id) }}" style="color: var(--text-primary); font-weight: 600; text-decoration: none;">
                                    {{ $d->subscriber->full_name ?: $d->subscriber->username }}
                                </a>
                                <div style="font-size: 0.75rem; color: var(--text-secondary);">Ph: {{ $d->subscriber->phone ?: 'N/A' }}</div>
                            </td>
                            <td><span class="stat-badge badge-warning" style="margin:0;">{{ $d->invoice_count }} Unpaid</span></td>
                            <td>
                                <span class="stat-badge badge-danger" style="margin:0;">
                                    {{ $d->days_overdue }} days
                                </span>
                            </td>
                            <td style="font-weight: 800; color: var(--accent-red);">₹{{ number_format($d->amount_due, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--accent-green); padding: 25px;">
                                <i class="fas fa-check-circle" style="font-size: 1.5rem; display: block; margin-bottom: 5px;"></i>
                                Outstanding debts are clear!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top Revenue Generating Plans -->
    <div class="fin-card" style="--card-accent: #8b5cf6;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                <i class="fas fa-crown" style="color: var(--accent-amber); margin-right: 8px;"></i> Top Internet Plans by Volume
            </h3>
            <a href="{{ url('/plans') }}" style="font-size: 0.8rem; color: var(--accent-purple); text-decoration: none; font-weight: 600;">Manage Plans</a>
        </div>
        <div style="overflow-x: auto;">
            <table class="fin-table">
                <thead>
                    <tr>
                        <th>Plan Name</th>
                        <th>Subscribers</th>
                        <th>Est. Monthly Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topPlans as $p)
                        <tr>
                            <td style="font-weight: 600; color: var(--text-primary);">
                                <i class="fas fa-wifi" style="color: var(--accent-blue); margin-right: 6px;"></i> {{ $p->plan_name }}
                            </td>
                            <td>
                                <span class="stat-badge badge-info" style="margin:0;">
                                    {{ $p->sub_count }} Active Subs
                                </span>
                            </td>
                            <td style="font-weight: 800; color: var(--accent-purple);">
                                ₹{{ number_format($p->est_revenue, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align: center; color: var(--text-secondary); padding: 25px;">
                                No active plan assignments found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Chart.js Scripts -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const themeStyles = getComputedStyle(document.documentElement);
    const chartText = themeStyles.getPropertyValue('--text-secondary').trim() || '#94a3b8';
    const chartGrid = themeStyles.getPropertyValue('--border-color').trim() || 'rgba(128, 128, 128, 0.12)';
    const chartCardBg = themeStyles.getPropertyValue('--card-bg').trim() || '#0f172a';

    // 1. Monthly Financial Trend Line & Bar Chart
    const trendCtx = document.getElementById('monthlyTrendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($chartMonths) !!},
                datasets: [
                    {
                        label: 'Invoiced Revenue (₹)',
                        data: {!! json_encode($chartInvoiced) !!},
                        backgroundColor: 'rgba(59, 130, 246, 0.45)',
                        borderColor: '#3b82f6',
                        borderWidth: 1.5,
                        borderRadius: 4,
                        order: 2
                    },
                    {
                        label: 'Cash Collections (₹)',
                        data: {!! json_encode($chartCollected) !!},
                        backgroundColor: 'rgba(34, 197, 94, 0.45)',
                        borderColor: '#22c55e',
                        borderWidth: 1.5,
                        borderRadius: 4,
                        order: 3
                    },
                    {
                        label: 'Operating Expenses (₹)',
                        data: {!! json_encode($chartExpenses) !!},
                        backgroundColor: 'rgba(245, 158, 11, 0.45)',
                        borderColor: '#f59e0b',
                        borderWidth: 1.5,
                        borderRadius: 4,
                        order: 4
                    },
                    {
                        label: 'Net Profit Line (₹)',
                        data: {!! json_encode($chartNetProfit) !!},
                        type: 'line',
                        borderColor: '#a855f7',
                        backgroundColor: 'rgba(168, 85, 247, 0.1)',
                        borderWidth: 3,
                        pointBackgroundColor: '#c084fc',
                        pointRadius: 4,
                        tension: 0.35,
                        order: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            color: chartText,
                            font: { family: 'Inter', size: 12 }
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) { label += ': '; }
                                if (context.parsed.y !== null) {
                                    label += '₹' + context.parsed.y.toLocaleString('en-IN');
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: chartGrid },
                        ticks: { color: chartText, font: { family: 'Inter', size: 11 } }
                    },
                    y: {
                        grid: { color: chartGrid },
                        ticks: {
                            color: chartText,
                            font: { family: 'Inter', size: 11 },
                            callback: function(value) { return '₹' + value.toLocaleString('en-IN'); }
                        }
                    }
                }
            }
        });
    }

    // 2. Payment Methods Donut Chart
    const payCtx = document.getElementById('paymentMethodsChart');
    if (payCtx) {
        const pmData = {!! json_encode($paymentMethods) !!};
        const labels = Object.keys(pmData);
        const values = Object.values(pmData);

        new Chart(payCtx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: [
                        '#22c55e', '#3b82f6', '#f59e0b', '#a855f7', '#ec4899', '#06b6d4'
                    ],
                    borderWidth: 2,
                    borderColor: chartCardBg
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: chartText, font: { family: 'Inter', size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.label + ': ₹' + context.parsed.toLocaleString('en-IN');
                            }
                        }
                    }
                },
                cutout: '68%'
            }
        });
    }
});
</script>
@endsection

