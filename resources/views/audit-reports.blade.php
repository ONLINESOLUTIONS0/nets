@extends('layouts.app')
@section('title', 'Audit Reports')

@section('content')
<div class="content-header" style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);">Financial & Audit Reports</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Comprehensive view of GST, AGR, and Revenue</p>
    </div>
</div>

<div class="glass-card" style="padding: 20px; margin-bottom: 25px;">
    <form method="GET" action="{{ url('/audit-reports') }}" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Status</label>
            <select name="status" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px; min-width: 120px;">
                <option value="All" {{ request('status') === 'All' ? 'selected' : '' }}>All Statuses</option>
                <option value="Paid" {{ request('status') === 'Paid' ? 'selected' : '' }}>Paid</option>
                <option value="Unpaid" {{ request('status') === 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
            </select>
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Internet Plan</label>
            <select name="plan_id" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px; min-width: 150px;">
                <option value="All" {{ request('plan_id') === 'All' ? 'selected' : '' }}>All Plans</option>
                @foreach($plans as $plan)
                    <option value="{{ $plan->id }}" {{ request('plan_id') == $plan->id ? 'selected' : '' }}>{{ $plan->plan_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Search Subscriber/Invoice</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search..." class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div style="display: flex; gap: 10px; margin-left: auto;">
            <button type="submit" class="btn btn-primary" style="padding: 9px 20px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;"><i class="fas fa-filter"></i> Apply Filters</button>
            <a href="{{ route('audit-reports.export', request()->all()) }}" class="btn btn-success" style="padding: 9px 20px; background: var(--accent-green); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-file-csv"></i> Export CSV</a>
        </div>
    </form>
</div>

<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 25px;">
    <div class="stat-card glass-card" style="padding: 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 40px; height: 40px; border-radius: 8px; background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="fas fa-chart-line"></i></div>
            <div style="font-size: 1.1rem; font-weight: 600; color: var(--text-primary);">Financial Overview</div>
        </div>
        <div style="margin-top: 15px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <span style="color: var(--text-secondary);">Total Billed (Gross)</span>
                <span style="color: var(--text-primary); font-weight: 600;">₹{{ number_format($totalGross, 2) }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <span style="color: var(--text-secondary);">Total Collected</span>
                <span style="color: var(--accent-green); font-weight: 600;">₹{{ number_format($totalCollected, 2) }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--border-color); padding-top: 8px;">
                <span style="color: var(--text-secondary);">Total Pending</span>
                <span style="color: var(--accent-red); font-weight: 600;">₹{{ number_format($totalPending, 2) }}</span>
            </div>
        </div>
    </div>
    
    <div class="stat-card glass-card" style="padding: 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 40px; height: 40px; border-radius: 8px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="fas fa-file-invoice"></i></div>
            <div style="font-size: 1.1rem; font-weight: 600; color: var(--text-primary);">GST Liability</div>
        </div>
        <div style="margin-top: 15px; display: flex; flex-direction: column; justify-content: center; align-items: center; height: 100%;">
            <div style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 5px;">Total Tax Invoiced</div>
            <div style="font-size: 2.2rem; font-weight: 700; color: #f59e0b;">₹{{ number_format($totalGst, 2) }}</div>
            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 5px;">For the selected period</div>
        </div>
    </div>
    
    <div class="stat-card glass-card" style="padding: 20px; display: flex; flex-direction: column; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 40px; height: 40px; border-radius: 8px; background: rgba(168, 85, 247, 0.1); color: #a855f7; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;"><i class="fas fa-balance-scale"></i></div>
            <div style="font-size: 1.1rem; font-weight: 600; color: var(--text-primary);">AGR (Adjusted Gross Rev)</div>
        </div>
        <div style="margin-top: 15px; display: flex; flex-direction: column; justify-content: center; align-items: center; height: 100%;">
            <div style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 5px;">Net Revenue (Excl. Taxes)</div>
            <div style="font-size: 2.2rem; font-weight: 700; color: #a855f7;">₹{{ number_format($totalAgr, 2) }}</div>
            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 5px;">Telecom Licensing Base</div>
        </div>
    </div>
</div>

<div class="glass-card" style="padding: 20px;">
    <h3 style="margin-bottom: 20px; font-size: 1.1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">Invoice Audit Trail</h3>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
            <thead>
                <tr style="text-align: left; color: var(--text-secondary); border-bottom: 1px solid var(--border-color);">
                    <th style="padding: 12px 10px;">Invoice #</th>
                    <th style="padding: 12px 10px;">Date</th>
                    <th style="padding: 12px 10px;">Subscriber</th>
                    <th style="padding: 12px 10px; text-align: right;">Subtotal (AGR)</th>
                    <th style="padding: 12px 10px; text-align: right;">Tax (GST)</th>
                    <th style="padding: 12px 10px; text-align: right;">Total</th>
                    <th style="padding: 12px 10px; text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 12px 10px; color: var(--accent-blue);">{{ $inv->invoice_number }}</td>
                    <td style="padding: 12px 10px; color: var(--text-primary);">{{ \Carbon\Carbon::parse($inv->issue_date)->format('d M Y') }}</td>
                    <td style="padding: 12px 10px; color: var(--text-primary);">{{ $inv->subscriber->full_name ?? 'Unknown' }} <div style="font-size:0.75rem; color:var(--text-muted);">{{ $inv->subscriber->pppoe_username ?? '' }}</div></td>
                    <td style="padding: 12px 10px; text-align: right; color: var(--text-primary);">₹{{ number_format($inv->subtotal, 2) }}</td>
                    <td style="padding: 12px 10px; text-align: right; color: #f59e0b;">₹{{ number_format($inv->tax_amount, 2) }}</td>
                    <td style="padding: 12px 10px; text-align: right; font-weight: 600; color: var(--text-primary);">₹{{ number_format($inv->total_amount, 2) }}</td>
                    <td style="padding: 12px 10px; text-align: center;">
                        @if($inv->status === 'Paid')
                            <span style="background: rgba(34, 197, 94, 0.1); color: var(--accent-green); padding: 4px 8px; border-radius: 4px; font-size: 0.75rem;">Paid</span>
                        @elseif($inv->status === 'Unpaid')
                            <span style="background: rgba(239, 68, 68, 0.1); color: var(--accent-red); padding: 4px 8px; border-radius: 4px; font-size: 0.75rem;">Unpaid</span>
                        @else
                            <span style="background: rgba(100, 116, 139, 0.1); color: var(--text-muted); padding: 4px 8px; border-radius: 4px; font-size: 0.75rem;">{{ $inv->status }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 30px; color: var(--text-secondary);">No invoices found for the selected period.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
