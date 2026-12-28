@extends('layouts.app')
@section('title', 'Cash Flow Statement')

@section('content')
<div class="content-header" style="margin-bottom: 25px;">
    <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);">Cash Flow Statement</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Track cash entering and leaving your ISP</p>
</div>

<div class="glass-card" style="padding: 20px; margin-bottom: 25px;">
    <form method="GET" action="{{ url('/financial/cash-flow') }}" style="display: flex; gap: 15px; align-items: flex-end;">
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

<div style="display: grid; grid-template-columns: 1fr; gap: 20px;">
    <div class="glass-card" style="padding: 30px;">
        <h3 style="margin-bottom: 25px; font-size: 1.2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; color: var(--text-primary);">Cash Flow Summary</h3>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border-color);">
            <div style="font-size: 1.1rem; color: var(--text-secondary);">Opening Balance <span style="font-size: 0.8rem; color: var(--text-muted);">(From Bank Accounts)</span></div>
            <div style="font-size: 1.3rem; font-weight: 600; color: var(--text-primary);">₹{{ number_format($openingBalance, 2) }}</div>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border-color);">
            <div style="font-size: 1.1rem; color: var(--text-secondary);">Total Cash In <span style="font-size: 0.8rem; color: var(--text-muted);">(Invoiced & Paid)</span></div>
            <div style="font-size: 1.3rem; font-weight: 600; color: var(--accent-green);">+ ₹{{ number_format($cashIn, 2) }}</div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border-color);">
            <div style="font-size: 1.1rem; color: var(--text-secondary);">Total Cash Out <span style="font-size: 0.8rem; color: var(--text-muted);">(Expenses Paid)</span></div>
            <div style="font-size: 1.3rem; font-weight: 600; color: var(--accent-red);">- ₹{{ number_format($cashOut, 2) }}</div>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border-color); background: var(--surface-subtle);">
            <div style="font-size: 1.1rem; color: var(--text-primary); font-weight: 600;">Net Cash Flow</div>
            <div style="font-size: 1.3rem; font-weight: 700; color: {{ $netCashFlow >= 0 ? 'var(--accent-green)' : 'var(--accent-red)' }};">
                {{ $netCashFlow >= 0 ? '+' : '-' }} ₹{{ number_format(abs($netCashFlow), 2) }}
            </div>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 25px 0 10px; margin-top: 10px; border-top: 2px solid var(--border-color);">
            <div style="font-size: 1.3rem; font-weight: 700; color: var(--text-primary);">Estimated Closing Balance</div>
            <div style="font-size: 2rem; font-weight: 800; color: var(--accent-blue);">
                ₹{{ number_format($closingBalance, 2) }}
            </div>
        </div>
    </div>
</div>
@endsection
