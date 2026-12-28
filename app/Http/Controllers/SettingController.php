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

    public function uiThemes()
    {
        $settings = Setting::where('group', 'ui_theme')->pluck('value', 'key')->toArray();
        return view('settings.ui_themes', compact('settings'));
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
        $effectiveMode = app(\App\Services\GenieAcsService::class)->mode();
        return view('settings.acs_server', compact('settings', 'builtinStats', 'crUsername', 'crPassword', 'informInterval', 'effectiveMode'));
    }

    public function updateAcsServer(Request $request)
    {
        $validated = $request->validate([
            'acs_mode' => ['nullable', 'in:auto,builtin,genieacs'],
            'acs_url' => ['nullable', 'required_if:acs_mode,genieacs', 'url', 'max:255'],
            'acs_username' => ['nullable', 'string', 'max:255'],
            'acs_password' => ['nullable', 'string', 'max:255'],
            'acs_cr_username' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._@\-]+$/'],
            'acs_cr_password' => ['nullable', 'string', 'min:8', 'max:64'],
            'acs_inform_interval' => ['nullable', 'integer', 'min:60', 'max:86400'],
            'acs_cwmp_username' => ['nullable', 'string', 'max:64'],
            'acs_cwmp_password' => ['nullable', 'string', 'max:64'],
        ]);

        $payload = [
            'acs_mode' => $validated['acs_mode'] ?? 'auto',
            'acs_url' => rtrim(trim((string) ($validated['acs_url'] ?? '')), '/'),
            'acs_username' => trim((string) ($validated['acs_username'] ?? '')),
            'acs_password' => (string) ($validated['acs_password'] ?? ''),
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
        \Illuminate\Support\Facades\Cache::forget('acs_genie_reachable:' . md5($payload['acs_url']));

        return redirect()->back()->with('success', 'ACS Server settings updated successfully!');
    }

    public function testAcsServer(Request $request)
    {
        if ($request->input('acs_mode') === 'builtin') {
            $s = app(\App\Services\BuiltinAcsService::class)->stats();
            $last = $s['last_inform'] ? \Carbon\Carbon::parse($s['last_inform'])->diffForHumans() : 'never';
            return response()->json([
                'success' => true,
                'message' => "Built-in ACS active at " . url('/api/cwmp') . " — {$s['devices_total']} CPE(s), {$s['informed_15m']} informed in last 15 min, {$s['tasks_pending']} task(s) queued, last Inform {$last}.",
            ]);
        }

        $validated = $request->validate([
            'acs_url' => ['required', 'url', 'max:255'],
            'acs_username' => ['nullable', 'string', 'max:255'],
            'acs_password' => ['nullable', 'string', 'max:255'],
        ]);

        $baseUrl = rtrim(trim($validated['acs_url']), '/');
        $username = trim((string) ($validated['acs_username'] ?? ''));
        $password = (string) ($validated['acs_password'] ?? '');

        $start = microtime(true);
        try {
            $client = \Illuminate\Support\Facades\Http::baseUrl($baseUrl)
                ->connectTimeout(3)
                ->timeout(6);

            if ($username !== '') {
                $client = $client->withBasicAuth($username, $password);
            }

            $response = $client->get('/devices/?projection=' . urlencode('_id,_deviceId'));
            $latencyMs = (int) round((microtime(true) - $start) * 1000);

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'status' => $response->status(),
                    'latency_ms' => $latencyMs,
                    'message' => "GenieACS responded with HTTP {$response->status()}",
                ]);
            }

            $devices = $response->json();
            $total = is_array($devices) ? count($devices) : 0;
            $ignored = ['discoveryservice', 'probe', 'poc', 'acme networks'];
            $validCpes = 0;

            if (is_array($devices)) {
                foreach ($devices as $dev) {
                    $serial = trim((string) ($dev['_deviceId']['_SerialNumber'] ?? ''));
                    $mfg = strtolower(trim((string) ($dev['_deviceId']['_Manufacturer'] ?? '')));
                    if ($serial !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $serial) && !in_array($mfg, $ignored, true)) {
                        $validCpes++;
                    }
                }
            }

            $provisionsResp = $client->get('/provisions');
            $extraProvs = [];
            if ($provisionsResp->successful() && is_array($provisionsResp->json())) {
                foreach ($provisionsResp->json() as $prov) {
                    $pid = (string) ($prov['_id'] ?? '');
                    if ($pid !== '' && !in_array($pid, ['default', 'inform', 'bootstrap'], true)) {
                        $extraProvs[] = $pid;
                    }
                }
            }

            // Also probe CWMP (:7547) on same host to verify CPE Inform endpoint
            $parsedHost = parse_url($baseUrl, PHP_URL_HOST);
            $cwmpReachable = false;
            if ($parsedHost) {
                try {
                    $cwmpRes = \Illuminate\Support\Facades\Http::connectTimeout(2)->timeout(3)->get("http://{$parsedHost}:7547/");
                    $cwmpReachable = in_array($cwmpRes->status(), [200, 204, 400, 405], true);
                } catch (\Throwable $ce) {
                    $cwmpReachable = false;
                }
            }

            $msg = "NBI connected in {$latencyMs} ms — {$validCpes} valid CPE(s) ({$total} total) | CWMP :7547 " . ($cwmpReachable ? 'UP' : 'UNREACHABLE');
            if (!empty($extraProvs)) {
                $msg .= ' | WARNING: Unknown provisions detected: ' . implode(', ', $extraProvs);
            }

            return response()->json([
                'success' => true,
                'status' => $response->status(),
                'latency_ms' => $latencyMs,
                'total_devices' => $total,
                'valid_cpes' => $validCpes,
                'cwmp_7547_up' => $cwmpReachable,
                'extra_provisions' => $extraProvs,
                'message' => $msg,
            ]);
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            return response()->json([
                'success' => false,
                'latency_ms' => $latencyMs,
                'message' => $e->getMessage(),
            ]);
        }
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
