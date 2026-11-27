<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt {{ $payment->receipt_number }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #1e293b; margin: 0; padding: 40px 20px; background: #f8fafc; line-height: 1.5; font-size: 14px; }
        .receipt-box { max-width: 750px; margin: auto; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); padding: 40px; }
        .header-table { width: 100%; margin-bottom: 30px; border-bottom: 2px solid #0284c7; padding-bottom: 20px; }
        .company-logo { max-height: 65px; margin-bottom: 8px; }
        .company-name { font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 4px 0; }
        .doc-title { font-size: 22px; font-weight: 800; color: #0284c7; text-align: right; text-transform: uppercase; margin: 0; letter-spacing: 0.5px; }
        .receipt-meta { text-align: right; font-size: 13px; margin-top: 6px; line-height: 1.6; color: #475569; }
        .badge-paid { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 30px; }
        .details-col { background: #f8fafc; border: 1px solid #e2e8f0; padding: 18px; border-radius: 8px; }
        .details-col h4 { margin: 0 0 12px 0; font-size: 11px; text-transform: uppercase; color: #64748b; letter-spacing: 0.8px; border-bottom: 1px solid #cbd5e1; padding-bottom: 6px; font-weight: 700; }
        .details-row { margin-bottom: 6px; font-size: 13px; color: #334155; }
        .details-row strong { color: #0f172a; }

        table.items-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        table.items-table th { background: #0f172a; color: #fff; padding: 12px 16px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; text-align: left; }
        table.items-table td { padding: 16px; border-bottom: 1px solid #e2e8f0; font-size: 14px; color: #1e293b; }

        .total-banner { background: linear-gradient(135deg, #0284c7, #0369a1); color: #fff; padding: 20px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .total-title { font-size: 14px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; opacity: 0.9; }
        .total-amount { font-size: 28px; font-weight: 800; font-family: monospace; }

        .footer { margin-top: 40px; border-top: 1px dashed #cbd5e1; padding-top: 20px; text-align: center; color: #64748b; font-size: 12px; line-height: 1.6; }

        @media print {
            body { padding: 0; background: #fff; }
            .receipt-box { border: none; box-shadow: none; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print" style="max-width: 750px; margin: 0 auto 20px; display: flex; justify-content: space-between; align-items: center;">
        <a href="{{ route('portal.billing') }}" style="color: #64748b; text-decoration: none; font-size: 14px; font-weight: 600;">
            ← Back to Billing Portal
        </a>
        <button onclick="window.print()" style="padding: 10px 20px; background: #0284c7; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 14px; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);">
            🖨️ Print / Save PDF
        </button>
    </div>

    <div class="receipt-box">
        <!-- Header -->
        <table class="header-table">
            <tr>
                <td style="vertical-align: top; width: 55%;">
                    @if(isset($company['company_logo']) && $company['company_logo'])
                        <img src="{{ asset($company['company_logo']) }}" alt="Company Logo" class="company-logo"><br>
                    @endif
                    <div class="company-name">{{ $company['company_name'] ?? 'ABS NET' }}</div>
                    <div style="color: #64748b; font-size: 13px; line-height: 1.4;">
                        {!! nl2br(e($company['address'] ?? 'Near Govt Degree College Boys, Pulwama')) !!}<br>
                        Email: {{ $company['email'] ?? 'admin@absnet.in' }} | Phone: {{ $company['phone'] ?? '7006706169' }}
                    </div>
                </td>
                <td style="vertical-align: top; text-align: right; width: 45%;">
                    <div class="doc-title">PAYMENT RECEIPT</div>
                    <div class="receipt-meta">
                        <strong>Receipt No:</strong> <span style="font-family: monospace; font-size: 14px; color: #0f172a; font-weight: bold;">{{ $payment->receipt_number }}</span><br>
                        <strong>Date & Time:</strong> {{ \Carbon\Carbon::parse($payment->created_at ?? $payment->date)->format('d M Y, h:i A') }}<br>
                        <strong>Payment Status:</strong> <span class="badge-paid">✓ PAID</span>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Details Grid -->
        <div class="details-grid">
            <div class="details-col">
                <h4>Received From (Customer)</h4>
                <div class="details-row"><strong>Name:</strong> {{ $subscriber->full_name ?: ($subscriber->username ?: 'Subscriber') }}</div>
                <div class="details-row"><strong>Account Username:</strong> {{ $subscriber->username }}</div>
                <div class="details-row"><strong>Phone:</strong> {{ $subscriber->phone ?? 'N/A' }}</div>
                <div class="details-row"><strong>Email:</strong> {{ $subscriber->email ?? 'N/A' }}</div>
            </div>

            <div class="details-col">
                <h4>Transaction Details</h4>
                <div class="details-row"><strong>Payment Method:</strong> {{ $payment->payment_method ?? 'Online Gateway' }}</div>
                <div class="details-row"><strong>Transaction / Ref ID:</strong> <span style="font-family: monospace;">{{ $payment->reference_number ?? 'N/A' }}</span></div>
                @if(isset($invoice) && $invoice)
                    <div class="details-row"><strong>Associated Invoice:</strong> <span style="font-family: monospace;">{{ $invoice->invoice_number }}</span></div>
                @endif
                <div class="details-row"><strong>Payment Date:</strong> {{ \Carbon\Carbon::parse($payment->date)->format('d M, Y') }}</div>
            </div>
        </div>

        <!-- Particulars Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th>Description / Service Particulars</th>
                    <th style="text-align: right;">Amount Paid</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Internet Plan Renewal / Subscription Charge</strong>
                        <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                            Account renewal for plan: {{ $subscriber->plan_name ?? ($subscriber->plan->plan_name ?? 'Internet Service') }}
                        </div>
                    </td>
                    <td style="text-align: right; font-weight: bold; font-family: monospace; font-size: 16px;">
                        ₹{{ number_format($payment->amount, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Total Banner -->
        <div class="total-banner">
            <div>
                <div class="total-title">Total Amount Paid</div>
                <div style="font-size: 12px; opacity: 0.8; margin-top: 2px;">Inclusive of all applicable taxes</div>
            </div>
            <div class="total-amount">
                ₹{{ number_format($payment->amount, 2) }}
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <strong>Thank you for your payment!</strong><br>
            This is a computer-generated payment receipt and requires no physical signature.<br>
            {{ $company['company_name'] ?? 'ABS NET' }} • High Speed Broadband Network Services
        </div>
    </div>

</body>
</html>
