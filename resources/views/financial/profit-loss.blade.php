@extends('layouts.app')
@section('title', 'Profit & Loss Statement')

@section('content')
<div class="content-header" style="margin-bottom: 25px;">
    <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);">Profit & Loss Statement</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Comprehensive P&L and GST summary</p>
</div>

<div class="glass-card" style="padding: 20px; margin-bottom: 25px;">
    <form method="GET" action="{{ url('/financial/profit-loss') }}" style="display: flex; gap: 15px; align-items: flex-end;">
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="padding: 9px 20px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">Generate P&L</button>
        </div>
    </form>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <!-- Profit & Loss Summary -->
    <div class="glass-card" style="padding: 30px;">
        <h3 style="margin-bottom: 25px; font-size: 1.2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; color: var(--text-primary);">Income Statement (Operating)</h3>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border-color);">
            <div style="font-size: 1.1rem; color: var(--text-secondary);">Total Revenue (Excl. Tax)</div>
            <div style="font-size: 1.3rem; font-weight: 600; color: var(--accent-green);">₹{{ number_format($totalRevenue, 2) }}</div>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border-color);">
            <div style="font-size: 1.1rem; color: var(--text-secondary);">Total Operating Expenses</div>
            <div style="font-size: 1.3rem; font-weight: 600; color: var(--accent-red);">- ₹{{ number_format($totalExpenses, 2) }}</div>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 25px 0 10px; margin-top: 10px; border-top: 2px solid var(--border-color);">
            <div style="font-size: 1.3rem; font-weight: 700; color: var(--text-primary);">Net Operating Profit</div>
            <div style="font-size: 1.8rem; font-weight: 700; color: {{ $netProfit >= 0 ? 'var(--accent-green)' : 'var(--accent-red)' }};">
                ₹{{ number_format($netProfit, 2) }}
            </div>
        </div>
    </div>
    
    <!-- GST Summary -->
    <div class="glass-card" style="padding: 30px;">
        <h3 style="margin-bottom: 25px; font-size: 1.2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; color: var(--text-primary);">GST Liability Summary</h3>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border-color);">
            <div style="font-size: 1.1rem; color: var(--text-secondary);">Output GST (Collected)</div>
            <div style="font-size: 1.3rem; font-weight: 600; color: #f59e0b;">₹{{ number_format($totalGstCollected, 2) }}</div>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border-color);">
            <div style="font-size: 1.1rem; color: var(--text-secondary);">Input GST (Reclaimable)</div>
            <div style="font-size: 1.3rem; font-weight: 600; color: var(--accent-green);">- ₹{{ number_format($totalGstPaid, 2) }}</div>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 25px 0 10px; margin-top: 10px; border-top: 2px solid var(--border-color);">
            <div style="font-size: 1.3rem; font-weight: 700; color: var(--text-primary);">Net GST Payable</div>
            <div style="font-size: 1.8rem; font-weight: 700; color: {{ $netGstLiability > 0 ? '#f59e0b' : 'var(--accent-green)' }};">
                ₹{{ number_format($netGstLiability, 2) }}
            </div>
        </div>
    </div>
</div>
@endsection
