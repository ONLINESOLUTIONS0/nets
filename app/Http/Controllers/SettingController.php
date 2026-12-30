<?php

namespace App\Http\Controllers;

use App\Models\Setting;

use Illuminate\Http\Request;

class SettingController extends Controller{

    public function index()
    {
        $items = Setting::orderBy('id', 'desc')->paginate(50);
        return view('settings.index', compact('items'));
    }

    public function uiThemes(Request $request)
    {
        $settings = Setting::where('group', 'ui_theme')->pluck('value', 'key')->toArray();
        $customerTheme = \App\Services\MobileAppThemeService::getTheme('customer');
        $engineerTheme = \App\Services\MobileAppThemeService::getTheme('engineer');
        $appThemePresets = \App\Services\MobileAppThemeService::presets();
        $advertisements = \App\Models\Advertisement::orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        $activeTab = strtolower(trim((string) $request->query('tab', 'apps')));
        if (!in_array($activeTab, ['apps', 'ads', 'portal'], true)) {
            $activeTab = 'apps';
        }
        $activeSubApp = strtolower(trim((string) $request->query('app', 'customer')));
        if (!in_array($activeSubApp, ['customer', 'engineer'], true)) {
            $activeSubApp = 'customer';
        }

        return view('settings.ui_themes', compact(
            'settings',
            'customerTheme',
            'engineerTheme',
            'appThemePresets',
            'advertisements',
            'activeTab',
            'activeSubApp'
        ));
    }

    public function updateMobileAppThemes(Request $request)
    {
        $hexRule = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $validated = $request->validate([
            'target_app' => ['required', 'string', \Illuminate\Validation\Rule::in(['customer', 'engineer', 'both'])],
            'action' => ['nullable', 'string', \Illuminate\Validation\Rule::in(['save', 'reset'])],
            'active_sub_app' => ['nullable', 'string', \Illuminate\Validation\Rule::in(['customer', 'engineer'])],
            'preset' => ['nullable', 'string', 'max:40'],
            'default_mode' => ['nullable', 'string', \Illuminate\Validation\Rule::in(['user_choice', 'light', 'dark'])],
            'primary_color' => $hexRule,
            'secondary_color' => $hexRule,
            'accent_deep_color' => $hexRule,
            'teal_color' => $hexRule,
            'hero_start' => $hexRule,
            'hero_mid' => $hexRule,
            'hero_end' => $hexRule,
            'light_bg' => $hexRule,
            'dark_bg' => $hexRule,
        ]);

        $targets = $validated['target_app'] === 'both'
            ? ['customer', 'engineer']
            : [$validated['target_app']];
        $subApp = $validated['active_sub_app'] ?? ($targets[0] ?? 'customer');

        if (($validated['action'] ?? 'save') === 'reset') {
            foreach ($targets as $app) {
                \App\Services\MobileAppThemeService::resetTheme($app);
            }
            $label = count($targets) === 2 ? 'Customer & Engineer Apps' : ucfirst($subApp) . ' App';
            return redirect()
                ->route('settings.ui-themes', ['tab' => 'apps', 'app' => $subApp])
                ->with('success', "{$label} theme reset to default palette and published live!");
        }

        foreach ($targets as $app) {
            \App\Services\MobileAppThemeService::saveTheme($app, $validated);
        }

        $label = count($targets) === 2 ? 'Customer & Engineer Apps' : ucfirst($subApp) . ' App';
        return redirect()
            ->route('settings.ui-themes', ['tab' => 'apps', 'app' => $subApp])
            ->with('success', "{$label} color theme saved & pushed live to mobile apps!");
    }

    public function updateUiThemes(Request $request)
    {
        $allowedThemes = [
            'dark', 'glass', 'cyberpunk', 'ocean', 'dracula', 'nord', 'sunset',
            'hacker', 'midnight', 'gruvbox', 'monokai', 'solarized', 'forest',
            'lavender', 'contrast', 'miami', 'tokyo', 'material', 'amber',
            'neumorph', 'crimson', 'light',
        ];

        $validated = $request->validate([
            'default_theme' => ['required', 'string', \Illuminate\Validation\Rule::in($allowedThemes)],
            'custom_accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_text_primary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_text_secondary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'custom_bg' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $payload = [
            'default_theme' => $validated['default_theme'],
            'custom_accent' => $validated['custom_accent'] ?? '',
            'custom_text_primary' => $validated['custom_text_primary'] ?? '',
            'custom_text_secondary' => $validated['custom_text_secondary'] ?? '',
            'custom_bg' => $validated['custom_bg'] ?? '',
        ];

        foreach ($payload as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'ui_theme']
            );
        }

        \Illuminate\Support\Facades\Cache::forget('ui_theme_defaults');

        return redirect()->back()->with('success', 'Default UI theme settings saved for all users!');
    }

    public function companyProfile()
    {
        $settings = Setting::where('group', 'company_profile')->pluck('value', 'key')->toArray();
        return view('settings.company_profile', compact('settings'));
    }

    public function updateCompanyProfile(Request $request)
    {
        $data = $request->except(['_token', 'logo', 'login_background', 'logout_background']);
        
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'company_profile']
            );
        }

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time() . '_logo_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/company'), $filename);
            
            Setting::updateOrCreate(
                ['key' => 'company_logo'],
                ['value' => 'uploads/company/' . $filename, 'group' => 'company_profile']
            );
        }

        if ($request->hasFile('login_background')) {
            $file = $request->file('login_background');
            $filename = time() . '_login_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/company'), $filename);
            
            Setting::updateOrCreate(
                ['key' => 'login_background'],
                ['value' => 'uploads/company/' . $filename, 'group' => 'company_profile']
            );
        }

        if ($request->hasFile('logout_background')) {
            $file = $request->file('logout_background');
            $filename = time() . '_logout_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/company'), $filename);
            
            Setting::updateOrCreate(
                ['key' => 'logout_background'],
                ['value' => 'uploads/company/' . $filename, 'group' => 'company_profile']
            );
        }

        return redirect()->back()->with('success', 'Company profile updated successfully!');
    }

    public function paymentGateways()
    {
        $settings = Setting::where('group', 'payment_gateways')->pluck('value', 'key')->toArray();
        return view('settings.payment_gateways', compact('settings'));
    }

    public function updatePaymentGateways(Request $request)
    {
        $data = $request->except(['_token']);
        
        foreach ($data as $key => $value) {
            $cleanVal = is_string($value) ? trim($value) : ($value ?? '');
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $cleanVal, 'group' => 'payment_gateways']
            );
        }

        return redirect()->back()->with('success', 'Payment Gateway settings updated successfully!');
    }
    public function acsServer()
    {
        $settings = Setting::where('group', 'acs_server')->pluck('value', 'key')->toArray();
        $builtinAcs = app(\App\Services\BuiltinAcsService::class);
        $builtinStats = $builtinAcs->stats();
        $crUsername = $builtinAcs->crUsername();
        $crPassword = $builtinAcs->crPassword();
        $informInterval = $builtinAcs->informInterval();
        return view('settings.acs_server', compact('settings', 'builtinStats', 'crUsername', 'crPassword', 'informInterval'));
    }

    public function updateAcsServer(Request $request)
    {
        $validated = $request->validate([
            'acs_cr_username' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._@\-]+$/'],
            'acs_cr_password' => ['nullable', 'string', 'min:8', 'max:64'],
            'acs_cr_proxy' => ['nullable', 'string', 'max:255', 'regex:/^(socks4a?|socks5h?|https?):\/\/[A-Za-z0-9.\-:]+(:\d+)?$/i'],
            'acs_inform_interval' => ['nullable', 'integer', 'min:60', 'max:86400'],
            'acs_cwmp_username' => ['nullable', 'string', 'max:64'],
            'acs_cwmp_password' => ['nullable', 'string', 'max:64'],
        ]);

        $payload = [
            'acs_mode' => 'builtin',
            'acs_url' => '',
            'acs_username' => '',
            'acs_password' => '',
            'acs_cr_proxy' => trim((string) ($validated['acs_cr_proxy'] ?? '')),
            'acs_inform_interval' => (string) ($validated['acs_inform_interval'] ?? \App\Services\BuiltinAcsService::DEFAULT_INFORM_INTERVAL),
            'acs_cwmp_username' => trim((string) ($validated['acs_cwmp_username'] ?? '')),
            'acs_cwmp_password' => (string) ($validated['acs_cwmp_password'] ?? ''),
        ];
        if (!empty($validated['acs_cr_username'])) {
            $payload['acs_cr_username'] = trim($validated['acs_cr_username']);
        }
        if (!empty($validated['acs_cr_password'])) {
            $payload['acs_cr_password'] = $validated['acs_cr_password'];
        }

        foreach ($payload as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'acs_server']
            );
        }

        return redirect()->back()->with('success', 'Built-in TR-069 ACS settings updated successfully!');
    }

    public function testAcsServer(Request $request)
    {
        $s = app(\App\Services\BuiltinAcsService::class)->stats();
        $last = $s['last_inform'] ? \Carbon\Carbon::parse($s['last_inform'])->diffForHumans() : 'never';

        return response()->json([
            'success' => true,
            'message' => "Built-in TR-069 ACS active at " . url('/api/cwmp') . " — {$s['devices_total']} CPE(s), {$s['informed_15m']} informed in last 15 min, {$s['tasks_pending']} task(s) queued, last Inform {$last}.",
        ]);
    }

    public function cronJobs()
    {
        $settings = Setting::where('group', 'cron_jobs')->pluck('value', 'key')->toArray();

        if (empty($settings['web_cron_token'])) {
            $token = bin2hex(random_bytes(16));
            Setting::updateOrCreate(
                ['key' => 'web_cron_token'],
                ['value' => $token, 'group' => 'cron_jobs']
            );
            $settings['web_cron_token'] = $token;
        }

        return view('settings.cron_jobs', compact('settings'));
    }

    public function updateCronJobs(Request $request)
    {
        $data = $request->except(['_token']);
        
        // Define all valid jobs so we can detect unchecked toggles
        $expectedJobs = [
            'devices:check-status',
            'olts:poll',
            'olts:process-removals',
            'subscribers:expire',
            'subscribers:expiry-reminders',
            'mikrotik:poll-sessions',
            'infrastructure:backup-daily',
            'billing:check-overdue',
            'billing:generate-monthly'
        ];
        
        foreach ($expectedJobs as $job) {
            $key = str_replace(':', '_', $job) . '_enabled';
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $request->has($key) ? '1' : '0', 'group' => 'cron_jobs']
            );
        }

        foreach ($data as $key => $value) {
            if (str_ends_with($key, '_frequency')) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'group' => 'cron_jobs']
                );
            }
        }

        return redirect()->back()->with('success', 'Cron Jobs settings updated successfully!');
    }

    public function runCronJob(Request $request)
    {
        $job = $request->input('job');
        try {
            if ($job === 'all') {
                $jobs = ['devices:check-status', 'olts:poll', 'olts:process-removals', 'subscribers:expire', 'subscribers:expiry-reminders', 'mikrotik:poll-sessions', 'infrastructure:backup-daily', 'billing:check-overdue', 'billing:generate-monthly'];
                $out = [];
                foreach ($jobs as $j) {
                    \Illuminate\Support\Facades\Artisan::call($j);
                    $out[] = "=== {$j} ===\n" . \Illuminate\Support\Facades\Artisan::output();
                    Setting::updateOrCreate(
                        ['key' => str_replace(':', '_', $j) . '_last_run'],
                        ['value' => now()->toDateTimeString(), 'group' => 'cron_jobs']
                    );
                }
                \App\Models\AuditLog::log('System', 'Run All Cron Jobs', 'Executed all system cron jobs manually.');
                return redirect()->back()->with('success', implode("\n", $out));
            }

            \Illuminate\Support\Facades\Artisan::call($job);
            $output = \Illuminate\Support\Facades\Artisan::output();

            $keySafe = str_replace(':', '_', $job);
            Setting::updateOrCreate(
                ['key' => $keySafe . '_last_run'],
                ['value' => now()->toDateTimeString(), 'group' => 'cron_jobs']
            );

            \App\Models\AuditLog::log('System', 'Run Cron Job', "Executed cron job '{$job}' manually.");

            return redirect()->back()->with('success', "Job {$job} executed successfully!\n" . $output);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', "Failed to execute job {$job}: " . $e->getMessage());
        }
    }

    public function termsConditions()
    {
        $settings = Setting::where('group', 'invoice_settings')->pluck('value', 'key')->toArray();
        return view('settings.terms', compact('settings'));
    }

    public function updateTermsConditions(Request $request)
    {
        $request->validate([
            'terms_and_conditions' => 'required|string',
        ]);

        Setting::updateOrCreate(
            ['key' => 'terms_and_conditions'],
            ['value' => $request->terms_and_conditions, 'group' => 'invoice_settings']
        );

        return redirect()->back()->with('success', 'Terms & Conditions updated successfully!');
    }
}
