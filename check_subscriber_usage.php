<?php
require __DIR__ . '/vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Subscriber;
use App\Models\SubscriberDataUsage;
use Illuminate\Support\Facades\DB;

echo "=== CHECK SUBSCRIBER USAGE DATA IN DB ===\n";

$subscribers = Subscriber::where('status', 'Active')->take(10)->get();

echo "Total Subscribers Checked: " . count($subscribers) . "\n\n";

foreach ($subscribers as $s) {
    $usages = SubscriberDataUsage::where('subscriber_id', $s->id)->get();
    echo "Sub ID: {$s->id} | Name: {$s->full_name} | User: {$s->username} | Queue: {$s->mikrotik_queue} | StaticIP: {$s->static_ip}\n";
    echo "  - Usages Count: " . count($usages) . "\n";
    if (count($usages) > 0) {
        foreach ($usages->take(3) as $u) {
            echo "    -> Date: {$u->date} | DL: {$u->download_bytes} | UL: {$u->upload_bytes} | Total: {$u->total_bytes}\n";
        }
    }
}

echo "\n--- Total Usage Records in DB: " . SubscriberDataUsage::count() . " ---\n";
