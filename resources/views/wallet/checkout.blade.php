<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Processing Payment...</title>
    @if($environment === 'production')
        <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
    @else
        <script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
    @endif
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #0f172a; color: white; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .loader { border: 4px solid rgba(255, 255, 255, 0.1); border-top: 4px solid #3b82f6; border-radius: 50%; width: 50px; height: 50px; animation: spin 1s linear infinite; margin: 0 auto 20px auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .container { text-align: center; background: rgba(30, 41, 59, 0.7); padding: 40px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
    </style>
</head>
<body>

    <div class="container">
        <div class="loader"></div>
        <h2>Initializing Payment...</h2>
        <p style="color: #94a3b8;">Please wait while we redirect you to the secure payment gateway.</p>
        <p style="color: #94a3b8; font-size: 0.9rem;">Amount: Rs {{ $amount }}</p>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const cashfree = Cashfree({
                mode: "{{ $environment === 'production' ? 'production' : 'sandbox' }}"
            });
            
            let checkoutOptions = {
                paymentSessionId: "{{ $paymentSessionId }}",
                redirectTarget: "_self"
            };
            
            cashfree.checkout(checkoutOptions).then(function(result){
                if(result.error){
                    alert("Payment Failed: " + result.error.message);
                    window.location.href = "{{ route('wallet.index') }}";
                }
                if(result.redirect){
                    console.log("Redirection...")
                }
            });
        });
    </script>
</body>
</html>
