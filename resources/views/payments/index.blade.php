@extends('layouts.app')
@section('title', 'Payment Receipts')

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 2rem; background: linear-gradient(135deg, #fff 0%, #c084fc 50%, #38bdf8 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Payment Receipts</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">View all subscriber payments and ledger receipts</p>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.1); border-left: 4px solid #22c55e; padding: 12px 16px; margin-bottom: 20px; border-radius: 4px; color: #22c55e;">
    <i class="fas fa-check-circle" style="margin-right: 8px;"></i> {{ session('success') }}
</div>
@endif

<div class="glass-card" style="padding: 0; overflow: hidden; background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(12px); border: 1px solid var(--glass-border); border-radius: 12px;">
    
    <div style="padding: 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
        <form method="GET" action="{{ route('payments.index') }}" style="display:flex; gap:10px; width: 100%;">
            <input type="text" name="search" placeholder="Search Receipt Number or Subscriber..." value="{{ request('search') }}" style="flex:1; padding: 10px 15px; border-radius: 8px; border: 1px solid var(--glass-border); background: rgba(15,23,42,0.6); color: #fff;">
            <button type="submit" class="btn btn-primary" style="padding: 10px 20px; border-radius: 8px; border: none; background: var(--accent-blue); color: #fff; cursor: pointer;">Search</button>
        </form>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Date / Receipt</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Subscriber</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Invoice Link</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Method & Ref</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.03)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 15px 20px;">
                        <div style="font-weight: 600; color: #fff;">{{ $payment->date }}</div>
                        <div style="font-size: 0.85rem; font-family: monospace; color: var(--accent-blue); margin-top: 4px;">{{ $payment->receipt_number }}</div>
                    </td>
                    <td style="padding: 15px 20px;">
                        <div style="font-weight: 600; color: #fff;">{{ $payment->subscriber->full_name ?? 'Unknown' }}</div>
                        <div style="font-size: 0.8rem; color: var(--text-secondary);">{{ $payment->subscriber->username ?? '' }}</div>
                    </td>
                    <td style="padding: 15px 20px;">
                        @if($payment->invoice)
                            <a href="{{ route('invoices.show', $payment->invoice->id) }}" style="color: var(--accent-blue); text-decoration: none; font-family: monospace;">{{ $payment->invoice->invoice_number }}</a>
                        @else
                            <span style="color: var(--text-secondary); font-size: 0.85rem; font-style: italic;">Advance / Unlinked</span>
                        @endif
                    </td>
                    <td style="padding: 15px 20px;">
                        <span style="background: rgba(255,255,255,0.1); color: #fff; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;">{{ $payment->payment_method }}</span>
                        @if($payment->reference_number)
                            <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 6px;">Ref: {{ $payment->reference_number }}</div>
                        @endif
                    </td>
                    <td style="padding: 15px 20px; font-family: monospace; font-size: 1.1rem; font-weight: 700; color: #22c55e; text-align: right;">
                        + Rs {{ number_format($payment->amount, 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="padding: 40px; text-align: center; color: var(--text-secondary);">
                        <i class="fas fa-receipt" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No payments have been recorded yet.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($payments->hasPages())
    <div style="padding: 15px 20px; border-top: 1px solid var(--border-color);">
        {{ $payments->links() }}
    </div>
    @endif
</div>
@endsection
