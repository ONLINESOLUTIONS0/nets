@extends('layouts.app')

@section('content')
<div class="container-fluid" style="padding: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1 style="margin: 0; color: var(--text-primary); font-size: 2rem;">My Wallet</h1>
            <p style="margin: 5px 0 0 0; color: var(--text-secondary);">Manage your balance and view transaction history</p>
        </div>
        
        <div class="glass-card" style="padding: 20px 40px; border-radius: 12px; background: linear-gradient(135deg, rgba(59,130,246,0.2) 0%, rgba(37,99,235,0.1) 100%); border: 1px solid rgba(59,130,246,0.3); text-align: right;">
            <p style="margin: 0; color: var(--text-secondary); font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">Current Balance</p>
            <h2 style="margin: 5px 0 0 0; color: var(--accent-blue); font-size: 2.5rem;">Rs {{ number_format($user->wallet_balance, 2) }}</h2>
        </div>
    </div>

    @if(session('success'))
    <div style="background: rgba(16, 185, 129, 0.1); border-left: 4px solid #10b981; color: #10b981; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; color: #ef4444; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
        {{ session('error') }}
    </div>
    @endif

    @if($user->is_admin || strtolower($user->role) === 'admin')
    <div class="glass-card" style="margin-bottom: 30px; padding: 25px; border-radius: 12px; border: 1px solid var(--border-color);">
        <h3 style="margin-top: 0; color: var(--text-primary);"><i class="fas fa-plus-circle" style="color: var(--accent-blue); margin-right: 10px;"></i>Add Funds (Admin Only)</h3>
        <form action="{{ route('wallet.addFunds') }}" method="POST" style="display: flex; gap: 20px; align-items: flex-end; flex-wrap: wrap;">
            @csrf
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Select User</label>
                <select name="user_id" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
                    <option value="">-- Select Reseller or LCO --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->username }} ({{ ucfirst($u->role) }}) - Bal: Rs {{ number_format($u->wallet_balance, 2) }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Amount (Rs)</label>
                <input type="number" step="0.01" name="amount" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
            </div>
            <div style="flex: 2; min-width: 250px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Description</label>
                <input type="text" name="description" placeholder="e.g. Wire Transfer Ref #12345" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
            </div>
            <div>
                <button type="submit" class="btn btn-primary" style="padding: 10px 25px;"><i class="fas fa-paper-plane" style="margin-right: 8px;"></i>Add Funds</button>
            </div>
        </form>
    </div>
    @else
    <div class="glass-card" style="margin-bottom: 30px; padding: 25px; border-radius: 12px; border: 1px solid var(--border-color);">
        <h3 style="margin-top: 0; color: var(--text-primary);"><i class="fas fa-credit-card" style="color: var(--accent-blue); margin-right: 10px;"></i>Top Up Wallet</h3>
        <p style="color: var(--text-secondary); margin-bottom: 20px;">Add funds to your wallet securely via Cashfree payment gateway.</p>
        <form action="{{ route('wallet.pay') }}" method="POST" style="display: flex; gap: 20px; align-items: flex-end; flex-wrap: wrap;">
            @csrf
            <div style="flex: 1; max-width: 300px;">
                <label style="display: block; margin-bottom: 5px; color: var(--text-secondary);">Amount (Rs)</label>
                <input type="number" step="0.01" name="amount" min="1" required style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);" placeholder="e.g. 500">
            </div>
            <div>
                <button type="submit" class="btn btn-primary" style="padding: 10px 25px;"><i class="fas fa-lock" style="margin-right: 8px;"></i>Pay Securely</button>
            </div>
        </form>
    </div>
    @endif

    <div class="glass-card" style="padding: 25px; border-radius: 12px; border: 1px solid var(--border-color);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
            <h3 style="margin: 0; color: var(--text-primary);"><i class="fas fa-list-alt" style="color: var(--accent-blue); margin-right: 10px;"></i>Transaction Ledger</h3>
            <form action="{{ route('wallet.index') }}" method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                @if($user->is_admin || strtolower($user->role) === 'admin')
                <select name="user_id" style="padding: 8px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
                    <option value="">All Users</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->username }}</option>
                    @endforeach
                </select>
                @endif
                <select name="type" style="padding: 8px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);">
                    <option value="">All Types</option>
                    <option value="credit" {{ request('type') == 'credit' ? 'selected' : '' }}>Credit</option>
                    <option value="debit" {{ request('type') == 'debit' ? 'selected' : '' }}>Debit</option>
                </select>
                <input type="date" name="start_date" value="{{ request('start_date') }}" style="padding: 8px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);" title="Start Date">
                <input type="date" name="end_date" value="{{ request('end_date') }}" style="padding: 8px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--input-bg, var(--card-bg)); color: var(--text-primary);" title="End Date">
                <button type="submit" class="btn btn-secondary" style="padding: 8px 15px;"><i class="fas fa-filter"></i> Filter</button>
                @if(request()->hasAny(['user_id', 'type', 'start_date', 'end_date']))
                <a href="{{ route('wallet.index') }}" class="btn" style="padding: 8px 15px; border: 1px solid var(--border-color); color: var(--text-secondary); text-decoration: none; border-radius: 6px;">Clear</a>
                @endif
            </form>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 25px;">
            <div style="background: rgba(16,185,129,0.05); border: 1px solid rgba(16,185,129,0.2); padding: 15px; border-radius: 8px; border-left: 3px solid #10b981;">
                <div style="font-size: 0.8rem; color: var(--text-secondary); text-transform: uppercase; margin-bottom: 5px;"><i class="fas fa-arrow-down" style="margin-right: 5px;"></i>Total Credit In</div>
                <div style="font-size: 1.4rem; font-weight: 700; color: #10b981;">Rs {{ number_format($totalCredit, 2) }}</div>
            </div>
            <div style="background: rgba(239,68,68,0.05); border: 1px solid rgba(239,68,68,0.2); padding: 15px; border-radius: 8px; border-left: 3px solid #ef4444;">
                <div style="font-size: 0.8rem; color: var(--text-secondary); text-transform: uppercase; margin-bottom: 5px;"><i class="fas fa-arrow-up" style="margin-right: 5px;"></i>Total Debit Out</div>
                <div style="font-size: 1.4rem; font-weight: 700; color: #ef4444;">Rs {{ number_format($totalDebit, 2) }}</div>
            </div>
            <div style="background: rgba(59,130,246,0.05); border: 1px solid rgba(59,130,246,0.2); padding: 15px; border-radius: 8px; border-left: 3px solid #3b82f6;">
                <div style="font-size: 0.8rem; color: var(--text-secondary); text-transform: uppercase; margin-bottom: 5px;"><i class="fas fa-balance-scale" style="margin-right: 5px;"></i>Net Flow</div>
                <div style="font-size: 1.4rem; font-weight: 700; color: {{ ($totalCredit - $totalDebit) >= 0 ? '#10b981' : '#ef4444' }};">
                    {{ ($totalCredit - $totalDebit) >= 0 ? '+' : '' }}Rs {{ number_format($totalCredit - $totalDebit, 2) }}
                </div>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <th style="padding: 15px; color: var(--text-secondary); font-weight: 600;">Date</th>
                        @if($user->is_admin || strtolower($user->role) === 'admin')
                        <th style="padding: 15px; color: var(--text-secondary); font-weight: 600;">User</th>
                        @endif
                        <th style="padding: 15px; color: var(--text-secondary); font-weight: 600;">Credit</th>
                        <th style="padding: 15px; color: var(--text-secondary); font-weight: 600;">Debit</th>
                        <th style="padding: 15px; color: var(--text-secondary); font-weight: 600;">Description</th>
                        <th style="padding: 15px; color: var(--text-secondary); font-weight: 600;">Ref ID</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $txn)
                    <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.3s;" onmouseover="this.style.background='var(--card-bg-hover)'" onmouseout="this.style.background='transparent'">
                        <td style="padding: 15px; color: var(--text-primary);">{{ $txn->created_at->format('Y-m-d H:i') }}</td>
                        @if($user->is_admin || strtolower($user->role) === 'admin')
                        <td style="padding: 15px; color: var(--text-primary);">{{ $txn->user->username ?? 'Unknown' }}</td>
                        @endif
                        <td style="padding: 15px; font-weight: bold; color: #10b981;">
                            {{ $txn->type === 'credit' ? '+ Rs ' . number_format($txn->amount, 2) : '-' }}
                        </td>
                        <td style="padding: 15px; font-weight: bold; color: #ef4444;">
                            {{ $txn->type === 'debit' ? '- Rs ' . number_format($txn->amount, 2) : '-' }}
                        </td>
                        <td style="padding: 15px; color: var(--text-primary);">{{ $txn->description ?? '-' }}</td>
                        <td style="padding: 15px; color: var(--text-muted); font-size: 0.9rem;">{{ $txn->reference_id ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ ($user->is_admin || strtolower($user->role) === 'admin') ? 6 : 5 }}" style="padding: 30px; text-align: center; color: var(--text-muted);">
                            <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 10px; opacity: 0.5;"></i><br>
                            No transactions found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 20px;">
            {{ $transactions->links() }}
        </div>
    </div>
</div>
@endsection
