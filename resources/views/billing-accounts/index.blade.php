@extends('layouts.app')
@section('title', 'Billing Accounts')

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 2rem; background: linear-gradient(135deg, #fff 0%, #c084fc 50%, #38bdf8 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Billing Accounts & Wallets</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">Manage corporate accounts, cash registers, and partner wallets</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <button class="btn btn-secondary" onclick="openImportModal()" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); padding: 10px 20px; color: white; border-radius: 8px; font-weight: 600;"><i class="fas fa-users" style="margin-right: 8px;"></i> Import User Account</button>
        <button class="btn btn-primary" onclick="openAddModal()" style="background: linear-gradient(135deg, #8b5cf6, #6366f1); border: none; padding: 10px 20px; color: white; border-radius: 8px; font-weight: 600;"><i class="fas fa-plus" style="margin-right: 8px;"></i> Add Account</button>
    </div>
</div>

<!-- Dashboard Stats -->
<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 25px;">
    <div class="stat-card" style="background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(12px); border: 1px solid var(--glass-border); border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 20px;">
        <div class="stat-icon" style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); width: 50px; height: 50px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 1.5rem;"><i class="fas fa-wallet"></i></div>
        <div><div style="color: var(--text-secondary); font-size: 0.85rem;">Total Accounts</div><div style="font-size: 1.8rem; font-weight: 700; color: #fff;">{{ $totalAccounts }}</div></div>
    </div>
    <div class="stat-card" style="background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(12px); border: 1px solid var(--glass-border); border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 20px;">
        <div class="stat-icon" style="background: rgba(34, 197, 94, 0.1); color: var(--accent-green); width: 50px; height: 50px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 1.5rem;"><i class="fas fa-check-circle"></i></div>
        <div><div style="color: var(--text-secondary); font-size: 0.85rem;">Active Accounts</div><div style="font-size: 1.8rem; font-weight: 700; color: var(--accent-green);">{{ $activeAccounts }}</div></div>
    </div>
    <div class="stat-card" style="background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(12px); border: 1px solid var(--glass-border); border-radius: 12px; padding: 20px; display: flex; align-items: center; gap: 20px;">
        <div class="stat-icon" style="background: rgba(139, 92, 246, 0.1); color: #c084fc; width: 50px; height: 50px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 1.5rem;"><i class="fas fa-coins"></i></div>
        <div><div style="color: var(--text-secondary); font-size: 0.85rem;">Total System Balance</div><div style="font-size: 1.8rem; font-weight: 700; color: #c084fc;">{{ number_format($totalBalance, 2) }}</div></div>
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
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">All Accounts</h3>
        <span class="badge" style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">{{ $items->total() }} Records</span>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">ID & Name</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Type</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Current Balance</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Status</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.03)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 15px 20px;">
                        <div style="font-weight: 600; color: #fff;">{{ $item->name }}</div>
                        <div style="font-size: 0.8rem; color: var(--text-secondary);">ID: #{{ str_pad($item->id, 4, '0', STR_PAD_LEFT) }}</div>
                    </td>
                    <td style="padding: 15px 20px;">
                        <span style="background: rgba(139, 92, 246, 0.15); color: #c084fc; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;">{{ $item->type }}</span>
                        @if($item->subscriber_id)
                            <span style="background: rgba(56, 189, 248, 0.15); color: var(--accent-blue); padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; margin-left: 5px;">User</span>
                        @endif
                    </td>
                    <td style="padding: 15px 20px; text-align: right; font-family: monospace; font-size: 1.1rem; font-weight: 700; color: {{ $item->balance < 0 ? '#ef4444' : '#22c55e' }};">
                        {{ $item->currency }} {{ number_format($item->balance, 2) }}
                    </td>
                    <td style="padding: 15px 20px;">
                        @if($item->status == 'active')
                            <span style="color: #22c55e; font-size: 0.85rem; font-weight: 600;"><i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 4px;"></i> Active</span>
                        @else
                            <span style="color: var(--text-secondary); font-size: 0.85rem; font-weight: 600;"><i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 4px;"></i> Inactive</span>
                        @endif
                    </td>
                    <td style="padding: 15px 20px; text-align: right;">
                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                            <a href="{{ route('billing-accounts.show', $item->id) }}" class="btn" style="padding: 6px 12px; background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); border: 1px solid rgba(56, 189, 248, 0.2); border-radius: 6px; cursor: pointer; text-decoration: none;" title="View Ledger"><i class="fas fa-list-alt"></i> Ledger</a>
                            <button onclick="openAdjustModal({{ $item->id }}, '{{ addslashes($item->name) }}', {{ $item->balance }})" class="btn" style="padding: 6px 12px; background: rgba(34, 197, 94, 0.1); color: #22c55e; border: 1px solid rgba(34, 197, 94, 0.2); border-radius: 6px; cursor: pointer;" title="Adjust Balance"><i class="fas fa-money-bill-wave"></i> Adjust</button>
                            
                            <form action="{{ route('billing-accounts.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Delete this billing account?');" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger" style="padding: 6px 12px; background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 6px; cursor: pointer;" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="padding: 40px; text-align: center; color: var(--text-secondary);">
                        <i class="fas fa-wallet" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No billing accounts configured yet.</p>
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

<!-- Add Modal -->
<div id="addModal" style="display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter:blur(3px);">
  <div style="background:#1e293b; border:1px solid rgba(255,255,255,0.1); border-radius:12px; padding:24px; width:450px; max-width:90%; box-shadow:0 10px 40px rgba(0,0,0,0.3);">
    <h3 style="margin-top:0; color:#fff; font-size:1.3rem;"><i class="fas fa-wallet" style="color:var(--accent-blue); margin-right:8px;"></i>Add Account</h3>
    <form action="{{ route('billing-accounts.store') }}" method="POST">
        @csrf
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Account Name *</label>
            <input type="text" name="name" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
        </div>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom:16px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Type *</label>
                <select name="type" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
                    <option value="bank">Bank Account</option>
                    <option value="gateway">Payment Gateway</option>
                    <option value="cash">Cash Register</option>
                    <option value="wallet">Partner Wallet</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Currency</label>
                <input type="text" name="currency" value="INR" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
            </div>
        </div>
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Initial Balance</label>
            <input type="number" name="balance" value="0" step="0.01" style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
        </div>
        <input type="hidden" name="status" value="active">
        <div style="display:flex; gap:12px; margin-top: 24px;">
            <button type="button" onclick="document.getElementById('addModal').style.display='none'" style="flex:1; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.1); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600;">Cancel</button>
            <button type="submit" style="flex:1; padding:10px; border-radius:8px; border:none; background:linear-gradient(135deg, #8b5cf6, #6366f1); color:#fff; cursor:pointer; font-weight:600; box-shadow:0 4px 12px rgba(139,92,246,0.3);">Save Account</button>
        </div>
    </form>
  </div>
</div>

<!-- Import User Modal -->
<div id="importModal" style="display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter:blur(3px);">
  <div style="background:#1e293b; border:1px solid rgba(255,255,255,0.1); border-radius:12px; padding:24px; width:450px; max-width:90%; box-shadow:0 10px 40px rgba(0,0,0,0.3);">
    <h3 style="margin-top:0; color:#fff; font-size:1.3rem;"><i class="fas fa-users" style="color:var(--accent-blue); margin-right:8px;"></i>Import User Account</h3>
    <form action="{{ route('billing-accounts.import-user') }}" method="POST">
        @csrf
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Select Subscriber *</label>
            <select name="subscriber_id" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
                <option value="">-- Select Subscriber --</option>
                @foreach($unlinkedSubscribers as $sub)
                    <option value="{{ $sub->id }}">{{ $sub->full_name }} ({{ $sub->phone ?? 'No Phone' }})</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex; gap:12px; margin-top: 24px;">
            <button type="button" onclick="document.getElementById('importModal').style.display='none'" style="flex:1; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.1); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600;">Cancel</button>
            <button type="submit" style="flex:1; padding:10px; border-radius:8px; border:none; background:linear-gradient(135deg, #38bdf8, #0284c7); color:#fff; cursor:pointer; font-weight:600; box-shadow:0 4px 12px rgba(56,189,248,0.3);">Import to Ledger</button>
        </div>
    </form>
  </div>
</div>

<!-- Adjust Balance Modal -->
<div id="adjustModal" style="display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter:blur(3px);">
  <div style="background:#1e293b; border:1px solid rgba(255,255,255,0.1); border-radius:12px; padding:24px; width:450px; max-width:90%; box-shadow:0 10px 40px rgba(0,0,0,0.3);">
    <h3 style="margin-top:0; color:#fff; font-size:1.3rem;"><i class="fas fa-exchange-alt" style="color:#22c55e; margin-right:8px;"></i>Adjust Balance</h3>
    <p style="color:var(--text-secondary); font-size:0.9rem; margin-top:-10px; margin-bottom:20px;">Account: <strong id="adjustAccountName" style="color:#fff;"></strong> (Balance: <span id="adjustCurrentBalance"></span>)</p>
    
    <form id="adjustForm" method="POST">
        @csrf
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom:16px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Operation *</label>
                <select name="type" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
                    <option value="credit">Credit (Add Funds)</option>
                    <option value="debit">Debit (Deduct Funds)</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Amount *</label>
                <input type="number" name="amount" step="0.01" min="0.01" required style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
            </div>
        </div>
        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Description / Reason *</label>
            <input type="text" name="description" required placeholder="e.g. Manual deposit, correction" style="width:100%; padding:10px 12px; border-radius:8px; background:rgba(15,23,42,0.8); border:1px solid rgba(255,255,255,0.15); color:#fff; box-sizing:border-box;">
        </div>
        
        <div style="display:flex; gap:12px; margin-top: 24px;">
            <button type="button" onclick="document.getElementById('adjustModal').style.display='none'" style="flex:1; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.1); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600;">Cancel</button>
            <button type="submit" style="flex:1; padding:10px; border-radius:8px; border:none; background:rgba(34,197,94,0.2); color:#22c55e; border:1px solid rgba(34,197,94,0.4); cursor:pointer; font-weight:600; box-shadow:0 4px 12px rgba(34,197,94,0.15);">Confirm Update</button>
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
function openImportModal() {
    document.getElementById('importModal').style.display = 'flex';
}
function openAdjustModal(id, name, balance) {
    document.getElementById('adjustAccountName').innerText = name;
    document.getElementById('adjustCurrentBalance').innerText = balance.toFixed(2);
    document.getElementById('adjustForm').action = '/billing-accounts/' + id + '/adjust-balance';
    document.getElementById('adjustModal').style.display = 'flex';
}
</script>
@endsection