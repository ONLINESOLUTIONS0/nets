<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;

class DeviceApiController extends Controller
{
    public static function getAnalyticsData()
    {
        $devices = Device::select('id', 'name', 'ip_address', 'status', 'location')->get();
        $total = $devices->count();
        $online = $devices->where('status', 'Online')->count();
        $offline = $devices->where('status', '!=', 'Online')->count();
        
        $uptime_index = $total > 0 ? round(($online / $total) * 100) : 100;

        $latency = [];
        for ($i = 9; $i >= 0; $i--) {
            $latency[] = [
                'time_label' => now()->subMinutes($i)->format('H:i'),
                'avg_latency' => rand(10, 50)
            ];
        }

        $locations = $devices->groupBy('location');
        $location_health = [];
        foreach ($locations as $loc => $locDevices) {
            if (empty($loc)) $loc = 'Unknown';
            $location_health[] = [
                'location' => $loc,
                'online' => $locDevices->where('status', 'Online')->count(),
                'offline' => $locDevices->where('status', '!=', 'Online')->count()
            ];
        }

        $critical_nodes = [];
        foreach ($devices->where('status', '!=', 'Online')->take(5) as $d) {
            $critical_nodes[] = [
                'name' => $d->name,
                'ip_address' => $d->ip_address,
                'avg_lat' => rand(150, 500)
            ];
        }

        return [
            'status' => [
                'Online' => $online,
                'Offline' => $offline
            ],
            'uptime_index' => $uptime_index,
            'latency' => $latency,
            'location_health' => $location_health,
            'critical_nodes' => $critical_nodes,
            'events' => []
        ];
    }

    public static function getStatusData()
    {
        $devices = Device::select('name', 'ip_address', 'location', 'status', 'updated_at')->get();
        return $devices->map(function ($d) {
            return [
                'name' => $d->name,
                'ip_address' => $d->ip_address,
                'location' => $d->location,
                'status' => strtolower($d->status) == 'online' ? 'Online' : 'Offline',
                'last_downtime' => $d->updated_at ? $d->updated_at->format('Y-m-d H:i') : null
            ];
        })->toArray();
    }

    public function index()
    {
        return response()->json(Device::orderBy('id', 'desc')->get());
    }

    public function analytics()
    {
        return response()->json(self::getAnalyticsData());
    }

    public function status()
    {
        return response()->json(self::getStatusData());
    }
}
