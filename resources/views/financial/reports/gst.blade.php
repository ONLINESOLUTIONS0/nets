@extends('layouts.app')
@section('title', 'GST Reports')

@section('content')
<div class="content-header" style="margin-bottom: 25px;">
    <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);">GST Filing Report</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Track Output GST (Collected) vs Input GST (Paid)</p>
</div>

<div class="glass-card" style="padding: 20px; margin-bottom: 25px;">
    <form method="GET" action="{{ url('/financial/gst') }}" style="display: flex; gap: 15px; align-items: flex-end;">
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">Start Date</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <label class="form-label" style="display: block; margin-bottom: 5px; color: var(--text-secondary); font-size: 0.85rem;">End Date</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control" style="background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); color: var(--text-primary); padding: 8px 12px; border-radius: 6px;">
        </div>
        <div>
            <button type="submit" class="btn btn-primary" style="padding: 9px 20px; background: var(--accent-blue); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;"><i class="fas fa-filter"></i> Filter</button>
        </div>
    </form>
</div>

<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 25px;">
    <div class="stat-card glass-card" style="padding: 25px;">
        <div style="font-size: 0.9rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Output GST (Collected)</div>
        <div style="font-size: 2rem; font-weight: 700; color: #f59e0b; margin-top: 10px;">₹{{ number_format($totalOutputGst, 2) }}</div>
    </div>
    
    <div class="stat-card glass-card" style="padding: 25px;">
        <div style="font-size: 0.9rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Input GST (Reclaimable)</div>
        <div style="font-size: 2rem; font-weight: 700; color: var(--accent-green); margin-top: 10px;">- ₹{{ number_format($totalInputGst, 2) }}</div>
    </div>

    <div class="stat-card glass-card" style="padding: 25px; border: 1px solid var(--border-color);">
        <div style="font-size: 0.9rem; color: var(--text-primary); text-transform: uppercase; font-weight: 700;">Net GST Payable</div>
        <div style="font-size: 2.2rem; font-weight: 800; color: {{ $netGstPayable > 0 ? '#ef4444' : 'var(--accent-green)' }}; margin-top: 10px;">₹{{ number_format($netGstPayable, 2) }}</div>
    </div>
</div>
@endsection
