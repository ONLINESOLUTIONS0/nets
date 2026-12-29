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
     * Live Customer Care Executive troubleshooting & Q&A assistant.
     * Verifies real Plan/Billing, OLT Optical, TR-069 Router/WAN, and MikroTik NAS state
     * so customers never receive inaccurate telemetry or false promises.
     */
    public function supportAssistant(Request $request): JsonResponse
    {
        if (!$sub = $this->authenticate($request)) {
            return $this->unauthorized();
        }

        $data = $request->validate([
            'message' => 'nullable|string|max:1000',
            'history' => 'nullable|array|max:12',
            'history.*.role' => 'nullable|string|max:20',
            'history.*.text' => 'nullable|string|max:1000',
        ]);

        $query = trim((string) ($data['message'] ?? ''));
        $history = is_array($data['history'] ?? null) ? $data['history'] : [];

        $diag = $this->collectSubscriberCareTelemetry($sub);
        $payload = $this->buildCareExecutiveResponse($sub, $diag, $query, $history);

        return response()->json($payload);
    }

    protected function collectSubscriberCareTelemetry(Subscriber $sub): array
    {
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
        $hasPlan = $sub->plan !== null;
        $planName = $sub->plan?->plan_name ?: ($sub->plan_name ?: 'ABSNET Broadband');
        $dlMbps = $hasPlan ? (float) ($sub->plan->download_mbps ?? 0) : null;
        $ulMbps = $hasPlan ? (float) ($sub->plan->upload_mbps ?? 0) : null;
        $gstPct = $this->gstPercent($sub);
        $basePrice = (float) ($sub->monthly_price ?: ($sub->plan?->monthly_price ?? 0));
        $renewalTotal = round($basePrice + ($basePrice * $gstPct / 100), 2);

        $acctStatus = ($isExpired || $isInactive)
            ? 'critical'
            : (($unpaidTotal > 0 || ($daysLeft !== null && $daysLeft <= 3)) ? 'warning' : 'ok');
        $acctDetail = ($isExpired || $isInactive)
            ? 'Plan ' . ($isExpired ? 'expired' : strtolower((string) $sub->status)) . ($unpaidTotal > 0 ? " (Due ₹{$unpaidTotal})" : '')
            : "{$planName} Active" . ($daysLeft !== null ? " • {$daysLeft}d left" : '') . ($unpaidTotal > 0 ? " • Due ₹{$unpaidTotal}" : '');

        // 2. Router & Wi-Fi (TR-069 ACS) Telemetry
        $wifiCtrl = app(PortalWifiController::class);
        $acsDevice = $wifiCtrl->getSubscriberAcsDevice($sub);
        $routerLive = $acsDevice ? $wifiCtrl->resolveLiveRouterStatus($acsDevice, $sub) : null;
        $wifiDetails = $acsDevice ? $wifiCtrl->loadWifiDetails($acsDevice) : [];
        $routerOnline = $routerLive ? (bool) ($routerLive['is_online'] ?? false) : false;
        $routerLatencyMs = $routerLive['latency_ms'] ?? null;
        $blockedCount = count(array_filter($wifiDetails['hosts'] ?? [], fn ($h) => !empty($h['blocked'])));

        $deviceData = null;
        $telemetry = null;
        if ($acsDevice) {
            try {
                $deviceData = app(GenieAcsService::class)->getDeviceData($acsDevice->serial_number);
                if (is_array($deviceData)) {
                    $telemetry = app(GenieAcsService::class)->extractTelemetry($deviceData);
                }
            } catch (\Throwable $e) {
                $telemetry = null;
            }
        }

        // 3. Optical / Fiber Check (OLT + TR-069 Optical Fallback)
        $rxPower = ($onu && is_numeric($onu->rx_power))
            ? (float) $onu->rx_power
            : ((isset($telemetry['optical_rx']) && is_numeric($telemetry['optical_rx'])) ? (float) $telemetry['optical_rx'] : null);
        $hasLos = (bool) ($onu?->los_alarm);
        $hasDyingGasp = (bool) ($onu?->dying_gasp);
        $oltOffline = $onu && $onu->olt
            && strtolower(trim((string) $onu->olt->status)) === 'offline'
            && (int) ($onu->olt->consecutive_failures ?? 0) >= 2
            && !$hasLos
            && !$hasDyingGasp;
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

        if ($oltOffline) {
            $fiberStatus = 'critical';
            $fiberDetail = 'Area OLT node (' . ($onu->olt?->name ?? 'Distribution OLT') . ') is currently offline';
        } elseif ($hasDyingGasp) {
            $fiberStatus = 'critical';
            $fiberDetail = 'Power off detected on fiber router (Dying Gasp)';
        } elseif ($hasLos || $onuOffline) {
            $fiberStatus = 'critical';
            $fiberDetail = $fatDownCount >= 2
                ? "Area FAT box issue ({$fatDownCount} connections down on " . ($onu->odb?->name ?? 'FAT') . ')'
                : 'Optical LOS alarm — fiber cable signal interrupted';
        } elseif ($weakRx) {
            $fiberStatus = 'warning';
            $fiberDetail = "Weak optical RX ({$rxPower} dBm; ideal is stronger than -27 dBm)";
        } elseif ($onu !== null || $rxPower !== null) {
            $fiberStatus = 'ok';
            $fiberDetail = 'Fiber optical signal steady' . ($rxPower !== null ? " ({$rxPower} dBm)" : '');
        } else {
            $fiberStatus = 'info';
            $fiberDetail = 'Checked via gateway & router (OLT port telemetry not mapped)';
        }

        // Router & WAN check synthesis (truthful whether ACS linked or standard router)
        $wanStatus = trim((string) ($telemetry['wan_status'] ?? ''));
        $wanIp = trim((string) ($telemetry['wan_ip'] ?? ''));
        $wanExplicitlyDown = $acsDevice && $routerOnline && $wanStatus !== '' && !in_array(strtolower($wanStatus), ['connected', 'unknown'], true);
        $activeHosts = $telemetry['active_hosts'] ?? null;

        if (!$acsDevice) {
            $routerStatus = 'info';
            $routerDetail = 'Standard router connected (direct gateway ping used)';
        } elseif ($wanExplicitlyDown) {
            $routerStatus = 'warning';
            $routerDetail = "Router reachable, Internet WAN reports {$wanStatus}";
        } elseif ($routerOnline) {
            $routerStatus = 'ok';
            $ssid2g = trim((string) data_get($wifiDetails, 'wifi_2g.ssid', ''));
            $routerDetail = 'Router online'
                . ($routerLatencyMs ? " ({$routerLatencyMs} ms)" : '')
                . ($ssid2g !== '' ? " • {$ssid2g}" : '')
                . ($blockedCount > 0 ? " • {$blockedCount} blocked" : '');
        } else {
            $routerStatus = ($hasLos || $hasDyingGasp || $onuOffline || $oltOffline) ? 'critical' : 'warning';
            $routerDetail = 'Router offline or unreachable remotely';
        }

        // 4. Live MikroTik NAS / Gateway Reachability
        $sessionOnline = false;
        $mkReachable = true;
        $pingMs = 0;
        $arpL2Dead = false;
        $liveDownload = 0.0;
        $liveUpload = 0.0;
        $connType = strtolower((string) ($sub->connection_type ?: 'static'));
        $staticIp = trim((string) ($sub->static_ip ?: $sub->public_ip ?: ''));
        try {
            $speedData = app(MikrotikService::class)->getSubscriberLiveSpeed($sub);
            $mkReachable = array_key_exists('mikrotik_connected', $speedData) ? (bool) $speedData['mikrotik_connected'] : true;
            $sessionOnline = strtolower((string) ($speedData['status'] ?? '')) === 'online';
            $pingMs = (int) ($speedData['ping_ms'] ?? 0);
            $arpL2Dead = (bool) ($speedData['arp_l2_dead'] ?? false);
            $liveDownload = (float) ($speedData['current_download'] ?? 0);
            $liveUpload = (float) ($speedData['current_upload'] ?? 0);
            if (!empty($speedData['connection_type'])) {
                $connType = strtolower((string) $speedData['connection_type']);
            }
            if (!empty($speedData['static_ip']) && $speedData['static_ip'] !== 'Dynamic') {
                $staticIp = (string) $speedData['static_ip'];
            }
        } catch (\Throwable $e) {
            $mkReachable = false;
            $sessionOnline = false;
        }
        $isPppoe = $connType === 'pppoe';

        if (!$mkReachable) {
            $sessionStatus = 'info';
            $sessionDetail = 'Gateway poll unavailable right now; checked OLT & router directly';
        } elseif ($sessionOnline) {
            $sessionStatus = 'ok';
            $sessionDetail = ($pingMs > 0 ? "Gateway reachable ({$pingMs} ms) • " : 'Gateway active • ')
                . "Live ↓ {$liveDownload} / ↑ {$liveUpload} Mbps";
        } else {
            $sessionStatus = ($isExpired || $isInactive || $hasLos || $hasDyingGasp || $oltOffline) ? 'critical' : 'warning';
            $sessionDetail = $arpL2Dead
                ? 'Router not replying on gateway (WAN/ARP unreachable)'
                : ($isPppoe ? 'PPPoE session inactive at gateway' : 'Static IP gateway not reachable right now');
        }

        // 5. Open Complaints / Tickets
        $openTickets = Ticket::with('assignee:id,full_name,username')
            ->where('subscriber_id', $sub->id)
            ->whereNotIn('status', ['Closed', 'Resolved', 'closed', 'resolved'])
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return [
            'sub' => $sub,
            'onu' => $onu,
            'days_left' => $daysLeft,
            'unpaid_total' => $unpaidTotal,
            'is_expired' => $isExpired,
            'is_inactive' => $isInactive,
            'has_plan' => $hasPlan,
            'plan_name' => $planName,
            'dl_mbps' => $dlMbps,
            'ul_mbps' => $ulMbps,
            'gst_pct' => $gstPct,
            'base_price' => $basePrice,
            'renewal_total' => $renewalTotal,
            'acct_status' => $acctStatus,
            'acct_detail' => $acctDetail,
            'olt_offline' => $oltOffline,
            'rx_power' => $rxPower,
            'has_los' => $hasLos,
            'has_dying_gasp' => $hasDyingGasp,
            'onu_offline' => $onuOffline,
            'fat_down_count' => $fatDownCount,
            'weak_rx' => $weakRx,
            'fiber_status' => $fiberStatus,
            'fiber_detail' => $fiberDetail,
            'acs_device' => $acsDevice,
            'wifi_details' => $wifiDetails,
            'router_online' => $routerOnline,
            'router_latency_ms' => $routerLatencyMs,
            'wan_status' => $wanStatus,
            'wan_ip' => $wanIp,
            'wan_explicitly_down' => $wanExplicitlyDown,
            'active_hosts' => $activeHosts,
            'blocked_count' => $blockedCount,
            'router_status' => $routerStatus,
            'router_detail' => $routerDetail,
            'mk_reachable' => $mkReachable,
            'session_online' => $sessionOnline,
            'ping_ms' => $pingMs,
            'arp_l2_dead' => $arpL2Dead,
            'live_dl' => $liveDownload,
            'live_ul' => $liveUpload,
            'is_pppoe' => $isPppoe,
            'static_ip' => $staticIp,
            'session_status' => $sessionStatus,
            'session_detail' => $sessionDetail,
            'open_tickets' => $openTickets,
        ];
    }

    protected function buildCareExecutiveResponse(Subscriber $sub, array $d, string $query, array $history): array
    {
        $firstName = trim((string) explode(' ', trim((string) ($sub->full_name ?: $sub->username ?: 'there')))[0]);
        if ($firstName === '') {
            $firstName = 'there';
        }

        $lower = strtolower($query);
        $hinglish = $this->careToneMatchesHinglish($query, $history);
        $isFollowUpEscalation = $this->careFollowUpEscalation($lower, $history);
        $openTickets = $d['open_tickets'];
        $firstOpen = $openTickets->first();

        $diagNote = $this->formatVerifiedTelemetryNote($sub, $d);
        $overallHealth = 'healthy';
        $rootCause = 'Line & Gateway Healthy';
        $actions = [];
        $followUps = [];
        $replyLines = [];

        if ($d['is_expired'] || $d['is_inactive']) {
            $overallHealth = 'critical';
            $rootCause = $d['is_expired'] ? 'Broadband Plan Expired' : 'Account Suspended / Inactive';
            $expDate = $sub->expiry_date ? Carbon::parse($sub->expiry_date)->format('d M Y') : '';
            if ($hinglish) {
                $replyLines[] = "Hi {$firstName}, maine aapka account abhi check kiya — aapka {$d['plan_name']} plan"
                    . ($d['is_expired'] ? ($expDate ? " {$expDate} ko expire ho gaya hai" : ' expire ho gaya hai') : " abhi {$sub->status} status mein hai")
                    . ', isi wajah se internet ruka hua hai.';
                $replyLines[] = $d['unpaid_total'] > 0
                    ? "Pending due amount ₹{$d['unpaid_total']} dikh raha hai. Niche 'Pay & Renew Now' par tap karte hi line auto-activate ho jayegi."
                    : "Renewal amount ₹{$d['renewal_total']} (GST sahit) hai — 'Pay & Renew Now' par tap karke abhi chalu kar sakte hain.";
            } else {
                $replyLines[] = "Hi {$firstName}, I just checked your account — your {$d['plan_name']} plan"
                    . ($d['is_expired'] ? ($expDate ? " expired on {$expDate}" : ' has expired') : " is currently marked {$sub->status}")
                    . ', which is why browsing is paused.';
                $replyLines[] = $d['unpaid_total'] > 0
                    ? "There is a pending balance of ₹{$d['unpaid_total']}. Tap \"Pay & Renew Now\" below and your connection will resume automatically."
                    : "Renewal total is ₹{$d['renewal_total']} (incl. GST). Tap \"Pay & Renew Now\" below to restore service right away.";
            }
            $actions[] = ['action' => 'billing', 'label' => 'Pay & Renew Now'];
            $actions[] = ['action' => 'plans', 'label' => 'View Plans'];
            $followUps = $hinglish
                ? ['Bill details dikhao', 'Plan upgrade options?']
                : ['Show pending invoices', 'Can I change my plan?'];
        } elseif ($d['has_dying_gasp']) {
            $overallHealth = 'critical';
            $rootCause = 'Router Power Off (Dying Gasp)';
            if ($hinglish) {
                $replyLines[] = "Hi {$firstName}, maine aapki OLT line live check ki hai — hamare system par 'Dying Gasp' alert aaya hai, iska matlab ghar par router ki light/adapter band hua hai.";
                $replyLines[] = 'Please router ka power switch aur 12V adapter check karke on karein, phir 1 minute wait karein. Agar power lights sahi jal rahi hain par phir bhi online nahi aa raha, toh niche se complaint log kar dein.';
            } else {
                $replyLines[] = "Hi {$firstName}, I just checked your fiber port on our OLT — it recorded a 'Dying Gasp' alert, which means electrical power to your router/ONT was lost.";
                $replyLines[] = 'Please check the wall switch and 12V power adapter on your router and allow ~60 seconds for it to boot back up.';
            }
            if ($firstOpen) {
                $replyLines[] = $hinglish
                    ? "Aapki Ticket #{$firstOpen->id} pehle se open hai, team isey dekh rahi hai."
                    : "Ticket #{$firstOpen->id} is already open with our team.";
            } else {
                $actions[] = [
                    'action' => 'create_ticket',
                    'label' => 'Assign Technician',
                    'payload' => [
                        'subject' => 'Router power adapter checked — still offline',
                        'priority' => 'High',
                        'description' => "Customer checked power adapter & switch, router still offline.\n\n{$diagNote}",
                    ],
                ];
            }
            $followUps = $hinglish
                ? ['Light on kar di, dubara check karo', 'Power light jal hi nahi rahi']
                : ['Power is on now, check again', 'Router lights are off'];
        } elseif ($d['olt_offline']) {
            $overallHealth = 'critical';
            $oltName = $d['onu']?->olt?->name ?: 'Area OLT';
            $rootCause = "Area Distribution Node ({$oltName}) Offline";
            $replyLines[] = $hinglish
                ? "Hi {$firstName}, abhi {$oltName} node par temporary outage chal raha hai, isliye is area ke connections offline hain. Hamari NOC team already isko restore karne par kaam kar rahi hai."
                : "Hi {$firstName}, our {$oltName} distribution node is experiencing a temporary outage right now, so connections in this area are offline. Our NOC team is actively working on restoration.";
            if ($firstOpen) {
                $replyLines[] = "Ticket #{$firstOpen->id} is active on your account.";
            } else {
                $actions[] = [
                    'action' => 'create_ticket',
                    'label' => 'Get Outage Update Ticket',
                    'payload' => [
                        'subject' => "Area outage follow-up ({$oltName})",
                        'priority' => 'High',
                        'description' => "Subscriber requested outage update while {$oltName} reported offline.\n\n{$diagNote}",
                    ],
                ];
            }
            $followUps = $hinglish
                ? ['Kitni der mein sahi hoga?', 'Check my line again']
                : ['Recheck line status'];
        } elseif ($d['has_los'] || $d['onu_offline']) {
            $overallHealth = 'critical';
            if ($d['fat_down_count'] >= 2) {
                $boxName = $d['onu']?->odb?->name ?? 'FAT';
                $rootCause = "Area Fiber Cut ({$boxName})";
                $replyLines[] = $hinglish
                    ? "Hi {$firstName}, maine OLT check kiya — aapke {$boxName} box par {$d['fat_down_count']} connections ek saath LOS mein hain, yaani main fiber drop mein cut aaya hai. Field team ko alert mil chuka hai."
                    : "Hi {$firstName}, I checked the OLT — {$d['fat_down_count']} lines on your distribution box ({$boxName}) dropped together, so this is a main fiber outage in the area. Our field team is already alerted.";
            } else {
                $rootCause = 'Red LOS / Fiber Signal Interrupted';
                $replyLines[] = $hinglish
                    ? "Hi {$firstName}, maine abhi aapka fiber port check kiya — OLT par LOS (Loss of Signal) dikh raha hai. Aksar router ke niche laga peela fiber patch cord halka sa dheela ya mudne se aisa hota hai."
                    : "Hi {$firstName}, I checked your fiber line on the OLT and it shows an optical LOS alarm (red blinking LOS light on your ONT).";
                $replyLines[] = $hinglish
                    ? 'Ek chhota check kar lein: fiber connector ko bina mode halka sa press karke dekhein. Agar red light phir bhi band na ho, toh turant engineer bhej dete hain.'
                    : 'Quick check: gently re-seat the green/blue fiber connector under your router without bending the cable. If the red light remains, assign our field technician below.';
            }
            if ($firstOpen) {
                $eng = $firstOpen->assignee?->full_name ?: $firstOpen->assignee?->username;
                $replyLines[] = "Ticket #{$firstOpen->id} is already assigned" . ($eng ? " to {$eng}" : '') . ($firstOpen->happy_code ? " (Happy Code: {$firstOpen->happy_code})." : '.');
            } else {
                $actions[] = [
                    'action' => 'create_ticket',
                    'label' => 'Send Field Technician',
                    'payload' => [
                        'subject' => "Optical LOS on fiber line ({$d['fiber_detail']})",
                        'priority' => 'High',
                        'description' => "Customer reports no internet; live OLT check shows optical LOS.\n\n{$diagNote}",
                    ],
                ];
            }
            $followUps = $hinglish
                ? ['Wire check kar li, red light abhi bhi hai', 'Line dubara check karo']
                : ['Checked fiber cord, red light stays on', 'Re-check my line now'];
        } elseif ($d['weak_rx']) {
            $overallHealth = 'warning';
            $rootCause = "Weak Fiber Signal ({$d['rx_power']} dBm)";
            $replyLines[] = $hinglish
                ? "Hi {$firstName}, aapki fiber signal strength abhi {$d['rx_power']} dBm aa rahi hai (healthy range -15 se -26 dBm hoti hai). High optical loss ki wajah se speed drop aur bar-bar disconnect hota hai."
                : "Hi {$firstName}, I checked your optical power and it is currently weak at {$d['rx_power']} dBm (healthy range is stronger than -27 dBm), which causes drops and slow browsing.";
            $replyLines[] = $hinglish
                ? 'Please dekhein ki peeli fiber cable kahin pinch ya sharp bend toh nahi hai — aur zaroorat ho toh technician book kar lein taaki hum splice theek kar sakein.'
                : 'Check that the thin fiber patch cord is not tightly bent. Let me know if you want a technician to re-splice and strengthen the signal.';
            $actions[] = ['action' => 'speed_test', 'label' => 'Check Speed Now'];
            $actions[] = [
                'action' => 'create_ticket',
                'label' => 'Schedule Fiber Splice Check',
                'payload' => [
                    'subject' => "Weak optical RX ({$d['rx_power']} dBm) causing drops",
                    'priority' => 'High',
                    'description' => "Customer experiencing slow/dropping internet with weak optical RX power.\n\n{$diagNote}",
                ],
            ];
            $followUps = $hinglish
                ? ['Wire seedhi ki, ab signal check karo', 'Technician bhej do']
                : ['Straightened cord, recheck RX', 'Send a technician'];
        } elseif ($d['wan_explicitly_down'] || ($d['mk_reachable'] && !$d['session_online'])) {
            $overallHealth = 'warning';
            $rootCause = ($d['acs_device'] && $d['router_online'] && !$d['wan_explicitly_down'])
                ? 'Optical OK • Router Link Interrupted'
                : 'Optical OK • Gateway Unreachable';
            if ($hinglish) {
                $replyLines[] = "Hi {$firstName}, aapki fiber light OLT tak bilkul theek hai"
                    . ($d['rx_power'] !== null ? " ({$d['rx_power']} dBm)" : '')
                    . ', lekin hamare gateway par aapke router ka IP session respond nahi kar raha.';
                $replyLines[] = $d['acs_device'] && $d['router_online']
                    ? 'Aapke router ka WAN link refresh karne ke liye main ek safe restart kar sakta hoon — niche "Restart My Router" dabayein aur 1 minute wait karein.'
                    : 'Ghar par check karein ki Wi-Fi router ON hai aur ONT se router mein jaane wali LAN/WAN wire tight lagi hai, phir router ko 15 second off karke wapas on karein.';
            } else {
                $replyLines[] = "Hi {$firstName}, your optical fiber link up to the ONT is healthy"
                    . ($d['rx_power'] !== null ? " ({$d['rx_power']} dBm)" : '')
                    . ', however your router is not responding on our internet gateway right now.';
                $replyLines[] = $d['acs_device'] && $d['router_online']
                    ? 'Let us refresh the router WAN link remotely — tap "Restart My Router" below and wait ~60 seconds.'
                    : 'Please verify your router is powered on and the Ethernet cable between ONT and router WAN port is secure, then power-cycle it for 15 seconds.';
            }
            if ($d['acs_device'] && $d['router_online']) {
                $actions[] = ['action' => 'reboot_router', 'label' => 'Restart My Router'];
            }
            $actions[] = [
                'action' => 'create_ticket',
                'label' => 'Assign Network Engineer',
                'payload' => [
                    'subject' => 'Optical OK but router gateway unreachable',
                    'priority' => 'High',
                    'description' => "Customer reports no internet. Optical link healthy but NAS/WAN session did not respond.\n\n{$diagNote}",
                ],
            ];
            $followUps = $hinglish
                ? ['Restart kar diya, ab check karo', 'Wire tight hai par net nahi chal raha']
                : ['Restarted router, please recheck', 'Still not working after restart'];
        } else {
            // Line, fiber, router, and gateway all look healthy — check query intent carefully
            if (preg_match('/bill|due|pay|recharg|expir|valid|gst|price|paisa|kitna|invoice|plan/i', $lower)) {
                $expStr = $sub->expiry_date ? Carbon::parse($sub->expiry_date)->format('d M Y') : '';
                if ($hinglish) {
                    $replyLines[] = "Hi {$firstName}, aap abhi **{$d['plan_name']}** plan par hain (₹{$d['base_price']} + {$d['gst_pct']}% GST = ₹{$d['renewal_total']}/cycle).";
                    $replyLines[] = ($d['days_left'] !== null ? "Aapke plan mein abhi {$d['days_left']} din bache hain" . ($expStr ? " (expiry {$expStr})" : '') . '. ' : '')
                        . ($d['unpaid_total'] > 0 ? "Pending bill ₹{$d['unpaid_total']} baaki hai." : 'Koi unpaid bill due nahi hai.');
                } else {
                    $replyLines[] = "Hi {$firstName}, you are currently on the {$d['plan_name']} plan (₹{$d['base_price']} + {$d['gst_pct']}% GST = ₹{$d['renewal_total']}/cycle).";
                    $replyLines[] = ($d['days_left'] !== null ? "Validity remaining: {$d['days_left']} day(s)" . ($expStr ? " (expires {$expStr})" : '') . '. ' : '')
                        . ($d['unpaid_total'] > 0 ? "Pending unpaid balance: ₹{$d['unpaid_total']}." : 'All invoices are paid.');
                }
                $actions[] = ['action' => 'billing', 'label' => 'Open Billing'];
                $actions[] = ['action' => 'plans', 'label' => 'View / Upgrade Plan'];
            } elseif (preg_match('/wifi|wi-fi|pass|ssid|block|device|host/i', $lower)) {
                $ssid2g = trim((string) data_get($d['wifi_details'], 'wifi_2g.ssid', ''));
                $ssid5g = trim((string) data_get($d['wifi_details'], 'wifi_5g.ssid', ''));
                if ($hinglish) {
                    $replyLines[] = $ssid2g !== ''
                        ? "Hi {$firstName}, aapka 2.4 GHz Wi-Fi '{$ssid2g}'" . ($ssid5g !== '' ? " aur 5 GHz '{$ssid5g}'" : '') . " active hai. Aap Wi-Fi Controls mein jaakar naam, password ya connected devices check kar sakte hain."
                        : "Hi {$firstName}, aap Wi-Fi Controls se apna SSID, password aur connected devices check kar sakte hain.";
                    if ($d['blocked_count'] > 0) {
                        $replyLines[] = "Dhyaan dein: aapke router par {$d['blocked_count']} device(s) abhi blocked hain — kahin galti se aapka apna phone block toh nahi ho gaya.";
                    }
                } else {
                    $replyLines[] = $ssid2g !== ''
                        ? "Hi {$firstName}, your router Wi-Fi ({$ssid2g}" . ($ssid5g !== '' ? " / 5 GHz: {$ssid5g}" : '') . ') can be updated anytime under Wi-Fi Controls.'
                        : "Hi {$firstName}, you can check and manage your router Wi-Fi and devices under Wi-Fi Controls.";
                    if ($d['blocked_count'] > 0) {
                        $replyLines[] = "Quick heads-up: {$d['blocked_count']} device(s) are currently blocked on your router — please confirm your phone is not in the blocked list.";
                    }
                }
                $actions[] = ['action' => 'wifi', 'label' => 'Open Wi-Fi Controls'];
                if ($d['acs_device']) {
                    $actions[] = ['action' => 'reboot_router', 'label' => 'Restart Router'];
                }
            } elseif (preg_match('/ticket|complaint|engineer|happy|code|status/i', $lower)) {
                if ($firstOpen) {
                    $eng = $firstOpen->assignee?->full_name ?: $firstOpen->assignee?->username;
                    $replyLines[] = "Hi {$firstName}, Ticket #{$firstOpen->id} ({$firstOpen->subject}) is currently {$firstOpen->status}"
                        . ($eng ? " with {$eng}" : '')
                        . ($firstOpen->happy_code ? " (Happy Code: {$firstOpen->happy_code})" : '') . '.';
                } else {
                    $replyLines[] = $hinglish
                        ? "Hi {$firstName}, abhi aapke account par koi open complaint nahi hai aur aapki fiber line aur gateway healthy dikh rahe hain."
                        : "Hi {$firstName}, you do not have any open support tickets right now and your fiber line and gateway are responding normally.";
                }
                $actions[] = [
                    'action' => 'create_ticket',
                    'label' => 'Log New Ticket',
                    'payload' => [
                        'subject' => 'Subscriber requested engineer follow-up',
                        'priority' => 'Medium',
                        'description' => $diagNote,
                    ],
                ];
            } elseif (preg_match('/slow|speed|buffer|lag|ping|fast|mbps|dhima/i', $lower)) {
                $capTxt = $d['dl_mbps'] ? "up to ↓ {$d['dl_mbps']} / ↑ {$d['ul_mbps']} Mbps" : '';
                if ($hinglish) {
                    $replyLines[] = "Hi {$firstName}, maine aapka {$d['plan_name']} line ({$capTxt}) check kiya — optical signal"
                        . ($d['rx_power'] !== null ? " ({$d['rx_power']} dBm)" : '')
                        . ($d['ping_ms'] > 0 ? " aur gateway latency ({$d['ping_ms']} ms)" : '')
                        . ' normal dikh rahi hai.';
                    $replyLines[] = 'Full speed ke liye router ke paas 5 GHz Wi-Fi use karein (agar supported ho) aur ek baar Fast.com speed check run karein. Agar wahan bhi speed kam aaye toh mujhe batayein, main port re-check karwaunga.';
                } else {
                    $replyLines[] = "Hi {$firstName}, I checked your {$d['plan_name']} line"
                        . ($capTxt ? " ({$capTxt})" : '')
                        . ' — your optical signal'
                        . ($d['rx_power'] !== null ? " ({$d['rx_power']} dBm)" : '')
                        . ($d['ping_ms'] > 0 ? " and gateway latency ({$d['ping_ms']} ms)" : '')
                        . ' look clean right now.';
                    $replyLines[] = 'Try switching to your 5 GHz Wi-Fi close to the router and running a live Fast.com test below. If throughput still stays low on Fast.com, let me know so I can escalate to L2 NOC.';
                }
                $actions[] = ['action' => 'speed_test', 'label' => 'Test Speed on Fast.com'];
                if ($d['acs_device']) {
                    $actions[] = ['action' => 'wifi', 'label' => 'Check Connected Devices'];
                }
                $actions[] = [
                    'action' => 'create_ticket',
                    'label' => 'Still Slow? Assign Engineer',
                    'payload' => [
                        'subject' => 'Slow speed despite healthy optical/NAS telemetry',
                        'priority' => 'Medium',
                        'description' => "Customer reports slow speeds after healthy initial check.\n\n{$diagNote}",
                    ],
                ];
                $followUps = $hinglish
                    ? ['Speed test par bhi kam aa rahi hai', 'Engineer check karwao']
                    : ['Speed test is still below plan', 'Assign an engineer to inspect'];
            } else {
                // Core scenario from user: LINE IS OK YET CUSTOMER REPORTS NO INTERNET
                $isTroubleQuery = preg_match('/not working|no net|no internet|internet|down|offline|nahi|band|chala|problem|issue|help|check/i', $lower);
                $pingNote = $d['ping_ms'] > 0 ? "aur gateway {$d['ping_ms']} ms par online hai" : 'aur gateway connection active hai';
                $pingEn = $d['ping_ms'] > 0 ? "and your router is responding at {$d['ping_ms']} ms" : 'and your gateway session is active';

                if ($isFollowUpEscalation) {
                    // Turn 2: Customer confirmed they checked/restarted — hand off warmly to L2 NOC with full verified telemetry!
                    if ($firstOpen) {
                        $eng = $firstOpen->assignee?->full_name ?: $firstOpen->assignee?->username;
                        $replyLines[] = $hinglish
                            ? "Dhanyavaad {$firstName} check karne ke liye. Aapki Ticket #{$firstOpen->id} pehle se active hai" . ($eng ? " ({$eng} ko assigned)" : '') . ($firstOpen->happy_code ? ", Happy Code: {$firstOpen->happy_code}" : '') . ' — maine fresh signal logs attach kar diye hain.'
                            : "Thanks for confirming, {$firstName}. Your Ticket #{$firstOpen->id} is already active" . ($eng ? " with {$eng}" : '') . ($firstOpen->happy_code ? " (Happy Code: {$firstOpen->happy_code})" : '') . '.';
                    } else {
                        $replyLines[] = $hinglish
                            ? "Samajh gaya {$firstName} — agar reboot aur device check ke baad bhi sites nahi khul rahi hain, toh main isey turant apne L2 Network Engineer ke paas bhej raha hoon taaki woh router ka DNS, NAT/route aur OLT port live check karein."
                            : "Got it, {$firstName} — since browsing still is not working after checking the router and Wi-Fi, let us assign our L2 Network Engineer to inspect your router WAN/DNS and OLT bridge port directly.";
                        $replyLines[] = $hinglish
                            ? "Maine aapki live optical & gateway report tayyar kar li hai — bas niche 'Assign NOC Engineer' tap karein."
                            : "I have prepared your live line report below — tap \"Assign NOC Engineer\" to send it directly to our NOC desk.";
                        $actions[] = [
                            'action' => 'create_ticket',
                            'label' => 'Assign NOC Engineer',
                            'payload' => [
                                'subject' => 'Line OK on portal, no browsing after customer check',
                                'priority' => 'High',
                                'description' => "Customer still cannot browse after local Wi-Fi & router check.\n\n{$diagNote}",
                            ],
                        ];
                    }
                    $followUps = $hinglish ? ['Speed test check karoon?', 'Plan details dekhna hai'] : ['Check my plan details'];
                } elseif ($isTroubleQuery) {
                    // Turn 1: Line looks OK yet customer says internet isn't working
                    if ($hinglish) {
                        $replyLines[] = "Hi {$firstName}, maine abhi aapka {$d['plan_name']} connection live check kiya — piche se line bilkul active hai"
                            . ($d['rx_power'] !== null ? " (optical signal {$d['rx_power']} dBm)" : '')
                            . " {$pingNote}.";
                        if ($d['blocked_count'] > 0) {
                            $replyLines[] = "Ek important baat: aapke router mein abhi {$d['blocked_count']} device(s) blocked dikh rahe hain — ek baar check kar lein kahin aapka phone block na hua ho.";
                        }
                        if ($d['live_dl'] <= 0.01 && $d['live_ul'] <= 0.01 && $d['mk_reachable']) {
                            $replyLines[] = 'Abhi router par koi traffic movement nahi aa raha, jo aksar phone/router ke stuck DNS ya Wi-Fi cache ki wajah se hota hai: please apne phone ka Wi-Fi off/on karke dekhein, aur '
                                . ($d['acs_device']
                                    ? 'niche "Restart Router for Me" dabakar router ek baar refresh kar lein.'
                                    : 'router ka power plug 15 second band karke dubara on karein.');
                        } else {
                            $replyLines[] = 'Line par data movement normal dikh raha hai — agar kisi ek phone ya app mein dikkat ho toh Wi-Fi off/on karein ya '
                                . ($d['acs_device'] ? '"Restart Router for Me" try karein.' : 'router 15 second off/on karke dekhein.');
                        }
                        $replyLines[] = 'Try karke batayein chala ya nahi — agar phir bhi problem rahe toh main turant L2 engineer assign kar dunga.';
                    } else {
                        $replyLines[] = "Hi {$firstName}, I just ran a live check on your {$d['plan_name']} line — your fiber connection is active from our end"
                            . ($d['rx_power'] !== null ? " (optical power {$d['rx_power']} dBm)" : '')
                            . " {$pingEn}.";
                        if ($d['blocked_count'] > 0) {
                            $replyLines[] = "Important notice: {$d['blocked_count']} device(s) are currently blocked in your router's device list — please check that your phone was not blocked accidentally.";
                        }
                        $replyLines[] = $d['acs_device']
                            ? 'When the backend line is healthy like this, it is usually a stuck router DNS cache or single-device Wi-Fi glitch. Please toggle Wi-Fi off/on on your phone, or tap "Restart Router for Me" below (takes ~60–90 seconds).'
                            : 'When the backend line is healthy like this, it is usually a stuck router DNS cache or local Wi-Fi glitch. Please toggle Wi-Fi off/on on your phone and power-cycle your router for 15 seconds.';
                        $replyLines[] = 'Try that once and let me know — if it still does not browse, I will escalate it directly to our L2 engineer.';
                    }
                    if ($d['acs_device']) {
                        $actions[] = ['action' => 'reboot_router', 'label' => 'Restart Router for Me'];
                    }
                    if ($d['blocked_count'] > 0) {
                        $actions[] = ['action' => 'wifi', 'label' => 'Review Blocked Devices'];
                    }
                    $actions[] = ['action' => 'speed_test', 'label' => 'Run Speed Check'];
                    $actions[] = [
                        'action' => 'create_ticket',
                        'label' => 'Still Not Working? Assign Engineer',
                        'payload' => [
                            'subject' => 'No internet despite healthy optical & gateway line',
                            'priority' => 'High',
                            'description' => "Customer reports no browsing while OLT optical & gateway ping succeeded.\n\n{$diagNote}",
                        ],
                    ];
                    $followUps = $hinglish
                        ? ['Restart kar liya, phir bhi nahi chala', 'Dusre phone par bhi nahi chal raha', 'Engineer bhej do']
                        : ['I restarted, still not working', 'Not working on any device', 'Assign an engineer'];
                } else {
                    // Initial greeting / general check
                    if ($hinglish) {
                        $replyLines[] = "Hi {$firstName}, ABSNET Care Desk mein swagat hai! Maine aapki {$d['plan_name']} line abhi live check kar li hai — account active hai"
                            . ($d['rx_power'] !== null ? ", optical signal {$d['rx_power']} dBm par healthy hai" : '')
                            . ($d['ping_ms'] > 0 ? ", aur router {$d['ping_ms']} ms par online hai." : '.');
                        $replyLines[] = 'Bataiye main aapki kis cheez mein madad karun — internet issue, slow speed, Wi-Fi ya billing?';
                    } else {
                        $replyLines[] = "Hi {$firstName}, welcome to ABSNET Care Desk! I have just checked your {$d['plan_name']} line — your account is active"
                            . ($d['rx_power'] !== null ? ", fiber signal looks healthy ({$d['rx_power']} dBm)" : '')
                            . ($d['ping_ms'] > 0 ? ", and your router is online ({$d['ping_ms']} ms)." : '.');
                        $replyLines[] = 'How can I help you today — connectivity, slow speed, Wi-Fi settings, or billing?';
                    }
                    $actions[] = ['action' => 'speed_test', 'label' => 'Run Fast.com Speed Test'];
                    if ($d['acs_device']) {
                        $actions[] = ['action' => 'reboot_router', 'label' => 'Restart Router'];
                    }
                    $actions[] = [
                        'action' => 'create_ticket',
                        'label' => 'Raise Support Ticket',
                        'payload' => [
                            'subject' => 'Subscriber Support Request',
                            'priority' => 'Medium',
                            'description' => $diagNote,
                        ],
                    ];
                    $followUps = $hinglish
                        ? ['Mera internet nahi chal raha', 'Speed slow aa rahi hai', 'Plan kab expire hoga?']
                        : ['Internet is not working', 'My speed is slow', 'Check bill & expiry'];
                }
            }
        }

        return [
            'status' => 'ok',
            'bot_name' => 'ABSNET Live Care Desk',
            'agent_name' => 'Aarav • ABSNET Care Desk',
            'agent_role' => 'Live Network Support Desk',
            'agent_status' => 'Online • Checking your line live',
            'overall_health' => $overallHealth,
            'root_cause' => $rootCause,
            'reply' => implode("\n\n", $replyLines),
            'checks' => [
                ['layer' => 'Plan & Account', 'status' => $d['acct_status'], 'detail' => $d['acct_detail']],
                ['layer' => 'Fiber & Optical', 'status' => $d['fiber_status'], 'detail' => $d['fiber_detail']],
                ['layer' => 'Router (TR-069)', 'status' => $d['router_status'], 'detail' => $d['router_detail']],
                ['layer' => 'Gateway & Traffic', 'status' => $d['session_status'], 'detail' => $d['session_detail']],
            ],
            'suggested_actions' => $actions,
            'follow_up_prompts' => $followUps,
        ];
    }

    protected function careToneMatchesHinglish(string $query, array $history): bool
    {
        $combined = $query;
        foreach ($history as $item) {
            if (($item['role'] ?? '') === 'user' && !empty($item['text'])) {
                $combined .= ' ' . $item['text'];
            }
        }
        return (bool) preg_match('/[\x{0900}-\x{097F}]|\b(nahi|nhi|chal|raha|rahi|mera|meri|karo|kya|kyun|kab|kitna|batao|theek|sab|abhi|phir|bhejo|paisa|band|chalu|kaam|dhima|madad|bhai)\b/iu', $combined);
    }

    protected function careFollowUpEscalation(string $lowerQuery, array $history): bool
    {
        $escalateCue = (bool) preg_match('/\b(still not|not working after|restarted|rebooted|already tried|checked all|checked wire|same issue|send engineer|escalate|connect.*engineer|nahi chala|abhi bhi|restart kar|check kar li|bhej do|sab ok|saara kuch)\b/i', $lowerQuery);
        if ($escalateCue) {
            return true;
        }
        $hadAssistantTurn = false;
        foreach ($history as $item) {
            if (($item['role'] ?? '') === 'agent') {
                $hadAssistantTurn = true;
                break;
            }
        }
        return $hadAssistantTurn && (bool) preg_match('/\b(tried|done|did|yes|haan|ok|nope|same)\b/i', $lowerQuery);
    }

    protected function formatVerifiedTelemetryNote(Subscriber $sub, array $d): string
    {
        $lines = [
            '--- Live Care Telemetry Snapshot ---',
            'Subscriber: ' . ($sub->username ?: "#{$sub->id}") . ' | Plan: ' . $d['plan_name'],
            'Account: ' . $d['acct_detail'],
            'Fiber/OLT: ' . $d['fiber_detail'],
            'Router: ' . $d['router_detail'],
            'Gateway: ' . $d['session_detail']
                . ($d['static_ip'] !== '' ? " | IP: {$d['static_ip']}" : '')
                . ($d['ping_ms'] > 0 ? " | Ping: {$d['ping_ms']} ms" : ''),
        ];
        return implode("\n", $lines);
    }
}
