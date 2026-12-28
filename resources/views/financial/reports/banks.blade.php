@extends('layouts.app')
@section('title', 'Bank Accounts Report')

@section('content')
<div class="content-header" style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary);">Bank & Cash Balances</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Overview of all registered company bank accounts</p>
    </div>
</div>

<div class="stat-card glass-card" style="padding: 25px; margin-bottom: 25px; display: inline-block;">
    <div style="font-size: 0.9rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Total Liquidity</div>
    <div style="font-size: 2.2rem; font-weight: 800; color: var(--accent-green); margin-top: 10px;">₹{{ number_format($totalBalance, 2) }}</div>
</div>

<div class="glass-card" style="padding: 20px;">
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.95rem;">
            <thead>
                <tr style="text-align: left; color: var(--text-secondary); border-bottom: 1px solid var(--border-color); background: var(--surface-subtle);">
                    <th style="padding: 15px 10px;">Bank Name</th>
                    <th style="padding: 15px 10px;">Account Name</th>
                    <th style="padding: 15px 10px;">Account Number</th>
                    <th style="padding: 15px 10px;">IFSC Code</th>
                    <th style="padding: 15px 10px; text-align: right;">Current Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accounts as $acc)
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 15px 10px; color: var(--text-primary); font-weight: 600;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 30px; height: 30px; background: var(--surface-subtle); border-radius: 50%; display: flex; align-items: center; justify-content: center;"><i class="fas fa-university" style="font-size: 0.8rem;"></i></div>
                            {{ $acc->bank_name }}
                        </div>
                    </td>
                    <td style="padding: 15px 10px; color: var(--text-primary);">{{ $acc->account_name }}</td>
                    <td style="padding: 15px 10px; color: var(--text-muted); font-family: monospace;">{{ $acc->account_number }}</td>
                    <td style="padding: 15px 10px; color: var(--text-muted); font-family: monospace;">{{ $acc->ifsc_code ?? 'N/A' }}</td>
                    <td style="padding: 15px 10px; text-align: right; color: var(--accent-green); font-weight: 700; font-size: 1.1rem;">₹{{ number_format($acc->current_balance, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-secondary);">No bank accounts registered in the system.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
