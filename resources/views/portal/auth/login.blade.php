<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Customer Login - Portal</title>
    
    <!-- PWA & Mobile Web App Meta Tags -->
    <link rel="manifest" href="/manifest.json">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#0f172a">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @php
        $faviconPath = 'branding/absnet-icon.png';
        try {
            $storedLogo = \Illuminate\Support\Facades\Cache::remember('company_logo', 3600, function () {
                return \Illuminate\Support\Facades\DB::table('settings')->where('key', 'company_logo')->value('value');
            });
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

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-primary);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 16px;
            overflow-x: hidden;
            position: relative;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-primary);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            min-height: 100dvh;
            margin: 0;
            padding: 16px;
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
                object-position: center 25%;
            }
        }

        .brand-logo-wrap {
            background: #ffffff;
            padding: 10px 18px;
            border-radius: 18px;
            display: inline-block;
            margin: 0 auto 14px auto;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.85);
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
            button.btn-login {
                padding: 14px;
                font-size: 1rem;
                border-radius: 12px;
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

        .ambient-glow {
            position: absolute; width: 450px; height: 450px; border-radius: 50%; filter: blur(120px); opacity: 0.18; z-index: 0; animation: pulse 8s ease-in-out infinite alternate; pointer-events: none;
        }
        .ambient-glow.blue { background: var(--accent-blue); top: -100px; left: -100px; }
        .ambient-glow.purple { background: var(--accent-purple); bottom: -100px; right: -100px; animation-delay: -4s; }

        @keyframes pulse {
            0% { transform: scale(0.8) translate(0, 0); opacity: 0.12; }
            100% { transform: scale(1.2) translate(30px, -30px); opacity: 0.28; }
        }

        /* PWA Install Notification Banner */
        .pwa-install-banner {
            position: fixed;
            top: 16px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 999;
            width: calc(100% - 32px);
            max-width: 440px;
            background: linear-gradient(135deg, rgba(30,41,59,0.95), rgba(15,23,42,0.95));
            border: 1px solid rgba(56, 189, 248, 0.4);
            border-radius: 16px;
            padding: 14px 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            animation: slideDown 0.5s ease-out forwards;
        }

        @keyframes slideDown { 0% { opacity: 0; transform: translate(-50%, -20px); } 100% { opacity: 1; transform: translate(-50%, 0); } }

        .pwa-banner-content { display: flex; align-items: center; gap: 12px; }
        .pwa-icon { width: 40px; height: 40px; background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: #fff; flex-shrink: 0; }

        .login-wrapper { position: relative; z-index: 10; width: 100%; max-width: 420px; margin: auto; }

        .login-card {
            background: rgba(30, 41, 59, 0.65);
            backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px);
            border: 1px solid var(--glass-border); border-radius: 28px; padding: 40px 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255,255,255,0.1);
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes slideUp { 0% { opacity: 0; transform: translateY(40px); } 100% { opacity: 1; transform: translateY(0); } }

        .logo-container { text-align: center; margin-bottom: 32px; }
        h1 { font-size: 1.6rem; font-weight: 700; margin-bottom: 6px; letter-spacing: -0.5px; }
        .subtitle { color: var(--text-secondary); font-size: 0.92rem; }

        .form-group { margin-bottom: 20px; position: relative; }
        .input-icon { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: var(--text-secondary); font-size: 1.1rem; transition: color 0.3s; pointer-events: none; }
        input {
            width: 100%; padding: 16px 16px 16px 52px; background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255,255,255,0.12); border-radius: 16px; color: #fff; font-size: 1rem; transition: all 0.3s; outline: none; box-shadow: inset 0 2px 4px rgba(0,0,0,0.2);
        }
        input::placeholder { color: var(--text-secondary); opacity: 0.7; }
        input:focus { border-color: var(--accent-blue); background: rgba(15, 23, 42, 0.85); box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.18), inset 0 2px 4px rgba(0,0,0,0.2); }
        .form-group:focus-within .input-icon { color: var(--accent-blue); }

        button.btn-login {
            width: 100%; padding: 16px; background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            color: white; border: none; border-radius: 16px; cursor: pointer; font-size: 1.05rem; font-weight: 700;
            transition: all 0.3s; box-shadow: 0 10px 25px -5px rgba(56, 189, 248, 0.5); display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 10px;
        }
        button.btn-login:hover { transform: translateY(-2px); box-shadow: 0 15px 30px -5px rgba(56, 189, 248, 0.7); filter: brightness(1.1); }
        button.btn-login:active { transform: translateY(1px); }

        .error-alert { background: rgba(239, 68, 68, 0.12); border-left: 4px solid var(--error); color: #fca5a5; padding: 14px 16px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem; display: flex; align-items: center; gap: 12px; animation: shake 0.5s; }
        @keyframes shake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }

        /* Floating WhatsApp Chat Button */
        .whatsapp-float-btn {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9990;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .whatsapp-float-btn:hover {
            transform: scale(1.08);
        }
        .whatsapp-icon-box {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #25D366, #128C7E);
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            box-shadow: 0 8px 24px rgba(37, 211, 102, 0.45);
            position: relative;
            z-index: 2;
        }
        .whatsapp-pulse {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: rgba(37, 211, 102, 0.5);
            animation: whatsappPulse 2s infinite;
            z-index: 1;
        }
        @keyframes whatsappPulse {
            0% { transform: scale(0.95); opacity: 0.8; }
            70% { transform: scale(1.6); opacity: 0; }
            100% { transform: scale(0.95); opacity: 0; }
        }
        .whatsapp-tooltip {
            background: rgba(15, 23, 42, 0.92);
            color: #ffffff;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.86rem;
            font-weight: 600;
            white-space: nowrap;
            box-shadow: 0 4px 18px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.12);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: opacity 0.3s, transform 0.3s;
            pointer-events: none;
        }
        @media (max-width: 576px) {
            .whatsapp-float-btn {
                bottom: 18px;
                right: 18px;
            }
            .whatsapp-icon-box {
                width: 50px;
                height: 50px;
                font-size: 26px;
            }
            .whatsapp-pulse {
                width: 50px;
                height: 50px;
            }
            .whatsapp-tooltip {
                display: none;
            }
        }
    </style>
</head>
<body>
    @php
        $logoutBg = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'logout_background')->value('value');
        if (!$logoutBg && file_exists(public_path('uploads/company/1784439527_logout_incredibly-beautiful-sunset-sun-lake-sunrise-landscape-panorama-nature-sky-amazing-colorful-clouds-fantasy-design-115177001.webp'))) {
            $logoutBg = 'uploads/company/1784439527_logout_incredibly-beautiful-sunset-sun-lake-sunrise-landscape-panorama-nature-sky-amazing-colorful-clouds-fantasy-design-115177001.webp';
        }
    @endphp

    @if($logoutBg)
    <!-- Device Auto-Fit Background Image Container -->
    <div class="device-bg-container">
        <img src="{{ asset($logoutBg) }}" alt="Logout Background" class="device-bg-img" onerror="this.style.display='none';">
        <div class="device-bg-overlay"></div>
    </div>
    @endif
    <div class="ambient-glow blue"></div>
    <div class="ambient-glow purple"></div>

    <!-- PWA Install Banner Prompt -->
    <div id="pwaInstallBanner" class="pwa-install-banner" style="display: none;">
        <div class="pwa-banner-content">
            <div class="pwa-icon">
                <i class="fas fa-mobile-alt"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: 0.9rem; color: #fff;">Install ABSNET App</div>
                <div style="font-size: 0.78rem; color: var(--text-secondary);">Add shortcut to home screen for 1-tap access</div>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 8px;">
            <button onclick="installPWA()" style="background: var(--accent-blue); color: #fff; border: none; padding: 8px 14px; border-radius: 10px; font-weight: 600; font-size: 0.82rem; cursor: pointer; white-space: nowrap;">
                Install
            </button>
            <button onclick="dismissPWA()" style="background: transparent; color: var(--text-secondary); border: none; font-size: 1rem; cursor: pointer; padding: 4px 8px;">
                ✕
            </button>
        </div>
    </div>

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
                    <i id="fallbackLogoIcon" class="fas fa-network-wired" style="display:none; font-size: 48px; background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 16px; filter: drop-shadow(0 10px 15px rgba(56, 189, 248, 0.3));"></i>
                @else
                    <i class="fas fa-network-wired" style="font-size: 48px; background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 16px; display: inline-block; filter: drop-shadow(0 10px 15px rgba(56, 189, 248, 0.3));"></i>
                @endif
                
                <h1>{{ $companyName }}</h1>
                <div class="subtitle">Self-Service Customer Portal</div>
            </div>
            
            @if(session('error'))
                <div class="error-alert">
                    <i class="fas fa-exclamation-circle" style="font-size:1.1rem;"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="error-alert">
                    <i class="fas fa-exclamation-circle" style="font-size:1.1rem;"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('portal.login.submit') }}" method="POST">
                @csrf
                <div class="form-group">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" id="username" name="username" placeholder="Username, Email, or Phone" required autofocus autocomplete="off">
                </div>
                
                <div class="form-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" id="password" name="password" placeholder="Password" required>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
                    <label style="display:flex; align-items:center; gap:8px; color:var(--text-secondary); font-size:0.88rem; cursor:pointer;">
                        <input type="checkbox" name="remember" style="width:auto; padding:0; box-shadow:none; accent-color:var(--accent-blue);"> Remember me
                    </label>
                    <a href="javascript:void(0)" onclick="openForgotModal()" style="color:var(--accent-blue); text-decoration:none; font-size:0.88rem; font-weight: 500;">Forgot Password?</a>
                </div>

                <button type="submit" class="btn-login">
                    Login to Portal <i class="fas fa-arrow-right"></i>
                </button>
                <div style="text-align: center; margin-top: 16px;">
                    <a href="{{ route('apps.hub') }}" style="color: #38bdf8; text-decoration: none; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fab fa-android"></i> Download ABSNET Customer Android App
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Multi-Option Forgot Password Modal -->
    <div id="forgotPasswordModal" class="modal" style="display:none;">
        <div class="modal-content" style="max-width: 440px; padding: 28px; position: relative;">
            <button onclick="closeForgotModal()" style="position: absolute; top: 16px; right: 16px; background: transparent; border: none; color: var(--text-secondary); font-size: 1.2rem; cursor: pointer;">✕</button>

            <div style="text-align: center; margin-bottom: 20px;">
                <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(56, 189, 248, 0.12); color: var(--accent-blue); display: inline-flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-bottom: 12px;">
                    <i class="fas fa-key"></i>
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 700; margin: 0 0 6px 0;">Reset Password</h2>
                <div style="color: var(--text-secondary); font-size: 0.88rem;">Choose your preferred recovery option</div>
            </div>

            <div id="forgotAlert" style="display: none; padding: 12px; border-radius: 10px; font-size: 0.88rem; margin-bottom: 16px;"></div>

            <!-- Step 1: Option Selection & Identity Input -->
            @php
                $opts = $enabledForgotOptions ?? ['sms' => true, 'email' => true, 'whatsapp' => true, 'account_id' => true];
            @endphp
            <div id="forgotStep1">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 18px;">
                    @if(!empty($opts['sms']))
                    <button type="button" class="forgot-opt-btn" data-opt="phone_sms" onclick="selectForgotOption('phone_sms')">
                        <i class="fas fa-comment-alt" style="color: #38bdf8;"></i> SMS OTP
                    </button>
                    @endif

                    @if(!empty($opts['email']))
                    <button type="button" class="forgot-opt-btn" data-opt="email" onclick="selectForgotOption('email')">
                        <i class="fas fa-envelope" style="color: #818cf8;"></i> Email OTP
                    </button>
                    @endif

                    @if(!empty($opts['whatsapp']))
                    <button type="button" class="forgot-opt-btn" data-opt="whatsapp" onclick="selectForgotOption('whatsapp')">
                        <i class="fab fa-whatsapp" style="color: #25d366;"></i> WhatsApp
                    </button>
                    @endif

                    @if(!empty($opts['account_id']))
                    <button type="button" class="forgot-opt-btn" data-opt="account_id" onclick="selectForgotOption('account_id')">
                        <i class="fas fa-id-card" style="color: #f59e0b;"></i> Account ID
                    </button>
                    @endif
                </div>

                <form id="forgotFormStep1" onsubmit="handleSendOtp(event)">
                    <div class="form-group">
                        <i id="forgotInputIcon" class="fas fa-mobile-alt input-icon"></i>
                        <input type="text" id="forgotInput" placeholder="Enter Registered Phone Number" required autocomplete="off">
                    </div>

                    <div id="forgotPhoneGroup" class="form-group" style="display: none;">
                        <i class="fas fa-phone input-icon"></i>
                        <input type="text" id="forgotPhoneInput" placeholder="Enter Registered Phone Number" autocomplete="off">
                    </div>

                    <button type="submit" id="btnSendOtp" class="btn-login" style="margin-top: 8px;">
                        Send OTP Code <i class="fas fa-arrow-right"></i>
                    </button>
                </form>
            </div>

            <!-- Step 2: OTP Verification -->
            <div id="forgotStep2" style="display: none;">
                <div style="text-align: center; margin-bottom: 16px; color: var(--text-secondary); font-size: 0.9rem;">
                    <span id="forgotMaskedDest"></span>
                </div>

                <form id="forgotFormStep2" onsubmit="handleVerifyOtp(event)">
                    <div class="form-group">
                        <i class="fas fa-shield-alt input-icon"></i>
                        <input type="text" id="forgotOtpInput" placeholder="Enter 6-Digit OTP Code" maxlength="6" required style="letter-spacing: 4px; font-size: 1.2rem; font-weight: 700; text-align: center;">
                    </div>

                    <button type="submit" id="btnVerifyOtp" class="btn-login" style="margin-top: 8px;">
                        Verify OTP Code <i class="fas fa-check-circle"></i>
                    </button>
                </form>

                <div style="text-align: center; margin-top: 14px;">
                    <button onclick="backToStep1()" style="background: transparent; border: none; color: var(--accent-blue); font-size: 0.85rem; cursor: pointer; text-decoration: underline;">
                        Change recovery option
                    </button>
                </div>
            </div>

            <!-- Step 3: New Password Entry -->
            <div id="forgotStep3" style="display: none;">
                <form id="forgotFormStep3" onsubmit="handleResetPassword(event)">
                    <div class="form-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="forgotNewPassword" placeholder="Enter New Password" required minlength="4">
                    </div>

                    <div class="form-group">
                        <i class="fas fa-check-double input-icon"></i>
                        <input type="password" id="forgotConfirmPassword" placeholder="Confirm New Password" required minlength="4">
                    </div>

                    <button type="submit" id="btnResetPass" class="btn-login" style="margin-top: 8px;">
                        Update & Save Password <i class="fas fa-save"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <style>
        /* Fullscreen Dimmed Modal Backdrop */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            background: rgba(15, 23, 42, 0.84);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal.open {
            display: flex !important;
            opacity: 1;
        }

        /* Opaque Glassmorphism Popup Container */
        .modal-content {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.98), rgba(15, 23, 42, 0.98));
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 24px;
            padding: 32px 28px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 25px 60px -12px rgba(0, 0, 0, 0.85), inset 0 1px 0 rgba(255, 255, 255, 0.15);
            transform: scale(0.92) translateY(20px);
            transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.3s ease;
            position: relative;
            color: var(--text-primary);
        }

        .modal.open .modal-content {
            transform: scale(1) translateY(0);
        }

        .forgot-opt-btn {
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: var(--text-secondary);
            padding: 12px 10px;
            border-radius: 12px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.25s ease;
        }
        .forgot-opt-btn.active, .forgot-opt-btn:hover {
            background: rgba(56, 189, 248, 0.15);
            border-color: var(--accent-blue);
            color: #fff;
            box-shadow: 0 0 12px rgba(56, 189, 248, 0.2);
        }

        @media (max-width: 480px) {
            .modal-content {
                padding: 24px 18px;
                border-radius: 20px;
            }
        }
    </style>

    <script>
        let currentForgotOption = 'phone_sms';

        function openForgotModal() {
            document.getElementById('forgotAlert').style.display = 'none';
            document.getElementById('forgotStep1').style.display = 'block';
            document.getElementById('forgotStep2').style.display = 'none';
            document.getElementById('forgotStep3').style.display = 'none';
            
            // Auto-select first available option
            const firstBtn = document.querySelector('.forgot-opt-btn');
            if (firstBtn) {
                selectForgotOption(firstBtn.dataset.opt);
            }
            
            document.getElementById('forgotPasswordModal').style.display = 'flex';
            document.getElementById('forgotPasswordModal').classList.add('open');
        }

        function closeForgotModal() {
            document.getElementById('forgotPasswordModal').classList.remove('open');
            setTimeout(() => {
                document.getElementById('forgotPasswordModal').style.display = 'none';
            }, 250);
        }

        function showForgotAlert(msg, isError = false) {
            const el = document.getElementById('forgotAlert');
            el.style.display = 'block';
            el.style.background = isError ? 'rgba(239, 68, 68, 0.15)' : 'rgba(16, 185, 129, 0.15)';
            el.style.border = isError ? '1px solid #ef4444' : '1px solid #10b981';
            el.style.color = isError ? '#fca5a5' : '#6ee7b7';
            el.innerHTML = msg;
        }

        function selectForgotOption(opt) {
            currentForgotOption = opt;
            document.querySelectorAll('.forgot-opt-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.opt === opt);
            });

            const inputEl = document.getElementById('forgotInput');
            const iconEl = document.getElementById('forgotInputIcon');
            const phoneGrp = document.getElementById('forgotPhoneGroup');
            const btnSend = document.getElementById('btnSendOtp');

            phoneGrp.style.display = 'none';
            const forgotPhoneEl = document.getElementById('forgotPhoneInput');
            if (forgotPhoneEl) forgotPhoneEl.required = false;

            if (opt === 'email') {
                iconEl.className = 'fas fa-envelope input-icon';
                inputEl.placeholder = 'Enter Registered Email Address';
                inputEl.type = 'email';
                btnSend.innerHTML = 'Send Email OTP <i class="fas fa-paper-plane"></i>';
            } else if (opt === 'whatsapp') {
                iconEl.className = 'fab fa-whatsapp input-icon';
                inputEl.placeholder = 'Enter WhatsApp Phone Number';
                inputEl.type = 'text';
                btnSend.innerHTML = 'Send WhatsApp OTP <i class="fas fa-paper-plane"></i>';
            } else if (opt === 'account_id') {
                iconEl.className = 'fas fa-user-tag input-icon';
                inputEl.placeholder = 'Enter Portal Username or Subscriber ID';
                inputEl.type = 'text';
                phoneGrp.style.display = 'block';
                if (forgotPhoneEl) forgotPhoneEl.required = true;
                btnSend.innerHTML = 'Verify Identity <i class="fas fa-user-check"></i>';
            } else {
                iconEl.className = 'fas fa-mobile-alt input-icon';
                inputEl.placeholder = 'Enter Registered Phone Number';
                inputEl.type = 'text';
                btnSend.innerHTML = 'Send SMS OTP <i class="fas fa-paper-plane"></i>';
            }
        }

        async function handleSendOtp(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSendOtp');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            document.getElementById('forgotAlert').style.display = 'none';

            try {
                const res = await fetch('/portal/forgot-password/send-otp', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        option: currentForgotOption,
                        input_value: document.getElementById('forgotInput').value,
                        phone_value: document.getElementById('forgotPhoneInput').value
                    })
                });

                const data = await res.json();

                if (!data.success) {
                    showForgotAlert(data.message, true);
                    return;
                }

                if (data.verified) {
                    showForgotAlert(data.message, false);
                    document.getElementById('forgotStep1').style.display = 'none';
                    document.getElementById('forgotStep3').style.display = 'block';
                } else {
                    showForgotAlert(data.message, false);
                    document.getElementById('forgotOtpInput').value = '';
                    document.getElementById('forgotMaskedDest').innerText = `Sent to ${data.masked}`;
                    document.getElementById('forgotStep1').style.display = 'none';
                    document.getElementById('forgotStep2').style.display = 'block';
                }
            } catch (err) {
                showForgotAlert('An unexpected error occurred. Please try again.', true);
            } finally {
                btn.disabled = false;
                btn.innerHTML = currentForgotOption === 'account_id' ? 'Verify Identity <i class="fas fa-user-check"></i>' : 'Send OTP Code <i class="fas fa-paper-plane"></i>';
            }
        }

        async function handleVerifyOtp(e) {
            e.preventDefault();
            const btn = document.getElementById('btnVerifyOtp');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';

            try {
                const res = await fetch('/portal/forgot-password/verify-otp', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        otp_code: document.getElementById('forgotOtpInput').value
                    })
                });

                const data = await res.json();

                if (!data.success) {
                    showForgotAlert(data.message, true);
                    return;
                }

                showForgotAlert(data.message, false);
                document.getElementById('forgotStep2').style.display = 'none';
                document.getElementById('forgotStep3').style.display = 'block';
            } catch (err) {
                showForgotAlert('Failed to verify OTP. Please try again.', true);
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Verify OTP Code <i class="fas fa-check-circle"></i>';
            }
        }

        function backToStep1() {
            document.getElementById('forgotStep2').style.display = 'none';
            document.getElementById('forgotStep1').style.display = 'block';
        }

        async function handleResetPassword(e) {
            e.preventDefault();
            const pass = document.getElementById('forgotNewPassword').value;
            const confirm = document.getElementById('forgotConfirmPassword').value;

            if (pass !== confirm) {
                showForgotAlert('Passwords do not match. Please check and re-enter.', true);
                return;
            }

            const btn = document.getElementById('btnResetPass');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';

            try {
                const res = await fetch('/portal/forgot-password/reset', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        password: pass,
                        password_confirmation: confirm
                    })
                });

                const data = await res.json();

                if (!data.success) {
                    showForgotAlert(data.message, true);
                    return;
                }

                showForgotAlert(data.message, false);
                setTimeout(() => {
                    closeForgotModal();
                    toast('Password reset successfully! Please log in.', false);
                }, 1800);
            } catch (err) {
                showForgotAlert('Failed to reset password. Please try again.', true);
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Update & Save Password <i class="fas fa-save"></i>';
            }
        }
    </script>

    <script>
        // Register Service Worker for PWA
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then(reg => console.log('PWA ServiceWorker registered:', reg.scope))
                    .catch(err => console.log('ServiceWorker registration failed: ', err));
            });
        }

        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            showInstallBanner();
        });

        window.addEventListener('appinstalled', () => {
            deferredPrompt = null;
            dismissPWA();
            console.log('PWA installed successfully');
        });

        function showInstallBanner() {
            if (window.matchMedia('(display-mode: standalone)').matches || navigator.standalone) {
                return; // Already running as PWA
            }
            if (!localStorage.getItem('pwa_prompt_dismissed')) {
                const banner = document.getElementById('pwaInstallBanner');
                if (banner) banner.style.display = 'flex';
            }
        }

        async function installPWA() {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                try {
                    const choiceResult = await deferredPrompt.userChoice;
                    if (choiceResult && choiceResult.outcome === 'accepted') {
                        console.log('User accepted PWA installation');
                    }
                } catch(err) {}
                deferredPrompt = null;
                dismissPWA();
            } else {
                const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
                if (isIOS) {
                    alert('📱 To install ABSNET App on iOS:\n\n1. Tap Share button at bottom (square with up arrow ⎋)\n2. Scroll down & tap "Add to Home Screen" ⊕');
                } else {
                    alert('📱 To install ABSNET App:\n\n1. Tap browser menu (3 dots at top right)\n2. Tap "Install App" or "Add to Home Screen"');
                }
            }
        }

        function dismissPWA() {
            const banner = document.getElementById('pwaInstallBanner');
            if (banner) banner.style.display = 'none';
            localStorage.setItem('pwa_prompt_dismissed', 'true');
        }

        // Auto display banner after 1.5 seconds if not dismissed
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(showInstallBanner, 1500);
        });
    </script>
    <!-- Floating WhatsApp Chat Button -->
    @php
        $whatsappNumber = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'company_phone')->value('value')
            ?? \Illuminate\Support\Facades\DB::table('settings')->where('key', 'phone')->value('value')
            ?? '7006706169';
        $whatsappClean = preg_replace('/[^0-9]/', '', $whatsappNumber);
        if (strlen($whatsappClean) === 10) {
            $whatsappClean = '91' . $whatsappClean;
        }
        if (empty($whatsappClean)) {
            $whatsappClean = '917006706169';
        }
    @endphp

    <a href="https://wa.me/{{ $whatsappClean }}?text=Hello%2C%20I%20need%20assistance%20with%20my%20Customer%20Portal%20account." 
       target="_blank" 
       rel="noopener noreferrer" 
       class="whatsapp-float-btn"
       title="Chat with Customer Support on WhatsApp"
       aria-label="Chat on WhatsApp">
        <div class="whatsapp-pulse"></div>
        <div class="whatsapp-icon-box">
            <i class="fab fa-whatsapp"></i>
        </div>
        <span class="whatsapp-tooltip">Chat with us on WhatsApp</span>
    </a>
</body>
</html>
