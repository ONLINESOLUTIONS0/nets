<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MikrotikRouter;

class MikrotikRouterApiController extends Controller
{
    protected function getRouterQuery()
    {
        return MikrotikRouter::query();
    }

    public function index()
    {
        $routers = $this->getRouterQuery()->orderBy('id', 'desc')->get();
        return response()->json(['success' => true, 'routers' => $routers]);
    }

    public function store(Request $request)
    {
        try {
            $data = $request->all();
            if (!isset($data['user_id'])) {
                $user = auth()->user();
                if ($user) {
                    $data['user_id'] = $user->id;
                }
            }
            $router = MikrotikRouter::create($data);
            return response()->json(['success' => true, 'message' => 'Router added successfully', 'router' => $router]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function show(string $id)
    {
        $router = $this->getRouterQuery()->find($id);
        if (!$router) {
            return response()->json(['success' => false, 'error' => 'Router not found'], 404);
        }
        return response()->json(['success' => true, 'router' => $router]);
    }

    public function update(Request $request, string $id)
    {
        try {
            $router = $this->getRouterQuery()->find($id);
            if (!$router) {
                return response()->json(['success' => false, 'error' => 'Router not found'], 404);
            }
            $router->update($request->all());
            return response()->json(['success' => true, 'message' => 'Router updated successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function destroy(string $id)
    {
        try {
            $router = $this->getRouterQuery()->find($id);
            if (!$router) {
                return response()->json(['success' => false, 'error' => 'Router not found'], 404);
            }
            $router->delete();
            return response()->json(['success' => true, 'message' => 'Router deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function test(string $id)
    {
        $router = $this->getRouterQuery()->find($id);
        if (!$router) {
            return response()->json(['success' => false, 'message' => 'Router not found'], 404);
        }

        $api = new \App\Services\RouterosAPI();
        $api->port = (int) ($router->port ?: 8728);
        $api->ssl = ($api->port == 8729);
        $api->certless = true;
        $api->timeout = 3;
        $api->attempts = 1;
        
        if ($api->connect($router->ip_address, $router->username, $router->password)) {
            $api->disconnect();
            return response()->json(['success' => true, 'message' => 'Connection successful!']);
        }

        return response()->json(['success' => false, 'message' => 'Connection failed or timed out.']);
    }

    public function ipPools(Request $request)
    {
        $routerId = $request->query('router_id');
        $router = ($routerId && $routerId !== 'null' && $routerId !== 'undefined') ? $this->getRouterQuery()->find($routerId) : $this->getRouterQuery()->where('is_active', 1)->first();

        if (!$router || !$router->is_active) {
            return response()->json(['pools' => []]);
        }

        try {
            $api = new \App\Services\RouterosAPI();
            $api->port = $router->port;
            $api->ssl = ($router->port == 8729);
            $api->certless = true;
            $api->timeout = 5;
            $api->attempts = 1;

            if ($api->connect($router->ip_address, $router->username, $router->password)) {
                $pools = $api->comm('/ip/pool/print');
                $api->disconnect();
                $formattedPools = [];
                if (is_array($pools)) {
                    foreach ($pools as $pool) {
                        if (isset($pool['name'])) {
                            $formattedPools[] = ['name' => $pool['name'], 'ranges' => $pool['ranges'] ?? ''];
                        }
                    }
                }
                return response()->json(['pools' => $formattedPools]);
            }
        } catch (\Exception $e) {}

        return response()->json(['pools' => []]);
    }

    public function availableIps(Request $request)
    {
        $routerId = $request->query('router_id');
        $poolName = $request->query('pool_name');
        $currentIp = $request->query('current_ip');
        $router = ($routerId && $routerId !== 'null' && $routerId !== 'undefined') ? $this->getRouterQuery()->find($routerId) : $this->getRouterQuery()->where('is_active', 1)->first();

        if (!$router || !$router->is_active || !$poolName) {
            return response()->json(['success' => false, 'ips' => []]);
        }

        try {
            $api = new \App\Services\RouterosAPI();
            $api->port = $router->port;
            $api->ssl = ($router->port == 8729);
            $api->certless = true;
            $api->timeout = 5;
            $api->attempts = 1;

            if ($api->connect($router->ip_address, $router->username, $router->password)) {
                $pools = $api->comm('/ip/pool/print');
                $targetRange = '';
                if (is_array($pools)) {
                    foreach ($pools as $pool) {
                        if (isset($pool['name']) && $pool['name'] === $poolName) {
                            $targetRange = $pool['ranges'] ?? '';
                            break;
                        }
                    }
                }

                if (!$targetRange) {
                    $api->disconnect();
                    return response()->json(['success' => false, 'message' => 'Pool not found']);
                }

                $usedData = $api->comm('/ip/pool/used/print');
                $usedIps = [];
                if (is_array($usedData)) {
                    foreach ($usedData as $u) {
                        if (isset($u['address'])) $usedIps[] = trim($u['address']);
                    }
                }
                $api->disconnect();

                // Merge assigned IPs from DB so used subscriber IPs are excluded
                $dbUsedStatic = \App\Models\Subscriber::whereNotNull('static_ip')
                    ->where('static_ip', '!=', '')
                    ->pluck('static_ip')
                    ->toArray();

                $dbUsedPublic = \App\Models\Subscriber::whereNotNull('public_ip')
                    ->where('public_ip', '!=', '')
                    ->pluck('public_ip')
                    ->toArray();

                $allUsedIps = array_unique(array_merge($usedIps, $dbUsedStatic, $dbUsedPublic));

                if (!empty($currentIp)) {
                    $allUsedIps = array_diff($allUsedIps, [$currentIp]);
                }

                $allIps = [];
                $ranges = explode(',', $targetRange);
                foreach ($ranges as $r) {
                    $r = trim($r);
                    if (strpos($r, '-') !== false) {
                        list($start, $end) = explode('-', $r);
                        $startLong = ip2long(trim($start));
                        $endLong = ip2long(trim($end));
                        if ($startLong && $endLong) {
                            for ($i = $startLong; $i <= $endLong; $i++) {
                                $allIps[] = long2ip($i);
                                if (count($allIps) > 1000) break;
                            }
                        }
                    } else {
                        if (ip2long($r)) $allIps[] = $r;
                    }
                }

                $available = array_values(array_diff($allIps, $allUsedIps));
                if ($currentIp && in_array($currentIp, $allIps) && !in_array($currentIp, $available)) {
                    array_unshift($available, $currentIp);
                }
                
                return response()->json(['success' => true, 'ips' => array_values(array_slice($available, 0, 250))]);
            }
        } catch (\Exception $e) {}

        return response()->json(['success' => false, 'ips' => []]);
    }

    public function interfaces(Request $request)
    {
        $routerId = $request->query('router_id');
        if ($routerId && $routerId !== 'null' && $routerId !== 'undefined') {
            $router = $this->getRouterQuery()->find($routerId);
        } else {
            $router = $this->getRouterQuery()->where('is_active', 1)->first();
        }

        if (!$router || !$router->is_active) {
            return response()->json([]);
        }

        try {
            $api = new \App\Services\RouterosAPI();
            $api->port = $router->port;
            $api->ssl = ($router->port == 8729);
            $api->certless = true;
            $api->timeout = 5;
            $api->attempts = 1;

            if ($api->connect($router->ip_address, $router->username, $router->password)) {
                $interfaces = $api->comm('/interface/print');
                $api->disconnect();
                $names = [];
                if (is_array($interfaces)) {
                    foreach ($interfaces as $iface) {
                        if (isset($iface['name'])) {
                            $names[] = $iface['name'];
                        }
                    }
                }
                return response()->json(['interfaces' => $names]);
            }
        } catch (\Exception $e) {
            \Log::error("Failed to fetch interfaces: " . $e->getMessage());
        }

        return response()->json(['interfaces' => []]);
    }

    public function status(Request $request)
    {
        $routerId = $request->query('router_id');
        if ($routerId) {
            $router = $this->getRouterQuery()->find($routerId);
        } else {
            $router = $this->getRouterQuery()->where('is_active', 1)->exists()
                ? MikrotikRouter::getActiveOnlineRouter()
                : null;
        }

        if (!$router) {
            return response()->json(['success' => false, 'message' => 'No active reachable router configured.']);
        }
        
        if (!$router->is_active) {
            return response()->json(['success' => false, 'message' => 'Router is disabled.']);
        }

        \Log::info("Attempting MikroTik connection to {$router->ip_address}:{$router->port} with user {$router->username}");

        try {
            $api = new \App\Services\RouterosAPI();
            $api->port = (int) ($router->port ?: 8728);
            $api->ssl = ($api->port == 8729);
            $api->certless = true;
            $api->timeout = 3;
            $api->attempts = 1;

            if (!$api->connect($router->ip_address, $router->username, $router->password)) {
                \Log::error("Failed to connect to MikroTik API at {$router->ip_address}:{$router->port}");
                return response()->json(['success' => false, 'message' => 'Failed to connect to MikroTik API']);
            }

            \Log::info("Connected successfully to {$router->ip_address}");
            
            $resources = $api->comm('/system/resource/print');
            $active_secrets = $api->comm('/ppp/active/print');
            $secrets = $api->comm('/ppp/secret/print');
            $arp = $api->comm('/ip/arp/print');
            $queues = $api->comm('/queue/simple/print');
            $interfaces = $api->comm('/interface/print');
            
            $api->disconnect();
            
            return response()->json([
                'success' => true,
                'settings' => [
                    'id' => $router->id,
                    'ip' => $router->ip_address,
                    'port' => $router->port,
                    'user' => $router->username,
                    'name' => $router->name
                ],
                'resources' => isset($resources[0]) ? $resources[0] : [],
                'active_secrets' => is_array($active_secrets) ? $active_secrets : [],
                'secrets' => is_array($secrets) ? $secrets : [],
                'arps' => is_array($arp) ? $arp : [],
                'queues' => is_array($queues) ? $queues : [],
                'interfaces' => is_array($interfaces) ? $interfaces : []
            ]);

        } catch (\Exception $e) {
            \Log::error("MikroTik API Exception at {$router->ip_address}: {$e->getMessage()}");
            return response()->json(['success' => false, 'message' => 'API Connection Error: ' . $e->getMessage()]);
        }
    }

    public function backups()
    {
        // For now return empty backups array
        return response()->json(['success' => true, 'backups' => []]);
    }
}
