@extends('layouts.app')
@section('title', 'Invoice ' . $invoice->invoice_number)

@section('content')
<div class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 24px;">
    <div>
        <a href="{{ route('invoices.index') }}" style="color: var(--accent-blue); text-decoration: none; font-size: 0.9rem; margin-bottom: 8px; display: inline-block;"><i class="fas fa-arrow-left"></i> Back to Invoices</a>
        <h1 style="margin: 0; font-size: 2rem; color: var(--text-primary);">Invoice {{ $invoice->invoice_number }}</h1>
    </div>
    <div style="display:flex; gap: 6px; flex-wrap: wrap;">
        <a href="{{ route('invoices.print', $invoice->id) }}" target="_blank" class="btn" style="background: var(--surface-subtle); border: 1px solid var(--border-color); padding: 6px 12px; color: var(--text-primary); border-radius: 7px; font-weight: 600; text-decoration: none;"><i class="fas fa-print"></i> Print / PDF</a>
        @if($invoice->status !== 'Paid' && !$invoice->hasLateFee())
        <form action="{{ route('invoices.applyLateFee', $invoice->id) }}" method="POST" style="margin:0;">
            @csrf
            <button type="submit" class="btn" style="background: linear-gradient(135deg, #ef4444, #dc2626); border: none; padding: 6px 12px; color: white; border-radius: 7px; font-weight: 600; cursor: pointer;"><i class="fas fa-plus-circle"></i> Add Late Fee</button>
        </form>
        @endif
        @if($invoice->status !== 'Paid')
        <button class="btn btn-primary" onclick="openPaymentModal()" style="background: linear-gradient(135deg, #22c55e, #16a34a); border: none; padding: 6px 12px; color: white; border-radius: 7px; font-weight: 600; cursor: pointer;"><i class="fas fa-money-bill-wave"></i> Record Payment</button>
        @endif
    </div>
</div>

@if(session('success'))
<div style="background: rgba(34, 197, 94, 0.1); border-left: 4px solid #22c55e; padding: 12px 16px; margin-bottom: 20px; border-radius: 4px; color: #22c55e;">
    <i class="fas fa-check-circle" style="margin-right: 8px;"></i> {{ session('success') }}
</div>
@endif

@if(session('info'))
<div style="background: rgba(56, 189, 248, 0.1); border-left: 4px solid #38bdf8; padding: 12px 16px; margin-bottom: 20px; border-radius: 4px; color: var(--accent-blue);">
    <i class="fas fa-info-circle" style="margin-right: 8px;"></i> {{ session('info') }}
</div>
@endif

@if($invoice->isExpired() || $invoice->status === 'Overdue')
<div style="background: rgba(239, 68, 68, 0.12); border-left: 4px solid #ef4444; padding: 14px 18px; margin-bottom: 20px; border-radius: 8px; color: #ef4444; display: flex; align-items: center; justify-content: space-between;">
    <div>
        <i class="fas fa-exclamation-triangle" style="margin-right: 8px; font-size: 1.1rem;"></i>
        <strong>Invoice Expired & Overdue:</strong> Due date was {{ \Carbon\Carbon::parse($invoice->due_date)->format('F j, Y') }}.
        @if($invoice->hasLateFee())
            <span>Late Payment Fee has been applied to this invoice.</span>
        @endif
    </div>
    @if(!$invoice->hasLateFee() && $invoice->status !== 'Paid')
        <form action="{{ route('invoices.applyLateFee', $invoice->id) }}" method="POST" style="margin:0;">
            @csrf
            <button type="submit" class="btn" style="background: #ef4444; color: white; border: none; padding: 6px 14px; border-radius: 6px; font-weight: 600; font-size: 0.85rem; cursor: pointer;">
                Apply Late Fee (₹50)
            </button>
        </form>
    @endif
</div>
@endif

<div class="glass-card" style="padding: 16px; background: var(--card-bg); border: 1px solid var(--glass-border); border-radius: 12px;">
    
    <!-- Top Section: Company and Status -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
        <div>
            @php
                $company = \App\Models\Setting::where('group', 'company_profile')->pluck('value', 'key')->toArray();
            @endphp
            @if(isset($company['company_logo']) && $company['company_logo'])
                <img src="{{ asset($company['company_logo']) }}" alt="Company Logo" style="max-height: 60px; margin-bottom: 15px; border-radius: 6px;">
            @endif
            <h2 style="margin: 0 0 10px 0; color: var(--text-primary); font-size: 1.5rem;">{{ $company['company_name'] ?? 'NETS ISP' }}</h2>
            <div style="color: var(--text-secondary); line-height: 1.6;">
                {!! nl2br(e($company['address'] ?? '123 Internet Street, Tech City, TX 75001')) !!}<br>
                {{ $company['email'] ?? 'billing@netsisp.com' }}<br>
                {{ $company['phone'] ?? '+1 234 567 8900' }}
                @if(isset($company['tax_id']) && $company['tax_id'])<br>Tax/GST: {{ $company['tax_id'] }}@endif
            </div>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 2rem; font-weight: 800; color: rgba(255,255,255,0.2); text-transform: uppercase; margin-bottom: 10px;">INVOICE</div>
            @php
                $colors = [
                    'Paid' => ['bg' => 'rgba(34,197,94,0.1)', 'color' => '#22c55e'],
                    'Unpaid' => ['bg' => 'rgba(245,158,11,0.1)', 'color' => '#f59e0b'],
                    'Overdue' => ['bg' => 'rgba(239,68,68,0.1)', 'color' => '#ef4444'],
                    'Cancelled' => ['bg' => 'rgba(100,116,139,0.1)', 'color' => '#94a3b8'],
                ];
                $c = $colors[$invoice->status] ?? ['bg'=>'var(--surface-subtle)','color'=>'var(--text-primary)'];
            @endphp
            <div style="background: {{ $c['bg'] }}; color: {{ $c['color'] }}; padding: 6px 16px; border-radius: 20px; font-size: 0.9rem; font-weight: 700; text-transform: uppercase; display: inline-block;">
                {{ $invoice->status }}
            </div>
        </div>
    </div>

    <!-- Details Section -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 16px;">
        <div>
            <h4 style="margin: 0 0 10px 0; color: var(--text-secondary); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px;">Billed To</h4>
            <div style="color: var(--text-primary); font-size: 1.1rem; font-weight: 600; margin-bottom: 5px;">{{ $invoice->subscriber->full_name ?? 'Unknown' }}</div>
            <div style="color: var(--text-secondary); line-height: 1.6;">
                {{ $invoice->subscriber->address ?? 'No Address Provided' }}<br>
                Phone: {{ $invoice->subscriber->phone ?? 'N/A' }}<br>
                Username: {{ $invoice->subscriber->username ?? 'N/A' }}
            </div>
        </div>
        <div style="text-align: right;">
            <table style="width: 100%; border-collapse: collapse; text-align: right;">
                <tr>
                    <td style="padding: 5px 0; color: var(--text-secondary); font-weight: 600;">Invoice Number:</td>
                    <td style="padding: 5px 0; color: var(--text-primary); font-family: monospace;">{{ $invoice->invoice_number }}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; color: var(--text-secondary); font-weight: 600;">Issue Date:</td>
                    <td style="padding: 5px 0; color: var(--text-primary);">{{ \Carbon\Carbon::parse($invoice->issue_date)->format('F j, Y') }}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; color: var(--text-secondary); font-weight: 600;">Due Date:</td>
                    <td style="padding: 5px 0; color: var(--text-primary);">{{ \Carbon\Carbon::parse($invoice->due_date)->format('F j, Y') }}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 0; color: var(--text-secondary); font-weight: 600;">Billing Period / Validity:</td>
                    <td style="padding: 5px 0; color: var(--text-primary); font-weight: 600;">{{ $invoice->billing_period_range }}</td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Items Table -->
    <div style="margin-bottom: 14px; overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase;">Description</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Qty</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Unit Price</th>
                    <th style="padding: 15px 20px; border-bottom: 1px solid var(--border-color); color: var(--text-secondary); font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $item)
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 15px 20px; color: var(--text-primary);">{{ $item->description }}</td>
                    <td style="padding: 15px 20px; color: var(--text-secondary); text-align: right;">{{ $item->quantity }}</td>
                    <td style="padding: 15px 20px; color: var(--text-secondary); text-align: right;">{{ number_format($item->unit_price, 2) }}</td>
                    <td style="padding: 15px 20px; color: var(--text-primary); text-align: right; font-weight: 600;">{{ number_format($item->total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Totals -->
    @php
        $tax = \App\Models\Tax::where('is_active', true)->where('name', 'GST')->first();
        $taxPercent = $tax ? $tax->rate_percent : 18;
        $subtotal = $invoice->subtotal ?? 0;
        $taxAmount = $invoice->tax_amount ?? 0;
        $discountAmount = $invoice->discount_amount ?? 0;
        $totalAmount = $invoice->total_amount ?? ($subtotal + $taxAmount - $discountAmount);

        if ($taxAmount == 0) {
            $taxPercent = $taxPercent ?: 18;
            $taxAmount = round($subtotal * ($taxPercent / 100), 2);
            $totalAmount = $subtotal + $taxAmount - $discountAmount;
        }
    @endphp
    <div style="display: flex; justify-content: flex-end;">
        <div style="width: 300px; max-width: 100%;">
            <div style="display: flex; justify-content: space-between; padding: 6px 0; color: var(--text-secondary);">
                <span>Subtotal</span>
                <span>Rs {{ number_format($subtotal, 2) }}</span>
            </div>
            @if($discountAmount > 0)
            <div style="display: flex; justify-content: space-between; padding: 6px 0; color: #22c55e;">
                <span>Discount</span>
                <span>-Rs {{ number_format($discountAmount, 2) }}</span>
            </div>
            @endif
            <div style="display: flex; justify-content: space-between; padding: 6px 0; color: var(--text-secondary);">
                <span>Tax (GST {{ $taxPercent }}%)</span>
                <span>Rs {{ number_format($taxAmount, 2) }}</span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 10px 0 4px; border-top: 1px solid var(--border-color); color: var(--text-primary); font-size: 1.12rem; font-weight: 700; margin-top: 6px;">
                <span>Total Amount</span>
                <span style="color: var(--accent-blue);">Rs {{ number_format($totalAmount, 2) }}</span>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" style="display:none; position:fixed; z-index:10000; inset:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; padding:12px; box-sizing:border-box;">
  <div style="background:var(--card-bg); border:1px solid var(--border-color); border-radius:12px; padding:16px; width:450px; max-width:100%; max-height:92dvh; overflow-y:auto; box-shadow:0 10px 40px rgba(0,0,0,0.3); box-sizing:border-box;">
    <h3 style="margin-top:0; color:var(--text-primary); font-size:1.3rem;"><i class="fas fa-money-bill-wave" style="color:#22c55e; margin-right:8px;"></i>Record Payment</h3>
    
    @php
        $totalPaid = \App\Models\Payment::where('invoice_id', $invoice->id)->sum('amount');
        $balanceDue = max(0, $invoice->total_amount - $totalPaid);
    @endphp

    <div style="margin-bottom: 20px; padding: 12px; background: var(--surface-subtle); border-radius: 8px; border: 1px solid var(--border-color);">
        <div style="display: flex; justify-content: space-between; color: var(--text-secondary); margin-bottom: 5px;">
            <span>Invoice Total:</span>
            <span>Rs {{ number_format($invoice->total_amount, 2) }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; color: var(--text-secondary); margin-bottom: 5px;">
            <span>Already Paid:</span>
            <span style="color: #22c55e;">Rs {{ number_format($totalPaid, 2) }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; color: var(--text-primary); font-weight: 700; margin-top: 5px; padding-top: 5px; border-top: 1px solid var(--border-color);">
            <span>Balance Due:</span>
            <span style="color: #ef4444;">Rs {{ number_format($balanceDue, 2) }}</span>
        </div>
    </div>

    <form action="{{ route('payments.store') }}" method="POST">
        @csrf
        <input type="hidden" name="subscriber_id" value="{{ $invoice->subscriber_id }}">
        <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
        
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom:16px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Date *</label>
                <input type="date" name="date" required value="{{ date('Y-m-d') }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Amount *</label>
                <input type="number" name="amount" required step="0.01" max="{{ $balanceDue }}" value="{{ $balanceDue }}" style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid rgba(34,197,94,0.3); color:var(--text-primary); box-sizing:border-box;">
            </div>
        </div>
        
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom:16px;">
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Payment Method *</label>
                <select name="payment_method" required style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); box-sizing:border-box;">
                    <option value="Cash">Cash</option>
                    <option value="UPI">UPI</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Credit Card">Credit Card</option>
                    <option value="Gateway">Gateway</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Reference #</label>
                <input type="text" name="reference_number" placeholder="Txn ID, Check #..." style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); box-sizing:border-box;">
            </div>
        </div>

        <div style="margin-bottom:16px;">
            <label style="display:block; font-size:.85rem; color:var(--text-secondary); margin-bottom:6px;">Deposit Into Account (Accounting) *</label>
            <select name="deposit_account_id" required style="width:100%; padding:10px 12px; border-radius:8px; background:var(--card-bg); border:1px solid var(--border-color); color:var(--text-primary); box-sizing:border-box;">
                <option value="">-- Select Bank/Cash Account --</option>
                @foreach($depositAccounts ?? [] as $acc)
                    <option value="{{ $acc->id }}">{{ $acc->name }} (Balance: Rs {{ number_format($acc->current_balance, 2) }})</option>
                @endforeach
            </select>
            <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 4px;">This will automatically generate a Receipt Voucher.</div>
        </div>

        <div style="display:flex; gap:12px; margin-top: 24px;">
            <button type="button" onclick="document.getElementById('paymentModal').style.display='none'" style="flex:1; padding:10px; border-radius:8px; border:1px solid var(--border-color); background:transparent; color:var(--text-secondary); cursor:pointer; font-weight:600;">Cancel</button>
            <button type="submit" style="flex:1; padding:10px; border-radius:8px; border:none; background:linear-gradient(135deg, #22c55e, #16a34a); color:#fff; cursor:pointer; font-weight:600; box-shadow:0 4px 12px rgba(34,197,94,0.3);">Process Payment</button>
        </div>
    </form>
  </div>
</div>

@endsection

@section('scripts')
<script>
function openPaymentModal() {
    document.getElementById('paymentModal').style.display = 'flex';
}
</script>
@endsection
