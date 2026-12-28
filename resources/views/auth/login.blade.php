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
    <style>
        :root {
            --bg-dark: #0f172a;
            --card-bg: #1e293b;
            --accent-blue: #38bdf8;
            --accent-purple: #818cf8;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --glass-border: rgba(255,255,255,0.08);
            --error: #ef4444;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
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
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 40px 34px;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.65);
            animation: slideUp 0.28s ease-out;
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
            padding: 14px 16px 14px 48px;
            background: #090e1a;
            border: 1px solid #334155;
            border-radius: 10px;
            color: #f8fafc;
            font-size: 1rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            outline: none;
        }

        input::placeholder {
            color: #94a3b8;
            opacity: 1;
        }

        input:focus {
            border-color: var(--accent-blue);
            background: #090e1a;
            box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.25);
        }

        .form-group:focus-within .input-icon {
            color: var(--accent-blue);
        }

        button {
            width: 100%;
            padding: 14px 16px;
            background: #2563eb;
            color: #ffffff;
            border: 1px solid #3b82f6;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.02rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            transition: background-color 0.15s ease, border-color 0.15s ease;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        button:hover {
            background: #1d4ed8;
            border-color: #60a5fa;
        }

        button:active {
            filter: brightness(0.95);
        }

        .btn-portal {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            padding: 14px 16px;
            margin-top: 14px;
            background: #141e33;
            color: #e2e8f0;
            border: 1px solid #334155;
            border-radius: 10px;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 600;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .btn-portal:hover {
            background: #1b2842;
            border-color: var(--accent-blue);
            color: #ffffff;
        }

        .error-alert {
            background: rgba(239, 68, 68, 0.1);
            border-left: 4px solid var(--error);
            color: #fca5a5;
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
