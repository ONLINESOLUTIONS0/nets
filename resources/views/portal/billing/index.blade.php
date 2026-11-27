@extends('portal.layouts.app')

@section('content')
<style>
.billing-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 24px;
    margin-bottom: 32px;
}

.mobile-history-list {
    display: none;
}
.desktop-history-table {
    display: table;
}

@media (max-width: 768px) {
    .billing-header {
        margin-bottom: 16px !important;
    }
    .billing-header h2 {
        font-size: 1.4rem !important;
    }
    .billing-grid {
        grid-template-columns: 1fr !important;
        gap: 20px;
    }
    .desktop-history-table {
        display: none !important;
    }
    .mobile-history-list {
        display: flex !important;
        flex-direction: column;
        gap: 12px;
    }
    .mobile-history-card {
        background: rgba(0, 0, 0, 0.25);
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
}
</style>

<div class="billing-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h2 style="margin:0; font-size:1.8rem; font-weight:700;">Billing & Payments</h2>
        <div style="color:var(--text-secondary); margin-top:4px; font-size:0.92rem;">Manage your invoices and recharge your account.</div>
    </div>
</div>

@if(session('success'))
    <div style="background:rgba(16, 185, 129, 0.12); border-left:4px solid var(--success); padding:16px 20px; border-radius:12px; margin-bottom:24px; color:#fff; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
        <div style="display:flex; align-items:center; gap:12px;">
            <i class="fas fa-check-circle" style="font-size:1.6rem; color:var(--success);"></i>
            <div>
                <div style="font-weight:700; font-size:1.05rem; color:var(--success);">Payment Successful!</div>
                <div style="color:var(--text-secondary); font-size:0.9rem; margin-top:2px;">{{ session('success') }}</div>
            </div>
        </div>
        @if(session('latest_payment_id'))
            <a href="{{ route('portal.billing.receipt.print', session('latest_payment_id')) }}" target="_blank" class="btn" style="background:linear-gradient(135deg, #10b981, #059669); color:#fff; padding:10px 18px; border-radius:8px; font-weight:600; font-size:0.9rem; text-decoration:none; display:inline-flex; align-items:center; gap:8px; box-shadow:0 4px 12px rgba(16,185,129,0.3);">
                <i class="fas fa-print"></i> Print Payment Receipt
            </a>
        @endif
    </div>
@endif

@if(session('error'))
    <div style="background:rgba(239, 68, 68, 0.1); border-left:4px solid var(--danger); padding:16px; border-radius:8px; margin-bottom:24px; color:#fca5a5;">
        <i class="fas fa-exclamation-triangle" style="margin-right:8px;"></i> {{ session('error') }}
    </div>
@endif

<div class="billing-grid">
    
    <!-- Recharge / Pay Now Card -->
    <div class="card" style="margin-bottom:0; background:linear-gradient(135deg, rgba(30,41,59,0.9), rgba(15,23,42,0.9)); border:1px solid rgba(56, 189, 248, 0.35);">
        <h3 style="margin-top:0; font-size:1.2rem; display:flex; align-items:center; gap:10px; font-weight:700;">
            <i class="fas fa-wallet" style="color:var(--accent-blue);"></i> Recharge Account
        </h3>
        <p style="color:var(--text-secondary); font-size:0.9rem; margin-bottom:20px;">
            Renew your <strong>{{ $subscriber->plan_name ?? ($subscriber->plan->plan_name ?? 'N/A') }}</strong> plan before it expires.
        </p>
        
        <div style="background:rgba(0,0,0,0.25); padding:16px; border-radius:14px; margin-bottom:20px; border:1px solid rgba(255,255,255,0.05);">
            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                <span style="color:var(--text-secondary);">Plan Price</span>
                <span style="font-weight:600;">₹{{ number_format($subscriber->monthly_price, 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                <span style="color:var(--text-secondary);">Tax & Fees (GST)</span>
                <span style="font-weight:600;">₹{{ number_format($taxAmount, 2) }}</span>
            </div>
            <hr style="border:none; border-top:1px dashed rgba(255,255,255,0.1); margin:12px 0;">
            <div style="display:flex; justify-content:space-between; font-size:1.2rem;">
                <span style="color:#fff; font-weight:600;">Total Amount</span>
                <span style="color:var(--success); font-weight:700;">₹{{ number_format($totalAmount, 2) }}</span>
            </div>
        </div>

        <form action="{{ route('portal.billing.pay') }}" method="POST">
            @csrf
            <input type="hidden" name="amount" value="{{ $totalAmount }}">
            
            @if(!empty($activeGateways) && $subscriber->monthly_price > 0)
                <div style="display:flex; flex-direction:column; gap:12px; margin-top:8px;">
                    <label style="display:block; font-size:0.85rem; color:var(--text-secondary); margin-bottom:2px; font-weight:600;">Choose Payment Gateway:</label>
                    
                    @foreach($activeGateways as $gKey => $gInfo)
                        @php
                            $bgStyle = 'linear-gradient(135deg, #0284c7, #2563eb)';
                            $iconClass = 'fas fa-shield-alt';
                            $badgeText = 'UPI, Cards, Netbanking';
                            
                            if ($gKey === 'razorpay') {
                                $bgStyle = 'linear-gradient(135deg, #0253cc, #1d4ed8)';
                                $iconClass = 'fas fa-bolt';
                                $badgeText = 'UPI, Cards, Netbanking, QR';
                            } elseif ($gKey === 'cashfree') {
                                $bgStyle = 'linear-gradient(135deg, #ea580c, #c2410c)';
                                $iconClass = 'fas fa-credit-card';
                                $badgeText = 'UPI AutoPay, Cards, Wallets';
                            } elseif ($gKey === 'payu') {
                                $bgStyle = 'linear-gradient(135deg, #65a30d, #4d7c0f)';
                                $iconClass = 'fas fa-lock';
                                $badgeText = 'PayU Express, Netbanking';
                            }
                        @endphp
                        
                        <button type="submit" name="gateway_type" value="{{ $gKey }}" class="btn" style="width:100%; background:{{ $bgStyle }}; color:#fff; border:none; padding:14px 16px; border-radius:12px; font-weight:600; font-size:0.95rem; cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:10px; box-shadow:0 4px 14px rgba(0,0,0,0.25); transition:transform 0.15s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <div style="width:36px; height:36px; background:rgba(255,255,255,0.2); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:1.1rem;">
                                    <i class="{{ $iconClass }}"></i>
                                </div>
                                <div style="text-align:left;">
                                    <div style="font-weight:700; color:#fff; font-size:1rem;">Pay with {{ $gInfo['label'] }}</div>
                                    <div style="font-size:0.78rem; opacity:0.85; font-weight:normal;">{{ $badgeText }}</div>
                                </div>
                            </div>
                            <i class="fas fa-arrow-right" style="opacity:0.8;"></i>
                        </button>
                    @endforeach
                </div>
            @else
                <button type="button" disabled style="width:100%; background:rgba(255,255,255,0.05); color:var(--text-secondary); border:1px solid rgba(255,255,255,0.1); padding:14px; border-radius:12px; font-weight:600; font-size:1rem; cursor:not-allowed; display:flex; align-items:center; justify-content:center; gap:10px;">
                    <i class="fas fa-times-circle"></i> Payments Unavailable
                </button>
                <div style="text-align:center; margin-top:10px; font-size:0.8rem; color:var(--warning);">
                    Payment gateway is not configured or amount is 0.
                </div>
            @endif
        </form>
    </div>

    <!-- Recent Payments & Invoices Tabs -->
    <div class="card" style="margin-bottom:0; padding:0; overflow:hidden;">
        <div style="display:flex; border-bottom:1px solid rgba(255,255,255,0.05); background:rgba(0,0,0,0.2);">
            <button onclick="switchTab('payments')" id="tabBtn-payments" style="flex:1; background:transparent; color:#fff; border:none; padding:16px; cursor:pointer; font-weight:600; font-size:0.95rem; border-bottom:2px solid var(--accent-blue);">Payment History</button>
            <button onclick="switchTab('invoices')" id="tabBtn-invoices" style="flex:1; background:transparent; color:var(--text-secondary); border:none; padding:16px; cursor:pointer; font-weight:600; font-size:0.95rem; border-bottom:2px solid transparent;">Invoices</button>
        </div>

        <!-- Payments Tab -->
        <div id="tab-payments" style="padding:20px; display:block;">
            @if(count($payments) > 0)
                <!-- Desktop Table View -->
                <table class="desktop-history-table" style="width:100%; border-collapse:collapse; font-size:0.9rem;">
                    <thead>
                        <tr style="color:var(--text-secondary); border-bottom:1px solid rgba(255,255,255,0.1);">
                            <th style="padding:12px 8px; text-align:left; font-weight:500;">Date</th>
                            <th style="padding:12px 8px; text-align:left; font-weight:500;">Receipt / Ref</th>
                            <th style="padding:12px 8px; text-align:left; font-weight:500;">Method</th>
                            <th style="padding:12px 8px; text-align:right; font-weight:500;">Amount</th>
                            <th style="padding:12px 8px; text-align:right; font-weight:500;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                        <tr style="border-bottom:1px solid rgba(255,255,255,0.05);">
                            <td style="padding:16px 8px;">{{ \Carbon\Carbon::parse($payment->date)->format('d M, Y') }}</td>
                            <td style="padding:16px 8px; font-family:monospace; color:var(--accent-blue);">
                                <div>{{ $payment->receipt_number ?? 'REC-N/A' }}</div>
                                @if(!empty($payment->reference_number))
                                    <div style="font-size:0.75rem; color:var(--text-secondary);">{{ $payment->reference_number }}</div>
                                @endif
                            </td>
                            <td style="padding:16px 8px;">
                                <span style="background:rgba(255,255,255,0.1); padding:4px 8px; border-radius:4px; font-size:0.8rem;">
                                    {{ $payment->payment_method ?? 'Unknown' }}
                                </span>
                            </td>
                            <td style="padding:16px 8px; text-align:right; font-weight:600; color:var(--success);">₹{{ number_format($payment->amount, 2) }}</td>
                            <td style="padding:16px 8px; text-align:right;">
                                <a href="{{ route('portal.billing.receipt.print', $payment->id) }}" target="_blank" class="btn" style="background:rgba(56,189,248,0.15); color:var(--accent-blue); border:1px solid rgba(56,189,248,0.3); padding:6px 12px; border-radius:6px; font-size:0.8rem; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:4px;" title="Print Official Receipt">
                                    <i class="fas fa-print"></i> Print Receipt
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <!-- Mobile Card List View -->
                <div class="mobile-history-list">
                    @foreach($payments as $payment)
                    <div class="mobile-history-card">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <div style="font-size:0.8rem; color:var(--text-secondary);">
                                <i class="fas fa-calendar-alt" style="margin-right:4px;"></i> {{ \Carbon\Carbon::parse($payment->date)->format('d M, Y') }}
                            </div>
                            <span style="background:rgba(16,185,129,0.15); color:var(--success); padding:3px 8px; border-radius:12px; font-size:0.75rem; font-weight:700;">
                                ✓ PAID
                            </span>
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <div style="font-weight:700; font-family:monospace; color:var(--accent-blue); font-size:0.95rem;">
                                    {{ $payment->receipt_number ?? 'REC-N/A' }}
                                </div>
                                <div style="font-size:0.78rem; color:var(--text-secondary); margin-top:2px;">
                                    {{ $payment->payment_method ?? 'Gateway' }} • {{ $payment->reference_number ?? '' }}
                                </div>
                            </div>
                            <div style="font-size:1.15rem; font-weight:700; color:var(--success);">
                                ₹{{ number_format($payment->amount, 2) }}
                            </div>
                        </div>

                        <div style="border-top:1px dashed rgba(255,255,255,0.08); padding-top:10px;">
                            <a href="{{ route('portal.billing.receipt.print', $payment->id) }}" target="_blank" class="btn" style="background:rgba(56,189,248,0.15); color:var(--accent-blue); border:1px solid rgba(56,189,248,0.3); padding:10px; border-radius:10px; font-size:0.85rem; font-weight:600; text-decoration:none; display:flex; align-items:center; justify-content:center; gap:6px; width:100%;">
                                <i class="fas fa-print"></i> Print Official Receipt
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div style="text-align:center; padding:40px 20px; color:var(--text-secondary);">
                    <i class="fas fa-receipt" style="font-size:3rem; opacity:0.3; margin-bottom:16px;"></i>
                    <p>No payment history found.</p>
                </div>
            @endif
        </div>

        <!-- Invoices Tab -->
        <div id="tab-invoices" style="padding:20px; display:none;">
            @if(count($invoices) > 0)
                <!-- Desktop Table View -->
                <table class="desktop-history-table" style="width:100%; border-collapse:collapse; font-size:0.9rem;">
                    <thead>
                        <tr style="color:var(--text-secondary); border-bottom:1px solid rgba(255,255,255,0.1);">
                            <th style="padding:12px 8px; text-align:left; font-weight:500;">Invoice #</th>
                            <th style="padding:12px 8px; text-align:left; font-weight:500;">Issue Date</th>
                            <th style="padding:12px 8px; text-align:center; font-weight:500;">Status</th>
                            <th style="padding:12px 8px; text-align:right; font-weight:500;">Amount</th>
                            <th style="padding:12px 8px; text-align:right; font-weight:500;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $invoice)
                        <tr style="border-bottom:1px solid rgba(255,255,255,0.05);">
                            <td style="padding:16px 8px; font-weight:600;">{{ $invoice->invoice_number }}</td>
                            <td style="padding:16px 8px;">{{ \Carbon\Carbon::parse($invoice->issue_date)->format('d M, Y') }}</td>
                            <td style="padding:16px 8px; text-align:center;">
                                @if(strtolower($invoice->status) === 'paid')
                                    <span style="color:var(--success); font-weight:600;"><i class="fas fa-check-circle"></i> Paid</span>
                                @elseif(strtolower($invoice->status) === 'unpaid')
                                    <span style="color:#f59e0b; font-weight:600;"><i class="fas fa-clock"></i> Unpaid</span>
                                @else
                                    <span style="color:#ef4444; font-weight:600;"><i class="fas fa-exclamation-circle"></i> Overdue</span>
                                @endif
                            </td>
                            <td style="padding:16px 8px; text-align:right; font-weight:600;">₹{{ number_format($invoice->total_amount, 2) }}</td>
                            <td style="padding:16px 8px; text-align:right;">
                                <div style="display:flex; align-items:center; justify-content:flex-end; gap:8px;">
                                    <a href="{{ route('portal.billing.invoice.show', $invoice->id) }}" target="_blank" class="btn" style="background:rgba(255,255,255,0.08); color:#fff; border:1px solid rgba(255,255,255,0.15); padding:6px 10px; border-radius:6px; font-size:0.8rem; font-weight:500; text-decoration:none;" title="View Invoice">
                                        <i class="fas fa-eye" style="margin-right:4px;"></i> View
                                    </a>
                                    <a href="{{ route('portal.billing.invoice.print', $invoice->id) }}" target="_blank" class="btn" style="background:rgba(139,92,246,0.15); color:#a78bfa; border:1px solid rgba(139,92,246,0.3); padding:6px 10px; border-radius:6px; font-size:0.8rem; font-weight:500; text-decoration:none;" title="Print PDF Invoice">
                                        <i class="fas fa-print" style="margin-right:4px;"></i> Print
                                    </a>
                                    @if(strtolower($invoice->status) !== 'paid')
                                        <form action="{{ route('portal.billing.pay') }}" method="POST" style="margin:0; display:inline-block;">
                                            @csrf
                                            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                                            <button type="submit" class="btn" style="background:rgba(56,189,248,0.15); color:var(--accent-blue); border:1px solid rgba(56,189,248,0.3); padding:6px 12px; border-radius:6px; font-size:0.8rem; font-weight:600; cursor:pointer;" {{ empty($activeGateways) ? 'disabled' : '' }}>
                                                <i class="fas fa-credit-card" style="margin-right:4px;"></i> Pay Now
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <!-- Mobile Card List View -->
                <div class="mobile-history-list">
                    @foreach($invoices as $invoice)
                    <div class="mobile-history-card">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <div style="font-weight:700; color:#fff; font-size:0.95rem;">
                                {{ $invoice->invoice_number }}
                            </div>
                            @if(strtolower($invoice->status) === 'paid')
                                <span style="color:var(--success); font-weight:700; font-size:0.8rem;"><i class="fas fa-check-circle"></i> Paid</span>
                            @elseif(strtolower($invoice->status) === 'unpaid')
                                <span style="color:#f59e0b; font-weight:700; font-size:0.8rem;"><i class="fas fa-clock"></i> Unpaid</span>
                            @else
                                <span style="color:#ef4444; font-weight:700; font-size:0.8rem;"><i class="fas fa-exclamation-circle"></i> Overdue</span>
                            @endif
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <div style="font-size:0.8rem; color:var(--text-secondary);">
                                Issue Date: {{ \Carbon\Carbon::parse($invoice->issue_date)->format('d M, Y') }}
                            </div>
                            <div style="font-size:1.15rem; font-weight:700; color:var(--text-primary);">
                                ₹{{ number_format($invoice->total_amount, 2) }}
                            </div>
                        </div>

                        <div style="border-top:1px dashed rgba(255,255,255,0.08); padding-top:10px; display:flex; gap:8px;">
                            <a href="{{ route('portal.billing.invoice.show', $invoice->id) }}" target="_blank" class="btn" style="background:rgba(255,255,255,0.08); color:#fff; border:1px solid rgba(255,255,255,0.15); padding:8px 12px; border-radius:8px; font-size:0.82rem; text-decoration:none; flex:1; text-align:center; font-weight:600;">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <a href="{{ route('portal.billing.invoice.print', $invoice->id) }}" target="_blank" class="btn" style="background:rgba(139,92,246,0.15); color:#a78bfa; border:1px solid rgba(139,92,246,0.3); padding:8px 12px; border-radius:8px; font-size:0.82rem; text-decoration:none; flex:1; text-align:center; font-weight:600;">
                                <i class="fas fa-print"></i> Print
                            </a>
                            @if(strtolower($invoice->status) !== 'paid')
                                <form action="{{ route('portal.billing.pay') }}" method="POST" style="margin:0; flex:1;">
                                    @csrf
                                    <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                                    <button type="submit" class="btn" style="width:100%; background:rgba(56,189,248,0.15); color:var(--accent-blue); border:1px solid rgba(56,189,248,0.3); padding:8px 12px; border-radius:8px; font-size:0.82rem; font-weight:600; cursor:pointer;" {{ empty($activeGateways) ? 'disabled' : '' }}>
                                        <i class="fas fa-credit-card"></i> Pay
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>

                @if($totalOutstanding > 0)
                <div style="margin-top:24px; background:linear-gradient(135deg, rgba(239, 68, 68, 0.12), rgba(15,23,42,0.95)); border:1px solid rgba(239, 68, 68, 0.3); border-radius:14px; padding:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
                    <div>
                        <div style="color:var(--text-secondary); font-size:0.85rem; text-transform:uppercase; letter-spacing:0.5px; font-weight:600;">Total Outstanding Balance</div>
                        <div style="color:#ef4444; font-size:1.6rem; font-weight:700; margin-top:4px;">
                            ₹{{ number_format($totalOutstanding, 2) }}
                            <span style="font-size:0.85rem; color:var(--text-secondary); font-weight:normal; margin-left:8px;">({{ count($unpaidInvoices) }} unpaid/overdue bill{{ count($unpaidInvoices) > 1 ? 's' : '' }})</span>
                        </div>
                    </div>
                    <form action="{{ route('portal.billing.pay') }}" method="POST" style="margin:0; width:100%;">
                        @csrf
                        <input type="hidden" name="pay_all_outstanding" value="1">
                        <button type="submit" class="btn" style="width:100%; background:linear-gradient(135deg, #ef4444, #dc2626); color:#fff; border:none; padding:14px; border-radius:12px; font-weight:600; font-size:0.95rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; box-shadow:0 4px 15px rgba(239,68,68,0.3);" {{ empty($activeGateways) ? 'disabled' : '' }}>
                            <i class="fas fa-lock"></i> Pay Total Outstanding (₹{{ number_format($totalOutstanding, 2) }})
                        </button>
                    </form>
                </div>
                @endif
            @else
                <div style="text-align:center; padding:40px 20px; color:var(--text-secondary);">
                    <i class="fas fa-file-invoice" style="font-size:3rem; opacity:0.3; margin-bottom:16px;"></i>
                    <p>No invoices generated yet.</p>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
function switchTab(tabId) {
    document.getElementById('tab-payments').style.display = 'none';
    document.getElementById('tab-invoices').style.display = 'none';
    
    document.getElementById('tabBtn-payments').style.color = 'var(--text-secondary)';
    document.getElementById('tabBtn-payments').style.borderBottomColor = 'transparent';
    
    document.getElementById('tabBtn-invoices').style.color = 'var(--text-secondary)';
    document.getElementById('tabBtn-invoices').style.borderBottomColor = 'transparent';
    
    document.getElementById('tab-' + tabId).style.display = 'block';
    document.getElementById('tabBtn-' + tabId).style.color = '#fff';
    document.getElementById('tabBtn-' + tabId).style.borderBottomColor = 'var(--accent-blue)';
}
</script>
@endpush
@endsection
