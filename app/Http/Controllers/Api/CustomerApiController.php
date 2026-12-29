<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PortalDashboardController;
use App\Http\Controllers\PortalWifiController;
use App\Models\Advertisement;
use App\Models\Invoice;
use App\Models\MikrotikRouter;
use App\Models\NotificationSetting;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Recharge;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\SubscriberDataUsage;
use App\Models\Tax;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Services\GenieAcsService;
use App\Services\MikrotikService;
use App\Services\NotificationService;
use App\Support\InputValidator;
use Carbon\Carbon;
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
 * Customer Self-Care Mobile App REST API (Airtel Thanks / JioHome style).
 *
 * Authentication: Subscriber web session OR Bearer token from POST /api/customer/login.
 */
class CustomerApiController extends Controller
{
    protected function authenticate(Request $request): ?Subscriber
    {
        $bearer = $request->bearerToken();
        if ($bearer) {
            $sub = Subscriber::with(['plan', 'zone', 'kyc'])
                ->where('api_token', hash('sha256', $bearer))
                ->first();
            if ($sub) {
                return $sub;
            }
        }
        if (Auth::guard('subscriber')->check()) {
            return Subscriber::with(['plan', 'zone', 'kyc'])->find(Auth::guard('subscriber')->id());
        }
        return null;
    }

    protected function unauthorized(): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Unauthenticated subscriber session.'], 401);
    }

    protected function resolveSubscriber(string $identifier): ?Subscriber
    {
        $raw = trim($identifier);
        if ($raw === '') {
            return null;
        }
        $lower = strtolower($raw);
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        $phone10 = (strlen($digits) >= 10) ? substr($digits, -10) : $digits;

        return Subscriber::with(['plan', 'zone', 'kyc'])
            ->where(function ($q) use ($raw, $lower, $phone10) {
                $q->where('username', $raw)
                    ->orWhereRaw('LOWER(username) = ?', [$lower])
                    ->orWhereRaw('LOWER(email) = ?', [$lower])
                    ->orWhere('phone', $raw)
                    ->orWhere('pppoe_username', $raw);
                if (!empty($phone10) && strlen($phone10) === 10) {
                    $q->orWhere('phone', 'like', "%{$phone10}%")
                        ->orWhere('username', 'like', "%{$phone10}%");
                }
            })
            ->first();
    }

    protected function paymentSettings(): array
    {
        $raw = DB::table('settings')
            ->whereIn('key', [
                'razorpay_enabled', 'razorpay_key_id', 'razorpay_key_secret',
                'cashfree_enabled', 'cashfree_app_id', 'cashfree_secret_key', 'cashfree_environment',
                'payu_enabled', 'payu_merchant_key', 'payu_merchant_salt', 'payu_environment',
            ])
            ->pluck('value', 'key')
            ->toArray();

        $active = [];
        if (($raw['razorpay_enabled'] ?? '0') === '1' && !empty(trim((string) ($raw['razorpay_key_id'] ?? ''))) && !empty(trim((string) ($raw['razorpay_key_secret'] ?? '')))) {
            $active['razorpay'] = 'Razorpay';
        }
        if (($raw['cashfree_enabled'] ?? '0') === '1' && !empty(trim((string) ($raw['cashfree_app_id'] ?? ''))) && !empty(trim((string) ($raw['cashfree_secret_key'] ?? '')))) {
            $active['cashfree'] = 'Cashfree';
        }
        if (($raw['payu_enabled'] ?? '0') === '1' && !empty(trim((string) ($raw['payu_merchant_key'] ?? ''))) && !empty(trim((string) ($raw['payu_merchant_salt'] ?? '')))) {
            $active['payu'] = 'PayU Money';
        }
        return ['raw' => $raw, 'active' => $active];
    }

    protected function gstPercent(?Subscriber $sub = null): float
    {
        if ($sub?->plan && $sub->plan->gst_percentage !== null) {
            return (float) $sub->plan->gst_percentage;
        }
        $rate = DB::table('taxes')->where('is_active', true)->where('name', 'GST')->value('rate_percent');
        return $rate !== null ? (float) $rate : 18.0;
    }

    protected function authenticateFromQueryOrBearer(Request $request): ?Subscriber
    {
        if ($sub = $this->authenticate($request)) {
            return $sub;
        }
        $qToken = trim((string) $request->query('token', ''));
        if ($qToken !== '') {
            return Subscriber::with(['plan', 'zone', 'kyc'])
                ->where('api_token', hash('sha256', $qToken))
                ->first();
        }
        return null;
    }

    protected function saveTicketAttachmentBase64(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        if (str_contains($raw, ',')) {
            $raw = explode(',', $raw, 2)[1];
        }
        $bin = base64_decode($raw, true);
        if ($bin === false) {
            return null;
        }
        $dir = public_path('uploads/tickets');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $fname = time() . '_' . uniqid() . '.jpg';
        file_put_contents($dir . DIRECTORY_SEPARATOR . $fname, $bin);
        return asset('uploads/tickets/' . $fname);
    }

    protected function serializeSubscriber(Subscriber $sub): array
    {
        $sub->loadMissing(['plan', 'zone', 'kyc', 'oltOnus.olt', 'oltOnus.odb', 'wirelessAp', 'mikrotikRouter']);
        $onu = $sub->oltOnus->first();
        $daysLeft = null;
        if (!empty($sub->expiry_date)) {
            $daysLeft = (int) now()->startOfDay()->diffInDays(Carbon::parse($sub->expiry_date)->startOfDay(), false);
        }
        $company = Setting::where('group', 'company_profile')->pluck('value', 'key')->toArray();

        return [
            'id' => (int) $sub->id,
            'username' => (string) $sub->username,
            'full_name' => (string) ($sub->full_name ?: $sub->username),
            'phone' => (string) ($sub->phone ?? ''),
            'email' => $sub->email,
            'status' => (string) ($sub->status ?: 'Active'),
            'connection_type' => (string) ($sub->connection_type ?: 'Optical Fiber'),
            'plan_id' => $sub->plan_id ? (int) $sub->plan_id : null,
            'plan_name' => $sub->plan?->plan_name ?: $sub->plan_name,
            'download_mbps' => (float) ($sub->plan?->download_mbps ?? 100),
            'upload_mbps' => (float) ($sub->plan?->upload_mbps ?? 100),
            'monthly_price' => (float) ($sub->monthly_price ?: ($sub->plan?->monthly_price ?? 0)),
            'expiry_date' => $sub->expiry_date ? Carbon::parse($sub->expiry_date)->toDateString() : null,
            'days_remaining' => $daysLeft,
            'balance' => (float) ($sub->balance ?? 0),
            'pppoe_username' => $sub->pppoe_username,
            'static_ip' => $sub->static_ip,
            'public_ip' => $sub->public_ip,
            'mac_address' => $sub->mac_address,
            'router_name' => $sub->mikrotikRouter?->name ?: 'Core Gateway',
            'area' => $sub->zone?->name ?: $sub->area,
            'address' => $sub->address,
            'district' => $sub->district,
            'state' => $sub->state,
            'caf_number' => $sub->kyc?->caf_number,
            'ont_serial' => $onu?->serial_number,
            'ont_rx_power' => $onu?->rx_power,
            'ont_status' => $onu?->oper_status,
            'fat_code' => $onu?->odb?->name,
            'company_name' => $company['company_name'] ?? config('app.name', 'ABSNET Broadband'),
            'support_phone' => $company['company_phone'] ?? $company['support_phone'] ?? null,
            'whatsapp_phone' => $company['whatsapp_phone'] ?? $company['company_phone'] ?? $company['support_phone'] ?? null,
        ];
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => 'required|string|max:160',
            'password' => 'required|string|max:160',
        ]);

        $inputUsername = trim((string) $data['username']);
        $password = trim((string) $data['password']);

        $subscriber = $this->resolveSubscriber($inputUsername);
        if (!$subscriber) {
            return response()->json([
                'status' => 'error',
                'message' => 'No customer account found matching that Username, Mobile, or Email.',
            ], 401);
        }

        $passwordMatches = false;
        try {
            if (!empty($subscriber->password) && Hash::check($password, $subscriber->password)) {
                $passwordMatches = true;
            }
        } catch (\RuntimeException $e) {}

        if (!$passwordMatches && $subscriber->password === $password) {
            $passwordMatches = true;
        } elseif (!$passwordMatches && !empty($subscriber->pppoe_password) && $subscriber->pppoe_password === $password) {
            $passwordMatches = true;
        } elseif (!$passwordMatches && !empty($subscriber->phone)) {
            $subPhoneClean = preg_replace('/[^0-9]/', '', (string) $subscriber->phone) ?? '';
            if ($subPhoneClean !== '' && ($password === $subPhoneClean || $password === substr($subPhoneClean, -10))) {
                $passwordMatches = true;
            }
        }

        if (!$passwordMatches) {
            return response()->json([
                'status' => 'error',
                'message' => 'Incorrect password. Please check or use Forgot Password.',
            ], 401);
        }

        $plain = Str::random(60);
        $subscriber->forceFill(['api_token' => hash('sha256', $plain)])->save();
        $pg = $this->paymentSettings();

        return response()->json([
            'status' => 'ok',
            'token' => $plain,
            'customer' => $this->serializeSubscriber($subscriber),
            'settings' => [
                'company_name' => config('app.name', 'ABSNET Broadband'),
                'currency' => 'INR',
                'gst_percent' => $this->gstPercent($subscriber),
                'active_gateways' => $pg['active'],
            ],
        ]);
    }

    public function forgotSendOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => 'required|string|max:160',
            'channel' => 'required|in:sms,whatsapp,email,account_id',
            'phone' => 'nullable|string|max:30',
        ]);

        $subscriber = $this->resolveSubscriber((string) $data['identifier']);
        if (!$subscriber) {
            return response()->json([
                'status' => 'error',
                'message' => 'No customer account found matching those details.',
            ], 404);
        }

        $channel = (string) $data['channel'];
        if ($channel === 'account_id') {
            $inputPhone = InputValidator::normalizePhone($data['phone'] ?? '');
            $subPhone = InputValidator::normalizePhone($subscriber->phone ?? '');
            if ($inputPhone === '' || $subPhone === '' || $inputPhone !== $subPhone) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Registered mobile number verification failed.',
                ], 422);
            }
            $resetToken = Str::random(40);
            Cache::put("cust_pwd_reset:{$resetToken}", ['subscriber_id' => $subscriber->id], now()->addMinutes(10));

            return response()->json([
                'status' => 'ok',
                'verified' => true,
                'reset_token' => $resetToken,
                'username' => $subscriber->username,
                'message' => 'Account verified! Enter your new password below.',
            ]);
        }

        if ($channel === 'email') {
            if (empty($subscriber->email) || InputValidator::validateEmail($subscriber->email, true) !== null) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No valid email address is registered on this account. Try SMS, WhatsApp, or Username + Mobile.',
                ], 422);
            }
            $parts = explode('@', (string) $subscriber->email);
            $masked = substr($parts[0], 0, 2) . '***@' . ($parts[1] ?? 'email.com');
        } else {
            $subPhone = InputValidator::normalizePhone($subscriber->phone ?? '');
            if ($subPhone === '') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No registered mobile number found on this account.',
                ], 422);
            }
            $masked = '******' . substr($subPhone, -4);
        }

        $otp = (string) random_int(100000, 999999);
        $challengeToken = Str::random(40);
        Cache::put("cust_pwd_otp:{$challengeToken}", [
            'subscriber_id' => $subscriber->id,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
        ], now()->addMinutes(10));

        try {
            $setting = NotificationSetting::where('provider', $channel)->first();
            $config = ($setting && is_array($setting->config)) ? $setting->config : [];
            if ($channel === 'email') {
                $config['to_email'] = $subscriber->email;
            } else {
                $config['phone_number'] = InputValidator::normalizePhone($subscriber->phone) ?: $subscriber->phone;
            }

            $svc = app(NotificationService::class);
            if ($channel === 'email') {
                $svc->sendPasswordResetOtp($config, $otp, $subscriber->full_name ?: $subscriber->username);
            } else {
                $svc->sendTest($channel, $config, "Your ABSNET Customer Portal verification code is: {$otp}. Valid for 10 minutes.");
            }
        } catch (\Throwable $e) {
            Cache::forget("cust_pwd_otp:{$challengeToken}");
            Log::warning("Customer OTP dispatch failed via {$channel}: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Could not send OTP via ' . strtoupper($channel) . '. Try Username + Mobile verification.',
            ], 422);
        }

        return response()->json([
            'status' => 'ok',
            'step' => 'otp',
            'challenge_token' => $challengeToken,
            'username' => $subscriber->username,
            'masked_target' => $masked,
            'message' => '6-digit OTP sent via ' . strtoupper($channel) . " to {$masked}.",
        ]);
    }

    public function forgotResetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'challenge_token' => 'nullable|string|max:80',
            'otp' => 'nullable|string|max:12',
            'reset_token' => 'nullable|string|max:80',
            'new_password' => 'required|string|min:4|max:100|confirmed',
        ]);

        $subscriberId = null;
        if (!empty($data['reset_token'])) {
            $cacheKey = 'cust_pwd_reset:' . trim((string) $data['reset_token']);
            $record = Cache::get($cacheKey);
            if (!is_array($record) || empty($record['subscriber_id'])) {
                return response()->json(['status' => 'error', 'message' => 'Reset session expired. Verify again.'], 422);
            }
            $subscriberId = (int) $record['subscriber_id'];
            Cache::forget($cacheKey);
        } else {
            $challenge = trim((string) ($data['challenge_token'] ?? ''));
            $otp = trim((string) ($data['otp'] ?? ''));
            if ($challenge === '' || !preg_match('/^\d{6}$/', $otp)) {
                return response()->json(['status' => 'error', 'message' => 'Enter the 6-digit OTP code.'], 422);
            }
            $cacheKey = "cust_pwd_otp:{$challenge}";
            $record = Cache::get($cacheKey);
            if (!is_array($record) || empty($record['subscriber_id']) || empty($record['otp_hash'])) {
                return response()->json(['status' => 'error', 'message' => 'OTP expired or invalid.'], 422);
            }
            if ((int) ($record['attempts'] ?? 0) >= 5) {
                Cache::forget($cacheKey);
                return response()->json(['status' => 'error', 'message' => 'Too many incorrect OTP attempts. Request a new OTP.'], 429);
            }
            if (!Hash::check($otp, (string) $record['otp_hash'])) {
                $record['attempts'] = ((int) ($record['attempts'] ?? 0)) + 1;
                Cache::put($cacheKey, $record, now()->addMinutes(10));
                return response()->json(['status' => 'error', 'message' => 'Incorrect OTP entered.'], 422);
            }
            $subscriberId = (int) $record['subscriber_id'];
            Cache::forget($cacheKey);
        }

        $subscriber = Subscriber::find($subscriberId);
        if (!$subscriber) {
            return response()->json(['status' => 'error', 'message' => 'Subscriber account not found.'], 404);
        }

        $subscriber->password = Hash::make($data['new_password']);
        $subscriber->pppoe_password = $data['new_password'];
        $subscriber->api_token = null;
        $subscriber->save();

        return response()->json([
            'status' => 'ok',
            'username' => $subscriber->username,
            'message' => 'Password reset successful! Sign in with your new password.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $pg = $this->paymentSettings();
        return response()->json([
            'status' => 'ok',
            'customer' => $this->serializeSubscriber($sub),
            'settings' => [
                'company_name' => config('app.name', 'ABSNET Broadband'),
                'currency' => 'INR',
                'gst_percent' => $this->gstPercent($sub),
                'active_gateways' => $pg['active'],
            ],
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'email' => 'nullable|string|max:160',
            'new_password' => 'nullable|string|min:6|max:100|confirmed',
        ]);

        if (array_key_exists('email', $data) && trim((string) $data['email']) !== '') {
            if ($err = InputValidator::validateEmail($data['email'], false, 'Email address')) {
                return response()->json(['status' => 'error', 'message' => $err], 422);
            }
            $sub->email = trim((string) $data['email']);
        }
        if (!empty($data['new_password'])) {
            $sub->password = Hash::make($data['new_password']);
        }
        $sub->save();

        return response()->json([
            'status' => 'ok',
            'message' => 'Profile updated.',
            'customer' => $this->serializeSubscriber($sub->fresh(['plan', 'zone', 'kyc'])),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $sub->forceFill(['api_token' => null])->save();
        return response()->json(['status' => 'ok', 'message' => 'Logged out.']);
    }

    public function dashboard(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $portalDash = app(PortalDashboardController::class);
        SubscriberDataUsage::ensureCounterTrackingReady();
        $portalDash->syncSubscriberLiveUsage($sub);

        $currentMonth = Carbon::now()->format('Y-m');
        $usageRecords = SubscriberDataUsage::where('subscriber_id', $sub->id)
            ->where('date', 'like', $currentMonth . '%')
            ->get();

        $totalDl = (int) $usageRecords->sum('download_bytes');
        $totalUl = (int) $usageRecords->sum('upload_bytes');
        $totalBytes = (int) $usageRecords->sum('total_bytes');

        $past7Rows = SubscriberDataUsage::where('subscriber_id', $sub->id)
            ->where('date', '>=', Carbon::now()->subDays(6)->toDateString())
            ->get()
            ->keyBy('date');

        $past7 = collect();
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i);
            $dKey = $day->toDateString();
            $rec = $past7Rows->get($dKey);
            $past7->push([
                'date' => $dKey,
                'label' => $day->format('D'),
                'download_gb' => $rec ? round($rec->download_bytes / 1073741824, 2) : 0.0,
                'upload_gb' => $rec ? round($rec->upload_bytes / 1073741824, 2) : 0.0,
            ]);
        }

        $unpaidInvoices = Invoice::where('subscriber_id', $sub->id)
            ->whereIn('status', ['Unpaid', 'Overdue', 'Partial'])
            ->orderByDesc('issue_date')
            ->get();

        $faultService = app(\App\Services\OntFaultTicketService::class);
        $visibleComplaints = $faultService->getCustomerDashboardComplaints($sub);
        $openTicketsCount = $visibleComplaints->count();
        $activeComplaints = $visibleComplaints->map(fn ($t) => [
            'id' => (int) $t->id,
            'complaint_number' => '#' . $t->id,
            'subject' => (string) $t->subject,
            'status' => (string) $t->status,
            'priority' => (string) $t->priority,
            'category' => (string) ($t->category ?: 'complaint'),
            'is_auto_fault' => $faultService->isAutoFaultTicket($t),
            'assigned_engineer_name' => $t->assignee?->full_name ?: $t->assignee?->username,
            'assigned_engineer_phone' => $t->assignee?->phone,
            'created_human' => $t->created_at?->diffForHumans(),
        ])->values();

        $ads = Advertisement::where('is_active', true)
            ->whereIn('position', ['dashboard', 'all', 'popup'])
            ->orderBy('sort_order', 'asc')
            ->orderByDesc('id')
            ->get(['id', 'title', 'subtitle', 'image_path', 'target_url', 'position'])
            ->map(fn ($a) => [
                'id' => (int) $a->id,
                'title' => (string) $a->title,
                'description' => (string) ($a->subtitle ?? ''),
                'image_url' => !empty($a->image_path) ? asset(ltrim((string) $a->image_path, '/')) : null,
                'link_url' => $a->target_url,
                'position' => (string) ($a->position ?: 'dashboard'),
            ])->values();

        try {
            $speedData = app(MikrotikService::class)->getSubscriberLiveSpeed($sub);
        } catch (\Throwable $e) {
            $maxDl = (float) ($sub->plan?->download_mbps ?? 100);
            $maxUl = (float) ($sub->plan?->upload_mbps ?? 100);
            $speedData = [
                'status' => 'offline',
                'download_mbps' => $maxDl,
                'upload_mbps' => $maxUl,
                'current_download' => 0.0,
                'current_upload' => 0.0,
                'current_download_bps' => 0,
                'current_upload_bps' => 0,
                'session_download_bytes' => 0,
                'session_upload_bytes' => 0,
                'ping_ms' => 0,
                'max_download' => $maxDl,
                'max_upload' => $maxUl,
                'utilization_percent' => 0.0,
            ];
        }

        $gstPct = $this->gstPercent($sub);
        $basePrice = (float) ($sub->monthly_price ?: ($sub->plan?->monthly_price ?? 0));
        $renewalWithGst = round($basePrice + ($basePrice * $gstPct / 100), 2);
        $pg = $this->paymentSettings();

        $wifiCtrl = app(PortalWifiController::class);
        $acsDevice = $wifiCtrl->getSubscriberAcsDevice($sub);
        $routerLive = $acsDevice ? $wifiCtrl->resolveLiveRouterStatus($acsDevice, $sub) : null;

        return response()->json([
            'status' => 'ok',
            'customer' => $this->serializeSubscriber($sub),
            'is_online' => ($routerLive ? $routerLive['is_online'] : (($speedData['status'] ?? 'offline') === 'online')),
            'router' => $acsDevice ? [
                'id' => (int) $acsDevice->id,
                'serial_number' => $acsDevice->serial_number,
                'model' => $acsDevice->product_class ?: $acsDevice->model_name,
                'manufacturer' => $acsDevice->manufacturer,
                'status' => $routerLive['status'] ?? $acsDevice->status,
                'is_online' => $routerLive['is_online'] ?? (strtolower((string) $acsDevice->status) === 'online'),
                'latency_ms' => $routerLive['latency_ms'] ?? null,
                'ip_address' => $acsDevice->ip_address,
            ] : null,
            'speed' => $speedData,
            'usage_month' => [
                'month' => $currentMonth,
                'download_bytes' => $totalDl,
                'upload_bytes' => $totalUl,
                'total_bytes' => $totalBytes,
                'download_gb' => round($totalDl / 1073741824, 2),
                'upload_gb' => round($totalUl / 1073741824, 2),
                'total_gb' => round($totalBytes / 1073741824, 2),
                'data_limit_gb' => ($sub->plan?->data_cap_gb ?? null) ? round((float) $sub->plan->data_cap_gb, 2) : null,
            ],
            'sparkline_7d' => $past7,
            'billing_summary' => [
                'unpaid_count' => $unpaidInvoices->count(),
                'unpaid_total' => round((float) $unpaidInvoices->sum('total_amount'), 2),
                'renewal_total_with_gst' => $renewalWithGst,
                'gst_percent' => $gstPct,
                'active_gateways' => $pg['active'],
            ],
            'open_tickets_count' => $openTicketsCount,
            'active_complaints' => $activeComplaints,
            'advertisements' => $ads,
        ]);
    }

    public function usage(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $portalDash = app(PortalDashboardController::class);
        SubscriberDataUsage::ensureCounterTrackingReady();
        $portalDash->syncSubscriberLiveUsage($sub);

        $period = $request->query('period', 'daily');
        if (!in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
            $period = 'daily';
        }

        $currentMonth = Carbon::now()->format('Y-m');
        $records = SubscriberDataUsage::where('subscriber_id', $sub->id)
            ->where('date', 'like', $currentMonth . '%')
            ->orderBy('date', 'desc')
            ->get()
            ->map(fn ($r) => [
                'date' => (string) $r->date,
                'download_gb' => round($r->download_bytes / 1073741824, 3),
                'upload_gb' => round($r->upload_bytes / 1073741824, 3),
                'total_gb' => round($r->total_bytes / 1073741824, 3),
            ])->values();

        return response()->json([
            'status' => 'ok',
            'period' => $period,
            'month' => $currentMonth,
            'chart' => $portalDash->getUsageGraphData($sub->id, $period),
            'month_totals' => [
                'download_gb' => round($records->sum('download_gb'), 2),
                'upload_gb' => round($records->sum('upload_gb'), 2),
                'total_gb' => round($records->sum('total_gb'), 2),
            ],
            'daily_records' => $records,
        ]);
    }

    public function liveSpeed(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        try {
            $speedData = app(MikrotikService::class)->getSubscriberLiveSpeed($sub);
        } catch (\Throwable $e) {
            $maxDl = (float) ($sub->plan?->download_mbps ?? 100);
            $maxUl = (float) ($sub->plan?->upload_mbps ?? 100);
            $speedData = [
                'status' => 'offline',
                'download_mbps' => $maxDl,
                'upload_mbps' => $maxUl,
                'current_download' => 0.0,
                'current_upload' => 0.0,
                'current_download_bps' => 0,
                'current_upload_bps' => 0,
                'session_download_bytes' => 0,
                'session_upload_bytes' => 0,
                'ping_ms' => 0,
                'max_download' => $maxDl,
                'max_upload' => $maxUl,
                'utilization_percent' => 0.0,
            ];
        }
        return response()->json(['status' => 'ok', 'speed' => $speedData]);
    }

    public function speedPing(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'ts' => microtime(true),
        ], 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Provide cached Fast.com (Netflix OCA) client token and discovery endpoint so the
     * mobile app tests directly against the nearest Fast.com servers from the customer's IP.
     */
    public function speedTestFastConfig(Request $request): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return $this->unauthorized();
        }

        $fallbackToken = 'YXNkZmFzZGxmbnNkYWZoYXNkZmhrYWxm';
        $token = Cache::remember('absnet:fastcom_public_token', 21600, function () use ($fallbackToken) {
            try {
                $htmlResp = Http::timeout(4)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                    ->get('https://fast.com/');
                if ($htmlResp->successful() && preg_match('/app-[a-z0-9]+\.js/i', $htmlResp->body(), $jsMatch)) {
                    $jsResp = Http::timeout(4)
                        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                        ->get('https://fast.com/' . $jsMatch[0]);
                    if ($jsResp->successful() && preg_match('/token\s*:\s*["\']([^"\']+)["\']/', $jsResp->body(), $tokMatch)) {
                        $found = trim($tokMatch[1]);
                        if ($found !== '') {
                            return $found;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Fall back to default public Fast.com web client token
            }

            return $fallbackToken;
        });

        return response()->json([
            'status' => 'ok',
            'provider' => 'fast.com',
            'token' => $token ?: $fallbackToken,
            'api_url' => 'https://api.fast.com/netflix/speedtest/v2',
            'url_count' => 5,
        ], 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function speedTestDownload(Request $request)
    {
        if (!$this->authenticate($request)) {
            return $this->unauthorized();
        }

        $bytes = max(65536, min(16 * 1024 * 1024, (int) $request->query('bytes', 1024 * 1024)));
        $headers = [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => (string) $bytes,
            'Content-Encoding' => 'identity',
            'Cache-Control' => 'no-cache, no-store, must-revalidate, no-transform',
            'X-Accel-Buffering' => 'no',
        ];

        if ($request->boolean('stream')) {
            return response()->stream(function () use ($bytes): void {
                @set_time_limit(60);
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                $remaining = $bytes;
                while ($remaining > 0) {
                    $chunkSize = min(65536, $remaining);
                    echo random_bytes($chunkSize);
                    flush();
                    $remaining -= $chunkSize;
                }
            }, 200, $headers);
        }

        $data = random_bytes($bytes);
        return response($data, 200, $headers);
    }

    public function speedTestUpload(Request $request): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return $this->unauthorized();
        }
        $receivedBytes = (int) ($request->header('Content-Length') ?: strlen((string) $request->getContent()));
        return response()->json([
            'status' => 'ok',
            'bytes' => $receivedBytes,
            'timestamp' => microtime(true),
        ], 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate, no-transform',
        ]);
    }

    public function plans(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $gstDefault = $this->gstPercent($sub);

        $plans = Plan::where('is_active', true)
            ->where('show_on_portal', true)
            ->orderBy('priority', 'asc')
            ->orderBy('monthly_price', 'asc')
            ->get()
            ->map(function ($p) use ($gstDefault, $sub) {
                $price = (float) $p->monthly_price;
                $gstPct = $p->gst_percentage !== null ? (float) $p->gst_percentage : $gstDefault;
                $totalWithGst = round($price + ($price * $gstPct / 100), 2);
                return [
                    'id' => (int) $p->id,
                    'plan_name' => (string) $p->plan_name,
                    'category' => (string) ($p->category ?: 'Broadband'),
                    'download_mbps' => (float) ($p->download_mbps ?? 0),
                    'upload_mbps' => (float) ($p->upload_mbps ?? 0),
                    'data_limit' => $p->data_cap_gb ? (float) $p->data_cap_gb : null,
                    'duration_months' => max(1, (int) ($p->duration_months ?? 1)),
                    'monthly_price' => $price,
                    'gst_percent' => $gstPct,
                    'total_with_gst' => $totalWithGst,
                    'burst_download' => $p->burst_download ? (float) $p->burst_download : null,
                    'burst_upload' => $p->burst_upload ? (float) $p->burst_upload : null,
                    'address_pool' => $p->address_pool,
                    'description' => $p->description,
                    'is_current' => (int) $sub->plan_id === (int) $p->id,
                ];
            })->values();

        return response()->json([
            'status' => 'ok',
            'current_plan_id' => $sub->plan_id ? (int) $sub->plan_id : null,
            'plans' => $plans,
        ]);
    }

    public function requestPlanChange(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'notes' => 'nullable|string|max:500',
        ]);
        $plan = Plan::where('is_active', true)->findOrFail($data['plan_id']);

        $ticket = Ticket::create([
            'subscriber_id' => $sub->id,
            'zone_id' => $sub->zone_id,
            'assigned_to' => $sub->assigned_engineer_id,
            'category' => 'billing',
            'subject' => 'Plan Upgrade / Change Request: ' . $plan->plan_name,
            'description' => trim(
                "Customer requested plan change to {$plan->plan_name} ({$plan->download_mbps} Mbps, ₹{$plan->monthly_price}/mo).\n"
                . (!empty($data['notes']) ? 'Notes: ' . trim($data['notes']) : '')
            ),
            'priority' => 'Medium',
            'status' => 'Open',
        ]);

        return response()->json([
            'status' => 'ok',
            'ticket_id' => (int) $ticket->id,
            'message' => "Plan change request for '{$plan->plan_name}' submitted (Ticket #{$ticket->id}). You can also pay immediately to renew.",
        ]);
    }

    public function billing(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $invoices = Invoice::where('subscriber_id', $sub->id)
            ->orderByDesc('issue_date')
            ->limit(50)
            ->get()
            ->map(fn ($inv) => [
                'id' => (int) $inv->id,
                'invoice_number' => (string) $inv->invoice_number,
                'issue_date' => (string) $inv->issue_date,
                'due_date' => (string) $inv->due_date,
                'subtotal' => (float) $inv->subtotal,
                'tax_amount' => (float) $inv->tax_amount,
                'total_amount' => (float) $inv->total_amount,
                'status' => (string) $inv->status,
                'notes' => $inv->notes,
            ])->values();

        $payments = Payment::where('subscriber_id', $sub->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'receipt_number' => (string) ($p->receipt_number ?: 'RCPT-' . $p->id),
                'amount' => (float) $p->amount,
                'payment_method' => (string) ($p->payment_method ?: strtoupper((string) $p->gateway)),
                'reference_number' => $p->reference_number ?: $p->gateway_payment_id,
                'date' => (string) $p->date,
                'invoice_id' => $p->invoice_id ? (int) $p->invoice_id : null,
            ])->values();

        $unpaidTotal = round((float) $invoices->filter(fn ($i) => strtolower($i['status']) !== 'paid')->sum('total_amount'), 2);
        $basePrice = (float) ($sub->monthly_price ?: ($sub->plan?->monthly_price ?? 0));
        $gstPct = $this->gstPercent($sub);
        $taxAmt = round($basePrice * ($gstPct / 100), 2);
        $renewalTotal = round($basePrice + $taxAmt, 2);
        $pg = $this->paymentSettings();

        return response()->json([
            'status' => 'ok',
            'summary' => [
                'unpaid_total' => $unpaidTotal,
                'monthly_base' => $basePrice,
                'gst_percent' => $gstPct,
                'tax_amount' => $taxAmt,
                'renewal_total' => $renewalTotal,
                'active_gateways' => $pg['active'],
            ],
            'invoices' => $invoices,
            'payments' => $payments,
        ]);
    }

    public function invoiceDetail(Request $request, Invoice $invoice): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        if ((int) $invoice->subscriber_id !== (int) $sub->id) {
            return response()->json(['status' => 'error', 'message' => 'Invoice not accessible.'], 403);
        }
        $invoice->load('items', 'payments');
        $company = Setting::where('group', 'company_profile')->pluck('value', 'key')->toArray();

        return response()->json([
            'status' => 'ok',
            'company' => $company,
            'invoice' => [
                'id' => (int) $invoice->id,
                'invoice_number' => (string) $invoice->invoice_number,
                'issue_date' => (string) $invoice->issue_date,
                'due_date' => (string) $invoice->due_date,
                'subtotal' => (float) $invoice->subtotal,
                'tax_amount' => (float) $invoice->tax_amount,
                'total_amount' => (float) $invoice->total_amount,
                'status' => (string) $invoice->status,
                'items' => $invoice->items->map(fn ($it) => [
                    'description' => (string) $it->description,
                    'quantity' => (int) $it->quantity,
                    'unit_price' => (float) $it->unit_price,
                    'total' => (float) $it->total,
                ])->values(),
            ],
        ]);
    }

    public function receiptDetail(Request $request, Payment $payment): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        if ((int) $payment->subscriber_id !== (int) $sub->id) {
            return response()->json(['status' => 'error', 'message' => 'Receipt not accessible.'], 403);
        }
        $company = Setting::where('group', 'company_profile')->pluck('value', 'key')->toArray();

        return response()->json([
            'status' => 'ok',
            'company' => $company,
            'receipt' => [
                'id' => (int) $payment->id,
                'receipt_number' => (string) ($payment->receipt_number ?: 'RCPT-' . $payment->id),
                'amount' => (float) $payment->amount,
                'payment_method' => (string) ($payment->payment_method ?: $payment->gateway),
                'reference_number' => $payment->reference_number ?: $payment->gateway_payment_id,
                'date' => (string) $payment->date,
                'customer_name' => $sub->full_name ?: $sub->username,
                'customer_phone' => $sub->phone,
            ],
        ]);
    }

    public function createPaymentOrder(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'mode' => 'required|in:invoice,all_outstanding,recharge',
            'invoice_id' => 'nullable|integer',
            'plan_id' => 'nullable|exists:plans,id',
            'gateway' => 'nullable|in:razorpay,cashfree,payu',
        ]);

        $pg = $this->paymentSettings();
        $gateway = $data['gateway'] ?? (array_key_first($pg['active']) ?: 'razorpay');
        if (empty($pg['active'][$gateway])) {
            return response()->json([
                'status' => 'error',
                'message' => "Payment gateway '{$gateway}' is not enabled in Portal Settings.",
            ], 422);
        }

        $plan = !empty($data['plan_id']) ? Plan::find($data['plan_id']) : $sub->plan;
        $gstPct = $this->gstPercent($sub);
        $amount = 0.0;
        $subtotal = 0.0;
        $taxAmount = 0.0;
        $invoiceId = null;

        if ($data['mode'] === 'invoice') {
            $inv = Invoice::where('subscriber_id', $sub->id)->find($data['invoice_id'] ?? 0);
            if (!$inv || strtolower($inv->status) === 'paid') {
                return response()->json(['status' => 'error', 'message' => 'Invoice not found or already paid.'], 422);
            }
            $invoiceId = (int) $inv->id;
            $amount = round((float) $inv->total_amount, 2);
            $subtotal = round((float) $inv->subtotal, 2);
            $taxAmount = round((float) $inv->tax_amount, 2);
        } elseif ($data['mode'] === 'all_outstanding') {
            $unpaid = Invoice::where('subscriber_id', $sub->id)->where('status', '!=', 'Paid')->get();
            $amount = round((float) $unpaid->sum('total_amount'), 2);
            if ($amount <= 0) {
                return response()->json(['status' => 'error', 'message' => 'No outstanding invoices found.'], 422);
            }
            $subtotal = round((float) $unpaid->sum('subtotal'), 2);
            $taxAmount = round((float) $unpaid->sum('tax_amount'), 2);
        } else {
            $subtotal = round((float) ($plan?->monthly_price ?? $sub->monthly_price ?? 0), 2);
            $taxAmount = round($subtotal * ($gstPct / 100), 2);
            $amount = round($subtotal + $taxAmount, 2);
        }

        if ($amount <= 0) {
            return response()->json(['status' => 'error', 'message' => 'Payable amount must be greater than zero.'], 422);
        }

        $raw = $pg['raw'];
        $orderToken = Str::random(40);
        $receipt = 'CUST-' . $sub->id . '-' . time();
        $gatewayOrderId = $receipt;
        $paymentSessionId = null;
        $payuUrl = null;
        $payuFields = null;

        if ($gateway === 'razorpay') {
            try {
                $resp = Http::withBasicAuth($raw['razorpay_key_id'], $raw['razorpay_key_secret'])
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->post('https://api.razorpay.com/v1/orders', [
                        'amount' => (int) round($amount * 100),
                        'currency' => 'INR',
                        'receipt' => $receipt,
                        'notes' => ['subscriber_id' => (string) $sub->id, 'mode' => $data['mode']],
                    ]);
                if (!$resp->successful()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Razorpay error: ' . ($resp->json('error.description') ?? $resp->body()),
                    ], 502);
                }
                $gatewayOrderId = (string) $resp->json('id');
            } catch (\Throwable $e) {
                return response()->json(['status' => 'error', 'message' => 'Unable to connect to Razorpay: ' . $e->getMessage()], 502);
            }
        } elseif ($gateway === 'cashfree') {
            $env = ($raw['cashfree_environment'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
            $baseUrl = $env === 'production' ? 'https://api.cashfree.com/pg/orders' : 'https://sandbox.cashfree.com/pg/orders';
            try {
                $resp = Http::withHeaders([
                    'x-client-id' => $raw['cashfree_app_id'],
                    'x-client-secret' => $raw['cashfree_secret_key'],
                    'x-api-version' => '2023-08-01',
                    'Content-Type' => 'application/json',
                ])->timeout(15)->post($baseUrl, [
                    'order_id' => $gatewayOrderId,
                    'order_amount' => $amount,
                    'order_currency' => 'INR',
                    'customer_details' => [
                        'customer_id' => 'SUB_' . $sub->id,
                        'customer_name' => $sub->full_name ?: $sub->username,
                        'customer_phone' => InputValidator::normalizePhone($sub->phone) ?: '9999999999',
                        'customer_email' => $sub->email ?: 'customer@absnet.in',
                    ],
                    'order_meta' => [
                        'return_url' => url("/customer/pay/{$orderToken}/callback?order_id={order_id}"),
                    ],
                ]);
                if (!$resp->successful()) {
                    return response()->json(['status' => 'error', 'message' => 'Cashfree error: ' . ($resp->json('message') ?? $resp->body())], 502);
                }
                $paymentSessionId = $resp->json('payment_session_id');
            } catch (\Throwable $e) {
                return response()->json(['status' => 'error', 'message' => 'Unable to reach Cashfree: ' . $e->getMessage()], 502);
            }
        } elseif ($gateway === 'payu') {
            $env = strtolower((string) ($raw['payu_environment'] ?? 'test'));
            $payuUrl = in_array($env, ['production', 'live'], true) ? 'https://secure.payu.in/_payment' : 'https://test.payu.in/_payment';
            $key = trim((string) $raw['payu_merchant_key']);
            $salt = trim((string) $raw['payu_merchant_salt']);
            $payuAmt = number_format($amount, 2, '.', '');
            $firstName = $sub->full_name ?: $sub->username;
            $email = $sub->email ?: 'customer@absnet.in';
            $prod = $plan?->plan_name ?: 'ABSNET Broadband Renewal';
            $hashSeq = "{$key}|{$gatewayOrderId}|{$payuAmt}|{$prod}|{$firstName}|{$email}|||||||||||{$salt}";
            $payuFields = [
                'key' => $key,
                'txnid' => $gatewayOrderId,
                'amount' => $payuAmt,
                'productinfo' => $prod,
                'firstname' => $firstName,
                'email' => $email,
                'phone' => InputValidator::normalizePhone($sub->phone) ?: '9999999999',
                'surl' => url("/customer/pay/{$orderToken}/callback"),
                'furl' => url("/customer/pay/{$orderToken}/callback"),
                'hash' => strtolower(hash('sha512', $hashSeq)),
            ];
        }

        $order = [
            'order_token' => $orderToken,
            'subscriber_id' => (int) $sub->id,
            'mode' => $data['mode'],
            'invoice_id' => $invoiceId,
            'plan_id' => $plan?->id ? (int) $plan->id : null,
            'plan_name' => $plan?->plan_name ?: ucfirst($data['mode']),
            'months' => max(1, (int) ($plan?->duration_months ?: 1)),
            'gateway' => $gateway,
            'gateway_order_id' => $gatewayOrderId,
            'payment_session_id' => $paymentSessionId,
            'payu_url' => $payuUrl,
            'payu_fields' => $payuFields,
            'receipt' => $receipt,
            'amount' => $amount,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'purpose' => $data['mode'] === 'recharge' ? 'renewal' : 'due',
            'status' => 'created',
            'customer_name' => $sub->full_name ?: $sub->username,
            'customer_phone' => $sub->phone,
            'customer_email' => $sub->email,
            'created_at' => now()->toIso8601String(),
        ];
        Cache::put("cust_pay_{$orderToken}", $order, now()->addMinutes(45));
        Cache::put("pay_order_idx:{$gateway}:{$gatewayOrderId}", [
            'scope' => 'customer',
            'token' => $orderToken,
        ], now()->addHours(2));

        return response()->json([
            'status' => 'ok',
            'order' => $order,
            'checkout_url' => url("/customer/pay/{$orderToken}"),
        ]);
    }

    public function settleOrderFromWebhook(string $orderToken, string $gatewayPaymentId): array
    {
        $order = Cache::get("cust_pay_{$orderToken}");
        if (!$order) {
            return ['ok' => false, 'message' => 'Customer order expired or missing.'];
        }
        $result = $this->recordVerifiedCustomerPayment($order, $gatewayPaymentId);
        $updated = array_merge($order, [
            'status' => 'paid',
            'payment_id' => $gatewayPaymentId,
            'receipt_number' => $result['payment']->receipt_number,
        ]);
        Cache::put("cust_pay_{$orderToken}", $updated, now()->addMinutes(45));

        return [
            'ok' => true,
            'receipt_number' => $result['payment']->receipt_number,
            'order' => $updated,
        ];
    }

    public function checkoutPage(string $orderToken)
    {
        $order = Cache::get("cust_pay_{$orderToken}");
        if (!$order) {
            abort(404, 'Payment link expired or invalid.');
        }
        $pg = $this->paymentSettings();
        $raw = $pg['raw'];
        return view('payments.engineer_checkout', [
            'order' => $order,
            'orderToken' => $orderToken,
            'callbackUrl' => url("/customer/pay/{$orderToken}/callback"),
            'razorpayKeyId' => $raw['razorpay_key_id'] ?? '',
            'cashfreeEnv' => $raw['cashfree_environment'] ?? 'sandbox',
            'companyName' => config('app.name', 'ABSNET Broadband'),
        ]);
    }

    public function checkoutCallback(Request $request, string $orderToken)
    {
        $order = Cache::get("cust_pay_{$orderToken}");
        if (!$order) {
            return response('<h3>Payment session expired.</h3>', 404);
        }

        $pg = $this->paymentSettings();
        $raw = $pg['raw'];
        $verifiedRef = null;

        if ($order['gateway'] === 'razorpay') {
            $payId = (string) $request->input('razorpay_payment_id');
            $ordId = (string) ($request->input('razorpay_order_id') ?: $order['gateway_order_id']);
            $sig = (string) $request->input('razorpay_signature');
            $secret = (string) ($raw['razorpay_key_secret'] ?? '');
            if ($payId !== '' && $sig !== '' && $secret !== '' && hash_equals(hash_hmac('sha256', $ordId . '|' . $payId, $secret), $sig)) {
                $verifiedRef = $payId;
            }
        } elseif ($order['gateway'] === 'payu') {
            $status = (string) $request->input('status');
            $txnid = (string) $request->input('txnid');
            $postedHash = strtolower((string) $request->input('hash'));
            $salt = (string) ($raw['payu_merchant_salt'] ?? '');
            $hashSeq = "{$salt}|{$status}|||||||||||{$request->input('email')}|{$request->input('firstname')}|{$request->input('productinfo')}|{$request->input('amount')}|{$txnid}|{$request->input('key')}";
            if ($status === 'success' && $txnid !== '' && $salt !== '' && hash_equals(strtolower(hash('sha512', $hashSeq)), $postedHash)) {
                $verifiedRef = $txnid;
            }
        } elseif ($order['gateway'] === 'cashfree' && $request->query('order_id')) {
            $env = ($raw['cashfree_environment'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
            $apiUrl = $env === 'production'
                ? 'https://api.cashfree.com/pg/orders/' . $request->query('order_id')
                : 'https://sandbox.cashfree.com/pg/orders/' . $request->query('order_id');
            try {
                $resp = Http::withHeaders([
                    'x-client-id' => $raw['cashfree_app_id'] ?? '',
                    'x-client-secret' => $raw['cashfree_secret_key'] ?? '',
                    'x-api-version' => '2023-08-01',
                ])->timeout(15)->get($apiUrl);
                if ($resp->successful() && $resp->json('order_status') === 'PAID') {
                    $verifiedRef = (string) $request->query('order_id');
                }
            } catch (\Throwable $e) {}
        }

        if (!$verifiedRef) {
            return response()->json(['status' => 'error', 'message' => 'Payment signature or status verification failed.'], 422);
        }

        $result = $this->recordVerifiedCustomerPayment($order, $verifiedRef);
        $updated = array_merge($order, [
            'status' => 'paid',
            'payment_id' => $verifiedRef,
            'receipt_number' => $result['payment']->receipt_number,
        ]);
        Cache::put("cust_pay_{$orderToken}", $updated, now()->addMinutes(45));

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'order' => $updated, 'receipt_number' => $result['payment']->receipt_number]);
        }

        return view('payments.engineer_checkout', [
            'order' => $updated,
            'orderToken' => $orderToken,
            'callbackUrl' => url("/customer/pay/{$orderToken}/callback"),
            'razorpayKeyId' => $raw['razorpay_key_id'] ?? '',
            'cashfreeEnv' => $raw['cashfree_environment'] ?? 'sandbox',
            'companyName' => config('app.name', 'ABSNET Broadband'),
            'completed' => true,
        ]);
    }

    public function paymentOrderStatus(Request $request, string $orderToken): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $order = Cache::get("cust_pay_{$orderToken}");
        if (!$order || (int) ($order['subscriber_id'] ?? 0) !== (int) $sub->id) {
            return response()->json(['status' => 'error', 'message' => 'Payment order not found.'], 404);
        }
        return response()->json(['status' => 'ok', 'order' => $order]);
    }

    protected function recordVerifiedCustomerPayment(array $order, string $gatewayPaymentId): array
    {
        return DB::transaction(function () use ($order, $gatewayPaymentId) {
            $existing = Payment::where('gateway_payment_id', $gatewayPaymentId)->first();
            $sub = Subscriber::lockForUpdate()->findOrFail($order['subscriber_id']);
            if ($existing) {
                return ['payment' => $existing, 'subscriber' => $sub];
            }

            $invoiceId = $order['invoice_id'] ?? null;
            if ($order['mode'] === 'invoice' && $invoiceId) {
                Invoice::where('id', $invoiceId)->where('subscriber_id', $sub->id)->update(['status' => 'Paid']);
            } elseif ($order['mode'] === 'all_outstanding') {
                Invoice::where('subscriber_id', $sub->id)->where('status', '!=', 'Paid')->update(['status' => 'Paid']);
            } else {
                $inv = Invoice::create([
                    'subscriber_id' => $sub->id,
                    'invoice_number' => Invoice::generateNextInvoiceNumber(today()->toDateString()),
                    'issue_date' => today()->toDateString(),
                    'due_date' => Invoice::calculateDueDate(today()->toDateString()),
                    'subtotal' => (float) ($order['subtotal'] ?? $order['amount']),
                    'tax_amount' => (float) ($order['tax_amount'] ?? 0),
                    'discount_amount' => 0,
                    'total_amount' => (float) $order['amount'],
                    'status' => 'Paid',
                    'related_month' => now()->format('Y-m'),
                    'notes' => 'Customer App Online Recharge (' . strtoupper($order['gateway']) . ')',
                ]);
                $inv->items()->create([
                    'description' => 'Plan Recharge - ' . ($order['plan_name'] ?? 'Broadband'),
                    'quantity' => 1,
                    'unit_price' => (float) ($order['subtotal'] ?? $order['amount']),
                    'total' => (float) ($order['subtotal'] ?? $order['amount']),
                ]);
                $invoiceId = $inv->id;
            }

            $payment = Payment::create([
                'subscriber_id' => $sub->id,
                'invoice_id' => $invoiceId,
                'receipt_number' => 'RCPT-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'amount' => (float) $order['amount'],
                'payment_method' => strtoupper($order['gateway']),
                'gateway' => $order['gateway'],
                'gateway_order_id' => $order['gateway_order_id'],
                'gateway_payment_id' => $gatewayPaymentId,
                'settlement_status' => 'paid',
                'reference_number' => $gatewayPaymentId,
                'date' => today()->toDateString(),
                'notes' => 'Paid via ABSNET Customer Mobile App',
            ]);

            if (in_array($order['mode'], ['all_outstanding', 'recharge'], true)) {
                $months = max(1, (int) ($order['months'] ?? 1));
                $baseDate = ($sub->expiry_date && strtotime($sub->expiry_date) > time())
                    ? Carbon::parse($sub->expiry_date)
                    : now();
                $sub->expiry_date = $baseDate->addMonths($months)->toDateString();
                $sub->status = 'Active';
                if (!empty($order['plan_id'])) {
                    $sub->plan_id = $order['plan_id'];
                    $sub->plan_name = $order['plan_name'] ?? $sub->plan_name;
                    if ($p = Plan::find($order['plan_id'])) {
                        $sub->monthly_price = $p->monthly_price;
                    }
                }
                $sub->save();

                Recharge::create([
                    'subscriber_id' => $sub->id,
                    'plan_id' => $sub->plan_id,
                    'plan_name' => $sub->plan_name ?: 'Plan Recharge',
                    'months' => $months,
                    'amount' => (float) $order['amount'],
                    'reference' => $gatewayPaymentId,
                ]);
            }

            if ($sub->mikrotik_id) {
                try {
                    $router = MikrotikRouter::find($sub->mikrotik_id);
                    if ($router && $router->is_active) {
                        (new MikrotikService($router))->syncSubscriberToRouter($sub);
                    }
                } catch (\Throwable $e) {
                    Log::warning("Customer App router sync warning for sub #{$sub->id}: " . $e->getMessage());
                }
            }

            return ['payment' => $payment, 'subscriber' => $sub->fresh()];
        });
    }

    public function printableInvoice(Request $request, Invoice $invoice)
    {
        if (!$sub = $this->authenticateFromQueryOrBearer($request)) {
            abort(401, 'Unauthorized subscriber session.');
        }
        if ((int) $invoice->subscriber_id !== (int) $sub->id) {
            abort(403, 'Invoice not accessible.');
        }
        $invoice->load(['subscriber.kyc', 'items', 'payments']);
        return view('invoices.print', compact('invoice'));
    }

    public function printableReceipt(Request $request, Payment $payment)
    {
        if (!$sub = $this->authenticateFromQueryOrBearer($request)) {
            abort(401, 'Unauthorized subscriber session.');
        }
        if ((int) $payment->subscriber_id !== (int) $sub->id) {
            abort(403, 'Receipt not accessible.');
        }
        $subscriber = $sub;
        $company = Setting::where('group', 'company_profile')->pluck('value', 'key')->toArray();
        $invoice = $payment->invoice_id ? Invoice::find($payment->invoice_id) : null;
        return view('portal.billing.receipt_print', compact('payment', 'subscriber', 'company', 'invoice'));
    }

    public function wifi(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $wifiCtrl = app(PortalWifiController::class);
        $acsDevice = $wifiCtrl->getSubscriberAcsDevice($sub);
        $liveStatus = $wifiCtrl->resolveLiveRouterStatus($acsDevice, $sub);
        $extracted = $wifiCtrl->loadWifiDetails($acsDevice);

        return response()->json([
            'status' => 'ok',
            'has_router' => $acsDevice !== null,
            'device' => $acsDevice ? [
                'id' => (int) $acsDevice->id,
                'serial_number' => $acsDevice->serial_number,
                'model' => $acsDevice->product_class ?: $acsDevice->model_name,
                'manufacturer' => $acsDevice->manufacturer,
                'status' => $liveStatus['status'],
                'is_online' => $liveStatus['is_online'],
                'latency_ms' => $liveStatus['latency_ms'],
                'last_inform_human' => $acsDevice->last_inform ? $acsDevice->last_inform->diffForHumans() : null,
                'ip_address' => $acsDevice->ip_address,
            ] : null,
            'wifi_2g' => $extracted['wifi_2g'],
            'wifi_5g' => $extracted['wifi_5g'],
            'hosts' => $extracted['hosts'],
        ]);
    }

    public function wifiUpdate(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'command' => 'required|in:ChangeWiFi2G,ChangeWiFi5G,RefreshWiFi2G,RefreshWiFi5G,Reboot,BlockHost',
            'payload' => 'nullable|array',
        ]);
        $payloadArray = $data['payload'] ?? [];
        if (isset($payloadArray['password']) && trim((string) $payloadArray['password']) !== '' && strlen(trim((string) $payloadArray['password'])) < 8) {
            return response()->json(['status' => 'error', 'message' => 'Wi-Fi password must be at least 8 characters.'], 422);
        }

        $res = app(PortalWifiController::class)->executeWifiCommand(
            $sub,
            $data['command'],
            !empty($payloadArray) ? json_encode($payloadArray) : null
        );
        if (!$res['ok']) {
            return response()->json(['status' => 'error', 'message' => $res['message']], 422);
        }

        return response()->json([
            'status' => 'ok',
            'message' => $res['message'],
            'device_status' => $res['device_status'] ?? null,
        ]);
    }

    public function wifiReboot(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $res = app(PortalWifiController::class)->executeWifiCommand($sub, 'Reboot', null);
        if (!$res['ok']) {
            return response()->json(['status' => 'error', 'message' => $res['message']], 422);
        }
        return response()->json([
            'status' => 'ok',
            'device_status' => $res['device_status'] ?? 'rebooting',
            'message' => $res['message'],
        ]);
    }

    public function wifiBlockHost(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'mac' => 'required|string|max:32',
            'action' => 'required|in:block,unblock',
            'name' => 'nullable|string|max:120',
            'ip' => 'nullable|string|max:64',
        ]);
        $wifiCtrl = app(PortalWifiController::class);
        $acsDevice = $wifiCtrl->getSubscriberAcsDevice($sub);
        if (!$acsDevice) {
            return response()->json(['status' => 'error', 'message' => 'Router not found or not linked to your account.'], 422);
        }
        $res = $wifiCtrl->applyBlockHost($acsDevice, $data);
        if (!$res['ok']) {
            return response()->json(['status' => 'error', 'message' => $res['message']], 422);
        }
        $extracted = $wifiCtrl->loadWifiDetails($acsDevice);
        return response()->json([
            'status' => 'ok',
            'message' => $res['message'],
            'blocked_macs' => $res['blocked_macs'] ?? [],
            'hosts' => $extracted['hosts'],
        ]);
    }

    public function wifiTest(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $wifiCtrl = app(PortalWifiController::class);
        $acsDevice = $wifiCtrl->getSubscriberAcsDevice($sub);
        if (!$acsDevice) {
            return response()->json(['status' => 'error', 'message' => 'Router not found or not linked to your account.'], 422);
        }

        DB::table('acs_tasks')->insert([
            'device_id' => $acsDevice->id,
            'command' => 'PingDiagnostics',
            'value' => json_encode(['Host' => '8.8.8.8']),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        try {
            app(GenieAcsService::class)->refreshObject($acsDevice->serial_number, 'InternetGatewayDevice.WANDevice');
        } catch (\Throwable $e) {}

        \Illuminate\Support\Facades\Cache::forget("router_live_status:{$acsDevice->id}");
        $liveStatus = $wifiCtrl->resolveLiveRouterStatus($acsDevice, $sub);
        $isOnline = (bool) $liveStatus['is_online'];
        $statusWord = strtoupper((string) $liveStatus['status']);
        return response()->json([
            'status' => 'ok',
            'device_status' => $liveStatus['status'],
            'is_online' => $isOnline,
            'latency_ms' => $liveStatus['latency_ms'],
            'message' => $isOnline
                ? ('Router diagnostic executed. Status: Connected & Online' . (!empty($liveStatus['latency_ms']) ? " ({$liveStatus['latency_ms']} ms)" : ''))
                : "Router appears {$statusWord} / Unreachable right now. Check power or fiber patch cord.",
        ]);
    }

    public function tickets(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $faultService = app(\App\Services\OntFaultTicketService::class);
        $health = null;

        $tickets = Ticket::with(['comments.user'])
            ->where('subscriber_id', $sub->id)
            ->orderByDesc('updated_at')
            ->get()
            ->filter(function ($t) use ($sub, $faultService, &$health) {
                if (!$faultService->isAutoFaultTicket($t) || in_array($t->status, ['Resolved', 'Closed'], true)) {
                    return true;
                }
                if ($health === null) {
                    $health = $faultService->evaluateSubscriberOntHealth($sub, false);
                }
                // Remove active auto-fault complaints from Customer App as soon as subscriber is UP and healthy
                return !$health['healthy'];
            })
            ->map(fn ($t) => [
                'id' => (int) $t->id,
                'subject' => (string) $t->subject,
                'description' => (string) $t->description,
                'status' => (string) $t->status,
                'priority' => (string) $t->priority,
                'category' => $t->category,
                'happy_code' => $t->happy_code,
                'opm_dbm' => $t->opm_dbm !== null ? (float) $t->opm_dbm : null,
                'closure_notes' => $t->closure_notes,
                'comments_count' => $t->comments->count(),
                'created_at' => $t->created_at?->toIso8601String(),
                'updated_at' => $t->updated_at?->toIso8601String(),
                'updated_human' => $t->updated_at?->diffForHumans(),
            ])->values();

        return response()->json(['status' => 'ok', 'tickets' => $tickets]);
    }

    public function createTicket(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        $data = $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'priority' => 'nullable|in:Low,Medium,High',
            'attachment_base64' => 'nullable|string',
        ]);

        $description = trim((string) $data['description']);
        if ($attachmentUrl = $this->saveTicketAttachmentBase64($data['attachment_base64'] ?? null)) {
            $description .= "\n\n[attachment:" . $attachmentUrl . "]";
        }

        $ticket = Ticket::create([
            'subscriber_id' => $sub->id,
            'zone_id' => $sub->zone_id,
            'assigned_to' => $sub->assigned_engineer_id,
            'subject' => trim((string) $data['subject']),
            'description' => $description,
            'status' => 'Open',
            'priority' => $data['priority'] ?? 'Medium',
            'happy_code' => (string) random_int(100000, 999999),
        ]);

        try {
            $msg = "🎫 *New Support Ticket (Customer App)*\nCustomer: {$sub->full_name} ({$sub->username})\nTicket ID: #{$ticket->id}\nPriority: {$ticket->priority}\nSubject: {$ticket->subject}";
            app(NotificationService::class)->sendEvent('new_ticket', $msg);
        } catch (\Throwable $e) {}

        return response()->json([
            'status' => 'ok',
            'message' => "Support ticket #{$ticket->id} created successfully.",
            'ticket' => [
                'id' => (int) $ticket->id,
                'subject' => $ticket->subject,
                'description' => $ticket->description,
                'status' => $ticket->status,
                'priority' => $ticket->priority,
                'happy_code' => $ticket->happy_code,
                'updated_human' => $ticket->updated_at?->diffForHumans(),
            ],
        ]);
    }

    public function ticketMessages(Request $request, Ticket $ticket): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        if ((int) $ticket->subscriber_id !== (int) $sub->id) {
            return response()->json(['status' => 'error', 'message' => 'Ticket not accessible.'], 403);
        }
        $ticket->load('comments.user');

        $messages = [[
            'id' => 'orig_' . $ticket->id,
            'is_staff' => false,
            'sender_name' => 'You',
            'comment' => $ticket->description,
            'time' => $ticket->created_at?->format('g:i A'),
            'date_chip' => $ticket->created_at?->format('M d, Y'),
        ]];
        foreach ($ticket->comments as $c) {
            $isStaff = !is_null($c->user_id);
            $messages[] = [
                'id' => $c->id,
                'is_staff' => $isStaff,
                'sender_name' => $isStaff ? ($c->user->full_name ?? $c->user->name ?? 'Support Staff') : 'You',
                'comment' => $c->comment,
                'time' => $c->created_at?->format('g:i A'),
                'date_chip' => $c->created_at?->format('M d, Y'),
            ];
        }

        return response()->json([
            'status' => 'ok',
            'ticket' => [
                'id' => (int) $ticket->id,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'priority' => $ticket->priority,
                'happy_code' => $ticket->happy_code,
                'opm_dbm' => $ticket->opm_dbm !== null ? (float) $ticket->opm_dbm : null,
                'closure_notes' => $ticket->closure_notes,
            ],
            'messages' => $messages,
        ]);
    }

    public function reopenTicket(Request $request, Ticket $ticket): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        if ((int) $ticket->subscriber_id !== (int) $sub->id) {
            return response()->json(['status' => 'error', 'message' => 'Ticket not accessible.'], 403);
        }
        $data = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);
        $ticket->status = 'Open';
        $ticket->closed_at = null;
        if (empty($ticket->happy_code)) {
            $ticket->happy_code = (string) random_int(100000, 999999);
        }
        $ticket->save();

        if (!empty($data['reason'])) {
            TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id' => null,
                'comment' => 'Reopened by Customer: ' . trim((string) $data['reason']),
            ]);
        }

        return response()->json([
            'status' => 'ok',
            'message' => "Ticket #{$ticket->id} reopened.",
            'ticket' => [
                'id' => (int) $ticket->id,
                'subject' => $ticket->subject,
                'description' => $ticket->description,
                'status' => $ticket->status,
                'priority' => $ticket->priority,
                'happy_code' => $ticket->happy_code,
                'opm_dbm' => $ticket->opm_dbm !== null ? (float) $ticket->opm_dbm : null,
                'closure_notes' => $ticket->closure_notes,
                'updated_human' => $ticket->updated_at?->diffForHumans(),
            ],
        ]);
    }

    public function replyTicket(Request $request, Ticket $ticket): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }
        if ((int) $ticket->subscriber_id !== (int) $sub->id) {
            return response()->json(['status' => 'error', 'message' => 'Ticket not accessible.'], 403);
        }
        if (strtolower((string) $ticket->status) === 'closed') {
            return response()->json(['status' => 'error', 'message' => 'This ticket is closed.'], 422);
        }
        $data = $request->validate([
            'comment' => 'required|string|max:2000',
            'attachment_base64' => 'nullable|string',
        ]);

        $commentText = trim((string) $data['comment']);
        if ($attachmentUrl = $this->saveTicketAttachmentBase64($data['attachment_base64'] ?? null)) {
            $commentText .= "\n\n[attachment:" . $attachmentUrl . "]";
        }

        $comment = TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => null,
            'comment' => $commentText,
        ]);
        $ticket->touch();

        return response()->json([
            'status' => 'ok',
            'message' => [
                'id' => $comment->id,
                'is_staff' => false,
                'sender_name' => 'You',
                'comment' => $comment->comment,
                'time' => $comment->created_at?->format('g:i A'),
                'date_chip' => $comment->created_at?->format('M d, Y'),
            ],
        ]);
    }

    /**
     * Live automated troubleshooting & customer support assistant bot.
     * Runs real checks across Plan/Billing, Fiber/OLT Optical, TR-069 Router, and Live Session.
     */
    public function supportAssistant(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $data = $request->validate([
            'message' => 'nullable|string|max:1000',
        ]);
        $query = trim((string) ($data['message'] ?? ''));
        $lower = strtolower($query);

        $sub->loadMissing(['plan', 'zone', 'oltOnus.olt', 'oltOnus.odb', 'mikrotikRouter']);
        $onu = $sub->oltOnus->where('removal_pending', false)->first();

        // 1. Account & Billing Check
        $daysLeft = null;
        if (!empty($sub->expiry_date)) {
            $daysLeft = (int) now()->startOfDay()->diffInDays(Carbon::parse($sub->expiry_date)->startOfDay(), false);
        }
        $unpaidTotal = round((float) Invoice::where('subscriber_id', $sub->id)->where('status', 'Unpaid')->sum('total_amount'), 2);
        $isExpired = ($daysLeft !== null && $daysLeft < 0);
        $isInactive = strtolower((string) ($sub->status ?: 'Active')) !== 'active';
        $planName = $sub->plan?->plan_name ?: ($sub->plan_name ?: 'ABSNET Broadband');
        $dlMbps = (float) ($sub->plan?->download_mbps ?? 100);
        $ulMbps = (float) ($sub->plan?->upload_mbps ?? 100);
        $gstPct = $this->gstPercent($sub);
        $basePrice = (float) ($sub->monthly_price ?: ($sub->plan?->monthly_price ?? 0));
        $renewalTotal = round($basePrice + ($basePrice * $gstPct / 100), 2);

        $acctStatus = ($isExpired || $isInactive)
            ? 'critical'
            : (($unpaidTotal > 0 || ($daysLeft !== null && $daysLeft <= 3)) ? 'warning' : 'ok');
        $acctDetail = ($isExpired || $isInactive)
            ? 'Plan ' . ($isExpired ? 'expired' : strtolower((string) $sub->status)) . ($unpaidTotal > 0 ? " (Dues ₹{$unpaidTotal})" : '')
            : "{$planName} Active" . ($daysLeft !== null ? " • {$daysLeft}d left" : '') . ($unpaidTotal > 0 ? " • Due ₹{$unpaidTotal}" : '');

        // 2. Optical / Fiber Check (OLT)
        $rxPower = ($onu && is_numeric($onu->rx_power)) ? (float) $onu->rx_power : null;
        $hasLos = (bool) ($onu?->los_alarm);
        $hasDyingGasp = (bool) ($onu?->dying_gasp);
        $onuOffline = $onu && in_array(strtolower((string) $onu->oper_status), ['offline', 'down', 'los'], true);
        $fatDownCount = 0;
        if ($onu && $onu->odb_id && ($hasLos || $onuOffline)) {
            $fatDownCount = \App\Models\OltDiscoveredOnu::where('odb_id', $onu->odb_id)
                ->where('removal_pending', false)
                ->where(function ($q) {
                    $q->where('los_alarm', true)->orWhereIn('oper_status', ['offline', 'down']);
                })
                ->count();
        }
        $weakRx = $rxPower !== null && $rxPower < -27.0;

        $fiberStatus = 'ok';
        $fiberDetail = $onu
            ? ('Optical Signal Healthy' . ($rxPower !== null ? " ({$rxPower} dBm)" : ''))
            : (($sub->connection_type ?: 'Broadband') . ' link configured');
        if ($hasDyingGasp) {
            $fiberStatus = 'critical';
            $fiberDetail = 'Router Power Off / Adapter Unplugged (Dying Gasp detected on OLT)';
        } elseif ($hasLos || $onuOffline) {
            $fiberStatus = 'critical';
            $fiberDetail = $fatDownCount >= 2
                ? "Area/FAT Box Optical Outage ({$fatDownCount} neighbors affected on " . ($onu->odb?->name ?? 'FAT') . ')'
                : 'Red Optical LOS Alarm (Fiber cable disconnected or damaged)';
        } elseif ($weakRx) {
            $fiberStatus = 'warning';
            $fiberDetail = "Weak Optical Power ({$rxPower} dBm, threshold -27 dBm) — check yellow patch cord bend";
        }

        // 3. Router & Wi-Fi (TR-069 ACS) Check
        $wifiCtrl = app(PortalWifiController::class);
        $acsDevice = $wifiCtrl->getSubscriberAcsDevice($sub);
        $routerLive = $acsDevice ? $wifiCtrl->resolveLiveRouterStatus($acsDevice, $sub) : null;
        $wifiDetails = $acsDevice ? $wifiCtrl->loadWifiDetails($acsDevice) : [];
        $routerOnline = $routerLive ? (bool) ($routerLive['is_online'] ?? false) : false;
        $blockedCount = count(array_filter($wifiDetails['hosts'] ?? [], fn ($h) => !empty($h['blocked'])));

        $routerStatus = 'ok';
        $routerDetail = 'No cloud-managed router linked';
        if ($acsDevice) {
            if ($routerOnline) {
                $routerStatus = 'ok';
                $ssid2g = trim((string) data_get($wifiDetails, 'wifi_2g.ssid', ''));
                $routerDetail = 'Router Online'
                    . ($ssid2g !== '' ? " (Wi-Fi: {$ssid2g})" : '')
                    . ($blockedCount > 0 ? " • {$blockedCount} blocked device(s)" : '');
            } else {
                $routerStatus = ($hasLos || $hasDyingGasp || $onuOffline) ? 'critical' : 'warning';
                $routerDetail = 'Router unreachable on ACS (check power or remote management)';
            }
        }

        // 4. Live Session / Speed Check
        $sessionOnline = false;
        $liveDownload = 0.0;
        $liveUpload = 0.0;
        try {
            $speedData = app(MikrotikService::class)->getSubscriberLiveSpeed($sub);
            $sessionOnline = strtolower((string) ($speedData['status'] ?? '')) === 'online';
            $liveDownload = (float) ($speedData['current_download'] ?? 0);
            $liveUpload = (float) ($speedData['current_upload'] ?? 0);
        } catch (\Throwable $e) {
            $sessionOnline = false;
        }
        $sessionStatus = $sessionOnline ? 'ok' : (($isExpired || $isInactive || $hasLos || $hasDyingGasp) ? 'critical' : 'warning');
        $sessionDetail = $sessionOnline
            ? "Active Session Live (↓ {$liveDownload} / ↑ {$liveUpload} Mbps)"
            : 'No active MikroTik session right now';

        // 5. Open Complaints / Tickets
        $openTickets = Ticket::with('assignee:id,full_name,username')
            ->where('subscriber_id', $sub->id)
            ->whereNotIn('status', ['Closed', 'Resolved', 'closed', 'resolved'])
            ->orderByDesc('id')
            ->limit(3)
            ->get();
        $firstOpen = $openTickets->first();

        // Determine root cause & build helpful response + contextual actions
        $overallHealth = 'healthy';
        $rootCause = 'All Connection Layers Healthy';
        $actions = [];
        $replyLines = [];

        if ($isExpired || $isInactive) {
            $overallHealth = 'critical';
            $rootCause = $isExpired ? 'Broadband Plan Expired' : 'Account Suspended / Inactive';
            $replyLines[] = $isExpired
                ? "Your {$planName} plan expired" . ($sub->expiry_date ? ' on ' . Carbon::parse($sub->expiry_date)->format('d M Y') : '') . ", which pauses internet access."
                : "Your broadband account status is currently {$sub->status}.";
            if ($unpaidTotal > 0) {
                $replyLines[] = "Pending dues: ₹{$unpaidTotal}.";
            } else {
                $replyLines[] = "Renewal amount (incl. GST): ₹{$renewalTotal}.";
            }
            $replyLines[] = 'Tap "Pay & Renew Now" below to restore your connection automatically.';
            $actions[] = ['action' => 'billing', 'label' => 'Pay & Renew Now'];
            $actions[] = ['action' => 'plans', 'label' => 'View Plans'];
        } elseif ($hasDyingGasp) {
            $overallHealth = 'critical';
            $rootCause = 'Router Power Off (Dying Gasp)';
            $replyLines[] = 'Our OLT shows your ONT/router recently lost electrical power (Dying Gasp).';
            $replyLines[] = 'Please check the 12V power adapter and wall switch on your fiber router, then wait 60 seconds for it to reconnect.';
            if ($firstOpen) {
                $replyLines[] = "Active Ticket #{$firstOpen->id} is already open.";
            } else {
                $actions[] = [
                    'action' => 'create_ticket',
                    'label' => 'Still Offline? Raise Ticket',
                    'payload' => ['subject' => 'ONT Power / Boot Issue After Checking Adapter', 'priority' => 'High'],
                ];
            }
        } elseif ($hasLos || $onuOffline) {
            $overallHealth = 'critical';
            if ($fatDownCount >= 2) {
                $rootCause = 'Area / FAT Fiber Outage';
                $replyLines[] = "We detected an optical outage affecting {$fatDownCount} connections on your distribution box (" . ($onu?->odb?->name ?? 'FAT') . ').';
                $replyLines[] = 'Our field team is already alerted to restore the main fiber drop.';
            } else {
                $rootCause = 'Red LOS Light / Optical Fiber Disconnected';
                $replyLines[] = 'Your fiber line shows LOS (Loss of Signal) on the OLT — this happens if the yellow fiber patch cord is loose, bent, or snapped.';
                $replyLines[] = 'Quick check: gently re-seat the green/blue fiber connector under your router. Avoid sharp bends.';
            }
            if ($firstOpen) {
                $eng = $firstOpen->assignee?->full_name ?: $firstOpen->assignee?->username;
                $replyLines[] = "Ticket #{$firstOpen->id} is already assigned" . ($eng ? " to {$eng}" : '') . ($firstOpen->happy_code ? " (Happy Code: {$firstOpen->happy_code})." : '.');
            } else {
                $actions[] = [
                    'action' => 'create_ticket',
                    'label' => 'Report Fiber LOS Cut',
                    'payload' => ['subject' => "[AUTO-DIAG] Fiber LOS on ONT ({$fiberDetail})", 'priority' => 'High'],
                ];
            }
        } elseif ($weakRx) {
            $overallHealth = 'warning';
            $rootCause = "Weak Fiber Optical Power ({$rxPower} dBm)";
            $replyLines[] = "Your optical RX power is {$rxPower} dBm (recommended is stronger than -27 dBm), which causes packet loss, slow speeds, or frequent drops.";
            $replyLines[] = 'Check that the thin fiber patch cord is not pinched or tightly coiled. If RX stays below -27 dBm, file a ticket for splicing inspection.';
            $actions[] = ['action' => 'speed_test', 'label' => 'Run Fast.com Speed Test'];
            $actions[] = [
                'action' => 'create_ticket',
                'label' => 'Book Fiber Signal Check',
                'payload' => ['subject' => "[AUTO-DIAG] Weak Optical Power ({$rxPower} dBm)", 'priority' => 'High'],
            ];
        } elseif (!$sessionOnline && $acsDevice && $routerOnline) {
            $overallHealth = 'warning';
            $rootCause = 'Router Online • Session Stalled';
            $replyLines[] = 'Your fiber signal and router hardware look healthy, but your internet PPPoE/IP session is currently inactive.';
            $replyLines[] = 'Try a 1-tap router reboot below to re-establish a clean session.';
            $actions[] = ['action' => 'reboot_router', 'label' => 'Reboot Router Now'];
            $actions[] = ['action' => 'create_ticket', 'label' => 'Raise Ticket', 'payload' => ['subject' => '[AUTO-DIAG] Session Stalled After Reboot', 'priority' => 'Medium']];
        } elseif (!$sessionOnline && !$routerOnline && $acsDevice) {
            $overallHealth = 'warning';
            $rootCause = 'Router Offline / Reconnecting';
            $replyLines[] = 'Your OLT optical link looks up, but your router is offline on ACS and has no active internet session.';
            $replyLines[] = 'Ensure your Wi-Fi router is powered on and wait 1–2 minutes; if still unreachable, raise a ticket.';
            $actions[] = ['action' => 'wifi', 'label' => 'Check Wi-Fi Status'];
            $actions[] = ['action' => 'create_ticket', 'label' => 'Raise Support Ticket', 'payload' => ['subject' => '[AUTO-DIAG] Router Unreachable While Fiber Up', 'priority' => 'Medium']];
        } else {
            // Connection healthy — tailor answer directly to customer's query intent
            if (preg_match('/bill|due|pay|recharg|expir|valid|gst|price|paisa|kitna|invoice/i', $lower)) {
                $replyLines[] = "Your plan is {$planName} (₹{$basePrice} + {$gstPct}% GST = ₹{$renewalTotal}/cycle).";
                $replyLines[] = ($daysLeft !== null ? "Validity remaining: {$daysLeft} day(s) (expires " . Carbon::parse($sub->expiry_date)->format('d M Y') . '). ' : '')
                    . ($unpaidTotal > 0 ? "Pending unpaid bill: ₹{$unpaidTotal}." : 'All invoices are currently paid.');
                $actions[] = ['action' => 'billing', 'label' => 'Open Billing & Pay'];
                $actions[] = ['action' => 'plans', 'label' => 'Upgrade Plan'];
            } elseif (preg_match('/wifi|wi-fi|pass|ssid|block|device|host/i', $lower)) {
                $ssid2g = trim((string) data_get($wifiDetails, 'wifi_2g.ssid', 'Configured SSID'));
                $ssid5g = trim((string) data_get($wifiDetails, 'wifi_5g.ssid', ''));
                $replyLines[] = "Your Wi-Fi network 2.4 GHz ({$ssid2g})" . ($ssid5g !== '' ? " and 5 GHz ({$ssid5g})" : '') . ' can be edited anytime under Wi-Fi Controls.';
                if ($blockedCount > 0) {
                    $replyLines[] = "Note: {$blockedCount} device(s) are currently blocked on your router — make sure your own device was not blocked by mistake.";
                }
                $actions[] = ['action' => 'wifi', 'label' => 'Open Wi-Fi Controls'];
                if ($acsDevice) {
                    $actions[] = ['action' => 'reboot_router', 'label' => 'Reboot Router'];
                }
            } elseif (preg_match('/ticket|complaint|engineer|happy|code|status/i', $lower)) {
                if ($firstOpen) {
                    $eng = $firstOpen->assignee?->full_name ?: $firstOpen->assignee?->username;
                    $replyLines[] = "You have " . $openTickets->count() . " open ticket(s). Latest: #{$firstOpen->id} ({$firstOpen->subject}) — Status: {$firstOpen->status}"
                        . ($eng ? ", Assigned to: {$eng}" : '')
                        . ($firstOpen->happy_code ? ", Happy Code: {$firstOpen->happy_code}" : '') . '.';
                } else {
                    $replyLines[] = 'You have no open support tickets right now, and all connection layers look healthy!';
                }
                $actions[] = ['action' => 'create_ticket', 'label' => 'Raise New Ticket'];
            } elseif (preg_match('/slow|speed|buffer|lag|ping|fast|mbps/i', $lower)) {
                $replyLines[] = "Your {$planName} plan supports up to ↓ {$dlMbps} / ↑ {$ulMbps} Mbps, and your fiber & session layers are healthy" . ($rxPower !== null ? " ({$rxPower} dBm)" : '') . '.';
                $replyLines[] = 'For full speed over Wi-Fi, connect to your 5 GHz SSID close to the router and run a Fast.com speed check below.';
                $actions[] = ['action' => 'speed_test', 'label' => 'Run Fast.com Speed Test'];
                $actions[] = ['action' => 'wifi', 'label' => 'Check Connected Devices'];
                $actions[] = ['action' => 'plans', 'label' => 'Compare Higher Plans'];
            } else {
                $replyLines[] = "Live check complete: Your plan ({$planName}), fiber optical link, and connection session all look healthy" . ($rxPower !== null ? " (RX {$rxPower} dBm)" : '') . '.';
                $replyLines[] = 'If a single phone or app feels slow, test speed on Fast.com, reboot your router, or verify no devices are consuming/blocked on Wi-Fi.';
                $actions[] = ['action' => 'speed_test', 'label' => 'Run Fast.com Speed Test'];
                if ($acsDevice) {
                    $actions[] = ['action' => 'reboot_router', 'label' => 'Reboot Router'];
                }
                $actions[] = ['action' => 'create_ticket', 'label' => 'Still Having Issues? Raise Ticket'];
            }
        }

        return response()->json([
            'status' => 'ok',
            'bot_name' => 'ABSNET AutoCare Bot',
            'overall_health' => $overallHealth,
            'root_cause' => $rootCause,
            'reply' => implode("\n\n", $replyLines),
            'checks' => [
                ['layer' => 'Plan & Account', 'status' => $acctStatus, 'detail' => $acctDetail],
                ['layer' => 'Fiber & Optical', 'status' => $fiberStatus, 'detail' => $fiberDetail],
                ['layer' => 'Router (TR-069)', 'status' => $routerStatus, 'detail' => $routerDetail],
                ['layer' => 'Session & Speed', 'status' => $sessionStatus, 'detail' => $sessionDetail],
            ],
            'suggested_actions' => $actions,
        ]);
    }
}
