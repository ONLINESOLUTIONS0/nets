<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Payment — {{ $companyName }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0b1120;
            color: #f8fafc;
            margin: 0;
            padding: 24px 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            box-sizing: border-box;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #111827;
            border: 1px solid rgba(56, 189, 248, 0.25);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
        }
        .badge {
            display: inline-block;
            background: rgba(56, 189, 248, 0.14);
            color: #38bdf8;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .amount {
            font-size: 2.2rem;
            font-weight: 800;
            margin: 14px 0 4px;
            color: #22c55e;
        }
        .row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            font-size: 14px;
        }
        .label { color: #94a3b8; }
        .val { font-weight: 600; color: #f1f5f9; }
        .btn {
            width: 100%;
            margin-top: 20px;
            padding: 14px;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #2563eb, #0284c7);
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
        }
        .success-box {
            text-align: center;
            padding: 16px;
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.3);
            border-radius: 12px;
            color: #4ade80;
            margin-top: 12px;
        }
    </style>
</head>
<body>
<div class="card">
    <span class="badge">{{ strtoupper($order['gateway']) }} Online Checkout</span>
    <div class="amount">&#8377;{{ number_format((float) $order['amount'], 2) }}</div>
    <div style="color:#94a3b8; font-size:13px; margin-bottom:16px;">{{ $companyName }} &bull; Ref {{ $order['receipt'] }}</div>

    <div class="row"><span class="label">Customer</span><span class="val">{{ $order['customer_name'] }}</span></div>
    <div class="row"><span class="label">Mobile</span><span class="val">{{ $order['customer_phone'] ?? 'N/A' }}</span></div>
    <div class="row"><span class="label">Plan / Purpose</span><span class="val">{{ $order['plan_name'] ?? ucfirst($order['purpose']) }}</span></div>
    <div class="row"><span class="label">Order ID</span><span class="val" style="font-family:monospace;">{{ $order['gateway_order_id'] }}</span></div>

    @if(!empty($completed) || ($order['status'] ?? '') === 'paid')
        <div class="success-box">
            <h3 style="margin:0 0 6px;">Payment Verified & Active</h3>
            <div>Receipt: <strong>{{ $order['receipt_number'] ?? $order['receipt'] }}</strong></div>
            <div style="font-size:13px; margin-top:6px;">Payment ID: {{ $order['payment_id'] ?? '' }}</div>
        </div>
    @elseif($order['gateway'] === 'razorpay')
        <form id="rzpCallbackForm" action="{{ $callbackUrl ?? url('/engineer/pay/' . $orderToken . '/callback') }}" method="POST" style="display:none;">
            @csrf
            <input type="hidden" name="razorpay_payment_id" id="rzp_payment_id">
            <input type="hidden" name="razorpay_order_id" id="rzp_order_id">
            <input type="hidden" name="razorpay_signature" id="rzp_signature">
        </form>
        <button id="payNowBtn" class="btn">Pay &#8377;{{ number_format((float) $order['amount'], 2) }} Securely</button>
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            const options = {
                key: @json($razorpayKeyId),
                amount: {{ (int) round((float) $order['amount'] * 100) }},
                currency: "INR",
                name: @json($companyName),
                description: @json($order['plan_name'] ?? 'Broadband Online Payment'),
                order_id: @json($order['gateway_order_id']),
                prefill: {
                    name: @json($order['customer_name'] ?? ''),
                    contact: @json($order['customer_phone'] ?? ''),
                    email: @json($order['customer_email'] ?? '')
                },
                handler: function (response) {
                    document.getElementById('rzp_payment_id').value = response.razorpay_payment_id;
                    document.getElementById('rzp_order_id').value = response.razorpay_order_id;
                    document.getElementById('rzp_signature').value = response.razorpay_signature;
                    document.getElementById('rzpCallbackForm').submit();
                },
                theme: { color: "#0284c7" }
            };
            const rzp = new Razorpay(options);
            document.getElementById('payNowBtn').onclick = function (e) {
                e.preventDefault();
                rzp.open();
            };
            window.addEventListener('load', () => setTimeout(() => rzp.open(), 350));
        </script>
    @elseif($order['gateway'] === 'cashfree')
        <button id="cfPayBtn" class="btn">Launch Cashfree Checkout</button>
        <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
        <script>
            const cashfree = Cashfree({ mode: @json($cashfreeEnv === 'production' ? 'production' : 'sandbox') });
            const startCashfree = function () {
                cashfree.checkout({ paymentSessionId: @json($order['payment_session_id']), redirectTarget: "_self" });
            };
            document.getElementById('cfPayBtn').onclick = startCashfree;
            window.addEventListener('load', () => setTimeout(startCashfree, 450));
        </script>
    @elseif($order['gateway'] === 'payu' && !empty($order['payu_fields']))
        <form id="payuAutoForm" action="{{ $order['payu_url'] }}" method="POST">
            @foreach($order['payu_fields'] as $pk => $pv)
                <input type="hidden" name="{{ $pk }}" value="{{ $pv }}">
            @endforeach
            <button type="submit" class="btn">Proceed to PayU Payment</button>
        </form>
        <script>
            window.addEventListener('load', () => setTimeout(() => {
                document.getElementById('payuAutoForm')?.submit();
            }, 450));
        </script>
    @endif
</div>
</body>
</html>
