<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin() {
        return view('auth.login');
    }

    public function login(Request $request) {
        $credentials = $request->validate([
            'username' => ['required'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            $user = Auth::user();

            \App\Models\LoginLog::create([
                'user_id' => $user->id,
                'username' => $user->username,
                'login_time' => now(),
                'ip_address' => $request->ip(),
                'device' => substr((string)$request->userAgent(), 0, 255),
                'status' => 'success'
            ]);

            \App\Models\AuditLog::log('System', 'User Login', "User '{$user->username}' logged in successfully.");

            $role = $user->role;
            if ($role === 'subscriber') return redirect()->route('user.dashboard');
            if ($role === 'lco') return redirect()->route('lco.dashboard');
            
            return redirect()->route('dashboard');
        }

        \App\Models\LoginLog::create([
            'user_id' => null,
            'username' => $request->input('username'),
            'login_time' => now(),
            'ip_address' => $request->ip(),
            'device' => substr((string)$request->userAgent(), 0, 255),
            'status' => 'failed'
        ]);

        \App\Models\AuditLog::log('System', 'Failed Login', "Failed login attempt for username '{$request->input('username')}'.");

        return back()->withErrors(['username' => 'Invalid username or password.']);
    }

    public function logout(Request $request) {
        if (Auth::check()) {
            $username = Auth::user()->username;
            \App\Models\AuditLog::log('System', 'User Logout', "User '{$username}' logged out.");
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
