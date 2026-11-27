<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalAuthController extends Controller
{
    public function showLoginForm()
    {
        $activeProviders = \App\Models\NotificationSetting::where('is_active', true)->pluck('provider')->toArray();
        $forgotSettings = \App\Models\Setting::where('group', 'forgot_password')->pluck('value', 'key')->toArray();

        $enabledForgotOptions = [
            'sms' => (isset($forgotSettings['forgot_password_sms']) ? $forgotSettings['forgot_password_sms'] == '1' : true) || in_array('sms', $activeProviders),
            'email' => (isset($forgotSettings['forgot_password_email']) ? $forgotSettings['forgot_password_email'] == '1' : true) || in_array('email', $activeProviders),
            'whatsapp' => (isset($forgotSettings['forgot_password_whatsapp']) ? $forgotSettings['forgot_password_whatsapp'] == '1' : true) || in_array('whatsapp', $activeProviders),
            'account_id' => (isset($forgotSettings['forgot_password_account_id']) ? $forgotSettings['forgot_password_account_id'] == '1' : true),
        ];

        return response()->view('portal.auth.login', compact('enabledForgotOptions'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string'
        ]);

        $inputUsername = trim($request->username);
        $password = trim($request->password);
        
        $cleanDigits = preg_replace('/[^0-9]/', '', $inputUsername);
        $phone10 = (strlen($cleanDigits) >= 10) ? substr($cleanDigits, -10) : $cleanDigits;

        // Find subscriber by username, email, phone, pppoe_username, or 10-digit phone match
        $subscriber = Subscriber::where('username', $inputUsername)
                        ->orWhere('email', $inputUsername)
                        ->orWhere('phone', $inputUsername)
                        ->orWhere('pppoe_username', $inputUsername)
                        ->when(!empty($phone10), function($query) use ($phone10) {
                            $query->orWhere('phone', 'like', "%{$phone10}%")
                                  ->orWhere('username', 'like', "%{$phone10}%");
                        })
                        ->first();

        if (!$subscriber) {
            return back()->withErrors(['username' => 'We could not find an account with that username, phone number, or email.']);
        }

        // Custom password check: 
        // 1. Try Laravel Hash::check (in case they are bcrypt hashed)
        // 2. Try plain text match
        // 3. Try pppoe_password
        // 4. Try phone number matching if password was set to phone number
        $passwordMatches = false;
        
        try {
            if (\Illuminate\Support\Facades\Hash::check($password, $subscriber->password)) {
                $passwordMatches = true;
            }
        } catch (\RuntimeException $e) {}

        if (!$passwordMatches && $subscriber->password === $password) {
            $passwordMatches = true;
        } elseif (!$passwordMatches && !empty($subscriber->pppoe_password) && $subscriber->pppoe_password === $password) {
            $passwordMatches = true;
        } elseif (!$passwordMatches && !empty($subscriber->phone)) {
            $subPhoneClean = preg_replace('/[^0-9]/', '', $subscriber->phone);
            if (!empty($subPhoneClean) && ($password === $subPhoneClean || $password === substr($subPhoneClean, -10))) {
                $passwordMatches = true;
            }
        }

        if ($passwordMatches) {
            Auth::guard('subscriber')->login($subscriber, $request->has('remember'));

            // Bust browser cache to prevent cached 302 redirects from breaking login
            $url = session()->pull('url.intended', '/portal/dashboard');
            
            // Security/UX check: if they had an admin URL in their session intended (like /acs-devices)
            // we do NOT want to redirect them there, otherwise they get bounced to admin login.
            if (!str_contains($url, '/portal')) {
                $url = '/portal/dashboard';
            }
            
            $separator = parse_url($url, PHP_URL_QUERY) ? '&' : '?';
            return redirect($url . $separator . 'cb=' . time());
        }

        return back()->withErrors(['password' => 'The provided password does not match our records.']);
    }

    public function logout(Request $request)
    {
        Auth::guard('subscriber')->logout();
        
        // Only invalidate the subscriber session, keep web intact if dual logged in
        // Instead of invalidating the entire session, we just rely on guard logout
        // which removes the subscriber ID from the session, keeping admin intact.

        return redirect('/portal/login');
    }

    public function sendForgotOtp(Request $request)
    {
        $option = $request->input('option', 'phone_sms');
        $inputValue = trim($request->input('input_value', ''));
        $phoneValue = trim($request->input('phone_value', ''));

        if (empty($inputValue)) {
            return response()->json(['success' => false, 'message' => 'Please enter your account details.']);
        }

        $cleanDigits = preg_replace('/[^0-9]/', '', $inputValue);
        $phone10 = (strlen($cleanDigits) >= 10) ? substr($cleanDigits, -10) : $cleanDigits;

        $subscriber = Subscriber::where('username', $inputValue)
            ->orWhere('email', $inputValue)
            ->orWhere('phone', $inputValue)
            ->orWhere('pppoe_username', $inputValue)
            ->when(!empty($phone10), function($query) use ($phone10) {
                $query->orWhere('phone', 'like', "%{$phone10}%");
            })
            ->first();

        if (!$subscriber) {
            return response()->json(['success' => false, 'message' => 'No subscriber account found matching those details.']);
        }

        // Option D: Account Verification (Username + Phone match)
        if ($option === 'account_id') {
            $inputPhoneDigits = preg_replace('/[^0-9]/', '', $phoneValue);
            $subPhoneDigits = preg_replace('/[^0-9]/', '', $subscriber->phone ?? '');
            
            $phoneMatches = (!empty($inputPhoneDigits) && !empty($subPhoneDigits) && 
                (substr($inputPhoneDigits, -10) === substr($subPhoneDigits, -10)));

            if (!$phoneMatches && $subscriber->phone !== $phoneValue) {
                return response()->json(['success' => false, 'message' => 'Account phone number verification failed. Please check your phone number.']);
            }

            session([
                'forgot_subscriber_id' => $subscriber->id,
                'forgot_verified' => true
            ]);

            return response()->json([
                'success' => true,
                'verified' => true,
                'message' => 'Identity verified successfully! Please enter your new password.'
            ]);
        }

        // Generate 6-digit OTP for SMS, Email, or WhatsApp
        $otp = (string) mt_rand(100000, 999999);
        session([
            'forgot_subscriber_id' => $subscriber->id,
            'forgot_otp' => $otp,
            'forgot_otp_expires' => time() + 600, // 10 minutes
            'forgot_option' => $option,
            'forgot_verified' => false
        ]);

        $masked = 'account';
        if ($option === 'email' && !empty($subscriber->email)) {
            $parts = explode('@', $subscriber->email);
            $masked = substr($parts[0], 0, 2) . '***@' . ($parts[1] ?? 'email.com');
        } else {
            $phoneClean = preg_replace('/[^0-9]/', '', $subscriber->phone ?? $inputValue);
            $masked = '******' . substr($phoneClean, -4);
        }

        $provider = ($option === 'phone_sms') ? 'sms' : $option;
        $methodLabel = match($provider) {
            'email' => 'Email',
            'whatsapp' => 'WhatsApp',
            default => 'SMS'
        };

        // Trigger Real Notification Service Dispatch
        try {
            $notifSetting = \App\Models\NotificationSetting::where('provider', $provider)->first();
            $config = $notifSetting && is_array($notifSetting->config) ? $notifSetting->config : [];

            if ($provider === 'email' && !empty($subscriber->email)) {
                $config['to_email'] = $subscriber->email;
            } elseif (($provider === 'sms' || $provider === 'whatsapp') && !empty($subscriber->phone)) {
                $config['phone_number'] = $subscriber->phone;
            }

            $notificationService = app(\App\Services\NotificationService::class);
            
            if ($provider === 'email') {
                $subName = $subscriber->full_name ?? $subscriber->username ?? 'Valued Customer';
                $notificationService->sendPasswordResetOtp($config, $otp, $subName);
            } else {
                $otpMessage = "Your password reset verification code is: {$otp}. Valid for 10 minutes. Do not share this code.";
                $notificationService->sendTest($provider, $config, $otpMessage);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Real OTP dispatch warning for {$provider}: " . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'step' => 'otp',
            'masked' => $masked,
            'message' => "OTP code has been sent via {$methodLabel} to {$masked}. Please check your inbox and enter the 6-digit verification code below."
        ]);
    }

    public function verifyForgotOtp(Request $request)
    {
        $enteredOtp = trim($request->input('otp_code', ''));
        $storedOtp = session('forgot_otp');
        $expiresAt = session('forgot_otp_expires', 0);

        if (empty($enteredOtp)) {
            return response()->json(['success' => false, 'message' => 'Please enter the 6-digit OTP code.']);
        }

        if (empty($storedOtp) || time() > $expiresAt) {
            return response()->json(['success' => false, 'message' => 'OTP has expired or is invalid. Please request a new OTP.']);
        }

        if ($enteredOtp !== $storedOtp) {
            return response()->json(['success' => false, 'message' => 'Incorrect OTP code entered. Please check and try again.']);
        }

        session(['forgot_verified' => true]);

        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully! You may now set your new password.'
        ]);
    }

    public function resetPassword(Request $request)
    {
        $subscriberId = session('forgot_subscriber_id');
        $isVerified = session('forgot_verified', false);

        if (!$subscriberId || !$isVerified) {
            return response()->json(['success' => false, 'message' => 'Unauthorized password reset attempt. Please verify identity first.']);
        }

        $password = $request->input('password', '');
        $passwordConfirm = $request->input('password_confirmation', '');

        if (empty($password) || strlen($password) < 4) {
            return response()->json(['success' => false, 'message' => 'Password must be at least 4 characters long.']);
        }

        if ($password !== $passwordConfirm) {
            return response()->json(['success' => false, 'message' => 'Passwords do not match. Please re-enter.']);
        }

        $subscriber = Subscriber::find($subscriberId);
        if (!$subscriber) {
            return response()->json(['success' => false, 'message' => 'Subscriber account not found.']);
        }

        $subscriber->password = $password;
        $subscriber->pppoe_password = $password;
        $subscriber->save();

        // Clear session keys
        session()->forget(['forgot_subscriber_id', 'forgot_otp', 'forgot_otp_expires', 'forgot_option', 'forgot_verified']);

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully! You can now log into your portal.'
        ]);
    }
}
