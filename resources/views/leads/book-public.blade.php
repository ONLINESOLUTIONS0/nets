<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Book New Broadband Connection &bull; {{ $companyName }}</title>
    <link rel="icon" href="{{ asset($logoPath) }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg: #f1f5f9;
            --surface: #ffffff;
            --surface-2: #f8fafc;
            --border: #dbe3ee;
            --border-strong: #cbd5e1;
            --text: #0f172a;
            --muted: #475569;
            --subtle: #64748b;
            --cyan: #0284c7;
            --cyan-soft: #e0f2fe;
            --indigo: #4f46e5;
            --indigo-soft: #eef2ff;
            --emerald: #059669;
            --emerald-soft: #ecfdf5;
            --emerald-border: #a7f3d0;
            --amber: #d97706;
            --amber-soft: #fffbeb;
            --crimson: #dc2626;
            --crimson-soft: #fef2f2;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
            background:
                radial-gradient(1200px 440px at 8% -5%, rgba(14, 165, 233, 0.14), transparent 60%),
                radial-gradient(1100px 440px at 94% -4%, rgba(79, 70, 229, 0.13), transparent 60%),
                var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.45;
            -webkit-font-smoothing: antialiased;
        }
        .topbar {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 40;
            width: 100%;
        }
        .topbar-inner {
            width: 100%;
            max-width: 1680px;
            margin: 0 auto;
            padding: 11px clamp(14px, 2.5vw, 36px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text);
        }
        .brand img {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            object-fit: cover;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.12);
        }
        .brand-title { font-size: 16.5px; font-weight: 800; letter-spacing: -0.02em; line-height: 1.1; }
        .brand-sub { font-size: 11.5px; font-weight: 600; color: var(--subtle); }
        .nav-tabs {
            display: inline-flex;
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 3px;
            gap: 4px;
        }
        .nav-tab {
            border: none;
            background: transparent;
            color: var(--muted);
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            padding: 8px 16px;
            border-radius: 9px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: .16s ease;
        }
        .nav-tab.active {
            background: linear-gradient(135deg, var(--cyan), var(--indigo));
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
        }
        .nav-links { display: flex; align-items: center; gap: 10px; font-size: 12.5px; font-weight: 700; }
        .nav-link-btn {
            text-decoration: none;
            color: var(--indigo);
            background: var(--indigo-soft);
            border: 1px solid #c7d2fe;
            padding: 7px 13px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .nav-link-muted { text-decoration: none; color: var(--subtle); padding: 7px 8px; }

        /* Full-width utilization container */
        .page-wrap {
            width: 100%;
            max-width: 1680px;
            margin: 0 auto;
            padding: 18px clamp(14px, 2.5vw, 36px) 52px;
        }
        .hero-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 16px 22px;
            margin-bottom: 18px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
        }
        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 4px 11px;
            border-radius: 999px;
            background: var(--indigo-soft);
            border: 1px solid #c7d2fe;
            color: #3730a3;
            font-size: 11.5px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .hero-banner h1 {
            font-size: clamp(20px, 2.5vw, 27px);
            font-weight: 800;
            letter-spacing: -0.025em;
            color: var(--text);
            margin-bottom: 3px;
        }
        .hero-banner p { font-size: 13.5px; color: var(--muted); }
        .trust-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 14px;
            font-size: 12px;
            font-weight: 700;
            color: var(--muted);
        }
        .trust-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--surface-2);
            border: 1px solid var(--border);
            border-radius: 999px;
            padding: 6px 12px;
        }
        .trust-chip i { color: var(--emerald); }

        /* Confirmation Card */
        .ok-card {
            background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%);
            border: 1.5px solid #6ee7b7;
            border-radius: 18px;
            padding: 20px 24px;
            margin-bottom: 18px;
            box-shadow: 0 12px 30px rgba(5, 150, 105, 0.11);
            color: #064e3b;
        }
        .ok-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .booking-code-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #ffffff;
            border: 1.5px dashed #10b981;
            border-radius: 12px;
            padding: 8px 14px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 17px;
            font-weight: 800;
            color: #047857;
            letter-spacing: 0.03em;
        }
        .copy-btn {
            border: 1px solid #a7f3d0;
            background: #ecfdf5;
            color: #065f46;
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
        }
        .ok-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        .ok-meta-item {
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid #a7f3d0;
            border-radius: 11px;
            padding: 10px 13px;
        }
        .ok-meta-item .k { font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; color: #047857; font-weight: 800; }
        .ok-meta-item .v { font-size: 13.5px; font-weight: 800; color: #064e3b; margin-top: 2px; }

        .layout-main {
            display: grid;
            grid-template-columns: minmax(0, 1.85fr) minmax(320px, 0.85fr);
            gap: 20px;
            align-items: start;
        }
        @media (max-width: 1020px) {
            .layout-main { grid-template-columns: 1fr; }
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.05);
        }
        .side-stack {
            display: flex;
            flex-direction: column;
            gap: 16px;
            position: sticky;
            top: 76px;
        }
        @media (max-width: 1020px) {
            .side-stack { position: static; }
        }
        .section-head {
            font-size: 13px;
            font-weight: 800;
            color: var(--text);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #f1f5f9;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        .section-head-left { display: inline-flex; align-items: center; gap: 8px; }
        .section-head i { color: var(--indigo); }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 13px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 13px; }
        @media (max-width: 860px) { .grid-3 { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 600px) { .grid-2, .grid-3 { grid-template-columns: 1fr; } }

        label.field-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11.5px;
            font-weight: 700;
            color: var(--muted);
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        input, select, textarea {
            width: 100%;
            background: var(--surface-2);
            color: var(--text);
            border: 1px solid var(--border-strong);
            border-radius: 11px;
            padding: 10px 13px;
            font-size: 14px;
            font-family: inherit;
            outline: none;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }
        input:focus, select:focus, textarea:focus {
            background: #ffffff;
            border-color: var(--cyan);
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
        }
        input.is-valid { border-color: var(--emerald); background: #f0fdf4; }
        input.is-invalid { border-color: var(--crimson); background: #fef2f2; }
        .field-hint { font-size: 11.5px; font-weight: 700; margin-top: 4px; min-height: 16px; }
        .field-hint.ok { color: var(--emerald); }
        .field-hint.err { color: var(--crimson); }
        .field-hint.muted { color: var(--subtle); font-weight: 600; }

        .phone-wrap { position: relative; }
        .phone-prefix {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 13px;
            font-weight: 800;
            color: var(--muted);
            padding-right: 8px;
            border-right: 1px solid var(--border-strong);
            pointer-events: none;
        }
        .phone-wrap input { padding-left: 52px; }

        .email-otp-row {
            display: flex;
            gap: 8px;
            align-items: stretch;
        }
        .email-otp-row input { flex: 1; }
        .otp-action-btn {
            border: none;
            border-radius: 11px;
            padding: 0 14px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 800;
            cursor: pointer;
            white-space: nowrap;
            background: var(--indigo);
            color: #ffffff;
            transition: .15s;
        }
        .otp-action-btn:hover { background: #4338ca; }
        .otp-action-btn:disabled { opacity: 0.65; cursor: not-allowed; }
        .otp-action-btn.verified {
            background: var(--emerald);
            cursor: default;
        }
        .otp-verify-panel {
            margin-top: 8px;
            background: var(--indigo-soft);
            border: 1px solid #c7d2fe;
            border-radius: 12px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .otp-verify-panel input {
            max-width: 155px;
            background: #ffffff;
            font-family: monospace;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 3px;
            text-align: center;
            padding: 8px 10px;
        }

        /* 3-Category Cards + 2-Tech Cards */
        .cat-row { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
        @media (max-width: 720px) { .cat-row { grid-template-columns: 1fr; } }
        .cat-opt {
            cursor: pointer;
            padding: 12px 13px;
            border-radius: 13px;
            border: 1.5px solid var(--border-strong);
            background: var(--surface-2);
            display: flex;
            align-items: center;
            gap: 10px;
            transition: .16s ease;
            text-align: left;
            font-family: inherit;
        }
        .cat-opt:hover { border-color: var(--indigo); }
        .cat-opt.active {
            border-color: var(--indigo);
            background: linear-gradient(135deg, rgba(79, 70, 229, 0.1), rgba(14, 165, 233, 0.06));
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.14);
        }
        .cat-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid var(--border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }

        .tech-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        @media (max-width: 560px) { .tech-row { grid-template-columns: 1fr; } }
        .tech-opt {
            cursor: pointer;
            padding: 12px 14px;
            border-radius: 13px;
            border: 1.5px solid var(--border-strong);
            background: var(--surface-2);
            display: flex;
            align-items: center;
            gap: 11px;
            transition: .16s ease;
            font-family: inherit;
            text-align: left;
        }
        .tech-opt.active {
            border-color: var(--cyan);
            background: linear-gradient(135deg, rgba(2, 132, 199, 0.09), rgba(79, 70, 229, 0.06));
            box-shadow: 0 4px 14px rgba(2, 132, 199, 0.12);
        }
        .tech-check {
            margin-left: auto;
            width: 20px;
            height: 20px;
            border-radius: 999px;
            border: 1.5px solid var(--border-strong);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 10.5px;
            color: transparent;
            flex-shrink: 0;
        }
        .tech-opt.active .tech-check,
        .cat-opt.active .tech-check {
            background: var(--indigo);
            border-color: var(--indigo);
            color: #ffffff;
        }
        .tech-opt.active .tech-check {
            background: var(--cyan);
            border-color: var(--cyan);
        }

        /* Plans Grid */
        .plan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(205px, 1fr));
            gap: 10px;
            margin-bottom: 10px;
        }
        .plan-card {
            border: 1.5px solid var(--border-strong);
            background: var(--surface-2);
            border-radius: 13px;
            padding: 12px 13px;
            cursor: pointer;
            transition: .16s ease;
            text-align: left;
            font-family: inherit;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .plan-card:hover { border-color: var(--cyan); }
        .plan-card.active {
            border-color: var(--indigo);
            background: var(--indigo-soft);
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.14);
        }
        .plan-top-tags {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 6px;
            flex-wrap: wrap;
        }
        .plan-speed {
            display: inline-block;
            font-size: 11px;
            font-weight: 800;
            color: var(--cyan);
            background: var(--cyan-soft);
            padding: 2px 8px;
            border-radius: 999px;
        }
        .plan-tag {
            font-size: 10px;
            font-weight: 700;
            color: var(--subtle);
            background: #ffffff;
            border: 1px solid var(--border);
            padding: 1px 6px;
            border-radius: 999px;
        }
        .plan-name { font-size: 13.5px; font-weight: 800; color: var(--text); }
        .plan-price { font-size: 14px; font-weight: 800; color: var(--indigo); margin-top: 4px; }
        .plan-price span { font-size: 11px; font-weight: 600; color: var(--subtle); }

        .district-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
        .d-chip {
            border: 1px solid var(--border);
            background: var(--surface-2);
            color: var(--muted);
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }
        .d-chip.active { background: var(--indigo-soft); color: var(--indigo); border-color: #a5b4fc; }

        .gps-btn {
            border: 1px solid #bae6fd;
            background: var(--cyan-soft);
            color: #0369a1;
            border-radius: 8px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-transform: none;
            letter-spacing: 0;
        }
        .gps-btn.pinned { background: var(--emerald-soft); border-color: var(--emerald-border); color: var(--emerald); }

        .btn-submit {
            width: 100%;
            border: none;
            border-radius: 13px;
            cursor: pointer;
            padding: 14px 18px;
            font-size: 15px;
            font-weight: 800;
            font-family: inherit;
            color: #ffffff;
            background: linear-gradient(135deg, var(--cyan), var(--indigo));
            box-shadow: 0 8px 20px rgba(79, 70, 229, 0.25);
            transition: transform .12s, box-shadow .15s;
        }
        .btn-submit:hover { box-shadow: 0 10px 24px rgba(79, 70, 229, 0.32); }
        .btn-submit:disabled { opacity: 0.72; cursor: wait; }

        .err-box {
            background: var(--crimson-soft);
            border: 1px solid #fecaca;
            color: #991b1b;
            border-radius: 12px;
            padding: 12px 15px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 700;
        }
        .info-note {
            background: var(--amber-soft);
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 10px;
            padding: 9px 12px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        /* Sidebar Summary & Tracker */
        .summary-card {
            background: linear-gradient(155deg, #0f172a 0%, #1e1b4b 100%);
            color: #ffffff;
            border-radius: 18px;
            padding: 20px;
            box-shadow: 0 14px 32px rgba(15, 23, 42, 0.16);
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 13px;
        }
        .summary-row:last-child { border-bottom: none; }
        .summary-k { color: #94a3b8; font-weight: 600; }
        .summary-v { color: #f8fafc; font-weight: 800; text-align: right; }

        /* Booking Status Timeline */
        .timeline { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 16px 0; }
        @media (max-width: 640px) { .timeline { grid-template-columns: 1fr 1fr; } }
        .tl-step { border: 1.5px solid var(--border); background: var(--surface-2); border-radius: 12px; padding: 11px; }
        .tl-step.done { border-color: #6ee7b7; background: #ecfdf5; }
        .tl-step.active { border-color: var(--cyan); background: #e0f2fe; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.12); }
        .tl-dot {
            width: 24px; height: 24px; border-radius: 999px; background: #e2e8f0; color: var(--muted);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 11px; font-weight: 800; margin-bottom: 6px;
        }
        .tl-step.done .tl-dot { background: var(--emerald); color: #ffffff; }
        .tl-step.active .tl-dot { background: var(--cyan); color: #ffffff; }
        .tl-title { font-size: 12px; font-weight: 800; color: var(--text); }
        .tl-sub { font-size: 11px; color: var(--muted); margin-top: 2px; }
        .hidden { display: none !important; }
    </style>
</head>
<body>

<header class="topbar">
    <div class="topbar-inner">
        <a href="{{ route('leads.book') }}" class="brand">
            <img src="{{ asset($logoPath) }}" alt="{{ $companyName }}">
            <div>
                <div class="brand-title">{{ $companyName }}</div>
                <div class="brand-sub">Domestic &bull; Commercial &bull; Enterprise Connectivity</div>
            </div>
        </a>

        <div class="nav-tabs" role="tablist" aria-label="Booking mode">
            <button type="button" id="tabBtnBook" class="nav-tab {{ $activeMode !== 'track' ? 'active' : '' }}" onclick="switchMode('book')">
                <i class="fas fa-wifi"></i> Book Connection
            </button>
            <button type="button" id="tabBtnTrack" class="nav-tab {{ $activeMode === 'track' ? 'active' : '' }}" onclick="switchMode('track')">
                <i class="fas fa-search-location"></i> Track Booking
            </button>
        </div>

        <div class="nav-links">
            <a href="{{ route('portal.login') }}" class="nav-link-btn">
                <i class="fas fa-user-circle"></i> Customer Login
            </a>
            <a href="{{ route('login') }}" class="nav-link-muted">Staff</a>
        </div>
    </div>
</header>

<main class="page-wrap">
    <div class="hero-banner">
        <div>
            <div class="hero-pill"><i class="fas fa-bolt"></i> Smart Area Booking &bull; Email OTP Secured</div>
            <h1>Book Your New Fiber or AirFiber Connection</h1>
            <p>Choose <strong>Domestic</strong>, <strong>Commercial</strong>, or <strong>Enterprise</strong> plans tailored for Optical Fiber &amp; Wireless, verify your Email OTP, and receive your live <strong>Booking Number</strong>.</p>
        </div>
        <div class="trust-strip">
            <span class="trust-chip"><i class="fas fa-check-circle"></i> Instant Booking Number</span>
            <span class="trust-chip"><i class="fas fa-shield-alt"></i> Email OTP Verified</span>
            <span class="trust-chip"><i class="fas fa-route"></i> Live Status Tracking</span>
        </div>
    </div>

    @if($booking)
        <div class="ok-card" id="bookingConfirmationCard">
            <div class="ok-top">
                <div>
                    <div style="font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#047857;margin-bottom:4px;">
                        <i class="fas fa-check-circle"></i> {{ !empty($bookingReused) ? 'Existing Active Booking Retrieved' : 'Booking Confirmed & Area Engineer Assigned' }}
                    </div>
                    <h2 style="font-size:20px;font-weight:800;color:#064e3b;">
                        Thank you, {{ $booking->full_name }}! Confirmation &amp; Booking Number sent to {{ $booking->email }}.
                    </h2>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <div class="booking-code-pill">
                        <span id="confirmedBookingCode">{{ $booking->booking_code }}</span>
                        <button type="button" class="copy-btn" onclick="copyCode('{{ $booking->booking_code }}', this)">
                            <i class="far fa-copy"></i> Copy
                        </button>
                    </div>
                    <button type="button" class="copy-btn" style="padding:10px 15px;background:#059669;color:#fff;border-color:#059669;" onclick="openTrackerWithCode('{{ $booking->booking_code }}')">
                        <i class="fas fa-route"></i> Track Live Status
                    </button>
                </div>
            </div>

            <div class="ok-meta-grid">
                <div class="ok-meta-item">
                    <div class="k">Booking Number</div>
                    <div class="v">{{ $booking->booking_code }}</div>
                </div>
                <div class="ok-meta-item">
                    <div class="k">Segment &amp; Technology</div>
                    <div class="v">{{ $booking->customer_category ?: 'Domestic' }} &bull; {{ $booking->connection_type }}</div>
                </div>
                <div class="ok-meta-item">
                    <div class="k">Service Area</div>
                    <div class="v">{{ $booking->zone?->name ?: ($booking->area_text ?: 'Local Area') }}</div>
                </div>
                <div class="ok-meta-item">
                    <div class="k">Selected Plan</div>
                    <div class="v">{{ $booking->plan?->plan_name ?: 'Best Plan on Survey' }}</div>
                </div>
                <div class="ok-meta-item">
                    <div class="k">Assigned Engineer</div>
                    <div class="v">
                        {{ $booking->assignedEngineer?->full_name ?: ($booking->assignedEngineer?->username ?: 'Area Team Queue') }}
                        @if($booking->assignedEngineer?->phone)
                            <div style="font-size:11.5px;margin-top:2px;">
                                <a href="tel:{{ $booking->assignedEngineer->phone }}" style="color:#047857;text-decoration:none;font-weight:700;">
                                    <i class="fas fa-phone-alt"></i> {{ $booking->assignedEngineer->phone }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="err-box"><i class="fas fa-exclamation-triangle" style="margin-right:6px;"></i> {{ $errors->first() }}</div>
    @endif

    <div class="layout-main">
        <!-- LEFT FULL-WIDTH FORM / TRACKER -->
        <div>
            <div class="card {{ $activeMode === 'track' ? 'hidden' : '' }}" id="panelBook">
                <form action="{{ route('leads.book.store') }}" method="POST" id="bookingForm" style="display:flex;flex-direction:column;gap:20px;">
                    @csrf
                    <input type="hidden" name="gps_coordinates" id="bk-gps" value="{{ old('gps_coordinates') }}">

                    <!-- SECTION 1: CATEGORY & CONNECTION MEDIUM -->
                    <div>
                        <div class="section-head">
                            <span class="section-head-left"><i class="fas fa-layer-group"></i> 1. Choose Connection Category &amp; Network Type</span>
                            <span style="font-size:11.5px;color:var(--indigo);font-weight:700;">Filters matching plans automatically</span>
                        </div>

                        @php
                            $selectedCategory = old('customer_category', 'Domestic');
                            $selectedType = old('connection_type', 'Optical Fiber');
                        @endphp
                        <input type="hidden" name="customer_category" id="bk-category" value="{{ $selectedCategory }}">
                        <label class="field-label">Customer Category *</label>
                        <div class="cat-row">
                            <button type="button" class="cat-opt {{ $selectedCategory === 'Domestic' ? 'active' : '' }}" data-cat="Domestic" onclick="pickCategory(this)">
                                <span class="cat-icon"><i class="fas fa-home" style="color:#0284c7;"></i></span>
                                <div>
                                    <div style="font-weight:800;font-size:14px;">Domestic</div>
                                    <div style="font-size:11px;color:var(--muted);">Residential / Home broadband</div>
                                </div>
                                <span class="tech-check"><i class="fas fa-check"></i></span>
                            </button>
                            <button type="button" class="cat-opt {{ $selectedCategory === 'Commercial' ? 'active' : '' }}" data-cat="Commercial" onclick="pickCategory(this)">
                                <span class="cat-icon"><i class="fas fa-store" style="color:#4f46e5;"></i></span>
                                <div>
                                    <div style="font-weight:800;font-size:14px;">Commercial</div>
                                    <div style="font-size:11px;color:var(--muted);">Offices, shops &amp; clinics</div>
                                </div>
                                <span class="tech-check"><i class="fas fa-check"></i></span>
                            </button>
                            <button type="button" class="cat-opt {{ $selectedCategory === 'Enterprise' ? 'active' : '' }}" data-cat="Enterprise" onclick="pickCategory(this)">
                                <span class="cat-icon"><i class="fas fa-building" style="color:#7c3aed;"></i></span>
                                <div>
                                    <div style="font-weight:800;font-size:14px;">Enterprise</div>
                                    <div style="font-size:11px;color:var(--muted);">Leased line, ILL &amp; SLA</div>
                                </div>
                                <span class="tech-check"><i class="fas fa-check"></i></span>
                            </button>
                        </div>

                        <input type="hidden" name="connection_type" id="bk-type" value="{{ $selectedType }}">
                        <label class="field-label">Connection Medium *</label>
                        <div class="tech-row">
                            <button type="button" class="tech-opt {{ $selectedType !== 'Wireless' ? 'active' : '' }}" data-t="Optical Fiber" onclick="pickTech(this)">
                                <i class="fas fa-network-wired" style="color:#0284c7;font-size:19px;"></i>
                                <div>
                                    <div style="font-weight:800;font-size:14px;">Optical Fiber (FTTH)</div>
                                    <div style="font-size:11.5px;color:var(--muted);">Dedicated fiber plans for <span class="cat-sync-label">{{ $selectedCategory }}</span></div>
                                </div>
                                <span class="tech-check"><i class="fas fa-check"></i></span>
                            </button>
                            <button type="button" class="tech-opt {{ $selectedType === 'Wireless' ? 'active' : '' }}" data-t="Wireless" onclick="pickTech(this)">
                                <i class="fas fa-broadcast-tower" style="color:#4f46e5;font-size:19px;"></i>
                                <div>
                                    <div style="font-weight:800;font-size:14px;">Wireless (AirFiber)</div>
                                    <div style="font-size:11.5px;color:var(--muted);">Dedicated wireless plans for <span class="cat-sync-label">{{ $selectedCategory }}</span></div>
                                </div>
                                <span class="tech-check"><i class="fas fa-check"></i></span>
                            </button>
                        </div>
                    </div>

                    <!-- SECTION 2: FILTERED PLANS -->
                    <div>
                        <div class="section-head">
                            <span class="section-head-left"><i class="fas fa-tags"></i> 2. Select Plan for <span id="planHeadingFilter" style="color:var(--cyan);">{{ $selectedCategory }} &bull; {{ $selectedType }}</span></span>
                            <span id="planMatchCountPill" style="font-size:11.5px;font-weight:700;color:var(--muted);"></span>
                        </div>

                        <div id="planEmptyNotice" class="info-note hidden">
                            No custom plans added yet for <strong id="planEmptyCombo"></strong> — choose <strong>Suggest Best Plan on Survey</strong> below or pick from available plans.
                        </div>

                        <div class="plan-grid" id="planCardGrid">
                            <button type="button" class="plan-card {{ !old('plan_id') ? 'active' : '' }}" data-plan-id="" data-cat="All" data-tech="All" onclick="pickPlanCard(this, '')">
                                <div>
                                    <div class="plan-top-tags">
                                        <span class="plan-speed">RECOMMENDED</span>
                                        <span class="plan-tag">Survey Quote</span>
                                    </div>
                                    <div class="plan-name">Best Plan on Survey</div>
                                </div>
                                <div class="plan-price">Flexible <span>&bull; Engineer suggests</span></div>
                            </button>
                            @foreach($plans as $p)
                                @php
                                    $pCat = $p->customer_category ?: 'Domestic';
                                    $pTech = $p->connection_type ?: 'All';
                                @endphp
                                <button type="button"
                                    class="plan-card plan-item-card {{ (string) old('plan_id') === (string) $p->id ? 'active' : '' }}"
                                    data-plan-id="{{ $p->id }}"
                                    data-cat="{{ $pCat }}"
                                    data-tech="{{ $pTech }}"
                                    onclick="pickPlanCard(this, '{{ $p->id }}')">
                                    <div>
                                        <div class="plan-top-tags">
                                            <span class="plan-speed">{{ $p->download_mbps }} Mbps</span>
                                            <span class="plan-tag">{{ $pCat }} &bull; {{ $pTech === 'All' ? 'Fiber/Wireless' : $pTech }}</span>
                                        </div>
                                        <div class="plan-name">{{ $p->plan_name }}</div>
                                    </div>
                                    <div class="plan-price">₹{{ number_format($p->monthly_price, 0) }}<span>/mo</span></div>
                                </button>
                            @endforeach
                        </div>

                        <div>
                            <label class="field-label" for="bk-plan">Preferred Plan</label>
                            <select name="plan_id" id="bk-plan" onchange="syncPlanFromSelect()">
                                <option value="" data-cat="All" data-tech="All" data-name="Best Plan on Survey" data-speed="Suggested by Engineer" data-price="0" data-gst="0">-- Suggest best plan during survey --</option>
                                @foreach($plans as $p)
                                    @php
                                        $pCat = $p->customer_category ?: 'Domestic';
                                        $pTech = $p->connection_type ?: 'All';
                                    @endphp
                                    <option value="{{ $p->id }}"
                                        data-cat="{{ $pCat }}"
                                        data-tech="{{ $pTech }}"
                                        data-name="{{ $p->plan_name }}"
                                        data-speed="{{ $p->download_mbps }} Mbps"
                                        data-price="{{ (float) $p->monthly_price }}"
                                        data-gst="{{ (float) ($p->gst_percentage ?? 0) }}"
                                        {{ (string) old('plan_id') === (string) $p->id ? 'selected' : '' }}>
                                        [{{ $pCat }} • {{ $pTech }}] {{ $p->plan_name }} ({{ $p->download_mbps }} Mbps • ₹{{ number_format($p->monthly_price, 0) }}/mo)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- SECTION 3: APPLICANT, COMPULSORY VALIDATED MOBILE & EMAIL OTP -->
                    <div>
                        <div class="section-head">
                            <span class="section-head-left"><i class="fas fa-user-shield"></i> 3. Applicant Details, Mobile Validation &amp; Email OTP</span>
                            <span style="font-size:11.5px;color:var(--subtle);font-weight:700;">All * fields are mandatory</span>
                        </div>

                        <div class="grid-3" style="margin-bottom:13px;">
                            <div>
                                <label class="field-label">Full Name *</label>
                                <input type="text" name="full_name" id="bk-name" value="{{ old('full_name') }}" placeholder="Enter your full name" required>
                            </div>
                            <div>
                                <label class="field-label">Mobile Number * <span style="font-weight:600;text-transform:none;color:var(--subtle);">10-digit Indian</span></label>
                                <div class="phone-wrap">
                                    <span class="phone-prefix">+91</span>
                                    <input type="tel" name="phone" id="bk-phone" value="{{ old('phone') }}" placeholder="98XXXXXXXX" maxlength="14" inputmode="numeric" required oninput="validatePhoneLive()" onblur="validatePhoneLive()">
                                </div>
                                <div class="field-hint muted" id="phoneHint">Compulsory 10-digit active mobile (6–9 start)</div>
                            </div>
                            <div>
                                <label class="field-label">Locality / Village / Mohalla</label>
                                <input type="text" name="area_text" id="bk-locality" value="{{ old('area_text') }}" placeholder="Colony, market, or village">
                            </div>
                        </div>

                        @if($districts->count() > 1)
                            <div style="margin-bottom:8px;">
                                <label class="field-label" style="margin-bottom:4px;">Filter Service Areas by District</label>
                                <div class="district-chips" id="districtChips">
                                    <button type="button" class="d-chip active" data-dist="" onclick="filterDistrict(this, '')">All Districts</button>
                                    @foreach($districts as $dist)
                                        <button type="button" class="d-chip" data-dist="{{ $dist }}" onclick="filterDistrict(this, @js($dist))">{{ $dist }}</button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @php
                            $oldEmail = strtolower(trim((string) old('email', $verifiedEmail ?? '')));
                            $isInitiallyVerified = $verifiedEmail && $oldEmail !== '' && strtolower($verifiedEmail) === $oldEmail;
                        @endphp
                        <div class="grid-2">
                            <div>
                                <label class="field-label">District / Service Area *</label>
                                <select name="zone_id" id="bk-zone" @if($zones->isNotEmpty()) required @endif>
                                    <option value="">-- Select Nearest District / Area --</option>
                                    @foreach($zones as $z)
                                        @php $distLabel = trim((string) ($z->district_label ?: $z->name)); @endphp
                                        <option value="{{ $z->id }}"
                                            data-district="{{ $distLabel }}"
                                            data-label="{{ $distLabel !== $z->name ? $distLabel . ' — ' . $z->name : $z->name }}"
                                            {{ (string) old('zone_id') === (string) $z->id ? 'selected' : '' }}>
                                            {{ $distLabel !== $z->name ? $distLabel . ' — ' . $z->name : $z->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="field-label">
                                    <span>Email Address * <span style="font-weight:600;text-transform:none;color:var(--subtle);">(OTP Verified)</span></span>
                                    <span id="emailVerifiedTag" style="font-size:11px;font-weight:800;color:{{ $isInitiallyVerified ? 'var(--emerald)' : 'var(--amber)' }};">
                                        {{ $isInitiallyVerified ? 'Verified ✓' : 'Verification Required' }}
                                    </span>
                                </label>
                                <div class="email-otp-row">
                                    <input type="email" name="email" id="bk-email" value="{{ old('email', $verifiedEmail ?? '') }}" placeholder="name@example.com" required oninput="onEmailInputChange()" class="{{ $isInitiallyVerified ? 'is-valid' : '' }}">
                                    <button type="button" id="sendOtpBtn" class="otp-action-btn {{ $isInitiallyVerified ? 'verified' : '' }}" onclick="sendBookingEmailOtp()">
                                        @if($isInitiallyVerified)
                                            <i class="fas fa-check-circle"></i> Verified
                                        @else
                                            <i class="fas fa-envelope"></i> Send OTP
                                        @endif
                                    </button>
                                </div>
                                <div id="otpVerifyBox" class="otp-verify-panel hidden">
                                    <input type="text" id="bk-otp-code" maxlength="6" inputmode="numeric" placeholder="6-digit OTP">
                                    <button type="button" id="verifyOtpBtn" class="otp-action-btn" style="padding:9px 14px;background:var(--emerald);" onclick="verifyBookingEmailOtp()">
                                        <i class="fas fa-check"></i> Verify OTP
                                    </button>
                                    <span style="font-size:11.5px;color:var(--muted);font-weight:600;">Check inbox / spam</span>
                                </div>
                                <div class="field-hint {{ $isInitiallyVerified ? 'ok' : 'muted' }}" id="emailOtpHint">
                                    {{ $isInitiallyVerified ? 'Email OTP verified! Booking Number will also be sent here.' : 'Enter your email and click Send OTP to verify before booking.' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 4: INSTALLATION ADDRESS & SCHEDULE -->
                    <div>
                        <div class="section-head">
                            <span class="section-head-left"><i class="fas fa-map-marker-alt"></i> 4. Installation Address &amp; Visit Schedule</span>
                        </div>
                        <div style="margin-bottom:13px;">
                            <label class="field-label">
                                <span>Complete Installation Address *</span>
                                <button type="button" class="gps-btn" id="gpsPinBtn" onclick="captureGps()">
                                    <i class="fas fa-crosshairs"></i> Pin Current GPS Location
                                </button>
                            </label>
                            <textarea name="address" id="bk-address" rows="2" placeholder="House no, floor, street, prominent landmark..." required>{{ old('address') }}</textarea>
                        </div>

                        <div class="grid-3">
                            <div>
                                <label class="field-label">Pin Code</label>
                                <input type="text" name="pin_code" value="{{ old('pin_code') }}" placeholder="e.g. 192301" maxlength="10" inputmode="numeric">
                            </div>
                            <div>
                                <label class="field-label">Preferred Call Timing</label>
                                <select name="preferred_timing">
                                    <option value="">Anytime (9 AM – 7 PM)</option>
                                    <option value="Morning (9 AM - 12 PM)" {{ old('preferred_timing') === 'Morning (9 AM - 12 PM)' ? 'selected' : '' }}>Morning (9 AM - 12 PM)</option>
                                    <option value="Afternoon (12 PM - 4 PM)" {{ old('preferred_timing') === 'Afternoon (12 PM - 4 PM)' ? 'selected' : '' }}>Afternoon (12 PM - 4 PM)</option>
                                    <option value="Evening (4 PM - 7 PM)" {{ old('preferred_timing') === 'Evening (4 PM - 7 PM)' ? 'selected' : '' }}>Evening (4 PM - 7 PM)</option>
                                </select>
                            </div>
                            <div>
                                <label class="field-label">Installation Notes (Optional)</label>
                                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. 2nd floor, Wi-Fi router needed">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="submitBookingBtn">
                        <i class="fas fa-paper-plane" style="margin-right:7px;"></i> Verify &amp; Generate Booking Number
                    </button>
                </form>
            </div>

            <!-- LIVE TRACKING PANEL -->
            <div class="card {{ $activeMode !== 'track' ? 'hidden' : '' }}" id="panelTrack">
                <div class="section-head" style="font-size:16px;">
                    <span class="section-head-left"><i class="fas fa-route"></i> Track Your Connection Booking</span>
                </div>
                <p style="font-size:13.5px;color:var(--muted);margin-bottom:14px;">
                    Enter your <strong>Booking Number</strong> (e.g. <code>LD-{{ now()->format('Ymd') }}-1234</code>) or your registered <strong>10-digit Mobile Number</strong> to check live installation progress.
                </p>

                <form action="{{ route('leads.track') }}" method="GET" id="trackForm" onsubmit="return submitTrackAjax(event)" style="display:flex;flex-direction:column;gap:12px;margin-bottom:18px;">
                    <div class="grid-2">
                        <div>
                            <label class="field-label">Booking Number</label>
                            <input type="text" name="code" id="tr-code" value="{{ $trackCode }}" placeholder="e.g. LD-{{ now()->format('Ymd') }}-1042" style="text-transform:uppercase;">
                        </div>
                        <div>
                            <label class="field-label">Registered Mobile (Optional / Alternate)</label>
                            <input type="tel" name="phone" id="tr-phone" value="{{ $trackPhone }}" placeholder="10-digit mobile number" inputmode="tel">
                        </div>
                    </div>
                    <button type="submit" class="btn-submit" id="trackSubmitBtn">
                        <i class="fas fa-search"></i> Check Live Booking Status
                    </button>
                </form>

                <div id="trackErrorBox" class="err-box {{ $trackError ? '' : 'hidden' }}">{{ $trackError }}</div>
                <div id="trackResultBox" class="{{ $trackedPayload ? '' : 'hidden' }}"></div>
            </div>
        </div>

        <!-- RIGHT STICKY SIDEBAR -->
        <aside class="side-stack">
            <div class="summary-card">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <span style="font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#38bdf8;">Live Booking Summary</span>
                    <span style="font-size:11px;font-weight:700;padding:3px 9px;border-radius:999px;background:rgba(16,185,129,.18);color:#6ee7b7;" id="sumCatPill">{{ $selectedCategory }}</span>
                </div>
                <div style="font-size:19px;font-weight:800;margin-bottom:12px;" id="sumPlanTitle">Best Plan on Survey</div>
                <div class="summary-row">
                    <span class="summary-k">Category</span>
                    <span class="summary-v" id="sumCat">{{ $selectedCategory }}</span>
                </div>
                <div class="summary-row">
                    <span class="summary-k">Connection Type</span>
                    <span class="summary-v" id="sumTech">{{ $selectedType }}</span>
                </div>
                <div class="summary-row">
                    <span class="summary-k">Service Area</span>
                    <span class="summary-v" id="sumZone">Select Area</span>
                </div>
                <div class="summary-row">
                    <span class="summary-k">Plan Speed</span>
                    <span class="summary-v" id="sumSpeed">Suggested by Engineer</span>
                </div>
                <div class="summary-row">
                    <span class="summary-k">Monthly Plan Price</span>
                    <span class="summary-v" id="sumPrice">On Survey</span>
                </div>
                <div class="summary-row">
                    <span class="summary-k">Mobile Verification</span>
                    <span class="summary-v" id="sumMobileState" style="color:#fbbf24;">Required (10 digits)</span>
                </div>
                <div class="summary-row">
                    <span class="summary-k">Email OTP Verification</span>
                    <span class="summary-v" id="sumEmailState" style="color:{{ $isInitiallyVerified ? '#6ee7b7' : '#fbbf24' }};">{{ $isInitiallyVerified ? 'Verified ✓' : 'Pending OTP' }}</span>
                </div>
            </div>

            <div class="card" style="padding:18px;">
                <div style="font-size:14px;font-weight:800;margin-bottom:6px;">
                    <i class="fas fa-search-location" style="color:var(--indigo);margin-right:6px;"></i> Track Existing Booking
                </div>
                <p style="font-size:12.5px;color:var(--muted);margin-bottom:10px;">Enter your Booking Number (<code>LD-...</code>) or registered 10-digit mobile number.</p>
                <div style="display:flex;gap:8px;">
                    <input type="text" id="quickTrackInput" placeholder="LD-... or Mobile" style="font-size:13px;padding:9px 11px;">
                    <button type="button" class="nav-tab active" style="white-space:nowrap;padding:9px 14px;" onclick="quickTrackJump()">Track</button>
                </div>
            </div>

            <div class="card" style="padding:18px;">
                <div style="font-size:14px;font-weight:800;margin-bottom:10px;">How Online Booking Works</div>
                <div style="display:flex;flex-direction:column;gap:8px;font-size:12.5px;color:var(--muted);">
                    <div><strong style="color:var(--text);">1. Tailored Plans:</strong> Pick <strong>Domestic</strong>, <strong>Commercial</strong>, or <strong>Enterprise</strong> + <strong>Fiber / Wireless</strong>.</div>
                    <div><strong style="color:var(--text);">2. OTP &amp; Phone Check:</strong> Valid 10-digit mobile &amp; verified email receive your Booking ID.</div>
                    <div><strong style="color:var(--text);">3. Live Progress:</strong> Track engineer assignment, site survey, and ONT activation anytime.</div>
                </div>
                @if($supportPhone !== '' || $whatsappPhone !== '')
                    <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--border);display:flex;gap:8px;flex-wrap:wrap;">
                        @if($supportPhone !== '')
                            <a href="tel:{{ $supportPhone }}" class="nav-link-btn" style="flex:1;justify-content:center;font-size:12px;">
                                <i class="fas fa-phone-alt"></i> Call Helpdesk
                            </a>
                        @endif
                        @if($whatsappPhone !== '')
                            <a href="https://wa.me/{{ preg_replace('/\D+/', '', $whatsappPhone) }}" target="_blank" class="nav-link-btn" style="flex:1;justify-content:center;font-size:12px;background:#ecfdf5;color:#047857;border-color:#a7f3d0;">
                                <i class="fab fa-whatsapp"></i> WhatsApp
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </aside>
    </div>
</main>

<script>
const INITIAL_TRACKED = @json($trackedPayload);
const TRACK_LOOKUP_URL = @json(route('leads.track.lookup'));
const SEND_OTP_URL = @json(route('leads.book.send_otp'));
const VERIFY_OTP_URL = @json(route('leads.book.verify_otp'));
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

let verifiedEmailLower = @json($isInitiallyVerified ? $oldEmail : '');

function switchMode(mode) {
    const isTrack = mode === 'track';
    document.getElementById('panelBook').classList.toggle('hidden', isTrack);
    document.getElementById('panelTrack').classList.toggle('hidden', !isTrack);
    document.getElementById('tabBtnBook').classList.toggle('active', !isTrack);
    document.getElementById('tabBtnTrack').classList.toggle('active', isTrack);
}

function pickCategory(el) {
    const cat = el.dataset.cat || 'Domestic';
    document.getElementById('bk-category').value = cat;
    document.querySelectorAll('.cat-opt').forEach(function (x) {
        x.classList.toggle('active', x === el);
    });
    document.querySelectorAll('.cat-sync-label').forEach(function (sp) {
        sp.textContent = cat;
    });
    document.getElementById('sumCat').textContent = cat;
    document.getElementById('sumCatPill').textContent = cat;
    filterPlansByCategoryAndTech();
}

function pickTech(el) {
    const typeVal = el.dataset.t || 'Optical Fiber';
    document.getElementById('bk-type').value = typeVal;
    document.querySelectorAll('.tech-opt').forEach(function (x) {
        x.classList.toggle('active', x === el);
    });
    document.getElementById('sumTech').textContent = typeVal;
    filterPlansByCategoryAndTech();
}

function planMatchesFilter(pCat, pTech, selCat, selTech) {
    const catOk = !pCat || pCat === 'All' || pCat === selCat;
    const techOk = !pTech || pTech === 'All' || pTech === selTech;
    return catOk && techOk;
}

function filterPlansByCategoryAndTech() {
    const selCat = document.getElementById('bk-category').value || 'Domestic';
    const selTech = document.getElementById('bk-type').value || 'Optical Fiber';
    document.getElementById('planHeadingFilter').textContent = selCat + ' • ' + selTech;

    let visibleCount = 0;
    document.querySelectorAll('.plan-item-card').forEach(function (card) {
        const match = planMatchesFilter(card.dataset.cat, card.dataset.tech, selCat, selTech);
        card.classList.toggle('hidden', !match);
        if (match) visibleCount++;
    });

    const planSel = document.getElementById('bk-plan');
    if (planSel) {
        Array.from(planSel.options).forEach(function (opt) {
            if (!opt.value) { opt.hidden = false; return; }
            const match = planMatchesFilter(opt.dataset.cat, opt.dataset.tech, selCat, selTech);
            opt.hidden = !match;
        });
        const cur = planSel.options[planSel.selectedIndex];
        if (cur && cur.value && cur.hidden) {
            planSel.value = '';
            document.querySelectorAll('.plan-card').forEach(function (c) {
                c.classList.toggle('active', (c.dataset.planId || '') === '');
            });
        }
    }

    document.getElementById('planMatchCountPill').textContent = visibleCount + ' plan' + (visibleCount === 1 ? '' : 's') + ' available';
    const emptyNotice = document.getElementById('planEmptyNotice');
    if (emptyNotice) {
        document.getElementById('planEmptyCombo').textContent = selCat + ' (' + selTech + ')';
        emptyNotice.classList.toggle('hidden', visibleCount > 0);
    }

    updateSummary();
}

function pickPlanCard(el, planId) {
    document.querySelectorAll('.plan-card').forEach(function (x) {
        x.classList.toggle('active', x === el);
    });
    const sel = document.getElementById('bk-plan');
    if (sel) sel.value = planId || '';
    updateSummary();
}

function syncPlanFromSelect() {
    const sel = document.getElementById('bk-plan');
    const val = sel ? sel.value : '';
    document.querySelectorAll('.plan-card').forEach(function (x) {
        x.classList.toggle('active', (x.dataset.planId || '') === val);
    });
    updateSummary();
}

function filterDistrict(btn, dist) {
    document.querySelectorAll('.d-chip').forEach(function (c) { c.classList.toggle('active', c === btn); });
    const sel = document.getElementById('bk-zone');
    if (!sel) return;
    Array.from(sel.options).forEach(function (opt) {
        if (!opt.value) { opt.hidden = false; return; }
        opt.hidden = !(!dist || (opt.dataset.district || '') === dist);
    });
    if (sel.value) {
        const cur = sel.options[sel.selectedIndex];
        if (cur && cur.hidden) sel.value = '';
    }
    updateSummary();
}

function normalizePhoneDigits(raw) {
    let digits = String(raw || '').replace(/\D+/g, '');
    if (digits.length === 12 && digits.startsWith('91')) digits = digits.slice(2);
    else if (digits.length === 11 && digits.startsWith('0')) digits = digits.slice(1);
    return digits;
}

function validatePhoneLive() {
    const inp = document.getElementById('bk-phone');
    const hint = document.getElementById('phoneHint');
    const sum = document.getElementById('sumMobileState');
    const digits = normalizePhoneDigits(inp.value);

    if (!digits) {
        inp.classList.remove('is-valid', 'is-invalid');
        hint.className = 'field-hint muted';
        hint.textContent = 'Compulsory 10-digit active mobile (6–9 start)';
        sum.textContent = 'Required (10 digits)';
        sum.style.color = '#fbbf24';
        return false;
    }

    const isSame = /^(\d)\1{9}$/.test(digits);
    const isSeq = ['0123456789', '1234567890', '9876543210', '6789012345'].includes(digits);
    const ok = /^[6-9]\d{9}$/.test(digits) && !isSame && !isSeq;

    inp.classList.toggle('is-valid', ok);
    inp.classList.toggle('is-invalid', !ok);
    if (ok) {
        hint.className = 'field-hint ok';
        hint.textContent = 'Valid 10-digit mobile (+91 ' + digits + ') ✓';
        sum.textContent = digits + ' ✓';
        sum.style.color = '#6ee7b7';
        return true;
    }
    hint.className = 'field-hint err';
    hint.textContent = 'Enter a genuine 10-digit Indian mobile starting with 6, 7, 8, or 9.';
    sum.textContent = 'Invalid number';
    sum.style.color = '#fca5a5';
    return false;
}

function onEmailInputChange() {
    const email = (document.getElementById('bk-email').value || '').trim().toLowerCase();
    const isMatch = Boolean(verifiedEmailLower && email === verifiedEmailLower);
    setEmailVerifiedUi(isMatch);
}

function setEmailVerifiedUi(verified) {
    const inp = document.getElementById('bk-email');
    const btn = document.getElementById('sendOtpBtn');
    const tag = document.getElementById('emailVerifiedTag');
    const hint = document.getElementById('emailOtpHint');
    const box = document.getElementById('otpVerifyBox');
    const sum = document.getElementById('sumEmailState');

    inp.classList.toggle('is-valid', verified);
    if (verified) {
        btn.classList.add('verified');
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Verified';
        tag.textContent = 'Verified ✓';
        tag.style.color = 'var(--emerald)';
        hint.className = 'field-hint ok';
        hint.textContent = 'Email OTP verified! Your Booking Number will also be mailed here.';
        box.classList.add('hidden');
        sum.textContent = 'Verified ✓';
        sum.style.color = '#6ee7b7';
    } else {
        btn.classList.remove('verified');
        btn.innerHTML = '<i class="fas fa-envelope"></i> Send OTP';
        tag.textContent = 'Verification Required';
        tag.style.color = 'var(--amber)';
        sum.textContent = 'Pending OTP';
        sum.style.color = '#fbbf24';
    }
}

async function sendBookingEmailOtp() {
    const emailInp = document.getElementById('bk-email');
    const email = (emailInp.value || '').trim();
    const hint = document.getElementById('emailOtpHint');
    const btn = document.getElementById('sendOtpBtn');
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        emailInp.classList.add('is-invalid');
        hint.className = 'field-hint err';
        hint.textContent = 'Enter a valid email address first (e.g. name@gmail.com).';
        emailInp.focus();
        return;
    }
    emailInp.classList.remove('is-invalid');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';

    try {
        const resp = await fetch(SEND_OTP_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify({
                email: email,
                full_name: (document.getElementById('bk-name').value || '').trim()
            }),
        });
        const data = await resp.json();
        if (!resp.ok || data.status !== 'ok') {
            hint.className = 'field-hint err';
            hint.textContent = (data && data.message) ? data.message : 'Failed to send Email OTP.';
            btn.innerHTML = '<i class="fas fa-envelope"></i> Resend OTP';
            return;
        }
        verifiedEmailLower = '';
        setEmailVerifiedUi(false);
        document.getElementById('otpVerifyBox').classList.remove('hidden');
        document.getElementById('bk-otp-code').focus();
        hint.className = 'field-hint ok';
        hint.textContent = data.message;
        btn.innerHTML = '<i class="fas fa-redo"></i> Resend';
    } catch (e) {
        hint.className = 'field-hint err';
        hint.textContent = 'Network error sending OTP. Please retry.';
        btn.innerHTML = '<i class="fas fa-envelope"></i> Send OTP';
    } finally {
        btn.disabled = false;
    }
}

async function verifyBookingEmailOtp() {
    const email = (document.getElementById('bk-email').value || '').trim().toLowerCase();
    const otp = (document.getElementById('bk-otp-code').value || '').trim();
    const hint = document.getElementById('emailOtpHint');
    const vBtn = document.getElementById('verifyOtpBtn');

    if (!otp || otp.length < 4) {
        hint.className = 'field-hint err';
        hint.textContent = 'Enter the 6-digit OTP code from your email.';
        return;
    }

    vBtn.disabled = true;
    vBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';
    try {
        const resp = await fetch(VERIFY_OTP_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify({ email: email, otp_code: otp }),
        });
        const data = await resp.json();
        if (!resp.ok || data.status !== 'ok') {
            hint.className = 'field-hint err';
            hint.textContent = (data && data.message) ? data.message : 'Invalid or expired OTP code.';
            return;
        }
        verifiedEmailLower = data.email || email;
        setEmailVerifiedUi(true);
    } catch (e) {
        hint.className = 'field-hint err';
        hint.textContent = 'Unable to verify OTP right now. Please try again.';
    } finally {
        vBtn.disabled = false;
        vBtn.innerHTML = '<i class="fas fa-check"></i> Verify OTP';
    }
}

function updateSummary() {
    const zoneSel = document.getElementById('bk-zone');
    if (zoneSel) {
        const opt = zoneSel.options[zoneSel.selectedIndex];
        document.getElementById('sumZone').textContent = (opt && opt.value) ? (opt.dataset.label || opt.text) : 'Select Area';
    }
    const planSel = document.getElementById('bk-plan');
    if (planSel) {
        const pOpt = planSel.options[planSel.selectedIndex];
        if (pOpt && pOpt.value) {
            const pName = pOpt.dataset.name || pOpt.text;
            const speed = pOpt.dataset.speed || '-';
            const price = parseFloat(pOpt.dataset.price || '0');
            const gst = parseFloat(pOpt.dataset.gst || '0');
            document.getElementById('sumPlanTitle').textContent = pName;
            document.getElementById('sumSpeed').textContent = speed;
            if (price > 0) {
                const total = Math.round(price + (price * gst / 100));
                document.getElementById('sumPrice').textContent = gst > 0
                    ? '₹' + Math.round(price) + '/mo (₹' + total + ' incl. GST)'
                    : '₹' + Math.round(price) + '/mo';
            } else {
                document.getElementById('sumPrice').textContent = 'Custom Quote';
            }
        } else {
            document.getElementById('sumPlanTitle').textContent = 'Best Plan on Survey';
            document.getElementById('sumSpeed').textContent = 'Suggested by Engineer';
            document.getElementById('sumPrice').textContent = 'On Survey';
        }
    }
}

function captureGps() {
    const btn = document.getElementById('gpsPinBtn');
    if (!navigator.geolocation) {
        btn.textContent = 'GPS unavailable on browser';
        return;
    }
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Detecting...';
    navigator.geolocation.getCurrentPosition(
        function (pos) {
            const coords = pos.coords.latitude.toFixed(6) + ', ' + pos.coords.longitude.toFixed(6);
            document.getElementById('bk-gps').value = coords;
            btn.classList.add('pinned');
            btn.innerHTML = '<i class="fas fa-check-circle"></i> GPS Pinned (' + coords + ')';
        },
        function () {
            btn.innerHTML = '<i class="fas fa-crosshairs"></i> Retry GPS Pin';
        },
        { enableHighAccuracy: true, timeout: 10000 }
    );
}

function copyCode(code, btn) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code);
    }
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check"></i> Copied';
    setTimeout(function () { btn.innerHTML = orig; }, 1800);
}

function openTrackerWithCode(code) {
    switchMode('track');
    document.getElementById('tr-code').value = code;
    document.getElementById('tr-phone').value = '';
    fetchTracking(code, '');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function quickTrackJump() {
    const raw = (document.getElementById('quickTrackInput').value || '').trim();
    if (!raw) {
        switchMode('track');
        document.getElementById('tr-code').focus();
        return;
    }
    const looksLikePhone = /^[0-9+\s-]{7,15}$/.test(raw) && !raw.toUpperCase().startsWith('LD-');
    switchMode('track');
    document.getElementById('tr-code').value = looksLikePhone ? '' : raw.toUpperCase();
    document.getElementById('tr-phone').value = looksLikePhone ? raw : '';
    fetchTracking(looksLikePhone ? '' : raw.toUpperCase(), looksLikePhone ? raw : '');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function submitTrackAjax(e) {
    e.preventDefault();
    const code = (document.getElementById('tr-code').value || '').trim();
    const phone = (document.getElementById('tr-phone').value || '').trim();
    fetchTracking(code, phone);
    return false;
}

async function fetchTracking(code, phone) {
    const errBox = document.getElementById('trackErrorBox');
    const resBox = document.getElementById('trackResultBox');
    const btn = document.getElementById('trackSubmitBtn');
    errBox.classList.add('hidden');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking...';

    try {
        const params = new URLSearchParams();
        if (code) params.set('booking_code', code);
        if (phone) params.set('phone', phone);
        const resp = await fetch(TRACK_LOOKUP_URL + '?' + params.toString(), {
            headers: { 'Accept': 'application/json' }
        });
        const data = await resp.json();
        if (!resp.ok || data.status !== 'ok' || !data.lead) {
            resBox.classList.add('hidden');
            errBox.textContent = (data && data.message) ? data.message : 'No booking found for those details.';
            errBox.classList.remove('hidden');
            return;
        }
        renderTrackedLead(data.lead);
    } catch (err) {
        resBox.classList.add('hidden');
        errBox.textContent = 'Unable to check status right now. Please try again.';
        errBox.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-search"></i> Check Live Booking Status';
    }
}

function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
}

function renderTrackedLead(lead) {
    const resBox = document.getElementById('trackResultBox');
    const badgeColor = lead.is_cancelled
        ? 'background:#fef2f2;color:#991b1b;border:1px solid #fecaca;'
        : (lead.status === 'converted'
            ? 'background:#ecfdf5;color:#065f46;border:1px solid #6ee7b7;'
            : 'background:#e0f2fe;color:#0369a1;border:1px solid #7dd3fc;');

    const stepsHtml = (lead.steps || []).map(function (st, idx) {
        const cls = st.active ? 'active' : (st.done ? 'done' : '');
        const icon = st.done ? '<i class="fas fa-check"></i>' : String(idx + 1);
        return '<div class="tl-step ' + cls + '">'
            + '<div class="tl-dot">' + icon + '</div>'
            + '<div class="tl-title">' + escHtml(st.title) + '</div>'
            + '<div class="tl-sub">' + escHtml(st.subtitle) + '</div>'
            + '</div>';
    }).join('');

    const engPhoneHtml = lead.assigned_engineer_phone
        ? ' &bull; <a href="tel:' + escHtml(lead.assigned_engineer_phone) + '" style="color:var(--indigo);font-weight:800;text-decoration:none;"><i class="fas fa-phone-alt"></i> ' + escHtml(lead.assigned_engineer_phone) + '</a>'
        : '';

    resBox.innerHTML =
        '<div style="border:1.5px solid var(--border);border-radius:16px;padding:18px;background:#fff;">'
        + '<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:8px;">'
        +   '<div>'
        +     '<div style="font-size:11px;font-weight:800;color:var(--subtle);text-transform:uppercase;letter-spacing:.05em;">Booking Number</div>'
        +     '<div style="font-size:20px;font-weight:900;color:var(--text);font-family:monospace;">' + escHtml(lead.booking_code) + '</div>'
        +   '</div>'
        +   '<span style="' + badgeColor + 'padding:6px 12px;border-radius:999px;font-size:12px;font-weight:800;">' + escHtml(lead.status_label) + '</span>'
        + '</div>'
        + '<p style="font-size:13px;color:var(--muted);margin-bottom:10px;">' + escHtml(lead.status_description) + '</p>'
        + '<div class="timeline">' + stepsHtml + '</div>'
        + '<div class="grid-2" style="gap:10px;font-size:12.5px;">'
        +   '<div style="background:var(--surface-2);border:1px solid var(--border);border-radius:11px;padding:10px 12px;">'
        +     '<div style="color:var(--subtle);font-size:11px;font-weight:700;text-transform:uppercase;">Applicant &amp; Phone</div>'
        +     '<div style="font-weight:800;color:var(--text);margin-top:2px;">' + escHtml(lead.full_name) + ' (' + escHtml(lead.masked_phone) + ')</div>'
        +   '</div>'
        +   '<div style="background:var(--surface-2);border:1px solid var(--border);border-radius:11px;padding:10px 12px;">'
        +     '<div style="color:var(--subtle);font-size:11px;font-weight:700;text-transform:uppercase;">Category &amp; Area</div>'
        +     '<div style="font-weight:800;color:var(--text);margin-top:2px;">' + escHtml(lead.customer_category || 'Domestic') + ' &bull; ' + escHtml(lead.connection_type) + ' &bull; ' + escHtml(lead.zone_name || '-') + '</div>'
        +   '</div>'
        +   '<div style="background:var(--surface-2);border:1px solid var(--border);border-radius:11px;padding:10px 12px;">'
        +     '<div style="color:var(--subtle);font-size:11px;font-weight:700;text-transform:uppercase;">Requested Plan</div>'
        +     '<div style="font-weight:800;color:var(--text);margin-top:2px;">' + escHtml(lead.plan_name || 'Best Plan on Survey') + (lead.plan_speed ? ' (' + escHtml(lead.plan_speed) + ')' : '') + '</div>'
        +   '</div>'
        +   '<div style="background:var(--surface-2);border:1px solid var(--border);border-radius:11px;padding:10px 12px;">'
        +     '<div style="color:var(--subtle);font-size:11px;font-weight:700;text-transform:uppercase;">Assigned Engineer</div>'
        +     '<div style="font-weight:800;color:var(--text);margin-top:2px;">' + escHtml(lead.assigned_engineer_name || 'Area Team Queue') + engPhoneHtml + '</div>'
        +   '</div>'
        + '</div>'
        + '</div>';
    resBox.classList.remove('hidden');
}

document.addEventListener('DOMContentLoaded', function () {
    const zoneSel = document.getElementById('bk-zone');
    if (zoneSel) zoneSel.addEventListener('change', updateSummary);

    filterPlansByCategoryAndTech();
    if (document.getElementById('bk-phone').value) {
        validatePhoneLive();
    }

    const form = document.getElementById('bookingForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (!validatePhoneLive()) {
                e.preventDefault();
                document.getElementById('bk-phone').focus();
                return false;
            }
            const emailVal = (document.getElementById('bk-email').value || '').trim().toLowerCase();
            if (!emailVal || !verifiedEmailLower || emailVal !== verifiedEmailLower) {
                e.preventDefault();
                const hint = document.getElementById('emailOtpHint');
                hint.className = 'field-hint err';
                hint.textContent = 'Please click Send OTP and verify your Email OTP before submitting.';
                document.getElementById('bk-email').focus();
                return false;
            }
            const btn = document.getElementById('submitBookingBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:7px;"></i> Generating Booking Number...';
            }
        });
    }

    if (INITIAL_TRACKED) {
        renderTrackedLead(INITIAL_TRACKED);
    }
});
</script>
</body>
</html>
