@extends('layouts.app')
@section('title', 'Outstanding Reports')

@section('content')
<div class="content-header" style="margin-bottom: 25px;">
    <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);">Outstanding Debtors</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Customers with unpaid invoices and days overdue</p>
</div>

<div class="stat-card glass-card" style="padding: 25px; margin-bottom: 25px; display: inline-block;">
    <div style="font-size: 0.9rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Total Outstanding Market Debt</div>
    <div style="font-size: 2.2rem; font-weight: 800; color: var(--accent-red); margin-top: 10px;">₹{{ number_format($totalOutstanding, 2) }}</div>
</div>

<div class="glass-card" style="padding: 20px;">
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
            <thead>
                <tr style="text-align: left; color: var(--text-secondary); border-bottom: 1px solid var(--border-color); background: var(--surface-subtle);">
                    <th style="padding: 12px 10px;">Customer Name</th>
                    <th style="padding: 12px 10px;">Username</th>
                    <th style="padding: 12px 10px;">Unpaid Invoices</th>
                    <th style="padding: 12px 10px; text-align: center;">Days Overdue</th>
                    <th style="padding: 12px 10px; text-align: right;">Total Amount Due</th>
                </tr>
            </thead>
            <tbody>
                @forelse($outstandingList as $item)
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 12px 10px; color: var(--text-primary); font-weight: 600;">{{ $item->subscriber->full_name }}</td>
                    <td style="padding: 12px 10px; color: var(--text-muted);">{{ $item->subscriber->username }}</td>
                    <td style="padding: 12px 10px; color: var(--text-primary);">{{ $item->invoice_count }}</td>
                    <td style="padding: 12px 10px; text-align: center;">
                        <span style="background: {{ $item->days_overdue > 30 ? 'rgba(239,68,68,0.2)' : 'rgba(245,158,11,0.2)' }}; color: {{ $item->days_overdue > 30 ? 'var(--accent-red)' : '#f59e0b' }}; padding: 4px 10px; border-radius: 20px; font-weight: 600;">
                            {{ $item->days_overdue }} days
                        </span>
                    </td>
                    <td style="padding: 12px 10px; text-align: right; color: var(--accent-red); font-weight: 700;">₹{{ number_format($item->amount_due, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 30px; color: var(--text-secondary);">No outstanding debts found. Excellent collection!</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
