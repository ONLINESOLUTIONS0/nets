<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Models\User;
use App\Models\MikrotikRouter;
use App\Models\SubscriberKyc;
use App\Models\Subscriber;

echo "Checking mikrotik_routers table...\n";
if (!Schema::hasColumn('mikrotik_routers', 'user_id')) {
    Schema::table('mikrotik_routers', function (Blueprint $table) {
        $table->unsignedBigInteger('user_id')->nullable();
    });
    echo "Added user_id to mikrotik_routers.\n";
} else {
    echo "user_id already exists on mikrotik_routers.\n";
}

echo "Checking subscriber_kycs table...\n";
if (!Schema::hasColumn('subscriber_kycs', 'user_id')) {
    Schema::table('subscriber_kycs', function (Blueprint $table) {
        $table->unsignedBigInteger('user_id')->nullable();
    });
    echo "Added user_id to subscriber_kycs.\n";
} else {
    echo "user_id already exists on subscriber_kycs.\n";
}

// Find first admin user
$admin = User::where('is_admin', 1)->orWhere('role', 'admin')->first();
if ($admin) {
    echo "Found admin: " . $admin->username . " (ID: " . $admin->id . ")\n";
    
    // Update missing user_ids
    $routers = MikrotikRouter::whereNull('user_id')->update(['user_id' => $admin->id]);
    echo "Updated $routers routers to admin.\n";
    
    $kycs = SubscriberKyc::whereNull('user_id')->update(['user_id' => $admin->id]);
    echo "Updated $kycs KYCs to admin.\n";
    
    $subs = Subscriber::whereNull('user_id')->update(['user_id' => $admin->id]);
    echo "Updated $subs Subscribers to admin.\n";
} else {
    echo "WARNING: No admin user found!\n";
}

echo "Done.\n";
