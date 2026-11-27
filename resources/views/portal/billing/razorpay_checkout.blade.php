@extends('portal.layouts.app')

@section('content')
<div style="max-width:600px; margin:0 auto;">
    <div style="text-align:center; margin-bottom:24px;">
        <h2 style="margin:0; font-size:1.8rem;">Secure Checkout</h2>
        <div style="color:var(--text-secondary); margin-top:4px;">You are about to renew your internet plan.</div>
    </div>

    <div class="card" style="padding:32px; text-align:center;">
        <div style="width:64px; height:64px; background:rgba(56, 189, 248, 0.1); color:var(--accent-blue); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:2rem; margin:0 auto 20px;">
            <i class="fas fa-shield-alt"></i>
        </div>

        <h3 style="margin-top:0; margin-bottom:8px; font-size:1.4rem;">{{ $subscriber->plan_name ?? ($subscriber->plan->plan_name ?? 'Plan Renewal') }}</h3>
        <div style="font-size:2.5rem; font-weight:800; color:var(--success); margin-bottom:24px;">
            ₹{{ number_format($amount, 2) }}
        </div>

        <p style="color:var(--text-secondary); font-size:0.95rem; margin-bottom:32px; line-height:1.5;">
            Click below to complete your payment using Razorpay (UPI, Credit/Debit Cards, Netbanking, Wallets).
        </p>

        <form name="razorpayform" id="razorpayform" action="{{ route('portal.billing.razorpay.callback') }}" method="POST">
            @csrf
            <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
            <input type="hidden" name="razorpay_order_id" id="razorpay_order_id">
            <input type="hidden" name="razorpay_signature" id="razorpay_signature">
            <input type="hidden" name="internal_order_id" value="{{ $orderId }}">
            
            <button type="button" id="rzp-button1" class="btn" style="width:100%; background:linear-gradient(135deg, #0253cc, #2563eb); color:#fff; border:none; padding:16px; border-radius:12px; font-weight:600; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:10px; box-shadow:0 4px 15px rgba(37,99,235,0.4); transition:transform 0.2s;">
                Proceed to Pay with Razorpay <i class="fas fa-arrow-right"></i>
            </button>
        </form>
        
        <div style="margin-top:16px;">
            <a href="{{ route('portal.billing') }}" style="color:var(--text-secondary); text-decoration:none; font-size:0.9rem;">Cancel and return</a>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    var options = {
        "key": "{{ $razorpayKeyId }}",
        "amount": "{{ (int) round($amount * 100) }}",
        "currency": "INR",
        "name": "{{ $companyName ?? 'ABSNET' }}",
        "description": "Internet Plan Renewal",
        "order_id": "{{ $razorpayOrderId }}",
        "handler": function (response){
            document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
            document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
            document.getElementById('razorpay_signature').value = response.razorpay_signature;
            document.getElementById('razorpayform').submit();
        },
        "prefill": {
            "name": "{{ $subscriber->full_name ?: ($subscriber->username ?: 'Subscriber') }}",
            "email": "{{ $subscriber->email ?: 'customer@absnet.in' }}",
            "contact": "{{ $phoneDigits ?? '' }}"
        },
        "theme": {
            "color": "#0253cc"
        },
        "modal": {
            "ondismiss": function() {
                const btn = document.getElementById('rzp-button1');
                if (btn) {
                    btn.innerHTML = 'Proceed to Pay with Razorpay <i class="fas fa-arrow-right"></i>';
                    btn.style.opacity = '1';
                    btn.disabled = false;
                }
            }
        }
    };
    
    var rzp1 = new Razorpay(options);

    document.getElementById('rzp-button1').addEventListener('click', function(e) {
        e.preventDefault();
        const btn = this;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Opening Razorpay...';
        btn.style.opacity = '0.7';
        btn.disabled = true;
        rzp1.open();
    });

    // Auto-open Razorpay checkout on page load
    window.addEventListener('load', function() {
        setTimeout(function() {
            document.getElementById('rzp-button1').click();
        }, 300);
    });
</script>
@endpush
@endsection
