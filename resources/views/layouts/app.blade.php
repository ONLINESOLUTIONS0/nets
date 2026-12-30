<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ABSNET Console')</title>
    @php
        $faviconPath = 'branding/absnet-icon.png';
        try {
            $storedLogo = \Illuminate\Support\Facades\Cache::remember('company_logo', 3600, function() {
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
    @php
        $uiThemeDefaults = [];
        try {
            $uiThemeDefaults = \Illuminate\Support\Facades\Cache::remember('ui_theme_defaults', 3600, function () {
                return \App\Models\Setting::where('group', 'ui_theme')->pluck('value', 'key')->toArray();
            });
        } catch (\Exception $e) {
            $uiThemeDefaults = [];
        }
    @endphp
    <script>
        const SYSTEM_UI_DEFAULTS = @json($uiThemeDefaults);

        function applySavedCustomColors() {
            const root = document.documentElement;
            const hasPersonalTheme = !!localStorage.getItem('theme');
            const resolveColor = (localKey, dbKey) => {
                const localVal = localStorage.getItem(localKey);
                if (localVal) return localVal;
                if (!hasPersonalTheme && SYSTEM_UI_DEFAULTS && SYSTEM_UI_DEFAULTS[dbKey]) {
                    return SYSTEM_UI_DEFAULTS[dbKey];
                }
                return '';
            };

            const accent = resolveColor('customAccent', 'custom_accent');
            if (/^#[0-9a-fA-F]{6}$/.test(accent)) {
                root.style.setProperty('--accent-blue', accent);
                const r = parseInt(accent.slice(1, 3), 16),
                      g = parseInt(accent.slice(3, 5), 16),
                      b = parseInt(accent.slice(5, 7), 16);
                root.style.setProperty('--accent-blue-glow', `rgba(${r}, ${g}, ${b}, 0.4)`);
            } else {
                root.style.removeProperty('--accent-blue');
                root.style.removeProperty('--accent-blue-glow');
            }

            const textPrimary = resolveColor('customTextPrimary', 'custom_text_primary');
            if (/^#[0-9a-fA-F]{6}$/.test(textPrimary)) root.style.setProperty('--text-primary', textPrimary);
            else root.style.removeProperty('--text-primary');

            const textSecondary = resolveColor('customTextSecondary', 'custom_text_secondary');
            if (/^#[0-9a-fA-F]{6}$/.test(textSecondary)) root.style.setProperty('--text-secondary', textSecondary);
            else root.style.removeProperty('--text-secondary');

            const bg = resolveColor('customBg', 'custom_bg');
            if (/^#[0-9a-fA-F]{6}$/.test(bg)) root.style.setProperty('--bg-color', bg);
            else root.style.removeProperty('--bg-color');
        }

        (function() {
            // Reset pre-v4 custom/dark localStorage overrides once so returning browsers get the crisp Daylight UI cleanly
            if (!localStorage.getItem('absnet_ui_v4')) {
                ['theme', 'customAccent', 'customTextPrimary', 'customTextSecondary', 'customBg'].forEach(k => localStorage.removeItem(k));
                localStorage.setItem('absnet_ui_v4', '1');
            }
            const dbDefault = (SYSTEM_UI_DEFAULTS && SYSTEM_UI_DEFAULTS.default_theme) ? SYSTEM_UI_DEFAULTS.default_theme : 'light';
            const currentTheme = localStorage.getItem('theme') || dbDefault || 'light';
            document.documentElement.setAttribute('data-theme', currentTheme);
            applySavedCustomColors();
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <script src="{{ asset('js/spa-nav.js') }}?v={{ filemtime(public_path('js/spa-nav.js')) }}" defer></script>
    <style>
        #mobileMenuBtn { display: none; }
        @media (max-width: 900px) {
            #mobileMenuBtn { display: flex; }
        }


    </style>
    @yield('head')
    @stack('styles')
</head>
<body>
    <div class="app-wrapper">
        <div id="sidebarBackdrop" onclick="toggleSidebar(false)"></div>
        <!-- Quiet-Chrome SaaS Sidebar -->
        <div class="nav-sidebar">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 16px; border-bottom: 1px solid var(--border-color); margin-bottom: 6px;">
                <a href="{{ route('dashboard') }}" data-spa-nav="1" style="text-decoration: none; display: flex; align-items: center; gap: 10px; flex: 1; min-width: 0;">
                    <div style="width: 34px; height: 34px; border-radius: 9px; background: var(--accent-blue); display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden; box-shadow: 0 2px 6px rgba(79,70,229,0.28);">
                        <img src="{{ asset($faviconPath) }}" alt="ABSNET" style="width: 24px; height: 24px; object-fit: contain;" onerror="this.style.display='none'; this.parentNode.innerHTML='<span style=&quot;color:#fff;font-weight:800;font-size:0.9rem;&quot;>A</span>';">
                    </div>
                    <div style="min-width: 0;">
                        <div style="font-size: 0.96rem; font-weight: 800; color: var(--text-primary); letter-spacing: -0.02em; line-height: 1.15;">ABSNET</div>
                        <div style="font-size: 0.68rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.08em;">ISP Console</div>
                    </div>
                </a>
                <button id="mobileSidebarClose" type="button" onclick="toggleSidebar(false)" aria-label="Close Menu">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div style="flex: 1; overflow-y: auto; overflow-x: hidden; padding-bottom: 10px;">
                @if(Auth::check())
                    @php $userRole = strtolower(Auth::user()->role); @endphp
                    @if($userRole === 'subscriber')
                        <div class="nav-section-label">Overview</div>
                        <a href="{{ url('/user-dashboard') }}" class="nav-link active"><i class="fas fa-th-large"></i> Dashboard</a>
                    @else
                        <div class="nav-section-label">Overview</div>
                        <a href="{{ url('/') }}" class="nav-link {{ request()->is('/') ? 'active' : '' }}"><i class="fas fa-th-large"></i> Dashboard</a>

                        <a href="{{ route('wallet.index') }}" class="nav-link {{ request()->is('wallet*') ? 'active' : '' }}"><i class="fas fa-wallet"></i> My Wallet</a>

                        <div class="nav-section-label">Customers &amp; Billing</div>
                        
                        @if(Auth::user()->hasPermission('manage_subscribers') || Auth::user()->hasPermission('view_subscribers') || Auth::user()->hasPermission('manage_routers') || Auth::user()->hasPermission('manage_plans') || Auth::user()->hasPermission('manage_billing') || Auth::user()->hasPermission('view_billing') || Auth::user()->hasPermission('support_tickets') || Auth::user()->hasPermission('manage_customer_kyc'))
                        <div class="nav-group">
                            <button class="nav-link" onclick="document.getElementById('customerPortalMenu').style.display = document.getElementById('customerPortalMenu').style.display === 'none' ? 'block' : 'none'">
                                <i class="fas fa-user-circle"></i> Customer Portal <i class="fas fa-chevron-down" style="margin-left:auto; font-size: 0.8em;"></i>
                            </button>
                            <div id="customerPortalMenu" style="display: {{ request()->is('subscribers*') || request()->is('kyc*') || request()->is('leads*') || request()->is('plans*') || request()->is('mikrotik-routers*') || request()->is('tickets*') || request()->is('advertisements*') ? 'block' : 'none' }}; margin-left: 20px; border-left: 1px solid var(--border-color); padding-left: 10px;">
                                @if(Auth::user()->hasPermission('manage_subscribers') || Auth::user()->hasPermission('view_subscribers'))
                                    <a href="{{ url('/subscribers') }}" class="nav-link {{ request()->is('subscribers*') ? 'active' : '' }}"><i class="fas fa-users"></i> Subscribers</a>
                                @endif
                                @if(Auth::user()->hasPermission('manage_customer_kyc') || Auth::user()->hasPermission('manage_subscribers'))
                                    <a href="{{ url('/kyc') }}" class="nav-link {{ request()->is('kyc*') ? 'active' : '' }}"><i class="fas fa-id-card"></i> Customer KYC</a>
                                    <a href="{{ url('/leads') }}" class="nav-link {{ request()->is('leads*') ? 'active' : '' }}"><i class="fas fa-bolt"></i> Online Leads</a>
                                @endif
                                @if(Auth::user()->hasPermission('manage_plans'))
                                    <a href="{{ url('/plans') }}" class="nav-link {{ request()->is('plans*') ? 'active' : '' }}"><i class="fas fa-receipt"></i> Plans</a>
                                @endif

                                @if(Auth::user()->hasPermission('support_tickets'))
                                    <a href="{{ url('/tickets') }}" class="nav-link {{ request()->is('tickets*') ? 'active' : '' }}"><i class="fas fa-life-ring"></i> Ticket System</a>
                                @endif
                                <a href="{{ route('advertisements.index') }}" class="nav-link {{ request()->is('advertisements*') ? 'active' : '' }}"><i class="fas fa-ad"></i> Advertisements</a>
                            </div>
                        </div>
                        @endif

                        @if(Auth::user()->hasPermission('manage_billing') || Auth::user()->hasPermission('view_billing'))
                        <div class="nav-group">
                            <button class="nav-link" onclick="document.getElementById('financialMenu').style.display = document.getElementById('financialMenu').style.display === 'none' ? 'block' : 'none'">
                                <i class="fas fa-chart-line"></i> Financial <i class="fas fa-chevron-down" style="margin-left:auto; font-size: 0.8em;"></i>
                            </button>
                            <div id="financialMenu" style="display: {{ request()->is('financial*') || request()->is('audit-reports*') || request()->is('billing-accounts*') || request()->is('invoices*') || request()->is('payments*') || request()->is('vouchers*') || request()->is('chart-of-accounts*') ? 'block' : 'none' }}; margin-left: 20px; border-left: 1px solid var(--border-color); padding-left: 10px;">
                                <a href="{{ url('/financial/dashboard') }}" class="nav-link {{ request()->is('financial/dashboard') ? 'active' : '' }}"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                                <a href="{{ url('/billing-accounts') }}" class="nav-link {{ request()->is('billing-accounts*') ? 'active' : '' }}"><i class="fas fa-users-cog"></i> Billing Accounts</a>
                                <a href="{{ url('/invoices') }}" class="nav-link {{ request()->is('invoices*') ? 'active' : '' }}"><i class="fas fa-receipt"></i> Invoices</a>
                                <a href="{{ url('/payments') }}" class="nav-link {{ request()->is('payments*') ? 'active' : '' }}"><i class="fas fa-money-check-alt"></i> Payments & Ledger</a>
                                <a href="{{ url('/vouchers') }}" class="nav-link {{ request()->is('vouchers*') ? 'active' : '' }}"><i class="fas fa-book"></i> Journal Vouchers</a>
                                <a href="{{ url('/chart-of-accounts') }}" class="nav-link {{ request()->is('chart-of-accounts*') ? 'active' : '' }}"><i class="fas fa-sitemap"></i> Chart of Accounts</a>
                                <a href="{{ url('/audit-reports') }}" class="nav-link {{ request()->is('audit-reports*') ? 'active' : '' }}"><i class="fas fa-file-invoice-dollar"></i> Revenue Reports</a>
                                <a href="{{ url('/financial/expenses') }}" class="nav-link {{ request()->is('financial/expenses*') ? 'active' : '' }}"><i class="fas fa-money-bill-wave"></i> Expense Reports</a>
                                <a href="{{ url('/financial/profit-loss') }}" class="nav-link {{ request()->is('financial/profit-loss*') ? 'active' : '' }}"><i class="fas fa-balance-scale"></i> Profit & Loss</a>
                                <a href="{{ url('/financial/cash-flow') }}" class="nav-link {{ request()->is('financial/cash-flow*') ? 'active' : '' }}"><i class="fas fa-water"></i> Cash Flow</a>
                                <a href="{{ url('/financial/gst') }}" class="nav-link {{ request()->is('financial/gst*') ? 'active' : '' }}"><i class="fas fa-landmark"></i> GST Reports</a>
                                <a href="{{ url('/financial/agr') }}" class="nav-link {{ request()->is('financial/agr*') || request()->is('financial/arg*') ? 'active' : '' }}"><i class="fas fa-calculator"></i> AGR / ARG Reports</a>
                                <a href="{{ url('/financial/outstanding') }}" class="nav-link {{ request()->is('financial/outstanding*') ? 'active' : '' }}"><i class="fas fa-exclamation-circle"></i> Outstanding Reports</a>
                                <a href="{{ url('/financial/banks') }}" class="nav-link {{ request()->is('financial/banks*') ? 'active' : '' }}"><i class="fas fa-university"></i> Bank Reports</a>
                                <a href="{{ url('/financial/vendors') }}" class="nav-link {{ request()->is('financial/vendors*') ? 'active' : '' }}"><i class="fas fa-truck"></i> Vendor Reports</a>
                                <a href="{{ url('/financial/scheduled') }}" class="nav-link {{ request()->is('financial/scheduled*') ? 'active' : '' }}"><i class="fas fa-clock"></i> Scheduled Reports</a>
                            </div>
                        </div>
                        @endif

                        @if(Auth::user()->hasPermission('manage_settings') || Auth::user()->hasPermission('view_settings'))
                        <div class="nav-group">
                            <button class="nav-link" onclick="document.getElementById('auditMenu').style.display = document.getElementById('auditMenu').style.display === 'none' ? 'block' : 'none'">
                                <i class="fas fa-clipboard-check"></i> Audit <i class="fas fa-chevron-down" style="margin-left:auto; font-size: 0.8em;"></i>
                            </button>
                            <div id="auditMenu" style="display: {{ request()->is('audit*') ? 'block' : 'none' }}; margin-left: 20px; border-left: 1px solid var(--border-color); padding-left: 10px;">
                                <a href="{{ url('/audit/activity') }}" class="nav-link {{ request()->is('audit/activity*') ? 'active' : '' }}"><i class="fas fa-list-ol"></i> Activity Logs</a>
                                <a href="{{ url('/audit/logins') }}" class="nav-link {{ request()->is('audit/logins*') ? 'active' : '' }}"><i class="fas fa-sign-in-alt"></i> Login History</a>
                                <a href="{{ url('/audit/billing') }}" class="nav-link {{ request()->is('audit/billing*') ? 'active' : '' }}"><i class="fas fa-file-invoice"></i> Billing Audit</a>
                                <a href="{{ url('/audit/customer') }}" class="nav-link {{ request()->is('audit/customer*') ? 'active' : '' }}"><i class="fas fa-user-edit"></i> Customer Audit</a>
                                <a href="{{ url('/audit/network') }}" class="nav-link {{ request()->is('audit/network*') ? 'active' : '' }}"><i class="fas fa-network-wired"></i> Network Audit</a>
                                <a href="{{ url('/audit/financial') }}" class="nav-link {{ request()->is('audit/financial*') ? 'active' : '' }}"><i class="fas fa-money-check-alt"></i> Financial Audit</a>
                                <a href="{{ url('/audit/roles') }}" class="nav-link {{ request()->is('audit/roles*') ? 'active' : '' }}"><i class="fas fa-user-shield"></i> Role Audit</a>
                                <a href="{{ url('/audit/system') }}" class="nav-link {{ request()->is('audit/system*') ? 'active' : '' }}"><i class="fas fa-cogs"></i> System Audit</a>
                            </div>
                        </div>
                        @endif

                        @if(Auth::user()->hasPermission('manage_resellers') || Auth::user()->hasPermission('manage_lcos'))
                        <div class="nav-group">
                            <button class="nav-link" onclick="document.getElementById('resellerMenu').style.display = document.getElementById('resellerMenu').style.display === 'none' ? 'block' : 'none'">
                                <i class="fas fa-handshake"></i> Reseller / LCO <i class="fas fa-chevron-down" style="margin-left:auto; font-size: 0.8em;"></i>
                            </button>
                            <div id="resellerMenu" style="display: {{ request()->is('resellers*') || request()->is('lcos*') ? 'block' : 'none' }}; margin-left: 20px; border-left: 1px solid var(--border-color); padding-left: 10px;">
                                @if(Auth::user()->hasPermission('manage_resellers'))
                                <a href="{{ route('resellers.index') }}" class="nav-link {{ request()->is('resellers*') ? 'active' : '' }}"><i class="fas fa-user-tie"></i> Reseller</a>
                                @endif
                                @if(Auth::user()->hasPermission('manage_lcos'))
                                <a href="{{ route('lcos.index') }}" class="nav-link {{ request()->is('lcos*') ? 'active' : '' }}"><i class="fas fa-network-wired"></i> LCO</a>
                                @endif
                            </div>
                        </div>
                        @endif
                        
                        <div class="nav-section-label">Network &amp; ODN</div>
                        @if(Auth::user()->hasPermission('manage_inventory') || Auth::user()->hasPermission('view_devices') || Auth::user()->hasPermission('manage_devices'))
                            <a href="{{ url('/devices') }}" class="nav-link {{ request()->is('devices*') ? 'active' : '' }}"><i class="fas fa-server"></i> Devices List</a>
                        @endif
                        @if(Auth::user()->hasPermission('manage_inventory') || Auth::user()->hasPermission('manage_devices') || Auth::user()->hasPermission('view_devices'))
                        <div class="nav-group">
                            <button class="nav-link" onclick="document.getElementById('oltMenu').style.display = document.getElementById('oltMenu').style.display === 'none' ? 'block' : 'none'">
                                <i class="fas fa-network-wired"></i> SmartOLT <i class="fas fa-chevron-down" style="margin-left:auto; font-size: 0.8em;"></i>
                            </button>
                            <div id="oltMenu" style="display: {{ request()->is('olts*') || request()->is('ont-recoveries*') ? 'block' : 'none' }}; margin-left: 20px; border-left: 1px solid var(--border-color); padding-left: 10px;">
                                <a href="{{ route('olts.index') }}" class="nav-link {{ request()->routeIs('olts.index') || request()->routeIs('olts.show') || request()->routeIs('olts.ports.*') || request()->routeIs('olts.onus.*') ? 'active' : '' }}"><i class="fas fa-server"></i> OLT Fleet</a>
                                <a href="{{ route('olts.unconfigured') }}" class="nav-link {{ request()->routeIs('olts.unconfigured') ? 'active' : '' }}"><i class="fas fa-plug"></i> Unconfigured ONUs</a>
                                <a href="{{ route('olts.configured') }}" class="nav-link {{ request()->routeIs('olts.configured') ? 'active' : '' }}"><i class="fas fa-list-ul"></i> Configured ONUs</a>
                                <a href="{{ route('olts.diagnostics') }}" class="nav-link {{ request()->routeIs('olts.diagnostics') ? 'active' : '' }}"><i class="fas fa-stethoscope"></i> Diagnostics</a>
                                <a href="{{ route('olts.graphs') }}" class="nav-link {{ request()->routeIs('olts.graphs') ? 'active' : '' }}"><i class="fas fa-chart-area"></i> Optical Graphs</a>
                                <a href="{{ route('olts.odbs') }}" class="nav-link {{ request()->routeIs('olts.odbs') ? 'active' : '' }}"><i class="fas fa-box-open"></i> ODB / Splitters</a>
                                <a href="{{ route('ont-recoveries.index') }}" class="nav-link {{ request()->routeIs('ont-recoveries.*') ? 'active' : '' }}"><i class="fas fa-undo-alt"></i> ONT Recoveries</a>
                                <a href="{{ route('olts.settings', ['tab' => 'zones']) }}" class="nav-link {{ request()->routeIs('olts.settings') && request('tab', 'zones') === 'zones' ? 'active' : '' }}"><i class="fas fa-map-marked-alt"></i> Zones / Districts</a>
                                <a href="{{ route('olts.settings', ['tab' => 'profiles']) }}" class="nav-link {{ request()->routeIs('olts.settings') && request('tab', 'zones') !== 'zones' ? 'active' : '' }}"><i class="fas fa-sliders-h"></i> OLT Settings</a>
                            </div>
                        </div>
                        @endif
                        @if(Auth::user()->hasPermission('manage_acs_devices') || Auth::user()->hasPermission('manage_inventory'))
                            <a href="{{ url('/acs-devices') }}" class="nav-link {{ request()->is('acs-devices*') ? 'active' : '' }}"><i class="fas fa-satellite-dish"></i> TR-069 ACS Fleet</a>
                        @endif
                        @if(Auth::user()->hasPermission('manage_firmwares') || Auth::user()->hasPermission('manage_inventory'))
                            <a href="{{ url('/firmwares') }}" class="nav-link {{ request()->is('firmwares*') ? 'active' : '' }}"><i class="fas fa-file-archive"></i> Firmware Manager</a>
                        @endif

                        <div class="nav-section-label">Operations &amp; System</div>
                        @if(Auth::user()->hasPermission('manage_users'))
                        <div class="nav-group">
                            <button class="nav-link" onclick="document.getElementById('hrmsMenu').style.display = document.getElementById('hrmsMenu').style.display === 'none' ? 'block' : 'none'">
                                <i class="fas fa-id-badge"></i> HRMS &amp; Tracking <i class="fas fa-chevron-down" style="margin-left:auto; font-size: 0.8em;"></i>
                            </button>
                            <div id="hrmsMenu" style="display: {{ request()->is('hrms*') ? 'block' : 'none' }}; margin-left: 20px; border-left: 1px solid var(--border-color); padding-left: 10px;">
                                <a href="{{ route('hrms.index', ['tab' => 'tracking']) }}" class="nav-link {{ request()->is('hrms*') && request('tab', 'tracking') === 'tracking' ? 'active' : '' }}"><i class="fas fa-map-marked-alt"></i> Live Staff Location</a>
                                <a href="{{ route('hrms.index', ['tab' => 'employees']) }}" class="nav-link {{ request()->is('hrms*') && request('tab') === 'employees' ? 'active' : '' }}"><i class="fas fa-users"></i> Employees &amp; Salary</a>
                                <a href="{{ route('hrms.index', ['tab' => 'attendance']) }}" class="nav-link {{ request()->is('hrms*') && request('tab') === 'attendance' ? 'active' : '' }}"><i class="fas fa-fingerprint"></i> Attendance</a>
                                <a href="{{ route('hrms.index', ['tab' => 'leaves']) }}" class="nav-link {{ request()->is('hrms*') && request('tab') === 'leaves' ? 'active' : '' }}"><i class="fas fa-calendar-minus"></i> Leave Requests</a>
                                <a href="{{ route('hrms.index', ['tab' => 'payroll']) }}" class="nav-link {{ request()->is('hrms*') && request('tab') === 'payroll' ? 'active' : '' }}"><i class="fas fa-money-bill-wave"></i> Payroll</a>
                            </div>
                        </div>
                        @endif

                        @if(Auth::user()->hasPermission('manage_settings') || Auth::user()->hasPermission('manage_users'))
                        <div class="nav-group">
                            <button class="nav-link" onclick="document.getElementById('settingsMenu').style.display = document.getElementById('settingsMenu').style.display === 'none' ? 'block' : 'none'">
                                <i class="fas fa-cog"></i> Settings <i class="fas fa-chevron-down" style="margin-left:auto; font-size: 0.8em;"></i>
                            </button>
                            <div id="settingsMenu" style="display: {{ request()->is('settings*') || request()->is('users*') || request()->is('roles*') || request()->is('mikrotik-routers*') ? 'block' : 'none' }}; margin-left: 20px; border-left: 1px solid var(--border-color); padding-left: 10px;">
                                @if(Auth::user()->hasPermission('manage_settings'))
                                    <a href="{{ url('/settings/company-profile') }}" class="nav-link {{ request()->is('settings/company-profile') ? 'active' : '' }}"><i class="fas fa-building"></i> Company Profile</a>
                                    <a href="{{ route('settings.ui-themes') }}" class="nav-link {{ request()->is('settings/ui-themes*') || request()->is('advertisements*') ? 'active' : '' }}"><i class="fas fa-palette"></i> App Themes, UI &amp; Ads</a>
                                    @if(Auth::user()->hasPermission('manage_routers'))
                                        <a href="{{ url('/mikrotik-routers') }}" class="nav-link {{ request()->is('mikrotik-routers*') ? 'active' : '' }}"><i class="fas fa-route"></i> MikroTik Router</a>
                                    @endif
                                    <a href="{{ url('/settings/payment-gateways') }}" class="nav-link {{ request()->is('settings/payment-gateways') ? 'active' : '' }}"><i class="fas fa-credit-card"></i> Payment Gateways</a>
                                    <a href="{{ url('/settings/notifications') }}" class="nav-link {{ request()->is('settings/notifications') ? 'active' : '' }}"><i class="fas fa-bell"></i> Notifications</a>
                                    <a href="{{ url('/settings/acs-server') }}" class="nav-link {{ request()->is('settings/acs-server') ? 'active' : '' }}"><i class="fas fa-server"></i> ACS Server Config</a>
                                    <a href="{{ url('/settings/cron-jobs') }}" class="nav-link {{ request()->is('settings/cron-jobs') ? 'active' : '' }}"><i class="fas fa-clock"></i> Cron Jobs</a>
                                    <a href="{{ url('/settings/configurations') }}" class="nav-link {{ request()->is('settings/configurations') ? 'active' : '' }}"><i class="fas fa-sliders-h"></i> Configurations</a>
                                    <a href="{{ url('/settings/terms') }}" class="nav-link {{ request()->is('settings/terms') ? 'active' : '' }}"><i class="fas fa-file-contract"></i> Terms & Conditions</a>
                                @endif
                        @if(Auth::user()->hasPermission('manage_users'))
                                    <a href="{{ route('users.index') }}" class="nav-link {{ request()->is('users*') ? 'active' : '' }}"><i class="fas fa-users-cog"></i> Manage Users</a>
                                    <a href="{{ route('roles.index') }}" class="nav-link {{ request()->is('roles*') ? 'active' : '' }}"><i class="fas fa-user-shield"></i> Manage Roles</a>
                                @endif
                            </div>
                        </div>
                        @endif
                    @endif
                @endif
                <a href="{{ route('apps.hub') }}" target="_blank" class="nav-link"><i class="fab fa-android" style="color: var(--accent-green);"></i> Mobile Apps (APK)</a>
            </div>
            
            <div style="flex-shrink: 0; margin-top: 6px; padding-top: 6px; border-top: 1px solid var(--border-color);">
                <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="nav-link" style="color: var(--accent-red);">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </form>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="main-content-wrapper">
            <!-- Top Navbar -->
            <div class="top-navbar">
                <div style="display: flex; align-items: center; gap: 8px; flex: 1; min-width: 0; overflow: hidden;">
                    <button id="mobileMenuBtn" class="action-btn" style="width: 38px; height: 38px; flex-shrink: 0; border-radius: 6px; background: var(--surface-subtle, var(--card-bg)); border: 1px solid var(--border-color);" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title">@yield('title', 'Dashboard')</h1>
                </div>
                <div class="top-navbar-actions" style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                    <button type="button" class="cmdk-trigger" onclick="openCmdk()" title="Quick Jump (Ctrl+K)">
                        <span style="display:flex;align-items:center;gap:8px;"><i class="fas fa-search"></i><span class="cmdk-label">Quick jump to page...</span></span>
                        <span class="cmdk-kbd">⌘K</span>
                    </button>
                    <button class="action-btn" onclick="showModal('appearanceModal')" title="Appearance Settings" style="width: 36px; height: 36px; border-radius: 9px; background: var(--surface-subtle, var(--card-bg)); border: 1px solid var(--border-color);">
                        <i class="fas fa-palette"></i>
                    </button>
                    <button class="action-btn" id="themeToggleBtn" onclick="toggleTheme()" title="Toggle Daylight / Dark Mode" style="width: 36px; height: 36px; border-radius: 9px; background: var(--surface-subtle, var(--card-bg)); border: 1px solid var(--border-color);">
                        <i class="fas fa-moon" id="themeIcon"></i>
                    </button>
                    @php
                        $displayName = 'Administrator';
                        $walletBalance = 0;
                        if (Auth::check()) {
                            $u = Auth::user();
                            $walletBalance = $u->wallet_balance ?? 0;
                            if ($u->role === 'reseller' && $u->reseller) {
                                $displayName = $u->reseller->company_name;
                            } elseif ($u->role === 'lco' && $u->lco) {
                                $displayName = $u->lco->company_name;
                            } elseif ($u->username) {
                                $displayName = ucfirst($u->username);
                            }
                        }
                        $initial = strtoupper(substr($displayName, 0, 1));
                    @endphp
                    
                    @if(Auth::check() && strtolower(Auth::user()->role) !== 'admin')
                    <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); padding: 6px 14px; border-radius: 20px; display: flex; align-items: center; gap: 8px;" title="Wallet Balance">
                        <i class="fas fa-wallet" style="color: #10b981;"></i>
                        <span style="font-weight: 700; color: var(--text-primary); font-size: 0.9rem;">₹{{ number_format($walletBalance, 2) }}</span>
                    </div>
                    @endif

                    <div class="user-profile">
                        <span style="font-weight: 600; font-size: 0.9rem;">{{ $displayName }}</span>
                        <div class="avatar-circle">
                            {{ $initial }}
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" style="margin: 0; display: flex; align-items: center;">
                        @csrf
                        <button type="submit" class="action-btn btn-top-logout" title="Logout" aria-label="Logout" style="width: 36px; height: 36px; border-radius: 9px; background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.28); color: var(--accent-red); display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                            <i class="fas fa-sign-out-alt"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Page Content -->
            <div class="main-content">
                @yield('content')
            </div>
        </div>
    </div>

    <!-- Appearance Settings Modal -->
    <div id="appearanceModal" class="modal">
        <div class="modal-content" style="max-width: 520px; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                <h2 style="margin: 0;"><i class="fas fa-palette"></i> UI Themes &amp; Settings</h2>
                <button type="button" onclick="closeAppearanceModal()" title="Close" style="background: none; border: none; color: var(--text-secondary); font-size: 1.25rem; cursor: pointer; padding: 4px 8px;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="form-group" style="margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--border-color);">
                <label style="display: flex; justify-content: space-between; align-items: center;">
                    <span>Predefined Themes (22 Options)</span>
                    <span id="activeThemeBadge" style="font-size: 0.78rem; color: var(--accent-blue); font-weight: 600;"></span>
                </label>
                <div id="themeButtonsGrid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; max-height: 240px; overflow-y: auto; padding: 4px 6px 4px 2px;">
                    <button type="button" class="btn secondary" data-theme-btn="dark" onclick="applyPredefinedTheme('dark')">Flat Dark</button>
                    <button type="button" class="btn secondary" data-theme-btn="glass" onclick="applyPredefinedTheme('glass')">Obsidian Glass</button>
                    <button type="button" class="btn secondary" data-theme-btn="cyberpunk" onclick="applyPredefinedTheme('cyberpunk')">Cyberpunk</button>
                    <button type="button" class="btn secondary" data-theme-btn="ocean" onclick="applyPredefinedTheme('ocean')">Ocean Minimal</button>
                    <button type="button" class="btn secondary" data-theme-btn="dracula" onclick="applyPredefinedTheme('dracula')">Dracula</button>
                    <button type="button" class="btn secondary" data-theme-btn="nord" onclick="applyPredefinedTheme('nord')">Nord Arctic</button>
                    <button type="button" class="btn secondary" data-theme-btn="sunset" onclick="applyPredefinedTheme('sunset')">Sunset Warm</button>
                    <button type="button" class="btn secondary" data-theme-btn="hacker" onclick="applyPredefinedTheme('hacker')">Hacker Terminal</button>
                    <button type="button" class="btn secondary" data-theme-btn="midnight" onclick="applyPredefinedTheme('midnight')">Midnight Pure</button>
                    <button type="button" class="btn secondary" data-theme-btn="gruvbox" onclick="applyPredefinedTheme('gruvbox')">Gruvbox Retro</button>
                    <button type="button" class="btn secondary" data-theme-btn="monokai" onclick="applyPredefinedTheme('monokai')">Monokai</button>
                    <button type="button" class="btn secondary" data-theme-btn="solarized" onclick="applyPredefinedTheme('solarized')">Solarized Dark</button>
                    <button type="button" class="btn secondary" data-theme-btn="forest" onclick="applyPredefinedTheme('forest')">Deep Forest</button>
                    <button type="button" class="btn secondary" data-theme-btn="lavender" onclick="applyPredefinedTheme('lavender')">Lavender Soft</button>
                    <button type="button" class="btn secondary" data-theme-btn="contrast" onclick="applyPredefinedTheme('contrast')">High Contrast</button>
                    <button type="button" class="btn secondary" data-theme-btn="miami" onclick="applyPredefinedTheme('miami')">Miami Vice</button>
                    <button type="button" class="btn secondary" data-theme-btn="tokyo" onclick="applyPredefinedTheme('tokyo')">Tokyo Night</button>
                    <button type="button" class="btn secondary" data-theme-btn="material" onclick="applyPredefinedTheme('material')">Material Light</button>
                    <button type="button" class="btn secondary" data-theme-btn="amber" onclick="applyPredefinedTheme('amber')">Amber Terminal</button>
                    <button type="button" class="btn secondary" data-theme-btn="neumorph" onclick="applyPredefinedTheme('neumorph')">Neumorphism 3D</button>
                    <button type="button" class="btn secondary" data-theme-btn="crimson" onclick="applyPredefinedTheme('crimson')">Crimson Red</button>
                    <button type="button" class="btn secondary" data-theme-btn="light" onclick="applyPredefinedTheme('light')">Flat Light</button>
                </div>
            </div>
            
            <label style="display: block; margin-bottom: 12px; color: var(--text-secondary); font-weight: 600;">Custom Colors</label>
            <div class="form-group" style="margin-bottom: 12px;">
                <label>Primary Accent Color</label>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="color" id="accentColorPicker" value="#3b82f6" style="width: 60px; height: 40px; padding: 2px; cursor: pointer; border-radius: var(--radius-sm); border: 1px solid var(--border-color); background: transparent;">
                    <span id="accentColorHex" style="font-family: monospace; color: var(--text-secondary); font-size: 1rem; padding: 5px 0;">#3b82f6</span>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label>Primary Text Color</label>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="color" id="textColorPicker" value="#ffffff" style="width: 60px; height: 40px; padding: 2px; cursor: pointer; border-radius: var(--radius-sm); border: 1px solid var(--border-color); background: transparent;">
                    <span id="textColorHex" style="font-family: monospace; color: var(--text-secondary); font-size: 1rem; padding: 5px 0;">#ffffff</span>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label>Secondary Text Color</label>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="color" id="textSecondaryPicker" value="#a1a1aa" style="width: 60px; height: 40px; padding: 2px; cursor: pointer; border-radius: var(--radius-sm); border: 1px solid var(--border-color); background: transparent;">
                    <span id="textSecondaryHex" style="font-family: monospace; color: var(--text-secondary); font-size: 1rem; padding: 5px 0;">#a1a1aa</span>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label>Background Color</label>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <input type="color" id="bgColorPicker" value="#050505" style="width: 60px; height: 40px; padding: 2px; cursor: pointer; border-radius: var(--radius-sm); border: 1px solid var(--border-color); background: transparent;">
                    <span id="bgColorHex" style="font-family: monospace; color: var(--text-secondary); font-size: 1rem; padding: 5px 0;">#050505</span>
                </div>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="button" class="btn secondary" onclick="resetAppearance()" style="flex: 1;"><i class="fas fa-undo"></i> Reset Default</button>
                <button type="button" class="btn secondary" onclick="closeAppearanceModal()" style="flex: 1;">Cancel</button>
                <button type="button" class="btn primary" onclick="saveAppearance()" style="flex: 1;"><i class="fas fa-save"></i> Save</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification System -->
    <div id="toast-container"></div>
    <script>
        function cssColorToHex(color, fallback) {
            if (!color) return fallback;
            color = color.trim();
            if (/^#[0-9a-fA-F]{6}$/.test(color)) return color.toLowerCase();
            if (/^#[0-9a-fA-F]{3}$/.test(color)) {
                return ('#' + color[1] + color[1] + color[2] + color[2] + color[3] + color[3]).toLowerCase();
            }
            const m = color.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/);
            if (m) {
                const toHex = n => parseInt(n, 10).toString(16).padStart(2, '0');
                return '#' + toHex(m[1]) + toHex(m[2]) + toHex(m[3]);
            }
            return fallback;
        }

        function syncAppearanceUI() {
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'dark';
            const badge = document.getElementById('activeThemeBadge');
            if (badge) badge.textContent = 'Active: ' + currentTheme;

            document.querySelectorAll('#themeButtonsGrid [data-theme-btn]').forEach(btn => {
                const isActive = btn.getAttribute('data-theme-btn') === currentTheme;
                btn.style.outline = isActive ? '2px solid var(--accent-blue)' : 'none';
                btn.style.background = isActive ? 'rgba(56, 189, 248, 0.18)' : '';
            });

            const styles = getComputedStyle(document.documentElement);
            const syncField = (pickerId, hexId, storageKey, cssVar, fallback) => {
                const picker = document.getElementById(pickerId);
                const hexLabel = document.getElementById(hexId);
                if (!picker || !hexLabel) return;
                const val = localStorage.getItem(storageKey) || cssColorToHex(styles.getPropertyValue(cssVar), fallback);
                picker.value = val;
                hexLabel.textContent = val;
            };
            syncField('accentColorPicker', 'accentColorHex', 'customAccent', '--accent-blue', '#4f46e5');
            syncField('textColorPicker', 'textColorHex', 'customTextPrimary', '--text-primary', '#09090b');
            syncField('textSecondaryPicker', 'textSecondaryHex', 'customTextSecondary', '--text-secondary', '#1e293b');
            syncField('bgColorPicker', 'bgColorHex', 'customBg', '--bg-color', '#f6f8fb');
        }

        // Theme icon & appearance modal sync on load (theme & colors already applied in <head>)
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof updateThemeIcon === 'function') updateThemeIcon();
        });

        function applyPredefinedTheme(themeName) {
            document.documentElement.setAttribute('data-theme', themeName);
            localStorage.setItem('theme', themeName);
            
            // Clear custom colors
            localStorage.removeItem('customAccent');
            localStorage.removeItem('customTextPrimary');
            localStorage.removeItem('customTextSecondary');
            localStorage.removeItem('customBg');
            
            applySavedCustomColors();
            updateThemeIcon();
            syncAppearanceUI();
            toast('Theme applied: ' + themeName);
            hideModal('appearanceModal');
        }

        function closeAppearanceModal() {
            applySavedCustomColors();
            syncAppearanceUI();
            hideModal('appearanceModal');
        }

        function toggleTheme() {
            const root = document.documentElement;
            const newTheme = (root.getAttribute('data-theme') || 'light') === 'light' ? 'dark' : 'light';
            ['customTextPrimary', 'customTextSecondary', 'customBg'].forEach(k => localStorage.removeItem(k));
            ['--text-primary', '--text-secondary', '--bg-color'].forEach(v => root.style.removeProperty(v));
            root.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon();
        }

        function toggleSidebar(forceOpen) {
            const sidebar = document.querySelector('.nav-sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (!sidebar) return;
            const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : !sidebar.classList.contains('open');
            sidebar.classList.toggle('open', shouldOpen);
            if (backdrop) backdrop.classList.toggle('open', shouldOpen);
            if (!shouldOpen) {
                document.body.style.overflow = '';
            } else if (window.innerWidth <= 900) {
                document.body.style.overflow = 'hidden';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.nav-sidebar a.nav-link').forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 900) toggleSidebar(false);
                });
            });
        });

        function updateThemeIcon() {
            const root = document.documentElement;
            const icon = document.getElementById('themeIcon');
            const lightThemes = ['light', 'material', 'neumorph'];
            if (icon) {
                if (lightThemes.includes(root.getAttribute('data-theme'))) {
                    icon.className = 'fas fa-moon';
                } else {
                    icon.className = 'fas fa-sun';
                }
            }
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            updateThemeIcon();
            syncAppearanceUI();
            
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
                    const val = e.target.value;
                    hexLabel.textContent = val;
                    // Live preview
                    if (id === 'accentColorPicker') {
                        document.documentElement.style.setProperty('--accent-blue', val);
                        let r = parseInt(val.slice(1, 3), 16), g = parseInt(val.slice(3, 5), 16), b = parseInt(val.slice(5, 7), 16);
                        if (!isNaN(r) && !isNaN(g) && !isNaN(b)) {
                            document.documentElement.style.setProperty('--accent-blue-glow', `rgba(${r}, ${g}, ${b}, 0.4)`);
                        }
                    }
                    if (id === 'textColorPicker') document.documentElement.style.setProperty('--text-primary', val);
                    if (id === 'textSecondaryPicker') document.documentElement.style.setProperty('--text-secondary', val);
                    if (id === 'bgColorPicker') document.documentElement.style.setProperty('--bg-color', val);
                });
            }
            
            setupPicker('accentColorPicker', 'accentColorHex', 'customAccent', '#4f46e5');
            setupPicker('textColorPicker', 'textColorHex', 'customTextPrimary', '#09090b');
            setupPicker('textSecondaryPicker', 'textSecondaryHex', 'customTextSecondary', '#1e293b');
            setupPicker('bgColorPicker', 'bgColorHex', 'customBg', '#f6f8fb');
        });

        function saveAppearance() {
            const accent = document.getElementById('accentColorPicker').value;
            const textPrimary = document.getElementById('textColorPicker').value;
            const textSecondary = document.getElementById('textSecondaryPicker').value;
            const bg = document.getElementById('bgColorPicker').value;
            
            localStorage.setItem('customAccent', accent);
            document.documentElement.style.setProperty('--accent-blue', accent);
            let r = parseInt(accent.slice(1, 3), 16),
                g = parseInt(accent.slice(3, 5), 16),
                b = parseInt(accent.slice(5, 7), 16);
            document.documentElement.style.setProperty('--accent-blue-glow', `rgba(${r}, ${g}, ${b}, 0.4)`);
            
            localStorage.setItem('customTextPrimary', textPrimary);
            document.documentElement.style.setProperty('--text-primary', textPrimary);
            
            localStorage.setItem('customTextSecondary', textSecondary);
            document.documentElement.style.setProperty('--text-secondary', textSecondary);
            
            localStorage.setItem('customBg', bg);
            document.documentElement.style.setProperty('--bg-color', bg);

            toast('Custom colors saved successfully!');
            hideModal('appearanceModal');
        }

        function resetAppearance() {
            localStorage.removeItem('customAccent');
            localStorage.removeItem('customTextPrimary');
            localStorage.removeItem('customTextSecondary');
            localStorage.removeItem('customBg');
            
            document.documentElement.style.removeProperty('--accent-blue');
            document.documentElement.style.removeProperty('--accent-blue-glow');
            document.documentElement.style.removeProperty('--text-primary');
            document.documentElement.style.removeProperty('--text-secondary');
            document.documentElement.style.removeProperty('--bg-color');
            
            document.getElementById('accentColorPicker').value = '#4f46e5';
            document.getElementById('accentColorHex').textContent = '#4f46e5';

            const isLight = (document.documentElement.getAttribute('data-theme') || 'light') === 'light';
            document.getElementById('textColorPicker').value = isLight ? '#09090b' : '#fafafa';
            document.getElementById('textColorHex').textContent = isLight ? '#09090b' : '#fafafa';

            document.getElementById('textSecondaryPicker').value = isLight ? '#1e293b' : '#e4e4e7';
            document.getElementById('textSecondaryHex').textContent = isLight ? '#1e293b' : '#e4e4e7';

            document.getElementById('bgColorPicker').value = isLight ? '#f6f8fb' : '#09090b';
            document.getElementById('bgColorHex').textContent = isLight ? '#f6f8fb' : '#09090b';

            toast('Colors reset to default');
        }

        function toast(msg, level = false) {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const kind = level === 'warning' ? 'warning' : (level ? 'error' : 'success');
            const icon = kind === 'warning'
                ? 'fa-exclamation-triangle'
                : (kind === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle');
            const t = document.createElement('div');
            t.className = `toast ${kind}`;
            t.innerHTML = `<i class="fas ${icon}"></i><span></span>`;
            t.querySelector('span').textContent = msg;
            container.appendChild(t);
            
            setTimeout(() => {
                t.style.animation = 'fadeOut 0.3s ease-in forwards';
                setTimeout(() => t.remove(), 300);
            }, kind === 'warning' ? 6500 : 4000);
        }

        function showModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            if (id === 'appearanceModal') syncAppearanceUI();
            if (id !== 'appearanceModal') el.setAttribute('data-spa-modal', '1');
            try { if (el.parentNode !== document.body) document.body.appendChild(el); } catch(e) {}
            try { window._ignoreModalClick = true; } catch(e) {}
            setTimeout(() => { window._ignoreModalClick = false; }, 60);
            el.style.display = 'flex';
            setTimeout(() => el.classList.add('open'), 10);
        }

        function hideModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('open');
            setTimeout(() => { el.style.display = 'none'; }, 300);
        }

        document.addEventListener('click', function(e){
            try {
                if (window._ignoreModalClick) return;
                document.querySelectorAll('.modal').forEach(m => {
                    if (m.style.display === 'flex') {
                        const content = m.querySelector('.modal-content');
                        if (content && !content.contains(e.target)) {
                            if (m.id === 'appearanceModal') closeAppearanceModal();
                            else hideModal(m.id);
                        }
                    }
                });
            } catch(err) {}
        });

        window.addEventListener('error', function(evt){
            try { toast(`JS error: ${evt.message}`, true); } catch(e) {}
        });
        window.addEventListener('unhandledrejection', function(evt){
            try { toast(`Promise rejection: ${evt.reason}`, true); } catch(e) {}
        });

        (function(){
            try {
                const origFetch = window.fetch.bind(window);
                window.fetch = async function(resource, init){
                    try {
                        const res = await origFetch(resource, init);
                        if (!res.ok) {
                            const url = res.url || 'unknown';
                            if (res.status === 404) toast(`Not found: ${url}`, true);
                            else toast(`HTTP ${res.status}`, true);
                        }
                        return res;
                    } catch(err) {
                        toast(`Network error: ${err.message}`, true);
                        throw err;
                    }
                };
            } catch(e) {}
        })();
    </script>
    <div id="cmdkModal" onclick="if (event.target === this) closeCmdk();">
        <div class="cmdk-box">
            <div class="cmdk-head">
                <i class="fas fa-search" style="color:var(--text-muted);"></i>
                <input id="cmdkInput" type="text" placeholder="Type a page name (Subscribers, SmartOLT, Invoices, HRMS, Tickets)..." autocomplete="off">
                <button type="button" onclick="closeCmdk()" style="border:none;background:none;color:var(--text-muted);cursor:pointer;font-size:0.85rem;font-weight:600;">ESC</button>
            </div>
            <div class="cmdk-list" id="cmdkResults"></div>
        </div>
    </div>
    <script>
        (function(){
            let cmdkItems = [];
            let selectedIdx = 0;

            function collectSidebarRoutes() {
                const links = Array.from(document.querySelectorAll('.nav-sidebar a.nav-link'));
                return links.map(a => {
                    const iconEl = a.querySelector('i');
                    return {
                        label: (a.textContent || '').trim(),
                        href: a.getAttribute('href') || '#',
                        icon: iconEl ? iconEl.className : 'fas fa-arrow-right',
                        el: a
                    };
                }).filter(item => item.label.length > 0);
            }

            function renderCmdk(query) {
                const box = document.getElementById('cmdkResults');
                if (!box) return;
                const q = (query || '').trim().toLowerCase();
                const filtered = q
                    ? cmdkItems.filter(it => it.label.toLowerCase().includes(q) || it.href.toLowerCase().includes(q))
                    : cmdkItems.slice(0, 14);
                selectedIdx = Math.min(selectedIdx, Math.max(0, filtered.length - 1));
                if (!filtered.length) {
                    box.innerHTML = '<div style="padding:18px;text-align:center;color:var(--text-muted);font-size:0.86rem;">No matching sections found</div>';
                    return;
                }
                box.innerHTML = filtered.map((it, idx) => `
                    <button type="button" class="cmdk-item ${idx === selectedIdx ? 'selected' : ''}" data-cmdk-idx="${idx}">
                        <span style="display:flex;align-items:center;gap:10px;">
                            <i class="${it.icon}" style="width:16px;text-align:center;color:var(--accent-blue);"></i>
                            <span>${it.label.replace(/</g, '&lt;')}</span>
                        </span>
                        <span class="cmdk-item-group">Open ↵</span>
                    </button>
                `).join('');
                box.querySelectorAll('.cmdk-item').forEach((btn, idx) => {
                    btn.addEventListener('click', () => {
                        const target = filtered[idx];
                        closeCmdk();
                        if (target && target.el) target.el.click();
                    });
                });
            }

            window.openCmdk = function() {
                cmdkItems = collectSidebarRoutes();
                selectedIdx = 0;
                const modal = document.getElementById('cmdkModal');
                const input = document.getElementById('cmdkInput');
                if (!modal || !input) return;
                modal.classList.add('open');
                input.value = '';
                renderCmdk('');
                setTimeout(() => input.focus(), 20);
            };

            window.closeCmdk = function() {
                const modal = document.getElementById('cmdkModal');
                if (modal) modal.classList.remove('open');
            };

            document.addEventListener('DOMContentLoaded', () => {
                const input = document.getElementById('cmdkInput');
                if (input) {
                    input.addEventListener('input', () => {
                        selectedIdx = 0;
                        renderCmdk(input.value);
                    });
                    input.addEventListener('keydown', (e) => {
                        const items = document.querySelectorAll('#cmdkResults .cmdk-item');
                        if (!items.length) return;
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            selectedIdx = (selectedIdx + 1) % items.length;
                            renderCmdk(input.value);
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            selectedIdx = (selectedIdx - 1 + items.length) % items.length;
                            renderCmdk(input.value);
                        } else if (e.key === 'Enter') {
                            e.preventDefault();
                            items[selectedIdx]?.click();
                        }
                    });
                }
            });

            document.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    const modal = document.getElementById('cmdkModal');
                    if (modal && modal.classList.contains('open')) closeCmdk();
                    else openCmdk();
                } else if (e.key === 'Escape') {
                    closeCmdk();
                }
            });
        })();
    </script>
    <div id="spa-page-extras">
        @yield('modals')
        @yield('scripts')
        @stack('scripts')
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            @if(session('success'))
                toast(@json(session('success')));
            @endif
            @if(session('warning'))
                toast(@json(session('warning')), 'warning');
            @endif
            @if(session('dry_run'))
                toast(@json(session('dry_run')), 'warning');
            @endif
            @if(session('error'))
                toast(@json(session('error')), true);
            @endif
            @if(isset($errors) && $errors->any())
                @foreach($errors->all() as $error)
                    toast(@json($error), true);
                @endforeach
            @endif
        });
    </script>

</body>
</html>
