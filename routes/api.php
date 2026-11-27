<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DeviceApiController;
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

// CWMP TR-069 Endpoint
Route::any('/cwmp', [\App\Http\Controllers\CwmpController::class, 'handle'])->middleware('throttle:60,1');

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
