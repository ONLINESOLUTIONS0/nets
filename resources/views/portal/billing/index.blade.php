@extends('portal.layouts.app')

@section('content')
<style>
.billing-grid {
    display: grid;
    grid-template-columns: 1fr 1.8fr;
    gap: 10px;
    margin-bottom: 10px;
}
.mobile-history-list { display: none; }
.desktop-history-table { display: table; width: 100%; border-collapse: collapse; font-size: 0.82rem; }
@media (max-width: 768px) {
    .billing-grid { grid-template-columns: 1fr; gap: 8px; }
    .desktop-history-table { display: none; }
    .mobile-history-list { display: flex; flex-direction: column; gap: 6px; }
}
</style>

<div class="portal-page-header">
    <div>
        <h2>Billing &amp; Payments</h2>
        <p>Manage invoices, receipts, and quick plan renewals.</p>
    </div>
</div>

@if(session('success'))
    <div class="card" style="background:rgba(16, 185, 129, 0.12); border-left:4px solid #10b981; padding:14px 16px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div style="display:flex; align-items:center; gap:10px;">
            <i class="fas fa-check-circle" style="font-size:1.35rem; color:#10b981;"></i>
            <div>
                <div style="font-weight:700; color:#10b981;">Payment Successful!</div>
                <div style="color:var(--text-secondary); font-size:0.85rem;">{{ session('success') }}</div>
            </div>
        </div>
        @if(session('latest_payment_id'))
            <a href="{{ route('portal.billing.receipt.print', session('latest_payment_id')) }}" target="_blank" class="btn" style="background:#10b981; color:#fff; text-decoration:none; border-radius:10px;">
                <i class="fas fa-print"></i> Print Receipt
            </a>
        @endif
    </div>
@endif

@if(session('error'))
    <div style="background:rgba(239, 68, 68, 0.12); border-left:4px solid #ef4444; padding:14px 16px; border-radius:12px; margin-bottom:16px; color:#ef4444;">
        <i class="fas fa-exclamation-triangle" style="margin-right:6px;"></i> {{ session('error') }}
    </div>
@endif

<div class="billing-grid">
    <!-- Recharge Card -->
    <div class="card" style="margin-bottom:0; border:1px solid var(--accent-blue);">
        <h3 style="margin-top:0; margin-bottom:6px; font-size:1.1rem; display:flex; align-items:center; gap:8px; color:var(--text-primary);">
            <i class="fas fa-wallet" style="color:var(--accent-blue);"></i> Recharge Account
        </h3>
        <p style="color:var(--text-secondary); font-size:0.86rem; margin-bottom:16px;">
            Renew <strong>{{ $subscriber->plan_name ?? ($subscriber->plan->plan_name ?? 'N/A') }}</strong>
        </p>

        <div class="portal-surface" style="padding:14px; margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.88rem;">
                <span style="color:var(--text-secondary);">Plan Price</span>
                <span style="font-weight:700; color:var(--text-primary);">₹{{ number_format($subscriber->monthly_price, 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.88rem;">
                <span style="color:var(--text-secondary);">Tax &amp; Fees (GST)</span>
                <span style="font-weight:700; color:var(--text-primary);">₹{{ number_format($taxAmount, 2) }}</span>
            </div>
            <hr style="border:none; border-top:1px dashed var(--border-color); margin:10px 0;">
            <div style="display:flex; justify-content:space-between; font-size:1.15rem; align-items:center;">
                <span style="color:var(--text-primary); font-weight:700;">Total</span>
                <span style="color:#10b981; font-weight:800;">₹{{ number_format($totalAmount, 2) }}</span>
            </div>
        </div>

        <form action="{{ route('portal.billing.pay') }}" method="POST">
            @csrf
            <input type="hidden" name="amount" value="{{ $totalAmount }}">

            @if(!empty($activeGateways) && $subscriber->monthly_price > 0)
                <div style="display:flex; flex-direction:column; gap:10px;">
                    <label style="font-size:0.8rem; color:var(--text-secondary); font-weight:700; text-transform:uppercase;">Payment Method</label>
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
                        <button type="submit" name="gateway_type" value="{{ $gKey }}" class="btn" style="width:100%; background:{{ $bgStyle }}; color:var(--text-primary); border-radius:14px; padding:12px 14px; display:flex; align-items:center; justify-content:space-between; gap:10px;">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div style="width:34px; height:34px; background:rgba(255,255,255,0.2); border-radius:10px; display:flex; align-items:center; justify-content:center;">
                                    <i class="{{ $iconClass }}"></i>
                                </div>
                                <div style="text-align:left;">
                                    <div style="font-weight:700; font-size:0.95rem;">Pay with {{ $gInfo['label'] }}</div>
                                    <div style="font-size:0.74rem; opacity:0.85; font-weight:400;">{{ $badgeText }}</div>
                                </div>
                            </div>
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    @endforeach
                </div>
            @else
                <button type="button" disabled class="btn secondary" style="width:100%; border-radius:12px; opacity:0.6; cursor:not-allowed;">
                    <i class="fas fa-times-circle"></i> Payments Unavailable
                </button>
                <div style="text-align:center; margin-top:8px; font-size:0.78rem; color:#f59e0b;">
                    Payment gateway is not configured or amount is 0.
                </div>
            @endif
        </form>
    </div>

    <!-- History & Invoices Tabs -->
    <div class="card" style="margin-bottom:0; padding:16px;">
        <div class="portal-seg-tabs" style="margin-bottom:16px;">
            <button type="button" onclick="switchTab('payments')" id="tabBtn-payments" class="portal-seg-btn active">Payment History</button>
            <button type="button" onclick="switchTab('invoices')" id="tabBtn-invoices" class="portal-seg-btn">Invoices</button>
        </div>

        <!-- Payments Tab -->
        <div id="tab-payments" style="display:block;">
            @if(count($payments) > 0)
                <table class="desktop-history-table">
                    <thead>
                        <tr style="color:var(--text-secondary); border-bottom:1px solid var(--border-color); font-size:0.76rem; text-transform:uppercase;">
                            <th style="padding:10px 8px; text-align:left;">Date</th>
                            <th style="padding:10px 8px; text-align:left;">Receipt</th>
                            <th style="padding:10px 8px; text-align:left;">Method</th>
                            <th style="padding:10px 8px; text-align:right;">Amount</th>
                            <th style="padding:10px 8px; text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <td style="padding:12px 8px;">{{ \Carbon\Carbon::parse($payment->date)->format('d M, Y') }}</td>
                            <td style="padding:12px 8px; font-family:monospace; color:var(--accent-blue);">{{ $payment->receipt_number ?? 'REC-N/A' }}</td>
                            <td style="padding:12px 8px;"><span class="portal-surface" style="padding:3px 8px; font-size:0.78rem;">{{ $payment->payment_method ?? 'Gateway' }}</span></td>
                            <td style="padding:12px 8px; text-align:right; font-weight:700; color:#10b981;">₹{{ number_format($payment->amount, 2) }}</td>
                            <td style="padding:12px 8px; text-align:right;">
                                <a href="{{ route('portal.billing.receipt.print', $payment->id) }}" target="_blank" class="btn" style="background:rgba(56,189,248,0.14); color:var(--accent-blue); padding:6px 10px; font-size:0.78rem; text-decoration:none;">
                                    <i class="fas fa-print"></i> Receipt
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mobile-history-list">
                    @foreach($payments as $payment)
                    <div class="portal-surface" style="padding:14px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <span style="font-size:0.76rem; color:var(--text-secondary);">{{ \Carbon\Carbon::parse($payment->date)->format('d M, Y') }}</span>
                            <span style="background:rgba(16,185,129,0.15); color:#10b981; padding:2px 8px; border-radius:999px; font-size:0.7rem; font-weight:700;">PAID</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <div>
                                <div style="font-weight:700; font-family:monospace; color:var(--accent-blue);">{{ $payment->receipt_number ?? 'REC-N/A' }}</div>
                                <div style="font-size:0.75rem; color:var(--text-secondary);">{{ $payment->payment_method ?? 'Gateway' }}</div>
                            </div>
                            <div style="font-size:1.1rem; font-weight:800; color:#10b981;">₹{{ number_format($payment->amount, 2) }}</div>
                        </div>
                        <a href="{{ route('portal.billing.receipt.print', $payment->id) }}" target="_blank" class="btn" style="width:100%; display:block; text-align:center; background:rgba(56,189,248,0.14); color:var(--accent-blue); text-decoration:none; border-radius:10px; padding:8px;">
                            <i class="fas fa-print"></i> Print Official Receipt
                        </a>
                    </div>
                    @endforeach
                </div>
            @else
                <div style="text-align:center; padding:36px 16px; color:var(--text-secondary);">No payment history found.</div>
            @endif
        </div>

        <!-- Invoices Tab -->
        <div id="tab-invoices" style="display:none;">
            @if(count($invoices) > 0)
                <table class="desktop-history-table">
                    <thead>
                        <tr style="color:var(--text-secondary); border-bottom:1px solid var(--border-color); font-size:0.76rem; text-transform:uppercase;">
                            <th style="padding:10px 8px; text-align:left;">Invoice #</th>
                            <th style="padding:10px 8px; text-align:left;">Issue Date</th>
                            <th style="padding:10px 8px; text-align:center;">Status</th>
                            <th style="padding:10px 8px; text-align:right;">Amount</th>
                            <th style="padding:10px 8px; text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $invoice)
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <td style="padding:6px 8px; font-weight:700; color:var(--text-primary);">{{ $invoice->invoice_number }}</td>
                            <td style="padding:6px 8px;">{{ \Carbon\Carbon::parse($invoice->issue_date)->format('d M, Y') }}</td>
                            <td style="padding:6px 8px; text-align:center;">
                                <span style="font-weight:700; color:{{ strtolower($invoice->status) === 'paid' ? '#10b981' : (strtolower($invoice->status) === 'unpaid' ? '#f59e0b' : '#ef4444') }};">{{ ucfirst($invoice->status) }}</span>
                            </td>
                            <td style="padding:6px 8px; text-align:right; font-weight:700;">₹{{ number_format($invoice->total_amount, 2) }}</td>
                            <td style="padding:6px 8px; text-align:right;">
                                <div style="display:inline-flex; flex-wrap:nowrap; gap:4px; white-space:nowrap;">
                                    <a href="{{ route('portal.billing.invoice.show', $invoice->id) }}" target="_blank" class="btn secondary" style="padding:4px 8px; font-size:0.74rem; text-decoration:none;">View</a>
                                    <a href="{{ route('portal.billing.invoice.print', $invoice->id) }}" target="_blank" class="btn" style="background:rgba(129,140,248,0.14); color:#818cf8; padding:4px 8px; font-size:0.74rem; text-decoration:none;">Print</a>
                                    @if(strtolower($invoice->status) !== 'paid')
                                        <form action="{{ route('portal.billing.pay') }}" method="POST" style="margin:0;">
                                            @csrf
                                            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                                            <button type="submit" class="btn primary" style="padding:4px 8px; font-size:0.74rem;" {{ empty($activeGateways) ? 'disabled' : '' }}>Pay</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mobile-history-list">
                    @foreach($invoices as $invoice)
                    <div class="portal-surface" style="padding:14px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <strong style="color:var(--text-primary); font-family:monospace;">{{ $invoice->invoice_number }}</strong>
                            <span style="font-weight:700; font-size:0.78rem; color:{{ strtolower($invoice->status) === 'paid' ? '#10b981' : (strtolower($invoice->status) === 'unpaid' ? '#f59e0b' : '#ef4444') }};">{{ ucfirst($invoice->status) }}</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <span style="font-size:0.76rem; color:var(--text-secondary);">{{ \Carbon\Carbon::parse($invoice->issue_date)->format('d M, Y') }}</span>
                            <strong style="font-size:1.05rem; color:var(--text-primary);">₹{{ number_format($invoice->total_amount, 2) }}</strong>
                        </div>
                        <div style="display:flex; gap:8px;">
                            <a href="{{ route('portal.billing.invoice.show', $invoice->id) }}" target="_blank" class="btn secondary" style="flex:1; text-align:center; text-decoration:none; padding:8px; font-size:0.8rem;">View</a>
                            <a href="{{ route('portal.billing.invoice.print', $invoice->id) }}" target="_blank" class="btn" style="flex:1; text-align:center; text-decoration:none; padding:8px; font-size:0.8rem; background:rgba(129,140,248,0.14); color:#818cf8;">Print</a>
                            @if(strtolower($invoice->status) !== 'paid')
                                <form action="{{ route('portal.billing.pay') }}" method="POST" style="margin:0; flex:1;">
                                    @csrf
                                    <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                                    <button type="submit" class="btn primary" style="width:100%; padding:8px; font-size:0.8rem;" {{ empty($activeGateways) ? 'disabled' : '' }}>Pay</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>

                @if($totalOutstanding > 0)
                <div class="portal-surface" style="margin-top:16px; padding:16px; border-color:rgba(239,68,68,0.35);">
                    <div style="font-size:0.76rem; color:var(--text-secondary); text-transform:uppercase; font-weight:700;">Total Outstanding</div>
                    <div style="font-size:1.45rem; font-weight:800; color:#ef4444; margin:4px 0 12px;">
                        ₹{{ number_format($totalOutstanding, 2) }} <span style="font-size:0.82rem; color:var(--text-secondary); font-weight:500;">({{ count($unpaidInvoices) }} unpaid)</span>
                    </div>
                    <form action="{{ route('portal.billing.pay') }}" method="POST" style="margin:0;">
                        @csrf
                        <input type="hidden" name="pay_all_outstanding" value="1">
                        <button type="submit" class="btn" style="width:100%; background:#ef4444; color:#fff; border-radius:12px; padding:12px;" {{ empty($activeGateways) ? 'disabled' : '' }}>
                            <i class="fas fa-lock"></i> Pay Total Outstanding
                        </button>
                    </form>
                </div>
                @endif
            @else
                <div style="text-align:center; padding:36px 16px; color:var(--text-secondary);">No invoices generated yet.</div>
            @endif
        </div>
    </div>
</div>

<script>
function switchTab(tabId) {
    document.getElementById('tab-payments').style.display = tabId === 'payments' ? 'block' : 'none';
    document.getElementById('tab-invoices').style.display = tabId === 'invoices' ? 'block' : 'none';
    document.getElementById('tabBtn-payments').classList.toggle('active', tabId === 'payments');
    document.getElementById('tabBtn-invoices').classList.toggle('active', tabId === 'invoices');
}
</script>
@endsection
