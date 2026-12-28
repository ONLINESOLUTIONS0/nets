<?php

namespace App\Services;

use App\Models\NotificationSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Send a notification to all enabled providers.
     * Currently supports: telegram
     */
    public function send(string $message)
    {
        $settings = NotificationSetting::where('is_active', true)->get();

        foreach ($settings as $setting) {
            $this->sendTest($setting->provider, $setting->config, $message);
        }
    }
    public function sendEvent(string $eventName, string $message, array $context = [])
    {
        $routingPrefs = \App\Models\Setting::where('group', 'notification_routing')
            ->where('key', 'like', "notification_route_{$eventName}_%")
            ->pluck('value', 'key')->toArray();

        // If no routing configured for this event at all, fallback to global send
        if (empty($routingPrefs)) {
            $this->send($message);
            return;
        }

        $settings = NotificationSetting::where('is_active', true)->get()->keyBy('provider');
        $providers = ['telegram', 'whatsapp', 'sms', 'email'];
        
        foreach ($providers as $provider) {
            if (!isset($settings[$provider])) continue;
            
            $globalConfig = $settings[$provider]->config;
            
            $routeEnabledKey = "notification_route_{$eventName}_{$provider}_enabled";
            $isEnabled = isset($routingPrefs[$routeEnabledKey]) ? $routingPrefs[$routeEnabledKey] == '1' : false;
            
            if (!$isEnabled) continue;
            
            $targetOverrideKey = "notification_route_{$eventName}_{$provider}_target";
            $target = $routingPrefs[$targetOverrideKey] ?? null;
            
            if (!empty($target)) {
                if ($provider === 'telegram') $globalConfig['chat_id'] = $target;
                if ($provider === 'email') $globalConfig['to_email'] = $target;
                if ($provider === 'whatsapp' || $provider === 'sms') $globalConfig['phone_number'] = $target;
            }
            
            try {
                $this->sendTest($provider, $globalConfig, $message);
            } catch (\Exception $e) {
                Log::error("Failed to send {$eventName} notification via {$provider}: " . $e->getMessage());
            }
        }
    }

    public function sendTest(string $provider, array $config, string $message)
    {
        if ($provider === 'telegram') {
            $this->sendTelegram($config, $message);
        } elseif ($provider === 'email') {
            $this->sendEmail($config, $message);
        } elseif ($provider === 'whatsapp' || $provider === 'sms') {
            $this->sendSmsOrWhatsapp($provider, $config, $message);
        }
    }

    protected function sendSmsOrWhatsapp(string $provider, array $config, string $message)
    {
        $phone = $config['phone_number'] ?? null;
        $apiUrl = $config['api_url'] ?? $config['gateway_url'] ?? null;
        $token = $config['api_token'] ?? $config['api_key'] ?? null;

        if (!$phone) {
            Log::warning("{$provider} notification skipped: Missing target phone number.");
            throw new \Exception("Missing target phone number for {$provider}. Please enter a destination phone number in settings.");
        }

        if (!empty($apiUrl)) {
            $url = str_replace(
                ['{phone}', '{message}', '{token}', '{key}'],
                [urlencode($phone), urlencode($message), urlencode($token ?? ''), urlencode($token ?? '')],
                $apiUrl
            );
            $response = Http::get($url);
            if (!$response->successful()) {
                Log::error("{$provider} Gateway request failed", ['url' => $url, 'body' => $response->body()]);
                throw new \Exception("{$provider} Gateway request failed (HTTP {$response->status()}): " . $response->body());
            }
        } else {
            Log::info("Simulated {$provider} message sent to {$phone}: {$message}");
        }
    }

    protected function applyEmailSmtpConfig(array $config): void
    {
        if (!empty($config['smtp_host'])) {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => trim($config['smtp_host']),
                'mail.mailers.smtp.port' => (int) ($config['smtp_port'] ?? 587),
                'mail.mailers.smtp.encryption' => !empty($config['smtp_encryption']) ? trim($config['smtp_encryption']) : 'tls',
                'mail.mailers.smtp.username' => trim($config['smtp_username'] ?? ''),
                'mail.mailers.smtp.password' => trim($config['smtp_password'] ?? ''),
                'mail.from.address' => !empty($config['from_address']) ? trim($config['from_address']) : ($config['smtp_username'] ?? 'noreply@absnet.in'),
                'mail.from.name' => config('app.name', 'ABS NET'),
            ]);

            app()->forgetInstance('mail.manager');
            app()->forgetInstance('mailer');
        }
    }

    protected function sendEmail($config, $message)
    {
        $toEmail = $config['to_email'] ?? null;
        if (!$toEmail) {
            Log::warning('Email notification skipped: Missing destination email.');
            return;
        }

        $this->applyEmailSmtpConfig((array) $config);
        \Illuminate\Support\Facades\Mail::to($toEmail)->send(new \App\Mail\DeviceStatusAlert($message));
    }

    public function sendPasswordResetOtp(array $config, string $otpCode, string $subscriberName = 'Valued Customer')
    {
        $toEmail = $config['to_email'] ?? null;
        if (!$toEmail) {
            Log::warning('Password reset email skipped: Missing destination email.');
            return;
        }

        $this->applyEmailSmtpConfig($config);
        \Illuminate\Support\Facades\Mail::to($toEmail)->send(new \App\Mail\PasswordResetOtpMail($otpCode, $subscriberName));
    }

    public function sendBookingEmailOtp(string $toEmail, string $otpCode, string $applicantName = 'Customer', string $companyName = 'ABSNET Broadband'): void
    {
        $notifSetting = NotificationSetting::where('provider', 'email')->first();
        $config = ($notifSetting && is_array($notifSetting->config)) ? $notifSetting->config : [];
        if ($notifSetting && !$notifSetting->is_active) {
            $config = [];
        }
        $this->applyEmailSmtpConfig($config);
        \Illuminate\Support\Facades\Mail::to($toEmail)->send(new \App\Mail\BookingOtpMail($otpCode, $applicantName, $companyName));
    }

    public function sendBookingConfirmation(\App\Models\ConnectionLead $lead, string $trackUrl, string $companyName = 'ABSNET Broadband'): void
    {
        if (empty($lead->email)) {
            return;
        }
        $notifSetting = NotificationSetting::where('provider', 'email')->first();
        $config = ($notifSetting && is_array($notifSetting->config)) ? $notifSetting->config : [];
        if ($notifSetting && !$notifSetting->is_active) {
            $config = [];
        }
        $this->applyEmailSmtpConfig($config);
        \Illuminate\Support\Facades\Mail::to($lead->email)->send(new \App\Mail\BookingConfirmationMail($lead, $trackUrl, $companyName));
    }

    protected function sendTelegram($config, $message)
    {
        $token = $config['bot_token'] ?? null;
        $chatId = $config['chat_id'] ?? null;

        if (!$token || !$chatId) {
            Log::warning('Telegram notification skipped: Missing token or chat ID.');
            return;
        }

        $response = Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'Markdown',
        ]);

        if (!$response->successful()) {
            Log::error('Telegram notification failed', ['response' => $response->body()]);
            throw new \Exception('Telegram API error: ' . $response->body());
        }
    }
}
