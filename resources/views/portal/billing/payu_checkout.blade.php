@extends('portal.layouts.app')

@section('content')
<div style="max-width:600px; margin:0 auto;">
    <div style="text-align:center; margin-bottom:24px;">
        <h2 style="margin:0; font-size:1.8rem;">Redirecting to PayU</h2>
        <div style="color:var(--text-secondary); margin-top:4px;">Please wait while we transfer you to PayU payment gateway...</div>
    </div>

    <div class="card" style="padding:32px; text-align:center;">
        <div style="width:64px; height:64px; background:rgba(163, 204, 57, 0.1); color:#a3cc39; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:2rem; margin:0 auto 20px;">
            <i class="fas fa-spinner fa-spin"></i>
        </div>

        <h3 style="margin-top:0; margin-bottom:8px; font-size:1.4rem;">PayU Secure Payment</h3>
        <div style="font-size:2.5rem; font-weight:800; color:var(--success); margin-bottom:24px;">
            ₹{{ number_format($amount, 2) }}
        </div>

        <form id="payu_form" action="{{ $payuUrl }}" method="POST">
            <input type="hidden" name="key" value="{{ $payuKey ?? $payuMerchantKey ?? '' }}" />
            <input type="hidden" name="txnid" value="{{ $orderId }}" />
            <input type="hidden" name="amount" value="{{ $payuAmount ?? number_format($amount, 2, '.', '') }}" />
            <input type="hidden" name="productinfo" value="{{ $productInfo }}" />
            <input type="hidden" name="firstname" value="{{ $firstName }}" />
            <input type="hidden" name="email" value="{{ $email }}" />
            <input type="hidden" name="phone" value="{{ $phoneDigits }}" />
            <input type="hidden" name="surl" value="{{ $surl }}" />
            <input type="hidden" name="furl" value="{{ $furl }}" />
            <input type="hidden" name="hash" value="{{ $hash }}" />
            
            <button type="submit" class="btn" style="width:100%; background:#a3cc39; color:#fff; border:none; padding:16px; border-radius:12px; font-weight:600; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:10px;">
                Proceeding to PayU... <i class="fas fa-arrow-right"></i>
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    window.addEventListener('load', function() {
        document.getElementById('payu_form').submit();
    });
</script>
@endpush
@endsection
