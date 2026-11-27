<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Subscriber;

echo "=== SUBSCRIBERS IP AND CONNECTION BREAKDOWN ===\n";
$withIp = Subscriber::whereNotNull('static_ip')->where('static_ip', '!=', '')->count();
$withoutIp = Subscriber::whereNull('static_ip')->orWhere('static_ip', '')->count();

echo "Subscribers WITH static_ip: {$withIp}\n";
echo "Subscribers WITHOUT static_ip: {$withoutIp}\n";

$sample = Subscriber::take(10)->get(['id', 'full_name', 'username', 'pppoe_username', 'static_ip', 'public_ip', 'mac_address', 'connection_type']);
echo "\nSample subscriber data:\n";
foreach ($sample as $s) {
    echo "ID: {$s->id} | Name: {$s->full_name} | StaticIP: '{$s->static_ip}' | PublicIP: '{$s->public_ip}' | MAC: '{$s->mac_address}' | ConnType: '{$s->connection_type}'\n";
}
