<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DeviceApiController;
use App\Http\Controllers\Api\InstallerApiController;
use App\Http\Controllers\Api\SubscriberApiController;
use App\Http\Controllers\Api\PlanApiController;
use App\Http\Controllers\Api\MikrotikRouterApiController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Web Cron Endpoint for Shared Hosting
Route::get('cron', function (Request $request) {
    $storedToken = \App\Models\Setting::where('group', 'cron_jobs')->where('key', 'web_cron_token')->value('value');
    if (empty($storedToken) || !hash_equals((string) $storedToken, (string) $request->query('token', ''))) {
        return response()->json(['status' => 'error', 'message' => 'Unauthorized or invalid cron token.'], 401);
    }
    
    \Illuminate\Support\Facades\Artisan::call('schedule:run');
    $output = \Illuminate\Support\Facades\Artisan::output();
    return response()->json([
        'status' => 'success', 
        'message' => 'Scheduled tasks executed successfully',
        'output' => trim($output)
    ]);
});

// CWMP TR-069 Endpoint (Built-in ACS). No session/cookie-encryption middleware (CPEs keep their own CWMPSID cookie,
// and the database session driver would otherwise create a row per Inform) and no per-IP throttle (many ONTs share NAT IPs).
Route::any('/cwmp', [\App\Http\Controllers\CwmpController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Session\Middleware\StartSession::class, \Illuminate\Cookie\Middleware\EncryptCookies::class]);

Route::middleware('auth:web')->group(function () {
    
    // Plans API
    Route::middleware('permission:manage_plans')->group(function () {
        Route::apiResource('plans', PlanApiController::class)->names('api.plans');
    });

    // Mikrotik Routers API
    Route::middleware('permission:manage_routers')->group(function () {
        Route::get('mikrotik-routers/status', [MikrotikRouterApiController::class, 'status']);
        Route::get('mikrotik-routers/backups', [MikrotikRouterApiController::class, 'backups']);
        Route::post('mikrotik-routers/{id}/test', [MikrotikRouterApiController::class, 'test']);
        Route::apiResource('mikrotik-routers', MikrotikRouterApiController::class)->names('api.mikrotik-routers');
    });

    // Devices & Analytics API
    Route::middleware('permission:view_devices')->group(function () {
        Route::get('/analytics', [DeviceApiController::class, 'analytics']);
        Route::get('/status', [DeviceApiController::class, 'status']);
        Route::get('/devices', [DeviceApiController::class, 'index']);
    });

    // Subscribers API
    Route::middleware('permission:view_subscribers')->group(function () {
        Route::get('/subscribers/import/template', [SubscriberApiController::class, 'importTemplate']);
        Route::get('/subscribers/export', [SubscriberApiController::class, 'export']);
        Route::get('/subscribers/traffic/bulk', [SubscriberApiController::class, 'trafficBulk']);
        Route::get('/subscribers', [SubscriberApiController::class, 'index']);
        Route::get('/subscribers/{id}', [SubscriberApiController::class, 'show']);
        Route::get('/subscribers/{id}/payments', [SubscriberApiController::class, 'payments']);
        Route::get('/subscribers/{id}/traffic', [SubscriberApiController::class, 'traffic']);
    });

    Route::middleware('permission:manage_subscribers')->group(function () {
        Route::post('/subscribers/import', [SubscriberApiController::class, 'import']);
        Route::post('/subscribers/sync-all', [SubscriberApiController::class, 'syncAll']);
        Route::delete('/subscribers/bulk', [SubscriberApiController::class, 'bulkDestroy']);
        Route::post('/subscribers', [SubscriberApiController::class, 'store']);
        Route::post('/subscribers/{id}', [SubscriberApiController::class, 'update']);
        Route::delete('/subscribers/{id}', [SubscriberApiController::class, 'destroy']);
        Route::post('/subscribers/{id}/status', [SubscriberApiController::class, 'status']);
        Route::post('/subscribers/{id}/payments', [SubscriberApiController::class, 'addPayment']);
        Route::delete('/subscribers/{id}/payments/{pid}', [SubscriberApiController::class, 'deletePayment']);
        Route::post('/subscribers/{id}/renew', [SubscriberApiController::class, 'renew']);
        Route::delete('/subscribers/{id}/future-plans/{planId}', [SubscriberApiController::class, 'deleteFuturePlan']);
        Route::post('/subscribers/{id}/sync', [SubscriberApiController::class, 'syncOne']);
        Route::post('/subscribers/{id}/activate', [SubscriberApiController::class, 'activate']);
        Route::post('/subscribers/{id}/release-mac', [SubscriberApiController::class, 'releaseMac']);
    });

    // Tools API
    Route::get('/tools/discover-mac', [SubscriberApiController::class, 'discoverMac']);
    Route::get('/tools/ip-pools', [\App\Http\Controllers\Api\MikrotikRouterApiController::class, 'ipPools']);
    Route::get('/tools/ip-pools/available', [\App\Http\Controllers\Api\MikrotikRouterApiController::class, 'availableIps']);
    Route::get('/tools/interfaces', [\App\Http\Controllers\Api\MikrotikRouterApiController::class, 'interfaces']);
});

// Mobile Field Installer API (works with logged-in web session OR Bearer token from POST /api/installer/login)
Route::post('/installer/login', [InstallerApiController::class, 'login'])->middleware('throttle:20,1');
Route::get('/installer/tree', [InstallerApiController::class, 'tree']);
Route::get('/installer/lookups', [InstallerApiController::class, 'lookups']);
Route::get('/installer/fats/{odb}/ports', [InstallerApiController::class, 'fatPorts']);
Route::post('/installer/install', [InstallerApiController::class, 'install']);

// Public Website Connection Booking API (auto-routed by Service Area to Field App)
Route::get('/public/booking-options', [\App\Http\Controllers\ConnectionLeadController::class, 'publicOptions']);
Route::post('/public/book-connection', [\App\Http\Controllers\ConnectionLeadController::class, 'publicApiBook'])->middleware('throttle:30,1');
Route::match(['get', 'post'], '/public/track-booking/{booking_code?}', [\App\Http\Controllers\ConnectionLeadController::class, 'publicTrackApi'])->middleware('throttle:40,1');

// Mobile Field Engineer & Worker App API (Flutter App — Airtel Work / HomeApp style)
Route::prefix('engineer')->group(function () {
    Route::get('/app-theme', [\App\Http\Controllers\Api\EngineerApiController::class, 'appTheme'])
        ->withoutMiddleware([\Illuminate\Cookie\Middleware\EncryptCookies::class, \Illuminate\Session\Middleware\StartSession::class]);
    Route::post('/login', [\App\Http\Controllers\Api\EngineerApiController::class, 'login'])->middleware('throttle:20,1');
    Route::post('/forgot/username', [\App\Http\Controllers\Api\EngineerApiController::class, 'forgotUsername'])->middleware('throttle:15,1');
    Route::post('/forgot/send-otp', [\App\Http\Controllers\Api\EngineerApiController::class, 'forgotSendOtp'])->middleware('throttle:15,1');
    Route::post('/forgot/reset', [\App\Http\Controllers\Api\EngineerApiController::class, 'forgotResetPassword'])->middleware('throttle:15,1');
    Route::post('/logout', [\App\Http\Controllers\Api\EngineerApiController::class, 'logout']);
    Route::get('/me', [\App\Http\Controllers\Api\EngineerApiController::class, 'me']);
    Route::post('/profile', [\App\Http\Controllers\Api\EngineerApiController::class, 'updateProfile']);
    Route::get('/dashboard', [\App\Http\Controllers\Api\EngineerApiController::class, 'dashboard']);
    Route::get('/alerts', [\App\Http\Controllers\Api\EngineerApiController::class, 'alerts']);

    Route::get('/leads', [\App\Http\Controllers\Api\EngineerApiController::class, 'leads']);
    Route::post('/leads/{lead}/status', [\App\Http\Controllers\Api\EngineerApiController::class, 'updateLeadStatus']);

    Route::get('/installations', [\App\Http\Controllers\Api\EngineerApiController::class, 'installations']);
    Route::get('/install/context', [\App\Http\Controllers\Api\EngineerApiController::class, 'installContext']);
    Route::get('/fats/{odb}/ports', [\App\Http\Controllers\Api\EngineerApiController::class, 'fatPorts']);
    Route::post('/fats/{odb}/location', [\App\Http\Controllers\Api\EngineerApiController::class, 'updateFatLocation']);
    Route::post('/onus/{onu}/link-subscriber', [\App\Http\Controllers\Api\EngineerApiController::class, 'linkOnuSubscriber']);
    Route::get('/olts/{olt}/unprovisioned-onts', [\App\Http\Controllers\Api\EngineerApiController::class, 'unprovisionedOnts']);
    Route::post('/olts/{olt}/check-unprovisioned-ont', [\App\Http\Controllers\Api\EngineerApiController::class, 'checkUnprovisionedOnt']);
    Route::post('/install/activate', [\App\Http\Controllers\Api\EngineerApiController::class, 'activateInstall']);

    Route::get('/customers', [\App\Http\Controllers\Api\EngineerApiController::class, 'customers']);
    Route::get('/customers/{subscriber}', [\App\Http\Controllers\Api\EngineerApiController::class, 'customerDetail']);
    Route::post('/customers/{subscriber}/location', [\App\Http\Controllers\Api\EngineerApiController::class, 'updateCustomerLocation']);
    Route::post('/customers/kyc', [\App\Http\Controllers\Api\EngineerApiController::class, 'submitKyc']);

    Route::post('/customers/{subscriber}/payment-order', [\App\Http\Controllers\Api\EngineerApiController::class, 'createPaymentOrder']);
    Route::post('/customers/{subscriber}/payment-verify', [\App\Http\Controllers\Api\EngineerApiController::class, 'verifyPayment']);
    Route::get('/payment-orders/{orderToken}/status', [\App\Http\Controllers\Api\EngineerApiController::class, 'paymentOrderStatus']);
    Route::get('/payments', [\App\Http\Controllers\Api\EngineerApiController::class, 'paymentsHistory']);

    Route::get('/tickets', [\App\Http\Controllers\Api\EngineerApiController::class, 'tickets']);
    Route::post('/tickets', [\App\Http\Controllers\Api\EngineerApiController::class, 'createTicket']);
    Route::post('/tickets/{ticket}/update-status', [\App\Http\Controllers\Api\EngineerApiController::class, 'updateTicketStatus']);

    Route::get('/recoveries', [\App\Http\Controllers\Api\EngineerApiController::class, 'recoveries']);
    Route::post('/recoveries/{recovery}/status', [\App\Http\Controllers\Api\EngineerApiController::class, 'updateRecoveryStatus']);

    Route::get('/subscribers/{subscriber}/diagnostics', [\App\Http\Controllers\Api\EngineerApiController::class, 'subscriberDiagnostics']);
    Route::post('/subscribers/{subscriber}/wifi', [\App\Http\Controllers\Api\EngineerApiController::class, 'updateWifi']);

    // Mobile HRMS: Attendance Punch In/Out (<=4m GPS), Live Route Pings & Leave Applications
    Route::get('/hr/status', [\App\Http\Controllers\Api\EngineerApiController::class, 'hrStatus']);
    Route::post('/hr/check-in', [\App\Http\Controllers\Api\EngineerApiController::class, 'hrCheckIn']);
    Route::post('/hr/check-out', [\App\Http\Controllers\Api\EngineerApiController::class, 'hrCheckOut']);
    Route::post('/hr/location', [\App\Http\Controllers\Api\EngineerApiController::class, 'hrPingLocation']);
    Route::post('/hr/leaves', [\App\Http\Controllers\Api\EngineerApiController::class, 'hrSubmitLeave']);
});

// Mobile Customer Self-Care App API (Flutter App — Airtel Thanks / JioHome style)
Route::prefix('customer')->group(function () {
    Route::get('/app-theme', [\App\Http\Controllers\Api\CustomerApiController::class, 'appTheme'])
        ->withoutMiddleware([\Illuminate\Cookie\Middleware\EncryptCookies::class, \Illuminate\Session\Middleware\StartSession::class]);
    Route::post('/login', [\App\Http\Controllers\Api\CustomerApiController::class, 'login'])->middleware('throttle:20,1');
    Route::post('/forgot/send-otp', [\App\Http\Controllers\Api\CustomerApiController::class, 'forgotSendOtp'])->middleware('throttle:15,1');
    Route::post('/forgot/reset', [\App\Http\Controllers\Api\CustomerApiController::class, 'forgotResetPassword'])->middleware('throttle:15,1');
    Route::post('/logout', [\App\Http\Controllers\Api\CustomerApiController::class, 'logout']);
    Route::get('/me', [\App\Http\Controllers\Api\CustomerApiController::class, 'me']);
    Route::post('/profile', [\App\Http\Controllers\Api\CustomerApiController::class, 'updateProfile']);

    Route::get('/dashboard', [\App\Http\Controllers\Api\CustomerApiController::class, 'dashboard']);
    Route::get('/usage', [\App\Http\Controllers\Api\CustomerApiController::class, 'usage']);
    Route::get('/speed/live', [\App\Http\Controllers\Api\CustomerApiController::class, 'liveSpeed'])
        ->withoutMiddleware([\Illuminate\Cookie\Middleware\EncryptCookies::class, \Illuminate\Session\Middleware\StartSession::class]);
    Route::get('/speed/ping', [\App\Http\Controllers\Api\CustomerApiController::class, 'speedPing'])
        ->withoutMiddleware([\Illuminate\Cookie\Middleware\EncryptCookies::class, \Illuminate\Session\Middleware\StartSession::class]);
    Route::get('/speed/fast-config', [\App\Http\Controllers\Api\CustomerApiController::class, 'speedTestFastConfig'])
        ->withoutMiddleware([\Illuminate\Cookie\Middleware\EncryptCookies::class, \Illuminate\Session\Middleware\StartSession::class]);
    Route::get('/speed/download', [\App\Http\Controllers\Api\CustomerApiController::class, 'speedTestDownload'])
        ->withoutMiddleware([\Illuminate\Cookie\Middleware\EncryptCookies::class, \Illuminate\Session\Middleware\StartSession::class]);
    Route::post('/speed/upload', [\App\Http\Controllers\Api\CustomerApiController::class, 'speedTestUpload'])
        ->withoutMiddleware([\Illuminate\Cookie\Middleware\EncryptCookies::class, \Illuminate\Session\Middleware\StartSession::class]);

    Route::get('/plans', [\App\Http\Controllers\Api\CustomerApiController::class, 'plans']);
    Route::post('/plans/request-change', [\App\Http\Controllers\Api\CustomerApiController::class, 'requestPlanChange']);

    Route::get('/billing', [\App\Http\Controllers\Api\CustomerApiController::class, 'billing']);
    Route::post('/billing/order', [\App\Http\Controllers\Api\CustomerApiController::class, 'createPaymentOrder']);
    Route::get('/billing/orders/{orderToken}/status', [\App\Http\Controllers\Api\CustomerApiController::class, 'paymentOrderStatus']);
    Route::get('/billing/invoices/{invoice}', [\App\Http\Controllers\Api\CustomerApiController::class, 'invoiceDetail']);
    Route::get('/billing/receipts/{payment}', [\App\Http\Controllers\Api\CustomerApiController::class, 'receiptDetail']);

    Route::get('/wifi', [\App\Http\Controllers\Api\CustomerApiController::class, 'wifi']);
    Route::post('/wifi/update', [\App\Http\Controllers\Api\CustomerApiController::class, 'wifiUpdate']);
    Route::post('/wifi/block-host', [\App\Http\Controllers\Api\CustomerApiController::class, 'wifiBlockHost']);
    Route::post('/wifi/reboot', [\App\Http\Controllers\Api\CustomerApiController::class, 'wifiReboot']);
    Route::post('/wifi/test', [\App\Http\Controllers\Api\CustomerApiController::class, 'wifiTest']);

    Route::get('/tickets', [\App\Http\Controllers\Api\CustomerApiController::class, 'tickets']);
    Route::post('/tickets', [\App\Http\Controllers\Api\CustomerApiController::class, 'createTicket']);
    Route::post('/support/assistant', [\App\Http\Controllers\Api\CustomerApiController::class, 'supportAssistant']);
    Route::get('/tickets/{ticket}/messages', [\App\Http\Controllers\Api\CustomerApiController::class, 'ticketMessages']);
    Route::post('/tickets/{ticket}/reply', [\App\Http\Controllers\Api\CustomerApiController::class, 'replyTicket']);
    Route::post('/tickets/{ticket}/reopen', [\App\Http\Controllers\Api\CustomerApiController::class, 'reopenTicket']);
});

// Signed Server-to-Server Payment Gateway Webhooks
Route::post('/webhooks/razorpay', [\App\Http\Controllers\Api\PaymentWebhookController::class, 'handleRazorpay']);
Route::post('/webhooks/cashfree', [\App\Http\Controllers\Api\PaymentWebhookController::class, 'handleCashfree']);

// Instant MikroTik Netwatch / PPP session connect-disconnect webhook
Route::match(['get', 'post'], '/mikrotik/session-hook', [\App\Http\Controllers\Api\MikrotikWebhookController::class, 'sessionHook'])
    ->withoutMiddleware([\Illuminate\Cookie\Middleware\EncryptCookies::class, \Illuminate\Session\Middleware\StartSession::class]);
