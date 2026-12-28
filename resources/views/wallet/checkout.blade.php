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
        :root {
            --card-bg: #ffffff;
            --bg-color: #f6f8fb;
            --text-primary: #09090b;
            --text-muted: #475569;
            --border-color: #e2e8f0;
        }
        body { font-family: 'Plus Jakarta Sans', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: var(--bg-color); color: var(--text-primary); display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .loader { border: 4px solid #e2e8f0; border-top: 4px solid #4f46e5; border-radius: 50%; width: 50px; height: 50px; animation: spin 1s linear infinite; margin: 0 auto 20px auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .container { text-align: center; background: var(--card-bg); padding: 40px; border-radius: 14px; border: 1px solid var(--border-color); box-shadow: 0 12px 32px rgba(9, 9, 11, 0.08); }
    </style>
</head>
<body>

    <div class="container">
        <div class="loader"></div>
        <h2>Initializing Payment...</h2>
        <p style="color: var(--text-muted);">Please wait while we redirect you to the secure payment gateway.</p>
        <p style="color: var(--text-muted); font-size: 0.9rem;">Amount: Rs {{ $amount }}</p>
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
