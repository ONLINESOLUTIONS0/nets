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
            You will be redirected to the Cashfree secure payment gateway. Once completed, your account will be renewed immediately.
        </p>

        <button id="cf-button1" class="btn" style="width:100%; background:linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); color:#fff; border:none; padding:16px; border-radius:12px; font-weight:600; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:10px; box-shadow:0 4px 15px rgba(56,189,248,0.3); transition:transform 0.2s;">
            Proceed to Payment <i class="fas fa-arrow-right"></i>
        </button>
        
        <div style="margin-top:16px;">
            <a href="{{ route('portal.billing') }}" style="color:var(--text-secondary); text-decoration:none; font-size:0.9rem;">Cancel and return</a>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
<script>
    const cashfree = Cashfree({
        mode: "{{ $environment === 'production' ? 'production' : 'sandbox' }}"
    });

    document.getElementById('cf-button1').addEventListener('click', function(e) {
        e.preventDefault();
        
        const btn = this;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Opening Gateway...';
        btn.style.opacity = '0.7';
        btn.disabled = true;

        cashfree.checkout({
            paymentSessionId: "{{ $paymentSessionId }}"
        });

        // Re-enable button after 3 seconds in case they close the modal
        setTimeout(() => {
            btn.innerHTML = 'Proceed to Payment <i class="fas fa-arrow-right"></i>';
            btn.style.opacity = '1';
            btn.disabled = false;
        }, 3000);
    });
</script>
@endpush
@endsection
