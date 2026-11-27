<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MikrotikRouter extends Model
{
    protected $fillable = [
        'name', 'ip_address', 'port', 'username', 'password', 'is_active'
    ];

    public function subscribers()
    {
        return $this->hasMany(Subscriber::class, 'mikrotik_id');
    }

    protected static array $offlineRouterIds = [];

    public static function getActiveOnlineRouter(?int $preferredId = null): ?self
    {
        if ($preferredId && !in_array($preferredId, self::$offlineRouterIds)) {
            $router = self::find($preferredId);
            if ($router && $router->is_active) {
                try {
                    $service = new \App\Services\MikrotikService($router);
                    if ($service->isConnected()) {
                        return $router;
                    }
                } catch (\Throwable $t) {}
            }
            self::$offlineRouterIds[] = $preferredId;
        }

        $activeRouters = self::where('is_active', true)->get();
        foreach ($activeRouters as $r) {
            if (in_array($r->id, self::$offlineRouterIds)) {
                continue;
            }
            try {
                $service = new \App\Services\MikrotikService($r);
                if ($service->isConnected()) {
                    return $r;
                }
            } catch (\Throwable $t) {}
            self::$offlineRouterIds[] = $r->id;
        }

        return null;
    }
}
