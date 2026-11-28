<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GenieAcsService
{
    protected $baseUrl;
    protected $username;
    protected $password;

    public function __construct()
    {
        $settings = Setting::where('group', 'acs_server')->pluck('value', 'key')->toArray();
        // Remove trailing slashes
        $this->baseUrl = rtrim($settings['acs_url'] ?? '', '/');
        $this->username = $settings['acs_username'] ?? '';
        $this->password = $settings['acs_password'] ?? '';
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
        $projection = implode(',', [
            '_id',
            '_deviceId',
            '_lastInform',
            'Summary',
            'InternetGatewayDevice.DeviceInfo.HardwareVersion._value',
            'InternetGatewayDevice.DeviceInfo.SoftwareVersion._value',
            'InternetGatewayDevice.ManagementServer.ConnectionRequestURL._value',
            'InternetGatewayDevice.WANDevice',
            'InternetGatewayDevice.LANDevice.1.LANEthernetInterfaceConfig.1.MACAddress._value',
        ]);
        $response = $this->client()->get('/devices/?projection=' . urlencode($projection));
        if ($response->successful()) {
            return $response->json();
        }
        
        Log::error('GenieACS getDevices failed: ' . $response->body());
        throw new \Exception('Failed to fetch devices from ACS: ' . $response->status());
    }

    public function getDeviceData($deviceId)
    {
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
        $parsedHost = $this->baseUrl ? parse_url($this->baseUrl, PHP_URL_HOST) : null;
        $cwmpUrl = $parsedHost ? "http://{$parsedHost}:7547" : url('/api/cwmp');

        $summary = [
            'configured' => !empty($this->baseUrl),
            'nbi_url' => $this->baseUrl,
            'cwmp_url' => $cwmpUrl,
            'nbi_ok' => false,
            'nbi_latency_ms' => null,
            'cwmp_up' => false,
            'live_devices' => [],
            'live_total' => 0,
            'live_online' => 0,
            'faults' => [],
            'tasks' => [],
            'presets' => [],
            'provisions' => [],
            'error' => null,
        ];

        if (empty($this->baseUrl)) {
            $summary['error'] = 'ACS Server URL is not configured.';
            return $summary;
        }

        $start = microtime(true);
        try {
            $fast = Http::baseUrl($this->baseUrl)->connectTimeout(2)->timeout(3);
            if (!empty($this->username)) {
                $fast = $fast->withBasicAuth($this->username, $this->password);
            }

            $devResp = $fast->get('/devices/?projection=' . urlencode('_id,_deviceId,_lastInform'));
            $summary['nbi_latency_ms'] = (int) round((microtime(true) - $start) * 1000);

            if ($devResp->successful()) {
                $summary['nbi_ok'] = true;
                $devs = $devResp->json();
                if (is_array($devs)) {
                    $ignored = ['discoveryservice', 'probe', 'poc', 'acme networks'];
                    foreach ($devs as $d) {
                        $mfg = strtolower(trim((string) ($d['_deviceId']['_Manufacturer'] ?? '')));
                        $serial = trim((string) ($d['_deviceId']['_SerialNumber'] ?? ''));
                        if ($serial === '' || in_array($mfg, $ignored, true)) {
                            continue;
                        }
                        $lastInform = $d['_lastInform'] ?? null;
                        $online = $lastInform && (time() - strtotime($lastInform) <= 600);
                        if ($online) $summary['live_online']++;
                        $summary['live_devices'][] = [
                            'id' => $d['_id'] ?? '',
                            'serial' => $serial,
                            'manufacturer' => $d['_deviceId']['_Manufacturer'] ?? 'Unknown',
                            'model' => $d['_deviceId']['_ProductClass'] ?? 'CPE',
                            'last_inform' => $lastInform,
                            'online' => $online,
                        ];
                    }
                    $summary['live_total'] = count($summary['live_devices']);
                }
            } else {
                $summary['error'] = 'GenieACS NBI HTTP ' . $devResp->status();
            }

            foreach (['faults', 'tasks', 'presets', 'provisions'] as $col) {
                try {
                    $res = $fast->get('/' . $col);
                    if ($res->successful() && is_array($res->json())) {
                        $summary[$col] = $res->json();
                    }
                } catch (\Throwable $ce) {}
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
        $res = $this->client()->delete('/faults/' . rawurlencode($id));
        return $res->successful();
    }

    public function deleteTask(string $id): bool
    {
        $res = $this->client()->delete('/tasks/' . rawurlencode($id));
        return $res->successful();
    }
}
