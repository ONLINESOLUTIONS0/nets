<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    Illuminate\Support\Facades\DB::statement("ALTER TABLE settings ADD COLUMN value TEXT NULL AFTER `key`");
    echo "Column added.\n";
} catch (\Exception $e) {
    echo "Column already exists or error: " . $e->getMessage() . "\n";
}
