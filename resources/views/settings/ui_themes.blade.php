@extends('layouts.app')
@section('title', 'App Themes, Colors & Advertisements – ABSNET Studio')

@section('head')
<style>
    .studio-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 22px;
        padding: 8px;
        border-radius: 14px;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
    }
    .studio-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 10px;
        border: 1px solid transparent;
        background: transparent;
        color: var(--text-secondary);
        font-weight: 700;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .studio-tab-btn:hover {
        color: var(--text-primary);
        background: rgba(128, 128, 128, 0.08);
    }
    .studio-tab-btn.active {
        background: var(--accent-blue);
        color: #fff;
        box-shadow: 0 4px 14px var(--accent-blue-glow, rgba(37, 99, 235, 0.35));
    }
    .studio-badge {
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 800;
        background: rgba(255, 255, 255, 0.22);
        color: inherit;
    }
    .studio-tab-btn:not(.active) .studio-badge {
        background: rgba(56, 189, 248, 0.14);
        color: var(--accent-blue);
    }
    .studio-panel { display: none; }
    .studio-panel.active { display: block; }

    .app-studio-layout {
        display: grid;
        grid-template-columns: 1.45fr 1fr;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 1120px) {
        .app-studio-layout { grid-template-columns: 1fr; }
    }
    .theme-layout {
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 1024px) {
        .theme-layout { grid-template-columns: 1fr; }
    }
    .sub-app-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 18px;
    }
    .sub-app-pill {
        flex: 1;
        min-width: 210px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 16px;
        border-radius: 12px;
        border: 1.5px solid var(--border-color);
        background: rgba(128, 128, 128, 0.05);
        color: var(--text-primary);
        cursor: pointer;
        text-align: left;
        transition: all 0.18s ease;
    }
    .sub-app-pill.active {
        border-color: var(--accent-blue);
        background: rgba(56, 189, 248, 0.1);
        box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.14);
    }
    .preset-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
        gap: 10px;
        margin-bottom: 20px;
    }
    .preset-card {
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 12px;
        background: rgba(128, 128, 128, 0.05);
        color: var(--text-primary);
        cursor: pointer;
        text-align: left;
        transition: all 0.18s ease;
    }
    .preset-card:hover { border-color: var(--accent-blue); transform: translateY(-1px); }
    .preset-card.active {
        border: 2px solid var(--accent-blue);
        background: rgba(56, 189, 248, 0.12);
    }
    .color-grid-2 {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 14px;
    }
    .color-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }
    .color-row input[type="color"] {
        width: 44px;
        height: 38px;
        padding: 2px;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        background: transparent;
        cursor: pointer;
        flex-shrink: 0;
    }
    .color-row input[type="text"] {
        flex: 1;
        min-width: 0;
        padding: 8px 10px;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        background: var(--bg-color);
        color: var(--text-primary);
        font-family: monospace;
        font-size: 0.88rem;
    }
    .theme-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
        gap: 12px;
    }
    .theme-card {
        background: rgba(128, 128, 128, 0.06);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 14px;
        cursor: pointer;
        text-align: left;
        color: var(--text-primary);
        transition: all 0.2s ease;
        position: relative;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .theme-card:hover { border-color: var(--accent-blue); background: var(--card-bg-hover); }
    .theme-card.active {
        border: 2px solid var(--accent-blue);
        background: rgba(56, 189, 248, 0.12);
        box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
    }
    .swatch-strip { display: flex; gap: 6px; align-items: center; }
    .swatch-dot {
        width: 18px; height: 18px; border-radius: 50%;
        border: 1px solid var(--border-color); flex-shrink: 0;
    }
    .filter-pill {
        padding: 6px 14px; border-radius: 20px; border: 1px solid var(--border-color);
        background: transparent; color: var(--text-secondary); font-size: 0.82rem; font-weight: 600; cursor: pointer;
    }
    .filter-pill.active { background: var(--accent-blue); border-color: var(--accent-blue); color: #fff; }

    /* Live Phone Mockup Preview */
    .phone-frame {
        border-radius: 28px;
        padding: 12px;
        background: #0f172a;
        border: 3px solid #334155;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.32);
        max-width: 360px;
        margin: 0 auto;
    }
    .phone-screen {
        border-radius: 20px;
        overflow: hidden;
        transition: background-color 0.2s ease, color 0.2s ease;
        min-height: 430px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .phone-hero {
        margin: 12px;
        padding: 14px;
        border-radius: 16px;
        color: #ffffff;
    }
    .phone-nav {
        display: flex;
        justify-content: space-around;
        padding: 10px 8px;
        font-size: 0.72rem;
        font-weight: 700;
        border-top: 1px solid rgba(148, 163, 184, 0.22);
    }
</style>
@endsection

@section('content')
@php
    $themes = [
        ['id' => 'dark',      'name' => 'Flat Dark',       'mode' => 'dark',  'bg' => '#050505', 'card' => '#111111', 'accent' => '#3b82f6'],
        ['id' => 'glass',     'name' => 'Obsidian Glass',  'mode' => 'dark',  'bg' => '#09090b', 'card' => '#18181b', 'accent' => '#6366f1'],
        ['id' => 'cyberpunk', 'name' => 'Cyberpunk',       'mode' => 'dark',  'bg' => '#0b0014', 'card' => '#1a0b2e', 'accent' => '#f43f5e'],
        ['id' => 'ocean',     'name' => 'Ocean Minimal',   'mode' => 'dark',  'bg' => '#061a26', 'card' => '#0c2b3d', 'accent' => '#06b6d4'],
        ['id' => 'dracula',   'name' => 'Dracula',         'mode' => 'dark',  'bg' => '#282a36', 'card' => '#44475a', 'accent' => '#bd93f9'],
        ['id' => 'nord',      'name' => 'Nord Arctic',     'mode' => 'dark',  'bg' => '#2e3440', 'card' => '#3b4252', 'accent' => '#88c0d0'],
        ['id' => 'sunset',    'name' => 'Sunset Warm',     'mode' => 'dark',  'bg' => '#1f1016', 'card' => '#311822', 'accent' => '#f97316'],
        ['id' => 'hacker',    'name' => 'Hacker Terminal', 'mode' => 'dark',  'bg' => '#020802', 'card' => '#071407', 'accent' => '#22c55e'],
        ['id' => 'midnight',  'name' => 'Midnight Pure',   'mode' => 'dark',  'bg' => '#020617', 'card' => '#0f172a', 'accent' => '#38bdf8'],
        ['id' => 'gruvbox',   'name' => 'Gruvbox Retro',   'mode' => 'dark',  'bg' => '#282828', 'card' => '#3c3836', 'accent' => '#fabd2f'],
        ['id' => 'monokai',   'name' => 'Monokai',         'mode' => 'dark',  'bg' => '#272822', 'card' => '#3e3d32', 'accent' => '#a6e22e'],
        ['id' => 'solarized', 'name' => 'Solarized Dark',  'mode' => 'dark',  'bg' => '#002b36', 'card' => '#073642', 'accent' => '#268bd2'],
        ['id' => 'forest',    'name' => 'Deep Forest',     'mode' => 'dark',  'bg' => '#071a12', 'card' => '#0f2d20', 'accent' => '#10b981'],
        ['id' => 'lavender',  'name' => 'Lavender Soft',   'mode' => 'dark',  'bg' => '#1a1625', 'card' => '#262038', 'accent' => '#a78bfa'],
        ['id' => 'contrast',  'name' => 'High Contrast',   'mode' => 'dark',  'bg' => '#000000', 'card' => '#121212', 'accent' => '#facc15'],
        ['id' => 'miami',     'name' => 'Miami Vice',      'mode' => 'dark',  'bg' => '#12071f', 'card' => '#1e0e33', 'accent' => '#ec4899'],
        ['id' => 'tokyo',     'name' => 'Tokyo Night',     'mode' => 'dark',  'bg' => '#1a1b26', 'card' => '#24283b', 'accent' => '#7aa2f7'],
        ['id' => 'amber',     'name' => 'Amber Terminal',  'mode' => 'dark',  'bg' => '#140c02', 'card' => '#241604', 'accent' => '#f59e0b'],
        ['id' => 'crimson',   'name' => 'Crimson Red',     'mode' => 'dark',  'bg' => '#160609', 'card' => '#260b10', 'accent' => '#ef4444'],
        ['id' => 'light',     'name' => 'Stripe Daylight', 'mode' => 'light', 'bg' => '#f6f8fb', 'card' => '#ffffff', 'accent' => '#4f46e5'],
        ['id' => 'material',  'name' => 'Material Light',  'mode' => 'light', 'bg' => '#fafafa', 'card' => '#ffffff', 'accent' => '#6366f1'],
        ['id' => 'neumorph',  'name' => 'Neumorphism 3D',  'mode' => 'light', 'bg' => '#e2e8f0', 'card' => '#edf2f7', 'accent' => '#3b82f6'],
    ];

    $activeTab = $activeTab ?? 'apps';
    $activeSubApp = $activeSubApp ?? 'customer';
    $customerTheme = $customerTheme ?? \App\Services\MobileAppThemeService::getTheme('customer');
    $engineerTheme = $engineerTheme ?? \App\Services\MobileAppThemeService::getTheme('engineer');
    $appThemePresets = $appThemePresets ?? \App\Services\MobileAppThemeService::presets();
    $advertisements = $advertisements ?? collect();
    $activeAdsCount = $advertisements->where('is_active', true)->count();
    $firstActiveAd = $advertisements->firstWhere('is_active', true);
    $redirectTarget = request()->is('settings*') ? 'ui_themes' : 'advertisements';
@endphp

<div class="header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
    <div>
        <h1 style="margin: 0; font-size: 1.85rem; font-weight: 800;">
            <i class="fas fa-palette" style="color: var(--accent-blue); margin-right: 8px;"></i>App Themes, Colors &amp; Advertisements
        </h1>
        <p style="color: var(--text-secondary); margin: 5px 0 0;">
            Manage live Mobile App color palettes, Promotional Advertisements, and Web Portal appearance from one unified studio.
        </p>
    </div>
    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <span style="padding: 6px 12px; border-radius: 20px; background: rgba(16,185,129,0.14); color: #10b981; font-size: 0.8rem; font-weight: 700;">
            <i class="fas fa-broadcast-tower" style="margin-right: 4px;"></i> Live Sync Active (Customer v{{ $customerTheme['version'] ?? 1 }} • Engineer v{{ $engineerTheme['version'] ?? 1 }})
        </span>
        <span id="uiPageThemeBadge" style="padding: 6px 14px; border-radius: 20px; background: rgba(56,189,248,0.14); color: var(--accent-blue); font-size: 0.82rem; font-weight: 700;"></span>
    </div>
</div>

@if(session('success'))
    <div style="background: rgba(34,197,94,0.15); border-left: 4px solid #22c55e; color: #22c55e; padding: 12px 20px; border-radius: 8px; margin-bottom: 18px;">
        <i class="fas fa-check-circle" style="margin-right: 6px;"></i> {{ session('success') }}
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div style="background: rgba(239,68,68,0.15); border-left: 4px solid #ef4444; color: var(--accent-red); padding: 12px 20px; border-radius: 8px; margin-bottom: 18px;">
        <ul style="margin: 0; padding-left: 18px;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="studio-tabs">
    <button type="button" class="studio-tab-btn {{ $activeTab === 'apps' ? 'active' : '' }}" data-studio-tab="apps" onclick="switchStudioTab('apps')">
        <i class="fas fa-mobile-alt"></i> Mobile App Color Themes
        <span class="studio-badge">Live OTA Colors</span>
    </button>
    <button type="button" class="studio-tab-btn {{ $activeTab === 'ads' ? 'active' : '' }}" data-studio-tab="ads" onclick="switchStudioTab('ads')">
        <i class="fas fa-ad"></i> Advertisements &amp; Banners
        <span class="studio-badge">{{ $activeAdsCount }} Active</span>
    </button>
    <button type="button" class="studio-tab-btn {{ $activeTab === 'portal' ? 'active' : '' }}" data-studio-tab="portal" onclick="switchStudioTab('portal')">
        <i class="fas fa-desktop"></i> Web Admin Portal Theme
        <span class="studio-badge">{{ count($themes) }}</span>
    </button>
</div>

<!-- =========================================================================
     TAB 1: MOBILE APP COLOR THEMES (Customer App & Engineer App Live Sync)
     ========================================================================= -->
<div id="studioPanelApps" class="studio-panel {{ $activeTab === 'apps' ? 'active' : '' }}">
    <div class="app-studio-layout">
        <div class="card" style="padding: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
                <div>
                    <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800;">
                        <i class="fas fa-swatchbook" style="color: var(--accent-blue); margin-right: 6px;"></i>Customize Mobile App Colors
                    </h3>
                    <div style="font-size: 0.84rem; color: var(--text-secondary); margin-top: 3px;">
                        Changes push directly to installed Android &amp; PWA apps without requiring an APK rebuild.
                    </div>
                </div>
            </div>

            <!-- Choose which app to customize -->
            <div class="sub-app-pills">
                <button type="button" class="sub-app-pill {{ $activeSubApp === 'customer' ? 'active' : '' }}" id="subAppBtnCustomer" onclick="selectMobileAppEditor('customer')">
                    <div>
                        <div style="font-weight: 800; font-size: 0.95rem;"><i class="fas fa-user-check" style="margin-right: 6px;"></i>Customer App</div>
                        <div style="font-size: 0.78rem; color: var(--text-secondary);">Self-Care, Speed Test, Wi-Fi &amp; Plans</div>
                    </div>
                    <span class="swatch-dot" id="customerQuickDot" style="background: {{ $customerTheme['primary_color'] }};"></span>
                </button>
                <button type="button" class="sub-app-pill {{ $activeSubApp === 'engineer' ? 'active' : '' }}" id="subAppBtnEngineer" onclick="selectMobileAppEditor('engineer')">
                    <div>
                        <div style="font-weight: 800; font-size: 0.95rem;"><i class="fas fa-hard-hat" style="margin-right: 6px;"></i>Engineer App</div>
                        <div style="font-size: 0.78rem; color: var(--text-secondary);">FTTH Installs, OLT Faults &amp; Field Desk</div>
                    </div>
                    <span class="swatch-dot" id="engineerQuickDot" style="background: {{ $engineerTheme['primary_color'] }};"></span>
                </button>
            </div>

            <!-- Preset Color Palettes -->
            <div style="font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.06em; font-weight: 700; color: var(--text-secondary); margin-bottom: 8px;">
                1-Click Brand Presets
            </div>
            <div class="preset-grid" id="appPresetGrid">
                @foreach($appThemePresets as $p)
                    <button type="button" class="preset-card" data-preset-id="{{ $p['id'] }}" onclick="applyAppPreset('{{ $p['id'] }}')">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                            <span style="font-weight: 800; font-size: 0.88rem;">{{ $p['name'] }}</span>
                            <span class="swatch-strip">
                                <span class="swatch-dot" style="width:14px;height:14px;background: {{ $p['hero_start'] }};"></span>
                                <span class="swatch-dot" style="width:14px;height:14px;background: {{ $p['primary_color'] }};"></span>
                                <span class="swatch-dot" style="width:14px;height:14px;background: {{ $p['secondary_color'] }};"></span>
                            </span>
                        </div>
                        <div style="font-size: 0.75rem; color: var(--text-secondary); line-height: 1.3;">{{ $p['description'] }}</div>
                    </button>
                @endforeach
            </div>

            <form action="{{ route('settings.mobile-app-themes.update') }}" method="POST" id="mobileAppThemeForm">
                @csrf
                <input type="hidden" name="target_app" id="appThemeTargetInput" value="{{ $activeSubApp }}">
                <input type="hidden" name="active_sub_app" id="appThemeSubAppInput" value="{{ $activeSubApp }}">
                <input type="hidden" name="action" id="appThemeActionInput" value="save">
                <input type="hidden" name="preset" id="appThemePresetInput" value="ocean_cobalt">

                <div class="color-grid-2">
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Primary Brand Color (Buttons &amp; Nav)</label>
                        <div class="color-row">
                            <input type="color" id="pick_primary_color" value="#2563EB">
                            <input type="text" id="hex_primary_color" name="primary_color" value="#2563EB">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Secondary Accent (Speedometer &amp; Icons)</label>
                        <div class="color-row">
                            <input type="color" id="pick_secondary_color" value="#0EA5E9">
                            <input type="text" id="hex_secondary_color" name="secondary_color" value="#0EA5E9">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Deep Accent (Badges &amp; Gradients)</label>
                        <div class="color-row">
                            <input type="color" id="pick_accent_deep_color" value="#1D4ED8">
                            <input type="text" id="hex_accent_deep_color" name="accent_deep_color" value="#1D4ED8">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Teal / Highlight Accent</label>
                        <div class="color-row">
                            <input type="color" id="pick_teal_color" value="#0D9488">
                            <input type="text" id="hex_teal_color" name="teal_color" value="#0D9488">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Hero Gradient Start</label>
                        <div class="color-row">
                            <input type="color" id="pick_hero_start" value="#0F172A">
                            <input type="text" id="hex_hero_start" name="hero_start" value="#0F172A">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Hero Gradient Mid</label>
                        <div class="color-row">
                            <input type="color" id="pick_hero_mid" value="#162C51">
                            <input type="text" id="hex_hero_mid" name="hero_mid" value="#162C51">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Hero Gradient End</label>
                        <div class="color-row">
                            <input type="color" id="pick_hero_end" value="#0D4F6B">
                            <input type="text" id="hex_hero_end" name="hero_end" value="#0D4F6B">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Daylight Canvas Background</label>
                        <div class="color-row">
                            <input type="color" id="pick_light_bg" value="#F5F7FA">
                            <input type="text" id="hex_light_bg" name="light_bg" value="#F5F7FA">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Dark Mode Background</label>
                        <div class="color-row">
                            <input type="color" id="pick_dark_bg" value="#0A0F1A">
                            <input type="text" id="hex_dark_bg" name="dark_bg" value="#0A0F1A">
                        </div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.82rem; color: var(--text-secondary); font-weight: 700; margin-bottom: 4px;">Default Display Mode</label>
                        <select id="appDefaultModeSelect" name="default_mode" onchange="renderPhonePreview()" style="width: 100%; height: 38px; padding: 6px 10px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--bg-color); color: var(--text-primary); font-weight: 600;">
                            <option value="user_choice">User Choice (Light / Dark Switch)</option>
                            <option value="light">Force Light Mode</option>
                            <option value="dark">Force Dark Mode</option>
                        </select>
                    </div>
                </div>

                <div style="margin: 12px 0 18px; padding: 12px 14px; border-radius: 10px; border: 1px solid var(--border-color); background: rgba(128,128,128,0.05);">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-weight: 600; font-size: 0.9rem;">
                        <input type="checkbox" id="applyToBothAppsCheck" onchange="syncAppTargetMode()" style="width: 16px; height: 16px; accent-color: var(--accent-blue);">
                        Apply this exact color theme to BOTH Customer App &amp; Field Engineer App simultaneously
                    </label>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <button type="submit" class="btn primary" onclick="document.getElementById('appThemeActionInput').value='save'" style="flex: 1; min-width: 210px; justify-content: center;">
                        <i class="fas fa-bolt"></i> Save &amp; Push Live Colors to App
                    </button>
                    <button type="submit" class="btn secondary" onclick="document.getElementById('appThemeActionInput').value='reset'" style="justify-content: center;">
                        <i class="fas fa-undo"></i> Reset App Defaults
                    </button>
                </div>
            </form>
        </div>

        <!-- Right: Live Mobile App Phone Preview + Active Ad Snapshot -->
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <div class="card" style="padding: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <div>
                        <div style="font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-secondary); font-weight: 800;">Live Mobile Preview</div>
                        <div id="previewAppTitleLabel" style="font-weight: 800; font-size: 1rem;">ABSNET Customer App</div>
                    </div>
                    <button type="button" class="filter-pill" id="previewDarkToggleBtn" onclick="togglePhonePreviewMode()">
                        <i class="fas fa-adjust"></i> <span id="previewDarkBtnText">Light Preview</span>
                    </button>
                </div>

                <div class="phone-frame">
                    <div class="phone-screen" id="phonePreviewScreen" style="background: #F5F7FA; color: #0F172A;">
                        <div>
                            <div style="padding: 10px 14px 4px; display: flex; justify-content: space-between; align-items: center; font-weight: 800; font-size: 0.85rem;">
                                <span id="previewTopBarName">ABSNET Customer</span>
                                <span id="previewPillChip" style="font-size: 0.7rem; padding: 3px 8px; border-radius: 999px; background: rgba(37,99,235,0.14); color: #2563EB;">LIVE SYNC</span>
                            </div>

                            <div class="phone-hero" id="previewHeroCard">
                                <div style="display: flex; gap: 6px; margin-bottom: 8px;">
                                    <span style="font-size: 0.65rem; font-weight: 800; padding: 3px 8px; border-radius: 999px; background: rgba(16,185,129,0.22); color: #6EE7B7;">ONLINE</span>
                                    <span style="font-size: 0.65rem; font-weight: 800; padding: 3px 8px; border-radius: 999px; background: rgba(255,255,255,0.14); color: #E2E8F0;">ROUTER: ONLINE</span>
                                </div>
                                <div style="font-size: 1rem; font-weight: 800;">Connection Online</div>
                                <div style="font-size: 0.75rem; opacity: 0.85; margin-top: 2px;">Optical Fiber • ABSNET Wi-Fi Router</div>
                                <div style="margin-top: 10px; display: flex; gap: 8px;">
                                    <button type="button" id="previewCtaBtn" style="flex:1; border:none; border-radius:8px; padding:7px 10px; font-size:0.75rem; font-weight:800; color:#fff; background:#2563EB;">Router &amp; Wi-Fi</button>
                                    <button type="button" id="previewSecBtn" style="flex:1; border:1px solid rgba(255,255,255,0.35); border-radius:8px; padding:7px 10px; font-size:0.75rem; font-weight:700; color:#fff; background:rgba(255,255,255,0.12);">Speed Test</button>
                                </div>
                            </div>

                            <div style="margin: 0 12px 10px; padding: 12px; border-radius: 14px; border: 1px solid rgba(148,163,184,0.25);" id="previewMetricCard">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="font-size: 0.75rem; font-weight: 700;">MONTHLY USAGE</span>
                                    <span id="previewAccentMetric" style="font-size: 0.82rem; font-weight: 800; color: #0EA5E9;">148.2 GB</span>
                                </div>
                                <div style="height: 6px; border-radius: 999px; background: rgba(148,163,184,0.25); margin-top: 8px; overflow: hidden;">
                                    <div id="previewProgressBar" style="width: 68%; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #2563EB, #0EA5E9);"></div>
                                </div>
                            </div>
                        </div>

                        <div class="phone-nav" id="previewNavBar">
                            <span id="previewNavHome" style="color: #2563EB;"><i class="fas fa-home"></i> Home</span>
                            <span style="opacity: 0.65;"><i class="fas fa-tachometer-alt"></i> Usage</span>
                            <span style="opacity: 0.65;"><i class="fas fa-wifi"></i> Wi-Fi</span>
                            <span style="opacity: 0.65;"><i class="fas fa-headset"></i> Care</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Integrated Ad Summary Card linking directly to Ads tab -->
            <div class="card" style="padding: 18px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <span style="font-weight: 800; font-size: 0.92rem;"><i class="fas fa-ad" style="color: var(--accent-blue); margin-right: 6px;"></i>Active Customer App Ad ({{ $activeAdsCount }})</span>
                    <button type="button" class="filter-pill active" onclick="switchStudioTab('ads')" style="font-size: 0.76rem; padding: 4px 10px;">Manage Ads &rarr;</button>
                </div>
                @if($firstActiveAd)
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <img src="{{ asset($firstActiveAd->image_path) }}" alt="{{ $firstActiveAd->title }}" style="width: 72px; height: 48px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border-color);">
                        <div style="min-width: 0;">
                            <div style="font-weight: 700; font-size: 0.88rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $firstActiveAd->title }}</div>
                            <div style="font-size: 0.76rem; color: var(--text-secondary);">Position: {{ ucfirst($firstActiveAd->position) }} • Visible in App</div>
                        </div>
                    </div>
                @else
                    <div style="font-size: 0.82rem; color: var(--text-secondary);">No active promo banners right now. Upload one in the Advertisements tab.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     TAB 2: ADVERTISEMENTS & PROMO BANNERS (Merged Unified Manager)
     ========================================================================= -->
<div id="studioPanelAds" class="studio-panel {{ $activeTab === 'ads' ? 'active' : '' }}">
    <div class="card" style="padding: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 14px;">
            <div>
                <h2 style="margin: 0; font-size: 1.4rem; font-weight: 800; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-ad" style="color: var(--accent-blue);"></i> Customer App &amp; Portal Advertisements
                </h2>
                <p style="color: var(--text-secondary); font-size: 0.88rem; margin: 4px 0 0;">
                    Upload &amp; control promotional popups and dashboard banners shown inside the Customer App and Self-Care Portal.
                </p>
            </div>
            <button type="button" class="btn primary" onclick="showModal('createAdModal')" style="display: inline-flex; align-items: center; gap: 8px;">
                <i class="fas fa-plus"></i> Upload New Banner
            </button>
        </div>

        @if(count($advertisements) > 0)
            <div style="overflow-x: auto;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 1px solid var(--glass-border); color: var(--text-secondary); font-size: 0.82rem; text-transform: uppercase;">
                            <th style="padding: 12px;">Banner Preview</th>
                            <th style="padding: 12px;">Title &amp; Subtitle</th>
                            <th style="padding: 12px;">Target Link</th>
                            <th style="padding: 12px;">Display Position</th>
                            <th style="padding: 12px;">Order</th>
                            <th style="padding: 12px;">Status</th>
                            <th style="padding: 12px; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($advertisements as $ad)
                        <tr style="border-bottom: 1px solid var(--glass-border);">
                            <td style="padding: 12px;">
                                <img src="{{ asset($ad->image_path) }}" alt="{{ $ad->title }}" style="max-height: 55px; max-width: 130px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border-color);">
                            </td>
                            <td style="padding: 12px;">
                                <div style="font-weight: 700; color: var(--text-primary); font-size: 0.96rem;">{{ $ad->title }}</div>
                                @if($ad->subtitle)
                                    <div style="font-size: 0.82rem; color: var(--text-secondary); margin-top: 2px;">{{ $ad->subtitle }}</div>
                                @endif
                            </td>
                            <td style="padding: 12px; font-family: monospace; font-size: 0.82rem; color: var(--accent-blue);">
                                @if($ad->target_url)
                                    <a href="{{ $ad->target_url }}" target="_blank" style="color: var(--accent-blue); text-decoration: none;">
                                        {{ \Illuminate\Support\Str::limit($ad->target_url, 28) }} <i class="fas fa-external-link-alt" style="font-size: 0.72rem;"></i>
                                    </a>
                                @else
                                    <span style="color: var(--text-secondary);">None</span>
                                @endif
                            </td>
                            <td style="padding: 12px;">
                                <span style="background: rgba(56, 189, 248, 0.12); color: var(--accent-blue); padding: 4px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 700; text-transform: capitalize;">
                                    {{ $ad->position }}
                                </span>
                            </td>
                            <td style="padding: 12px; font-weight: 700;">{{ (int) ($ad->sort_order ?? 0) }}</td>
                            <td style="padding: 12px;">
                                <form action="{{ route('advertisements.toggle', $ad->id) }}" method="POST" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="redirect_to" value="{{ $redirectTarget }}">
                                    <button type="submit" style="background: none; border: none; cursor: pointer; padding: 0;">
                                        @if($ad->is_active)
                                            <span style="background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); padding: 4px 12px; border-radius: 20px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                                                <i class="fas fa-check-circle"></i> Active
                                            </span>
                                        @else
                                            <span style="background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); padding: 4px 12px; border-radius: 20px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                                                <i class="fas fa-times-circle"></i> Inactive
                                            </span>
                                        @endif
                                    </button>
                                </form>
                            </td>
                            <td style="padding: 12px; text-align: right;">
                                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                                    <button type="button" class="action-btn" onclick="openEditAdModal({{ json_encode($ad) }})" style="padding: 6px 12px; border-radius: 6px; font-size: 0.8rem;" title="Edit Advertisement">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form action="{{ route('advertisements.destroy', $ad->id) }}" method="POST" onsubmit="return confirm('Delete this advertisement banner?');" style="margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="redirect_to" value="{{ $redirectTarget }}">
                                        <button type="submit" class="action-btn" style="background: rgba(239,68,68,0.15); color: var(--danger); padding: 6px 12px; border-radius: 6px; font-size: 0.8rem;" title="Delete Banner">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div style="text-align: center; padding: 46px 20px; color: var(--text-secondary);">
                <i class="fas fa-ad" style="font-size: 3.2rem; opacity: 0.3; margin-bottom: 14px;"></i>
                <h3 style="margin-bottom: 8px; color: var(--text-primary);">No Advertisements Uploaded</h3>
                <p style="margin-bottom: 18px; font-size: 0.9rem;">Upload promotional banners to display offers inside the Customer App and Web Portal.</p>
                <button type="button" class="btn primary" onclick="showModal('createAdModal')">
                    <i class="fas fa-plus"></i> Upload First Advertisement
                </button>
            </div>
        @endif
    </div>
</div>

<!-- =========================================================================
     TAB 3: WEB ADMIN PORTAL THEME (22 Predefined Themes + Custom CSS Colors)
     ========================================================================= -->
<div id="studioPanelPortal" class="studio-panel {{ $activeTab === 'portal' ? 'active' : '' }}">
    <div class="theme-layout">
        <div class="card" style="padding: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
                <h3 style="margin: 0; font-size: 1.05rem;">Predefined Portal Themes ({{ count($themes) }})</h3>
                <div style="display: flex; gap: 8px;">
                    <button type="button" class="filter-pill active" onclick="filterThemes('all', this)">All</button>
                    <button type="button" class="filter-pill" onclick="filterThemes('dark', this)">Dark</button>
                    <button type="button" class="filter-pill" onclick="filterThemes('light', this)">Light</button>
                </div>
            </div>

            <div class="theme-grid" id="pageThemeGrid">
                @foreach($themes as $t)
                <button type="button" class="theme-card" data-theme-id="{{ $t['id'] }}" data-theme-mode="{{ $t['mode'] }}" onclick="selectPageTheme('{{ $t['id'] }}')">
                    <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                        <span style="font-weight: 700; font-size: 0.92rem;">{{ $t['name'] }}</span>
                        <span class="theme-check" style="display: none; color: var(--accent-blue); font-size: 0.9rem;"><i class="fas fa-check-circle"></i></span>
                    </div>
                    <div class="swatch-strip">
                        <span class="swatch-dot" style="background: {{ $t['bg'] }};" title="Background"></span>
                        <span class="swatch-dot" style="background: {{ $t['card'] }};" title="Card"></span>
                        <span class="swatch-dot" style="background: {{ $t['accent'] }};" title="Accent"></span>
                        <span style="margin-left: auto; font-size: 0.72rem; text-transform: uppercase; color: var(--text-secondary);">{{ $t['mode'] }}</span>
                    </div>
                </button>
                @endforeach
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div class="card" style="padding: 24px;">
                <h3 style="margin: 0 0 16px; font-size: 1.05rem;"><i class="fas fa-sliders-h" style="color: var(--accent-blue); margin-right: 6px;"></i>Portal Custom Colors &amp; Persistence</h3>

                <form action="{{ route('settings.ui-themes.update') }}" method="POST" id="uiThemeForm">
                    @csrf
                    <input type="hidden" name="default_theme" id="formDefaultTheme" value="{{ $settings['default_theme'] ?? 'light' }}">

                    <label style="display: block; font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; margin-bottom: 6px;">Primary Accent Color</label>
                    <div class="color-row">
                        <input type="color" id="pageAccentPicker" value="#4f46e5">
                        <input type="text" id="pageAccentHex" name="custom_accent" value="{{ $settings['custom_accent'] ?? '' }}" placeholder="#4f46e5">
                    </div>

                    <label style="display: block; font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; margin-bottom: 6px;">Primary Text Color</label>
                    <div class="color-row">
                        <input type="color" id="pageTextPicker" value="#09090b">
                        <input type="text" id="pageTextHex" name="custom_text_primary" value="{{ $settings['custom_text_primary'] ?? '' }}" placeholder="#09090b">
                    </div>

                    <label style="display: block; font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; margin-bottom: 6px;">Secondary Text Color</label>
                    <div class="color-row">
                        <input type="color" id="pageTextSecPicker" value="#334155">
                        <input type="text" id="pageTextSecHex" name="custom_text_secondary" value="{{ $settings['custom_text_secondary'] ?? '' }}" placeholder="#334155">
                    </div>

                    <label style="display: block; font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; margin-bottom: 6px;">Background Color</label>
                    <div class="color-row">
                        <input type="color" id="pageBgPicker" value="#f6f8fb">
                        <input type="text" id="pageBgHex" name="custom_bg" value="{{ $settings['custom_bg'] ?? '' }}" placeholder="#f6f8fb">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 18px;">
                        <button type="button" class="btn primary" onclick="savePageBrowserColors()" style="justify-content: center;">
                            <i class="fas fa-desktop"></i> Save for Me
                        </button>
                        <button type="button" class="btn secondary" onclick="resetPageColors()" style="justify-content: center;">
                            <i class="fas fa-undo"></i> Reset Colors
                        </button>
                    </div>

                    <button type="button" class="btn secondary" onclick="useSystemDefaultTheme()" style="width: 100%; margin-top: 10px; justify-content: center;">
                        <i class="fas fa-sync-alt"></i> Follow System Default ({{ $settings['default_theme'] ?? 'dark' }})
                    </button>

                    <button type="submit" class="btn secondary" style="width: 100%; margin-top: 10px; justify-content: center; border-color: var(--accent-blue); color: var(--accent-blue);">
                        <i class="fas fa-globe"></i> Save as System Default (All Staff)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Upload New Advertisement Modal -->
<div id="createAdModal" class="modal">
    <div class="modal-content" style="max-width: 520px;">
        <h2><i class="fas fa-upload" style="color: var(--accent-blue);"></i> Upload Advertisement</h2>
        <form action="{{ route('advertisements.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="redirect_to" value="{{ $redirectTarget }}">
            <div style="margin-bottom: 14px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Banner Title *</label>
                <input type="text" name="title" placeholder="e.g. Upgrade to 200 Mbps Fiber Offer" required style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
            </div>
            <div style="margin-bottom: 14px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Subtitle / Tagline</label>
                <input type="text" name="subtitle" placeholder="e.g. Limited time broadband renewal discount!" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
            </div>
            <div style="margin-bottom: 14px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Banner Image *</label>
                <input type="file" name="image" accept="image/*" required style="width: 100%; padding: 10px; background: var(--input-bg, var(--card-bg)); border: 1px dashed var(--accent-blue); border-radius: 8px; color: var(--text-primary);">
            </div>
            <div style="margin-bottom: 14px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Target Link / Action URL</label>
                <input type="text" name="target_url" placeholder="https://user.absnet.in/portal/plans" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
            </div>
            <div style="margin-bottom: 18px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                <div style="flex: 2; min-width: 160px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Display Position</label>
                    <select name="position" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                        <option value="dashboard">App Home &amp; Portal Dashboard</option>
                        <option value="popup">Popup Overlay &amp; App Launch</option>
                        <option value="billing">Billing Page</option>
                        <option value="all">All Pages &amp; App Sections</option>
                    </select>
                </div>
                <div style="flex: 1; min-width: 90px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Order</label>
                    <input type="number" name="sort_order" value="0" min="0" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                </div>
                <div style="margin-top: 22px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="is_active" value="1" checked style="accent-color: var(--accent-blue);"> Active
                    </label>
                </div>
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn secondary" onclick="hideModal('createAdModal')" style="flex: 1;">Cancel</button>
                <button type="submit" class="btn primary" style="flex: 1;"><i class="fas fa-upload"></i> Upload Banner</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Advertisement Modal -->
<div id="editAdModal" class="modal">
    <div class="modal-content" style="max-width: 520px;">
        <h2><i class="fas fa-edit" style="color: var(--accent-blue);"></i> Edit Advertisement</h2>
        <form id="editAdForm" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_to" value="{{ $redirectTarget }}">
            <div style="margin-bottom: 14px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Banner Title *</label>
                <input type="text" id="edit_ad_title" name="title" required style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
            </div>
            <div style="margin-bottom: 14px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Subtitle / Tagline</label>
                <input type="text" id="edit_ad_subtitle" name="subtitle" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
            </div>
            <div style="margin-bottom: 14px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Replace Banner Image (Optional)</label>
                <input type="file" name="image" accept="image/*" style="width: 100%; padding: 10px; background: var(--input-bg, var(--card-bg)); border: 1px dashed var(--accent-blue); border-radius: 8px; color: var(--text-primary);">
            </div>
            <div style="margin-bottom: 14px;">
                <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Target Link / Action URL</label>
                <input type="text" id="edit_ad_target_url" name="target_url" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
            </div>
            <div style="margin-bottom: 18px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                <div style="flex: 2; min-width: 160px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Display Position</label>
                    <select id="edit_ad_position" name="position" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                        <option value="dashboard">App Home &amp; Portal Dashboard</option>
                        <option value="popup">Popup Overlay &amp; App Launch</option>
                        <option value="billing">Billing Page</option>
                        <option value="all">All Pages &amp; App Sections</option>
                    </select>
                </div>
                <div style="flex: 1; min-width: 90px;">
                    <label style="display: block; margin-bottom: 6px; font-size: 0.86rem; color: var(--text-secondary); font-weight: 600;">Order</label>
                    <input type="number" id="edit_ad_sort_order" name="sort_order" value="0" min="0" style="width: 100%; padding: 10px 12px; background: var(--input-bg, var(--card-bg)); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary);">
                </div>
                <div style="margin-top: 22px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" id="edit_ad_is_active" name="is_active" value="1" style="accent-color: var(--accent-blue);"> Active
                    </label>
                </div>
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn secondary" onclick="hideModal('editAdModal')" style="flex: 1;">Cancel</button>
                <button type="submit" class="btn primary" style="flex: 1;"><i class="fas fa-save"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
const APP_THEME_PRESETS = @json($appThemePresets);
const INITIAL_APP_THEMES = {
    customer: @json($customerTheme),
    engineer: @json($engineerTheme),
};
let currentEditingApp = @json($activeSubApp);
let previewForceDark = false;

const APP_COLOR_FIELDS = [
    'primary_color', 'secondary_color', 'accent_deep_color', 'teal_color',
    'hero_start', 'hero_mid', 'hero_end', 'light_bg', 'dark_bg'
];

function switchStudioTab(tab) {
    ['apps', 'ads', 'portal'].forEach(t => {
        const panel = document.getElementById('studioPanel' + t.charAt(0).toUpperCase() + t.slice(1));
        if (panel) panel.classList.toggle('active', t === tab);
        const btn = document.querySelector(`.studio-tab-btn[data-studio-tab="${t}"]`);
        if (btn) btn.classList.toggle('active', t === tab);
    });
    if (window.history && window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url.toString());
    }
}

function selectMobileAppEditor(appKey) {
    currentEditingApp = appKey === 'engineer' ? 'engineer' : 'customer';
    document.getElementById('subAppBtnCustomer').classList.toggle('active', currentEditingApp === 'customer');
    document.getElementById('subAppBtnEngineer').classList.toggle('active', currentEditingApp === 'engineer');
    document.getElementById('appThemeSubAppInput').value = currentEditingApp;
    syncAppTargetMode();

    const cfg = INITIAL_APP_THEMES[currentEditingApp] || INITIAL_APP_THEMES.customer;
    loadAppThemeIntoForm(cfg);
}

function syncAppTargetMode() {
    const bothChecked = document.getElementById('applyToBothAppsCheck')?.checked;
    document.getElementById('appThemeTargetInput').value = bothChecked ? 'both' : currentEditingApp;
}

function loadAppThemeIntoForm(cfg) {
    if (!cfg) return;
    document.getElementById('appThemePresetInput').value = cfg.preset || 'custom';
    document.getElementById('appDefaultModeSelect').value = cfg.default_mode || 'user_choice';

    APP_COLOR_FIELDS.forEach(field => {
        const val = (cfg[field] || '#2563EB').toUpperCase();
        const hex = document.getElementById('hex_' + field);
        const pick = document.getElementById('pick_' + field);
        if (hex) hex.value = val;
        if (pick && /^#[0-9A-F]{6}$/i.test(val)) pick.value = val;
    });

    document.querySelectorAll('#appPresetGrid .preset-card').forEach(c => {
        c.classList.toggle('active', c.getAttribute('data-preset-id') === (cfg.preset || ''));
    });

    previewForceDark = (cfg.default_mode === 'dark');
    renderPhonePreview();
}

function applyAppPreset(presetId) {
    const p = APP_THEME_PRESETS[presetId];
    if (!p) return;
    loadAppThemeIntoForm(Object.assign({}, INITIAL_APP_THEMES[currentEditingApp] || {}, p, { preset: presetId }));
    if (typeof toast === 'function') toast('Preset loaded: ' + p.name + ' (click Save & Push to publish)');
}

function togglePhonePreviewMode() {
    previewForceDark = !previewForceDark;
    renderPhonePreview();
}

function renderPhonePreview() {
    const g = (f, fb) => {
        const v = (document.getElementById('hex_' + f)?.value || '').trim();
        return /^#[0-9A-Fa-f]{6}$/.test(v) ? v : fb;
    };
    const primary = g('primary_color', '#2563EB');
    const secondary = g('secondary_color', '#0EA5E9');
    const heroStart = g('hero_start', '#0F172A');
    const heroMid = g('hero_mid', '#162C51');
    const heroEnd = g('hero_end', '#0D4F6B');
    const lightBg = g('light_bg', '#F5F7FA');
    const darkBg = g('dark_bg', '#0A0F1A');
    const modeSel = document.getElementById('appDefaultModeSelect')?.value || 'user_choice';
    const isDark = modeSel === 'dark' ? true : (modeSel === 'light' ? false : previewForceDark);

    const screen = document.getElementById('phonePreviewScreen');
    if (screen) {
        screen.style.background = isDark ? darkBg : lightBg;
        screen.style.color = isDark ? '#F8FAFC' : '#0F172A';
    }
    const hero = document.getElementById('previewHeroCard');
    if (hero) {
        hero.style.background = `linear-gradient(135deg, ${heroStart}, ${heroMid}, ${heroEnd})`;
    }
    const cta = document.getElementById('previewCtaBtn');
    if (cta) cta.style.background = primary;
    const chip = document.getElementById('previewPillChip');
    if (chip) {
        chip.style.color = isDark ? '#FFFFFF' : primary;
        chip.style.background = isDark ? primary : 'rgba(128,128,128,0.12)';
    }
    const metric = document.getElementById('previewAccentMetric');
    if (metric) metric.style.color = secondary;
    const prog = document.getElementById('previewProgressBar');
    if (prog) prog.style.background = `linear-gradient(90deg, ${primary}, ${secondary})`;
    const navHome = document.getElementById('previewNavHome');
    if (navHome) navHome.style.color = isDark ? secondary : primary;
    const metricCard = document.getElementById('previewMetricCard');
    if (metricCard) metricCard.style.background = isDark ? 'rgba(255,255,255,0.05)' : '#FFFFFF';
    const btnText = document.getElementById('previewDarkBtnText');
    if (btnText) btnText.textContent = isDark ? 'Dark Preview' : 'Light Preview';
    const appTitle = document.getElementById('previewAppTitleLabel');
    const topName = document.getElementById('previewTopBarName');
    if (appTitle) appTitle.textContent = currentEditingApp === 'engineer' ? 'ABSNET Engineer App' : 'ABSNET Customer App';
    if (topName) topName.textContent = currentEditingApp === 'engineer' ? 'ABSNET Field Work' : 'ABSNET Customer';
}

function openEditAdModal(ad) {
    document.getElementById('editAdForm').action = '/advertisements/' + ad.id;
    document.getElementById('edit_ad_title').value = ad.title || '';
    document.getElementById('edit_ad_subtitle').value = ad.subtitle || '';
    document.getElementById('edit_ad_target_url').value = ad.target_url || '';
    document.getElementById('edit_ad_position').value = ad.position || 'dashboard';
    document.getElementById('edit_ad_sort_order').value = ad.sort_order != null ? ad.sort_order : 0;
    document.getElementById('edit_ad_is_active').checked = !!ad.is_active;
    showModal('editAdModal');
}

document.addEventListener('DOMContentLoaded', () => {
    // Bind live color inputs for Mobile App Theme Studio
    APP_COLOR_FIELDS.forEach(field => {
        const pick = document.getElementById('pick_' + field);
        const hex = document.getElementById('hex_' + field);
        if (!pick || !hex) return;

        pick.addEventListener('input', (e) => {
            hex.value = e.target.value.toUpperCase();
            document.getElementById('appThemePresetInput').value = 'custom';
            renderPhonePreview();
        });
        hex.addEventListener('input', (e) => {
            const val = e.target.value.trim().toUpperCase();
            if (/^#[0-9A-F]{6}$/.test(val)) {
                pick.value = val;
                document.getElementById('appThemePresetInput').value = 'custom';
                renderPhonePreview();
            }
        });
    });

    selectMobileAppEditor(currentEditingApp);
    refreshPageThemeState();

    const portalBindings = [
        ['pageAccentPicker', 'pageAccentHex', '--accent-blue', true],
        ['pageTextPicker', 'pageTextHex', '--text-primary', false],
        ['pageTextSecPicker', 'pageTextSecHex', '--text-secondary', false],
        ['pageBgPicker', 'pageBgHex', '--bg-color', false],
    ];
    portalBindings.forEach(([pickerId, hexId, cssVar, isAccent]) => {
        const picker = document.getElementById(pickerId);
        const hex = document.getElementById(hexId);
        if (!picker || !hex) return;
        const applyColor = (val) => {
            if (!/^#[0-9a-fA-F]{6}$/.test(val)) return;
            document.documentElement.style.setProperty(cssVar, val);
            if (isAccent) {
                const r = parseInt(val.slice(1, 3), 16), g = parseInt(val.slice(3, 5), 16), b = parseInt(val.slice(5, 7), 16);
                document.documentElement.style.setProperty('--accent-blue-glow', `rgba(${r}, ${g}, ${b}, 0.4)`);
            }
        };
        picker.addEventListener('input', (e) => { hex.value = e.target.value; applyColor(e.target.value); });
        hex.addEventListener('input', (e) => { if (/^#[0-9a-fA-F]{6}$/.test(e.target.value)) { picker.value = e.target.value; applyColor(e.target.value); } });
    });

    const form = document.getElementById('uiThemeForm');
    if (form) {
        form.addEventListener('submit', () => {
            ['theme', 'customAccent', 'customTextPrimary', 'customTextSecondary', 'customBg'].forEach(k => localStorage.removeItem(k));
        });
    }
});

function refreshPageThemeState() {
    const personalTheme = localStorage.getItem('theme');
    const activeTheme = document.documentElement.getAttribute('data-theme') || 'dark';
    const hiddenTheme = document.getElementById('formDefaultTheme');
    if (hiddenTheme) hiddenTheme.value = activeTheme;
    const badge = document.getElementById('uiPageThemeBadge');
    if (badge) badge.textContent = 'Portal: ' + activeTheme + (personalTheme ? ' (Personal)' : ' (System Default)');

    document.querySelectorAll('#pageThemeGrid .theme-card').forEach(card => {
        const match = card.getAttribute('data-theme-id') === activeTheme;
        card.classList.toggle('active', match);
        const check = card.querySelector('.theme-check');
        if (check) check.style.display = match ? 'inline-block' : 'none';
    });

    const styles = getComputedStyle(document.documentElement);
    const syncPair = (pickerId, hexId, storageKey, dbKey, cssVar, fallback) => {
        const picker = document.getElementById(pickerId);
        const hex = document.getElementById(hexId);
        if (!picker || !hex) return;
        const localSaved = localStorage.getItem(storageKey);
        const sysSaved = (!personalTheme && typeof SYSTEM_UI_DEFAULTS !== 'undefined' && SYSTEM_UI_DEFAULTS[dbKey]) ? SYSTEM_UI_DEFAULTS[dbKey] : '';
        const effective = localSaved || sysSaved;
        const resolved = /^#[0-9a-fA-F]{6}$/.test(effective)
            ? effective
            : (typeof cssColorToHex === 'function' ? cssColorToHex(styles.getPropertyValue(cssVar), fallback) : fallback);
        picker.value = resolved;
        hex.value = effective || '';
    };

    syncPair('pageAccentPicker', 'pageAccentHex', 'customAccent', 'custom_accent', '--accent-blue', '#3b82f6');
    syncPair('pageTextPicker', 'pageTextHex', 'customTextPrimary', 'custom_text_primary', '--text-primary', '#ffffff');
    syncPair('pageTextSecPicker', 'pageTextSecHex', 'customTextSecondary', 'custom_text_secondary', '--text-secondary', '#a1a1aa');
    syncPair('pageBgPicker', 'pageBgHex', 'customBg', 'custom_bg', '--bg-color', '#050505');
}

function useSystemDefaultTheme() {
    ['theme', 'customAccent', 'customTextPrimary', 'customTextSecondary', 'customBg'].forEach(k => localStorage.removeItem(k));
    const sysTheme = (typeof SYSTEM_UI_DEFAULTS !== 'undefined' && SYSTEM_UI_DEFAULTS.default_theme) ? SYSTEM_UI_DEFAULTS.default_theme : 'dark';
    document.documentElement.setAttribute('data-theme', sysTheme);
    if (typeof applySavedCustomColors === 'function') applySavedCustomColors();
    if (typeof updateThemeIcon === 'function') updateThemeIcon();
    refreshPageThemeState();
    if (typeof toast === 'function') toast('Now following System Default: ' + sysTheme);
}

function selectPageTheme(themeId) {
    document.documentElement.setAttribute('data-theme', themeId);
    localStorage.setItem('theme', themeId);
    ['customAccent', 'customTextPrimary', 'customTextSecondary', 'customBg'].forEach(k => localStorage.removeItem(k));
    ['pageAccentHex', 'pageTextHex', 'pageTextSecHex', 'pageBgHex'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    if (typeof applySavedCustomColors === 'function') applySavedCustomColors();
    if (typeof updateThemeIcon === 'function') updateThemeIcon();
    refreshPageThemeState();
    if (typeof toast === 'function') toast('Portal theme applied: ' + themeId);
}

function filterThemes(mode, btn) {
    document.querySelectorAll('#studioPanelPortal .filter-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('#pageThemeGrid .theme-card').forEach(card => {
        card.style.display = (mode === 'all' || card.getAttribute('data-theme-mode') === mode) ? 'flex' : 'none';
    });
}

function savePageBrowserColors() {
    const map = [
        ['pageAccentHex', 'pageAccentPicker', 'customAccent'],
        ['pageTextHex', 'pageTextPicker', 'customTextPrimary'],
        ['pageTextSecHex', 'pageTextSecPicker', 'customTextSecondary'],
        ['pageBgHex', 'pageBgPicker', 'customBg'],
    ];
    map.forEach(([hexId, pickerId, key]) => {
        const hexVal = document.getElementById(hexId).value.trim();
        const val = /^#[0-9a-fA-F]{6}$/.test(hexVal) ? hexVal : document.getElementById(pickerId).value;
        document.getElementById(hexId).value = val;
        localStorage.setItem(key, val);
    });
    if (typeof applySavedCustomColors === 'function') applySavedCustomColors();
    refreshPageThemeState();
    if (typeof toast === 'function') toast('Personal portal theme colors saved!');
}

function resetPageColors() {
    ['customAccent', 'customTextPrimary', 'customTextSecondary', 'customBg'].forEach(k => localStorage.removeItem(k));
    ['pageAccentHex', 'pageTextHex', 'pageTextSecHex', 'pageBgHex'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    if (typeof applySavedCustomColors === 'function') applySavedCustomColors();
    refreshPageThemeState();
    if (typeof toast === 'function') toast('Custom portal colors reset to theme defaults');
}
</script>
@endsection
