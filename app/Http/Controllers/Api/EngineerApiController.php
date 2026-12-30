<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcsDevice;
use App\Models\AuditLog;
use App\Models\ConnectionLead;
use App\Models\Device;
use App\Models\EmployeeLocation;
use App\Models\HrAttendance;
use App\Models\HrLeave;
use App\Models\HrPayroll;
use App\Models\Invoice;
use App\Models\MikrotikRouter;
use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Models\OltOdb;
use App\Models\OntRecovery;
use App\Models\OltTcontProfile;
use App\Models\OltVlanProfile;
use App\Models\OltZone;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Recharge;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\SubscriberDataUsage;
use App\Models\SubscriberKyc;
use App\Models\Ticket;
use App\Models\User;
use App\Models\NotificationSetting;
use App\Services\GenieAcsService;
use App\Services\MikrotikService;
use App\Services\NotificationService;
use App\Services\OltService;
use App\Services\OltSettings;
use App\Support\InputValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Unified Mobile Field Engineer & Worker REST API (Airtel Work / HomeApp style).
 *
 * Authentication: Web session OR Bearer token from POST /api/engineer/login.
 */
class EngineerApiController extends Controller
{
    public function __construct(
        protected OltService $oltService,
        protected MikrotikService $mikrotikService
    ) {}

    // -------------------------------------------------------------------------
    // Auth & Area Scoping Helpers
    // -------------------------------------------------------------------------

    private function authenticate(Request $request): ?User
    {
        $user = Auth::user();
        if (!$user) {
            $token = $request->bearerToken() ?: $request->header('X-Engineer-Token');
            if ($token) {
                $user = User::where('api_token', hash('sha256', $token))->first();
            }
        }
        if (!$user) {
            return null;
        }
        if (isset($user->is_active) && !$user->is_active) {
            return null;
        }
        $allowed = $user->is_admin
            || $user->hasPermission('manage_devices')
            || $user->hasPermission('view_subscribers')
            || $user->hasPermission('support_tickets')
            || $user->hasPermission('manage_customer_kyc')
            || $user->hasPermission('renew_subscribers')
            || in_array(strtolower((string) $user->role), ['field engineer', 'collection agent', 'installer'], true);

        return $allowed ? $user : null;
    }

    private function unauthorized(string $msg = 'Unauthenticated or account inactive for Field Engineer App.'): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $msg], 401);
    }

    private function allowedZoneIds(User $user): array
    {
        if ($user->is_admin) {
            return OltZone::orderBy('id')->pluck('id')->map(fn ($v) => (int) $v)->all();
        }
        return $user->effectiveZoneIds();
    }

    private function allowedOltIds(User $user, ?int $zoneFilter = null, bool $includeAllAssigned = false): array
    {
        if ($user->is_admin) {
            return Olt::when($zoneFilter && !$includeAllAssigned, fn ($q) => $q->where('zone_id', $zoneFilter))
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all();
        }

        $allAssignedIds = $user->effectiveOltIds();
        if (empty($allAssignedIds)) {
            return [];
        }
        if (!$zoneFilter || $includeAllAssigned) {
            return $allAssignedIds;
        }

        $zoneObj = OltZone::find($zoneFilter);
        $district = trim((string) ($zoneObj?->district ?: $zoneObj?->city ?: ''));
        $matchingZoneIds = [$zoneFilter];
        if ($district !== '') {
            $sameDistrict = OltZone::where('district', $district)
                ->orWhere('city', $district)
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all();
            $matchingZoneIds = array_values(array_unique(array_merge($matchingZoneIds, $sameDistrict)));
        }

        return Olt::whereIn('id', $allAssignedIds)
            ->where(function ($q) use ($matchingZoneIds, $user) {
                $q->whereIn('zone_id', $matchingZoneIds)
                    ->orWhereIn('id', $user->olts()->pluck('olts.id')->all());
            })
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function resolveZoneScope(User $user, ?int $requestedZoneId = null): array
    {
        $allowed = $this->allowedZoneIds($user);
        if ($requestedZoneId && in_array($requestedZoneId, $allowed, true)) {
            return [$requestedZoneId];
        }
        return $allowed;
    }

    private function userPermissions(User $user): array
    {
        if ($user->is_admin) {
            return ['all'];
        }
        $role = Role::where('role_name', $user->role)->first();
        return is_array($role?->permissions) ? $role->permissions : [];
    }

    private function serializeUser(User $user): array
    {
        $user->loadMissing(['zones', 'olts.zone']);
        $allowedZoneIds = $this->allowedZoneIds($user);
        $zoneModels = $user->is_admin && $user->zones->isEmpty()
            ? OltZone::orderBy('district')->orderBy('name')->get()
            : OltZone::whereIn('id', $allowedZoneIds)->orderBy('district')->orderBy('name')->get();

        $pivotZones = $user->zones->keyBy('id');
        $zones = $zoneModels->map(fn ($z) => [
            'id' => (int) $z->id,
            'name' => $z->name,
            'code' => $z->code,
            'city' => $z->city,
            'district' => $z->district ?: $z->city,
            'default_vlan' => $z->default_vlan ? (int) $z->default_vlan : null,
            'is_primary' => (bool) ($pivotZones->get($z->id)?->pivot?->is_primary ?? false),
        ])->values()->all();

        $assignedOlts = Olt::with('zone')
            ->whereIn('id', $this->allowedOltIds($user, null, true))
            ->orderBy('name')
            ->get()
            ->map(fn ($o) => [
                'id' => (int) $o->id,
                'name' => $o->name,
                'zone_id' => $o->zone_id ? (int) $o->zone_id : null,
                'zone_name' => $o->zone?->name,
                'district' => $o->zone?->district ?: $o->zone?->city,
            ])->values()->all();

        return [
            'id' => (int) $user->id,
            'username' => $user->username,
            'full_name' => $user->full_name ?: $user->username,
            'phone' => $user->phone,
            'email' => $user->email,
            'profile_photo' => $user->profile_photo,
            'profile_photo_url' => $user->profile_photo_url,
            'employee_code' => $user->employee_code,
            'role' => $user->role,
            'designation' => $user->designation,
            'department' => $user->department,
            'employment_type' => $user->employment_type ?: 'full_time',
            'shift_start' => $user->shift_start ?: '09:30',
            'shift_end' => $user->shift_end ?: '18:30',
            'casual_leave_quota' => (int) ($user->casual_leave_quota ?? 12),
            'sick_leave_quota' => (int) ($user->sick_leave_quota ?? 8),
            'duty_status' => $user->duty_status ?: 'off_duty',
            'last_latitude' => $user->last_latitude !== null ? (float) $user->last_latitude : null,
            'last_longitude' => $user->last_longitude !== null ? (float) $user->last_longitude : null,
            'last_gps_accuracy_m' => $user->last_gps_accuracy_m !== null ? (float) $user->last_gps_accuracy_m : null,
            'last_location_at' => $user->last_location_at?->toIso8601String(),
            'is_admin' => (bool) $user->is_admin,
            'is_active' => (bool) ($user->is_active ?? true),
            'wallet_balance' => (float) ($user->wallet_balance ?? 0),
            'permissions' => $this->userPermissions($user),
            'zones' => $zones,
            'assigned_olt_ids' => array_map(fn ($o) => $o['id'], $assignedOlts),
            'olts' => $assignedOlts,
        ];
    }

    private function paymentSettings(): array
    {
        $raw = Setting::where('group', 'payment_gateways')->pluck('value', 'key')->toArray();
        $active = [];
        if (($raw['razorpay_enabled'] ?? '0') === '1' && !empty($raw['razorpay_key_id']) && !empty($raw['razorpay_key_secret'])) {
            $active['razorpay'] = [
                'enabled' => true,
                'label' => 'Razorpay (UPI / Cards / NetBanking)',
                'key_id' => $raw['razorpay_key_id'],
            ];
        }
        if (($raw['cashfree_enabled'] ?? '0') === '1' && !empty($raw['cashfree_app_id']) && !empty($raw['cashfree_secret_key'])) {
            $active['cashfree'] = [
                'enabled' => true,
                'label' => 'Cashfree PG (UPI / Cards)',
                'environment' => $raw['cashfree_environment'] ?? 'sandbox',
            ];
        }
        if (($raw['payu_enabled'] ?? '0') === '1' && !empty($raw['payu_merchant_key']) && !empty($raw['payu_merchant_salt'])) {
            $active['payu'] = [
                'enabled' => true,
                'label' => 'PayU Money',
                'environment' => $raw['payu_environment'] ?? 'test',
            ];
        }
        return ['raw' => $raw, 'active' => $active];
    }

    // -------------------------------------------------------------------------
    // Authentication & Dashboard
    // -------------------------------------------------------------------------

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginId = trim((string) $data['username']);
        $lower = strtolower($loginId);

        $user = User::whereRaw('LOWER(username) = ?', [$lower])
            ->orWhere('phone', $loginId)
            ->orWhereRaw('LOWER(employee_code) = ?', [$lower])
            ->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            try {
                \App\Models\LoginLog::create([
                    'user_id' => null,
                    'username' => $loginId,
                    'login_time' => now(),
                    'ip_address' => $request->ip(),
                    'device' => 'FlutterApp: ' . substr((string) $request->userAgent(), 0, 220),
                    'status' => 'failed',
                ]);
            } catch (\Throwable $e) {}
            return response()->json(['status' => 'error', 'message' => 'Invalid username or password.'], 401);
        }
        if (isset($user->is_active) && !$user->is_active) {
            return response()->json(['status' => 'error', 'message' => 'Engineer account is deactivated. Contact NOC admin.'], 403);
        }

        try {
            \App\Models\LoginLog::create([
                'user_id' => $user->id,
                'username' => $user->username,
                'login_time' => now(),
                'ip_address' => $request->ip(),
                'device' => 'FlutterApp: ' . substr((string) $request->userAgent(), 0, 220),
                'status' => 'success',
            ]);
        } catch (\Throwable $e) {}

        $plain = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $plain)])->save();
        $pg = $this->paymentSettings();

        return response()->json([
            'status' => 'ok',
            'token' => $plain,
            'user' => $this->serializeUser($user),
            'app_theme' => \App\Services\MobileAppThemeService::getTheme('engineer'),
            'settings' => [
                'company_name' => config('app.name', 'ABSNET Broadband'),
                'currency' => 'INR',
                'olt_write_mode' => OltSettings::isLive() ? 'live' : 'dry_run',
                'active_gateways' => $pg['active'],
            ],
        ]);
    }

    public function appTheme(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'app' => 'engineer',
            'app_theme' => \App\Services\MobileAppThemeService::getTheme('engineer'),
        ], 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Find a staff member by identifier (username, phone, email, or employee code).
     */
    protected function resolveStaffAccount(string $identifier): ?User
    {
        $raw = trim($identifier);
        if ($raw === '') {
            return null;
        }
        $lower = strtolower($raw);
        $phone10 = InputValidator::normalizePhone($raw);

        $user = User::query()
            ->where(function ($q) use ($raw, $lower, $phone10) {
                $q->whereRaw('LOWER(username) = ?', [$lower])
                    ->orWhereRaw('LOWER(email) = ?', [$lower])
                    ->orWhereRaw('LOWER(employee_code) = ?', [$lower])
                    ->orWhere('phone', $raw);
                if (strlen($phone10) === 10) {
                    $q->orWhere('phone', $phone10);
                }
            })
            ->first();

        if (!$user && strlen($phone10) === 10) {
            $user = User::query()->whereNotNull('phone')->get()->first(function ($u) use ($phone10) {
                return InputValidator::normalizePhone($u->phone) === $phone10;
            });
        }

        return $user;
    }

    /**
     * Recover forgotten Field Engineer login username via registered Mobile, Email, or Employee Code.
     */
    public function forgotUsername(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => 'required|string|max:160',
        ]);

        $raw = trim((string) $data['identifier']);
        $phone10 = InputValidator::normalizePhone($raw);
        if (str_contains($raw, '@')) {
            if ($err = InputValidator::validateEmail($raw, true, 'Email address')) {
                return response()->json(['status' => 'error', 'message' => $err], 422);
            }
        } elseif (preg_match('/^\+?[0-9\s\-()]{6,}$/', $raw)) {
            if (!preg_match('/^[6-9]\d{9}$/', $phone10)) {
                return response()->json(['status' => 'error', 'message' => 'Enter a valid 10-digit registered mobile number or Employee Code (e.g. EMP-001).'], 422);
            }
        }

        $user = $this->resolveStaffAccount($raw);
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'No engineer/staff account matched that mobile number, email, or employee code.',
            ], 404);
        }
        if (isset($user->is_active) && !$user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'This staff account is deactivated. Contact NOC admin.',
            ], 403);
        }

        $phoneDigits = preg_replace('/[^0-9]/', '', (string) ($user->phone ?? '')) ?? '';
        $maskedPhone = strlen($phoneDigits) >= 4 ? ('******' . substr($phoneDigits, -4)) : 'on file';

        try {
            $svc = app(NotificationService::class);
            foreach (['whatsapp', 'sms', 'email'] as $provider) {
                $setting = NotificationSetting::where('provider', $provider)->where('is_active', true)->first();
                if (!$setting) {
                    continue;
                }
                $cfg = is_array($setting->config) ? $setting->config : [];
                if ($provider === 'email' && !empty($user->email)) {
                    $cfg['to_email'] = $user->email;
                    $svc->sendTest('email', $cfg, "Your ABSNET Field Engineer login username is: {$user->username}");
                    break;
                } elseif (in_array($provider, ['sms', 'whatsapp'], true) && !empty($user->phone)) {
                    $cfg['phone_number'] = $user->phone;
                    $svc->sendTest($provider, $cfg, "ABSNET Field Engineer login username: {$user->username}");
                    break;
                }
            }
        } catch (\Throwable $e) {
            Log::info('Forgot username dispatch skipped: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'ok',
            'username' => $user->username,
            'full_name' => $user->full_name,
            'employee_code' => $user->employee_code,
            'masked_phone' => $maskedPhone,
            'message' => "Account found! Your login username is '{$user->username}'.",
        ]);
    }

    /**
     * Send 6-digit password reset OTP via SMS, WhatsApp, Email OR verify immediately via Mobile + Employee Code.
     */
    public function forgotSendOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => 'required|string|max:160',
            'channel' => 'required|in:sms,whatsapp,email,employee_verify',
            'phone' => 'nullable|string|max:30',
            'employee_code' => 'nullable|string|max:40',
        ]);

        $user = $this->resolveStaffAccount((string) $data['identifier']);
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'No engineer/staff account found matching that Username, Mobile, Email, or Employee Code.',
            ], 404);
        }
        if (isset($user->is_active) && !$user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Account is deactivated. Contact NOC admin.',
            ], 403);
        }

        $channel = (string) $data['channel'];
        if ($channel === 'employee_verify') {
            $inputPhone = InputValidator::normalizePhone($data['phone'] ?? '');
            $storedPhone = InputValidator::normalizePhone($user->phone ?? '');
            $inputCode = strtoupper(trim((string) ($data['employee_code'] ?? '')));
            $storedCode = strtoupper(trim((string) ($user->employee_code ?? '')));

            if ($inputPhone === '' || $storedPhone === '' || $inputPhone !== $storedPhone || $inputCode === '' || $storedCode === '' || $inputCode !== $storedCode) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Registered mobile number or employee code did not match this account.',
                ], 422);
            }

            $resetToken = Str::random(40);
            Cache::put("engineer_pwd_reset:{$resetToken}", [
                'user_id' => $user->id,
            ], now()->addMinutes(10));

            return response()->json([
                'status' => 'ok',
                'verified' => true,
                'reset_token' => $resetToken,
                'username' => $user->username,
                'message' => 'Identity verified via Employee Code & Mobile. Enter your new password below.',
            ]);
        }

        if ($channel === 'email') {
            if (empty($user->email) || InputValidator::validateEmail($user->email, true) !== null) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No valid email address is registered on this staff account. Try SMS, WhatsApp, or Employee Code.',
                ], 422);
            }
            $parts = explode('@', (string) $user->email);
            $masked = substr($parts[0], 0, 2) . '***@' . ($parts[1] ?? 'absnet.in');
        } else {
            $storedPhone = InputValidator::normalizePhone($user->phone ?? '');
            if ($storedPhone === '') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No registered mobile number found on this staff account. Try Email or Employee Code.',
                ], 422);
            }
            $masked = '******' . substr($storedPhone, -4);
        }

        $otp = (string) random_int(100000, 999999);
        $challengeToken = Str::random(40);
        Cache::put("engineer_pwd_otp:{$challengeToken}", [
            'user_id' => $user->id,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'channel' => $channel,
        ], now()->addMinutes(10));

        try {
            $setting = NotificationSetting::where('provider', $channel)->first();
            $config = ($setting && is_array($setting->config)) ? $setting->config : [];
            if ($channel === 'email') {
                $config['to_email'] = $user->email;
            } else {
                $config['phone_number'] = InputValidator::normalizePhone($user->phone) ?: $user->phone;
            }

            $svc = app(NotificationService::class);
            if ($channel === 'email') {
                $svc->sendPasswordResetOtp($config, $otp, $user->full_name ?: $user->username);
            } else {
                $svc->sendTest($channel, $config, "ABSNET Field App password reset OTP: {$otp}. Valid for 10 minutes. Do not share.");
            }
        } catch (\Throwable $e) {
            Cache::forget("engineer_pwd_otp:{$challengeToken}");
            Log::warning("Engineer OTP dispatch failed via {$channel}: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Could not send OTP via ' . strtoupper($channel) . '. Verify via Employee Code + Mobile or contact NOC admin.',
            ], 422);
        }

        return response()->json([
            'status' => 'ok',
            'step' => 'otp',
            'challenge_token' => $challengeToken,
            'username' => $user->username,
            'masked_target' => $masked,
            'message' => '6-digit OTP sent via ' . strtoupper($channel) . " to {$masked}. Valid for 10 minutes.",
        ]);
    }

    /**
     * Reset Engineer password using verified reset_token OR OTP challenge_token.
     */
    public function forgotResetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'challenge_token' => 'nullable|string|max:80',
            'otp' => 'nullable|string|max:12',
            'reset_token' => 'nullable|string|max:80',
            'new_password' => 'required|string|min:6|max:100|confirmed',
        ]);

        $userId = null;

        if (!empty($data['reset_token'])) {
            $cacheKey = 'engineer_pwd_reset:' . trim((string) $data['reset_token']);
            $record = Cache::get($cacheKey);
            if (!is_array($record) || empty($record['user_id'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Identity verification expired or invalid. Please verify again.',
                ], 422);
            }
            $userId = (int) $record['user_id'];
            Cache::forget($cacheKey);
        } else {
            $challenge = trim((string) ($data['challenge_token'] ?? ''));
            $otp = trim((string) ($data['otp'] ?? ''));
            if ($challenge === '' || !preg_match('/^\d{6}$/', $otp)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Enter the 6-digit OTP verification code.',
                ], 422);
            }
            $cacheKey = "engineer_pwd_otp:{$challenge}";
            $record = Cache::get($cacheKey);
            if (!is_array($record) || empty($record['user_id']) || empty($record['otp_hash'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'OTP expired or invalid. Request a new OTP.',
                ], 422);
            }
            if ((int) ($record['attempts'] ?? 0) >= 5) {
                Cache::forget($cacheKey);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Too many incorrect OTP attempts. Request a new OTP.',
                ], 429);
            }
            if (!Hash::check($otp, (string) $record['otp_hash'])) {
                $record['attempts'] = ((int) ($record['attempts'] ?? 0)) + 1;
                Cache::put($cacheKey, $record, now()->addMinutes(10));
                return response()->json([
                    'status' => 'error',
                    'message' => 'Incorrect OTP code. Please check and try again.',
                ], 422);
            }
            $userId = (int) $record['user_id'];
            Cache::forget($cacheKey);
        }

        $user = User::find($userId);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Staff account not found.'], 404);
        }

        $user->password = $data['new_password'];
        $user->api_token = null;
        $user->save();

        AuditLog::log('Auth', 'Mobile Password Reset', "Staff {$user->username} reset password via mobile recovery");

        return response()->json([
            'status' => 'ok',
            'username' => $user->username,
            'message' => "Password updated for {$user->username}. Sign in with your new password.",
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $pg = $this->paymentSettings();

        return response()->json([
            'status' => 'ok',
            'user' => $this->serializeUser($user),
            'app_theme' => \App\Services\MobileAppThemeService::getTheme('engineer'),
            'settings' => [
                'company_name' => config('app.name', 'ABSNET Broadband'),
                'currency' => 'INR',
                'olt_write_mode' => OltSettings::isLive() ? 'live' : 'dry_run',
                'active_gateways' => $pg['active'],
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $user->forceFill(['api_token' => null])->save();
        return response()->json(['status' => 'ok', 'message' => 'Logged out.']);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $data = $request->validate([
            'full_name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:30',
            'current_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:6|max:100|confirmed',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'photo_base64' => 'nullable|string',
            'remove_photo' => 'nullable|boolean',
        ]);

        if (array_key_exists('full_name', $data) && trim((string) $data['full_name']) !== '') {
            $user->full_name = trim((string) $data['full_name']);
        }

        if (array_key_exists('phone', $data)) {
            $rawPhone = trim((string) $data['phone']);
            if ($rawPhone !== '') {
                if ($phoneErr = InputValidator::validateMobile($rawPhone, false, 'Mobile number')) {
                    return response()->json(['status' => 'error', 'message' => $phoneErr], 422);
                }
                $cleanPhone = InputValidator::normalizePhone($rawPhone) ?: $rawPhone;
                $duplicate = User::where('phone', $cleanPhone)
                    ->where('id', '!=', $user->id)
                    ->exists();
                if ($duplicate) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'This mobile number is already linked to another staff account.',
                    ], 422);
                }
                $user->phone = $cleanPhone;
            }
        }

        if (!empty($data['new_password'])) {
            $current = (string) ($data['current_password'] ?? '');
            if ($current === '' || !Hash::check($current, $user->password)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Current password does not match.',
                ], 422);
            }
            $user->password = $data['new_password'];
        }

        $uploadDir = public_path('uploads/profiles');
        if ($request->boolean('remove_photo') && !empty($user->profile_photo)) {
            $oldFile = public_path(ltrim((string) $user->profile_photo, '/'));
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
            $user->profile_photo = null;
        }

        if ($request->hasFile('photo')) {
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $file = $request->file('photo');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $filename = 'eng_' . $user->id . '_' . time() . '_' . Str::random(6) . '.' . $ext;
            $file->move($uploadDir, $filename);
            if (!empty($user->profile_photo)) {
                $oldFile = public_path(ltrim((string) $user->profile_photo, '/'));
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $user->profile_photo = 'uploads/profiles/' . $filename;
        } elseif (!empty($data['photo_base64'])) {
            $rawB64 = trim((string) $data['photo_base64']);
            $ext = 'jpg';
            if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/i', $rawB64, $m)) {
                $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
                $rawB64 = substr($rawB64, strpos($rawB64, ',') + 1);
            }
            $binary = base64_decode($rawB64, true);
            if ($binary === false || strlen($binary) === 0 || strlen($binary) > 4 * 1024 * 1024) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid profile photo image (max 4 MB).',
                ], 422);
            }
            $imgInfo = @getimagesizefromstring($binary);
            if ($imgInfo === false) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Uploaded file is not a valid image.',
                ], 422);
            }
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $filename = 'eng_' . $user->id . '_' . time() . '_' . Str::random(6) . '.' . $ext;
            file_put_contents($uploadDir . DIRECTORY_SEPARATOR . $filename, $binary);
            if (!empty($user->profile_photo)) {
                $oldFile = public_path(ltrim((string) $user->profile_photo, '/'));
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $user->profile_photo = 'uploads/profiles/' . $filename;
        }

        $user->save();

        try {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'engineer_profile_updated',
                'description' => "Engineer {$user->username} updated profile details via Field App.",
            ]);
        } catch (\Throwable $e) {}

        return response()->json([
            'status' => 'ok',
            'message' => 'Profile updated successfully.',
            'user' => $this->serializeUser($user->fresh()),
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $requestedZone = $request->filled('zone_id') ? $request->integer('zone_id') : null;
        $zoneIds = $this->resolveZoneScope($user, $requestedZone);

        $pendingInstallCount = Subscriber::where('status', 'Not Activated')
            ->when(!$user->is_admin, function ($q) use ($zoneIds, $user) {
                $q->where(function ($subQ) use ($zoneIds, $user) {
                    $subQ->where('assigned_engineer_id', $user->id);
                    if (!empty($zoneIds)) {
                        $subQ->orWhereIn('zone_id', $zoneIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q)
            ->count();

        $openTicketsCount = Ticket::whereIn('status', ['Open', 'Pending'])
            ->when(!$user->is_admin, function ($q) use ($zoneIds, $user) {
                $q->where(function ($tq) use ($zoneIds, $user) {
                    $tq->where('assigned_to', $user->id);
                    if (!empty($zoneIds)) {
                        $tq->orWhereIn('zone_id', $zoneIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q)
            ->count();

        $activeSubsCount = Subscriber::where('status', 'Active')
            ->when(!empty($zoneIds), fn ($q) => $q->whereIn('zone_id', $zoneIds))
            ->when(!$user->is_admin && empty($zoneIds), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $expiringSoonCount = Subscriber::where('status', 'Active')
            ->whereBetween('expiry_date', [now()->startOfDay(), now()->addDays(3)->endOfDay()])
            ->when(!empty($zoneIds), fn ($q) => $q->whereIn('zone_id', $zoneIds))
            ->when(!$user->is_admin && empty($zoneIds), fn ($q) => $q->whereRaw('1 = 0'))
            ->count();

        $leadsQuery = ConnectionLead::with(['zone', 'plan', 'assignedEngineer'])
            ->whereIn('status', ['new', 'contacted', 'feasible'])
            ->when(!$user->is_admin, function ($q) use ($zoneIds, $user) {
                $q->where(function ($lq) use ($zoneIds, $user) {
                    $lq->where('assigned_engineer_id', $user->id);
                    if (!empty($zoneIds)) {
                        $lq->orWhereIn('zone_id', $zoneIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q);
        $openLeadsCount = (clone $leadsQuery)->count();
        $urgentLeads = (clone $leadsQuery)->orderByDesc('id')->limit(5)->get()->map(fn ($l) => $l->toApiArray());

        $todayOnlineCollected = (float) Payment::whereDate('date', today())
            ->when(!$user->is_admin, fn ($q) => $q->where('collected_by', $user->id))
            ->whereIn('gateway', ['razorpay', 'cashfree', 'payu', 'upi'])
            ->sum('amount');

        $todayTotalCollected = (float) Payment::whereDate('date', today())
            ->when(!$user->is_admin, fn ($q) => $q->where('collected_by', $user->id))
            ->sum('amount');

        $oltIds = $this->allowedOltIds($user, $requestedZone, $requestedZone === null);
        $oltsQuery = Olt::whereIn('id', $oltIds ?: [0]);
        $oltsTotal = count($oltIds);
        $oltsOnline = !empty($oltIds) ? (clone $oltsQuery)->where('status', 'online')->count() : 0;

        $unprovisionedCount = !empty($oltIds)
            ? OltDiscoveredOnu::whereIn('olt_id', $oltIds)->where('status', 'unauthorized')->count()
            : 0;

        $urgentInstalls = Subscriber::with(['plan', 'zone', 'kyc'])
            ->where('status', 'Not Activated')
            ->when(!$user->is_admin, function ($q) use ($zoneIds, $user) {
                $q->where(function ($subQ) use ($zoneIds, $user) {
                    $subQ->where('assigned_engineer_id', $user->id);
                    if (!empty($zoneIds)) {
                        $subQ->orWhereIn('zone_id', $zoneIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q)
            ->orderByDesc('kyc_submitted_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn ($s) => $this->serializeInstallJob($s));

        $urgentTickets = Ticket::with(['subscriber.oltOnus.odb', 'zone', 'assignee', 'comments.user'])
            ->whereIn('status', ['Open', 'Pending', 'In Progress'])
            ->when(!$user->is_admin, function ($q) use ($zoneIds, $user) {
                $q->where(function ($tq) use ($zoneIds, $user) {
                    $tq->where('assigned_to', $user->id);
                    if (!empty($zoneIds)) {
                        $tq->orWhereIn('zone_id', $zoneIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q)
            ->orderByRaw("CASE WHEN category = 'los' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE priority WHEN 'High' THEN 0 WHEN 'Medium' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn ($t) => $this->serializeTicket($t));

        $zoneModels = OltZone::whereIn('id', $this->allowedZoneIds($user))->orderBy('district')->orderBy('name')->get();
        $ontAlertData = $this->collectEngineerOntAlerts($user, $requestedZone);
        $recoveryData = $this->collectEngineerRecoveries($user, $requestedZone, $oltIds);
        $todayAtt = HrAttendance::where('user_id', $user->id)->whereDate('work_date', today())->first();

        return response()->json([
            'status' => 'ok',
            'user' => $this->serializeUser($user),
            'zones' => $zoneModels->map(fn ($z) => [
                'id' => (int) $z->id,
                'name' => $z->name,
                'code' => $z->code,
                'city' => $z->city,
                'district' => $z->district ?: $z->city,
                'default_vlan' => $z->default_vlan ? (int) $z->default_vlan : null,
            ])->values(),
            'kpis' => [
                'pending_kyc_installs' => $pendingInstallCount,
                'open_tickets' => $openTicketsCount,
                'open_leads' => $openLeadsCount,
                'active_customers' => $activeSubsCount,
                'expiring_soon' => $expiringSoonCount,
                'today_online_collected' => $todayOnlineCollected,
                'today_total_collected' => $todayTotalCollected,
                'olts_online' => $oltsOnline,
                'olts_total' => $oltsTotal,
                'unprovisioned_onus' => $unprovisionedCount,
                'ont_alerts_count' => $ontAlertData['counts']['total'],
                'high_power_alerts_count' => $ontAlertData['counts']['high_power'],
                'los_down_alerts_count' => $ontAlertData['counts']['los_down'],
                'fat_down_alerts_count' => $ontAlertData['counts']['fat_down'] ?? 0,
                'pon_los_alerts_count' => $ontAlertData['counts']['pon_los'] ?? 0,
                'pending_ont_recoveries' => (int) (($recoveryData['counts']['pending'] ?? 0) + ($recoveryData['counts']['in_progress'] ?? 0)),
            ],
            'urgent_leads' => $urgentLeads,
            'urgent_installs' => $urgentInstalls,
            'urgent_tickets' => $urgentTickets,
            'urgent_alerts' => array_slice($ontAlertData['alerts'], 0, 12),
            'urgent_recoveries' => array_slice($recoveryData['recoveries'], 0, 8),
            'app_theme' => \App\Services\MobileAppThemeService::getTheme('engineer'),
            'today_attendance' => $todayAtt ? [
                'status' => $todayAtt->status,
                'check_in_at' => $todayAtt->check_in_at?->toIso8601String(),
                'check_out_at' => $todayAtt->check_out_at?->toIso8601String(),
                'work_minutes' => $todayAtt->work_minutes,
            ] : null,
        ]);
    }

    public function alerts(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $requestedZone = $request->filled('zone_id') ? $request->integer('zone_id') : null;
        $oltId = $request->filled('olt_id') ? $request->integer('olt_id') : null;
        $type = strtolower(trim((string) $request->query('type', 'all')));
        $minLoss = max(15.0, min(40.0, (float) $request->query('min_loss', 27.0)));
        $search = trim((string) $request->query('q', ''));

        $result = $this->collectEngineerOntAlerts($user, $requestedZone, $oltId, $type, $minLoss, $search);

        return response()->json([
            'status' => 'ok',
            'min_loss_db' => $minLoss,
            'counts' => $result['counts'],
            'alerts' => $result['alerts'],
        ]);
    }

    private function collectEngineerOntAlerts(
        User $user,
        ?int $requestedZone = null,
        ?int $oltIdFilter = null,
        string $typeFilter = 'all',
        float $minLossDb = 27.0,
        string $search = ''
    ): array {
        $oltIds = $this->allowedOltIds($user, $requestedZone, $requestedZone === null);
        if (empty($oltIds)) {
            return [
                'counts' => ['total' => 0, 'high_power' => 0, 'los_down' => 0, 'fat_down' => 0, 'pon_los' => 0, 'critical' => 0],
                'alerts' => [],
            ];
        }

        $thresholdDb = -abs($minLossDb);
        $onus = OltDiscoveredOnu::with([
            'olt:id,name,zone_id,status',
            'olt.zone:id,name,code,district,city',
            'subscriber:id,full_name,username,phone,status',
            'odb:id,olt_id,pon_port_id,parent_id,parent_port,name,fat_name,fat_location,total_ports',
            'odb.ponPort:id,name',
            'odb.parent:id,name,splitter_type',
            'zone:id,name,code,district,city',
        ])
            ->whereIn('olt_id', $oltIds)
            ->when($oltIdFilter, fn ($q) => $q->where('olt_id', $oltIdFilter))
            ->when($requestedZone, function ($q) use ($requestedZone) {
                $q->where(function ($zq) use ($requestedZone) {
                    $zq->where('zone_id', $requestedZone)
                        ->orWhereHas('olt', fn ($oq) => $oq->where('zone_id', $requestedZone));
                });
            })
            ->where('status', 'authorized')
            ->where(function ($q) {
                $q->where('removal_pending', false)->orWhereNull('removal_pending');
            })
            ->where(function ($q) {
                $q->where('admin_status', '!=', 'disabled')->orWhereNull('admin_status');
            })
            ->get();

        $subIds = $onus->pluck('subscriber_id')->filter()->unique()->values()->all();
        $openAutoTicketsBySub = !empty($subIds)
            ? Ticket::whereIn('subscriber_id', $subIds)
                ->whereIn('status', ['Open', 'Pending', 'In Progress'])
                ->where(function ($q) {
                    $q->where('category', 'los')->orWhere('subject', 'like', '[AUTO-%');
                })
                ->orderByDesc('id')
                ->get(['id', 'subscriber_id', 'status'])
                ->keyBy('subscriber_id')
            : collect();

        $allFlagged = [];
        $totalFlaggedCount = 0;
        $highPowerCount = 0;
        $losDownCount = 0;
        $fatDownCount = 0;
        $ponLosCount = 0;
        $criticalCount = 0;

        // 1) Multi-customer FAT Down alerts (> 1 non-inactive customer down simultaneously on the same FAT box)
        $byFat = $onus->filter(fn ($o) => !empty($o->odb_id) && $o->odb)->groupBy('odb_id');
        foreach ($byFat as $odbId => $fatOnus) {
            $considered = $fatOnus->filter(function (OltDiscoveredOnu $o) {
                $m = $this->resolveOnuStatusMeta($o);
                return !in_array($m['status_code'], ['DOWN_DISABLED', 'DOWN_INACT'], true);
            });
            $down = $considered->filter(function (OltDiscoveredOnu $o) {
                $m = $this->resolveOnuStatusMeta($o);
                return in_array($m['status_code'], ['DOWN_LOS', 'DOWN_GASP'], true);
            });
            $downCnt = $down->count();
            if ($downCnt <= 1) {
                continue;
            }

            $sample = $down->first();
            $odb = $sample->odb;
            $olt = $sample->olt;
            $oltName = $olt?->name ?: ('OLT #' . $sample->olt_id);
            $fatName = $odb->fat_name ?: $odb->name;
            $ponPort = $odb->ponPort?->name ?: ($sample->pon_port ?: 'PON');
            $activeTotal = $considered->count();
            $losCnt = $down->filter(fn ($o) => $this->resolveOnuStatusMeta($o)['status_code'] === 'DOWN_LOS')->count();
            $gaspCnt = $down->filter(fn ($o) => $this->resolveOnuStatusMeta($o)['status_code'] === 'DOWN_GASP')->count();
            $downNames = $down->map(fn ($o) => $o->subscriber?->full_name ?: ($o->name ?: $o->serial_number))->take(4)->implode(', ');

            $totalFlaggedCount++;
            $fatDownCount++;
            $losDownCount++;
            $criticalCount++;

            if ($typeFilter === 'high_power' || $typeFilter === 'pon_los') {
                continue;
            }

            if ($search !== '') {
                $haystack = strtolower(implode(' ', array_filter([
                    $fatName,
                    $odb->name,
                    $odb->fat_location,
                    $oltName,
                    $ponPort,
                    $downNames,
                    $odb->zone?->name ?: $olt?->zone?->name,
                ])));
                if (!str_contains($haystack, strtolower($search))) {
                    continue;
                }
            }

            $breakdown = trim(($losCnt > 0 ? "{$losCnt} LOS" : '') . ($losCnt > 0 && $gaspCnt > 0 ? ' • ' : '') . ($gaspCnt > 0 ? "{$gaspCnt} Gasp" : ''));
            $allFlagged[] = [
                '_sort_weight' => -2,
                '_sort_rx' => -999.0,
                'id' => 900000000 + (int) $odbId,
                'olt_id' => (int) $sample->olt_id,
                'olt_name' => $oltName,
                'zone_id' => $odb->zone_id ? (int) $odb->zone_id : ($olt?->zone_id ? (int) $olt->zone_id : null),
                'zone_name' => $odb->zone?->name ?: $olt?->zone?->name,
                'district' => $olt?->zone?->district ?: $olt?->zone?->city,
                'pon_port' => $ponPort,
                'ont_id' => null,
                'pon_label' => "{$ponPort} • {$downCnt}/{$activeTotal} ONTs Down",
                'odb_id' => (int) $odbId,
                'odb_code' => $odb->name,
                'odb_port' => null,
                'fat_port_code' => $odb->name,
                'serial_number' => null,
                'subscriber_id' => null,
                'customer_name' => "FAT DOWN • {$fatName}",
                'customer_phone' => null,
                'rx_power' => null,
                'rx_dbm' => null,
                'tx_power' => null,
                'alert_type' => 'fat_down',
                'is_down' => true,
                'is_high_power' => false,
                'severity' => 'critical',
                'status_code' => 'FAT_DOWN',
                'status_label' => "FAT DOWN ({$downCnt}/{$activeTotal})",
                'offline_reason' => "{$downCnt} customers down simultaneously ({$breakdown})",
                'status_duration' => $sample->last_offline_at ? $sample->last_offline_at->diffForHumans() : null,
                'ticket_id' => null,
                'title' => "FAT DOWN ({$downCnt}/{$activeTotal}) • {$fatName}",
                'message' => "{$oltName} • {$ponPort} • {$breakdown}" . ($downNames !== '' ? " • {$downNames}" : ''),
            ];
        }

        // 2) PON-level LOS Outages (whole PON feeder cuts with LOS indication)
        $faults = \App\Services\AirtelFibreArchitecture::analyzeFaults($onus);
        foreach ($faults['ponOutages'] as $idx => $cut) {
            if (($cut['los'] ?? 0) <= 0) {
                continue;
            }
            $totalFlaggedCount++;
            $ponLosCount++;
            $losDownCount++;
            $criticalCount++;

            if ($typeFilter === 'high_power' || $typeFilter === 'fat_down') {
                continue;
            }
            $oltObj = $cut['olt'];
            $oltName = $cut['olt_name'] ?? ('OLT #' . $cut['olt_id']);
            if ($search !== '') {
                $haystack = strtolower($oltName . ' ' . $cut['pon_port'] . ' ' . ($cut['reason'] ?? ''));
                if (!str_contains($haystack, strtolower($search))) {
                    continue;
                }
            }
            $allFlagged[] = [
                '_sort_weight' => -1,
                '_sort_rx' => -998.0,
                'id' => 800000000 + ((int) $cut['olt_id'] * 1000) + $idx,
                'olt_id' => (int) $cut['olt_id'],
                'olt_name' => $oltName,
                'zone_id' => $oltObj?->zone_id ? (int) $oltObj->zone_id : null,
                'zone_name' => $oltObj?->zone?->name,
                'district' => $oltObj?->zone?->district ?: $oltObj?->zone?->city,
                'pon_port' => $cut['pon_port'],
                'ont_id' => null,
                'pon_label' => "{$cut['pon_port']} • {$cut['count']}/{$cut['total']} LOS",
                'odb_id' => null,
                'odb_code' => null,
                'odb_port' => null,
                'fat_port_code' => null,
                'serial_number' => null,
                'subscriber_id' => null,
                'customer_name' => "PON LOS OUTAGE • {$cut['pon_port']}",
                'customer_phone' => null,
                'rx_power' => null,
                'rx_dbm' => null,
                'tx_power' => null,
                'alert_type' => 'pon_outage',
                'is_down' => true,
                'is_high_power' => false,
                'severity' => 'critical',
                'status_code' => 'PON_LOS',
                'status_label' => "PON LOS ({$cut['count']}/{$cut['total']})",
                'offline_reason' => $cut['reason'] ?? 'F1 Feeder / Whole-PON Cut (Mass LOS)',
                'status_duration' => null,
                'ticket_id' => null,
                'title' => "PON LOS ({$cut['count']}/{$cut['total']}) • {$cut['pon_port']}",
                'message' => "{$oltName} • {$cut['pon_port']} • {$cut['los']} LOS ONUs ({$cut['reason']})",
            ];
        }

        // 3) Individual Customer ONTs: strictly ONLY Red LOS light (DOWN_LOS) or Weak Rx (<= -27.0 dBm)
        foreach ($onus as $onu) {
            $meta = $this->resolveOnuStatusMeta($onu);
            if ($meta['status_code'] === 'DOWN_DISABLED') {
                continue;
            }

            $isLos = $meta['status_code'] === 'DOWN_LOS';
            $rxDbm = $onu->rxDbm();
            $isHighPower = $meta['is_up'] && $rxDbm !== null && $rxDbm <= $thresholdDb;
            $isCriticalPower = $isHighPower && $rxDbm <= -27.0;

            if (!$isLos && !$isHighPower) {
                continue;
            }

            $totalFlaggedCount++;
            if ($isHighPower) {
                $highPowerCount++;
            }
            if ($isLos) {
                $losDownCount++;
            }
            $severity = ($isLos || $isCriticalPower) ? 'critical' : 'warning';
            if ($severity === 'critical') {
                $criticalCount++;
            }

            if ($typeFilter === 'high_power' && !$isHighPower) {
                continue;
            }
            if (in_array($typeFilter, ['los', 'down', 'los_down'], true) && !$isLos) {
                continue;
            }
            if ($typeFilter === 'fat_down' || $typeFilter === 'pon_los') {
                continue;
            }

            $customerName = $onu->subscriber?->full_name ?: ($onu->subscriber?->username ?: ($onu->name ?: ('ONT #' . ($onu->ont_id ?? $onu->id))));
            $customerPhone = $onu->subscriber?->phone;
            $oltName = $onu->olt?->name ?: ('OLT #' . $onu->olt_id);
            $ponLabel = trim((string) ($onu->pon_port ?: 'PON')) . ($onu->ont_id ? (' • ONT #' . $onu->ont_id) : '');
            $fatPortCode = ($onu->odb?->name && $onu->odb_port)
                ? ($onu->odb->name . str_pad((string) $onu->odb_port, 2, '0', STR_PAD_LEFT))
                : ($onu->odb?->name ?: null);
            $openTicket = $onu->subscriber_id ? $openAutoTicketsBySub->get($onu->subscriber_id) : null;

            if ($search !== '') {
                $haystack = strtolower(implode(' ', array_filter([
                    $customerName,
                    $customerPhone,
                    $oltName,
                    $ponLabel,
                    $onu->serial_number,
                    $fatPortCode,
                    $onu->zone?->name,
                    $onu->olt?->zone?->name,
                    $openTicket ? ('#' . $openTicket->id) : null,
                ])));
                if (!str_contains($haystack, strtolower($search))) {
                    continue;
                }
            }

            $rxDisplay = $rxDbm !== null ? (number_format($rxDbm, 2) . ' dBm') : ($onu->rx_power ?: 'N/A');
            $alertType = $isLos ? 'los' : 'high_power';
            $title = $isLos
                ? "{$meta['status_label']} • {$customerName}"
                : "High Optical Loss ({$rxDisplay}) • {$customerName}";
            $detailParts = [$oltName, $ponLabel];
            if ($fatPortCode) {
                $detailParts[] = "FAT {$fatPortCode}";
            }
            if ($openTicket) {
                $detailParts[] = "Complaint #{$openTicket->id}";
            }
            if ($isLos) {
                $detailParts[] = $meta['offline_reason'] ?: $meta['status_label'];
            } else {
                $detailParts[] = "Rx {$rxDisplay} (> " . (int) abs($thresholdDb) . " dBm limit)";
            }

            $priorityWeight = $isLos ? 0 : 1;

            $allFlagged[] = [
                '_sort_weight' => $priorityWeight,
                '_sort_rx' => $rxDbm ?? 0.0,
                'id' => (int) $onu->id,
                'olt_id' => (int) $onu->olt_id,
                'olt_name' => $oltName,
                'zone_id' => $onu->zone_id ? (int) $onu->zone_id : ($onu->olt?->zone_id ? (int) $onu->olt->zone_id : null),
                'zone_name' => $onu->zone?->name ?: $onu->olt?->zone?->name,
                'district' => $onu->zone?->district ?: ($onu->olt?->zone?->district ?: $onu->olt?->zone?->city),
                'pon_port' => $onu->pon_port,
                'ont_id' => $onu->ont_id ? (int) $onu->ont_id : null,
                'pon_label' => $ponLabel,
                'odb_id' => $onu->odb_id ? (int) $onu->odb_id : null,
                'odb_code' => $onu->odb?->name,
                'odb_port' => $onu->odb_port ? (int) $onu->odb_port : null,
                'fat_port_code' => $fatPortCode,
                'serial_number' => $onu->serial_number,
                'subscriber_id' => $onu->subscriber_id ? (int) $onu->subscriber_id : null,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'rx_power' => $onu->rx_power ?: ($rxDbm !== null ? $rxDisplay : null),
                'rx_dbm' => $rxDbm,
                'tx_power' => $onu->tx_power,
                'alert_type' => $alertType,
                'is_down' => $isLos,
                'is_high_power' => $isHighPower,
                'severity' => $severity,
                'status_code' => $meta['status_code'],
                'status_label' => $meta['status_label'],
                'offline_reason' => $meta['offline_reason'],
                'status_duration' => $meta['status_duration'],
                'ticket_id' => $openTicket ? (int) $openTicket->id : null,
                'title' => $title,
                'message' => implode(' • ', $detailParts),
            ];
        }

        usort($allFlagged, function ($a, $b) {
            $w = $a['_sort_weight'] <=> $b['_sort_weight'];
            if ($w !== 0) {
                return $w;
            }
            $rx = $a['_sort_rx'] <=> $b['_sort_rx'];
            if ($rx !== 0) {
                return $rx;
            }
            return $a['id'] <=> $b['id'];
        });

        $cleanAlerts = array_map(function ($row) {
            unset($row['_sort_weight'], $row['_sort_rx']);
            return $row;
        }, $allFlagged);

        return [
            'counts' => [
                'total' => $totalFlaggedCount,
                'high_power' => $highPowerCount,
                'los_down' => $losDownCount,
                'fat_down' => $fatDownCount,
                'pon_los' => $ponLosCount,
                'critical' => $criticalCount,
            ],
            'alerts' => array_values($cleanAlerts),
        ];
    }

    // -------------------------------------------------------------------------
    // KYC Installation Queue & Area Topology Context
    // -------------------------------------------------------------------------

    private function serializeInstallJob(Subscriber $sub): array
    {
        $sub->loadMissing(['plan', 'zone', 'kyc', 'assignedEngineer', 'oltOnus.odb']);
        $planPrice = (float) ($sub->plan?->monthly_price ?? $sub->monthly_price ?? 0);
        $gstPct = (float) ($sub->plan?->gst_percentage ?? 18);
        $gstAmount = round($planPrice * ($gstPct / 100), 2);
        $installFee = (float) ($sub->kyc?->installation_charges ?? 0);
        $securityDeposit = (float) ($sub->kyc?->security_deposit ?? 0);
        $totalPayable = round($planPrice + $gstAmount + $installFee + $securityDeposit, 2);

        $latestTicket = Ticket::where('subscriber_id', $sub->id)
            ->where('category', 'installation')
            ->latest('id')
            ->first();

        $paidAmount = (float) Payment::where('subscriber_id', $sub->id)->sum('amount');
        $onu = $sub->oltOnus->first();

        $kyc = $sub->kyc;
        return [
            'subscriber_id' => (int) $sub->id,
            'ticket_id' => $latestTicket?->id ? (int) $latestTicket->id : null,
            'ticket_status' => $latestTicket?->status,
            'caf_number' => $kyc?->caf_number,
            'full_name' => $sub->full_name ?: $sub->username,
            'fathers_name' => $sub->fathers_name,
            'dob' => $kyc?->dob,
            'gender' => $kyc?->gender,
            'nationality' => $kyc?->nationality,
            'occupation' => $kyc?->occupation,
            'company_name' => $kyc?->company_name,
            'phone' => $sub->phone,
            'alternate_mobile' => $kyc?->alternate_mobile,
            'email' => $sub->email,
            'national_id' => $sub->national_id,
            'identity_proof_type' => $kyc?->identity_proof_type,
            'identity_proof_number' => $kyc?->identity_proof_number ?: $sub->national_id,
            'address_proof_type' => $kyc?->address_proof_type,
            'address_proof_number' => $kyc?->address_proof_number,
            'customer_photo_url' => $kyc?->customer_photo ? asset('storage/' . $kyc->customer_photo) : null,
            'identity_proof_front_url' => $kyc?->identity_proof_front ? asset('storage/' . $kyc->identity_proof_front) : null,
            'identity_proof_back_url' => $kyc?->identity_proof_back ? asset('storage/' . $kyc->identity_proof_back) : null,
            'address_proof_document_url' => $kyc?->address_proof_document ? asset('storage/' . $kyc->address_proof_document) : null,
            'building' => $sub->building,
            'address' => $sub->address,
            'landmark' => $kyc?->landmark,
            'area' => $sub->area,
            'district' => $sub->district,
            'state' => $sub->state,
            'pin_code' => $kyc?->pin_code,
            'permanent_address_same' => $kyc ? (bool) $kyc->permanent_address_same : true,
            'perm_house_no' => $kyc?->perm_house_no,
            'perm_street' => $kyc?->perm_street,
            'perm_city' => $kyc?->perm_city,
            'perm_district' => $kyc?->perm_district,
            'perm_state' => $kyc?->perm_state,
            'perm_pin_code' => $kyc?->perm_pin_code,
            'billing_name' => $kyc?->billing_name,
            'gst_number' => $kyc?->gst_number,
            'zone_id' => $sub->zone_id ? (int) $sub->zone_id : null,
            'zone_name' => $sub->zone?->name ?: $sub->area,
            'gps_coordinates' => $kyc?->gps_coordinates ?: (($sub->latitude !== null && $sub->longitude !== null) ? sprintf('%.6f, %.6f', (float) $sub->latitude, (float) $sub->longitude) : null),
            'latitude' => $sub->latitude !== null ? (float) $sub->latitude : null,
            'longitude' => $sub->longitude !== null ? (float) $sub->longitude : null,
            'gps_accuracy_m' => $sub->gps_accuracy_m !== null ? (float) $sub->gps_accuracy_m : null,
            'gps_locked_at' => $sub->gps_locked_at?->toIso8601String(),
            'google_maps_url' => ($sub->latitude !== null && $sub->longitude !== null)
                ? ('https://maps.google.com/?q=' . (float) $sub->latitude . ',' . (float) $sub->longitude)
                : null,
            'connection_type' => $sub->connection_type ?: 'Optical Fiber',
            'status' => $sub->status,
            'plan_id' => $sub->plan_id ? (int) $sub->plan_id : null,
            'plan_name' => $sub->plan?->plan_name ?? $sub->plan_name,
            'plan_price' => $planPrice,
            'gst_percentage' => $gstPct,
            'gst_amount' => $gstAmount,
            'installation_charges' => $installFee,
            'security_deposit' => $securityDeposit,
            'total_payable' => $totalPayable,
            'paid_amount' => $paidAmount,
            'payment_status' => ($totalPayable > 0 && $paidAmount >= $totalPayable) ? 'paid' : 'unpaid',
            'assigned_engineer_id' => $sub->assigned_engineer_id ? (int) $sub->assigned_engineer_id : null,
            'assigned_engineer_name' => $sub->assignedEngineer?->full_name ?: $sub->assignedEngineer?->username,
            'happy_code' => $sub->happy_code,
            'notes' => $sub->notes,
            'kyc_submitted_at' => $sub->kyc_submitted_at?->toIso8601String() ?? $sub->created_at?->toIso8601String(),
            'installed_at' => $sub->installed_at?->toIso8601String(),
            'ont_serial' => $onu?->serial_number,
            'odb_id' => $onu?->odb_id ? (int) $onu->odb_id : null,
            'odb_code' => $onu?->odb?->name,
            'odb_port' => $onu?->odb_port ? (int) $onu->odb_port : null,
        ];
    }

    public function installations(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $requestedZone = $request->filled('zone_id') ? $request->integer('zone_id') : null;
        $zoneIds = $this->resolveZoneScope($user, $requestedZone);
        $statusFilter = $request->query('status', 'pending');

        $query = Subscriber::with(['plan', 'zone', 'kyc', 'assignedEngineer', 'oltOnus.odb'])
            ->when(!$user->is_admin, function ($q) use ($zoneIds, $user) {
                $q->where(function ($subQ) use ($zoneIds, $user) {
                    $subQ->where('assigned_engineer_id', $user->id);
                    if (!empty($zoneIds)) {
                        $subQ->orWhereIn('zone_id', $zoneIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q);

        if ($statusFilter === 'pending') {
            $query->where('status', 'Not Activated');
        } elseif ($statusFilter === 'installed') {
            $query->whereNotNull('installed_at');
        }

        if ($request->filled('q')) {
            $qStr = trim((string) $request->query('q'));
            $query->where(function ($sq) use ($qStr) {
                $sq->where('full_name', 'like', "%{$qStr}%")
                    ->orWhere('phone', 'like', "%{$qStr}%")
                    ->orWhere('address', 'like', "%{$qStr}%")
                    ->orWhereHas('kyc', fn ($kq) => $kq->where('caf_number', 'like', "%{$qStr}%"));
            });
        }

        $jobs = $query->orderByDesc('kyc_submitted_at')->orderByDesc('id')->limit(100)->get();

        return response()->json([
            'status' => 'ok',
            'count' => $jobs->count(),
            'installations' => $jobs->map(fn ($s) => $this->serializeInstallJob($s))->values(),
        ]);
    }

    public function installContext(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $allowedZoneIds = $this->allowedZoneIds($user);
        $zones = OltZone::whereIn('id', $allowedZoneIds)->orderBy('district')->orderBy('name')->get();
        $requestedZone = $request->filled('zone_id') ? $request->integer('zone_id') : null;
        $selectedZoneId = ($requestedZone && in_array($requestedZone, $allowedZoneIds, true))
            ? $requestedZone
            : null;
        $includeAllOlts = $request->boolean('include_all_olts', false) || $selectedZoneId === null;

        $scopeZoneIds = $selectedZoneId ? [$selectedZoneId] : $allowedZoneIds;

        // Supports multiple OLTs per engineer (direct olt_user assignments + assigned zones / districts)
        $oltIds = $this->allowedOltIds($user, $selectedZoneId, $includeAllOlts);
        $olts = !empty($oltIds)
            ? Olt::with([
                'ports' => fn ($q) => $q->orderBy('name'),
                'zone',
            ])->whereIn('id', $oltIds)->orderBy('name')->get()
            : collect();

        $allOdbs = !empty($oltIds)
            ? OltOdb::with([
                'zone',
                'ponPort',
                'parent.ponPort',
                'onus' => fn ($q) => $q->where('removal_pending', false),
            ])->whereIn('olt_id', $oltIds)->orderBy('name')->get()
            : collect();

        $occupiedCounts = [];
        $customerCounts = [];
        foreach ($allOdbs as $odb) {
            $summary = $odb->feasibilitySummary();
            $occupiedCounts[$odb->id] = (int) ($summary['used'] + $summary['reserved'] + $summary['faulty']);
            $customerCounts[$odb->id] = (int) $summary['used'];
        }

        $serializedOlts = $olts->map(function (Olt $olt) use ($allOdbs, $occupiedCounts, $customerCounts) {
            $oltOdbs = $allOdbs->where('olt_id', $olt->id);
            $primaries = $oltOdbs->where('splitter_role', 'primary')
                ->sortBy(fn (OltOdb $pr) => sprintf('%06d-%06d', (int) ($pr->ponPort?->port_number ?? 999999), (int) $pr->id))
                ->values();
            $secondaries = $oltOdbs->filter(fn ($o) => $o->splitter_role !== 'primary')->values();
            $sortedPorts = $olt->ports->sortBy(fn ($p) => sprintf('%06d-%06d', (int) $p->port_number, (int) $p->id))->values();

            $summarizeFat = fn (OltOdb $fat) => $this->serializeFatSummary(
                $fat,
                (int) ($occupiedCounts[$fat->id] ?? 0),
                (int) ($customerCounts[$fat->id] ?? 0)
            );

            return [
                'id' => (int) $olt->id,
                'name' => $olt->name,
                'ip_address' => $olt->ip_address,
                'vendor' => $olt->vendor,
                'hardware_model' => $olt->hardware_model,
                'status' => $olt->status,
                'zone_id' => $olt->zone_id ? (int) $olt->zone_id : null,
                'zone_name' => $olt->zone?->name,
                'district' => $olt->zone?->district ?: $olt->zone?->city,
                'pon_port_capacity' => (int) ($olt->pon_port_capacity ?: 16),
                'ports' => $sortedPorts->map(function ($p) use ($primaries, $secondaries, $customerCounts) {
                    $normP = $this->normalizePon((string) $p->name);
                    $portPrims = $primaries->filter(fn (OltOdb $pr) => (int) $pr->pon_port_id === (int) $p->id
                        || ($normP !== '' && $this->normalizePon((string) $this->resolveOdbPonPort($pr)) === $normP));
                    $portPrim = $portPrims->first();
                    $portPrimIds = $portPrims->pluck('id')->all();
                    $portFats = $secondaries->filter(fn (OltOdb $f) => in_array((int) $f->parent_id, $portPrimIds, true)
                        || (empty($f->parent_id) && ((int) $f->pon_port_id === (int) $p->id
                            || ($normP !== '' && $this->normalizePon((string) $this->resolveOdbPonPort($f)) === $normP))));
                    $connectedCustomers = $portFats->sum(fn (OltOdb $f) => (int) ($customerCounts[$f->id] ?? 0));
                    $totalDrops = $portFats->sum(fn (OltOdb $f) => $this->odbCapacity($f));

                    return [
                        'id' => (int) $p->id,
                        'port_number' => $p->port_number,
                        'name' => $p->name,
                        'display_name' => $p->display_name ?: $p->name,
                        'onu_count' => (int) ($p->authorized_onus ?? 0),
                        'active_count' => max(0, (int) ($p->authorized_onus ?? 0) - (int) ($p->offline_onus ?? 0)),
                        'tx_power' => $p->tx_power,
                        'primary_id' => $portPrim ? (int) $portPrim->id : null,
                        'primary_code' => $portPrim?->name,
                        'fats_count' => $portFats->count(),
                        'connected_customers_count' => (int) $connectedCustomers,
                        'total_drop_ports' => (int) $totalDrops,
                    ];
                })->values(),
                'primaries' => $primaries->map(function (OltOdb $prim) use ($secondaries, $customerCounts, $summarizeFat) {
                    $fats = $secondaries->filter(fn ($f) => (int) $f->parent_id === (int) $prim->id)->values();
                    $connectedCustomers = (int) $fats->sum(fn (OltOdb $f) => (int) ($customerCounts[$f->id] ?? 0));
                    $totalDrops = (int) $fats->sum(fn (OltOdb $f) => $this->odbCapacity($f));
                    $freeDrops = (int) $fats->sum(fn (OltOdb $f) => max(0, $this->odbCapacity($f) - (int) ($occupiedCounts[$f->id] ?? 0)));

                    return [
                        'id' => (int) $prim->id,
                        'code' => $prim->name,
                        'name' => $prim->fat_name ?: $prim->name,
                        'pon_port' => $this->resolveOdbPonPort($prim),
                        'pon_port_number' => $prim->ponPort ? (int) $prim->ponPort->port_number : null,
                        'olt_port_id' => $prim->pon_port_id ? (int) $prim->pon_port_id : null,
                        'split_ratio' => $prim->splitter_type ?: ('1:' . ($prim->total_ports ?: 16)),
                        'total_ports' => (int) ($prim->total_ports ?: 16),
                        'fats_count' => $fats->count(),
                        'connected_customers_count' => $connectedCustomers,
                        'total_drop_ports' => $totalDrops,
                        'free_drop_ports' => $freeDrops,
                        'location' => $prim->fat_location ?: $prim->location_notes,
                        'fats' => $fats->map($summarizeFat)->values(),
                    ];
                })->values(),
                'orphan_fats' => $secondaries->filter(fn ($f) => empty($f->parent_id))
                    ->map($summarizeFat)->values(),
            ];
        })->values();

        // Customer-facing Wireless Access Points filtered by Zone (excludes backhaul-only Wireless PTP links)
        $apsQuery = Device::where(function ($q) {
            $q->where('connection_type', 'Wireless')
                ->orWhere('device_type', 'like', '%Wireless%')
                ->orWhere('device_type', 'like', '%AP%')
                ->orWhereNotNull('ssid');
        })->where(function ($q) {
            $q->whereNull('device_type')
                ->orWhere('device_type', '!=', 'Wireless PTP');
        });
        if (!empty($scopeZoneIds)) {
            $apsQuery->where(function ($q) use ($scopeZoneIds) {
                $q->whereIn('zone_id', $scopeZoneIds)->orWhereNull('zone_id');
            });
        }
        $wirelessAps = $apsQuery->orderBy('name')->get()->map(fn ($d) => [
            'id' => (int) $d->id,
            'name' => $d->name,
            'ip_address' => $d->ip_address,
            'mac_address' => $d->mac_address,
            'vendor' => $d->vendor,
            'device_type' => $d->device_type,
            'location' => $d->location,
            'ssid' => $d->ssid,
            'frequency' => $d->frequency,
            'zone_id' => $d->zone_id ? (int) $d->zone_id : null,
            'status' => $d->status ?: 'unknown',
        ])->values();

        $unprovisionedOnus = !empty($oltIds)
            ? OltDiscoveredOnu::whereIn('olt_id', $oltIds)
                ->where('status', 'unauthorized')
                ->orderBy('pon_port')
                ->orderBy('serial_number')
                ->get(['id', 'olt_id', 'pon_port', 'serial_number', 'vendor', 'signal_strength', 'rx_power', 'onu_model', 'oper_status'])
            : collect();

        $plans = Plan::where('is_active', true)->orderBy('monthly_price')->get()->map(function ($p) {
            $base = (float) ($p->monthly_price ?? 0);
            $gst = (float) ($p->gst_percentage ?? 18);
            return [
                'id' => (int) $p->id,
                'plan_name' => $p->plan_name,
                'category' => $p->category,
                'download_mbps' => (float) $p->download_mbps,
                'upload_mbps' => (float) $p->upload_mbps,
                'monthly_price' => $base,
                'gst_percentage' => $gst,
                'total_price' => round($base * (1 + $gst / 100), 2),
                'duration_months' => (int) ($p->duration_months ?: 1),
            ];
        })->values();

        $routers = MikrotikRouter::where('is_active', true)->orderBy('name')->get(['id', 'name', 'ip_address']);
        $vlans = OltVlanProfile::orderBy('vlan_id')->get(['id', 'vlan_id', 'name', 'service_type', 'is_default']);
        $qosProfiles = OltTcontProfile::orderBy('eir_kbps')->get(['id', 'name', 'olt_profile_name', 'direction', 'eir_kbps', 'is_default']);
        $pg = $this->paymentSettings();

        return response()->json([
            'status' => 'ok',
            'selected_zone_id' => $selectedZoneId,
            'zones' => $zones->map(fn ($z) => [
                'id' => (int) $z->id,
                'name' => $z->name,
                'code' => $z->code,
                'city' => $z->city,
                'district' => $z->district ?: $z->city,
                'default_vlan' => $z->default_vlan ? (int) $z->default_vlan : null,
            ])->values(),
            'olts' => $serializedOlts,
            'wireless_aps' => $wirelessAps,
            'unprovisioned_onus' => $unprovisionedOnus,
            'plans' => $plans,
            'routers' => $routers,
            'vlans' => $vlans,
            'qos_profiles' => $qosProfiles,
            'gateways' => $pg['active'],
            'olt_write_mode' => OltSettings::isLive() ? 'live' : 'dry_run',
        ]);
    }

    private function resolveOdbPonPort(?OltOdb $odb): ?string
    {
        if (!$odb) {
            return null;
        }
        $odb->loadMissing('ponPort', 'parent.ponPort');
        return $odb->ponPort?->name ?? $odb->parent?->ponPort?->name;
    }

    private function odbCapacity(OltOdb $odb): int
    {
        if ((int) $odb->total_ports > 0) {
            return (int) $odb->total_ports;
        }
        if (preg_match('/1:(\d+)/', (string) $odb->splitter_type, $m)) {
            return (int) $m[1];
        }
        return 8;
    }

    private function serializeFatSummary(OltOdb $odb, int $usedCount, ?int $customerCount = null): array
    {
        $total = $this->odbCapacity($odb);
        $budget = $odb->opticalBudget();
        $customers = $customerCount ?? $usedCount;
        return [
            'id' => (int) $odb->id,
            'olt_id' => (int) $odb->olt_id,
            'parent_odb_id' => $odb->parent_id ? (int) $odb->parent_id : null,
            'parent_port' => $odb->parent_port ? (int) $odb->parent_port : null,
            'olt_port_id' => $odb->pon_port_id ? (int) $odb->pon_port_id : null,
            'pon_port' => $this->resolveOdbPonPort($odb),
            'zone_id' => $odb->zone_id ? (int) $odb->zone_id : null,
            'code' => $odb->name,
            'name' => $odb->fat_name ?: $odb->name,
            'split_ratio' => $odb->splitter_type ?: ('1:' . $total),
            'total_ports' => $total,
            'used_ports' => $usedCount,
            'connected_customers_count' => $customers,
            'free_ports' => max(0, $total - $usedCount),
            'input_power_dbm' => isset($budget['estimated_output_dbm']) ? (float) $budget['estimated_output_dbm'] : null,
            'location' => $odb->fat_location ?: $odb->location_notes,
            'latitude' => $odb->latitude !== null ? (float) $odb->latitude : null,
            'longitude' => $odb->longitude !== null ? (float) $odb->longitude : null,
            'gps_accuracy_m' => $odb->gps_accuracy_m !== null ? (float) $odb->gps_accuracy_m : null,
            'gps_locked_at' => $odb->gps_locked_at?->toIso8601String(),
            'google_maps_url' => ($odb->latitude !== null && $odb->longitude !== null)
                ? ('https://maps.google.com/?q=' . (float) $odb->latitude . ',' . (float) $odb->longitude)
                : null,
        ];
    }

    private function resolveOnuStatusMeta(OltDiscoveredOnu $onu): array
    {
        $op = strtolower((string) ($onu->oper_status ?? ''));
        $admin = strtolower((string) ($onu->admin_status ?? 'enabled'));
        $reasonRaw = trim((string) ($onu->offline_reason ?? ''));

        if ($admin === 'disabled' || $op === 'disabled') {
            $isUp = false;
            $code = 'DOWN_DISABLED';
            $label = 'Down (Disabled)';
            $reason = $reasonRaw !== '' ? $reasonRaw : 'Administratively disabled';
        } elseif ($onu->dying_gasp || $op === 'power_fail' || str_contains(strtolower($reasonRaw), 'gasp')) {
            $isUp = false;
            $code = 'DOWN_GASP';
            $label = 'Down (Dying Gasp)';
            $reason = $reasonRaw !== '' ? $reasonRaw : 'Power failure (Dying Gasp)';
        } elseif ($op === 'inactive' || str_contains(strtolower($reasonRaw), 'inactive')) {
            $isUp = false;
            $code = 'DOWN_INACT';
            $label = 'Down Inactive';
            $reason = $reasonRaw !== '' ? $reasonRaw : 'ONT PLOAM Inactive';
        } elseif ($onu->los_alarm || $op === 'los' || $op === 'offline' || $op === 'down') {
            $isUp = false;
            $code = 'DOWN_LOS';
            $label = 'Down (LOS)';
            $reason = $reasonRaw !== '' ? $reasonRaw : 'Loss of Signal (LOS)';
        } elseif (in_array($op, ['online', 'up', 'active', 'working'], true)) {
            $isUp = true;
            $code = 'UP';
            $label = 'UP';
            $reason = null;
        } else {
            $isUp = false;
            $code = 'DOWN';
            $label = $op !== '' ? 'Down (' . ucfirst($op) . ')' : 'Down';
            $reason = $reasonRaw !== '' ? $reasonRaw : 'Offline';
        }

        $formatElapsed = function ($dt): ?string {
            if (!$dt) {
                return null;
            }
            $ts = $dt instanceof \Carbon\CarbonInterface ? $dt : \Carbon\Carbon::parse($dt);
            $mins = max(0, (int) $ts->diffInMinutes(now()));
            if ($mins < 1) {
                return 'just now';
            }
            if ($mins < 60) {
                return $mins . 'm';
            }
            $hours = intdiv($mins, 60);
            $remM = $mins % 60;
            if ($hours < 24) {
                return $remM > 0 ? "{$hours}h {$remM}m" : "{$hours}h";
            }
            $days = intdiv($hours, 24);
            $remH = $hours % 24;
            return $remH > 0 ? "{$days}d {$remH}h" : "{$days}d";
        };

        $lastOnline = $onu->last_online_at;
        $lastOffline = $onu->last_offline_at;
        if ($isUp) {
            $ref = $lastOnline ?: ($onu->authorized_at ?: $onu->updated_at);
            $elapsed = $formatElapsed($ref);
            $durationText = $elapsed ? "Online • {$elapsed} (since " . \Carbon\Carbon::parse($ref)->format('d M H:i') . ')' : 'Online';
        } else {
            $ref = $lastOffline ?: ($lastOnline ?: $onu->updated_at);
            $elapsed = $formatElapsed($ref);
            $durationText = $elapsed ? "Down {$elapsed} (since " . \Carbon\Carbon::parse($ref)->format('d M H:i') . ')' : 'Down (time unknown)';
        }

        return [
            'is_up' => $isUp,
            'status_code' => $code,
            'status_label' => $label,
            'offline_reason' => $reason,
            'last_offline_at' => $lastOffline ? \Carbon\Carbon::parse($lastOffline)->toIso8601String() : null,
            'last_online_at' => $lastOnline ? \Carbon\Carbon::parse($lastOnline)->toIso8601String() : null,
            'status_duration' => $durationText,
            'link_status' => $isUp ? 'UP' : 'DOWN',
        ];
    }

    public function fatPorts(Request $request, OltOdb $odb): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $odb->loadMissing('olt', 'ponPort', 'parent.ponPort');
        $allowed = $this->allowedZoneIds($user);
        $effectiveZone = $odb->zone_id ?: $odb->olt?->zone_id;
        if (!$user->is_admin && $effectiveZone && !in_array((int) $effectiveZone, $allowed, true)) {
            return response()->json(['status' => 'error', 'message' => 'FAT box is outside your assigned service area.'], 403);
        }

        $total = $this->odbCapacity($odb);
        $odbPon = $this->resolveOdbPonPort($odb);
        $occupants = OltDiscoveredOnu::with('subscriber')
            ->where('odb_id', $odb->id)
            ->where('removal_pending', false)
            ->get()
            ->keyBy(fn ($onu) => (int) $onu->odb_port);

        $slots = [];
        for ($i = 1; $i <= $total; $i++) {
            $onu = $occupants->get($i);
            $metaState = $odb->portState($i);
            $state = $onu ? 'occupied' : ($metaState !== 'free' ? $metaState : 'free');
            $sub = $onu?->subscriber;
            if ($onu && !$sub && !empty($onu->serial_number)) {
                $sub = AcsDevice::where('serial_number', $onu->serial_number)
                    ->whereNotNull('subscriber_id')
                    ->with('subscriber')
                    ->first()?->subscriber;
            }
            $meta = $onu ? $this->resolveOnuStatusMeta($onu) : null;
            $slots[] = [
                'port' => $i,
                'port_code' => $odb->portCode($i),
                'label' => $odb->portLabel($i),
                'state' => $state,
                'onu_id' => $onu ? (int) $onu->id : null,
                'ont_id' => $onu?->ont_id ? (int) $onu->ont_id : null,
                'pon_port' => $onu?->pon_port ?: $odbPon,
                'onu_model' => $onu?->onu_model,
                'subscriber_id' => $sub ? (int) $sub->id : ($onu?->subscriber_id ? (int) $onu->subscriber_id : null),
                'subscriber_name' => $sub?->full_name ?: ($sub?->username ?: ($onu?->name ?: null)),
                'subscriber_phone' => $sub?->phone,
                'serial_number' => $onu?->serial_number,
                'rx_power' => $onu?->rx_power ?: $onu?->signal_strength,
                'tx_power' => $onu?->tx_power,
                'oper_status' => $onu?->oper_status,
                'link_status' => $meta ? $meta['link_status'] : null,
                'status_code' => $meta ? $meta['status_code'] : null,
                'status_label' => $meta ? $meta['status_label'] : null,
                'offline_reason' => $meta ? $meta['offline_reason'] : null,
                'last_offline_at' => $meta ? $meta['last_offline_at'] : null,
                'last_online_at' => $meta ? $meta['last_online_at'] : null,
                'status_duration' => $meta ? $meta['status_duration'] : null,
            ];
        }

        $feasibility = $odb->feasibilitySummary();
        return response()->json([
            'status' => 'ok',
            'fat' => [
                'id' => (int) $odb->id,
                'olt_name' => $odb->olt?->name,
                'code' => $odb->name,
                'name' => $odb->fat_name ?: $odb->name,
                'pon_port' => $odbPon,
                'pon_port_number' => $odb->ponPort ? (int) $odb->ponPort->port_number : null,
                'split_ratio' => $odb->splitter_type ?: ('1:' . $total),
                'total_ports' => $total,
                'connected_customers_count' => (int) ($feasibility['used'] ?? 0),
                'location' => $odb->fat_location ?: $odb->location_notes,
                'latitude' => $odb->latitude !== null ? (float) $odb->latitude : null,
                'longitude' => $odb->longitude !== null ? (float) $odb->longitude : null,
                'gps_accuracy_m' => $odb->gps_accuracy_m !== null ? (float) $odb->gps_accuracy_m : null,
                'gps_locked_at' => $odb->gps_locked_at?->toIso8601String(),
                'google_maps_url' => ($odb->latitude !== null && $odb->longitude !== null)
                    ? ('https://maps.google.com/?q=' . (float) $odb->latitude . ',' . (float) $odb->longitude)
                    : null,
                'feasibility' => $feasibility,
                'budget' => $odb->opticalBudget(),
                'slots' => $slots,
            ],
        ]);
    }

    public function updateFatLocation(Request $request, OltOdb $odb): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $odb->loadMissing('olt', 'ponPort', 'parent.ponPort');
        $allowed = $this->allowedZoneIds($user);
        $allowedOlts = $this->allowedOltIds($user, null, true);
        $effectiveZone = $odb->zone_id ?: $odb->olt?->zone_id;
        $hasAccess = $user->is_admin
            || ($odb->olt_id && in_array((int) $odb->olt_id, $allowedOlts, true))
            || ($effectiveZone && in_array((int) $effectiveZone, $allowed, true));
        if (!$hasAccess) {
            return response()->json(['status' => 'error', 'message' => 'FAT box is outside your assigned OLT / zone scope.'], 403);
        }

        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy_m' => 'required|numeric|min:0.01|max:500',
            'fat_location' => 'nullable|string|max:255',
            'location_notes' => 'nullable|string|max:255',
        ]);

        $accuracy = round((float) $data['accuracy_m'], 2);
        if ($accuracy > 4.0) {
            return response()->json([
                'status' => 'error',
                'message' => "GPS accuracy must be 4.0 meters or better (current: {$accuracy}m). Wait for tighter GNSS satellite lock before saving.",
            ], 422);
        }

        $lat = round((float) $data['latitude'], 7);
        $lng = round((float) $data['longitude'], 7);
        $landmark = trim((string) ($data['fat_location'] ?? ''));
        $notes = trim((string) ($data['location_notes'] ?? ''));

        $updates = [
            'latitude' => $lat,
            'longitude' => $lng,
            'gps_accuracy_m' => $accuracy,
            'gps_locked_at' => now(),
            'gps_locked_by' => $user->id,
        ];
        if ($landmark !== '') {
            $updates['fat_location'] = $landmark;
        } elseif (empty($odb->fat_location)) {
            $updates['fat_location'] = sprintf('GPS %.6f, %.6f (±%.1fm)', $lat, $lng, $accuracy);
        }
        if ($notes !== '') {
            $updates['location_notes'] = $notes;
        }

        $odb->update($updates);
        $odb->refresh();
        $this->recordEmployeeGpsPoint($user, $lat, $lng, $accuracy, 'fat_gps', "Pinned FAT {$odb->name}");
        $feasibility = $odb->feasibilitySummary();
        AuditLog::log('ODN', 'Update FAT Location', "Pinned FAT {$odb->name} at {$lat}, {$lng} (±{$accuracy}m) via Field App.");

        return response()->json([
            'status' => 'ok',
            'message' => sprintf('FAT %s location locked (±%.2fm).', $odb->name, $accuracy),
            'fat' => $this->serializeFatSummary($odb, (int) ($feasibility['used'] ?? 0)),
        ]);
    }

    public function linkOnuSubscriber(Request $request, OltDiscoveredOnu $onu): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'subscriber_id' => 'required|exists:subscribers,id',
        ]);
        $subscriber = Subscriber::findOrFail($data['subscriber_id']);
        $allowed = $this->allowedZoneIds($user);
        if (!$user->is_admin && $subscriber->zone_id && !in_array((int) $subscriber->zone_id, $allowed, true)) {
            return response()->json(['status' => 'error', 'message' => 'Subscriber is outside your assigned service area.'], 403);
        }
        $onu->update([
            'subscriber_id' => $subscriber->id,
            'name' => $onu->name ?: ($subscriber->full_name ?: $subscriber->username),
            'zone_id' => $onu->zone_id ?: $subscriber->zone_id,
            'removal_pending' => false,
        ]);

        $provSvc = app(\App\Services\SubscriberRouterProvisioningService::class);
        $provRes = $provSvc->assignSubscriberToOnu($onu->fresh(), (int) $subscriber->id, [
            'skip_onu_update'   => true,
            'preserve_onu_name' => true,
        ]);
        $note = $provSvc->formatResultNote($provRes);

        AuditLog::log('OLT', 'Link ONU Subscriber', "Linked ONU {$onu->serial_number} to {$subscriber->full_name} via Field App.");

        return response()->json([
            'status' => 'ok',
            'message' => 'Customer linked to ONT/FAT port successfully.' . ($note !== '' ? " {$note}" : ''),
            'subscriber_id' => (int) $subscriber->id,
            'subscriber_name' => $subscriber->full_name ?: $subscriber->username,
            'subscriber_phone' => $subscriber->phone,
            'router_replaced' => (bool) ($provRes['replaced'] ?? false),
            'replaced_serials' => $provRes['replaced_serials'] ?? [],
            'acs_provision_status' => $provRes['provision']['status'] ?? null,
        ]);
    }

    // -------------------------------------------------------------------------
    // Live Unprovisioned ONT Detection on Selected OLT
    // -------------------------------------------------------------------------

    private function normalizeOntSerial(string $raw): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($raw)));
        // Convert 16-char ASCII-hex vendor prefix (e.g. 414C434Cxxxxxxxx -> ALCLxxxxxxxx)
        if (strlen($clean) === 16 && ctype_xdigit($clean)) {
            $vendorHex = substr($clean, 0, 8);
            $ascii = @hex2bin($vendorHex);
            if ($ascii !== false && preg_match('/^[A-Za-z0-9]{4}$/', $ascii)) {
                return strtoupper($ascii . substr($clean, 8));
            }
        }
        return $clean;
    }

    private function normalizePon(string $pon): string
    {
        return strtoupper(trim(str_replace(['gpon ', 'GPON ', 'pon '], '', $pon)));
    }

    public function unprovisionedOnts(Request $request, Olt $olt): JsonResponse
    {
        $request->merge(['serial_number' => $request->query('serial_number', '')]);
        return $this->checkUnprovisionedOnt($request, $olt);
    }

    public function checkUnprovisionedOnt(Request $request, Olt $olt): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $allowedOlts = $this->allowedOltIds($user, null, true);
        if (!$user->is_admin && !in_array((int) $olt->id, $allowedOlts, true)) {
            return response()->json(['status' => 'error', 'message' => 'OLT does not belong to your assigned OLTs / Districts.'], 403);
        }

        $inputSerial = $this->normalizeOntSerial((string) $request->input('serial_number', ''));
        $odb = $request->filled('odb_id') ? OltOdb::find($request->integer('odb_id')) : null;
        $primaryOdb = $request->filled('primary_id') ? OltOdb::find($request->integer('primary_id')) : $odb?->parent;
        $targetPon = trim((string) ($request->input('pon_port') ?: $this->resolveOdbPonPort($odb) ?: $this->resolveOdbPonPort($primaryOdb)));
        $filterByPon = $request->boolean('filter_by_pon', $targetPon !== '');
        $forceLive = $request->boolean('force_live_probe', true);

        $liveReachable = false;
        $source = 'cached_olt_db';
        $probeError = null;
        $liveUnprovisioned = [];

        if ($forceLive) {
            $driver = $this->oltService->driverFor($olt);
            $cmds = [];
            $syncBundle = $driver->getSyncBundleCommands();
            if (!empty($syncBundle['unprovisioned'])) {
                $cmds['unprovisioned'] = $syncBundle['unprovisioned'];
            }
            if (!empty($cmds)) {
                $batch = $this->oltService->executeBatch($olt, $cmds, ['source' => 'mobile-unprov-check']);
                if (!empty($batch['success'])) {
                    $liveReachable = true;
                    $source = !empty($batch['simulated']) ? 'live_simulated_olt' : 'live_olt';
                    $parsed = $driver->parseDiscoveredOnus($batch['outputs']['unprovisioned'] ?? '');
                    foreach ($parsed as $row) {
                        $normSerial = $this->normalizeOntSerial((string) ($row['serial_number'] ?? ''));
                        if ($normSerial === '') {
                            continue;
                        }
                        $existing = OltDiscoveredOnu::where('olt_id', $olt->id)
                            ->whereRaw("UPPER(REPLACE(serial_number, ':', '')) = ?", [$normSerial])
                            ->first();
                        if ($existing) {
                            if ($existing->status !== 'authorized') {
                                $existing->update([
                                    'pon_port' => $row['pon_port'],
                                    'vendor' => $row['vendor'] ?? substr($normSerial, 0, 4),
                                    'oper_status' => 'online',
                                    'signal_strength' => $row['signal_strength'] ?? $existing->signal_strength,
                                ]);
                            }
                        } else {
                            $existing = OltDiscoveredOnu::create([
                                'olt_id' => $olt->id,
                                'pon_port' => $row['pon_port'],
                                'serial_number' => $normSerial,
                                'vendor' => $row['vendor'] ?? substr($normSerial, 0, 4),
                                'signal_strength' => $row['signal_strength'] ?? 'N/A',
                                'status' => 'unauthorized',
                                'oper_status' => 'online',
                            ]);
                        }
                        $liveUnprovisioned[] = [
                            'id' => (int) $existing->id,
                            'olt_id' => (int) $olt->id,
                            'pon_port' => $row['pon_port'],
                            'serial_number' => $normSerial,
                            'vendor' => $row['vendor'] ?? substr($normSerial, 0, 4),
                            'signal_strength' => $row['signal_strength'] ?? $existing->signal_strength,
                            'rx_power' => $existing->rx_power,
                            'status' => $existing->status,
                            'oper_status' => 'online',
                            'live_verified' => true,
                        ];
                    }
                } else {
                    $probeError = $batch['error'] ?? 'OLT unreachable over SSH/Telnet';
                }
            }
        }

        $allCachedUnprov = OltDiscoveredOnu::where('olt_id', $olt->id)
            ->where('status', 'unauthorized')
            ->orderBy('pon_port')
            ->orderBy('serial_number')
            ->get()
            ->map(fn ($o) => [
                'id' => (int) $o->id,
                'olt_id' => (int) $olt->id,
                'pon_port' => $o->pon_port,
                'serial_number' => $this->normalizeOntSerial((string) $o->serial_number),
                'vendor' => $o->vendor,
                'signal_strength' => $o->signal_strength,
                'rx_power' => $o->rx_power,
                'status' => $o->status,
                'oper_status' => $o->oper_status ?: 'online',
                'live_verified' => collect($liveUnprovisioned)->contains('serial_number', $this->normalizeOntSerial((string) $o->serial_number)),
            ])->values()->all();

        $cachedUnprov = ($filterByPon && $targetPon !== '')
            ? collect($allCachedUnprov)->filter(
                fn ($o) => $this->normalizePon((string) ($o['pon_port'] ?? '')) === $this->normalizePon($targetPon)
            )->values()->all()
            : $allCachedUnprov;

        $scopeLabel = $primaryOdb
            ? "Primary {$primaryOdb->name}" . ($targetPon !== '' ? " ({$targetPon})" : '')
            : ($targetPon !== '' ? $targetPon : "OLT {$olt->name}");

        $matchState = 'list_only';
        $headline = count($cachedUnprov) . " unprovisioned ONT(s) detected on {$scopeLabel}.";
        $detectedOnt = null;
        $ponMatchesFat = null;
        $warning = null;

        if ($inputSerial !== '') {
            $matchUnprov = collect($cachedUnprov)->first(function ($item) use ($inputSerial) {
                $s = $item['serial_number'];
                return $s === $inputSerial || str_ends_with($s, $inputSerial) || str_contains($s, $inputSerial);
            });

            if ($matchUnprov) {
                $matchState = 'unprovisioned_connected';
                $detectedOnt = $matchUnprov;
                $headline = "Unprovisioned ONT {$matchUnprov['serial_number']} is connected on {$scopeLabel} of OLT {$olt->name}.";
                $odbPon = $this->resolveOdbPonPort($odb) ?: $targetPon;
                if (!empty($odbPon) && !empty($matchUnprov['pon_port'])) {
                    $ponMatchesFat = $this->normalizePon((string) $odbPon) === $this->normalizePon((string) $matchUnprov['pon_port']);
                    if (!$ponMatchesFat) {
                        $warning = "PON port mismatch: Selected Primary/FAT uses {$odbPon}, but this ONT is connected on {$matchUnprov['pon_port']}.";
                    }
                }
            } else {
                $otherPonUnprov = ($filterByPon && $targetPon !== '')
                    ? collect($allCachedUnprov)->first(function ($item) use ($inputSerial) {
                        $s = $item['serial_number'];
                        return $s === $inputSerial || str_ends_with($s, $inputSerial) || str_contains($s, $inputSerial);
                    })
                    : null;

                if ($otherPonUnprov) {
                    $matchState = 'wrong_pon_port';
                    $detectedOnt = $otherPonUnprov;
                    $ponMatchesFat = false;
                    $headline = "ONT {$otherPonUnprov['serial_number']} is connected on {$otherPonUnprov['pon_port']}, NOT on {$scopeLabel}.";
                    $warning = "PON port mismatch: Selected Primary uses {$targetPon}, while this ONT is on {$otherPonUnprov['pon_port']}.";
                } else {
                    $alreadyAuth = OltDiscoveredOnu::with('subscriber', 'odb')
                        ->where('olt_id', $olt->id)
                        ->where('status', 'authorized')
                        ->get()
                        ->first(function ($o) use ($inputSerial) {
                            $s = $this->normalizeOntSerial((string) $o->serial_number);
                            return $s === $inputSerial || str_ends_with($s, $inputSerial);
                        });

                    if ($alreadyAuth) {
                        $matchState = 'already_provisioned';
                        $detectedOnt = [
                            'id' => (int) $alreadyAuth->id,
                            'olt_id' => (int) $olt->id,
                            'pon_port' => $alreadyAuth->pon_port,
                            'serial_number' => $alreadyAuth->serial_number,
                            'vendor' => $alreadyAuth->vendor,
                            'rx_power' => $alreadyAuth->rx_power ?: $alreadyAuth->signal_strength,
                            'signal_strength' => $alreadyAuth->signal_strength ?: $alreadyAuth->rx_power,
                            'status' => $alreadyAuth->status,
                            'oper_status' => $alreadyAuth->oper_status,
                            'ont_id' => $alreadyAuth->ont_id,
                            'subscriber_id' => $alreadyAuth->subscriber_id ? (int) $alreadyAuth->subscriber_id : null,
                            'subscriber_name' => $alreadyAuth->subscriber?->full_name ?: $alreadyAuth->name,
                            'subscriber_phone' => $alreadyAuth->subscriber?->phone,
                            'odb_code' => $alreadyAuth->odb?->name,
                            'odb_port' => $alreadyAuth->odb_port,
                        ];
                        $headline = "ONT {$alreadyAuth->serial_number} is ALREADY provisioned on OLT {$olt->name} ({$alreadyAuth->pon_port}, ONT-ID {$alreadyAuth->ont_id}).";
                    } else {
                        $otherOltOnu = OltDiscoveredOnu::with('olt')
                            ->where('olt_id', '!=', $olt->id)
                            ->get()
                            ->first(function ($o) use ($inputSerial) {
                                $s = $this->normalizeOntSerial((string) $o->serial_number);
                                return $s === $inputSerial || str_ends_with($s, $inputSerial);
                            });

                        if ($otherOltOnu) {
                            $matchState = 'connected_other_olt';
                            $detectedOnt = [
                                'olt_id' => (int) $otherOltOnu->olt_id,
                                'olt_name' => $otherOltOnu->olt?->name,
                                'pon_port' => $otherOltOnu->pon_port,
                                'serial_number' => $otherOltOnu->serial_number,
                                'status' => $otherOltOnu->status,
                            ];
                            $headline = "ONT {$otherOltOnu->serial_number} was detected on OLT " . ($otherOltOnu->olt?->name ?: "#{$otherOltOnu->olt_id}") . " ({$otherOltOnu->pon_port}), not {$olt->name}.";
                            $warning = 'Verify fiber patch cord / selected OLT.';
                        } else {
                            $matchState = 'not_found';
                            $headline = $liveReachable
                                ? "Serial {$inputSerial} not yet seen on {$scopeLabel}."
                                : "Could not detect {$inputSerial} on {$scopeLabel} (OLT live probe offline; check optical power/patch cord).";
                        }
                    }
                }
            }
        }

        return response()->json([
            'status' => 'ok',
            'match_state' => $matchState,
            'headline' => $headline,
            'olt' => [
                'id' => (int) $olt->id,
                'name' => $olt->name,
                'ip_address' => $olt->ip_address,
                'zone_id' => $olt->zone_id ? (int) $olt->zone_id : null,
                'live_reachable' => $liveReachable,
                'source' => $source,
                'probe_error' => $probeError,
            ],
            'primary_pon_port' => $targetPon !== '' ? $targetPon : null,
            'detected_ont' => $detectedOnt,
            'pon_matches_fat' => $ponMatchesFat,
            'warning' => $warning,
            'unprovisioned_total_on_olt' => count($allCachedUnprov),
            'unprovisioned_on_olt' => $cachedUnprov,
        ]);
    }

    // -------------------------------------------------------------------------
    // Multi-Connection Mobile Installation & Activation (FTTH + Wireless)
    // -------------------------------------------------------------------------

    public function activateInstall(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $data = $request->validate([
            'subscriber_id' => 'nullable|exists:subscribers,id',
            'lead_id' => 'nullable|exists:connection_leads,id',
            'zone_id' => 'required|exists:olt_zones,id',
            'connection_type' => 'required|in:Optical Fiber,Wireless,PPPoE,Static',
            'plan_id' => 'required|exists:plans,id',
            'mikrotik_id' => 'nullable|exists:mikrotik_routers,id',
            'auth_mode' => 'nullable|in:pppoe,static',
            'pppoe_username' => 'nullable|string|max:120',
            'pppoe_password' => 'nullable|string|max:120',
            'static_ip' => 'nullable|ip',
            'mac_address' => 'nullable|string|max:64',
            // Optical Fiber fields
            'olt_id' => 'nullable|exists:olts,id',
            'primary_id' => 'nullable|exists:olt_odbs,id',
            'odb_id' => 'nullable|exists:olt_odbs,id',
            'odb_port' => 'nullable|integer|min:1|max:64',
            'serial_number' => 'nullable|string|max:40',
            'vlan' => 'nullable|integer|min:1|max:4094',
            'connection_mode' => 'nullable|in:Route,Bridge',
            'wan_mode' => 'nullable|in:PPPoE,DHCP,Static',
            'down_profile' => 'nullable|string|max:100',
            'up_profile' => 'nullable|string|max:100',
            // Wireless fields
            'wireless_ap_id' => 'nullable|exists:devices,id',
            'wireless_cpe_mac' => 'nullable|string|max:64',
            'wireless_cpe_ip' => 'nullable|ip',
            'wireless_signal' => 'nullable|string|max:40',
            // Walk-in / Full KYC subscriber creation fields
            'full_name' => 'nullable|string|max:255',
            'fathers_name' => 'nullable|string|max:255',
            'dob' => 'nullable|string|max:40',
            'gender' => 'nullable|string|max:24',
            'nationality' => 'nullable|string|max:80',
            'occupation' => 'nullable|string|max:120',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:40',
            'alternate_mobile' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'building' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'landmark' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:120',
            'state' => 'nullable|string|max:120',
            'pin_code' => 'nullable|string|max:20',
            'gps_coordinates' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'gps_accuracy_m' => 'nullable|numeric|min:0.01|max:500',
            'permanent_address_same' => 'nullable|boolean',
            'perm_house_no' => 'nullable|string|max:120',
            'perm_street' => 'nullable|string|max:255',
            'perm_city' => 'nullable|string|max:120',
            'perm_district' => 'nullable|string|max:120',
            'perm_state' => 'nullable|string|max:120',
            'perm_pin_code' => 'nullable|string|max:20',
            'identity_proof_type' => 'nullable|string|max:60',
            'national_id' => 'nullable|string|max:100',
            'address_proof_type' => 'nullable|string|max:60',
            'address_proof_number' => 'nullable|string|max:100',
            'billing_name' => 'nullable|string|max:255',
            'gst_number' => 'nullable|string|max:40',
            'installation_notes' => 'nullable|string|max:1000',
            'happy_code' => 'nullable|string|max:12',
            'installation_charges' => 'nullable|numeric|min:0',
            'security_deposit' => 'nullable|numeric|min:0',
            'defer_activation_until_payment' => 'nullable|boolean',
        ]);

        if (isset($data['gps_accuracy_m']) && (float) $data['gps_accuracy_m'] > 4.0) {
            return response()->json([
                'status' => 'error',
                'message' => 'GPS accuracy must be 4.0 meters or better when locking GPS coordinates.',
            ], 422);
        }

        $isNewSub = empty($data['subscriber_id']);
        if ($kycErr = InputValidator::validateKycFields($data, $isNewSub, false)) {
            return response()->json([
                'status' => 'error',
                'message' => $kycErr,
            ], 422);
        }
        if (!empty($data['serial_number'])) {
            $cleanSerial = preg_replace('/[^A-Za-z0-9]/', '', (string) $data['serial_number']) ?? '';
            if (strlen($cleanSerial) < 6) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'ONT serial number must contain at least 6 alphanumeric characters.',
                ], 422);
            }
        }
        if (!empty($data['phone'])) {
            $data['phone'] = InputValidator::normalizePhone($data['phone']) ?: $data['phone'];
        }
        if (!empty($data['national_id'])) {
            $data['national_id'] = InputValidator::normalizeIdentity($data['national_id'], $data['identity_proof_type'] ?? 'Aadhaar');
        }
        if (!empty($data['gst_number'])) {
            $data['gst_number'] = strtoupper(trim((string) $data['gst_number']));
        }

        $allowed = $this->allowedZoneIds($user);
        if (!$user->is_admin && !in_array((int) $data['zone_id'], $allowed, true)) {
            return response()->json(['status' => 'error', 'message' => 'Selected area is outside your assigned service zones.'], 403);
        }

        $zone = OltZone::findOrFail($data['zone_id']);
        $plan = Plan::findOrFail($data['plan_id']);
        $isFiber = in_array($data['connection_type'], ['Optical Fiber', 'PPPoE'], true) && $request->filled('odb_id');
        if ($data['connection_type'] === 'Optical Fiber' && (!$request->filled('olt_id') || !$request->filled('odb_id') || !$request->filled('odb_port') || !$request->filled('serial_number'))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Optical Fiber installation requires OLT, FAT box, drop port number, and ONT serial number.',
            ], 422);
        }
        if ($data['connection_type'] === 'Wireless' && !$request->filled('wireless_ap_id')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Wireless installation requires selecting a Base Station / AP.',
            ], 422);
        }

        $sub = null;
        if (!empty($data['subscriber_id'])) {
            $sub = Subscriber::with('kyc')->findOrFail($data['subscriber_id']);
        } else {
            if (empty($data['full_name']) || empty($data['phone'])) {
                return response()->json(['status' => 'error', 'message' => 'Customer full name and phone are required when not selecting a KYC job.'], 422);
            }
            $sub = new Subscriber();
            $sub->username = preg_replace('/[^0-9+]/', '', $data['phone']) ?: $data['phone'];
            $sub->password = bcrypt(Str::random(10));
            $sub->kyc_submitted_at = now();
            $sub->happy_code = (string) random_int(100000, 999999);
        }

        // Verify Happy Code if supplied and already set on pending KYC
        if (!empty($data['happy_code']) && !empty($sub->happy_code) && trim((string) $data['happy_code']) !== trim((string) $sub->happy_code)) {
            return response()->json(['status' => 'error', 'message' => 'Customer Happy Code mismatch. Please verify with customer.'], 422);
        }

        $warnings = [];
        $oltResult = null;
        $odb = null;
        $olt = null;

        // 1. Fiber OLT / ODN / ONT Provisioning
        if ($isFiber || ($request->filled('olt_id') && $request->filled('odb_id') && $request->filled('odb_port') && $request->filled('serial_number'))) {
            $olt = Olt::findOrFail($data['olt_id']);
            $allowedOlts = $this->allowedOltIds($user, null, true);
            if (!$user->is_admin && !in_array((int) $olt->id, $allowedOlts, true)) {
                return response()->json(['status' => 'error', 'message' => 'Selected OLT is not assigned to your Engineer account or Service Zones.'], 422);
            }
            $odb = OltOdb::findOrFail($data['odb_id']);
            if ((int) $odb->olt_id !== (int) $olt->id) {
                return response()->json(['status' => 'error', 'message' => 'Selected FAT does not belong to the chosen OLT.'], 422);
            }
            if (!empty($data['primary_id']) && $odb->parent_id && (int) $odb->parent_id !== (int) $data['primary_id']) {
                return response()->json(['status' => 'error', 'message' => 'Selected FAT does not belong to the chosen Primary splitter.'], 422);
            }
            $portNum = (int) $data['odb_port'];
            $maxPorts = $this->odbCapacity($odb);
            if ($portNum > $maxPorts) {
                return response()->json(['status' => 'error', 'message' => "Port {$portNum} exceeds FAT capacity ({$maxPorts})."], 422);
            }
            $existingOccupant = OltDiscoveredOnu::where('odb_id', $odb->id)
                ->where('odb_port', $portNum)
                ->where('removal_pending', false)
                ->where(function ($q) use ($sub) {
                    if ($sub->id) {
                        $q->whereNull('subscriber_id')->orWhere('subscriber_id', '!=', $sub->id);
                    }
                })
                ->first();
            if ($existingOccupant) {
                return response()->json([
                    'status' => 'error',
                    'message' => "FAT {$odb->name} Port {$portNum} is already used by {$existingOccupant->serial_number}.",
                ], 409);
            }

            $serial = $this->normalizeOntSerial((string) $data['serial_number']);
            $onu = OltDiscoveredOnu::where('olt_id', $olt->id)
                ->get()
                ->first(fn ($o) => $this->normalizeOntSerial((string) $o->serial_number) === $serial);

            $odbPon = $this->resolveOdbPonPort($odb);
            if ($onu && $onu->status === 'unauthorized' && !empty($odbPon) && !empty($onu->pon_port) &&
                $this->normalizePon((string) $onu->pon_port) !== $this->normalizePon((string) $odbPon)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "ONT {$serial} is connected on {$onu->pon_port}, but selected Primary/FAT {$odb->name} uses {$odbPon}. Select the matching Primary/FAT or patch the fiber into {$odbPon}.",
                ], 422);
            }

            $ponPort = (string) ($odbPon ?: $onu?->pon_port ?: 'GPON 1/1/1/1');
            $normTargetPon = $this->normalizePon($ponPort);
            $usedIds = OltDiscoveredOnu::where('olt_id', $olt->id)
                ->where('status', 'authorized')
                ->whereNotNull('ont_id')
                ->get(['pon_port', 'ont_id'])
                ->filter(fn ($o) => $this->normalizePon((string) $o->pon_port) === $normTargetPon)
                ->pluck('ont_id')->map(fn ($v) => (int) $v)->all();

            $ontId = $onu?->ont_id ? (int) $onu->ont_id : 1;
            if (!$onu || $onu->status !== 'authorized') {
                $ontId = 1;
                while (in_array($ontId, $usedIds, true) && $ontId <= 128) {
                    $ontId++;
                }
            }
            if ($ontId > 128) {
                return response()->json(['status' => 'error', 'message' => "All 128 ONT slots on {$ponPort} are occupied."], 422);
            }

            $vlan = (int) (($data['vlan'] ?? null) ?: ($zone->default_vlan ?: 100));
            $mode = $data['connection_mode'] ?? 'Route';
            $wanMode = $data['wan_mode'] ?? (($data['auth_mode'] ?? 'pppoe') === 'static' ? 'Static' : 'PPPoE');
            $downProf = ($data['down_profile'] ?? null) ?: ($olt->default_qos_profile ?: ($plan->download_mbps ? $plan->download_mbps . 'M' : 'DEFAULT'));
            $upProf = ($data['up_profile'] ?? null) ?: $downProf;

            $driver = $this->oltService->driverFor($olt);
            $cmds = $driver->buildAuthorizeCommands($ponPort, $ontId, $serial, [
                'vlan' => $vlan,
                'connection_mode' => $mode,
                'wan_mode' => $wanMode,
                'qos_profile' => $downProf,
                'onu_model' => $onu?->onu_model ?? 'Generic',
                'description' => $sub->full_name ?: ($data['full_name'] ?? "ONT_{$ontId}"),
            ]);

            $cli = $this->oltService->executeBatch($olt, $cmds, ['source' => 'mobile-engineer']);
            if (empty($cli['success'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'OLT authorization failed: ' . ($cli['error'] ?? 'Unknown CLI error'),
                ], 422);
            }
            $oltResult = [
                'dry_run' => (bool) ($cli['dry_run'] ?? false),
                'simulated' => (bool) ($cli['simulated'] ?? false),
                'transport' => $cli['transport'] ?? null,
                'olt_name' => $olt->name,
                'pon_port' => $ponPort,
                'ont_id' => $ontId,
                'vlan' => $vlan,
                'planned_commands' => $cli['planned'] ?? [],
            ];
            if (!empty($cli['dry_run'])) {
                $warnings[] = 'OLT is in dry-run safety mode: ONT provisioning saved in ERP & FAT map (commands previewed).';
            }
        }

        // 2. Persist Subscriber + Credentials + KYC + Router Sync
        $deferActivation = $request->boolean('defer_activation_until_payment', false);
        $routerId = !empty($data['mikrotik_id']) ? (int) $data['mikrotik_id'] : (MikrotikRouter::where('is_active', true)->value('id'));

        DB::transaction(function () use ($sub, $data, $zone, $plan, $user, $routerId, $deferActivation, $olt, $odb, $oltResult) {
            if (!empty($data['full_name'])) {
                $sub->full_name = $data['full_name'];
            }
            if (!empty($data['fathers_name'])) {
                $sub->fathers_name = $data['fathers_name'];
            }
            if (!empty($data['phone'])) {
                $sub->phone = $data['phone'];
                if (empty($sub->username)) {
                    $sub->username = preg_replace('/[^0-9+]/', '', $data['phone']) ?: $data['phone'];
                }
            }
            if (!empty($data['email'])) {
                $sub->email = $data['email'];
            }
            if (!empty($data['building'])) {
                $sub->building = $data['building'];
            }
            if (!empty($data['address'])) {
                $sub->address = $data['address'];
            }
            if (!empty($data['district'])) {
                $sub->district = $data['district'];
            }
            if (!empty($data['state'])) {
                $sub->state = $data['state'];
            }
            if (!empty($data['national_id'])) {
                $sub->national_id = $data['national_id'];
            }

            $sub->zone_id = $zone->id;
            $sub->area = $zone->name;
            $sub->assigned_engineer_id = $sub->assigned_engineer_id ?: $user->id;
            $sub->installed_by = $user->id;
            $sub->installed_at = now();
            $sub->installation_date = today()->toDateString();
            $sub->connection_type = $data['connection_type'];
            $sub->plan_id = $plan->id;
            $sub->plan_name = $plan->plan_name;
            $sub->monthly_price = $plan->monthly_price;
            if ($routerId) {
                $sub->mikrotik_id = $routerId;
            }
            if (!empty($data['installation_notes'])) {
                $sub->installation_notes = $data['installation_notes'];
            }

            $authMode = $data['auth_mode'] ?? ($data['connection_type'] === 'Static' ? 'static' : 'pppoe');
            if ($authMode === 'pppoe') {
                if (!empty($data['pppoe_username'])) {
                    $sub->pppoe_username = trim($data['pppoe_username']);
                } elseif (empty($sub->pppoe_username)) {
                    $base = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) ($sub->phone ?: $sub->full_name)));
                    $sub->pppoe_username = $base ?: ('abs_' . random_int(10000, 99999));
                }
                if (!empty($data['pppoe_password'])) {
                    $sub->pppoe_password = $data['pppoe_password'];
                } elseif (empty($sub->pppoe_password) || str_starts_with((string) $sub->pppoe_password, '$2y$')) {
                    $sub->pppoe_password = Str::lower(Str::random(8));
                }
            } else {
                $sub->static_ip = $data['static_ip'] ?? $sub->static_ip;
            }
            if (!empty($data['mac_address'])) {
                $sub->mac_address = strtoupper(trim($data['mac_address']));
            }

            if ($data['connection_type'] === 'Wireless') {
                $sub->wireless_ap_id = $data['wireless_ap_id'] ?? $sub->wireless_ap_id;
                $sub->wireless_cpe_mac = !empty($data['wireless_cpe_mac']) ? strtoupper(trim($data['wireless_cpe_mac'])) : $sub->wireless_cpe_mac;
                $sub->wireless_cpe_ip = $data['wireless_cpe_ip'] ?? $sub->wireless_cpe_ip;
                $sub->wireless_signal = $data['wireless_signal'] ?? $sub->wireless_signal;
                if (!empty($sub->wireless_cpe_mac) && empty($sub->mac_address)) {
                    $sub->mac_address = $sub->wireless_cpe_mac;
                }
                if (!empty($sub->wireless_cpe_ip) && empty($sub->static_ip)) {
                    $sub->static_ip = $sub->wireless_cpe_ip;
                }
            }

            $sub->status = $deferActivation ? 'Not Activated' : 'Active';
            if (!$deferActivation && empty($sub->expiry_date)) {
                $sub->expiry_date = now()->addMonths((int) ($plan->duration_months ?: 1))->toDateString();
            }
            $this->syncSubscriberGpsFields($sub, $data, $user->id);
            $sub->save();

            // Ensure KYC row exists / sync walk-in KYC fields
            $gpsString = !empty($data['gps_coordinates'])
                ? trim((string) $data['gps_coordinates'])
                : (($sub->latitude !== null && $sub->longitude !== null) ? sprintf('%.6f, %.6f', (float) $sub->latitude, (float) $sub->longitude) : null);
            $kycAttrs = array_filter([
                'dob' => $data['dob'] ?? null,
                'gender' => $data['gender'] ?? null,
                'nationality' => $data['nationality'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'company_name' => $data['company_name'] ?? null,
                'alternate_mobile' => $data['alternate_mobile'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'village_city' => $zone->name,
                'pin_code' => $data['pin_code'] ?? null,
                'gps_coordinates' => $gpsString,
                'permanent_address_same' => array_key_exists('permanent_address_same', $data) ? (bool) $data['permanent_address_same'] : null,
                'perm_house_no' => $data['perm_house_no'] ?? null,
                'perm_street' => $data['perm_street'] ?? null,
                'perm_city' => $data['perm_city'] ?? null,
                'perm_district' => $data['perm_district'] ?? null,
                'perm_state' => $data['perm_state'] ?? null,
                'perm_pin_code' => $data['perm_pin_code'] ?? null,
                'identity_proof_type' => $data['identity_proof_type'] ?? null,
                'identity_proof_number' => $data['national_id'] ?? null,
                'address_proof_type' => $data['address_proof_type'] ?? null,
                'address_proof_number' => $data['address_proof_number'] ?? null,
                'billing_name' => $data['billing_name'] ?? null,
                'gst_number' => $data['gst_number'] ?? null,
            ], fn ($v) => $v !== null && $v !== '');

            if (!$sub->kyc) {
                SubscriberKyc::create(array_merge([
                    'subscriber_id' => $sub->id,
                    'caf_number' => 'CAF-' . strtoupper(Str::random(6)) . '-' . random_int(1000, 9999),
                    'installation_charges' => (float) ($data['installation_charges'] ?? 0),
                    'security_deposit' => (float) ($data['security_deposit'] ?? 0),
                ], $kycAttrs));
            } elseif (!empty($kycAttrs)) {
                $sub->kyc->update($kycAttrs);
            }

            // Link OLT ONU + FAT Port
            if ($olt && $odb && $oltResult) {
                $serial = $this->normalizeOntSerial((string) $data['serial_number']);
                $onu = OltDiscoveredOnu::where('olt_id', $olt->id)
                    ->get()
                    ->first(fn ($o) => $this->normalizeOntSerial((string) $o->serial_number) === $serial);

                $onuAttrs = [
                    'olt_id' => $olt->id,
                    'pon_port' => $oltResult['pon_port'],
                    'serial_number' => $serial,
                    'vendor' => substr($serial, 0, 4),
                    'status' => 'authorized',
                    'oper_status' => 'online',
                    'subscriber_id' => $sub->id,
                    'zone_id' => $zone->id,
                    'odb_id' => $odb->id,
                    'odb_port' => (int) $data['odb_port'],
                    'ont_id' => $oltResult['ont_id'],
                    'vlan' => $oltResult['vlan'],
                    'connection_mode' => $data['connection_mode'] ?? 'Route',
                    'wan_mode' => $data['wan_mode'] ?? ($authMode === 'static' ? 'Static' : 'PPPoE'),
                    'bandwidth_profile' => $data['down_profile'] ?? $plan->plan_name,
                    'download_profile' => $data['down_profile'] ?? $plan->plan_name,
                    'upload_profile' => $data['up_profile'] ?? $plan->plan_name,
                    'name' => $sub->full_name ?: $sub->username,
                    'admin_status' => 'enabled',
                    'los_alarm' => false,
                    'removal_pending' => false,
                    'authorized_at' => now(),
                ];

                if ($onu) {
                    $onu->update($onuAttrs);
                } else {
                    $onu = OltDiscoveredOnu::create($onuAttrs);
                }

                app(\App\Services\SubscriberRouterProvisioningService::class)->assignSubscriberToOnu(
                    $onu->fresh(),
                    (int) $sub->id,
                    [
                        'skip_onu_update'   => true,
                        'preserve_onu_name' => true,
                        'sync_mikrotik_arp' => false,
                    ]
                );

                $portKey = (string) ((int) $data['odb_port']);
                $labels = $odb->port_labels ?: [];
                if (empty($labels[$portKey]) && !empty($sub->full_name)) {
                    $labels[$portKey] = mb_substr((string) $sub->full_name, 0, 60);
                    ksort($labels, SORT_NUMERIC);
                }
                $odb->update([
                    'install_status' => 'installed',
                    'installed_on'   => $odb->installed_on ?: now()->toDateString(),
                    'port_labels'    => $labels ?: null,
                ]);

                $this->oltService->recalculatePortCounts($olt->id);
            }

            // Resolve installation dispatch ticket
            Ticket::where('subscriber_id', $sub->id)
                ->where('category', 'installation')
                ->whereIn('status', ['Open', 'Pending'])
                ->update([
                    'status' => 'Resolved',
                    'assigned_to' => $user->id,
                    'closure_notes' => 'Activated via Field App (' . $data['connection_type'] . ') by ' . ($user->full_name ?: $user->username),
                    'closed_at' => now(),
                ]);

            if (!empty($data['lead_id'])) {
                ConnectionLead::where('id', $data['lead_id'])->update([
                    'status' => 'converted',
                    'subscriber_id' => $sub->id,
                    'assigned_engineer_id' => $user->id,
                    'converted_at' => now(),
                ]);
            }
        });

        // 3. Non-blocking MikroTik Router Sync
        $mikrotikSynced = false;
        if (!$deferActivation && $sub->mikrotik_id) {
            try {
                $mikrotikSynced = $this->mikrotikService->syncSubscriberToRouter($sub->fresh());
                if (!$mikrotikSynced) {
                    $warnings[] = 'MikroTik router did not accept live sync (check router reachability).';
                }
            } catch (\Throwable $e) {
                $warnings[] = 'MikroTik sync skipped/error: ' . $e->getMessage();
            }
        }

        AuditLog::log('FieldApp', 'Activate Installation', "Activated {$sub->full_name} ({$sub->connection_type}) by " . $user->username);

        return response()->json([
            'status' => 'ok',
            'message' => 'Installation saved & configured.',
            'subscriber' => $this->serializeInstallJob($sub->fresh()),
            'credentials' => [
                'pppoe_username' => $sub->pppoe_username,
                'pppoe_password' => $sub->pppoe_password,
                'static_ip' => $sub->static_ip,
            ],
            'olt_result' => $oltResult,
            'mikrotik_synced' => $mikrotikSynced,
            'warnings' => $warnings,
        ]);
    }

    // -------------------------------------------------------------------------
    // Online Payment Flow (Razorpay / Cashfree / Hosted WebView Checkout)
    // -------------------------------------------------------------------------

    public function createPaymentOrder(Request $request, Subscriber $subscriber): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $allowed = $this->allowedZoneIds($user);
        if (!$user->is_admin && $subscriber->zone_id && !in_array((int) $subscriber->zone_id, $allowed, true)) {
            return response()->json(['status' => 'error', 'message' => 'Subscriber is outside your assigned zone.'], 403);
        }

        $data = $request->validate([
            'gateway' => 'nullable|in:razorpay,cashfree,payu',
            'plan_id' => 'nullable|exists:plans,id',
            'include_installation' => 'nullable|boolean',
            'amount' => 'nullable|numeric|min:1',
            'purpose' => 'nullable|in:installation,renewal,due',
        ]);

        $plan = !empty($data['plan_id']) ? Plan::find($data['plan_id']) : $subscriber->plan;
        $planPrice = (float) ($plan?->monthly_price ?? $subscriber->monthly_price ?? 0);
        $gstPct = (float) ($plan?->gst_percentage ?? 18);
        $taxAmount = round($planPrice * ($gstPct / 100), 2);
        $includeInstall = $request->boolean('include_installation', $subscriber->status === 'Not Activated' || !$subscriber->installed_at);
        $installFee = $includeInstall ? (float) ($subscriber->kyc?->installation_charges ?? 0) : 0.0;
        $deposit = $includeInstall ? (float) ($subscriber->kyc?->security_deposit ?? 0) : 0.0;

        $computedTotal = round($planPrice + $taxAmount + $installFee + $deposit, 2);
        $finalAmount = !empty($data['amount']) ? round((float) $data['amount'], 2) : $computedTotal;
        if ($finalAmount <= 0) {
            return response()->json(['status' => 'error', 'message' => 'Payable amount must be greater than zero. Select a plan or enter amount.'], 422);
        }

        $pg = $this->paymentSettings();
        $gateway = $data['gateway'] ?? (array_key_first($pg['active']) ?: 'razorpay');
        if (empty($pg['active'][$gateway])) {
            return response()->json([
                'status' => 'error',
                'message' => "Online gateway '{$gateway}' is not enabled/configured in System Settings.",
            ], 422);
        }

        $raw = $pg['raw'];
        $orderToken = Str::random(40);
        $receipt = 'ENG-' . $subscriber->id . '-' . time();
        $gatewayOrderId = null;
        $paymentSessionId = null;

        if ($gateway === 'razorpay') {
            $keyId = $raw['razorpay_key_id'];
            $keySecret = $raw['razorpay_key_secret'];
            try {
                $resp = Http::withBasicAuth($keyId, $keySecret)
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->post('https://api.razorpay.com/v1/orders', [
                        'amount' => (int) round($finalAmount * 100),
                        'currency' => 'INR',
                        'receipt' => $receipt,
                        'notes' => [
                            'subscriber_id' => (string) $subscriber->id,
                            'engineer_id' => (string) $user->id,
                            'purpose' => $data['purpose'] ?? 'installation',
                        ],
                    ]);
                if (!$resp->successful()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Razorpay order error: ' . ($resp->json('error.description') ?? $resp->body()),
                    ], 502);
                }
                $gatewayOrderId = (string) $resp->json('id');
            } catch (\Throwable $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unable to connect to Razorpay API: ' . $e->getMessage(),
                ], 502);
            }
        } elseif ($gateway === 'cashfree') {
            $appId = $raw['cashfree_app_id'];
            $secret = $raw['cashfree_secret_key'];
            $env = ($raw['cashfree_environment'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
            $baseUrl = $env === 'production' ? 'https://api.cashfree.com/pg/orders' : 'https://sandbox.cashfree.com/pg/orders';
            $gatewayOrderId = $receipt;
            try {
                $resp = Http::withHeaders([
                    'x-client-id' => $appId,
                    'x-client-secret' => $secret,
                    'x-api-version' => '2023-08-01',
                    'Content-Type' => 'application/json',
                ])->timeout(15)->post($baseUrl, [
                    'order_id' => $gatewayOrderId,
                    'order_amount' => $finalAmount,
                    'order_currency' => 'INR',
                    'customer_details' => [
                        'customer_id' => 'sub_' . $subscriber->id,
                        'customer_name' => $subscriber->full_name ?: $subscriber->username,
                        'customer_phone' => preg_replace('/\D/', '', (string) $subscriber->phone) ?: '9999999999',
                        'customer_email' => $subscriber->email ?: 'customer@absnet.in',
                    ],
                    'order_meta' => [
                        'return_url' => url("/engineer/pay/{$orderToken}/callback?order_id={order_id}"),
                    ],
                ]);
                if (!$resp->successful()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Cashfree order error: ' . ($resp->json('message') ?? $resp->body()),
                    ], 502);
                }
                $paymentSessionId = $resp->json('payment_session_id');
            } catch (\Throwable $e) {
                return response()->json(['status' => 'error', 'message' => 'Unable to reach Cashfree API: ' . $e->getMessage()], 502);
            }
        }

        $orderPayload = [
            'order_token' => $orderToken,
            'subscriber_id' => (int) $subscriber->id,
            'engineer_id' => (int) $user->id,
            'gateway' => $gateway,
            'gateway_order_id' => $gatewayOrderId,
            'payment_session_id' => $paymentSessionId,
            'receipt' => $receipt,
            'amount' => $finalAmount,
            'subtotal' => !empty($data['amount']) ? $finalAmount : round($planPrice + $installFee + $deposit, 2),
            'tax_amount' => !empty($data['amount']) ? 0.0 : $taxAmount,
            'plan_id' => $plan?->id ? (int) $plan->id : null,
            'plan_name' => $plan?->plan_name,
            'months' => (int) ($plan?->duration_months ?: 1),
            'purpose' => $data['purpose'] ?? 'installation',
            'status' => 'created',
            'customer_name' => $subscriber->full_name ?: $subscriber->username,
            'customer_phone' => $subscriber->phone,
            'customer_email' => $subscriber->email,
            'created_at' => now()->toIso8601String(),
        ];

        Cache::put("eng_pay_{$orderToken}", $orderPayload, now()->addMinutes(45));
        Cache::put("pay_order_idx:{$gateway}:{$gatewayOrderId}", [
            'scope' => 'engineer',
            'token' => $orderToken,
        ], now()->addHours(2));

        return response()->json([
            'status' => 'ok',
            'order' => $orderPayload,
            'key_id' => $gateway === 'razorpay' ? ($raw['razorpay_key_id'] ?? null) : null,
            'checkout_url' => url("/engineer/pay/{$orderToken}"),
        ]);
    }

    public function settleOrderFromWebhook(string $orderToken, string $gatewayPaymentId): array
    {
        $order = Cache::get("eng_pay_{$orderToken}");
        if (!$order) {
            return ['ok' => false, 'message' => 'Engineer order expired or missing.'];
        }
        $result = $this->recordVerifiedPayment($order, $gatewayPaymentId);
        $updated = array_merge($order, [
            'status' => 'paid',
            'payment_id' => $gatewayPaymentId,
            'receipt_number' => $result['payment']->receipt_number,
        ]);
        Cache::put("eng_pay_{$orderToken}", $updated, now()->addMinutes(45));

        return [
            'ok' => true,
            'receipt_number' => $result['payment']->receipt_number,
            'order' => $updated,
        ];
    }

    public function checkoutPage(string $orderToken)
    {
        $order = Cache::get("eng_pay_{$orderToken}");
        if (!$order) {
            abort(404, 'Payment link expired or invalid.');
        }
        $pg = $this->paymentSettings();
        $raw = $pg['raw'];

        return view('payments.engineer_checkout', [
            'order' => $order,
            'orderToken' => $orderToken,
            'razorpayKeyId' => $raw['razorpay_key_id'] ?? '',
            'cashfreeEnv' => $raw['cashfree_environment'] ?? 'sandbox',
            'companyName' => config('app.name', 'ABSNET Broadband'),
        ]);
    }

    public function checkoutCallback(Request $request, string $orderToken)
    {
        $order = Cache::get("eng_pay_{$orderToken}");
        if (!$order) {
            return response('<h3>Payment session expired.</h3>', 404);
        }

        if ($order['gateway'] === 'razorpay') {
            $razorpayPaymentId = (string) $request->input('razorpay_payment_id');
            $razorpayOrderId = (string) ($request->input('razorpay_order_id') ?: $order['gateway_order_id']);
            $signature = (string) $request->input('razorpay_signature');

            $pg = $this->paymentSettings();
            $secret = (string) ($pg['raw']['razorpay_key_secret'] ?? '');
            if ($razorpayPaymentId === '' || $signature === '' || $secret === '') {
                return response()->json(['status' => 'error', 'message' => 'Missing payment verification details.'], 422);
            }

            $expected = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $secret);
            if (!hash_equals($expected, $signature)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid Razorpay signature.'], 422);
            }

            $result = $this->recordVerifiedPayment($order, $razorpayPaymentId);
            Cache::put("eng_pay_{$orderToken}", array_merge($order, ['status' => 'paid', 'payment_id' => $razorpayPaymentId, 'receipt_number' => $result['payment']->receipt_number]), now()->addMinutes(45));

            if ($request->expectsJson()) {
                return response()->json(['status' => 'ok', 'message' => 'Payment verified.', 'receipt_number' => $result['payment']->receipt_number, 'subscriber_status' => $result['subscriber']->status]);
            }
            return view('payments.engineer_checkout', [
                'order' => Cache::get("eng_pay_{$orderToken}"),
                'orderToken' => $orderToken,
                'razorpayKeyId' => $pg['raw']['razorpay_key_id'] ?? '',
                'cashfreeEnv' => $pg['raw']['cashfree_environment'] ?? 'sandbox',
                'companyName' => config('app.name', 'ABSNET Broadband'),
                'completed' => true,
            ]);
        }

        return redirect("/engineer/pay/{$orderToken}");
    }

    public function verifyPayment(Request $request, Subscriber $subscriber): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'order_token' => 'required|string',
            'gateway_order_id' => 'required|string',
            'gateway_payment_id' => 'required|string',
            'gateway_signature' => 'required|string',
        ]);

        $order = Cache::get("eng_pay_{$data['order_token']}");
        if (!$order || (int) $order['subscriber_id'] !== (int) $subscriber->id) {
            return response()->json(['status' => 'error', 'message' => 'Payment order expired or does not match subscriber.'], 404);
        }

        if ($order['gateway'] === 'razorpay') {
            $pg = $this->paymentSettings();
            $secret = (string) ($pg['raw']['razorpay_key_secret'] ?? '');
            $expected = hash_hmac('sha256', $data['gateway_order_id'] . '|' . $data['gateway_payment_id'], $secret);
            if ($secret === '' || !hash_equals($expected, $data['gateway_signature'])) {
                return response()->json(['status' => 'error', 'message' => 'Payment signature verification failed.'], 422);
            }
        } else {
            return response()->json(['status' => 'error', 'message' => 'Unsupported gateway verification.'], 422);
        }

        $result = $this->recordVerifiedPayment($order, $data['gateway_payment_id'], (int) $user->id);
        Cache::put("eng_pay_{$data['order_token']}", array_merge($order, ['status' => 'paid', 'payment_id' => $data['gateway_payment_id'], 'receipt_number' => $result['payment']->receipt_number]), now()->addMinutes(45));

        return response()->json([
            'status' => 'ok',
            'message' => 'Online payment verified & subscriber renewed/activated.',
            'payment' => [
                'id' => (int) $result['payment']->id,
                'receipt_number' => $result['payment']->receipt_number,
                'amount' => (float) $result['payment']->amount,
                'gateway' => $result['payment']->gateway,
                'gateway_payment_id' => $result['payment']->gateway_payment_id,
            ],
            'subscriber' => $this->serializeInstallJob($result['subscriber']),
        ]);
    }

    public function paymentOrderStatus(Request $request, string $orderToken): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return $this->unauthorized();
        }
        $order = Cache::get("eng_pay_{$orderToken}");
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Payment order not found or expired.'], 404);
        }
        return response()->json(['status' => 'ok', 'order' => $order]);
    }

    public function paymentsHistory(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $payments = Payment::with('subscriber')
            ->when(!$user->is_admin, fn ($q) => $q->where('collected_by', $user->id))
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'subscriber_id' => (int) $p->subscriber_id,
                'subscriber_name' => $p->subscriber?->full_name ?: $p->subscriber?->username,
                'subscriber_phone' => $p->subscriber?->phone,
                'receipt_number' => $p->receipt_number,
                'amount' => (float) $p->amount,
                'payment_method' => $p->payment_method,
                'gateway' => $p->gateway,
                'gateway_payment_id' => $p->gateway_payment_id,
                'settlement_status' => $p->settlement_status,
                'date' => (string) $p->date,
            ])->values();

        return response()->json([
            'status' => 'ok',
            'today_total' => (float) Payment::whereDate('date', today())->when(!$user->is_admin, fn ($q) => $q->where('collected_by', $user->id))->sum('amount'),
            'payments' => $payments,
        ]);
    }

    private function recordVerifiedPayment(array $order, string $gatewayPaymentId, ?int $collectedBy = null): array
    {
        return DB::transaction(function () use ($order, $gatewayPaymentId, $collectedBy) {
            $existing = Payment::where('gateway_payment_id', $gatewayPaymentId)->first();
            $sub = Subscriber::lockForUpdate()->findOrFail($order['subscriber_id']);
            if ($existing) {
                return ['payment' => $existing, 'subscriber' => $sub];
            }

            $invoice = Invoice::create([
                'subscriber_id' => $sub->id,
                'invoice_number' => 'INV-ENG-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'issue_date' => today()->toDateString(),
                'due_date' => today()->toDateString(),
                'subtotal' => (float) ($order['subtotal'] ?? $order['amount']),
                'tax_amount' => (float) ($order['tax_amount'] ?? 0),
                'discount_amount' => 0,
                'total_amount' => (float) $order['amount'],
                'status' => 'Paid',
                'is_prorated' => false,
                'related_month' => now()->format('Y-m'),
                'notes' => 'Field App Online Payment (' . strtoupper($order['gateway']) . ')',
            ]);

            $payment = Payment::create([
                'subscriber_id' => $sub->id,
                'collected_by' => $collectedBy ?: ($order['engineer_id'] ?? null),
                'invoice_id' => $invoice->id,
                'receipt_number' => 'RCPT-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'amount' => (float) $order['amount'],
                'payment_method' => strtoupper($order['gateway']),
                'gateway' => $order['gateway'],
                'gateway_order_id' => $order['gateway_order_id'],
                'gateway_payment_id' => $gatewayPaymentId,
                'settlement_status' => 'paid',
                'reference_number' => $gatewayPaymentId,
                'date' => today()->toDateString(),
                'notes' => 'Online collection via Engineer App',
            ]);

            $months = max(1, (int) ($order['months'] ?? 1));
            $baseDate = ($sub->expiry_date && strtotime($sub->expiry_date) > time())
                ? \Carbon\Carbon::parse($sub->expiry_date)
                : now();
            $sub->expiry_date = $baseDate->addMonths($months)->toDateString();
            $sub->status = 'Active';
            if (!empty($order['plan_id'])) {
                $sub->plan_id = $order['plan_id'];
            }
            if (!empty($order['plan_name'])) {
                $sub->plan_name = $order['plan_name'];
            }
            $sub->save();

            Recharge::create([
                'subscriber_id' => $sub->id,
                'plan_id' => $sub->plan_id,
                'plan_name' => $sub->plan_name ?: 'Online Payment',
                'months' => $months,
                'amount' => (float) $order['amount'],
                'reference' => $gatewayPaymentId,
            ]);

            try {
                $sub->reconcileInvoicesAndPayments();
            } catch (\Throwable $e) {
                Log::warning('Reconcile after mobile payment failed: ' . $e->getMessage());
            }

            if ($sub->mikrotik_id) {
                try {
                    $this->mikrotikService->syncSubscriberToRouter($sub->fresh());
                } catch (\Throwable $e) {
                    Log::warning('MikroTik sync after payment skipped: ' . $e->getMessage());
                }
            }

            return ['payment' => $payment, 'subscriber' => $sub->fresh()];
        });
    }

    // -------------------------------------------------------------------------
    // Area-Scoped Customers & Mobile KYC Registration
    // -------------------------------------------------------------------------

    public function customers(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $requestedZone = $request->filled('zone_id') ? $request->integer('zone_id') : null;
        $zoneIds = $this->resolveZoneScope($user, $requestedZone);

        $query = Subscriber::with(['plan', 'zone', 'kyc', 'oltOnus.odb', 'wirelessAp'])
            ->when(!$user->is_admin, function ($q) use ($zoneIds, $user) {
                $q->where(function ($subQ) use ($zoneIds, $user) {
                    $subQ->where('assigned_engineer_id', $user->id);
                    if (!empty($zoneIds)) {
                        $subQ->orWhereIn('zone_id', $zoneIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('connection_type')) {
            $query->where('connection_type', (string) $request->query('connection_type'));
        }
        if ($request->filled('q')) {
            $s = trim((string) $request->query('q'));
            $query->where(function ($sq) use ($s) {
                $sq->where('full_name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('pppoe_username', 'like', "%{$s}%")
                    ->orWhere('address', 'like', "%{$s}%");
            });
        }

        $items = $query->orderByDesc('id')->limit(100)->get()->map(function (Subscriber $sub) {
            $onu = $sub->oltOnus->first();
            $kyc = $sub->kyc;
            return [
                'id' => (int) $sub->id,
                'caf_number' => $kyc?->caf_number,
                'full_name' => $sub->full_name ?: $sub->username,
                'fathers_name' => $sub->fathers_name,
                'dob' => $kyc?->dob,
                'gender' => $kyc?->gender,
                'nationality' => $kyc?->nationality,
                'occupation' => $kyc?->occupation,
                'company_name' => $kyc?->company_name,
                'phone' => $sub->phone,
                'alternate_mobile' => $kyc?->alternate_mobile,
                'email' => $sub->email,
                'national_id' => $sub->national_id,
                'identity_proof_type' => $kyc?->identity_proof_type,
                'identity_proof_number' => $kyc?->identity_proof_number ?: $sub->national_id,
                'address_proof_type' => $kyc?->address_proof_type,
                'address_proof_number' => $kyc?->address_proof_number,
                'building' => $sub->building,
                'address' => $sub->address,
                'landmark' => $kyc?->landmark,
                'area' => $sub->area,
                'district' => $sub->district,
                'state' => $sub->state,
                'pin_code' => $kyc?->pin_code,
                'gps_coordinates' => $kyc?->gps_coordinates ?: (($sub->latitude !== null && $sub->longitude !== null) ? sprintf('%.6f, %.6f', (float) $sub->latitude, (float) $sub->longitude) : null),
                'latitude' => $sub->latitude !== null ? (float) $sub->latitude : null,
                'longitude' => $sub->longitude !== null ? (float) $sub->longitude : null,
                'gps_accuracy_m' => $sub->gps_accuracy_m !== null ? (float) $sub->gps_accuracy_m : null,
                'gps_locked_at' => $sub->gps_locked_at?->toIso8601String(),
                'google_maps_url' => ($sub->latitude !== null && $sub->longitude !== null)
                    ? ('https://maps.google.com/?q=' . (float) $sub->latitude . ',' . (float) $sub->longitude)
                    : null,
                'billing_name' => $kyc?->billing_name,
                'gst_number' => $kyc?->gst_number,
                'installation_charges' => (float) ($kyc?->installation_charges ?? 0),
                'security_deposit' => (float) ($kyc?->security_deposit ?? 0),
                'happy_code' => $sub->happy_code,
                'kyc_submitted_at' => $sub->kyc_submitted_at?->toIso8601String(),
                'zone_id' => $sub->zone_id ? (int) $sub->zone_id : null,
                'zone_name' => $sub->zone?->name ?: $sub->area,
                'status' => $sub->status,
                'connection_type' => $sub->connection_type,
                'plan_name' => $sub->plan?->plan_name ?? $sub->plan_name,
                'monthly_price' => (float) ($sub->plan?->monthly_price ?? $sub->monthly_price ?? 0),
                'expiry_date' => $sub->expiry_date,
                'pppoe_username' => $sub->pppoe_username,
                'static_ip' => $sub->static_ip,
                'balance' => (float) ($sub->balance ?? 0),
                'ont_serial' => $onu?->serial_number,
                'ont_rx_power' => $onu?->rx_power,
                'ont_oper_status' => $onu?->oper_status,
                'odb_code' => $onu?->odb?->name,
                'odb_port' => $onu?->odb_port ? (int) $onu->odb_port : null,
                'wireless_ap_name' => $sub->wirelessAp?->name,
                'wireless_signal' => $sub->wireless_signal,
            ];
        })->values();

        return response()->json(['status' => 'ok', 'count' => $items->count(), 'customers' => $items]);
    }

    private function buildSubscriberUsageAndSpeed(Subscriber $subscriber, bool $queryLiveSpeed = true): array
    {
        $subscriber->loadMissing('plan');
        $plan = $subscriber->plan;

        $monthPrefix = now()->format('Y-m');
        $monthUsage = SubscriberDataUsage::where('subscriber_id', $subscriber->id)
            ->where('date', 'like', $monthPrefix . '%')
            ->get();

        $dlBytes = (float) $monthUsage->sum('download_bytes');
        $ulBytes = (float) $monthUsage->sum('upload_bytes');
        $totalBytes = (float) max((float) $monthUsage->sum('total_bytes'), (float) ($subscriber->data_used_bytes ?? 0));
        $todayBytes = (float) SubscriberDataUsage::where('subscriber_id', $subscriber->id)
            ->where('date', today()->toDateString())
            ->sum('total_bytes');

        $usedGb = round($totalBytes / 1073741824, 2);
        $dlGb = round($dlBytes / 1073741824, 2);
        $ulGb = round($ulBytes / 1073741824, 2);
        $todayGb = round($todayBytes / 1073741824, 2);

        $capGb = ($plan && (float) ($plan->data_cap_gb ?? 0) > 0) ? (float) $plan->data_cap_gb : null;
        $remainingGb = $capGb !== null ? max(0.0, round($capGb - $usedGb, 2)) : null;
        $usagePct = ($capGb !== null && $capGb > 0) ? min(100.0, round(($usedGb / $capGb) * 100, 1)) : null;

        $maxDl = (float) ($plan?->download_mbps ?? 0);
        $maxUl = (float) ($plan?->upload_mbps ?? 0);
        $speedData = [
            'status' => strtolower((string) $subscriber->status) === 'active' && !empty($subscriber->is_online) ? 'online' : 'offline',
            'download_mbps' => $maxDl,
            'upload_mbps' => $maxUl,
            'current_download' => 0.0,
            'current_upload' => 0.0,
            'max_download' => $maxDl,
            'max_upload' => $maxUl,
            'utilization_percent' => 0.0,
        ];

        if ($queryLiveSpeed && $subscriber->mikrotik_id) {
            try {
                $live = $this->mikrotikService->getSubscriberLiveSpeed($subscriber);
                if (is_array($live)) {
                    $speedData = array_merge($speedData, $live);
                }
            } catch (\Throwable $e) {
                // Keep plan fallback metrics when MikroTik is offline or unreachable
            }
        }

        return [
            'usage' => [
                'data_used_bytes' => (int) $totalBytes,
                'data_used_gb' => $usedGb,
                'download_gb' => $dlGb,
                'upload_gb' => $ulGb,
                'today_used_gb' => $todayGb,
                'data_cap_gb' => $capGb,
                'remaining_gb' => $remainingGb,
                'usage_percent' => $usagePct,
            ],
            'live_speed' => [
                'status' => $speedData['status'],
                'plan_download_mbps' => (float) ($speedData['download_mbps'] ?? $maxDl),
                'plan_upload_mbps' => (float) ($speedData['upload_mbps'] ?? $maxUl),
                'current_download_mbps' => (float) ($speedData['current_download'] ?? 0),
                'current_upload_mbps' => (float) ($speedData['current_upload'] ?? 0),
                'utilization_percent' => (float) ($speedData['utilization_percent'] ?? 0),
            ],
        ];
    }

    public function customerDetail(Request $request, Subscriber $subscriber): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $allowed = $this->allowedZoneIds($user);
        if (!$user->is_admin && $subscriber->zone_id && !in_array((int) $subscriber->zone_id, $allowed, true) && (int) $subscriber->assigned_engineer_id !== (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Customer is outside your assigned area.'], 403);
        }

        $subscriber->load(['plan', 'zone', 'kyc', 'oltOnus.odb', 'oltOnus.olt', 'wirelessAp', 'payments', 'tickets']);
        $onu = $subscriber->oltOnus->first();
        $telemetry = $this->buildSubscriberUsageAndSpeed($subscriber, $request->boolean('live', true));

        return response()->json([
            'status' => 'ok',
            'customer' => array_merge($this->serializeInstallJob($subscriber), [
                'pppoe_username' => $subscriber->pppoe_username,
                'pppoe_password' => $subscriber->pppoe_password,
                'static_ip' => $subscriber->static_ip,
                'mac_address' => $subscriber->mac_address,
                'expiry_date' => $subscriber->expiry_date,
                'balance' => (float) ($subscriber->balance ?? 0),
                'usage' => $telemetry['usage'],
                'live_speed' => $telemetry['live_speed'],
                'wireless_ap' => $subscriber->wirelessAp ? [
                    'id' => (int) $subscriber->wirelessAp->id,
                    'name' => $subscriber->wirelessAp->name,
                    'ssid' => $subscriber->wirelessAp->ssid,
                ] : null,
                'wireless_cpe_mac' => $subscriber->wireless_cpe_mac,
                'wireless_cpe_ip' => $subscriber->wireless_cpe_ip,
                'wireless_signal' => $subscriber->wireless_signal,
                'onu' => $onu ? [
                    'id' => (int) $onu->id,
                    'olt_name' => $onu->olt?->name,
                    'pon_port' => $onu->pon_port,
                    'ont_id' => $onu->ont_id,
                    'serial_number' => $onu->serial_number,
                    'rx_power' => $onu->rx_power,
                    'tx_power' => $onu->tx_power,
                    'distance' => $onu->distance,
                    'oper_status' => $onu->oper_status,
                    'los_alarm' => (bool) $onu->los_alarm,
                    'odb_code' => $onu->odb?->name,
                    'odb_port' => $onu->odb_port,
                ] : null,
                'recent_payments' => $subscriber->payments->sortByDesc('id')->take(10)->values(),
                'recent_tickets' => $subscriber->tickets->sortByDesc('id')->take(10)->map(fn ($t) => $this->serializeTicket($t))->values(),
            ]),
        ]);
    }

    public function updateCustomerLocation(Request $request, Subscriber $subscriber): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $allowed = $this->allowedZoneIds($user);
        if (!$user->is_admin && $subscriber->zone_id && !in_array((int) $subscriber->zone_id, $allowed, true) && (int) $subscriber->assigned_engineer_id !== (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Customer is outside your assigned area.'], 403);
        }

        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy_m' => 'required|numeric|min:0.01|max:500',
            'landmark' => 'nullable|string|max:255',
        ]);

        $accuracy = round((float) $data['accuracy_m'], 2);
        if ($accuracy > 4.0) {
            return response()->json([
                'status' => 'error',
                'message' => "GPS accuracy must be 4.0 meters or better (current: {$accuracy}m). Wait for tighter GNSS satellite lock before saving.",
            ], 422);
        }

        $lat = round((float) $data['latitude'], 7);
        $lng = round((float) $data['longitude'], 7);
        $gpsText = sprintf('%.6f, %.6f', $lat, $lng);
        $landmark = trim((string) ($data['landmark'] ?? ''));

        $subscriber->update([
            'latitude' => $lat,
            'longitude' => $lng,
            'gps_accuracy_m' => $accuracy,
            'gps_locked_at' => now(),
            'gps_locked_by' => $user->id,
        ]);

        $kyc = $subscriber->kyc;
        if ($kyc) {
            $kyc->gps_coordinates = $gpsText;
            if ($landmark !== '') {
                $kyc->landmark = $landmark;
            }
            $kyc->save();
        } else {
            SubscriberKyc::create([
                'subscriber_id' => $subscriber->id,
                'caf_number' => 'CAF-' . strtoupper(Str::random(6)) . '-' . random_int(1000, 9999),
                'gps_coordinates' => $gpsText,
                'landmark' => $landmark !== '' ? $landmark : null,
            ]);
        }

        $subscriber->refresh();
        $this->recordEmployeeGpsPoint($user, $lat, $lng, $accuracy, 'customer_gps', "Pinned Customer {$subscriber->full_name}");
        AuditLog::log('Subscriber', 'Update Customer Location', "Pinned customer {$subscriber->full_name} at {$gpsText} (±{$accuracy}m) via Field App.");

        return response()->json([
            'status' => 'ok',
            'message' => sprintf('Customer location locked (±%.2fm).', $accuracy),
            'customer' => $this->customerDetail($request, $subscriber)->getData(true)['customer'],
        ]);
    }

    private function syncSubscriberGpsFields(Subscriber $sub, array $data, int $userId): void
    {
        $lat = isset($data['latitude']) && is_numeric($data['latitude']) ? (float) $data['latitude'] : null;
        $lng = isset($data['longitude']) && is_numeric($data['longitude']) ? (float) $data['longitude'] : null;
        if (($lat === null || $lng === null) && !empty($data['gps_coordinates'])) {
            if (preg_match('/(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/', (string) $data['gps_coordinates'], $m)) {
                $lat = (float) $m[1];
                $lng = (float) $m[2];
            }
        }
        if ($lat !== null && $lng !== null && abs($lat) <= 90 && abs($lng) <= 180) {
            $sub->latitude = round($lat, 7);
            $sub->longitude = round($lng, 7);
            $sub->gps_accuracy_m = isset($data['gps_accuracy_m']) ? round((float) $data['gps_accuracy_m'], 2) : $sub->gps_accuracy_m;
            $sub->gps_locked_at = now();
            $sub->gps_locked_by = $userId;
        }
    }

    public function submitKyc(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'lead_id' => 'nullable|exists:connection_leads,id',
            'full_name' => 'required|string|max:255',
            'fathers_name' => 'nullable|string|max:255',
            'dob' => 'nullable|string|max:40',
            'gender' => 'nullable|string|max:24',
            'nationality' => 'nullable|string|max:80',
            'occupation' => 'nullable|string|max:120',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'required|string|max:40',
            'alternate_mobile' => 'nullable|string|max:40',
            'national_id' => 'required|string|max:100',
            'identity_proof_type' => 'nullable|string|max:60',
            'address_proof_type' => 'nullable|string|max:60',
            'address_proof_number' => 'nullable|string|max:100',
            'zone_id' => 'required|exists:olt_zones,id',
            'connection_type' => 'nullable|in:Optical Fiber,Wireless,PPPoE,Static',
            'plan_id' => 'nullable|exists:plans,id',
            'address' => 'nullable|string|max:500',
            'building' => 'nullable|string|max:255',
            'landmark' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:120',
            'state' => 'nullable|string|max:120',
            'pin_code' => 'nullable|string|max:20',
            'permanent_address_same' => 'nullable|boolean',
            'perm_house_no' => 'nullable|string|max:120',
            'perm_street' => 'nullable|string|max:255',
            'perm_city' => 'nullable|string|max:120',
            'perm_district' => 'nullable|string|max:120',
            'perm_state' => 'nullable|string|max:120',
            'perm_pin_code' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'gps_coordinates' => 'nullable|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'gps_accuracy_m' => 'nullable|numeric|min:0.01|max:500',
            'billing_name' => 'nullable|string|max:255',
            'gst_number' => 'nullable|string|max:40',
            'installation_charges' => 'nullable|numeric|min:0',
            'security_deposit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'agreed_terms' => 'nullable|boolean',
            'consent_verification' => 'nullable|boolean',
            'consent_notifications' => 'nullable|boolean',
            'identity_proof_front' => 'nullable|file|max:5120',
            'identity_proof_back' => 'nullable|file|max:5120',
            'address_proof_document' => 'nullable|file|max:5120',
            'customer_photo' => 'nullable|file|max:5120',
        ]);

        if (isset($data['gps_accuracy_m']) && (float) $data['gps_accuracy_m'] > 4.0) {
            return response()->json([
                'status' => 'error',
                'message' => 'GPS accuracy must be 4.0 meters or better when locking GPS coordinates.',
            ], 422);
        }

        if ($kycErr = InputValidator::validateKycFields($data, true, true)) {
            return response()->json([
                'status' => 'error',
                'message' => $kycErr,
            ], 422);
        }
        $data['phone'] = InputValidator::normalizePhone($data['phone']) ?: $data['phone'];
        $data['national_id'] = InputValidator::normalizeIdentity($data['national_id'], $data['identity_proof_type'] ?? 'Aadhaar');
        if (!empty($data['gst_number'])) {
            $data['gst_number'] = strtoupper(trim((string) $data['gst_number']));
        }

        $zone = OltZone::findOrFail($data['zone_id']);
        $sub = DB::transaction(function () use ($request, $data, $zone, $user) {
            $sub = new Subscriber([
                'full_name' => $data['full_name'],
                'fathers_name' => $data['fathers_name'] ?? null,
                'phone' => $data['phone'],
                'username' => preg_replace('/[^0-9+]/', '', $data['phone']) ?: $data['phone'],
                'password' => bcrypt(Str::random(10)),
                'national_id' => $data['national_id'],
                'email' => $data['email'] ?? null,
                'building' => $data['building'] ?? null,
                'address' => $data['address'] ?? null,
                'district' => $data['district'] ?? null,
                'state' => $data['state'] ?? null,
                'zone_id' => $zone->id,
                'area' => $zone->name,
                'assigned_engineer_id' => $user->id,
                'connection_type' => $data['connection_type'] ?? 'Optical Fiber',
                'plan_id' => $data['plan_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'Not Activated',
                'kyc_submitted_at' => now(),
                'happy_code' => (string) random_int(100000, 999999),
            ]);
            $this->syncSubscriberGpsFields($sub, $data, $user->id);
            $sub->save();

            $gpsString = !empty($data['gps_coordinates'])
                ? trim((string) $data['gps_coordinates'])
                : (($sub->latitude !== null && $sub->longitude !== null) ? sprintf('%.6f, %.6f', (float) $sub->latitude, (float) $sub->longitude) : null);

            $kycAttrs = [
                'subscriber_id' => $sub->id,
                'caf_number' => 'CAF-' . strtoupper(Str::random(6)) . '-' . random_int(1000, 9999),
                'dob' => $data['dob'] ?? null,
                'gender' => $data['gender'] ?? null,
                'nationality' => $data['nationality'] ?? 'Indian',
                'occupation' => $data['occupation'] ?? null,
                'company_name' => $data['company_name'] ?? null,
                'alternate_mobile' => $data['alternate_mobile'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'village_city' => $zone->name,
                'pin_code' => $data['pin_code'] ?? null,
                'gps_coordinates' => $gpsString,
                'permanent_address_same' => array_key_exists('permanent_address_same', $data) ? (bool) $data['permanent_address_same'] : true,
                'perm_house_no' => $data['perm_house_no'] ?? null,
                'perm_street' => $data['perm_street'] ?? null,
                'perm_city' => $data['perm_city'] ?? null,
                'perm_district' => $data['perm_district'] ?? null,
                'perm_state' => $data['perm_state'] ?? null,
                'perm_pin_code' => $data['perm_pin_code'] ?? null,
                'identity_proof_type' => $data['identity_proof_type'] ?? 'Aadhaar',
                'identity_proof_number' => $data['national_id'],
                'address_proof_type' => $data['address_proof_type'] ?? null,
                'address_proof_number' => $data['address_proof_number'] ?? null,
                'billing_name' => $data['billing_name'] ?? null,
                'gst_number' => $data['gst_number'] ?? null,
                'installation_charges' => (float) ($data['installation_charges'] ?? 0),
                'security_deposit' => (float) ($data['security_deposit'] ?? 0),
                'agreed_terms' => array_key_exists('agreed_terms', $data) ? (bool) $data['agreed_terms'] : true,
                'consent_verification' => array_key_exists('consent_verification', $data) ? (bool) $data['consent_verification'] : true,
                'consent_notifications' => array_key_exists('consent_notifications', $data) ? (bool) $data['consent_notifications'] : true,
            ];
            foreach (['identity_proof_front', 'identity_proof_back', 'address_proof_document', 'customer_photo'] as $fk) {
                if ($request->hasFile($fk)) {
                    $kycAttrs[$fk] = $request->file($fk)->store('kyc_documents', 'public');
                }
            }
            SubscriberKyc::create($kycAttrs);

            Ticket::create([
                'subscriber_id' => $sub->id,
                'assigned_to' => $user->id,
                'zone_id' => $zone->id,
                'category' => 'installation',
                'subject' => 'New ' . ($sub->connection_type ?: 'Optical Fiber') . ' Installation - ' . $sub->full_name,
                'description' => 'Field KYC registered by ' . ($user->full_name ?: $user->username),
                'priority' => 'High',
                'status' => 'Open',
                'happy_code' => $sub->happy_code,
            ]);

            if (!empty($data['lead_id'])) {
                ConnectionLead::where('id', $data['lead_id'])->update([
                    'status' => 'converted',
                    'subscriber_id' => $sub->id,
                    'assigned_engineer_id' => $user->id,
                    'converted_at' => now(),
                ]);
            }

            return $sub;
        });

        return response()->json([
            'status' => 'ok',
            'message' => 'Mobile KYC registered & queued for activation.',
            'job' => $this->serializeInstallJob($sub),
        ]);
    }

    // -------------------------------------------------------------------------
    // Area-Wise Online Connection Leads (Web Bookings -> Area Engineer Queue)
    // -------------------------------------------------------------------------

    public function leads(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $requestedZone = $request->filled('zone_id') ? $request->integer('zone_id') : null;
        $zoneIds = $this->resolveZoneScope($user, $requestedZone);
        $status = trim((string) $request->input('status', ''));
        $search = trim((string) $request->input('q', ''));

        $baseQuery = ConnectionLead::with(['zone', 'plan', 'assignedEngineer'])
            ->when(!$user->is_admin, function ($q) use ($zoneIds, $user) {
                $q->where(function ($lq) use ($zoneIds, $user) {
                    $lq->where('assigned_engineer_id', $user->id);
                    if (!empty($zoneIds)) {
                        $lq->orWhereIn('zone_id', $zoneIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q);

        $list = (clone $baseQuery)
            ->when($status !== '' && in_array($status, ConnectionLead::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($x) use ($search) {
                    $x->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('booking_code', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('area_text', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE status WHEN 'new' THEN 0 WHEN 'feasible' THEN 1 WHEN 'contacted' THEN 2 WHEN 'converted' THEN 3 ELSE 4 END")
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $allCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        return response()->json([
            'status' => 'ok',
            'counts' => [
                'new' => (int) ($allCounts['new'] ?? 0),
                'contacted' => (int) ($allCounts['contacted'] ?? 0),
                'feasible' => (int) ($allCounts['feasible'] ?? 0),
                'converted' => (int) ($allCounts['converted'] ?? 0),
                'cancelled' => (int) ($allCounts['cancelled'] ?? 0),
            ],
            'leads' => $list->map(fn ($l) => $l->toApiArray())->values(),
        ]);
    }

    public function updateLeadStatus(Request $request, ConnectionLead $lead): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $allowed = $this->allowedZoneIds($user);
        if (!$user->is_admin && $lead->zone_id && !in_array((int) $lead->zone_id, $allowed, true) && (int) $lead->assigned_engineer_id !== (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Lead is outside your assigned service area.'], 403);
        }

        $data = $request->validate([
            'status' => 'required|in:' . implode(',', ConnectionLead::STATUSES),
            'notes' => 'nullable|string|max:1000',
            'subscriber_id' => 'nullable|exists:subscribers,id',
        ]);

        $updates = [
            'status' => $data['status'],
            'assigned_engineer_id' => $lead->assigned_engineer_id ?: $user->id,
        ];
        if (array_key_exists('notes', $data) && $data['notes'] !== null) {
            $updates['notes'] = $data['notes'];
        }
        if (!empty($data['subscriber_id'])) {
            $updates['subscriber_id'] = (int) $data['subscriber_id'];
        }
        if ($data['status'] === 'contacted' && !$lead->contacted_at) {
            $updates['contacted_at'] = now();
        }
        if ($data['status'] === 'converted' && !$lead->converted_at) {
            $updates['converted_at'] = now();
        }

        $lead->update($updates);
        AuditLog::log('FieldApp', 'Update Lead Status', "Lead {$lead->booking_code} set to {$data['status']} by " . $user->username);

        return response()->json([
            'status' => 'ok',
            'message' => "Lead #{$lead->booking_code} updated to {$data['status']}.",
            'lead' => $lead->fresh(['zone', 'plan', 'assignedEngineer'])->toApiArray(),
        ]);
    }

    // -------------------------------------------------------------------------
    // Complaints / Field Tickets & Optical / TR-069 Wi-Fi Diagnostics
    // -------------------------------------------------------------------------

    private function serializeTicket(Ticket $t): array
    {
        $t->loadMissing(['subscriber.oltOnus.odb', 'zone', 'assignee', 'comments.user']);
        $onu = $t->subscriber?->oltOnus?->first();
        $meta = $onu ? $this->resolveOnuStatusMeta($onu) : null;

        return [
            'id' => (int) $t->id,
            'subscriber_id' => (int) $t->subscriber_id,
            'subscriber_name' => $t->subscriber?->full_name ?: $t->subscriber?->username,
            'subscriber_phone' => $t->subscriber?->phone,
            'subscriber_address' => $t->subscriber?->address,
            'connection_type' => $t->subscriber?->connection_type,
            'pppoe_username' => $t->subscriber?->pppoe_username,
            'zone_id' => $t->zone_id ? (int) $t->zone_id : $t->subscriber?->zone_id,
            'zone_name' => $t->zone?->name ?: $t->subscriber?->area,
            'assigned_to' => $t->assigned_to ? (int) $t->assigned_to : null,
            'assigned_name' => $t->assignee?->full_name ?: $t->assignee?->username,
            'category' => $t->category ?: 'complaint',
            'subject' => $t->subject,
            'description' => $t->description,
            'status' => $t->status,
            'priority' => $t->priority,
            'happy_code' => $t->happy_code,
            'opm_dbm' => $t->opm_dbm !== null ? (float) $t->opm_dbm : null,
            'closure_notes' => $t->closure_notes,
            'ont_serial' => $onu?->serial_number,
            'ont_rx_power' => $onu?->rx_power,
            'ont_oper_status' => $onu?->oper_status,
            'ont_is_up' => $meta ? $meta['is_up'] : null,
            'ont_status_label' => $meta ? $meta['status_label'] : null,
            'odb_code' => $onu?->odb?->name,
            'odb_port' => $onu?->odb_port,
            'started_at' => $t->started_at?->toIso8601String(),
            'closed_at' => $t->closed_at?->toIso8601String(),
            'created_at' => $t->created_at?->toIso8601String(),
            'comments' => $t->comments->map(fn ($c) => [
                'id' => (int) $c->id,
                'user' => $c->user?->full_name ?: ($c->user?->username ?: 'Staff'),
                'comment' => $c->comment,
                'created_at' => $c->created_at?->toIso8601String(),
            ])->values(),
        ];
    }

    public function tickets(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $requestedZone = $request->filled('zone_id') ? $request->integer('zone_id') : null;
        $zoneIds = $this->resolveZoneScope($user, $requestedZone);

        $query = Ticket::with(['subscriber.oltOnus.odb', 'zone', 'assignee', 'comments.user'])
            ->when(!$user->is_admin, function ($q) use ($zoneIds, $user) {
                $q->where(function ($tq) use ($zoneIds, $user) {
                    $tq->where('assigned_to', $user->id);
                    if (!empty($zoneIds)) {
                        $tq->orWhereIn('zone_id', $zoneIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('category')) {
            $query->where('category', (string) $request->query('category'));
        }

        $items = $query->orderByRaw("CASE WHEN status IN ('Open','Pending') THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn ($t) => $this->serializeTicket($t))
            ->values();

        return response()->json(['status' => 'ok', 'count' => $items->count(), 'tickets' => $items]);
    }

    public function createTicket(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'subscriber_id' => 'required|exists:subscribers,id',
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'nullable|in:Low,Medium,High',
            'category' => 'nullable|in:complaint,installation,los,shifting,disconnection',
        ]);

        $sub = Subscriber::findOrFail($data['subscriber_id']);
        $ticket = Ticket::create([
            'subscriber_id' => $sub->id,
            'assigned_to' => $user->id,
            'zone_id' => $sub->zone_id,
            'category' => $data['category'] ?? 'complaint',
            'subject' => $data['subject'],
            'description' => $data['description'],
            'priority' => $data['priority'] ?? 'Medium',
            'status' => 'Open',
            'happy_code' => (string) random_int(100000, 999999),
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => 'Ticket created.',
            'ticket' => $this->serializeTicket($ticket->fresh()),
        ]);
    }

    public function updateTicketStatus(Request $request, Ticket $ticket): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'status' => 'required|in:Open,Pending,Resolved,Closed',
            'comment' => 'nullable|string|max:1000',
            'closure_notes' => 'nullable|string|max:1000',
            'opm_dbm' => 'nullable|numeric|between:-50,10',
            'happy_code' => 'nullable|string|max:12',
            'proof_photo' => 'nullable|file|max:5120',
        ]);

        if (in_array($data['status'], ['Resolved', 'Closed'], true)) {
            $ticket->loadMissing('subscriber');
            $faultSvc = app(\App\Services\OntFaultTicketService::class);
            if ($ticket->subscriber && $faultSvc->isAutoFaultTicket($ticket)) {
                $health = $faultSvc->evaluateSubscriberOntHealth($ticket->subscriber, true);
                if (!$health['healthy']) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $health['reason'],
                    ], 422);
                }
            }
            if (!empty($ticket->happy_code) && !empty($data['happy_code']) && trim((string) $data['happy_code']) !== trim((string) $ticket->happy_code)) {
                return response()->json(['status' => 'error', 'message' => 'Happy Code OTP mismatch. Ask subscriber for the 6-digit code.'], 422);
            }
        }

        if ($data['status'] === 'Pending' && !$ticket->started_at) {
            $ticket->started_at = now();
        }
        if (in_array($data['status'], ['Resolved', 'Closed'], true)) {
            $ticket->closed_at = now();
        }
        if (!$ticket->assigned_to) {
            $ticket->assigned_to = $user->id;
        }
        $ticket->status = $data['status'];
        if (array_key_exists('opm_dbm', $data) && $data['opm_dbm'] !== null) {
            $ticket->opm_dbm = $data['opm_dbm'];
        }
        if (!empty($data['closure_notes'])) {
            $ticket->closure_notes = $data['closure_notes'];
        }
        if ($request->hasFile('proof_photo')) {
            $ticket->proof_photo = $request->file('proof_photo')->store('ticket_proofs', 'public');
        }
        $ticket->save();

        if (!empty($data['comment'])) {
            $ticket->comments()->create([
                'user_id' => $user->id,
                'comment' => $data['comment'],
            ]);
        }

        return response()->json([
            'status' => 'ok',
            'message' => 'Ticket updated to ' . $ticket->status . '.',
            'ticket' => $this->serializeTicket($ticket->fresh()),
        ]);
    }

    public function subscriberDiagnostics(Request $request, Subscriber $subscriber): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return $this->unauthorized();
        }
        $subscriber->load(['oltOnus.olt', 'oltOnus.odb', 'wirelessAp', 'acsDevice']);
        $onu = $subscriber->oltOnus->first();

        $liveOptics = null;
        if ($onu && $onu->olt && $onu->ont_id && $request->boolean('live', true)) {
            try {
                $diag = $this->oltService->fetchOnuDiagnostics($onu->olt, $onu->pon_port, (int) $onu->ont_id);
                if (!empty($diag) && empty($diag['error'])) {
                    $liveOptics = $diag;
                }
            } catch (\Throwable $e) {
                $liveOptics = ['error' => $e->getMessage()];
            }
        }

        $acsInfo = null;
        $acsDevice = $subscriber->acsDevice ?: AcsDevice::where('subscriber_id', $subscriber->id)->first();
        if ($acsDevice) {
            $acsInfo = ['serial_number' => $acsDevice->serial_number, 'ip_address' => $acsDevice->ip_address];
            try {
                $acsService = app(GenieAcsService::class);
                $rawDev = $acsService->getDeviceData($acsDevice->serial_number);
                if (is_array($rawDev)) {
                    $acsInfo['telemetry'] = $acsService->extractTelemetry($rawDev);
                    $wifiDetails = app(\App\Http\Controllers\PortalWifiController::class)->loadWifiDetails($acsDevice);
                    $acsInfo['ssid_2g'] = $wifiDetails['wifi_2g']['ssid']
                        ?? data_get($rawDev, 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID._value');
                    $acsInfo['ssid_5g'] = $wifiDetails['wifi_5g']['ssid']
                        ?? data_get($rawDev, 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.5.SSID._value');
                    $acsInfo['wifi_2g_idx'] = $wifiDetails['wifi_2g_idx'] ?? 1;
                    $acsInfo['wifi_5g_idx'] = $wifiDetails['wifi_5g_idx'] ?? 5;
                }
            } catch (\Throwable $e) {
                $acsInfo['acs_error'] = $e->getMessage();
            }
        }

        $telemetry = $this->buildSubscriberUsageAndSpeed($subscriber, $request->boolean('live', true));

        return response()->json([
            'status' => 'ok',
            'subscriber' => [
                'id' => (int) $subscriber->id,
                'full_name' => $subscriber->full_name ?: $subscriber->username,
                'connection_type' => $subscriber->connection_type,
                'status' => $subscriber->status,
                'pppoe_username' => $subscriber->pppoe_username,
                'static_ip' => $subscriber->static_ip,
            ],
            'usage' => $telemetry['usage'],
            'live_speed' => $telemetry['live_speed'],
            'onu' => $onu ? [
                'olt_name' => $onu->olt?->name,
                'pon_port' => $onu->pon_port,
                'ont_id' => $onu->ont_id,
                'serial_number' => $onu->serial_number,
                'rx_power' => $liveOptics['rx_power'] ?? $onu->rx_power,
                'tx_power' => $liveOptics['tx_power'] ?? $onu->tx_power,
                'olt_rx_power' => $liveOptics['olt_rx_power'] ?? $onu->olt_rx_power,
                'distance' => $onu->distance,
                'oper_status' => $onu->oper_status,
                'los_alarm' => (bool) $onu->los_alarm,
                'odb_code' => $onu->odb?->name,
                'odb_port' => $onu->odb_port,
            ] : null,
            'wireless' => $subscriber->wirelessAp ? [
                'ap_name' => $subscriber->wirelessAp->name,
                'ssid' => $subscriber->wirelessAp->ssid,
                'cpe_mac' => $subscriber->wireless_cpe_mac,
                'cpe_ip' => $subscriber->wireless_cpe_ip,
                'signal' => $subscriber->wireless_signal,
            ] : null,
            'acs' => $acsInfo,
        ]);
    }

    public function updateWifi(Request $request, Subscriber $subscriber): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'band' => 'nullable|in:2g,5g',
            'band_index' => 'nullable|integer|min:1|max:10',
            'ssid' => 'nullable|string|min:2|max:32',
            'password' => 'nullable|string|min:8|max:63',
        ]);

        $acsDevice = $subscriber->acsDevice ?: AcsDevice::where('subscriber_id', $subscriber->id)->first();
        if (!$acsDevice) {
            return response()->json(['status' => 'error', 'message' => 'No TR-069 / ACS router linked to this subscriber.'], 404);
        }

        if (!empty($data['band']) || !array_key_exists('band_index', $data) || $data['band_index'] === null) {
            $wifiDetails = app(\App\Http\Controllers\PortalWifiController::class)->loadWifiDetails($acsDevice);
            $idx = ($data['band'] ?? '2g') === '5g'
                ? (int) ($wifiDetails['wifi_5g_idx'] ?? 5)
                : (int) ($wifiDetails['wifi_2g_idx'] ?? 1);
        } else {
            $idx = (int) $data['band_index'];
        }
        $prefix = "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}.";
        $params = [];
        if (!empty($data['ssid'])) {
            $params[] = [$prefix . 'SSID', trim($data['ssid']), 'xsd:string'];
        }
        if (!empty($data['password'])) {
            $params[] = [$prefix . 'KeyPassphrase', trim($data['password']), 'xsd:string'];
            $params[] = [$prefix . 'PreSharedKey.1.PreSharedKey', trim($data['password']), 'xsd:string'];
        }
        if (empty($params)) {
            return response()->json(['status' => 'error', 'message' => 'Provide new SSID or Wi-Fi password.'], 422);
        }

        try {
            $acs = app(GenieAcsService::class);
            $acs->setParameterValues($acsDevice->serial_number, $params);
            $acs->refreshObject($acsDevice->serial_number, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}");
            return response()->json(['status' => 'ok', 'message' => 'Wi-Fi update queued via TR-069 ACS.', 'band_index' => $idx]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => 'ACS error: ' . $e->getMessage()], 502);
        }
    }

    // -------------------------------------------------------------------------
    // Mobile HRMS: Shift Check-In/Out, Employee Live GPS Tracing & Leaves
    // -------------------------------------------------------------------------

    private function recordEmployeeGpsPoint(
        User $user,
        float $lat,
        float $lng,
        ?float $accuracyM = null,
        string $eventType = 'ping',
        ?string $note = null,
        ?float $speedMps = null
    ): EmployeeLocation {
        $latR = round($lat, 7);
        $lngR = round($lng, 7);
        $accR = $accuracyM !== null ? round($accuracyM, 2) : null;

        $point = EmployeeLocation::create([
            'user_id' => $user->id,
            'latitude' => $latR,
            'longitude' => $lngR,
            'accuracy_m' => $accR,
            'speed_mps' => $speedMps,
            'event_type' => $eventType,
            'note' => $note,
            'recorded_at' => now(),
        ]);

        $user->update([
            'last_latitude' => $latR,
            'last_longitude' => $lngR,
            'last_gps_accuracy_m' => $accR,
            'last_location_at' => now(),
            'last_location_note' => $note ?: ucwords(str_replace('_', ' ', $eventType)),
        ]);

        return $point;
    }

    public function hrStatus(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $todayAtt = HrAttendance::where('user_id', $user->id)->whereDate('work_date', today())->first();
        $recentAtt = HrAttendance::where('user_id', $user->id)->orderByDesc('work_date')->limit(14)->get();
        $leaves = HrLeave::where('user_id', $user->id)->orderByDesc('id')->limit(15)->get();
        $payrolls = HrPayroll::where('user_id', $user->id)->orderByDesc('pay_month')->limit(6)->get();
        $todayPointsCount = EmployeeLocation::where('user_id', $user->id)->whereDate('recorded_at', today())->count();
        $year = now()->year;
        $clQuota = (int) ($user->casual_leave_quota ?? 12);
        $slQuota = (int) ($user->sick_leave_quota ?? 8);
        $clUsed = (int) HrLeave::where('user_id', $user->id)->where('status', 'approved')->where('leave_type', 'casual')->whereYear('start_date', $year)->sum('days_count');
        $slUsed = (int) HrLeave::where('user_id', $user->id)->where('status', 'approved')->where('leave_type', 'sick')->whereYear('start_date', $year)->sum('days_count');

        return response()->json([
            'status' => 'ok',
            'user' => $this->serializeUser($user->fresh()),
            'duty_status' => $user->duty_status ?: 'off_duty',
            'today_points_count' => $todayPointsCount,
            'leave_balance' => [
                'casual_quota' => $clQuota,
                'casual_used' => $clUsed,
                'casual_remaining' => max(0, $clQuota - $clUsed),
                'sick_quota' => $slQuota,
                'sick_used' => $slUsed,
                'sick_remaining' => max(0, $slQuota - $slUsed),
            ],
            'today_attendance' => $todayAtt ? [
                'id' => (int) $todayAtt->id,
                'work_date' => $todayAtt->work_date?->toDateString(),
                'status' => $todayAtt->status,
                'check_in_at' => $todayAtt->check_in_at?->toIso8601String(),
                'check_out_at' => $todayAtt->check_out_at?->toIso8601String(),
                'check_in_lat' => $todayAtt->check_in_lat,
                'check_in_lng' => $todayAtt->check_in_lng,
                'check_in_accuracy_m' => $todayAtt->check_in_accuracy_m,
                'work_minutes' => $todayAtt->work_minutes,
            ] : null,
            'recent_attendance' => $recentAtt->map(fn ($a) => [
                'work_date' => $a->work_date?->toDateString(),
                'status' => $a->status,
                'check_in_at' => $a->check_in_at?->format('H:i'),
                'check_out_at' => $a->check_out_at?->format('H:i'),
                'work_minutes' => $a->work_minutes,
            ])->values(),
            'leaves' => $leaves->map(fn ($l) => [
                'id' => (int) $l->id,
                'leave_type' => $l->leave_type,
                'start_date' => $l->start_date?->toDateString(),
                'end_date' => $l->end_date?->toDateString(),
                'days_count' => (int) $l->days_count,
                'reason' => $l->reason,
                'status' => $l->status,
                'review_note' => $l->review_note,
            ])->values(),
            'payrolls' => $payrolls->map(fn ($p) => [
                'id' => (int) $p->id,
                'pay_month' => $p->pay_month,
                'base_salary' => (float) $p->base_salary,
                'working_days' => (int) $p->working_days,
                'present_days' => (int) $p->present_days,
                'leave_days' => (int) $p->leave_days,
                'allowances' => (float) ($p->allowances ?? 0),
                'overtime_bonus' => (float) $p->overtime_bonus,
                'deductions' => (float) $p->deductions,
                'advance_deduction' => (float) ($p->advance_deduction ?? 0),
                'net_salary' => (float) $p->net_salary,
                'status' => $p->status,
                'payment_mode' => $p->payment_mode,
                'payment_reference' => $p->payment_reference,
                'paid_at' => $p->paid_at?->toIso8601String(),
                'notes' => $p->notes,
            ])->values(),
        ]);
    }

    public function hrCheckIn(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy_m' => 'required|numeric|min:0.01|max:500',
            'notes' => 'nullable|string|max:255',
        ]);
        $accuracy = round((float) $data['accuracy_m'], 2);
        if ($accuracy > 4.0) {
            return response()->json([
                'status' => 'error',
                'message' => "GPS accuracy must be 4.0 meters or better for Check-In (current: {$accuracy}m).",
            ], 422);
        }

        $lat = round((float) $data['latitude'], 7);
        $lng = round((float) $data['longitude'], 7);
        $today = today()->toDateString();

        $att = HrAttendance::where('user_id', $user->id)->whereDate('work_date', $today)->first();
        if ($att && $att->check_in_at) {
            $att->update(['notes' => $data['notes'] ?? $att->notes]);
        } else {
            $att = HrAttendance::updateOrCreate(
                ['user_id' => $user->id, 'work_date' => $today],
                [
                    'status' => 'present',
                    'check_in_at' => now(),
                    'check_in_lat' => $lat,
                    'check_in_lng' => $lng,
                    'check_in_accuracy_m' => $accuracy,
                    'notes' => $data['notes'] ?? 'Mobile Shift Check-In',
                ]
            );
        }

        $user->duty_status = 'on_duty';
        $user->save();
        $this->recordEmployeeGpsPoint($user, $lat, $lng, $accuracy, 'check_in', $data['notes'] ?? 'Shift Check-In');
        AuditLog::log('HRMS', 'Employee Check-In', "{$user->username} checked in at {$lat}, {$lng} (±{$accuracy}m)");

        return $this->hrStatus($request);
    }

    public function hrCheckOut(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy_m' => 'required|numeric|min:0.01|max:500',
            'notes' => 'nullable|string|max:255',
        ]);
        $accuracy = round((float) $data['accuracy_m'], 2);
        if ($accuracy > 4.0) {
            return response()->json([
                'status' => 'error',
                'message' => "GPS accuracy must be 4.0 meters or better for Check-Out (current: {$accuracy}m).",
            ], 422);
        }

        $lat = round((float) $data['latitude'], 7);
        $lng = round((float) $data['longitude'], 7);
        $today = today()->toDateString();

        $att = HrAttendance::where('user_id', $user->id)->whereDate('work_date', $today)->first();
        $workMinutes = ($att && $att->check_in_at) ? max(1, (int) $att->check_in_at->diffInMinutes(now())) : null;
        if ($att) {
            $att->update([
                'check_out_at' => now(),
                'check_out_lat' => $lat,
                'check_out_lng' => $lng,
                'check_out_accuracy_m' => $accuracy,
                'work_minutes' => $workMinutes,
                'notes' => $data['notes'] ?? $att->notes,
            ]);
        } else {
            HrAttendance::create([
                'user_id' => $user->id,
                'work_date' => $today,
                'status' => 'present',
                'check_out_at' => now(),
                'check_out_lat' => $lat,
                'check_out_lng' => $lng,
                'check_out_accuracy_m' => $accuracy,
                'notes' => $data['notes'] ?? 'Mobile Shift Check-Out',
            ]);
        }

        $user->duty_status = 'off_duty';
        $user->save();
        $this->recordEmployeeGpsPoint($user, $lat, $lng, $accuracy, 'check_out', $data['notes'] ?? 'Shift Check-Out');
        AuditLog::log('HRMS', 'Employee Check-Out', "{$user->username} checked out at {$lat}, {$lng} (±{$accuracy}m)");

        return $this->hrStatus($request);
    }

    public function hrPingLocation(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'accuracy_m' => 'nullable|numeric|min:0.01|max:500',
            'speed_mps' => 'nullable|numeric|min:0|max:100',
            'event_type' => 'nullable|string|max:32',
            'note' => 'nullable|string|max:255',
        ]);

        $pt = $this->recordEmployeeGpsPoint(
            $user,
            (float) $data['latitude'],
            (float) $data['longitude'],
            isset($data['accuracy_m']) ? (float) $data['accuracy_m'] : null,
            $data['event_type'] ?? 'ping',
            $data['note'] ?? 'Live Field Tracking',
            isset($data['speed_mps']) ? (float) $data['speed_mps'] : null
        );

        return response()->json([
            'status' => 'ok',
            'point' => [
                'id' => (int) $pt->id,
                'latitude' => (float) $pt->latitude,
                'longitude' => (float) $pt->longitude,
                'accuracy_m' => $pt->accuracy_m,
                'recorded_at' => $pt->recorded_at?->toIso8601String(),
            ],
        ]);
    }

    public function hrSubmitLeave(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'leave_type' => 'required|in:casual,sick,earned,unpaid',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
        ]);

        $start = \Carbon\Carbon::parse($data['start_date'])->startOfDay();
        $end = \Carbon\Carbon::parse($data['end_date'])->startOfDay();
        $days = max(1, (int) $start->diffInDays($end) + 1);

        $leave = HrLeave::create([
            'user_id' => $user->id,
            'leave_type' => $data['leave_type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days_count' => $days,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        AuditLog::log('HRMS', 'Apply Leave', "{$user->username} requested {$days}d {$data['leave_type']} leave");

        return response()->json([
            'status' => 'ok',
            'message' => 'Leave application submitted for approval.',
            'leave_id' => (int) $leave->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // ONT Recovery Dispatch Queue (Admin -> Field Engineer Pickup)
    // -------------------------------------------------------------------------

    private function serializeRecovery(OntRecovery $r): array
    {
        $r->loadMissing(['subscriber', 'zone', 'olt', 'odb', 'assignee', 'requester']);
        return [
            'id' => (int) $r->id,
            'subscriber_id' => $r->subscriber_id ? (int) $r->subscriber_id : null,
            'onu_id' => $r->onu_id ? (int) $r->onu_id : null,
            'olt_id' => $r->olt_id ? (int) $r->olt_id : null,
            'olt_name' => $r->olt?->name,
            'odb_id' => $r->odb_id ? (int) $r->odb_id : null,
            'zone_id' => $r->zone_id ? (int) $r->zone_id : null,
            'zone_name' => $r->zone?->name ?: $r->subscriber?->area,
            'assigned_to' => $r->assigned_to ? (int) $r->assigned_to : null,
            'assigned_name' => $r->assignee?->full_name ?: $r->assignee?->username,
            'requested_by_name' => $r->requester?->full_name ?: ($r->requester?->username ?: 'Admin'),
            'customer_name' => (string) $r->customer_name,
            'customer_phone' => $r->customer_phone,
            'customer_address' => $r->customer_address,
            'ont_serial' => $r->ont_serial,
            'ont_model' => $r->ont_model,
            'pon_port' => $r->pon_port,
            'fat_code' => $r->fat_code ?: $r->odb?->name,
            'fat_port' => $r->fat_port ? (int) $r->fat_port : null,
            'recover_ont' => (bool) $r->recover_ont,
            'recover_adapter' => (bool) $r->recover_adapter,
            'recover_patch_cord' => (bool) $r->recover_patch_cord,
            'recover_router' => (bool) $r->recover_router,
            'other_accessories' => $r->other_accessories,
            'requested_items' => $r->requestedItemsList(),
            'reason' => $r->reason,
            'notes' => $r->notes,
            'status' => (string) $r->status,
            'recovered_items' => $r->recovered_items_json ?: null,
            'completion_notes' => $r->completion_notes,
            'requested_at' => $r->requested_at?->toIso8601String() ?: $r->created_at?->toIso8601String(),
            'recovered_at' => $r->recovered_at?->toIso8601String(),
        ];
    }

    private function collectEngineerRecoveries(User $user, ?int $requestedZone = null, ?array $oltIds = null, ?string $statusFilter = null): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('ont_recoveries')) {
            return [
                'counts' => ['pending' => 0, 'in_progress' => 0, 'recovered' => 0],
                'recoveries' => [],
            ];
        }

        $zoneIds = $this->resolveZoneScope($user, $requestedZone);
        $oltIds = $oltIds ?? $this->allowedOltIds($user, $requestedZone, $requestedZone === null);

        $baseQuery = OntRecovery::with(['subscriber', 'zone', 'olt', 'odb', 'assignee', 'requester'])
            ->where('status', '!=', 'Cancelled')
            ->when(!$user->is_admin, function ($q) use ($user, $zoneIds, $oltIds) {
                $q->where(function ($rq) use ($user, $zoneIds, $oltIds) {
                    $rq->where('assigned_to', $user->id);
                    if (!empty($zoneIds)) {
                        $rq->orWhereIn('zone_id', $zoneIds);
                    }
                    if (!empty($oltIds)) {
                        $rq->orWhereIn('olt_id', $oltIds);
                    }
                });
            }, fn ($q) => $requestedZone ? $q->where('zone_id', $requestedZone) : $q);

        $all = (clone $baseQuery)
            ->orderByRaw("CASE status WHEN 'Pending' THEN 0 WHEN 'In Progress' THEN 1 WHEN 'Recovered' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->limit(120)
            ->get();

        $counts = [
            'pending' => $all->where('status', 'Pending')->count(),
            'in_progress' => $all->where('status', 'In Progress')->count(),
            'recovered' => $all->where('status', 'Recovered')->count(),
        ];

        $filtered = ($statusFilter && $statusFilter !== 'all')
            ? ($statusFilter === 'active'
                ? $all->whereIn('status', ['Pending', 'In Progress'])
                : $all->where('status', $statusFilter))
            : $all;

        return [
            'counts' => $counts,
            'recoveries' => $filtered->map(fn ($r) => $this->serializeRecovery($r))->values()->all(),
        ];
    }

    public function recoveries(Request $request): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $requestedZone = $request->filled('zone_id') ? $request->integer('zone_id') : null;
        $statusFilter = trim((string) $request->query('status', 'all'));
        $search = strtolower(trim((string) $request->query('q', '')));

        $data = $this->collectEngineerRecoveries($user, $requestedZone, null, $statusFilter);
        $list = $data['recoveries'];
        if ($search !== '') {
            $list = array_values(array_filter($list, function ($row) use ($search) {
                $hay = strtolower(implode(' ', array_filter([
                    $row['customer_name'] ?? '',
                    $row['customer_phone'] ?? '',
                    $row['customer_address'] ?? '',
                    $row['ont_serial'] ?? '',
                    $row['fat_code'] ?? '',
                    $row['pon_port'] ?? '',
                    $row['reason'] ?? '',
                ])));
                return str_contains($hay, $search);
            }));
        }

        return response()->json([
            'status' => 'ok',
            'counts' => $data['counts'],
            'recoveries' => $list,
        ]);
    }

    public function updateRecoveryStatus(Request $request, OntRecovery $recovery): JsonResponse
    {
        if (!$user = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $data = $request->validate([
            'status' => 'required|in:In Progress,Recovered',
            'collected_ont' => 'nullable|boolean',
            'collected_adapter' => 'nullable|boolean',
            'collected_patch_cord' => 'nullable|boolean',
            'collected_router' => 'nullable|boolean',
            'completion_notes' => 'nullable|string|max:1000',
            'proof_photo' => 'nullable|file|max:5120',
        ]);

        if (!$recovery->assigned_to) {
            $recovery->assigned_to = $user->id;
        }
        $recovery->status = $data['status'];
        if (!empty($data['completion_notes'])) {
            $recovery->completion_notes = trim((string) $data['completion_notes']);
        }
        if ($data['status'] === 'Recovered') {
            $recovery->recovered_at = now();
            $recovery->recovered_items_json = [
                'ont' => $request->has('collected_ont') ? $request->boolean('collected_ont') : (bool) $recovery->recover_ont,
                'adapter' => $request->has('collected_adapter') ? $request->boolean('collected_adapter') : (bool) $recovery->recover_adapter,
                'patch_cord' => $request->has('collected_patch_cord') ? $request->boolean('collected_patch_cord') : (bool) $recovery->recover_patch_cord,
                'router' => $request->has('collected_router') ? $request->boolean('collected_router') : (bool) $recovery->recover_router,
            ];
        }
        if ($request->hasFile('proof_photo')) {
            $recovery->proof_photo = $request->file('proof_photo')->store('recovery_proofs', 'public');
        }
        $recovery->save();

        AuditLog::log('ODN', 'ONT Recovery Update', "Recovery #{$recovery->id} ({$recovery->customer_name}) marked {$recovery->status} by {$user->username}");

        return response()->json([
            'status' => 'ok',
            'message' => "ONT Recovery #{$recovery->id} marked {$recovery->status}.",
            'recovery' => $this->serializeRecovery($recovery->fresh()),
        ]);
    }
}
