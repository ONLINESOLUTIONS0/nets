<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\MikrotikRouter;
use App\Models\Subscriber;
use App\Services\MikrotikService;
use RouterOS\Client;
use RouterOS\Query;

$r2 = MikrotikRouter::find(2);
$service = new MikrotikService($r2);

echo "=== FULL AUDIT VERIFICATION FOR ALL SUBSCRIBERS ===\n";
set_time_limit(300);

$subs = Subscriber::all();
$synced = 0;
foreach ($subs as $s) {
    if ($service->syncSubscriberToRouter($s)) {
        $synced++;
    }
}
echo "Synced {$synced} / " . count($subs) . " subscribers to Router 2.\n\n";

$c2 = new Client([
    'host' => $r2->ip_address,
    'user' => $r2->username,
    'pass' => $r2->password,
    'port' => (int)$r2->port,
    'timeout' => 5
]);

$sec2 = $c2->query(new Query('/ppp/secret/print'))->read();
echo "Total PPP Secrets on Router 2: " . count($sec2) . "\n";
echo "Sample PPP Secrets with profiles & rate-limits:\n";
foreach (array_slice($sec2, 0, 8) as $sc) {
    $rl = $sc['rate-limit'] ?? 'dynamic';
    echo " -> Secret: {$sc['name']} | Service: {$sc['service']} | Profile: {$sc['profile']} | RateLimit: {$rl} | Pass: {$sc['password']}\n";
}
