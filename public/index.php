<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?') === '/api/customer/speed/ping') {
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, no-store, must-revalidate, no-transform');
    header('X-Accel-Buffering: no');
    echo '{"status":"ok","ts":' . sprintf('%.6F', microtime(true)) . '}';
    exit;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
