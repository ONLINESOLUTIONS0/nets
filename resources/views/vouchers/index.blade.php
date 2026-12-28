@extends('layouts.app')
@section('title', 'Vouchers & Journal Entries')

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 2rem; color: var(--text-primary);">Vouchers & Journals</h1>
        <p style="color: var(--text-secondary); margin-top: 5px;">Double-entry bookkeeping and transactions</p>
    </div>
    <div style="display:flex; gap: 12px;">
        <a href="{{ route('chart-of-accounts.index') }}" class="btn" style="background: var(--surface-subtle); border: 1px solid var(--border-color); padding: 10px 20px; color: var(--text-primary); border-radius: 8px; font-weight: 600;"><i class="fas fa-sitemap" style="margin-right: 8px;"></i> Chart of Accounts</a>
        <button class="btn btn-primary" onclick="openAddModal()" style="background: linear-gradient(135deg, #22c55e, #16a34a); border: none; padding: 10px 20px; color: white; border-radius: 8px; font-weight: 600;"><i class="fas fa-plus" style="margin-right: 8px;"></i> Create Voucher</button>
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

<div class="glass-card" style="padding: 0; overflow: hidden; background: var(--card-bg); border: 1px solid var(--glass-border); border-radius: 12px;">
    <div style="padding: 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0; font-size: 16px; font-weight: 600;">Transaction Log</h3>
        <span class="badge" style="background: rgba(56, 189, 248, 0.1); color: var(--accent-blue); padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">{{ $vouchers->total() }} Vouchers</span>
    </div>
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Date / Voucher</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Type</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Narration & Entries</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Total Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vouchers as $voucher)
                <tr style="border-bottom: 1px solid var(--border-color); transition: 0.2s;" onmouseover="this.style.background='var(--card-bg-hover)'" onmouseout="this.style.background='transparent'">
                    <td style="padding: 15px 20px; vertical-align: top;">
                        <div style="font-weight: 600; color: var(--text-primary);">{{ $voucher->date }}</div>
                        <div style="font-size: 0.85rem; font-family: monospace; color: var(--accent-blue); margin-top: 4px;">{{ $voucher->voucher_number }}</div>
                    </td>
                    <td style="padding: 15px 20px; vertical-align: top;">
                        <span style="background: var(--surface-subtle); color: var(--text-primary); padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;">{{ $voucher->type }}</span>
                    </td>
                    <td style="padding: 15px 20px; vertical-align: top;">
                        <div style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 8px;">{{ $voucher->narration ?: 'No narration' }}</div>
                        <div style="background: var(--surface-subtle); border-radius: 6px; padding: 10px; font-family: monospace; font-size: 0.8rem;">
                            @foreach($voucher->journalEntries as $entry)
                                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                                    <span style="color: var(--text-secondary);">{{ $entry->account->code }} - {{ $entry->account->name }}</span>
                                    <span>
                                        @if($entry->debit > 0)
                                            <span style="color: #ef4444; display: inline-block; width: 80px; text-align: right;">Dr {{ number_format($entry->debit, 2) }}</span>
                                        @else
                                            <span style="color: #22c55e; display: inline-block; width: 80px; text-align: right;">Cr {{ number_format($entry->credit, 2) }}</span>
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </td>
                    <td style="padding: 15px 20px; text-align: right; vertical-align: top; font-family: monospace; font-size: 1.1rem; font-weight: 700; color: var(--text-primary);">
                        {{ number_format($voucher->total_amount, 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" style="padding: 40px; text-align: center; color: var(--text-secondary);">
                        <i class="fas fa-book" style="font-size: 32px; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No vouchers have been recorded yet.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($vouchers->hasPages())
    <div style="padding: 15px 20px; border-top: 1px solid var(--border-color);">
        {{ $vouchers->links() }}
    </div>
    @endif
</div>

<!-- Add Modal -->
<div id="addModal" style="display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center;">
  <div style="background:var(--card-bg); border:1px solid var(--border-color); border-radius:12px; padding:24px; width:700px; max-width:95%; max-height: 90vh; overflow-y: auto; box-shadow:0 10px 40px rgba(0,0,0,0.3);">
    <h3 style="margin-top:0; color:var(--text-primary); font-size:1.3rem;"><i class="fas fa-book" style="color:#22c55e; margin-right:8px;"></i>Create Voucher</h3>
    <form action="{{ route('vouchers.store') }}" method="POST">
        @csrf
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom:16px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Date *</label>
                <input type="date" name="date" required value="{{ date('Y-m-d') }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Voucher Type *</label>
                <select name="type" required style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); box-sizing:border-box;">
                    <option value="Journal">Journal Voucher</option>
                    <option value="Payment">Payment</option>
                    <option value="Receipt">Receipt</option>
                    <option value="Contra">Contra</option>
                    <option value="Expense">Expense</option>
                </select>
            </div>
        </div>
        
        <div style="margin-bottom:24px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Narration</label>
            <input type="text" name="narration" placeholder="Details about this transaction..." style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); box-sizing:border-box;">
        </div>

        <h4 style="margin: 0 0 10px 0; color: var(--text-primary); font-size: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Journal Entries</h4>
        <div id="entries-container">
            <!-- Row 1 -->
            <div class="entry-row" style="display:flex; gap: 10px; margin-bottom: 10px; align-items: center;">
                <select name="entries[0][chart_of_account_id]" required style="flex:2; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); box-sizing:border-box;">
                    <option value="">-- Select Account --</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }} ({{ $acc->type }})</option>
                    @endforeach
                </select>
                <input type="number" name="entries[0][debit]" placeholder="Debit" value="0" step="0.01" min="0" required onchange="calculateTotals()" style="flex:1; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid rgba(239,68,68,0.3); color:var(--text-primary); box-sizing:border-box;">
                <input type="number" name="entries[0][credit]" placeholder="Credit" value="0" step="0.01" min="0" required onchange="calculateTotals()" style="flex:1; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid rgba(34,197,94,0.3); color:var(--text-primary); box-sizing:border-box;">
            </div>
            <!-- Row 2 -->
            <div class="entry-row" style="display:flex; gap: 10px; margin-bottom: 10px; align-items: center;">
                <select name="entries[1][chart_of_account_id]" required style="flex:2; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); box-sizing:border-box;">
                    <option value="">-- Select Account --</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }} ({{ $acc->type }})</option>
                    @endforeach
                </select>
                <input type="number" name="entries[1][debit]" placeholder="Debit" value="0" step="0.01" min="0" required onchange="calculateTotals()" style="flex:1; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid rgba(239,68,68,0.3); color:var(--text-primary); box-sizing:border-box;">
                <input type="number" name="entries[1][credit]" placeholder="Credit" value="0" step="0.01" min="0" required onchange="calculateTotals()" style="flex:1; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid rgba(34,197,94,0.3); color:var(--text-primary); box-sizing:border-box;">
            </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-top: 10px; padding: 10px; background: var(--surface-subtle); border-radius: 8px;">
            <button type="button" onclick="addEntryRow()" style="padding: 6px 12px; background: var(--surface-subtle); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 6px; cursor: pointer; font-size: 0.85rem;"><i class="fas fa-plus"></i> Add Line</button>
            <div style="font-family: monospace; font-size: 1.1rem; color: var(--text-primary);">
                Total Dr: <span id="totalDr" style="color:#ef4444; margin-right: 15px;">0.00</span> 
                Total Cr: <span id="totalCr" style="color:#22c55e;">0.00</span>
            </div>
        </div>

        <div style="display:flex; gap:12px; margin-top: 24px;">
            <button type="button" onclick="document.getElementById('addModal').style.display='none'" style="flex:1; padding:10px; border-radius:8px; border:1px solid var(--border-color); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600;">Cancel</button>
            <button type="submit" id="saveVoucherBtn" disabled style="flex:1; padding:10px; border-radius:8px; border:none; background:rgba(34,197,94,0.3); color:rgba(255,255,255,0.5); cursor:not-allowed; font-weight:600;">Save Voucher (Unbalanced)</button>
        </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
var entryCount = 2;

function openAddModal() {
    document.getElementById('addModal').style.display = 'flex';
    calculateTotals();
}

function addEntryRow() {
    const container = document.getElementById('entries-container');
    const firstRow = container.querySelector('.entry-row').cloneNode(true);
    
    // Update names and reset values
    const selects = firstRow.querySelectorAll('select');
    selects[0].name = `entries[${entryCount}][chart_of_account_id]`;
    selects[0].value = '';
    
    const inputs = firstRow.querySelectorAll('input');
    inputs[0].name = `entries[${entryCount}][debit]`;
    inputs[0].value = '0';
    inputs[1].name = `entries[${entryCount}][credit]`;
    inputs[1].value = '0';
    
    container.appendChild(firstRow);
    entryCount++;
}

function calculateTotals() {
    let dr = 0;
    let cr = 0;
    
    document.querySelectorAll('input[name*="[debit]"]').forEach(i => {
        dr += parseFloat(i.value || 0);
    });
    
    document.querySelectorAll('input[name*="[credit]"]').forEach(i => {
        cr += parseFloat(i.value || 0);
    });
    
    document.getElementById('totalDr').innerText = dr.toFixed(2);
    document.getElementById('totalCr').innerText = cr.toFixed(2);
    
    const btn = document.getElementById('saveVoucherBtn');
    if (dr > 0 && Math.abs(dr - cr) < 0.01) {
        btn.disabled = false;
        btn.style.background = 'linear-gradient(135deg, #22c55e, #16a34a)';
        btn.style.color = '#fff';
        btn.style.cursor = 'pointer';
        btn.style.boxShadow = '0 4px 12px rgba(34,197,94,0.3)';
        btn.innerText = 'Save Voucher';
    } else {
        btn.disabled = true;
        btn.style.background = 'rgba(34,197,94,0.3)';
        btn.style.color = 'rgba(255,255,255,0.5)';
        btn.style.cursor = 'not-allowed';
        btn.style.boxShadow = 'none';
        btn.innerText = 'Save Voucher (Unbalanced)';
    }
}
</script>
@endsection
