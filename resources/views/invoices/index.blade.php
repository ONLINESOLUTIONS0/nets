@extends('layouts.app')
@section('title', 'Invoices')

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 2rem; color: var(--text-primary);">Invoices & Billing</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">Manage subscriber bills, due dates, and payments</p>
    </div>
    <div style="display:flex; gap: 12px;">
        <button class="btn btn-primary" onclick="alert('In a production environment, this would manually trigger the billing:generate-monthly command.')" style="background: linear-gradient(135deg, #8b5cf6, #6366f1); border: none; padding: 10px 20px; color: white; border-radius: 8px; font-weight: 600;"><i class="fas fa-cogs" style="margin-right: 8px;"></i> Run Auto-Billing</button>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.1); border-left: 4px solid #22c55e; padding: 12px 16px; margin-bottom: 20px; border-radius: 4px; color: #22c55e;">
    <i class="fas fa-check-circle" style="margin-right: 8px;"></i> {{ session('success') }}
</div>
@endif

<div class="glass-card" style="padding: 0; overflow: hidden; background: var(--card-bg); border: 1px solid var(--glass-border); border-radius: 12px;">
    
    <div style="padding: 10px 12px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
        <form method="GET" action="{{ route('invoices.index') }}" style="display:flex; gap:6px; width: 100%; flex-wrap: wrap;">
            <input type="text" name="search" placeholder="Search Invoice or Subscriber..." value="{{ request('search') }}" style="flex:1; min-width: 140px; padding: 6px 10px; border-radius: 7px; border: 1px solid var(--glass-border); background: var(--card-bg); color: var(--text-primary); font-size: 0.82rem;">
            <select name="status" style="padding: 6px 10px; border-radius: 7px; border: 1px solid var(--glass-border); background: var(--card-bg); color: var(--text-primary); font-size: 0.82rem;">
                <option value="">All Statuses</option>
                <option value="Unpaid" {{ request('status') == 'Unpaid' ? 'selected' : '' }}>Unpaid</option>
                <option value="Paid" {{ request('status') == 'Paid' ? 'selected' : '' }}>Paid</option>
                <option value="Overdue" {{ request('status') == 'Overdue' ? 'selected' : '' }}>Overdue</option>
                <option value="Cancelled" {{ request('status') == 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
            <button type="submit" class="btn btn-primary" style="padding: 6px 12px; border-radius: 7px; border: none; background: var(--accent-blue); color: #fff; cursor: pointer;">Search</button>
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Invoice</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Subscriber</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Dates</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Amount</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Status</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $invoice)
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='var(--card-bg-hover)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 15px 20px;">
                        <a href="{{ route('invoices.show', $invoice->id) }}" style="color: var(--accent-blue); font-family: monospace; font-size: 1rem; font-weight: 600; text-decoration: none;">
                            {{ $invoice->invoice_number }}
                        </a>
                        <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 4px;">Period: {{ $invoice->billing_period_range }}</div>
                    </td>
                    <td style="padding: 15px 20px;">
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $invoice->subscriber->full_name ?? 'Unknown' }}</div>
                        <div style="font-size: 0.8rem; color: var(--text-secondary);">{{ $invoice->subscriber->username ?? '' }}</div>
                    </td>
                    <td style="padding: 15px 20px; font-size: 0.85rem; color: var(--text-secondary);">
                        <div><strong style="color: var(--text-secondary);">Issued:</strong> {{ $invoice->issue_date }}</div>
                        <div><strong style="color: var(--text-secondary);">Due:</strong> <span style="{{ strtotime($invoice->due_date) < time() && $invoice->status != 'Paid' ? 'color:#ef4444;' : '' }}">{{ $invoice->due_date }}</span></div>
                    </td>
                    <td style="padding: 15px 20px; font-family: monospace; font-size: 1.05rem; font-weight: 700; color: var(--text-primary);">
                        {{ number_format($invoice->total_amount, 2) }}
                    </td>
                    <td style="padding: 15px 20px;">
                        @php
                            $colors = [
                                'Paid' => ['bg' => 'rgba(34,197,94,0.1)', 'color' => '#22c55e'],
                                'Unpaid' => ['bg' => 'rgba(245,158,11,0.1)', 'color' => '#f59e0b'],
                                'Overdue' => ['bg' => 'rgba(239,68,68,0.1)', 'color' => '#ef4444'],
                                'Cancelled' => ['bg' => 'rgba(100,116,139,0.1)', 'color' => '#94a3b8'],
                            ];
                            $c = $colors[$invoice->status] ?? ['bg'=>'var(--surface-subtle)','color'=>'var(--text-primary)'];
                        @endphp
                        <span style="background: {{ $c['bg'] }}; color: {{ $c['color'] }}; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;">{{ $invoice->status }}</span>
                    </td>
                    <td style="padding: 15px 20px; text-align: right;">
                        <a href="{{ route('invoices.show', $invoice->id) }}" class="btn" style="padding: 6px 12px; background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.2); border-radius: 6px; text-decoration: none; font-size: 0.85rem;">View</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 40px; text-align: center; color: var(--text-secondary);">
                        <i class="fas fa-file-invoice-dollar" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No invoices found.</p>
                        <form action="{{ route('invoices.store') }}" method="POST" style="margin-top: 15px;">
                            @csrf
                            <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #8b5cf6, #6366f1); border: none; padding: 10px 20px; color: white; border-radius: 8px; font-weight: 600; cursor: pointer;">Generate Demo Invoices Now</button>
                        </form>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())
    <div style="padding: 15px 20px; border-top: 1px solid var(--border-color);">
        {{ $items->links() }}
    </div>
    @endif
</div>
@endsection