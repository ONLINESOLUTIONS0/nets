@extends('layouts.app')
@section('title', 'Ledger - ' . $account->name)

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom: 24px;">
    <div>
        <a href="{{ route('billing-accounts.index') }}" style="color: var(--accent-blue); text-decoration: none; font-size: 0.9rem; margin-bottom: 8px; display: inline-block;"><i class="fas fa-arrow-left"></i> Back to Accounts</a>
        <h1 style="margin: 0; font-size: 2rem; color: #fff;">{{ $account->name }}</h1>
        <p style="color: var(--text-secondary); margin-top: 5px; font-family: monospace;">Account ID: #{{ str_pad($account->id, 4, '0', STR_PAD_LEFT) }} | Type: {{ strtoupper($account->type) }}</p>
    </div>
    
    <div style="background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(12px); border: 1px solid var(--glass-border); border-radius: 12px; padding: 15px 25px; text-align: right;">
        <div style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 4px;">Current Balance</div>
        <div style="font-size: 1.8rem; font-weight: 700; color: {{ $account->balance < 0 ? '#ef4444' : '#22c55e' }}; font-family: monospace;">
            {{ $account->currency }} {{ number_format($account->balance, 2) }}
        </div>
    </div>
</div>

<div class="glass-card" style="padding: 0; overflow: hidden; background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(12px); border: 1px solid var(--glass-border); border-radius: 12px;">
    <div style="padding: 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">Transaction History (Ledger)</h3>
        <span class="badge" style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">{{ $account->transactions->count() }} Transactions</span>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Date</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Description</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Debit (Out)</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Credit (In)</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Running Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($account->transactions as $tx)
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.03)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 15px 20px; color: var(--text-secondary); font-size: 0.9rem;">
                        {{ \Carbon\Carbon::parse($tx->created_at)->format('M d, Y h:i A') }}
                    </td>
                    <td style="padding: 15px 20px; color: #fff;">
                        {{ $tx->description }}
                    </td>
                    <td style="padding: 15px 20px; text-align: right; font-family: monospace; color: #ef4444; font-weight: 600;">
                        @if($tx->type === 'debit')
                            - {{ number_format($tx->amount, 2) }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="padding: 15px 20px; text-align: right; font-family: monospace; color: #22c55e; font-weight: 600;">
                        @if($tx->type === 'credit')
                            + {{ number_format($tx->amount, 2) }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="padding: 15px 20px; text-align: right; font-family: monospace; font-weight: 700; color: #fff;">
                        {{ number_format($tx->balance_after, 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="padding: 40px; text-align: center; color: var(--text-secondary);">
                        <i class="fas fa-file-invoice-dollar" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No transactions found for this account.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
