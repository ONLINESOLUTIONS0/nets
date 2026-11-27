<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\NotificationSetting;

class NotificationSettingController extends Controller
{
    public function index()
    {
        $providers = ['telegram', 'whatsapp', 'sms', 'email'];
        foreach ($providers as $p) {
            NotificationSetting::firstOrCreate(
                ['provider' => $p],
                ['is_active' => false, 'config' => []]
            );
        }
        $settings = NotificationSetting::all()->keyBy('provider');
        return view('settings.notifications', compact('settings'));
    }

    public function store(Request $request)
    {
        $provider = $request->input('provider');
        
        $setting = NotificationSetting::firstOrNew(['provider' => $provider]);
        
        if ($provider === 'telegram') {
            $setting->config = [
                'bot_token' => $request->input('bot_token'),
                'chat_id' => $request->input('chat_id'),
            ];
        } elseif ($provider === 'whatsapp' || $provider === 'sms' || $provider === 'email') {
            // Placeholders for other providers
            $setting->config = $request->except(['_token', 'provider', 'is_active']);
        }

        $setting->is_active = $request->has('is_active');
        $setting->save();

        return redirect()->back()->with('success', ucfirst($provider) . ' settings saved successfully.');
    }

    public function storeRouting(Request $request)
    {
        $routing = $request->input('routing', []);
        
        // Clear all previous routing configs first
        \App\Models\Setting::where('group', 'notification_routing')->delete();

        foreach ($routing as $event => $channels) {
            foreach ($channels as $channel => $config) {
                if (isset($config['enabled']) && $config['enabled'] == '1') {
                    \App\Models\Setting::create([
                        'group' => 'notification_routing',
                        'key' => "notification_route_{$event}_{$channel}_enabled",
                        'value' => '1'
                    ]);
                }

                if (!empty($config['target'])) {
                    \App\Models\Setting::create([
                        'group' => 'notification_routing',
                        'key' => "notification_route_{$event}_{$channel}_target",
                        'value' => $config['target']
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'Event Routing Rules saved successfully.');
    }

    public function storeForgotOptions(Request $request)
    {
        $options = $request->input('forgot_options', []);
        $allKeys = ['sms', 'email', 'whatsapp', 'account_id'];

        foreach ($allKeys as $key) {
            $isEnabled = isset($options[$key]) && $options[$key] == '1' ? '1' : '0';
            \App\Models\Setting::updateOrCreate(
                ['key' => "forgot_password_{$key}"],
                ['value' => $isEnabled, 'group' => 'forgot_password']
            );
        }

        return redirect()->back()->with('success', 'Forgot Password recovery options updated successfully!');
    }

    public function test(Request $request)
    {
        $provider = $request->query('provider');
        $setting = NotificationSetting::firstOrCreate(
            ['provider' => $provider],
            ['is_active' => false, 'config' => []]
        );

        $config = $setting->config ?? [];

        if (($provider === 'whatsapp' || $provider === 'sms') && empty($config['phone_number'])) {
            return redirect()->back()->with('error', "Cannot test: {$provider} is not configured yet. Please enter a Destination Number and save your settings.");
        }

        if (($provider === 'telegram') && (empty($config['bot_token']) || empty($config['chat_id']))) {
            return redirect()->back()->with('error', "Cannot test: Telegram is not configured yet. Please enter Bot Token and Chat ID.");
        }

        if (($provider === 'email') && empty($config['to_email'])) {
            return redirect()->back()->with('error', "Cannot test: Email is not configured yet. Please enter Destination Email.");
        }

        try {
            $notificationService = app(\App\Services\NotificationService::class);
            $message = "🛠️ *Test Alert*\n\nThis is a test notification from ABS NET to verify your {$provider} configuration.";
            $notificationService->sendTest($provider, $config, $message);
            
            return redirect()->back()->with('success', "Test message sent to {$provider} successfully!");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', "Test failed for {$provider}: " . $e->getMessage());
        }
    }
}
