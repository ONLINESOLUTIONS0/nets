<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ABSNET Official Android Apps</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #f6f8fb;
            --card-bg: #ffffff;
            --border-color: #e2e8f0;
            --text-primary: #09090b;
            --text-secondary: #334155;
            --text-muted: #475569;
            --accent-blue: #4f46e5;
            --accent-green: #059669;
        }
        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-color);
            color: var(--text-primary);
            min-height: 100vh;
            padding: 28px 16px 48px;
        }
        .wrap { max-width: 960px; margin: 0 auto; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 28px; }
        .btn-back { color: var(--accent-blue); text-decoration: none; font-weight: 700; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 7px; padding: 8px 14px; background: #ffffff; border: 1px solid var(--border-color); border-radius: 10px; }
        .btn-back:hover { background: #f1f5f9; }
        .hero-title { font-size: 2rem; font-weight: 800; color: var(--text-primary); margin: 0 0 8px; letter-spacing: -0.025em; }
        .hero-sub { color: var(--text-muted); margin: 0; font-size: 0.95rem; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 20px; margin-top: 24px; }
        .app-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 4px 16px rgba(9, 9, 11, 0.06);
        }
        .app-head { display: flex; align-items: center; gap: 14px; margin-bottom: 14px; }
        .app-icon {
            width: 54px; height: 54px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center; font-size: 1.45rem;
            color: #ffffff; flex-shrink: 0;
        }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
        ul.feat { padding-left: 18px; color: var(--text-secondary); font-size: 0.9rem; line-height: 1.65; margin: 12px 0 20px; }
        .dl-btn {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            padding: 13px 18px; border-radius: 10px; color: #ffffff; font-weight: 700;
            text-decoration: none; font-size: 0.95rem; transition: filter 0.15s ease;
        }
        .dl-btn:hover { filter: brightness(0.94); }
        .pkg { margin-top: 10px; font-family: monospace; font-size: 0.75rem; color: var(--text-muted); text-align: center; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top-bar">
        <a href="{{ url('/portal/login') }}" class="btn-back"><i class="fas fa-arrow-left"></i> Customer Web Portal</a>
        @auth
            <a href="{{ url('/') }}" class="btn-back"><i class="fas fa-tachometer-alt"></i> Admin Dashboard</a>
        @endauth
    </div>

    <h1 class="hero-title">ABSNET Mobile Apps Center</h1>
    <p class="hero-sub">Official signed Android APKs for broadband customers and field installation teams.</p>

    <div class="cards">
        <div class="app-card">
            <div>
                <div class="app-head">
                    <div class="app-icon" style="background: linear-gradient(135deg, #06b6d4, #6366f1);">
                        <i class="fas fa-wifi"></i>
                    </div>
                    <div>
                        <div style="font-size: 1.2rem; font-weight: 800;">ABSNET Customer App</div>
                        <span class="pill" style="background: rgba(16,185,129,0.16); color: var(--accent-green);">For Broadband Subscribers</span>
                    </div>
                </div>
                <ul class="feat">
                    <li>Plan validity countdown, live speed &amp; 7-day data graph</li>
                    <li>UPI / Card / NetBanking recharge with instant GST receipts</li>
                    <li>Real-time Download/Upload Speed Test</li>
                    <li>Remote 2.4 GHz &amp; 5 GHz Wi-Fi name/password controls</li>
                    <li>Support tickets, live NOC chat, Happy Code &amp; Fingerprint Lock</li>
                </ul>
            </div>
            <div>
                <a href="https://github.com/ONLINESOLUTIONS0/nets/releases/download/customer-app-latest/absnet-customer-app.apk" class="dl-btn" style="background: linear-gradient(135deg, #06b6d4, #0284c7);">
                    <i class="fab fa-android"></i> Download Customer APK
                </a>
                <div class="pkg">Package: in.absnet.absnet_customer &bull; Auto OTA Updates</div>
            </div>
        </div>

        <div class="app-card" style="border-color: rgba(99, 102, 241, 0.35);">
            <div>
                <div class="app-head">
                    <div class="app-icon" style="background: linear-gradient(135deg, #6366f1, #8b5CF6);">
                        <i class="fas fa-tools"></i>
                    </div>
                    <div>
                        <div style="font-size: 1.2rem; font-weight: 800;">ABSNET Field Work</div>
                        <span class="pill" style="background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe;">For Field Engineers &amp; Installers</span>
                    </div>
                </div>
                <ul class="feat">
                    <li>OLT &rarr; Primary &rarr; Empty FAT cascade &amp; live port provisioning</li>
                    <li>Subscriber KYC capture with barcode scan &amp; &le;4m Google GPS lock</li>
                    <li>Zone-based leads, ONT low-power/LOS alerts &amp; collection</li>
                    <li>HRMS attendance check-in/out &amp; leave management</li>
                    <li>Installs side-by-side cleanly alongside Customer App</li>
                </ul>
            </div>
            <div>
                <a href="https://github.com/ONLINESOLUTIONS0/nets/releases/download/field-app-latest/absnet-field-engineer.apk" class="dl-btn" style="background: linear-gradient(135deg, #6366f1, #4f46e5);">
                    <i class="fab fa-android"></i> Download Engineer APK
                </a>
                <div class="pkg">Package: in.absnet.absnet_engineer &bull; Auto OTA Updates</div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
