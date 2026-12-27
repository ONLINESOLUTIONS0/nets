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
            transform: scale(1.02);
            filter: brightness(0.85) contrast(1.05);
            transition: transform 0.5s ease, opacity 0.5s ease;
        }

        .device-bg-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            z-index: -9;
            background: radial-gradient(circle at 50% 40%, rgba(15, 23, 42, 0.45) 0%, rgba(15, 23, 42, 0.8) 100%);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            pointer-events: none;
        }

        @media (max-width: 768px) {
            .device-bg-img {
                object-fit: cover;
                object-position: center top;
            }
        }

        /* Ambient Background Glows */
        .ambient-glow {
            position: absolute;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.15;
            z-index: 0;
            animation: pulse 8s ease-in-out infinite alternate;
        }

        .ambient-glow.blue {
            background: var(--accent-blue);
            top: -150px;
            left: -150px;
        }

        .ambient-glow.purple {
            background: var(--accent-purple);
            bottom: -150px;
            right: -150px;
            animation-delay: -4s;
        }

        @keyframes pulse {
            0% { transform: scale(0.8) translate(0, 0); opacity: 0.1; }
            100% { transform: scale(1.2) translate(30px, -30px); opacity: 0.25; }
        }

        .login-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            padding: 0;
        }

        .login-card {
            background: rgba(30, 41, 59, 0.68);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 44px 36px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255,255,255,0.1);
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes slideUp {
            0% { opacity: 0; transform: translateY(40px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .logo-container {
            text-align: center;
            margin-bottom: 32px;
        }

        .brand-logo-wrap {
            background: #ffffff;
            padding: 10px 18px;
            border-radius: 18px;
            display: inline-block;
            margin: 0 auto 16px auto;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.8);
        }

        .brand-logo {
            max-height: 76px;
            max-width: 235px;
            width: auto;
            height: auto;
            object-fit: contain;
            margin: 0 auto;
            display: block;
            border-radius: 8px;
        }

        .logo-icon {
            font-size: 50px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 14px;
            display: inline-block;
            filter: drop-shadow(0 10px 15px rgba(56, 189, 248, 0.2));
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
            padding: 16px 16px 16px 52px;
            background: rgba(15, 23, 42, 0.5);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 14px;
            color: #fff;
            font-size: 1rem;
            transition: all 0.3s;
            outline: none;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.2);
        }

        input::placeholder {
            color: var(--text-secondary);
            opacity: 0.7;
        }

        input:focus {
            border-color: var(--accent-blue);
            background: rgba(15, 23, 42, 0.8);
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.15), inset 0 2px 4px rgba(0,0,0,0.2);
        }

        .form-group:focus-within .input-icon {
            color: var(--accent-blue);
        }

        button {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            color: white;
            border: none;
            border-radius: 14px;
            cursor: pointer;
            font-size: 1.05rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            transition: all 0.3s;
            box-shadow: 0 10px 20px -10px rgba(56, 189, 248, 0.6);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -10px rgba(56, 189, 248, 0.8);
            filter: brightness(1.1);
        }

        button:active {
            transform: translateY(1px);
            box-shadow: 0 5px 10px -5px rgba(56, 189, 248, 0.6);
        }

        .btn-portal {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            padding: 16px;
            margin-top: 16px;
            background: transparent;
            color: var(--text-primary);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 14px;
            text-decoration: none;
            font-size: 1.05rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-portal:hover {
            background: rgba(255,255,255,0.05);
            border-color: var(--accent-blue);
            color: var(--accent-blue);
            transform: translateY(-2px);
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

    <div class="ambient-glow blue"></div>
    <div class="ambient-glow purple"></div>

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
