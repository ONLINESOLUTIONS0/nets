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
}
