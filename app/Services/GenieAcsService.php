<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Portal TR-069 ACS service backed natively by BuiltinAcsService (/api/cwmp).
 */
class GenieAcsService
{
    public function mode(): string
    {
        return 'builtin';
    }

    public function isBuiltin(): bool
    {
        return true;
    }

    protected function builtin(): BuiltinAcsService
    {
        return app(BuiltinAcsService::class);
    }

    public function getDevices()
    {
        return $this->builtin()->listDeviceDocuments();
    }

    /**
     * Extract normalized WAN, optical, Wi-Fi, uptime, and identity telemetry from a built-in ACS device document.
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
            $rawOpt = data_get($device, 'InternetGatewayDevice.X_ALU_OntOpticalParam.RXPower._value')
                ?? data_get($device, 'InternetGatewayDevice.WANDevice.1.WANPONInterfaceConfig.RXPower._value')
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
        return $this->builtin()->documentForSerial((string) $deviceId);
    }

    public function queueTask($deviceId, $taskName, $options = [])
    {
        return $this->builtin()->queueAcsTask((string) $deviceId, (string) $taskName, (array) $options);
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
        return $this->builtinOverviewSummary();
    }

    public function deleteFault(string $id): bool
    {
        return DB::table('acs_tasks')->where('id', (int) $id)->where('status', 'failed')
            ->update(['status' => 'fault_cleared', 'updated_at' => now()]) > 0;
    }

    public function deleteAllFaults(): int
    {
        return DB::table('acs_tasks')->where('status', 'failed')->update(['status' => 'fault_cleared', 'updated_at' => now()]);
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
        return DB::table('acs_tasks')->where('id', (int) $id)->whereIn('status', ['pending', 'processing'])
            ->update(['status' => 'cancelled', 'updated_at' => now()]) > 0;
    }

    protected function builtinOverviewSummary(): array
    {
        $acs = $this->builtin();
        $summary = [
            'mode' => 'builtin',
            'configured' => true,
            'nbi_url' => 'Built-in TR-069 ACS',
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
}
