<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;

use App\Http\Controllers\AuthController;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Token-secured Hosted Mobile Checkout for Flutter Engineer & Customer Apps
Route::get('/engineer/pay/{orderToken}', [\App\Http\Controllers\Api\EngineerApiController::class, 'checkoutPage'])->name('engineer.pay.checkout');
Route::match(['get', 'post'], '/engineer/pay/{orderToken}/callback', [\App\Http\Controllers\Api\EngineerApiController::class, 'checkoutCallback'])->name('engineer.pay.callback');
Route::get('/customer/pay/{orderToken}', [\App\Http\Controllers\Api\CustomerApiController::class, 'checkoutPage'])->name('customer.pay.checkout');
Route::match(['get', 'post'], '/customer/pay/{orderToken}/callback', [\App\Http\Controllers\Api\CustomerApiController::class, 'checkoutCallback'])->name('customer.pay.callback');
Route::get('/customer/invoice/{invoice}', [\App\Http\Controllers\Api\CustomerApiController::class, 'printableInvoice'])->name('customer.invoice.print');
Route::get('/customer/receipt/{payment}', [\App\Http\Controllers\Api\CustomerApiController::class, 'printableReceipt'])->name('customer.receipt.print');

// Public Official Mobile Apps Download Hub (Customer & Engineer APKs)
Route::view('/apps', 'mobile-apps')->name('apps.hub');

// Public Online Connection Booking & Live Tracker (Website -> Auto-distributed Area Leads)
Route::get('/book-connection', [\App\Http\Controllers\ConnectionLeadController::class, 'publicForm'])->name('leads.book');
Route::post('/book-connection', [\App\Http\Controllers\ConnectionLeadController::class, 'publicStore'])->name('leads.book.store')->middleware('throttle:30,1');
Route::post('/book-connection/send-email-otp', [\App\Http\Controllers\ConnectionLeadController::class, 'sendBookingEmailOtp'])->name('leads.book.send_otp')->middleware('throttle:15,1');
Route::post('/book-connection/verify-email-otp', [\App\Http\Controllers\ConnectionLeadController::class, 'verifyBookingEmailOtp'])->name('leads.book.verify_otp')->middleware('throttle:25,1');
Route::get('/track-booking', [\App\Http\Controllers\ConnectionLeadController::class, 'publicTrack'])->name('leads.track');
Route::match(['get', 'post'], '/track-booking/lookup/{booking_code?}', [\App\Http\Controllers\ConnectionLeadController::class, 'publicTrackApi'])->name('leads.track.lookup')->middleware('throttle:40,1');

use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\AcsDeviceController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalDashboardController;

use App\Http\Controllers\PortalBillingController;

// Customer Portal Routes
Route::prefix('portal')->group(function () {
    Route::get('/', function () {
        return redirect()->route(\Illuminate\Support\Facades\Auth::guard('subscriber')->check() ? 'portal.dashboard' : 'portal.login');
    });
    Route::get('/login', [PortalAuthController::class, 'showLoginForm'])->name('portal.login');
    Route::post('/login', [PortalAuthController::class, 'login'])->name('portal.login.submit');
    Route::post('/logout', [PortalAuthController::class, 'logout'])->name('portal.logout');

    // Forgot Password Routes
    Route::post('/forgot-password/send-otp', [PortalAuthController::class, 'sendForgotOtp'])->name('portal.forgot.send');
    Route::post('/forgot-password/verify-otp', [PortalAuthController::class, 'verifyForgotOtp'])->name('portal.forgot.verify');
    Route::post('/forgot-password/reset', [PortalAuthController::class, 'resetPassword'])->name('portal.forgot.reset');

    Route::middleware('auth:subscriber')->group(function () {
        Route::get('/dashboard', [PortalDashboardController::class, 'index'])->name('portal.dashboard');
        Route::get('/live-speed', [PortalDashboardController::class, 'liveSpeed'])->name('portal.live-speed');
        Route::get('/speed-test/download', [PortalDashboardController::class, 'speedTestDownload'])->name('portal.speedtest.download');
        Route::post('/speed-test/upload', [PortalDashboardController::class, 'speedTestUpload'])->name('portal.speedtest.upload');
        Route::get('/usage', [PortalDashboardController::class, 'usage'])->name('portal.usage');
        Route::get('/usage/graph/{type}', [PortalDashboardController::class, 'graph'])->name('portal.usage.graph');
        Route::get('/plans', [PortalDashboardController::class, 'plans'])->name('portal.plans');
        
        // Billing & Payments
        Route::get('/billing', [PortalBillingController::class, 'index'])->name('portal.billing');
        Route::post('/billing/pay', [PortalBillingController::class, 'processPayment'])->name('portal.billing.pay');
        Route::match(['get', 'post'], '/billing/callback', [PortalBillingController::class, 'callback'])->name('portal.billing.callback');
        Route::match(['get', 'post'], '/billing/razorpay-callback', [PortalBillingController::class, 'razorpayCallback'])->name('portal.billing.razorpay.callback');
        Route::match(['get', 'post'], '/billing/payu-callback', [PortalBillingController::class, 'payuCallback'])->name('portal.billing.payu.callback');
        Route::get('/billing/invoice/{id}', [PortalBillingController::class, 'viewInvoice'])->name('portal.billing.invoice.show');
        Route::get('/billing/invoice/{id}/print', [PortalBillingController::class, 'printInvoice'])->name('portal.billing.invoice.print');
        Route::get('/billing/receipt/{id}/print', [PortalBillingController::class, 'printReceipt'])->name('portal.billing.receipt.print');

        // Support Tickets
        Route::get('/support', [\App\Http\Controllers\PortalTicketController::class, 'index'])->name('portal.support');
        Route::post('/support', [\App\Http\Controllers\PortalTicketController::class, 'store'])->name('portal.support.store');
        Route::post('/support/store-ajax', [\App\Http\Controllers\PortalTicketController::class, 'storeAjax'])->name('portal.support.store.ajax');
        Route::get('/support/{id}', [\App\Http\Controllers\PortalTicketController::class, 'show'])->name('portal.support.show');
        Route::get('/support/{id}/messages', [\App\Http\Controllers\PortalTicketController::class, 'getMessages'])->name('portal.support.messages');
        Route::post('/support/{id}/reply', [\App\Http\Controllers\PortalTicketController::class, 'reply'])->name('portal.support.reply');
        Route::post('/support/{id}/reply-ajax', [\App\Http\Controllers\PortalTicketController::class, 'replyAjax'])->name('portal.support.reply.ajax');

        // WiFi Settings
        Route::get('/wifi', [\App\Http\Controllers\PortalWifiController::class, 'index'])->name('portal.wifi');
        Route::post('/wifi/update', [\App\Http\Controllers\PortalWifiController::class, 'update'])->name('portal.wifi.update');
        Route::post('/wifi/test', [\App\Http\Controllers\PortalWifiController::class, 'testConnectivity'])->name('portal.wifi.test');
    });
});


use App\Http\Controllers\OltController;
use App\Http\Controllers\OltSettingsController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\BillingAccountController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\AcsLogController;
use App\Http\Controllers\MikrotikRouterController;

// Dashboard (Available to all backend staff)
Route::middleware(['auth'])->group(function () {
    // We want to prevent subscribers/resellers from accessing backend dashboard
    Route::get('/', function() {
        $role = Auth::user()->role;
        if (in_array($role, ['subscriber', 'lco'])) {
            return redirect()->route($role === 'subscriber' ? 'user.dashboard' : $role . '.dashboard');
        }
        return app(DashboardController::class)->index();
    })->name('dashboard');

    // Subscribers & KYC
    
    // Wallet
    Route::get('/wallet', [\App\Http\Controllers\WalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet/add-funds', [\App\Http\Controllers\WalletController::class, 'addFunds'])->name('wallet.addFunds');
    Route::post('/wallet/pay', [\App\Http\Controllers\WalletController::class, 'processOnlinePayment'])->name('wallet.pay');
    Route::match(['get', 'post'], '/wallet/callback', [\App\Http\Controllers\WalletController::class, 'paymentCallback'])->name('wallet.callback');
    Route::match(['get', 'post'], '/wallet/razorpay-callback', [\App\Http\Controllers\WalletController::class, 'razorpayCallback'])->name('wallet.razorpay.callback');
    Route::match(['get', 'post'], '/wallet/payu-callback', [\App\Http\Controllers\WalletController::class, 'payuCallback'])->name('wallet.payu.callback');

    Route::middleware('permission:view_subscribers')->group(function () {
        Route::get('/subscribers', [SubscriberController::class, 'index'])->name('subscribers.index');
        Route::get('/subscribers/{id}/view', [SubscriberController::class, 'view'])->name('subscribers.view');
        Route::delete('/subscribers/{id}', [SubscriberController::class, 'destroy'])->name('subscribers.destroy');
        Route::post('/subscribers/recharge', [\App\Http\Controllers\RechargeController::class, 'store'])->name('subscribers.recharge');
        Route::get('/subscribers/{id}/data-usage', [SubscriberController::class, 'dataUsage'])->name('subscribers.data-usage');
        Route::get('/subscribers/{id}/speed-graph/{type}', [SubscriberController::class, 'speedGraph'])->name('subscribers.speed-graph');
    });
    
    Route::middleware('permission:manage_customer_kyc')->group(function () {
        Route::get('/kyc', [\App\Http\Controllers\KycController::class, 'index'])->name('kyc.index');
        Route::get('/kyc/create', [\App\Http\Controllers\KycController::class, 'create'])->name('kyc.create');
        Route::get('/kyc/import/template', [\App\Http\Controllers\KycController::class, 'importTemplate'])->name('kyc.import_template');
        Route::post('/kyc/import', [\App\Http\Controllers\KycController::class, 'import'])->name('kyc.import');
        Route::get('/kyc/export/csv', [\App\Http\Controllers\KycController::class, 'export'])->name('kyc.export');
        Route::post('/kyc', [\App\Http\Controllers\KycController::class, 'store'])->name('kyc.store');
        Route::get('/kyc/{id}', [\App\Http\Controllers\KycController::class, 'show'])->name('kyc.show');
        Route::get('/kyc/{id}/edit', [\App\Http\Controllers\KycController::class, 'edit'])->name('kyc.edit');
        Route::put('/kyc/{id}', [\App\Http\Controllers\KycController::class, 'update'])->name('kyc.update');
        Route::delete('/kyc/{id}', [\App\Http\Controllers\KycController::class, 'destroy'])->name('kyc.destroy');
        Route::get('/kyc/{id}/print-pdf', [\App\Http\Controllers\KycController::class, 'printPdf'])->name('kyc.print_pdf');
    });

    // Area-wise Online Connection Leads Manager
    Route::get('/leads', [\App\Http\Controllers\ConnectionLeadController::class, 'index'])->name('leads.index');
    Route::post('/leads', [\App\Http\Controllers\ConnectionLeadController::class, 'store'])->name('leads.store');
    Route::post('/leads/{lead}/assign', [\App\Http\Controllers\ConnectionLeadController::class, 'assign'])->name('leads.assign');
    Route::post('/leads/{lead}/status', [\App\Http\Controllers\ConnectionLeadController::class, 'updateStatus'])->name('leads.status');

    // Network & Inventory
    Route::middleware('permission:manage_routers')->group(function () {
        Route::resource('mikrotik-routers', MikrotikRouterController::class);
    });

    Route::middleware('permission:view_devices')->group(function () {
        Route::get('devices/export', [DeviceController::class, 'export'])->name('devices.export');
        Route::get('devices/sample', [DeviceController::class, 'sample'])->name('devices.sample');
        Route::post('devices/import', [DeviceController::class, 'import'])->name('devices.import');
        Route::post('devices/fetch-mac', [DeviceController::class, 'fetchMac'])->name('devices.fetch-mac');
        Route::post('devices/detect-vendor', [DeviceController::class, 'detectVendor'])->name('devices.detect-vendor');
        Route::post('devices/{device}/toggle-alerts', [DeviceController::class, 'toggleAlerts'])->name('devices.toggle-alerts');
        Route::resource('devices', DeviceController::class);
        Route::post('devices/{device}/ping', [DeviceController::class, 'ping'])->name('devices.ping');

        // SmartOLT Fleet & Global Views (placed before resource('olts') so literal paths match cleanly)
        Route::get('olts/unconfigured', [OltController::class, 'unconfigured'])->name('olts.unconfigured');
        Route::get('olts/configured', [OltController::class, 'configured'])->name('olts.configured');
        Route::get('olts/diagnostics', [OltController::class, 'diagnostics'])->name('olts.diagnostics');
        Route::get('olts/graphs', [OltController::class, 'graphs'])->name('olts.graphs');
        Route::get('olts/odbs', [OltSettingsController::class, 'odbs'])->name('olts.odbs');
        Route::get('olts/odbs/primary/{odb}', [OltSettingsController::class, 'showPrimary'])->name('olts.odbs.primary');
        Route::get('olts/installer', [OltController::class, 'installer'])->name('olts.installer');
        Route::get('olts/settings', [OltSettingsController::class, 'settings'])->name('olts.settings');

        Route::resource('olts', OltController::class);
        Route::get('olts/{olt}/ports/{port}', [OltController::class, 'showPort'])->name('olts.ports.show');
        Route::get('olts/{olt}/onus/{onu}', [OltController::class, 'showOnu'])->name('olts.onus.show');
        Route::get('olts/{olt}/live-telemetry', [OltController::class, 'liveTelemetry'])->name('olts.live-telemetry');
        Route::get('olts/{olt}/backups/{backup}/download', [OltController::class, 'downloadBackup'])->name('olts.backups.download');
    });

    Route::middleware('permission:manage_settings')->group(function () {
        Route::post('olts/settings/automation', [OltSettingsController::class, 'updateAutomation'])->name('olts.settings.automation.update');
    });

    Route::middleware('permission:manage_devices')->group(function () {
        Route::post('olts/removals/process', [OltController::class, 'processRemovals'])->name('olts.removals.process');
        Route::post('olts/removals/{onu}/cancel', [OltController::class, 'cancelRemoval'])->name('olts.removals.cancel');
        Route::post('olts/{olt}/onus/{onu}/link', [OltController::class, 'linkSubscriber'])->name('olts.onus.link');
        Route::post('olts/configured/bulk', [OltController::class, 'bulkOnuAction'])->name('olts.configured.bulk');
        Route::post('olts/settings/zones', [OltSettingsController::class, 'storeZone'])->name('olts.settings.zones.store');
        Route::post('olts/settings/zones/{zone}/update', [OltSettingsController::class, 'updateZone'])->name('olts.settings.zones.update');
        Route::delete('olts/settings/zones/{zone}', [OltSettingsController::class, 'deleteZone'])->name('olts.settings.zones.destroy');
        Route::post('olts/settings/profiles', [OltSettingsController::class, 'storeProfile'])->name('olts.settings.profiles.store');
        Route::delete('olts/settings/profiles/{profile}', [OltSettingsController::class, 'deleteProfile'])->name('olts.settings.profiles.destroy');
        Route::post('olts/settings/onu-types', [OltSettingsController::class, 'storeOnuType'])->name('olts.settings.onu-types.store');
        Route::delete('olts/settings/onu-types/{onuType}', [OltSettingsController::class, 'deleteOnuType'])->name('olts.settings.onu-types.destroy');
        Route::post('olts/settings/vlans', [OltSettingsController::class, 'storeVlan'])->name('olts.settings.vlans.store');
        Route::delete('olts/settings/vlans/{vlan}', [OltSettingsController::class, 'deleteVlan'])->name('olts.settings.vlans.destroy');
        Route::post('olts/settings/presets', [OltSettingsController::class, 'storePreset'])->name('olts.settings.presets.store');
        Route::delete('olts/settings/presets/{preset}', [OltSettingsController::class, 'deletePreset'])->name('olts.settings.presets.destroy');
        Route::post('olts/{olt}/pon-ports', [OltSettingsController::class, 'storePonPorts'])->name('olts.pon-ports.store');
        Route::post('olts/{olt}/pon-capacity', [OltSettingsController::class, 'updatePonCapacity'])->name('olts.pon-capacity.update');
        Route::delete('olts/{olt}/pon-ports/{port}', [OltSettingsController::class, 'deletePonPort'])->name('olts.pon-ports.destroy');
        Route::post('olts/odbs', [OltSettingsController::class, 'storeOdb'])->name('olts.odbs.store');
        Route::post('olts/odbs/{odb}/update', [OltSettingsController::class, 'updateOdb'])->name('olts.odbs.update');
        Route::post('olts/odbs/{odb}/ports', [OltSettingsController::class, 'saveOdbPorts'])->name('olts.odbs.ports.save');
        Route::post('olts/{olt}/layout', [OltSettingsController::class, 'saveLayout'])->name('olts.layout.save');
        Route::post('olts/{olt}/layout/generate', [OltSettingsController::class, 'generateSplitters'])->name('olts.layout.generate');
        Route::post('olts/{olt}/layout/deploy-airtel', [OltSettingsController::class, 'deployAirtelTree'])->name('olts.layout.deploy-airtel');
        Route::delete('olts/odbs/{odb}', [OltSettingsController::class, 'deleteOdb'])->name('olts.odbs.destroy');

        Route::post('olts/{olt}/sync', [OltController::class, 'sync'])->name('olts.sync');
        Route::post('olts/{olt}/authorize-onu/{id}', [OltController::class, 'authorizeOnu'])->name('olts.authorize-onu');
        Route::post('olts/{olt}/ports/{port}/update', [OltController::class, 'updatePort'])->name('olts.ports.update');
        Route::post('olts/{olt}/onus/{onu}/update', [OltController::class, 'updateOnuConfig'])->name('olts.onus.update');
        Route::post('olts/{olt}/onus/{onu}/diagnostics', [OltController::class, 'fetchOnuDiagnostics'])->name('olts.onus.diagnostics');
        Route::post('olts/{olt}/onus/{onu}/eth/{ethPort}', [OltController::class, 'toggleOnuEthPort'])->name('olts.onus.eth');
        Route::post('olts/{olt}/bulk-vlan', [OltController::class, 'bulkVlan'])->name('olts.bulk-vlan');
        Route::post('olts/{olt}/backups', [OltController::class, 'captureBackup'])->name('olts.backups.capture');
        Route::delete('olts/{olt}/backups/{backup}', [OltController::class, 'deleteBackup'])->name('olts.backups.destroy');
        Route::post('olts/{olt}/ports/{port}/reboot-ont/{id}', [OltController::class, 'rebootOnt'])->name('olts.ports.reboot-ont');
        Route::post('olts/{olt}/ports/{port}/deauthorize-ont/{id}', [OltController::class, 'deauthorizeOnt'])->name('olts.ports.deauthorize-ont');
        Route::post('olts/{olt}/ports/{port}/change-profile/{id}', [OltController::class, 'changeOntProfile'])->name('olts.ports.change-profile');
        Route::post('olts/{olt}/ports/{port}/change-vlan/{id}', [OltController::class, 'changeOntVlan'])->name('olts.ports.change-vlan');
        Route::post('olts/{olt}/ports/{port}/toggle-admin/{id}', [OltController::class, 'toggleOntAdmin'])->name('olts.ports.toggle-admin');
        Route::post('olts/{olt}/ports/{port}/factory-reset/{id}', [OltController::class, 'factoryResetOnt'])->name('olts.ports.factory-reset');
        Route::post('olts/{olt}/reboot-chassis', [OltController::class, 'rebootChassis'])->name('olts.reboot-chassis');
        Route::post('olts/{olt}/save-config', [OltController::class, 'saveConfiguration'])->name('olts.save-config');
        Route::post('olts/{olt}/execute-command', [OltController::class, 'executeCustomCommand'])->name('olts.execute-command');
        Route::post('olts/{olt}/cards/{card}/provision', [OltController::class, 'provisionCard'])->name('olts.cards.provision');
        Route::post('olts/{olt}/cards/{card}/reboot', [OltController::class, 'rebootCard'])->name('olts.cards.reboot');
        Route::post('olts/{olt}/cards/{card}/deprovision', [OltController::class, 'deprovisionCard'])->name('olts.cards.deprovision');
        Route::post('olts/{olt}/sync-onus', [OltController::class, 'syncOnus'])->name('olts.sync-onus');
        Route::post('olts/{olt}/sync-ports', [OltController::class, 'syncPorts'])->name('olts.sync-ports');
        Route::post('olts/{olt}/sync-cards', [OltController::class, 'syncCards'])->name('olts.sync-cards');
    });

    Route::middleware('permission:manage_acs_devices')->group(function () {
        Route::post('acs-devices/sync', [AcsDeviceController::class, 'syncFromAcs'])->name('acs-devices.sync');
        Route::post('acs-devices/auto-link', [AcsDeviceController::class, 'autoLinkSubscribers'])->name('acs-devices.auto-link');
        Route::post('acs-devices/bulk-action', [AcsDeviceController::class, 'bulkAction'])->name('acs-devices.bulk');
        Route::post('acs-devices/genie/refresh-all', [AcsDeviceController::class, 'refreshAllLive'])->name('acs-devices.genie.refresh-all');
        Route::delete('acs-devices/genie/faults-clear', [AcsDeviceController::class, 'clearAllGenieFaults'])->name('acs-devices.genie.faults.clear');
        Route::delete('acs-devices/genie/faults/{id}', [AcsDeviceController::class, 'deleteGenieFault'])->name('acs-devices.genie.faults.destroy');
        Route::delete('acs-devices/genie/tasks/{id}', [AcsDeviceController::class, 'deleteGenieTask'])->name('acs-devices.genie.tasks.destroy');
        Route::post('acs-devices/genie/presets', [AcsDeviceController::class, 'storePreset'])->name('acs-devices.genie.presets.store');
        Route::delete('acs-devices/genie/presets/{id}', [AcsDeviceController::class, 'destroyPreset'])->name('acs-devices.genie.presets.destroy');
        Route::post('acs-devices/genie/provisions', [AcsDeviceController::class, 'storeProvision'])->name('acs-devices.genie.provisions.store');
        Route::delete('acs-devices/genie/provisions/{id}', [AcsDeviceController::class, 'destroyProvision'])->name('acs-devices.genie.provisions.destroy');
        Route::post('acs-devices/genie/virtual-parameters', [AcsDeviceController::class, 'storeVirtualParameter'])->name('acs-devices.genie.vp.store');
        Route::delete('acs-devices/genie/virtual-parameters/{id}', [AcsDeviceController::class, 'destroyVirtualParameter'])->name('acs-devices.genie.vp.destroy');
        Route::post('acs-devices/genie/page-size', [AcsDeviceController::class, 'savePageSize'])->name('acs-devices.genie.page-size');
        Route::post('acs-devices/genie/permissions', [AcsDeviceController::class, 'storePermission'])->name('acs-devices.genie.permissions.store');
        Route::delete('acs-devices/genie/permissions/{id}', [AcsDeviceController::class, 'destroyPermission'])->name('acs-devices.genie.permissions.destroy');
        Route::resource('acs-devices', AcsDeviceController::class);
        Route::post('acs-devices/{acs_device}/reboot', [AcsDeviceController::class, 'reboot'])->name('acs-devices.reboot');
        Route::post('acs-devices/{acs_device}/reset', [AcsDeviceController::class, 'reset'])->name('acs-devices.reset');
        Route::post('acs-devices/{acs_device}/refresh', [AcsDeviceController::class, 'refresh'])->name('acs-devices.refresh');
        Route::post('acs-devices/{acs_device}/quick-wifi', [AcsDeviceController::class, 'quickWifi'])->name('acs-devices.quick-wifi');
        Route::post('acs-devices/{acs_device}/command', [AcsDeviceController::class, 'sendCommand'])->name('acs-devices.command');
        Route::resource('acs-logs', AcsLogController::class);
    });

    Route::middleware('permission:manage_firmwares')->group(function () {
        Route::resource('firmwares', \App\Http\Controllers\FirmwareController::class);
    });

    // Billing & Plans
    Route::middleware('permission:manage_plans')->group(function () {
        Route::get('plans/export', [PlanController::class, 'export'])->name('plans.export');
        Route::get('plans/sample', [PlanController::class, 'sample'])->name('plans.sample');
        Route::post('plans/import', [PlanController::class, 'import'])->name('plans.import');
        Route::resource('plans', PlanController::class);
    });

    Route::middleware('permission:view_billing')->group(function () {
        Route::resource('invoices', InvoiceController::class)->only(['index', 'show']);
        Route::get('invoices/{id}/print', [InvoiceController::class, 'print'])->name('invoices.print');
        Route::resource('billing-accounts', BillingAccountController::class)->only(['index', 'show']);
        Route::get('/audit-reports/export', [\App\Http\Controllers\AuditReportController::class, 'exportCsv'])->name('audit-reports.export');
        Route::get('/audit-reports', [\App\Http\Controllers\AuditReportController::class, 'index'])->name('audit-reports.index');
        Route::get('/financial/dashboard', [\App\Http\Controllers\FinancialDashboardController::class, 'index'])->name('financial.dashboard');
        Route::get('/financial/expenses', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/financial/expenses', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('/financial/profit-loss', [\App\Http\Controllers\ProfitLossController::class, 'index'])->name('profit-loss.index');
        Route::get('/financial/gst', [\App\Http\Controllers\FinancialReportController::class, 'gst']);
        Route::get('/financial/outstanding', [\App\Http\Controllers\FinancialReportController::class, 'outstanding']);
        Route::get('/financial/banks', [\App\Http\Controllers\FinancialReportController::class, 'banks']);
        Route::get('/financial/vendors', [\App\Http\Controllers\FinancialReportController::class, 'vendors']);
        Route::get('/financial/scheduled', [\App\Http\Controllers\FinancialReportController::class, 'scheduled']);
        Route::get('/financial/cash-flow', [\App\Http\Controllers\FinancialReportController::class, 'cashFlow']);
        Route::get('/financial/agr', [\App\Http\Controllers\FinancialReportController::class, 'agr'])->name('financial.agr');
        Route::get('/financial/arg', [\App\Http\Controllers\FinancialReportController::class, 'agr'])->name('financial.arg');
    });

    Route::middleware('permission:manage_billing')->group(function () {
        Route::resource('invoices', InvoiceController::class)->except(['index', 'show']);
        Route::post('invoices/{id}/mark-paid', [InvoiceController::class, 'markAsPaid'])->name('invoices.markPaid');
        Route::post('invoices/{id}/apply-late-fee', [InvoiceController::class, 'applyLateFee'])->name('invoices.applyLateFee');
        Route::resource('billing-accounts', BillingAccountController::class)->except(['index', 'show']);
        Route::post('/billing-accounts/import-user', [BillingAccountController::class, 'importUser'])->name('billing-accounts.import-user');
        Route::post('/billing-accounts/{id}/adjust-balance', [BillingAccountController::class, 'adjustBalance'])->name('billing-accounts.adjust-balance');
        Route::resource('chart-of-accounts', App\Http\Controllers\ChartOfAccountController::class);
        Route::resource('vouchers', App\Http\Controllers\VoucherController::class);
        Route::resource('payments', App\Http\Controllers\PaymentController::class);
    });

    // System Administration & HRMS
    Route::middleware('permission:manage_users')->group(function () {
        Route::resource('users', UserController::class)->except(['create', 'edit', 'show']);
        Route::resource('roles', RoleController::class)->except(['create', 'edit', 'show']);

        Route::prefix('hrms')->name('hrms.')->group(function () {
            Route::get('/', [\App\Http\Controllers\HrmsController::class, 'index'])->name('index');
            Route::get('/live-locations', [\App\Http\Controllers\HrmsController::class, 'liveLocations'])->name('live-locations');
            Route::get('/employees/{user}/route', [\App\Http\Controllers\HrmsController::class, 'employeeRoute'])->name('employee-route');
            Route::get('/employees/{user}/profile', [\App\Http\Controllers\HrmsController::class, 'employeeProfile'])->name('employees.show');
            Route::post('/employees', [\App\Http\Controllers\HrmsController::class, 'storeEmployee'])->name('employees.store');
            Route::post('/employees/{user}', [\App\Http\Controllers\HrmsController::class, 'updateEmployee'])->name('employees.update');
            Route::post('/attendance', [\App\Http\Controllers\HrmsController::class, 'storeAttendance'])->name('attendance.store');
            Route::post('/leaves', [\App\Http\Controllers\HrmsController::class, 'storeLeave'])->name('leaves.store');
            Route::post('/leaves/{leave}/review', [\App\Http\Controllers\HrmsController::class, 'reviewLeave'])->name('leaves.review');
            Route::post('/payroll/generate', [\App\Http\Controllers\HrmsController::class, 'generatePayroll'])->name('payroll.generate');
            Route::post('/payroll/{payroll}/pay', [\App\Http\Controllers\HrmsController::class, 'markPayrollPaid'])->name('payroll.pay');
            Route::get('/payroll/{payroll}/slip', [\App\Http\Controllers\HrmsController::class, 'payrollSlip'])->name('payroll.slip');
        });
    });

    Route::middleware('permission:support_tickets')->group(function () {
        Route::resource('tickets', TicketController::class);
        Route::post('tickets/{id}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
    });

    Route::middleware('permission:view_subscribers')->group(function () {
        Route::get('ont-recoveries', [\App\Http\Controllers\OntRecoveryController::class, 'index'])->name('ont-recoveries.index');
        Route::post('ont-recoveries', [\App\Http\Controllers\OntRecoveryController::class, 'store'])->name('ont-recoveries.store');
        Route::post('ont-recoveries/{ontRecovery}/cancel', [\App\Http\Controllers\OntRecoveryController::class, 'cancel'])->name('ont-recoveries.cancel');
    });

    // Advertisements
    Route::resource('advertisements', \App\Http\Controllers\AdvertisementController::class);
    Route::post('advertisements/{id}/toggle', [\App\Http\Controllers\AdvertisementController::class, 'toggleStatus'])->name('advertisements.toggle');

    Route::middleware('permission:manage_settings')->group(function () {
        Route::get('/audit/activity', [\App\Http\Controllers\AuditLogController::class, 'activity']);
        Route::get('/audit/logins', [\App\Http\Controllers\AuditLogController::class, 'logins']);
        Route::get('/audit/billing', [\App\Http\Controllers\AuditLogController::class, 'billing']);
        Route::get('/audit/customer', [\App\Http\Controllers\AuditLogController::class, 'customer']);
        Route::get('/audit/network', [\App\Http\Controllers\AuditLogController::class, 'network']);
        Route::get('/audit/financial', [\App\Http\Controllers\AuditLogController::class, 'financial']);
        Route::get('/audit/roles', [\App\Http\Controllers\AuditLogController::class, 'roles']);
        Route::get('/audit/system', [\App\Http\Controllers\AuditLogController::class, 'system']);
    });

    Route::middleware('permission:manage_settings')->group(function () {
        Route::get('settings/company-profile', [SettingController::class, 'companyProfile'])->name('settings.company-profile');
        Route::post('settings/company-profile', [SettingController::class, 'updateCompanyProfile'])->name('settings.company-profile.update');
        Route::get('settings/ui-themes', [SettingController::class, 'uiThemes'])->name('settings.ui-themes');
        Route::post('settings/ui-themes', [SettingController::class, 'updateUiThemes'])->name('settings.ui-themes.update');
        Route::get('settings/terms', [SettingController::class, 'termsConditions'])->name('settings.terms');
        Route::post('settings/terms', [SettingController::class, 'updateTermsConditions'])->name('settings.terms.update');
        Route::get('/settings/payment-gateways', [App\Http\Controllers\SettingController::class, 'paymentGateways'])->name('settings.payment-gateways');
        Route::post('/settings/payment-gateways', [App\Http\Controllers\SettingController::class, 'updatePaymentGateways'])->name('settings.payment-gateways.update');
        Route::get('settings/notifications', [App\Http\Controllers\NotificationSettingController::class, 'index'])->name('settings.notifications');
        Route::post('settings/notifications', [App\Http\Controllers\NotificationSettingController::class, 'store'])->name('settings.notifications.store');
        Route::post('settings/notifications/routing', [App\Http\Controllers\NotificationSettingController::class, 'storeRouting'])->name('settings.notifications.routing.store');
        Route::post('settings/notifications/forgot-options', [App\Http\Controllers\NotificationSettingController::class, 'storeForgotOptions'])->name('settings.notifications.forgot-options.store');
        Route::get('settings/notifications/test', [App\Http\Controllers\NotificationSettingController::class, 'test'])->name('settings.notifications.test');
        Route::get('settings/acs-server', [SettingController::class, 'acsServer'])->name('settings.acs-server');
        Route::post('settings/acs-server', [SettingController::class, 'updateAcsServer'])->name('settings.acs-server.update');
        Route::post('settings/acs-server/test', [SettingController::class, 'testAcsServer'])->name('settings.acs-server.test');
        Route::get('settings/cron-jobs', [SettingController::class, 'cronJobs'])->name('settings.cron-jobs');
        Route::post('settings/cron-jobs', [SettingController::class, 'updateCronJobs'])->name('settings.cron-jobs.update');
        Route::post('settings/cron-jobs/run', [SettingController::class, 'runCronJob'])->name('settings.cron-jobs.run');
        Route::get('settings/configurations', [App\Http\Controllers\RouterBackupController::class, 'index'])->name('settings.configurations');
        Route::post('settings/configurations/backup', [App\Http\Controllers\RouterBackupController::class, 'store'])->name('settings.configurations.backup');
        Route::get('settings/configurations/preview/{id}', [App\Http\Controllers\RouterBackupController::class, 'preview'])->name('settings.configurations.preview');
        Route::get('settings/configurations/download/{id}', [App\Http\Controllers\RouterBackupController::class, 'download'])->name('settings.configurations.download');
        Route::delete('settings/configurations/{id}', [App\Http\Controllers\RouterBackupController::class, 'destroy'])->name('settings.configurations.destroy');
        Route::resource('settings', SettingController::class);
    });
});

Route::middleware(['auth', 'role:subscriber'])->group(function () {
    Route::get('/user-dashboard', function() { return "Subscriber Dashboard"; })->name('user.dashboard');
});

Route::middleware(['auth', 'permission:manage_resellers'])->group(function () {
    Route::resource('resellers', \App\Http\Controllers\ResellerController::class);
});

Route::middleware(['auth', 'permission:manage_lcos'])->group(function () {
    Route::resource('lcos', \App\Http\Controllers\LcoController::class);
});

Route::middleware(['auth', 'role:lco'])->group(function () {
    Route::get('/lco', [\App\Http\Controllers\DashboardController::class, 'index'])->name('lco.dashboard');
});
