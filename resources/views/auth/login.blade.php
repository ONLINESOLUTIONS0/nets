<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Network Monitor</title>
    @php
        $faviconPath = 'branding/absnet-icon.png';
        try {
            $storedLogo = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'company_logo')->value('value');
            if ($storedLogo && !str_contains($storedLogo, 'ABS NET Logo Design')) {
                $faviconPath = $storedLogo;
            }
        } catch (\Exception $e) {
            // fallback
        }
    @endphp
    <link rel="icon" href="{{ asset($faviconPath) }}">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #f6f8fb;
            --card-bg: #ffffff;
            --accent-blue: #4f46e5;
            --accent-purple: #6d28d9;
            --text-primary: #09090b;
            --text-secondary: #334155;
            --glass-border: #e2e8f0;
            --error: #dc2626;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-primary);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            padding: 20px;
            overflow-x: hidden;
            position: relative;
        }

        /* Device Auto-Fit Background Image Container */
        .device-bg-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            z-index: -10;
            overflow: hidden;
            pointer-events: none;
        }

        .device-bg-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center center;
            filter: brightness(0.72) contrast(1.06);
        }

        .device-bg-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            z-index: -9;
            background: radial-gradient(circle at 50% 45%, rgba(8, 12, 22, 0.62) 0%, rgba(7, 10, 18, 0.88) 100%);
            pointer-events: none;
        }

        @media (max-width: 768px) {
            .device-bg-img {
                object-fit: cover;
                object-position: center top;
            }
        }

        .login-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            padding: 0;
        }

        .login-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 36px 32px;
            box-shadow: 0 20px 50px rgba(9, 9, 11, 0.14);
            animation: slideUp 0.24s ease-out;
        }

        @keyframes slideUp {
            0% { opacity: 0; }
            100% { opacity: 1; }
        }

        .logo-container {
            text-align: center;
            margin-bottom: 28px;
        }

        .brand-logo-wrap {
            background: #ffffff;
            padding: 10px 18px;
            border-radius: 12px;
            display: inline-block;
            margin: 0 auto 16px auto;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
            border: 1px solid #e2e8f0;
        }

        .brand-logo {
            max-height: 76px;
            max-width: 235px;
            width: auto;
            height: auto;
            object-fit: contain;
            margin: 0 auto;
            display: block;
            border-radius: 6px;
        }

        .logo-icon {
            font-size: 48px;
            color: var(--accent-blue);
            margin-bottom: 14px;
            display: inline-block;
        }

        @media (max-width: 768px) {
            .device-bg-img {
                object-fit: cover;
                object-position: center 25%;
            }
        }

        @media (max-width: 576px) {
            body {
                padding: 12px;
            }
            .login-card {
                padding: 28px 20px;
                border-radius: 20px;
            }
            .logo-container {
                margin-bottom: 24px;
            }
            .brand-logo {
                max-height: 58px;
                max-width: 180px;
                margin-bottom: 12px;
            }
            .logo-icon {
                font-size: 40px;
                margin-bottom: 10px;
            }
            h1 {
                font-size: 1.4rem;
                margin-bottom: 4px;
            }
            .subtitle {
                font-size: 0.88rem;
            }
            .form-group {
                margin-bottom: 18px;
            }
            input {
                padding: 14px 14px 14px 46px;
                font-size: 16px; /* Prevents iOS Safari auto-zoom */
                border-radius: 12px;
            }
            .input-icon {
                left: 16px;
                font-size: 1rem;
            }
            button {
                padding: 14px;
                font-size: 1rem;
                border-radius: 12px;
            }
            .btn-portal {
                padding: 14px;
                font-size: 0.95rem;
                border-radius: 12px;
                margin-top: 12px;
            }
        }

        @media (max-width: 360px) {
            .login-card {
                padding: 22px 16px;
            }
            .brand-logo {
                max-height: 48px;
                max-width: 150px;
            }
            h1 {
                font-size: 1.25rem;
            }
        }

        h1 {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            margin-bottom: 8px;
        }

        .subtitle {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 1.1rem;
            transition: color 0.3s;
            pointer-events: none;
        }

        input {
            width: 100%;
            padding: 13px 16px 13px 46px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 11px;
            color: #09090b;
            font-size: 0.96rem;
            font-weight: 500;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
            outline: none;
        }

        input::placeholder {
            color: #475569;
            opacity: 1;
        }

        input:focus {
            border-color: #4f46e5;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.16);
        }

        .form-group:focus-within .input-icon {
            color: #4f46e5;
        }

        button {
            width: 100%;
            padding: 13px 16px;
            background: #4f46e5;
            color: #ffffff;
            border: 1px solid #4f46e5;
            border-radius: 11px;
            cursor: pointer;
            font-size: 0.98rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            transition: background-color 0.15s ease, border-color 0.15s ease;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        button:hover {
            background: #4338ca;
            border-color: #4338ca;
        }

        button:active {
            filter: brightness(0.95);
        }

        .btn-portal {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            padding: 13px 16px;
            margin-top: 12px;
            background: #f1f5f9;
            color: #09090b;
            border: 1px solid #cbd5e1;
            border-radius: 11px;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .btn-portal:hover {
            background: #e2e8f0;
            border-color: #94a3b8;
            color: #09090b;
        }

        .error-alert {
            background: #fef2f2;
            border-left: 4px solid var(--error);
            color: #991b1b;
            padding: 14px 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: shake 0.5s;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            75% { transform: translateX(6px); }
        }
    </style>
</head>
<body>
    @php
        $loginBg = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'login_background')->value('value');
        if (!$loginBg && file_exists(public_path('uploads/company/1784439527_login_incredibly-beautiful-sunset-sun-lake-sunrise-landscape-panorama-nature-sky-amazing-colorful-clouds-fantasy-design-115177001.webp'))) {
            $loginBg = 'uploads/company/1784439527_login_incredibly-beautiful-sunset-sun-lake-sunrise-landscape-panorama-nature-sky-amazing-colorful-clouds-fantasy-design-115177001.webp';
        }
    @endphp

    @if($loginBg)
    <!-- Device Auto-Fit Background Image Container -->
    <div class="device-bg-container">
        <img src="{{ asset($loginBg) }}" alt="Login Background" class="device-bg-img" onerror="this.style.display='none';">
        <div class="device-bg-overlay"></div>
    </div>
    @endif

    <div class="login-wrapper">
        <div class="login-card">
            <div class="logo-container">
                @php
                    $companyName = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'company_name')->value('value') ?? 'ABS NET';
                    $companyLogo = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'company_logo')->value('value');
                    $useAnimatedBrand = file_exists(public_path('branding/absnet-logo.mp4'))
                        && (!$companyLogo || str_contains($companyLogo, 'ABS NET Logo Design'));
                @endphp
                
                @if($useAnimatedBrand)
                    <div class="brand-logo-wrap">
                        <video autoplay loop muted playsinline poster="{{ asset('branding/absnet-logo.png') }}" class="brand-logo">
                            <source src="{{ asset('branding/absnet-logo.mp4') }}" type="video/mp4">
                            <img src="{{ asset('branding/absnet-logo.gif') }}" alt="{{ $companyName }} Logo" class="brand-logo">
                        </video>
                    </div>
                @elseif($companyLogo)
                    <div class="brand-logo-wrap">
                        <img src="{{ asset($companyLogo) }}" alt="{{ $companyName }} Logo" class="brand-logo" onerror="this.onerror=null; this.style.display='none'; document.getElementById('fallbackLogoIcon').style.display='inline-block';">
                    </div>
                    <i id="fallbackLogoIcon" class="fas fa-network-wired logo-icon" style="display:none;"></i>
                @else
                    <i class="fas fa-network-wired logo-icon"></i>
                @endif
                
                <h1>{{ $companyName }}</h1>
                <div class="subtitle">Enter your credentials to continue</div>
            </div>
            
            @if($errors->any())
                <div class="error-alert">
                    <i class="fas fa-exclamation-circle" style="font-size:1.1rem;"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf
                <div class="form-group">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" id="username" name="username" placeholder="Username" required autofocus autocomplete="off">
                </div>
                
                <div class="form-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" id="password" name="password" placeholder="Password" required>
                </div>

                <button type="submit">
                    Sign In <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <a href="{{ route('portal.login') }}" class="btn-portal">
                Customer Portal Login <i class="fas fa-user-circle" style="margin-left: 8px;"></i>
            </a>
        </div>
    </div>
</body>
</html>
