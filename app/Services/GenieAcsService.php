<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GenieAcsService
{
    protected $baseUrl;
    protected $username;
    protected $password;
    protected array $settings = [];

    public function __construct()
    {
        try {
            $settings = Setting::where('group', 'acs_server')->pluck('value', 'key')->toArray();
        } catch (\Throwable $e) {
            $settings = [];
        }
        $this->settings = $settings;
        // Remove trailing slashes
        $this->baseUrl = rtrim($settings['acs_url'] ?? '', '/');
        $this->username = $settings['acs_username'] ?? '';
        $this->password = $settings['acs_password'] ?? '';
    }

    /**
     * 'builtin'  = Laravel CWMP endpoint (/api/cwmp) + acs_parameters/acs_tasks
     * 'genieacs' = external GenieACS NBI
     * Setting acs_mode: auto (default) | builtin | genieacs. Auto falls back to built-in when GenieACS is unreachable.
     */
    public function mode(): string
    {
        $mode = strtolower(trim((string) ($this->settings['acs_mode'] ?? 'auto')));
        if ($mode === 'builtin' || $mode === 'genieacs') {
            return $mode;
        }
        if (empty($this->baseUrl)) {
            return 'builtin';
        }
        return $this->genieReachable() ? 'genieacs' : 'builtin';
    }

    public function isBuiltin(): bool
    {
        return $this->mode() === 'builtin';
    }

    protected function builtin(): BuiltinAcsService
    {
        return app(BuiltinAcsService::class);
    }

    protected function genieReachable(): bool
    {
        return (bool) Cache::remember('acs_genie_reachable:' . md5($this->baseUrl), 60, function () {
            $parts = parse_url($this->baseUrl);
            $host = $parts['host'] ?? null;
            if (!$host) {
                return false;
            }
            $port = (int) ($parts['port'] ?? ((($parts['scheme'] ?? 'http') === 'https') ? 443 : 80));
            $fp = @fsockopen($host, $port, $errno, $errstr, 1.5);
            if ($fp) {
                fclose($fp);
                return true;
            }
            return false;
        });
    }

    protected function client()
    {
        if (empty($this->baseUrl)) {
            throw new \Exception('ACS Server URL is not configured.');
        }

        // 3-second connect timeout so if GenieACS server is unreachable it fails fast; 10s read timeout for full TR-069 trees
        $client = Http::baseUrl($this->baseUrl)->connectTimeout(3)->timeout(10);

        if (!empty($this->username)) {
            $client = $client->withBasicAuth($this->username, $this->password);
        }

        return $client;
    }

    public function getDevices()
    {
        if ($this->isBuiltin()) {
            return $this->builtin()->listDeviceDocuments();
        }

        $projection = implode(',', [
            '_id',
            '_deviceId',
            '_lastInform',
            '_tags',
            'Tags',
            'Summary',
            'VirtualParameters',
            'InternetGatewayDevice.DeviceInfo.HardwareVersion._value',
            'InternetGatewayDevice.DeviceInfo.SoftwareVersion._value',
            'InternetGatewayDevice.DeviceInfo.UpTime._value',
            'InternetGatewayDevice.ManagementServer.ConnectionRequestURL._value',
            'InternetGatewayDevice.WANDevice',
            'InternetGatewayDevice.LANDevice.1.LANEthernetInterfaceConfig.1.MACAddress._value',
            'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID._value',
            'InternetGatewayDevice.LANDevice.1.Hosts.Host',
            'Device.DeviceInfo',
            'Device.PPP',
            'Device.IP',
            'Device.Optical',
            'Device.WiFi',
            'Device.Hosts',
        ]);
        $response = $this->client()->get('/devices/?projection=' . urlencode($projection));
        if ($response->successful()) {
            return $response->json();
        }

        Log::error('GenieACS getDevices failed: ' . $response->body());
        throw new \Exception('Failed to fetch devices from ACS: ' . $response->status());
    }

    /**
     * Extract normalized WAN, optical, Wi-Fi, uptime, and identity telemetry from a raw GenieACS device document.
     */
    public function extractTelemetry(array $device): array
    {
        $serial = trim((string) ($device['_deviceId']['_SerialNumber'] ?? ''));
        $manufacturer = trim((string) ($device['_deviceId']['_Manufacturer'] ?? ''));
        $model = trim((string) ($device['_deviceId']['_ProductClass'] ?? 'CPE'));
        $lastInform = $device['_lastInform'] ?? null;
        $online = $lastInform && (time() - strtotime((string) $lastInform) <= 600);

        $wanIp = data_get($device, 'VirtualParameters.WANIP._value')
            ?? data_get($device, 'Summary.IPAddress');
        $pppoeUser = data_get($device, 'VirtualParameters.PPPoEUser._value');
        $mac = data_get($device, 'VirtualParameters.MACAddress._value')
            ?? data_get($device, 'InternetGatewayDevice.LANDevice.1.LANEthernetInterfaceConfig.1.MACAddress._value')
            ?? data_get($device, 'Summary.MACAddress');
        $swVersion = data_get($device, 'InternetGatewayDevice.DeviceInfo.SoftwareVersion._value')
            ?? data_get($device, 'Device.DeviceInfo.SoftwareVersion._value')
            ?? data_get($device, 'Summary.SoftwareVersion');
        $hwVersion = data_get($device, 'InternetGatewayDevice.DeviceInfo.HardwareVersion._value')
            ?? data_get($device, 'Device.DeviceInfo.HardwareVersion._value');
        $ssid = data_get($device, 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID._value')
            ?? data_get($device, 'Device.WiFi.SSID.1.SSID._value');

        $wanStatus = 'Unknown';
        $wanDevices = data_get($device, 'InternetGatewayDevice.WANDevice', []);
        if (is_array($wanDevices)) {
            foreach ($wanDevices as $wIdx => $wDev) {
                if (str_starts_with((string) $wIdx, '_') || !is_array($wDev)) {
                    continue;
                }
                $connDevs = $wDev['WANConnectionDevice'] ?? [];
                if (!is_array($connDevs)) {
                    continue;
                }
                foreach ($connDevs as $cIdx => $cDev) {
                    if (str_starts_with((string) $cIdx, '_') || !is_array($cDev)) {
                        continue;
                    }
                    foreach (['WANPPPConnection', 'WANIPConnection'] as $cType) {
                        $conns = $cDev[$cType] ?? [];
                        if (!is_array($conns)) {
                            continue;
                        }
                        foreach ($conns as $jIdx => $conn) {
                            if (str_starts_with((string) $jIdx, '_') || !is_array($conn)) {
                                continue;
                            }
                            $connState = data_get($conn, 'ConnectionStatus._value');
                            if ($connState === 'Connected') {
                                $wanStatus = 'Connected';
                            } elseif ($wanStatus === 'Unknown' && is_string($connState) && $connState !== '') {
                                $wanStatus = $connState;
                            }
                            $extIp = data_get($conn, 'ExternalIPAddress._value');
                            if ((!$wanIp || $wanIp === '0.0.0.0') && $extIp && $extIp !== '0.0.0.0') {
                                $wanIp = $extIp;
                            }
                            $wMac = data_get($conn, 'MACAddress._value');
                            if ((!$mac || $mac === '00:00:00:00:00:00') && $wMac) {
                                $mac = $wMac;
                            }
                            $pppU = data_get($conn, 'Username._value');
                            if (!$pppoeUser && is_string($pppU) && trim($pppU) !== '') {
                                $pppoeUser = trim($pppU);
                            }
                        }
                    }
                }
            }
        }

        if (!$wanIp || $wanIp === '0.0.0.0') {
            $connUrl = data_get($device, 'InternetGatewayDevice.ManagementServer.ConnectionRequestURL._value')
                ?? data_get($device, 'Device.ManagementServer.ConnectionRequestURL._value');
            if ($connUrl) {
                $parsedHost = parse_url((string) $connUrl, PHP_URL_HOST);
                if ($parsedHost && $parsedHost !== '0.0.0.0') {
                    $wanIp = $parsedHost;
                }
            }
        }

        $opticalRx = data_get($device, 'VirtualParameters.OpticalRX._value');
        if ($opticalRx === null) {
            $rawOpt = data_get($device, 'InternetGatewayDevice.WANDevice.1.WANPONInterfaceConfig.RXPower._value')
                ?? data_get($device, 'InternetGatewayDevice.WANDevice.1.WANGPONInterfaceConfig.RXPower._value')
                ?? data_get($device, 'InternetGatewayDevice.WANDevice.1.X_GponInterfaceConfig.RXPower._value')
                ?? data_get($device, 'InternetGatewayDevice.WANDevice.1.X_HW_GponInterfaceConfig.RXPower._value')
                ?? data_get($device, 'InternetGatewayDevice.WANDevice.1.X_CT-COM_GponInterfaceConfig.RXPower._value')
                ?? data_get($device, 'InternetGatewayDevice.WANDevice.1.X_ZTE-COM_GponInterfaceConfig.RxPower._value')
                ?? data_get($device, 'InternetGatewayDevice.WANDevice.1.X_VSOL_GponInterfaceConfig.RXPower._value')
                ?? data_get($device, 'InternetGatewayDevice.WANDevice.1.X_REALTEK_GponInterfaceConfig.RXPower._value')
                ?? data_get($device, 'Device.Optical.Interface.1.RxPower._value');
            if ($rawOpt !== null && $rawOpt !== '') {
                $num = (float) preg_replace('/[^\d.\-]/', '', (string) $rawOpt);
                if ($num > 100) {
                    $opticalRx = round(10 * log10($num / 10000), 2);
                } elseif ($num > 5 && $num <= 100) {
                    $opticalRx = -round($num, 2);
                } elseif ($num >= -50 && $num <= 5) {
                    $opticalRx = round($num, 2);
                }
            }
        } else {
            $opticalRx = round((float) $opticalRx, 2);
        }

        $uptimeSec = data_get($device, 'VirtualParameters.Uptime._value')
            ?? data_get($device, 'InternetGatewayDevice.DeviceInfo.UpTime._value')
            ?? data_get($device, 'Device.DeviceInfo.UpTime._value');
        $uptimeSec = $uptimeSec !== null ? (int) $uptimeSec : null;

        $activeHosts = data_get($device, 'VirtualParameters.ActiveHosts._value');
        if ($activeHosts === null) {
            $hostsNode = data_get($device, 'InternetGatewayDevice.LANDevice.1.Hosts.Host');
            if (is_array($hostsNode)) {
                $cnt = 0;
                foreach ($hostsNode as $hk => $hv) {
                    if (!str_starts_with((string) $hk, '_') && is_array($hv) && !empty(data_get($hv, 'Active._value'))) {
                        $cnt++;
                    }
                }
                $activeHosts = $cnt;
            }
        } else {
            $activeHosts = (int) $activeHosts;
        }

        return [
            'id' => $device['_id'] ?? '',
            'serial' => $serial,
            'manufacturer' => $manufacturer ?: 'Unknown',
            'model' => $model ?: 'CPE',
            'sw_version' => $swVersion ?: null,
            'hw_version' => $hwVersion ?: null,
            'wan_ip' => ($wanIp && $wanIp !== '0.0.0.0') ? $wanIp : null,
            'pppoe_user' => ($pppoeUser && trim((string) $pppoeUser) !== '') ? trim((string) $pppoeUser) : null,
            'mac' => ($mac && $mac !== '00:00:00:00:00:00') ? strtoupper((string) $mac) : null,
            'ssid' => $ssid ?: null,
            'wan_status' => $wanStatus,
            'optical_rx' => $opticalRx,
            'uptime_sec' => $uptimeSec,
            'active_hosts' => $activeHosts,
            'last_inform' => $lastInform,
            'online' => $online,
        ];
    }

    public function getDeviceData($deviceId)
    {
        if ($this->isBuiltin()) {
            return $this->builtin()->documentForSerial((string) $deviceId);
        }

        // Query GenieACS for specific device
        $query = json_encode(['_deviceId._SerialNumber' => $deviceId]);
        $encodedQuery = urlencode($query);
        $response = $this->client()->get("/devices/?query={$encodedQuery}");

        if ($response->successful()) {
            $data = $response->json();
            if (is_array($data) && count($data) > 0) {
                return $data[0];
            }
            return null; // Device not found
        }

        Log::error("GenieACS getDeviceData failed for {$deviceId}: " . $response->body());
        throw new \Exception('Failed to fetch device data from ACS: ' . $response->status());
    }

    public function queueTask($deviceId, $taskName, $options = [])
    {
        if ($this->isBuiltin()) {
            return $this->builtin()->queueGenieTask((string) $deviceId, (string) $taskName, (array) $options);
        }

        // $deviceId is the serial number. We need the actual GenieACS _id.
        $deviceData = $this->getDeviceData($deviceId);
        if (!$deviceData || !isset($deviceData['_id'])) {
            throw new \Exception("Device not found in ACS by serial number: {$deviceId}");
        }
        $acsId = $deviceData['_id'];
        $encodedId = urlencode($acsId);
        $payload = array_merge(['name' => $taskName], $options);

        // First try triggering immediate Connection Request with a short timeout;
        // if CPE is behind NAT or unreachable, fall back to queueing for next Periodic Inform.
        try {
            $response = $this->client()->timeout(6)->post("/devices/{$encodedId}/tasks?connectionRequest&timeout=3000", $payload);
            if ($response->successful()) {
                return $response->json() ?? ['queued' => true, 'status' => $response->status()];
            }
            if ($response->status() === 504 || $response->status() === 408) {
                $fallback = $this->client()->post("/devices/{$encodedId}/tasks", $payload);
                if ($fallback->successful()) {
                    return $fallback->json() ?? ['queued' => true, 'deferred' => true];
                }
            }
            Log::error("GenieACS queueTask ({$taskName}) failed for {$deviceId}: " . $response->body());
            throw new \Exception('Failed to queue task on ACS: ' . $response->status());
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $fallback = $this->client()->post("/devices/{$encodedId}/tasks", $payload);
            if ($fallback->successful()) {
                return $fallback->json() ?? ['queued' => true, 'deferred' => true];
            }
            Log::error("GenieACS queueTask fallback ({$taskName}) failed for {$deviceId}: " . $fallback->body());
            throw new \Exception('Failed to queue task on ACS: ' . $fallback->status());
        }
    }

    public function reboot($deviceId)
    {
        return $this->queueTask($deviceId, 'reboot');
    }

    public function factoryReset($deviceId)
    {
        return $this->queueTask($deviceId, 'factoryReset');
    }

    public function refreshObject($deviceId, $objectName = "")
    {
        return $this->queueTask($deviceId, 'refreshObject', ['objectName' => $objectName]);
    }

    public function setParameterValues($deviceId, $parameterValues)
    {
        // parameterValues should be an array of arrays, e.g. [['InternetGatewayDevice.ManagementServer.URL', 'http://...', 'xsd:string']]
        return $this->queueTask($deviceId, 'setParameterValues', ['parameterValues' => $parameterValues]);
    }

    public function addObject($deviceId, $objectName)
    {
        return $this->queueTask($deviceId, 'addObject', ['objectName' => $objectName]);
    }

    public function getOverviewSummary(): array
    {
        if ($this->isBuiltin()) {
            return $this->builtinOverviewSummary();
        }

        $parsedHost = $this->baseUrl ? parse_url($this->baseUrl, PHP_URL_HOST) : null;
        $cwmpUrl = $parsedHost ? "http://{$parsedHost}:7547" : url('/api/cwmp');
        $uiUrl = $parsedHost ? "http://{$parsedHost}:3000/#!/overview" : null;

        $summary = [
            'configured' => !empty($this->baseUrl),
            'nbi_url' => $this->baseUrl,
            'cwmp_url' => $cwmpUrl,
            'ui_url' => $uiUrl,
            'nbi_ok' => false,
            'nbi_latency_ms' => null,
            'cwmp_up' => false,
            'live_devices' => [],
            'live_total' => 0,
            'live_online' => 0,
            'analytics' => [
                'wan_connected' => 0,
                'wan_disconnected' => 0,
                'pppoe_configured' => 0,
                'optical_optimal' => 0,
                'optical_warning' => 0,
                'optical_critical' => 0,
                'optical_unknown' => 0,
                'vendors' => [],
            ],
            'faults' => [],
            'tasks' => [],
            'presets' => [],
            'provisions' => [],
            'virtual_parameters' => [],
            'permissions' => [],
            'error' => null,
        ];

        if (empty($this->baseUrl)) {
            $summary['error'] = 'ACS Server URL is not configured.';
            return $summary;
        }

        $start = microtime(true);
        try {
            $fast = Http::baseUrl($this->baseUrl)->connectTimeout(2)->timeout(4);
            if (!empty($this->username)) {
                $fast = $fast->withBasicAuth($this->username, $this->password);
            }

            $projection = implode(',', [
                '_id',
                '_deviceId',
                '_lastInform',
                'Summary',
                'VirtualParameters',
                'InternetGatewayDevice.DeviceInfo.SoftwareVersion._value',
                'InternetGatewayDevice.DeviceInfo.UpTime._value',
                'InternetGatewayDevice.ManagementServer.ConnectionRequestURL._value',
                'InternetGatewayDevice.WANDevice',
                'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID._value',
            ]);
            $devResp = $fast->get('/devices/?projection=' . urlencode($projection));
            $summary['nbi_latency_ms'] = (int) round((microtime(true) - $start) * 1000);

            if ($devResp->successful()) {
                $summary['nbi_ok'] = true;
                $devs = $devResp->json();
                if (is_array($devs)) {
                    $ignored = ['discoveryservice', 'probe', 'poc', 'acme networks', 'probetest'];
                    foreach ($devs as $d) {
                        $mfg = strtolower(trim((string) ($d['_deviceId']['_Manufacturer'] ?? '')));
                        $serial = trim((string) ($d['_deviceId']['_SerialNumber'] ?? ''));
                        if ($serial === '' || in_array($mfg, $ignored, true)) {
                            continue;
                        }
                        $t = $this->extractTelemetry($d);
                        if ($t['online']) {
                            $summary['live_online']++;
                        }
                        if ($t['wan_status'] === 'Connected') {
                            $summary['analytics']['wan_connected']++;
                        } else {
                            $summary['analytics']['wan_disconnected']++;
                        }
                        if (!empty($t['pppoe_user'])) {
                            $summary['analytics']['pppoe_configured']++;
                        }
                        $rx = $t['optical_rx'];
                        if ($rx === null) {
                            $summary['analytics']['optical_unknown']++;
                        } elseif ($rx >= -24) {
                            $summary['analytics']['optical_optimal']++;
                        } elseif ($rx >= -27) {
                            $summary['analytics']['optical_warning']++;
                        } else {
                            $summary['analytics']['optical_critical']++;
                        }
                        $vendorKey = $t['manufacturer'] ?: 'Unknown';
                        $summary['analytics']['vendors'][$vendorKey] = ($summary['analytics']['vendors'][$vendorKey] ?? 0) + 1;

                        $summary['live_devices'][] = $t;
                    }
                    arsort($summary['analytics']['vendors']);
                    $summary['live_total'] = count($summary['live_devices']);
                }
            } else {
                $summary['error'] = 'GenieACS NBI HTTP ' . $devResp->status();
            }

            foreach (['faults', 'tasks', 'presets', 'provisions', 'virtual_parameters', 'permissions'] as $col) {
                try {
                    $res = $fast->get('/' . $col);
                    if ($res->successful() && is_array($res->json())) {
                        $summary[$col] = $res->json();
                    }
                } catch (\Throwable $ce) {
                }
            }
        } catch (\Throwable $e) {
            $summary['nbi_latency_ms'] = (int) round((microtime(true) - $start) * 1000);
            $summary['error'] = $e->getMessage();
        }

        if ($parsedHost) {
            try {
                $cwmpRes = Http::connectTimeout(2)->timeout(2)->get("http://{$parsedHost}:7547/");
                $summary['cwmp_up'] = in_array($cwmpRes->status(), [200, 204, 400, 405], true);
            } catch (\Throwable $e) {
                $summary['cwmp_up'] = false;
            }
        }

        return $summary;
    }

    public function deleteFault(string $id): bool
    {
        if ($this->isBuiltin()) {
            return DB::table('acs_tasks')->where('id', (int) $id)->where('status', 'failed')
                ->update(['status' => 'fault_cleared', 'updated_at' => now()]) > 0;
        }
        $res = $this->client()->delete('/faults/' . rawurlencode($id));
        return $res->successful();
    }

    public function deleteAllFaults(): int
    {
        if ($this->isBuiltin()) {
            return DB::table('acs_tasks')->where('status', 'failed')->update(['status' => 'fault_cleared', 'updated_at' => now()]);
        }
        $res = $this->client()->get('/faults');
        if (!$res->successful() || !is_array($res->json())) {
            return 0;
        }
        $cleared = 0;
        foreach ($res->json() as $fault) {
            if (!empty($fault['_id']) && $this->deleteFault((string) $fault['_id'])) {
                $cleared++;
            }
        }
        return $cleared;
    }

    public function refreshAllLive(): int
    {
        $devices = $this->getDevices();
        if (!is_array($devices)) {
            return 0;
        }
        $queued = 0;
        $ignored = ['discoveryservice', 'probe', 'poc', 'acme networks', 'probetest'];
        foreach ($devices as $d) {
            $mfg = strtolower(trim((string) ($d['_deviceId']['_Manufacturer'] ?? '')));
            $serial = trim((string) ($d['_deviceId']['_SerialNumber'] ?? ''));
            if ($serial === '' || in_array($mfg, $ignored, true) || empty($d['_id'])) {
                continue;
            }
            try {
                $this->queueTask($serial, 'refreshObject', ['objectName' => '']);
                $queued++;
            } catch (\Throwable $e) {
            }
        }
        return $queued;
    }

    public function deleteTask(string $id): bool
    {
        if ($this->isBuiltin()) {
            return DB::table('acs_tasks')->where('id', (int) $id)->whereIn('status', ['pending', 'processing'])
                ->update(['status' => 'cancelled', 'updated_at' => now()]) > 0;
        }
        $res = $this->client()->delete('/tasks/' . rawurlencode($id));
        return $res->successful();
    }

    protected function builtinOverviewSummary(): array
    {
        $acs = $this->builtin();
        $summary = [
            'mode' => 'builtin',
            'configured' => true,
            'nbi_url' => 'Built-in Laravel ACS',
            'cwmp_url' => url('/api/cwmp'),
            'ui_url' => null,
            'nbi_ok' => true,
            'nbi_latency_ms' => 0,
            'cwmp_up' => true,
            'live_devices' => [],
            'live_total' => 0,
            'live_online' => 0,
            'analytics' => [
                'wan_connected' => 0,
                'wan_disconnected' => 0,
                'pppoe_configured' => 0,
                'optical_optimal' => 0,
                'optical_warning' => 0,
                'optical_critical' => 0,
                'optical_unknown' => 0,
                'vendors' => [],
            ],
            'faults' => [],
            'tasks' => [],
            'presets' => [],
            'provisions' => [],
            'virtual_parameters' => [],
            'permissions' => [],
            'error' => null,
        ];

        try {
            foreach ($acs->listDeviceDocuments() as $doc) {
                $t = $this->extractTelemetry($doc);
                if ($t['online']) {
                    $summary['live_online']++;
                }
                $summary['analytics'][$t['wan_status'] === 'Connected' ? 'wan_connected' : 'wan_disconnected']++;
                if (!empty($t['pppoe_user'])) {
                    $summary['analytics']['pppoe_configured']++;
                }
                $rx = $t['optical_rx'];
                $bucket = $rx === null ? 'optical_unknown' : ($rx >= -24 ? 'optical_optimal' : ($rx >= -27 ? 'optical_warning' : 'optical_critical'));
                $summary['analytics'][$bucket]++;
                $vendor = $t['manufacturer'] ?: 'Unknown';
                $summary['analytics']['vendors'][$vendor] = ($summary['analytics']['vendors'][$vendor] ?? 0) + 1;
                $summary['live_devices'][] = $t;
            }
            arsort($summary['analytics']['vendors']);
            $summary['live_total'] = count($summary['live_devices']);
            $summary['tasks'] = $acs->overviewTasks();
            $summary['faults'] = $acs->overviewFaults();
        } catch (\Throwable $e) {
            $summary['error'] = $e->getMessage();
        }

        return $summary;
    }

    public function getPresets(): array
    {
        $res = $this->client()->get('/presets');
        return ($res->successful() && is_array($res->json())) ? $res->json() : [];
    }

    public function savePreset(string $id, array $payload): bool
    {
        $res = $this->client()->put('/presets/' . rawurlencode($id), $payload);
        return $res->successful();
    }

    public function deletePreset(string $id): bool
    {
        $res = $this->client()->delete('/presets/' . rawurlencode($id));
        return $res->successful();
    }

    public function getProvisions(): array
    {
        $res = $this->client()->get('/provisions');
        return ($res->successful() && is_array($res->json())) ? $res->json() : [];
    }

    public function saveProvision(string $id, string $script): bool
    {
        $res = $this->client()->withBody($script, 'text/plain')->put('/provisions/' . rawurlencode($id));
        return $res->successful();
    }

    public function deleteProvision(string $id): bool
    {
        $res = $this->client()->delete('/provisions/' . rawurlencode($id));
        return $res->successful();
    }

    public function getVirtualParameters(): array
    {
        $res = $this->client()->get('/virtual_parameters');
        return ($res->successful() && is_array($res->json())) ? $res->json() : [];
    }

    public function saveVirtualParameter(string $id, string $script): bool
    {
        $res = $this->client()->withBody($script, 'text/plain')->put('/virtual_parameters/' . rawurlencode($id));
        return $res->successful();
    }

    public function deleteVirtualParameter(string $id): bool
    {
        $res = $this->client()->delete('/virtual_parameters/' . rawurlencode($id));
        return $res->successful();
    }

    public function getUiConfig(): array
    {
        $res = $this->client()->get('/config');
        return ($res->successful() && is_array($res->json())) ? $res->json() : [];
    }

    public function getUiToken(): ?string
    {
        $parsedHost = $this->baseUrl ? parse_url($this->baseUrl, PHP_URL_HOST) : null;
        if (!$parsedHost) return null;
        try {
            $login = Http::timeout(4)->post("http://{$parsedHost}:3000/login", [
                'username' => 'admin',
                'password' => 'admin'
            ]);
            if ($login->successful()) {
                $token = $login->json();
                return is_string($token) ? $token : ($token['token'] ?? null);
            }
        } catch (\Throwable $e) {}
        return null;
    }

    public function saveUiConfigKey(string $key, $value): bool
    {
        $token = $this->getUiToken();
        $parsedHost = $this->baseUrl ? parse_url($this->baseUrl, PHP_URL_HOST) : null;
        if ($token && $parsedHost) {
            try {
                $res = Http::withToken($token)
                    ->put("http://{$parsedHost}:3000/api/config/" . rawurlencode($key), [
                        '_id' => $key,
                        'value' => $value
                    ]);
                if ($res->successful()) {
                    return true;
                }
            } catch (\Throwable $e) {}
        }
        return false;
    }

    public function getPermissions(): array
    {
        $res = $this->client()->get('/permissions');
        return ($res->successful() && is_array($res->json())) ? $res->json() : [];
    }

    public function savePermission(string $role, string $resource, int $access, string $validate = 'true'): bool
    {
        $token = $this->getUiToken();
        $parsedHost = $this->baseUrl ? parse_url($this->baseUrl, PHP_URL_HOST) : '14.102.70.53';
        if ($token) {
            $id = "{$role}:{$resource}:{$access}";
            $payload = [
                '_id' => $id,
                'role' => $role,
                'resource' => $resource,
                'access' => $access,
                'validate' => $validate ?: 'true'
            ];
            $res = Http::withToken($token)->put("http://{$parsedHost}:3000/api/permissions/" . rawurlencode($id), $payload);
            return $res->successful();
        }
        return false;
    }

    public function deletePermission(string $id): bool
    {
        $token = $this->getUiToken();
        $parsedHost = $this->baseUrl ? parse_url($this->baseUrl, PHP_URL_HOST) : '14.102.70.53';
        if ($token) {
            $res = Http::withToken($token)->delete("http://{$parsedHost}:3000/api/permissions/" . rawurlencode($id));
            return $res->successful();
        }
        return false;
    }
}
