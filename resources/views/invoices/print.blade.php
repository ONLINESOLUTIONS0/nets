<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #222; margin: 0; padding: 30px; background: #fff; line-height: 1.5; font-size: 14px; }
        .invoice-box { max-width: 850px; margin: auto; padding: 30px; border: 1px solid #ddd; box-shadow: 0 0 10px rgba(0, 0, 0, 0.08); }
        .header-table { width: 100%; margin-bottom: 25px; border-bottom: 2px solid #222; padding-bottom: 15px; }
        .company-logo { max-height: 70px; margin-bottom: 8px; }
        .company-name { font-size: 24px; font-weight: bold; color: #111; margin: 0 0 5px 0; }
        .doc-title { font-size: 26px; font-weight: bold; color: #1e3a8a; text-align: right; text-transform: uppercase; margin: 0; }
        .inv-meta { text-align: right; font-size: 13px; margin-top: 5px; line-height: 1.6; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; text-transform: uppercase; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-unpaid { background: #fef3c7; color: #92400e; }
        .badge-overdue { background: #fee2e2; color: #991b1b; }
        
        .gst-banner { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 15px; margin-bottom: 25px; display: flex; justify-content: space-between; }
        .gst-box { font-size: 13px; }
        .gst-label { font-weight: bold; color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
        .gst-value { font-weight: bold; color: #0f172a; font-family: monospace; font-size: 14px; }

        .details-grid { display: flex; justify-content: space-between; margin-bottom: 25px; gap: 20px; }
        .details-col { width: 48%; background: #fafafa; border: 1px solid #eee; padding: 15px; border-radius: 6px; box-sizing: border-box; }
        .details-col h4 { margin: 0 0 10px 0; font-size: 12px; text-transform: uppercase; color: #64748b; letter-spacing: 0.5px; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; }

        table.items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.items-table th { background: #1e293b; color: #fff; padding: 10px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-align: left; }
        table.items-table td { padding: 10px; border-bottom: 1px solid #e2e8f0; font-size: 13px; }
        table.items-table tr:nth-child(even) { background: #f8fafc; }

        .summary-container { display: flex; justify-content: space-between; margin-top: 20px; gap: 20px; }
        .gst-breakdown { width: 55%; font-size: 12px; }
        .gst-breakdown table { width: 100%; border-collapse: collapse; border: 1px solid #e2e8f0; }
        .gst-breakdown th { background: #f1f5f9; padding: 6px 8px; border: 1px solid #cbd5e1; font-size: 11px; text-transform: uppercase; color: #475569; }
        .gst-breakdown td { padding: 6px 8px; border: 1px solid #e2e8f0; text-align: right; }

        .totals-box { width: 40%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 15px; box-sizing: border-box; }
        .totals-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 13px; }
        .totals-row.grand-total { font-weight: bold; font-size: 16px; border-top: 2px solid #0f172a; margin-top: 8px; padding-top: 10px; color: #0f172a; }

        .footer { margin-top: 40px; border-top: 1px dashed #ccc; padding-top: 15px; text-align: center; color: #64748b; font-size: 12px; }

        @media print {
            body { padding: 0; background: #fff; }
            .invoice-box { border: none; box-shadow: none; padding: 0; max-width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    @php
        $company = \App\Models\Setting::where('group', 'company_profile')->pluck('value', 'key')->toArray();
        $companyGstin = $company['tax_id'] ?? null;
        $kyc = $invoice->subscriber->kyc ?? null;
        $customerGstin = $kyc->gst_number ?? null;
        $billingName = $kyc->billing_name ?? $invoice->subscriber->full_name;
        $billingAddress = $kyc->billing_address ?? $invoice->subscriber->address;

        $storedSubtotal = $invoice->subtotal ?? 0;
        $storedTaxAmount = $invoice->tax_amount ?? 0;
        $discountAmount = $invoice->discount_amount ?? 0;

        $tax = \App\Models\Tax::where('is_active', true)->where('name', 'GST')->first();
        $taxPercent = $tax ? $tax->rate_percent : 18;

        $isInclusive = false;
        if ($storedTaxAmount == 0) {
            $subtotal = $storedSubtotal;
            $taxPercent = $taxPercent ?: 18;
            $taxAmount = round($subtotal * ($taxPercent / 100), 2);
            $totalAmount = $subtotal + $taxAmount - $discountAmount;
        } else {
            $subtotal = $storedSubtotal;
            $taxAmount = $storedTaxAmount;
            $totalAmount = $invoice->total_amount ?? ($subtotal + $taxAmount - $discountAmount);
            $taxPercent = ($subtotal > 0 && $taxAmount > 0) ? round(($taxAmount / $subtotal) * 100, 1) : 0;
        }

        $cgstRate = round($taxPercent / 2, 2);
        $sgstRate = round($taxPercent / 2, 2);
        $cgstAmount = round($taxAmount / 2, 2);
        $sgstAmount = round($taxAmount - $cgstAmount, 2);
    @endphp

    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #1e3a8a; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
            🖨️ Print / Save PDF
        </button>
    </div>

    <div class="invoice-box">
        <!-- Header -->
        <table class="header-table">
            <tr>
                <td style="vertical-align: top; width: 60%;">
                    @if(isset($company['company_logo']) && $company['company_logo'])
                        <img src="{{ asset($company['company_logo']) }}" alt="Company Logo" class="company-logo"><br>
                    @endif
                    <div class="company-name">{{ $company['company_name'] ?? 'ABS NET' }}</div>
                    <div style="color: #475569; line-height: 1.4;">
                        {!! nl2br(e($company['address'] ?? 'Near Govt Degree College Boys, Pulwama')) !!}<br>
                        Email: {{ $company['email'] ?? 'admin@absnet.in' }} | Phone: {{ $company['phone'] ?? '7006706169' }}
                    </div>
                </td>
                <td style="vertical-align: top; text-align: right; width: 40%;">
                    <div class="doc-title">{{ strtoupper($invoice->status) === 'PAID' ? 'TAX INVOICE & RECEIPT' : 'TAX INVOICE' }}</div>
                    <div class="inv-meta">
                        <strong>Invoice No:</strong> <span style="font-family: monospace; font-size: 14px;">{{ $invoice->invoice_number }}</span><br>
                        <strong>Issue Date:</strong> {{ \Carbon\Carbon::parse($invoice->issue_date)->format('d-M-Y') }}<br>
                        <strong>Due Date:</strong> {{ \Carbon\Carbon::parse($invoice->due_date)->format('d-M-Y') }}<br>
                        <strong>Billing Period:</strong> {{ $invoice->billing_period_range }}<br>
                        <strong>Status:</strong> 
                        @if(strtoupper($invoice->status) === 'PAID')
                            <span class="badge badge-paid">PAID</span>
                        @elseif(strtoupper($invoice->status) === 'OVERDUE')
                            <span class="badge badge-overdue">OVERDUE</span>
                        @else
                            <span class="badge badge-unpaid">{{ strtoupper($invoice->status) }}</span>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <!-- GST & Registration Banner -->
        <div class="gst-banner">
            <div class="gst-box">
                <div class="gst-label">Supplier GSTIN / Tax ID</div>
                <div class="gst-value">{{ $companyGstin ? strtoupper($companyGstin) : 'NOT PROVIDED' }}</div>
            </div>
            <div class="gst-box" style="text-align: center;">
                <div class="gst-label">Place of Supply</div>
                <div class="gst-value" style="font-family: sans-serif; font-size: 13px;">{{ $invoice->subscriber->state ?? 'Jammu & Kashmir (01)' }}</div>
            </div>
            <div class="gst-box" style="text-align: right;">
                <div class="gst-label">Recipient GSTIN / UIN</div>
                <div class="gst-value">{{ $customerGstin ? strtoupper($customerGstin) : 'UR (Unregistered)' }}</div>
            </div>
        </div>

        <!-- Details Grid -->
        <div class="details-grid">
            <div class="details-col">
                <h4>Billed To (Customer Details)</h4>
                <div style="font-weight: bold; font-size: 15px; color: #0f172a; margin-bottom: 4px;">{{ $billingName }}</div>
                <div style="color: #334155; line-height: 1.5;">
                    {{ $billingAddress ?? 'No Address Provided' }}<br>
                    @if($invoice->subscriber->district || $invoice->subscriber->state)
                        {{ implode(', ', array_filter([$invoice->subscriber->district, $invoice->subscriber->state])) }}<br>
                    @endif
                    <strong>Phone:</strong> {{ $invoice->subscriber->phone ?? 'N/A' }}<br>
                    <strong>Email:</strong> {{ $invoice->subscriber->email ?? 'N/A' }}<br>
                    <strong>Username:</strong> {{ $invoice->subscriber->username ?? 'N/A' }}
                </div>
            </div>
            <div class="details-col">
                <h4>Service Details</h4>
                <div style="color: #334155; line-height: 1.6;">
                    <strong>Service Type:</strong> Broadband Internet Access Services<br>
                    <strong>SAC Code:</strong> 998413 (Internet Access Services)<br>
                    <strong>Connection Type:</strong> {{ $invoice->subscriber->connection_type ?? 'FTTH' }}<br>
                    <strong>Plan Name:</strong> {{ $invoice->subscriber->plan_name ?? $invoice->subscriber->plan->plan_name ?? 'Standard Plan' }}<br>
                    <strong>CAF / Reg No:</strong> {{ $kyc->caf_number ?? 'N/A' }}
                </div>
            </div>
        </div>

        <!-- Line Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 45%;">Item Description</th>
                    <th style="width: 15%; text-align: center;">SAC / HSN</th>
                    <th style="width: 10%; text-align: center;">Qty</th>
                    <th style="width: 12%; text-align: right;">Rate (Rs)</th>
                    <th style="width: 13%; text-align: right;">Total (Rs)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoice->items as $index => $item)
                @php
                    $itemTotal = $item->total;
                    $itemUnitPrice = $item->unit_price;
                    if ($isInclusive) {
                        $itemTotal = round($item->total / (1 + ($taxPercent / 100)), 2);
                        $itemUnitPrice = round($item->unit_price / (1 + ($taxPercent / 100)), 2);
                    }
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->description }}</strong>
                    </td>
                    <td style="text-align: center; font-family: monospace;">998413</td>
                    <td style="text-align: center;">{{ $item->quantity }}</td>
                    <td style="text-align: right;">{{ number_format($itemUnitPrice, 2) }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($itemTotal, 2) }}</td>
                </tr>
                @empty
                @php
                    $fallbackPrice = $isInclusive ? round($totalAmount / (1 + ($taxPercent / 100)), 2) : $subtotal;
                @endphp
                <tr>
                    <td>1</td>
                    <td>Monthly Internet Subscription</td>
                    <td style="text-align: center; font-family: monospace;">998413</td>
                    <td style="text-align: center;">1</td>
                    <td style="text-align: right;">{{ number_format($fallbackPrice, 2) }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($fallbackPrice, 2) }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Summary & GST Breakdown -->
        <div class="summary-container">
            <!-- GST Breakdown Table -->
            <div class="gst-breakdown">
                <div style="font-weight: bold; margin-bottom: 6px; font-size: 11px; color: #475569; text-transform: uppercase;">GST Tax Computation</div>
                <table>
                    <thead>
                        <tr>
                            <th style="text-align: left;">Tax Type</th>
                            <th>Taxable Amt (Rs)</th>
                            <th>Rate (%)</th>
                            <th>Tax Amount (Rs)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($taxAmount > 0)
                        <tr>
                            <td style="text-align: left;">CGST</td>
                            <td>{{ number_format($subtotal, 2) }}</td>
                            <td>{{ $cgstRate }}%</td>
                            <td>{{ number_format($cgstAmount, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">SGST / UTGST</td>
                            <td>{{ number_format($subtotal, 2) }}</td>
                            <td>{{ $sgstRate }}%</td>
                            <td>{{ number_format($sgstAmount, 2) }}</td>
                        </tr>
                        <tr style="font-weight: bold; background: #f8fafc;">
                            <td style="text-align: left;">Total GST</td>
                            <td>{{ number_format($subtotal, 2) }}</td>
                            <td>{{ $taxPercent }}%</td>
                            <td>{{ number_format($taxAmount, 2) }}</td>
                        </tr>
                        @else
                        <tr>
                            <td style="text-align: left;">GST (Exempted / Nil)</td>
                            <td>{{ number_format($subtotal, 2) }}</td>
                            <td>0%</td>
                            <td>0.00</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Totals Box -->
            <div class="totals-box">
                <div class="totals-row">
                    <span>Taxable Amount:</span>
                    <span>Rs {{ number_format($subtotal, 2) }}</span>
                </div>
                @if($discountAmount > 0)
                <div class="totals-row" style="color: #166534;">
                    <span>Discount:</span>
                    <span>- Rs {{ number_format($discountAmount, 2) }}</span>
                </div>
                @endif
                <div class="totals-row">
                    <span>Total Tax (GST):</span>
                    <span>Rs {{ number_format($taxAmount, 2) }}</span>
                </div>
                <div class="totals-row grand-total">
                    <span>Total Amount Payable:</span>
                    <span>Rs {{ number_format($totalAmount, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Payment Details & Outstanding Balance / Advance -->
        <div style="margin-top: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; border-top: 1px dashed #cbd5e1; padding-top: 15px;">
            <!-- Left: Payment details based on invoice status -->
            <div style="text-align: left;">
                <div style="font-weight: bold; margin-bottom: 6px; font-size: 11px; color: #475569; text-transform: uppercase;">Payment Details</div>
                @if($invoice->status === 'Paid')
                    @if($invoice->payments && count($invoice->payments) > 0)
                        @foreach($invoice->payments as $payment)
                            <div style="font-size: 11px; color: #334155; line-height: 1.5; margin-bottom: 8px;">
                                <strong>Receipt No:</strong> {{ $payment->receipt_number }}<br>
                                <strong>Date Paid:</strong> {{ \Carbon\Carbon::parse($payment->date)->format('d-M-Y') }}<br>
                                <strong>Amount Paid:</strong> Rs {{ number_format($payment->amount, 2) }}<br>
                                <strong>Method:</strong> {{ $payment->payment_method ?? 'Cash' }}
                            </div>
                        @endforeach
                    @else
                        <div style="font-size: 11px; color: #334155; line-height: 1.5; margin-bottom: 8px;">
                            <strong>Status:</strong> Paid (Adjusted from Account Balance)<br>
                            <strong>Date:</strong> {{ \Carbon\Carbon::parse($invoice->updated_at)->format('d-M-Y') }}
                        </div>
                    @endif
                @elseif($invoice->status === 'Partial')
                    @if($invoice->payments && count($invoice->payments) > 0)
                        @foreach($invoice->payments as $payment)
                            <div style="font-size: 11px; color: #334155; line-height: 1.5; margin-bottom: 8px;">
                                <strong>Receipt No:</strong> {{ $payment->receipt_number }}<br>
                                <strong>Payment Date:</strong> {{ \Carbon\Carbon::parse($payment->date)->format('d-M-Y') }}<br>
                                <span style="color: #0284c7; font-weight: bold;">Adjusted Paid Amount:</span> Rs {{ number_format($payment->amount, 2) }}<br>
                                <strong>Method:</strong> {{ $payment->payment_method ?? 'Cash' }}
                            </div>
                        @endforeach
                    @else
                        <div style="font-size: 11px; color: #64748b; font-style: italic;">
                            No payment allocation recorded.
                        </div>
                    @endif
                @else
                    <div style="font-size: 11px; color: #64748b; font-style: italic;">
                        No payments recorded (Unpaid).
                    </div>
                @endif
            </div>

            <!-- Right: Outstanding Balance or Advance Credit -->
            <div style="text-align: right; display: flex; flex-direction: column; justify-content: flex-start; align-items: flex-end;">
                @php
                    $balance = floatval($invoice->subscriber->balance ?? 0);
                @endphp
                @if($invoice->status === 'Paid')
                    @if($balance < 0)
                        <div style="font-weight: bold; margin-bottom: 6px; font-size: 11px; color: #475569; text-transform: uppercase;">Account Balance Summary</div>
                        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 8px 12px; border-radius: 6px; display: inline-block; text-align: right;">
                            <span style="color: #166534; font-weight: bold;">Advance Credit / Pre-Paid:</span><br>
                            <span style="color: #15803d; font-size: 13px; font-weight: 800;">Rs {{ number_format(abs($balance), 2) }}</span>
                        </div>
                    @endif
                @else
                    <!-- Status is Partial or Unpaid -->
                    <div style="font-weight: bold; margin-bottom: 6px; font-size: 11px; color: #475569; text-transform: uppercase;">Account Balance Summary</div>
                    <div style="background: #fef2f2; border: 1px solid #fecaca; padding: 8px 12px; border-radius: 6px; display: inline-block; text-align: right;">
                        <span style="color: #991b1b; font-weight: bold;">Total Outstanding Balance:</span><br>
                        <span style="color: #b91c1c; font-size: 13px; font-weight: 800;">Rs {{ number_format($balance, 2) }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p style="margin: 0 0 5px 0;"><strong>Terms & Conditions:</strong> {{ \App\Models\Setting::where('key', 'terms_and_conditions')->value('value') ?? 'Payment is due by the due date. Standard GST invoice generated electronically.' }}</p>
            <p style="margin: 0;">Thank you for choosing {{ $company['company_name'] ?? 'ABS NET' }}!</p>
        </div>
    </div>
</body>
</html>
