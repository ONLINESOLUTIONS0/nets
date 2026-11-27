@extends('layouts.app')
@section('title', 'Chart of Accounts')

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 2rem; background: linear-gradient(135deg, #fff 0%, #c084fc 50%, #38bdf8 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Chart of Accounts</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">Manage your General Ledger structure</p>
    </div>
    <div style="display:flex; gap: 12px;">
        <a href="{{ route('vouchers.index') }}" class="btn" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); padding: 10px 20px; color: white; border-radius: 8px; font-weight: 600;"><i class="fas fa-book" style="margin-right: 8px;"></i> View Vouchers</a>
        <button class="btn btn-primary" onclick="openAddModal()" style="background: linear-gradient(135deg, #8b5cf6, #6366f1); border: none; padding: 10px 20px; color: white; border-radius: 8px; font-weight: 600;"><i class="fas fa-plus" style="margin-right: 8px;"></i> Add Account</button>
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.1); border-left: 4px solid #22c55e; padding: 12px 16px; margin-bottom: 20px; border-radius: 4px; color: #22c55e;">
    <i class="fas fa-check-circle" style="margin-right: 8px;"></i> {{ session('success') }}
</div>
@endif
@if(session('error'))
<div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; padding: 12px 16px; margin-bottom: 20px; border-radius: 4px; color: #ef4444;">
    <i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i> {{ session('error') }}
</div>
@endif
@if($errors->any())
<div style="background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; padding: 12px 16px; margin-bottom: 20px; border-radius: 4px; color: #ef4444;">
    <ul style="margin: 0; padding-left: 20px;">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="glass-card" style="padding: 0; overflow: hidden; background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(12px); border: 1px solid var(--glass-border); border-radius: 12px;">
    <div style="padding: 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">Account Ledger</h3>
        <span class="badge" style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">{{ $accounts->total() }} Accounts</span>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Code</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Name</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Type</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Current Balance</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accounts as $account)
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.03)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 15px 20px; font-family: monospace; font-size: 1rem; color: var(--accent-blue);">{{ $account->code }}</td>
                    <td style="padding: 15px 20px; font-weight: 600; color: #fff;">
                        {{ $account->name }}
                        @if($account->parent)
                            <div style="font-size: 0.75rem; color: var(--text-secondary); font-weight: 400;">Sub-account of: {{ $account->parent->name }}</div>
                        @endif
                    </td>
                    <td style="padding: 15px 20px;">
                        @php
                            $colors = [
                                'Asset' => ['bg' => 'rgba(34,197,94,0.1)', 'color' => '#22c55e'],
                                'Liability' => ['bg' => 'rgba(239,68,68,0.1)', 'color' => '#ef4444'],
                                'Equity' => ['bg' => 'rgba(245,158,11,0.1)', 'color' => '#f59e0b'],
                                'Income' => ['bg' => 'rgba(56,189,248,0.1)', 'color' => '#38bdf8'],
                                'Expense' => ['bg' => 'rgba(168,85,247,0.1)', 'color' => '#a855f7'],
                            ];
                            $c = $colors[$account->type] ?? ['bg'=>'rgba(255,255,255,0.1)','color'=>'#fff'];
                        @endphp
                        <span style="background: {{ $c['bg'] }}; color: {{ $c['color'] }}; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;">{{ $account->type }}</span>
                    </td>
                    <td style="padding: 15px 20px; text-align: right; font-family: monospace; font-size: 1.1rem; font-weight: 700; color: {{ $account->current_balance < 0 ? '#ef4444' : '#22c55e' }};">
                        {{ number_format($account->current_balance, 2) }}
                    </td>
                    <td style="padding: 15px 20px; text-align: right;">
                        <form action="{{ route('chart-of-accounts.destroy', $account->id) }}" method="POST" onsubmit="return confirm('Delete this account?');" style="margin:0;">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger" style="padding: 6px 12px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 6px; cursor: pointer;" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="padding: 40px; text-align: center; color: var(--text-secondary);">
                        <i class="fas fa-sitemap" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No Chart of Accounts configured yet.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($accounts->hasPages())
    <div style="padding: 15px 20px; border-top: 1px solid var(--border-color);">
        {{ $accounts->links() }}
    </div>
    @endif
</div>

<!-- Add Modal -->
<div id="addModal" style="display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter:blur(3px);">
  <div style="background:#1e293b; border:1px solid rgba(255,255,255,0.1); border-radius:12px; padding:24px; width:450px; max-width:90%; box-shadow:0 10px 40px rgba(0,0,0,0.3);">
    <h3 style="margin-top:0; color:#fff; font-size:1.3rem;"><i class="fas fa-book-open" style="color:var(--accent-blue); margin-right:8px;"></i>Add Account</h3>
    <form action="{{ route('chart-of-accounts.store') }}" method="POST">
        @csrf
        <div style="display:grid; grid-template-columns: 1fr 2fr; gap: 16px; margin-bottom:16px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Code *</label>
                <input type="text" name="code" required placeholder="e.g. 1001" style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Account Name *</label>
                <input type="text" name="name" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
            </div>
        </div>
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Account Type *</label>
            <select name="type" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
                <option value="Asset">Asset</option>
                <option value="Liability">Liability</option>
                <option value="Equity">Equity</option>
                <option value="Income">Income</option>
                <option value="Expense">Expense</option>
            </select>
        </div>
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Parent Account (Optional)</label>
            <select name="parent_id" style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
                <option value="">-- None (Top Level) --</option>
                @foreach($parents as $p)
                    <option value="{{ $p->id }}">{{ $p->code }} - {{ $p->name }} ({{ $p->type }})</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex; gap:12px; margin-top: 24px;">
            <button type="button" onclick="document.getElementById('addModal').style.display='none'" style="flex:1; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.1); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600;">Cancel</button>
            <button type="submit" style="flex:1; padding:10px; border-radius:8px; border:none; background:linear-gradient(135deg, #8b5cf6, #6366f1); color:#fff; cursor:pointer; font-weight:600; box-shadow:0 4px 12px rgba(139,92,246,0.3);">Save Account</button>
        </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
function openAddModal() {
    document.getElementById('addModal').style.display = 'flex';
}
</script>
@endsection
