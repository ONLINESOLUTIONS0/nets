@extends('layouts.app')
@section('title', 'UI Themes & Settings – NetMon Pro')

@section('head')
<style>
    .theme-layout {
        display: grid;
        grid-template-columns: 1.55fr 1fr;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 1024px) {
        .theme-layout { grid-template-columns: 1fr; }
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
    .theme-card:hover {
        transform: translateY(-2px);
        border-color: var(--accent-blue);
        background: rgba(56, 189, 248, 0.06);
    }
    .theme-card.active {
        border: 2px solid var(--accent-blue);
        background: rgba(56, 189, 248, 0.12);
        box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
    }
    .swatch-strip {
        display: flex;
        gap: 6px;
        align-items: center;
    }
    .swatch-dot {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        border: 1px solid rgba(255, 255, 255, 0.25);
        flex-shrink: 0;
    }
    .filter-pill {
        padding: 6px 14px;
        border-radius: 20px;
        border: 1px solid var(--border-color);
        background: transparent;
        color: var(--text-secondary);
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
    }
    .filter-pill.active {
        background: var(--accent-blue);
        border-color: var(--accent-blue);
        color: #fff;
    }
    .color-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 12px;
    }
    .color-row input[type="color"] {
        width: 48px;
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
        padding: 9px 12px;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        background: var(--bg-color);
        color: var(--text-primary);
        font-family: monospace;
        font-size: 0.9rem;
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
        ['id' => 'light',     'name' => 'Flat Light',      'mode' => 'light', 'bg' => '#f1f5f9', 'card' => '#ffffff', 'accent' => '#3b82f6'],
        ['id' => 'material',  'name' => 'Material Light',  'mode' => 'light', 'bg' => '#fafafa', 'card' => '#ffffff', 'accent' => '#6366f1'],
        ['id' => 'neumorph',  'name' => 'Neumorphism 3D',  'mode' => 'light', 'bg' => '#e2e8f0', 'card' => '#edf2f7', 'accent' => '#3b82f6'],
    ];
@endphp

<div class="header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0; font-size: 1.9rem; font-weight: 800;"><i class="fas fa-palette" style="color: var(--accent-blue); margin-right: 8px;"></i>UI Themes &amp; Settings</h1>
        <p style="color: var(--text-secondary); margin: 6px 0 0;">Customize your personal interface theme or set the system-wide default for all staff.</p>
    </div>
    <div style="display: flex; gap: 10px; align-items: center;">
        <span id="uiPageThemeBadge" style="padding: 6px 14px; border-radius: 20px; background: rgba(56,189,248,0.14); color: var(--accent-blue); font-size: 0.85rem; font-weight: 700;"></span>
    </div>
</div>

@if(session('success'))
    <div style="background: rgba(34,197,94,0.15); border-left: 4px solid #22c55e; color: #22c55e; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px;">
        <i class="fas fa-check-circle" style="margin-right: 6px;"></i> {{ session('success') }}
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div style="background: rgba(239,68,68,0.15); border-left: 4px solid #ef4444; color: #f87171; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px;">
        <ul style="margin: 0; padding-left: 18px;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="theme-layout">
    <!-- Left: 22 Predefined Themes -->
    <div class="card" style="padding: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
            <h3 style="margin: 0; font-size: 1.05rem;">Predefined Themes ({{ count($themes) }})</h3>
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

    <!-- Right: Custom Colors & System Default Form -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
        <div class="card" style="padding: 24px;">
            <h3 style="margin: 0 0 16px; font-size: 1.05rem;"><i class="fas fa-sliders-h" style="color: var(--accent-blue); margin-right: 6px;"></i>Custom Colors &amp; Persistence</h3>

            <form action="{{ route('settings.ui-themes.update') }}" method="POST" id="uiThemeForm">
                @csrf
                <input type="hidden" name="default_theme" id="formDefaultTheme" value="{{ $settings['default_theme'] ?? 'dark' }}">

                <label style="display: block; font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; margin-bottom: 6px;">Primary Accent Color</label>
                <div class="color-row">
                    <input type="color" id="pageAccentPicker" value="#3b82f6">
                    <input type="text" id="pageAccentHex" name="custom_accent" value="{{ $settings['custom_accent'] ?? '' }}" placeholder="#3b82f6">
                </div>

                <label style="display: block; font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; margin-bottom: 6px;">Primary Text Color</label>
                <div class="color-row">
                    <input type="color" id="pageTextPicker" value="#ffffff">
                    <input type="text" id="pageTextHex" name="custom_text_primary" value="{{ $settings['custom_text_primary'] ?? '' }}" placeholder="#ffffff">
                </div>

                <label style="display: block; font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; margin-bottom: 6px;">Secondary Text Color</label>
                <div class="color-row">
                    <input type="color" id="pageTextSecPicker" value="#a1a1aa">
                    <input type="text" id="pageTextSecHex" name="custom_text_secondary" value="{{ $settings['custom_text_secondary'] ?? '' }}" placeholder="#a1a1aa">
                </div>

                <label style="display: block; font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; margin-bottom: 6px;">Background Color</label>
                <div class="color-row">
                    <input type="color" id="pageBgPicker" value="#050505">
                    <input type="text" id="pageBgHex" name="custom_bg" value="{{ $settings['custom_bg'] ?? '' }}" placeholder="#050505">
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

        <div class="card" style="padding: 20px;">
            <div style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-secondary); margin-bottom: 10px; font-weight: 700;">Live Component Preview</div>
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px; border-radius: 10px; border: 1px solid var(--border-color); background: rgba(128,128,128,0.06);">
                <div>
                    <div style="font-weight: 700; font-size: 1rem;">Sample Subscriber</div>
                    <div style="font-size: 0.82rem; color: var(--text-secondary);">50Mbps Unlimited · Active</div>
                </div>
                <button type="button" class="btn primary" style="padding: 8px 14px; font-size: 0.85rem;">Action</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    refreshPageThemeState();

    const bindings = [
        ['pageAccentPicker', 'pageAccentHex', '--accent-blue', true],
        ['pageTextPicker', 'pageTextHex', '--text-primary', false],
        ['pageTextSecPicker', 'pageTextSecHex', '--text-secondary', false],
        ['pageBgPicker', 'pageBgHex', '--bg-color', false],
    ];

    bindings.forEach(([pickerId, hexId, cssVar, isAccent]) => {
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

        picker.addEventListener('input', (e) => {
            hex.value = e.target.value;
            applyColor(e.target.value);
        });

        hex.addEventListener('input', (e) => {
            if (/^#[0-9a-fA-F]{6}$/.test(e.target.value)) {
                picker.value = e.target.value;
                applyColor(e.target.value);
            }
        });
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
    document.getElementById('formDefaultTheme').value = activeTheme;
    const badge = document.getElementById('uiPageThemeBadge');
    if (badge) {
        badge.textContent = 'Active: ' + activeTheme + (personalTheme ? ' (Personal)' : ' (System Default)');
    }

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
    if (typeof toast === 'function') toast('Theme applied: ' + themeId);
}

function filterThemes(mode, btn) {
    document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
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
    if (typeof toast === 'function') toast('Personal theme colors saved!');
}

function resetPageColors() {
    ['customAccent', 'customTextPrimary', 'customTextSecondary', 'customBg'].forEach(k => localStorage.removeItem(k));
    ['pageAccentHex', 'pageTextHex', 'pageTextSecHex', 'pageBgHex'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    if (typeof applySavedCustomColors === 'function') applySavedCustomColors();
    refreshPageThemeState();
    if (typeof toast === 'function') toast('Custom colors reset to theme defaults');
}
</script>
@endsection
