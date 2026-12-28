<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Customer Portal</title>
    
    <!-- PWA & Mobile App Meta -->
    <link rel="manifest" href="/manifest.json">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="theme-color" content="#f6f8fb">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @php
        $faviconPath = 'favicon.ico';
        try {
            $faviconPath = \Illuminate\Support\Facades\Cache::remember('company_logo', 3600, function () {
                return \Illuminate\Support\Facades\DB::table('settings')->where('key', 'company_logo')->value('value') ?? 'favicon.ico';
            });
        } catch (\Exception $e) {
            // fallback
        }
    @endphp
    <link rel="icon" href="{{ asset($faviconPath) }}">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <script src="{{ asset('js/spa-nav.js') }}?v={{ filemtime(public_path('js/spa-nav.js')) }}" defer></script>
    <script>
        (function() {
            if (!localStorage.getItem('absnet_ui_v4')) {
                ['theme', 'customAccent', 'customTextPrimary', 'customTextSecondary', 'customBg'].forEach(k => localStorage.removeItem(k));
                localStorage.setItem('absnet_ui_v4', '1');
            }
            const currentTheme = localStorage.getItem('theme') || 'light';
            if (currentTheme === 'light') document.documentElement.setAttribute('data-theme', 'light');
            else document.documentElement.removeAttribute('data-theme');

            const customAccent = localStorage.getItem('customAccent');
            if (customAccent) document.documentElement.style.setProperty('--accent-blue', customAccent);
        })();
    </script>
    <style>
        :root {
            --bg-dark: #09090b;
            --bg-color: #09090b;
            --card-bg: #141418;
            --card-bg-hover: #1b1b22;
            --surface-subtle: #1e1e26;
            --surface-color: #1e1e26;
            --input-bg: #0c0c10;
            --accent-blue: #6366f1;
            --accent-purple: #818cf8;
            --accent-green: #10b981;
            --accent-red: #f43f5e;
            --accent-amber: #f59e0b;
            --text-primary: #fafafa;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --text-color: #fafafa;
            --glass-border: #27272a;
            --border-color: #27272a;
            --border-strong: #3f3f46;
            --success: #10b981;
            --danger: #f43f5e;
            --warning: #f59e0b;
            --radius-sm: 10px;
        }
        [data-theme="light"] {
            --bg-dark: #f6f8fb;
            --bg-color: #f6f8fb;
            --card-bg: #ffffff;
            --card-bg-hover: #f8fafc;
            --surface-subtle: #f1f5f9;
            --surface-color: #f1f5f9;
            --input-bg: #ffffff;
            --text-primary: #09090b;
            --text-secondary: #334155;
            --text-muted: #475569;
            --text-color: #09090b;
            --glass-border: #e2e8f0;
            --border-color: #e2e8f0;
            --border-strong: #cbd5e1;
            --accent-blue: #4f46e5;
            --accent-purple: #6d28d9;
            --accent-green: #059669;
            --accent-red: #dc2626;
            --accent-amber: #b45309;
            --success: #059669;
            --danger: #dc2626;
            --warning: #d97706;
        }
        [data-theme="light"] .navbar {
            background: rgba(255, 255, 255, 0.94);
            border-bottom: 1px solid #e2e8f0;
        }
        [data-theme="light"] .mobile-bottom-nav {
            background: rgba(255, 255, 255, 0.98);
            border-top: 1px solid #e2e8f0;
        }
        [data-theme="light"] .navbar-brand { color: #09090b; }
        [data-theme="light"] .nav-links a { color: #334155; }
        [data-theme="light"] .nav-links a:hover, [data-theme="light"] .nav-links a.active { color: var(--accent-blue); }
        [data-theme="light"] .card { box-shadow: 0 2px 10px rgba(9, 9, 11, 0.04); border: 1px solid #e2e8f0; }

        /* Modern Portal Design System Tokens & Surfaces */
        .portal-surface {
            background: rgba(128, 128, 128, 0.08);
            border: 1px solid var(--border-color);
            border-radius: 14px;
        }
        .portal-seg-tabs {
            display: flex;
            gap: 4px;
            padding: 4px;
            background: rgba(128, 128, 128, 0.1);
            border-radius: 14px;
            border: 1px solid var(--border-color);
        }
        .portal-seg-btn {
            flex: 1;
            background: transparent;
            color: var(--text-secondary);
            border: none;
            padding: 9px 10px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.82rem;
            cursor: pointer;
            transition: background 0.16s ease, color 0.16s ease, transform 0.12s ease;
            touch-action: manipulation;
        }
        .portal-seg-btn.active {
            background: var(--accent-blue);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(56, 189, 248, 0.28);
        }
        .portal-input {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: var(--bg-dark);
            color: var(--text-primary);
            font-size: 0.9rem;
            outline: none;
            box-sizing: border-box;
        }
        .portal-input:focus {
            border-color: var(--accent-blue);
        }
        .portal-page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
        }
        .portal-page-header h2 {
            margin: 0;
            font-size: 1.24rem;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.02em;
        }
        .portal-page-header p {
            margin: 2px 0 0;
            color: var(--text-secondary);
            font-size: 0.8rem;
        }
        @media (max-width: 768px) {
            .portal-page-header h2 { font-size: 1.1rem; }
            .portal-seg-btn { font-size: 0.72rem; padding: 6px 5px; }
        }
        
        /* Modal & UI Elements */
        .action-btn {
            background: rgba(255,255,255,0.1); border: none; color: var(--text-primary);
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: 0.2s;
        }
        .action-btn:hover { background: rgba(255,255,255,0.2); }
        [data-theme="light"] .action-btn { background: rgba(0,0,0,0.05); color: var(--text-primary); }
        [data-theme="light"] .action-btn:hover { background: rgba(0,0,0,0.1); }
        
        .modal {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7);
            z-index: 10000; align-items: center; justify-content: center;
            opacity: 0; transition: opacity 0.3s; backdrop-filter: blur(6px);
        }
        .modal.open { opacity: 1; }
        .modal-content {
            background: var(--card-bg); border-radius: 16px; padding: 24px;
            width: calc(100% - 32px); max-width: 400px; border: 1px solid var(--border-color);
            transform: translateY(20px); transition: transform 0.3s;
        }
        .modal.open .modal-content { transform: translateY(0); }
        .modal-content h2 { margin-bottom: 20px; font-size: 1.25rem; display: flex; align-items: center; gap: 10px; }
        
        .btn { padding: 10px 16px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; font-size: 0.9rem; transition: 0.2s; }
        .btn.primary { background: var(--accent-blue); color: #fff; }
        .btn.primary:hover { opacity: 0.9; }
        .btn.secondary { background: rgba(255,255,255,0.1); color: var(--text-primary); }
        [data-theme="light"] .btn.secondary { background: rgba(0,0,0,0.05); }
        
        #toast-container { position: fixed; bottom: 80px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; }
        .toast { background: var(--card-bg); color: var(--text-primary); padding: 12px 20px; border-radius: 12px; border-left: 4px solid var(--success); box-shadow: 0 4px 15px rgba(0,0,0,0.3); display: flex; align-items: center; gap: 10px; animation: slideIn 0.3s ease-out forwards; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes fadeOut { to { transform: translateX(20px); opacity: 0; } }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif; -webkit-tap-highlight-color: transparent; }

        body {
            background-color: var(--bg-dark);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top Navigation */
        .navbar {
            background: var(--card-bg);
            border-bottom: 1px solid var(--border-color);
            padding: 0 24px;
            height: 68px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 1px 3px rgba(9, 9, 11, 0.05);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-primary);
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        
        .navbar-brand i {
            font-size: 1.35rem;
            color: var(--accent-blue);
        }

        .nav-links {
            display: flex;
            gap: 24px;
        }

        .nav-links a {
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            padding: 8px 0;
            transition: 0.2s;
            position: relative;
        }

        .nav-links a:hover, .nav-links a.active {
            color: var(--accent-blue);
        }

        .nav-links a.active::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--accent-blue);
            border-radius: 2px;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: bold;
        }

        .btn-logout {
            background: rgba(239, 68, 68, 0.12);
            color: var(--danger);
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.2s;
            text-decoration: none;
            font-size: 0.88rem;
        }

        .btn-logout:hover {
            background: rgba(239, 68, 68, 0.2);
        }

        /* PWA Install Notification Banner */
        .pwa-install-banner {
            position: fixed;
            top: 78px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 999;
            width: calc(100% - 32px);
            max-width: 460px;
            background: var(--card-bg);
            color: var(--text-primary);
            border: 1px solid var(--border-strong);
            border-radius: 14px;
            padding: 12px 16px;
            box-shadow: 0 12px 30px rgba(9, 9, 11, 0.16);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            animation: slideDown 0.25s ease-out forwards;
        }

        @keyframes slideDown { 0% { opacity: 0; transform: translate(-50%, -20px); } 100% { opacity: 1; transform: translate(-50%, 0); } }

        .pwa-banner-content { display: flex; align-items: center; gap: 12px; }
        .pwa-icon { width: 36px; height: 36px; background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple)); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; color: #fff; flex-shrink: 0; }

        /* Mobile Bottom App Navigation Bar */
        .mobile-bottom-nav {
            display: none;
        }

        /* Main Content Area */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 14px 16px;
            width: 100%;
            flex: 1;
        }
        
        .card {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        /* Mobile Application Responsive Design — Modern Native Dock & App Header */
        @media (max-width: 768px) {
            .portal-ambient-glow { display: none; }
            .nav-links { display: none; }
            .navbar {
                padding: 0 14px;
                height: 58px;
                justify-content: space-between;
                overflow: hidden;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
                background: var(--card-bg) !important;
                border-bottom: 1px solid var(--border-color);
            }
            .navbar-brand {
                font-size: 0.95rem !important;
                font-weight: 800;
                max-width: 42vw;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                flex-shrink: 1;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .navbar-brand i {
                width: 30px;
                height: 30px;
                border-radius: 10px;
                background: rgba(56, 189, 248, 0.14);
                color: var(--accent-blue);
                -webkit-text-fill-color: currentColor;
                -webkit-background-clip: border-box;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 0.9rem;
                flex-shrink: 0;
            }
            .user-menu { gap: 8px !important; flex-shrink: 0; }
            .user-menu .action-btn { width: 34px !important; height: 34px !important; }
            .user-avatar { width: 32px; height: 32px; font-size: 0.85rem; }
            .btn-logout { padding: 6px 10px; font-size: 0.8rem; border-radius: 10px; border: 1px solid rgba(239, 68, 68, 0.25); display: inline-flex; align-items: center; justify-content: center; }
            .whatsapp-float-btn { display: none !important; }
            .container {
                padding: 8px 10px;
                padding-bottom: calc(84px + env(safe-area-inset-bottom, 0px)) !important;
            }
            .card {
                border-radius: 14px;
                padding: 10px 12px;
                margin-bottom: 10px;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
            }
            .user-name { display: none; }

            .mobile-bottom-nav {
                display: flex;
                position: fixed;
                bottom: calc(10px + env(safe-area-inset-bottom, 0px));
                left: 10px;
                right: 10px;
                height: 62px;
                background: var(--card-bg);
                border: 1px solid var(--border-color);
                border-radius: 22px;
                z-index: 1000;
                justify-content: space-around;
                align-items: center;
                padding: 4px 6px;
                box-shadow: 0 12px 32px rgba(0, 0, 0, 0.28);
            }

            .mobile-nav-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-decoration: none;
                color: var(--text-secondary);
                font-size: 0.68rem;
                font-weight: 600;
                gap: 3px;
                flex: 1;
                height: 50px;
                transition: transform 0.16s ease, background 0.16s ease, color 0.16s ease;
                position: relative;
                border-radius: 16px;
                margin: 0 2px;
                touch-action: manipulation;
                -webkit-tap-highlight-color: transparent;
            }

            .mobile-nav-item i {
                font-size: 1.15rem;
                transition: transform 0.16s ease, color 0.16s ease;
            }

            .mobile-nav-item:active {
                transform: scale(0.92);
            }

            .mobile-nav-item.active {
                color: var(--accent-blue);
                font-weight: 700;
                background: rgba(56, 189, 248, 0.14);
            }

            .mobile-nav-item.active i {
                transform: translateY(-1px);
                color: var(--accent-blue);
            }

            .mobile-nav-item.active::before {
                display: none;
            }

            #toast-container {
                bottom: calc(86px + env(safe-area-inset-bottom, 0px));
                right: 14px;
                left: 14px;
            }
            .toast {
                width: 100%;
            }
        }
        @media (hover: none) {
            .card:hover, .kpi-card:hover, .m-quick-tile:hover { transform: none !important; }
        }/* ==========================================================================
           CUSTOMER PORTAL REFINED ANIMATION SYSTEM
           ========================================================================== */

        /* 1. Flutter-Style Directional Page Transitions */
        @keyframes flutterSlideInLeft {
            from { opacity: 0.3; transform: translateX(18px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes flutterSlideInRight {
            from { opacity: 0.3; transform: translateX(-18px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes flutterFadeUp {
            from { opacity: 0.4; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes portalPageFadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        html {
            overscroll-behavior-y: contain;
            overflow-x: clip;
        }
        body {
            overflow-x: clip;
        }

        @keyframes portalCardScaleIn {
            from {
                opacity: 0;
                transform: scale(0.96) translateY(12px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        /* 2. Floating Ambient Background Orbs */
        @keyframes orbFloatOne {
            0%, 100% { transform: translate(0, 0) rotate(0deg); opacity: 0.14; }
            50% { transform: translate(40px, -30px) rotate(180deg); opacity: 0.24; }
        }

        @keyframes orbFloatTwo {
            0%, 100% { transform: translate(0, 0) rotate(0deg); opacity: 0.12; }
            50% { transform: translate(-35px, 25px) rotate(-180deg); opacity: 0.22; }
        }

        /* 3. Live Pulse & Glow Animations */
        @keyframes statusPulse {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        @keyframes badgeGlow {
            0%, 100% { filter: drop-shadow(0 0 4px rgba(56, 189, 248, 0.4)); }
            50% { filter: drop-shadow(0 0 12px rgba(56, 189, 248, 0.8)); }
        }

        /* 4. Mobile Tab Active Bounce */
        @keyframes navTabBounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        /* 5. Modal Pop Animation */
        @keyframes modalPopUp {
            0% { opacity: 0; transform: scale(0.9) translateY(20px); }
            70% { transform: scale(1.02) translateY(-2px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }

        /* Application Rules */

        /* Global container entry animation */
        .container {
            animation: portalPageFadeIn 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* Card Micro-Interactions & Hover Elevation */
        .card, .glass-card, .kpi-card, .plan-card, .ticket-card, .usage-box {
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), 
                        box-shadow 0.3s ease, 
                        border-color 0.3s ease,
                        background-color 0.3s ease !important;
            animation: portalCardScaleIn 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .card:hover, .glass-card:hover, .kpi-card:hover, .plan-card:hover {
            transform: none !important;
            box-shadow: 0 4px 16px rgba(9, 9, 11, 0.08) !important;
            border-color: var(--border-strong) !important;
        }

        /* Buttons micro-animation */
        .btn, button, .action-btn, .btn-logout {
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease !important;
        }

        .btn:hover, button:not(:disabled):hover, .action-btn:hover {
            transform: none;
            filter: none;
        }

        .btn:active, button:not(:disabled):active, .action-btn:active {
            transform: none;
            filter: brightness(0.95);
        }

        /* Mobile Nav Bar Item Animation */
        .mobile-nav-item i {
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.3s ease;
        }

        .mobile-nav-item.active i {
            animation: navTabBounce 0.6s ease;
            color: var(--accent-blue) !important;
        }

        /* Modal Content Pop */
        .modal.open .modal-content {
            animation: modalPopUp 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }

        /* Toast Notification Entrance */
        .toast {
            animation: slideIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* Ambient Floating Background Orbs */
        .portal-ambient-glow {
            position: fixed;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            filter: blur(140px);
            z-index: -1;
            pointer-events: none;
        }

        .portal-ambient-glow.blue {
            background: radial-gradient(circle, rgba(56, 189, 248, 0.14) 0%, rgba(0,0,0,0) 70%);
            top: -150px;
            left: -100px;
            animation: orbFloatOne 14s infinite ease-in-out alternate;
        }

        .portal-ambient-glow.purple {
            background: radial-gradient(circle, rgba(129, 140, 248, 0.12) 0%, rgba(0,0,0,0) 70%);
            bottom: -150px;
            right: -100px;
            animation: orbFloatTwo 16s infinite ease-in-out alternate;
        }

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
        @media (max-width: 768px) {
            .whatsapp-float-btn {
                bottom: 85px;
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
    <!-- Ambient Floating Orbs -->
    <div class="portal-ambient-glow blue"></div>
    <div class="portal-ambient-glow purple"></div>

    @php
        $companyName = \Illuminate\Support\Facades\Cache::remember('company_name', 3600, function () {
            return \Illuminate\Support\Facades\DB::table('settings')->where('key', 'company_name')->value('value') ?? 'ISP Portal';
        });
    @endphp

    <!-- PWA Install Banner Prompt -->
    <div id="pwaInstallBanner" class="pwa-install-banner" style="display: none;">
        <div class="pwa-banner-content">
            <div class="pwa-icon">
                <i class="fas fa-mobile-alt"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: 0.88rem; color: #fff;">Install ABSNET App</div>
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

    <!-- Top Navigation Bar -->
    <nav class="navbar">
        <a href="{{ route('portal.dashboard') }}" class="navbar-brand">
            <i class="fas fa-network-wired"></i>
            {{ $companyName }}
        </a>

        <div class="nav-links">
            <a href="{{ route('portal.dashboard') }}" class="{{ request()->routeIs('portal.dashboard') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('portal.usage') }}" class="{{ request()->routeIs('portal.usage') ? 'active' : '' }}">Data Usage</a>
            <a href="{{ route('portal.plans') }}" class="{{ request()->routeIs('portal.plans*') ? 'active' : '' }}">Our Plans</a>
            <a href="{{ route('portal.billing') }}" class="{{ request()->routeIs('portal.billing') ? 'active' : '' }}">Billing & Payments</a>
            <a href="{{ route('portal.wifi') }}" class="{{ request()->routeIs('portal.wifi*') ? 'active' : '' }}">WiFi Settings</a>
            <a href="{{ route('portal.support') }}" class="{{ request()->routeIs('portal.support*') ? 'active' : '' }}">Support</a>
        </div>

        <div class="user-menu">
            <button class="action-btn" onclick="showModal('appearanceModal')" title="Appearance Settings" style="width: 36px; height: 36px; border-radius: 50%;">
                <i class="fas fa-palette"></i>
            </button>
            <button class="action-btn" id="themeToggleBtn" onclick="toggleTheme()" title="Toggle Theme" style="width: 36px; height: 36px; border-radius: 50%;">
                <i class="fas fa-sun" id="themeIcon"></i>
            </button>
            <div class="user-profile">
                <div class="user-avatar">
                    {{ strtoupper(substr(Auth::guard('subscriber')->user()->username, 0, 1)) }}
                </div>
                <div class="user-name">
                    <div style="font-size: 0.9rem; font-weight: 600;">{{ Auth::guard('subscriber')->user()->full_name ?? Auth::guard('subscriber')->user()->username }}</div>
                    <div style="font-size: 0.75rem; color: var(--text-secondary);">ID: {{ Auth::guard('subscriber')->user()->id }}</div>
                </div>
            </div>
            
            <form action="{{ route('portal.logout') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" class="btn-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></button>
            </form>
        </div>
    </nav>

    <!-- Main Content Area -->
    <main class="container">
        @yield('content')
    </main>

    <!-- Mobile Bottom Navigation Bar -->
    <div class="mobile-bottom-nav">
        <a href="{{ route('portal.dashboard') }}" class="mobile-nav-item {{ request()->routeIs('portal.dashboard') ? 'active' : '' }}">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="{{ route('portal.usage') }}" class="mobile-nav-item {{ request()->routeIs('portal.usage') ? 'active' : '' }}">
            <i class="fas fa-chart-line"></i>
            <span>Usage</span>
        </a>
        <a href="{{ route('portal.plans') }}" class="mobile-nav-item {{ request()->routeIs('portal.plans*') ? 'active' : '' }}">
            <i class="fas fa-box-open"></i>
            <span>Plans</span>
        </a>
        <a href="{{ route('portal.billing') }}" class="mobile-nav-item {{ request()->routeIs('portal.billing') ? 'active' : '' }}">
            <i class="fas fa-credit-card"></i>
            <span>Billing</span>
        </a>
        <a href="{{ route('portal.wifi') }}" class="mobile-nav-item {{ request()->routeIs('portal.wifi*') ? 'active' : '' }}">
            <i class="fas fa-wifi"></i>
            <span>WiFi</span>
        </a>
        <a href="{{ route('portal.support') }}" class="mobile-nav-item {{ request()->routeIs('portal.support*') ? 'active' : '' }}">
            <i class="fas fa-headset"></i>
            <span>Support</span>
        </a>
    </div>

    <!-- Appearance Settings Modal -->
    <div id="appearanceModal" class="modal">
        <div class="modal-content">
            <h2><i class="fas fa-palette"></i> Custom Appearance</h2>
            
            <div style="margin-bottom: 12px;">
                <label style="display:block; margin-bottom:4px; font-size:0.9rem; color:var(--text-secondary);">Primary Accent Color</label>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="color" id="accentColorPicker" value="#38bdf8" style="width: 60px; height: 40px; padding: 2px; cursor: pointer; border-radius: 8px; border: 1px solid var(--glass-border); background: transparent;">
                    <span id="accentColorHex" style="font-family: monospace; color: var(--text-secondary); font-size: 1rem;">#38bdf8</span>
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="display:block; margin-bottom:4px; font-size:0.9rem; color:var(--text-secondary);">Primary Text Color</label>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="color" id="textColorPicker" value="#f8fafc" style="width: 60px; height: 40px; padding: 2px; cursor: pointer; border-radius: 8px; border: 1px solid var(--glass-border); background: transparent;">
                    <span id="textColorHex" style="font-family: monospace; color: var(--text-secondary); font-size: 1rem;">#f8fafc</span>
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="display:block; margin-bottom:4px; font-size:0.9rem; color:var(--text-secondary);">Secondary Text Color</label>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="color" id="textSecondaryPicker" value="#94a3b8" style="width: 60px; height: 40px; padding: 2px; cursor: pointer; border-radius: 8px; border: 1px solid var(--glass-border); background: transparent;">
                    <span id="textSecondaryHex" style="font-family: monospace; color: var(--text-secondary); font-size: 1rem;">#94a3b8</span>
                </div>
            </div>

            <div style="margin-bottom: 12px;">
                <label style="display:block; margin-bottom:4px; font-size:0.9rem; color:var(--text-secondary);">Background Color</label>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="color" id="bgColorPicker" value="#0f172a" style="width: 60px; height: 40px; padding: 2px; cursor: pointer; border-radius: 8px; border: 1px solid var(--glass-border); background: transparent;">
                    <span id="bgColorHex" style="font-family: monospace; color: var(--text-secondary); font-size: 1rem;">#0f172a</span>
                </div>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 24px;">
                <button class="btn secondary" onclick="resetAppearance()" style="flex: 1;"><i class="fas fa-undo"></i> Default</button>
                <button class="btn primary" onclick="saveAppearance()" style="flex: 1;"><i class="fas fa-save"></i> Save</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification System -->
    <div id="toast-container"></div>

    <script>
        // Register Service Worker for PWA
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js?v={{ filemtime(public_path('sw.js')) }}')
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

        document.addEventListener('DOMContentLoaded', () => {
            updateThemeIcon();
            setTimeout(showInstallBanner, 1500);
            
            function setupPicker(id, hexId, storageKey, defaultColor) {
                const picker = document.getElementById(id);
                const hexLabel = document.getElementById(hexId);
                if (!picker || !hexLabel) return;
                
                const saved = localStorage.getItem(storageKey);
                if (saved) {
                    picker.value = saved;
                    hexLabel.textContent = saved;
                } else if (document.documentElement.getAttribute('data-theme') === 'light' && id !== 'accentColorPicker') {
                    if (id === 'textColorPicker') picker.value = '#0f172a';
                    if (id === 'textSecondaryPicker') picker.value = '#475569';
                    if (id === 'bgColorPicker') picker.value = '#f1f5f9';
                    hexLabel.textContent = picker.value;
                }
                
                picker.addEventListener('input', (e) => {
                    hexLabel.textContent = e.target.value;
                });
            }
            
            setupPicker('accentColorPicker', 'accentColorHex', 'customAccent', '#38bdf8');
            setupPicker('textColorPicker', 'textColorHex', 'customTextPrimary', '#f8fafc');
            setupPicker('textSecondaryPicker', 'textSecondaryHex', 'customTextSecondary', '#94a3b8');
            setupPicker('bgColorPicker', 'bgColorHex', 'customBg', '#0f172a');
        });

        function toggleTheme() {
            const root = document.documentElement;
            const newTheme = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            root.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon();
        }

        function updateThemeIcon() {
            const root = document.documentElement;
            const icon = document.getElementById('themeIcon');
            if (icon) {
                icon.className = root.getAttribute('data-theme') === 'light' ? 'fas fa-moon' : 'fas fa-sun';
            }
        }

        function saveAppearance() {
            const accent = document.getElementById('accentColorPicker').value;
            const textPrimary = document.getElementById('textColorPicker').value;
            const textSecondary = document.getElementById('textSecondaryPicker').value;
            const bg = document.getElementById('bgColorPicker').value;
            
            localStorage.setItem('customAccent', accent);
            document.documentElement.style.setProperty('--accent-blue', accent);
            
            localStorage.setItem('customTextPrimary', textPrimary);
            document.documentElement.style.setProperty('--text-primary', textPrimary);
            
            localStorage.setItem('customTextSecondary', textSecondary);
            document.documentElement.style.setProperty('--text-secondary', textSecondary);
            
            localStorage.setItem('customBg', bg);
            document.documentElement.style.setProperty('--bg-dark', bg);

            toast('Custom colors saved successfully!');
            hideModal('appearanceModal');
        }

        function resetAppearance() {
            localStorage.removeItem('customAccent');
            localStorage.removeItem('customTextPrimary');
            localStorage.removeItem('customTextSecondary');
            localStorage.removeItem('customBg');
            
            document.documentElement.style.removeProperty('--accent-blue');
            document.documentElement.style.removeProperty('--text-primary');
            document.documentElement.style.removeProperty('--text-secondary');
            document.documentElement.style.removeProperty('--bg-dark');
            
            document.getElementById('accentColorPicker').value = '#38bdf8';
            document.getElementById('accentColorHex').textContent = '#38bdf8';
            
            const isLight = document.documentElement.getAttribute('data-theme') === 'light';
            document.getElementById('textColorPicker').value = isLight ? '#0f172a' : '#f8fafc';
            document.getElementById('textColorHex').textContent = isLight ? '#0f172a' : '#f8fafc';
            
            document.getElementById('textSecondaryPicker').value = isLight ? '#475569' : '#94a3b8';
            document.getElementById('textSecondaryHex').textContent = isLight ? '#475569' : '#94a3b8';
            
            document.getElementById('bgColorPicker').value = isLight ? '#f1f5f9' : '#0f172a';
            document.getElementById('bgColorHex').textContent = isLight ? '#f1f5f9' : '#0f172a';

            toast('Colors reset to default');
        }

        function showModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.style.display = 'flex';
            setTimeout(() => el.classList.add('open'), 10);
        }

        function hideModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('open');
            setTimeout(() => el.style.display = 'none', 300);
        }

        function toast(msg, isError = false) {
            const container = document.getElementById('toast-container');
            if(!container) return;
            const t = document.createElement('div');
            t.className = 'toast';
            t.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i> <span>${msg}</span>`;
            if (isError) t.style.borderLeftColor = 'var(--danger)';
            container.appendChild(t);
            setTimeout(() => {
                t.style.animation = 'fadeOut 0.3s ease-in forwards';
                setTimeout(() => t.remove(), 300);
            }, 4000);
        }

        // Mobile Haptic Touch & Vibration Feedback
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.mobile-nav-item, .btn, .app-action-tile, .quick-act-btn').forEach(item => {
                item.addEventListener('touchstart', () => {
                    if (navigator.vibrate) navigator.vibrate(12);
                }, { passive: true });
            });

            window.addEventListener('online', () => toast('🟢 Back Online - Connection Restored!'));
            window.addEventListener('offline', () => toast('⚠️ Device Offline - Running in Offline PWA Mode', true));
        });

        // Shared SPA-safe Chart.js bar renderer for Portal Dashboard & Usage pages
        window.renderPortalUsageChart = function renderPortalUsageChart(opts, attempt) {
            attempt = attempt || 0;
            const canvas = document.getElementById(opts.canvasId);
            const imgEl = opts.imgId ? document.getElementById(opts.imgId) : null;
            if (!canvas) return;

            const typeKey = String(opts.typeKey || 'daily').toLowerCase();
            if (typeof Chart === 'undefined') {
                if (attempt < 25) {
                    setTimeout(() => renderPortalUsageChart(opts, attempt + 1), 120);
                    return;
                }
                if (imgEl && opts.fallbackBaseUrl) {
                    canvas.style.display = 'none';
                    imgEl.style.display = 'block';
                    imgEl.src = opts.fallbackBaseUrl + '/' + typeKey + '?t=' + Date.now();
                }
                return;
            }

            if (imgEl) imgEl.style.display = 'none';
            canvas.style.display = 'block';

            const prevChart = (typeof Chart.getChart === 'function')
                ? Chart.getChart(canvas)
                : window.__portalActiveUsageChart;
            if (prevChart) {
                try { prevChart.destroy(); } catch (e) {}
            }

            const data = (opts.datasets && opts.datasets[typeKey]) || { labels: [], download: [], upload: [] };
            const styles = getComputedStyle(document.documentElement);
            const textCol = styles.getPropertyValue('--text-secondary').trim() || '#94a3b8';
            const gridCol = styles.getPropertyValue('--border-color').trim() || 'rgba(128,128,128,0.12)';

            window.__portalActiveUsageChart = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: data.labels || [],
                    datasets: [
                        { label: 'Download (GB)', data: data.download || [], backgroundColor: 'rgba(56, 189, 248, 0.72)', borderColor: '#38bdf8', borderWidth: 1.5, borderRadius: 4, barPercentage: 0.75 },
                        { label: 'Upload (GB)', data: data.upload || [], backgroundColor: 'rgba(167, 139, 250, 0.72)', borderColor: '#a78bfa', borderWidth: 1.5, borderRadius: 4, barPercentage: 0.75 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: textCol, font: { size: 11 } } },
                        tooltip: {
                            callbacks: {
                                label: ctx => {
                                    const val = Number(ctx.parsed.y || 0);
                                    const name = ctx.dataset.label.replace(' (GB)', '');
                                    return val > 0 && val < 0.01
                                        ? `${name}: ${(val * 1024).toFixed(2)} MB`
                                        : `${name}: ${val.toFixed(2)} GB`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: { stacked: false, grid: { display: false }, ticks: { color: textCol, font: { size: 10 }, maxTicksLimit: 8, autoSkip: true } },
                        y: { stacked: false, beginAtZero: true, grid: { color: gridCol }, ticks: { color: textCol, font: { size: 10 }, callback: v => v + ' GB' } }
                    }
                }
            });
        };

        document.addEventListener('spa:before-navigate', function () {
            if (window.__portalActiveUsageChart) {
                try { window.__portalActiveUsageChart.destroy(); } catch (e) {}
                window.__portalActiveUsageChart = null;
            }
        });

        document.addEventListener('click', function(e) {
            document.querySelectorAll('.modal').forEach(m => {
                if (m.style.display === 'flex' && !m.contains(e.target) && !e.target.closest('.action-btn')) {
                    const content = m.querySelector('.modal-content');
                    if (content && !content.contains(e.target)) hideModal(m.id);
                }
            });
        });
    </script>
    <!-- Floating WhatsApp Chat Button -->
    @php
        $whatsappNumber = \Illuminate\Support\Facades\Cache::remember('company_whatsapp_phone', 3600, function () {
            return \Illuminate\Support\Facades\DB::table('settings')->where('key', 'company_phone')->value('value')
                ?? \Illuminate\Support\Facades\DB::table('settings')->where('key', 'phone')->value('value')
                ?? '7006706169';
        });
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

    <div id="spa-page-extras">
        @yield('modals')
        @yield('scripts')
        @stack('scripts')
    </div>
</body>
</html>
