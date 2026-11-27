<?php
require __DIR__ . '/vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== SETTINGS TABLE CONTENTS ===\n";
$settings = DB::table('settings')->get();
foreach ($settings as $s) {
    echo "Key: {$s->key} = {$s->value}\n";
}
