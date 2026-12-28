@extends('layouts.app')
@section('title', 'AGR / ARG Financial Reports')

@section('content')
<div class="content-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <div>
        <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);"><i class="fas fa-calculator" style="color: var(--accent-blue); margin-right: 8px;"></i> AGR / ARG Financial Report</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Adjusted Gross Revenue (AGR), Telecom DoT License Fee (8%), and ARPU Growth Telemetry</p>
    </div>
    <div>
        <a href="{{ url('/financial/agr?start_date='.$startDate.'&end_date='.$endDate.'&export=csv') }}" class="btn" style="padding: 10px 18px; background: rgba(16, 185, 129, 0.14); color: var(--accent-green); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">
            <i class="fas fa-file-csv"></i> Export CSV Report
        </a>
    </div>
</div>

<!-- Date Range Filter -->
<div class="glass-card" style="padding: 20px; margin-bottom: 25px;">
    <form method="GET" action="{{ url('/financial/agr') }}" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="padding: 9px 20px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;"><i class="fas fa-filter"></i> Apply Filter</button>
        </div>
    </form>
</div>

<!-- Summary Cards -->
<div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px; margin-bottom: 25px;">
    <div class="stat-card glass-card" style="padding: 20px;">
        <div style="font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 700;">Gross Revenue</div>
        <div style="font-size: 1.5rem; font-weight: 700; color: var(--accent-blue); margin-top: 8px;">₹{{ number_format($grossRevenue, 2) }}</div>
        <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Taxes: ₹{{ number_format($taxAmount, 2) }}</div>
    </div>
    
    <div class="stat-card glass-card" style="padding: 20px;">
        <div style="font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 700;">Allowable Deductions</div>
        <div style="font-size: 1.5rem; font-weight: 700; color: #f59e0b; margin-top: 8px;">- ₹{{ number_format($totalDeductions, 2) }}</div>
        <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Bandwidth & Interconnect</div>
    </div>

    <div class="stat-card glass-card" style="padding: 20px; border: 1px solid rgba(56, 189, 248, 0.3);">
        <div style="font-size: 0.75rem; color: var(--text-primary); text-transform: uppercase; font-weight: 700;">Adjusted Gross (AGR)</div>
        <div style="font-size: 1.6rem; font-weight: 800; color: var(--accent-green); margin-top: 8px;">₹{{ number_format($agr, 2) }}</div>
        <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Net Taxable Revenue</div>
    </div>

    <div class="stat-card glass-card" style="padding: 20px; border: 1px solid rgba(239, 68, 68, 0.3);">
        <div style="font-size: 0.75rem; color: #ef4444; text-transform: uppercase; font-weight: 700;">DoT License Fee (8%)</div>
        <div style="font-size: 1.5rem; font-weight: 800; color: var(--accent-red); margin-top: 8px;">₹{{ number_format($licenseFeePayable, 2) }}</div>
        <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Regulatory Obligation</div>
    </div>

    <div class="stat-card glass-card" style="padding: 20px;">
        <div style="font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 700;">ARPU (Avg / User)</div>
        <div style="font-size: 1.5rem; font-weight: 700; color: #a855f7; margin-top: 8px;">₹{{ number_format($arpu, 2) }}</div>
        <div style="font-size: 0.7rem; color: var(--text-muted); margin-top: 4px;">Active Users: {{ number_format($activeSubscribersCount) }}</div>
    </div>
</div>

<!-- Monthly AGR / ARG Breakdown Table -->
<div class="glass-card" style="padding: 0; margin-bottom: 25px; overflow: hidden;">
    <div style="padding: 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="font-size: 1.1rem; margin: 0; color: var(--text-primary);"><i class="fas fa-calendar-alt" style="color: var(--accent-blue); margin-right: 8px;"></i> Monthly AGR & License Fee Schedule</h3>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid var(--border); background: var(--surface-subtle);">
                    <th style="padding: 14px 20px; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">Month</th>
                    <th style="padding: 14px 20px; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">Gross Revenue</th>
                    <th style="padding: 14px 20px; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">GST / Taxes</th>
                    <th style="padding: 14px 20px; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">Bandwidth Deductions</th>
                    <th style="padding: 14px 20px; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">Adjusted Gross (AGR)</th>
                    <th style="padding: 14px 20px; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">License Fee (8%)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($monthlyBreakdown as $row)
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 14px 20px; font-weight: 600; color: var(--text-primary);">{{ $row->month }}</td>
                    <td style="padding: 14px 20px; color: var(--accent-blue);">₹{{ number_format($row->gross, 2) }}</td>
                    <td style="padding: 14px 20px; color: var(--text-muted);">₹{{ number_format($row->tax, 2) }}</td>
                    <td style="padding: 14px 20px; color: #f59e0b;">₹{{ number_format($row->deductions, 2) }}</td>
                    <td style="padding: 14px 20px; font-weight: 700; color: var(--accent-green);">₹{{ number_format($row->agr, 2) }}</td>
                    <td style="padding: 14px 20px; font-weight: 700; color: var(--accent-red);">₹{{ number_format($row->license_fee, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">No revenue data found for selected date range.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Deductions Breakdown -->
<div class="glass-card" style="padding: 20px;">
    <h3 style="font-size: 1rem; margin-bottom: 15px; color: var(--text-primary);"><i class="fas fa-list" style="color: #f59e0b; margin-right: 8px;"></i> Allowable Deductions Log (Bandwidth / Transit Expenses)</h3>
    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border); color: var(--text-muted);">
                <th style="padding: 10px;">Date</th>
                <th style="padding: 10px;">Title / Category</th>
                <th style="padding: 10px;">Vendor</th>
                <th style="padding: 10px; text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($bandwidthExpenses as $exp)
            <tr style="border-bottom: 1px solid var(--border-color);">
                <td style="padding: 10px; color: var(--text-primary);">{{ $exp->date }}</td>
                <td style="padding: 10px; color: var(--text-secondary);">{{ $exp->notes ?? 'Bandwidth Expense' }} <span style="font-size: 0.75rem; color: var(--text-muted);">({{ $exp->category ? $exp->category->name : 'General' }})</span></td>
                <td style="padding: 10px; color: var(--accent-blue);">{{ $exp->vendor ? $exp->vendor->name : 'N/A' }}</td>
                <td style="padding: 10px; text-align: right; font-weight: 600; color: #f59e0b;">₹{{ number_format($exp->total_amount, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" style="text-align: center; padding: 20px; color: var(--text-muted);">No allowable bandwidth expenses recorded in this period.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
