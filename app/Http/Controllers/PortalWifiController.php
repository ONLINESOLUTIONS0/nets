<?php

namespace App\Http\Controllers;

use App\Models\AcsDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PortalWifiController extends Controller
{
    public function getSubscriberAcsDevice($subscriber)
    {
        if (!$subscriber) return null;

        $acsDevice = null;

        // 1. Direct acs_device_id link
        if (!empty($subscriber->acs_device_id)) {
            $acsDevice = AcsDevice::find($subscriber->acs_device_id);
        }

        // 2. By subscriber_id
        if (!$acsDevice) {
            $acsDevice = AcsDevice::where('subscriber_id', $subscriber->id)->first();
        }

        // 3. By MAC address (Ethernet/ONT or Wireless CPE MAC)
        if (!$acsDevice && (!empty($subscriber->mac_address) || !empty($subscriber->wireless_cpe_mac))) {
            $macCandidate = $subscriber->mac_address ?: $subscriber->wireless_cpe_mac;
            $cleanMac = strtolower(str_replace([':', '-'], '', (string) $macCandidate));
            if ($cleanMac !== '') {
                $acsDevice = AcsDevice::whereRaw("LOWER(REPLACE(REPLACE(mac_address, ':', ''), '-', '')) = ?", [$cleanMac])->first();
            }
        }

        // 4. By IP address (Static, Public, or Wireless CPE IP)
        if (!$acsDevice && (!empty($subscriber->static_ip) || !empty($subscriber->public_ip) || !empty($subscriber->wireless_cpe_ip))) {
            $ip = $subscriber->static_ip ?: ($subscriber->public_ip ?: $subscriber->wireless_cpe_ip);
            $acsDevice = AcsDevice::where('ip_address', $ip)->first();
        }

        // 5. By serial number (if pppoe_username or username matches serial_number)
        if (!$acsDevice && (!empty($subscriber->pppoe_username) || !empty($subscriber->username))) {
            $un = $subscriber->pppoe_username ?: $subscriber->username;
            $acsDevice = AcsDevice::whereRaw('UPPER(serial_number) = ?', [strtoupper((string) $un)])->first();
        }

        // 5b. By OLT-assigned ONT serial or MAC address (bridges OLT assignments to ACS)
        if (!$acsDevice) {
            $onus = \App\Models\OltDiscoveredOnu::where('subscriber_id', $subscriber->id)
                ->where('removal_pending', false)
                ->orderByDesc('updated_at')
                ->get(['serial_number', 'mac_address']);
            foreach ($onus as $onuRow) {
                $sn = strtoupper(trim((string) ($onuRow->serial_number ?? '')));
                if ($sn !== '') {
                    $acsDevice = AcsDevice::whereRaw('UPPER(serial_number) = ?', [$sn])->first();
                }
                if (!$acsDevice && !empty($onuRow->mac_address)) {
                    $cleanOnuMac = strtolower(str_replace([':', '-'], '', (string) $onuRow->mac_address));
                    if ($cleanOnuMac !== '') {
                        $acsDevice = AcsDevice::whereRaw("LOWER(REPLACE(REPLACE(mac_address, ':', ''), '-', '')) = ?", [$cleanOnuMac])->first();
                    }
                }
                if ($acsDevice) {
                    if (empty($acsDevice->subscriber_id)) {
                        $acsDevice->update(['subscriber_id' => $subscriber->id]);
                    }
                    break;
                }
            }
        }

        // 6. Safely check if 'username' column exists on acs_devices table
        if (!$acsDevice && \Illuminate\Support\Facades\Schema::hasColumn('acs_devices', 'username')) {
            if (!empty($subscriber->pppoe_username)) {
                $acsDevice = AcsDevice::where('username', $subscriber->pppoe_username)->first();
            }
            if (!$acsDevice && !empty($subscriber->username)) {
                $acsDevice = AcsDevice::where('username', $subscriber->username)->first();
            }
        }

        return $acsDevice;
    }

    public function loadWifiDetails(?AcsDevice $acsDevice): array
    {
        $extracted = [
            'wifi_2g' => null,
            'wifi_5g' => null,
            'wifi_2g_idx' => null,
            'wifi_5g_idx' => null,
            'hosts' => []
        ];

        if ($acsDevice) {
            try {
                $acsService = app(\App\Services\GenieAcsService::class);
                $deviceData = $acsService->getDeviceData($acsDevice->serial_number);
                
                if ($deviceData) {
                    for ($i = 1; $i <= 10; $i++) {
                        $ssid = data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.SSID._value");
                        if ($ssid !== null) {
                            $channels = (string) data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.PossibleChannels._value", '');
                            $band = strtolower((string) data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.OperatingFrequencyBand._value", ''));
                            $standard = strtolower((string) data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.Standard._value", ''));
                            $channel = (int) data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.Channel._value", 0);
                            $is_5g = str_contains($band, '5g')
                                || str_contains($channels, '36')
                                || str_contains($channels, '149')
                                || str_contains($standard, 'ac')
                                || str_contains($standard, 'ax')
                                || $standard === 'a'
                                || $channel >= 36;
                            
                            $pass = (string) (data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.KeyPassphrase._value") ?? '');
                            if (trim($pass) === '') {
                                $pass = (string) (data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.PreSharedKey.1.KeyPassphrase._value") ?? '');
                            }
                            if (trim($pass) === '') {
                                $pass = (string) (data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.PreSharedKey.1.PreSharedKey._value") ?? '');
                            }
                            $beaconType = (string) data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.BeaconType._value", '11i');
                            $isOpenNetwork = strcasecmp(trim($beaconType), 'None') === 0;

                            $data = [
                                'idx' => $i,
                                'enable' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.Enable._value", '1'),
                                'ssid' => $ssid,
                                'hidden' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.SSIDAdvertisementEnabled._value", '1') === '0' ? '1' : '0',
                                'password' => $pass,
                                'is_open' => $isOpenNetwork,
                                'password_hidden_by_router' => !$isOpenNetwork && trim($pass) === '',
                                'standard' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.Standard._value", ''),
                                'channel' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.Channel._value", 'Auto'),
                                'power' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.TransmitPower._value", '100'),
                                'beacon_type' => $beaconType,
                                'wpa_cipher' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.IEEE11iEncryptionModes._value", 'AESEncryption'),
                            ];
    
                            if (!$is_5g && ($extracted['wifi_2g'] === null || ($extracted['wifi_2g']['enable'] !== '1' && $data['enable'] === '1'))) {
                                $extracted['wifi_2g'] = $data;
                                $extracted['wifi_2g_idx'] = $i;
                            } elseif ($is_5g && ($extracted['wifi_5g'] === null || ($extracted['wifi_5g']['enable'] !== '1' && $data['enable'] === '1'))) {
                                $extracted['wifi_5g'] = $data;
                                $extracted['wifi_5g_idx'] = $i;
                            }
                        }
                    }

                    $extracted['hosts'] = $this->enrichHostsWithBlockedState(
                        $acsDevice->id,
                        $this->extractLanHostsFromDeviceData($deviceData)
                    );
                }
            } catch (\Exception $e) {
                // Ignore exceptions, $extracted stays empty
            }
        }

        return $extracted;
    }

    /**
     * Extract LAN/Wi-Fi hosts from BOTH Hosts.Host.* and WLANConfiguration.{i}.AssociatedDevice.*
     * so Wi-Fi clients omitted from or marked inactive in Hosts.Host (e.g. Huawei FS-HGR2001VW-D) still appear live.
     */
    public function extractLanHostsFromDeviceData(array $deviceData): array
    {
        $hostsByMac = [];
        $hostsWithoutMac = [];

        $hostsNode = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.Hosts.Host');
        if (is_array($hostsNode)) {
            foreach ($hostsNode as $key => $host) {
                if (!is_array($host) || str_starts_with((string) $key, '_')) {
                    continue;
                }
                $rawMac = trim((string) data_get($host, 'MACAddress._value', ''));
                $normMac = $this->normalizeMac($rawMac);
                if ($normMac === '' && $rawMac === '') {
                    continue;
                }
                $ip = trim((string) data_get($host, 'IPAddress._value', '')) ?: 'N/A';
                $rawName = trim((string) data_get($host, 'HostName._value', ''));
                $active = in_array(strtolower(trim((string) data_get($host, 'Active._value', '0'))), ['1', 'true', 'yes'], true) ? '1' : '0';
                $ifType = trim((string) data_get($host, 'InterfaceType._value', ''));

                $entry = [
                    'mac' => $normMac !== '' ? $normMac : $rawMac,
                    'ip' => $ip,
                    'name' => $rawName !== '' ? $rawName : $this->friendlyFallbackDeviceName($normMac ?: $rawMac, $ifType),
                    'active' => $active,
                    'interface_type' => $ifType,
                ];
                if ($normMac !== '') {
                    $hostsByMac[$normMac] = $entry;
                } else {
                    $hostsWithoutMac[] = $entry;
                }
            }
        }

        // Merge live associated wireless stations across all SSIDs (2.4 GHz & 5 GHz)
        $wlanConfigs = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.WLANConfiguration');
        if (is_array($wlanConfigs)) {
            foreach ($wlanConfigs as $wKey => $wlan) {
                if (!is_array($wlan) || str_starts_with((string) $wKey, '_')) {
                    continue;
                }
                $assocNode = data_get($wlan, 'AssociatedDevice');
                if (!is_array($assocNode)) {
                    continue;
                }
                $band = strtolower((string) data_get($wlan, 'OperatingFrequencyBand._value', ''));
                $std = strtolower((string) data_get($wlan, 'Standard._value', ''));
                $channel = (int) data_get($wlan, 'Channel._value', 0);
                $is5g = str_contains($band, '5g') || str_contains($std, 'ac') || str_contains($std, 'ax') || $channel >= 36;
                $wlanIf = $is5g ? '802.11ac' : '802.11';

                foreach ($assocNode as $aKey => $assoc) {
                    if (!is_array($assoc) || str_starts_with((string) $aKey, '_')) {
                        continue;
                    }
                    $rawAssocMac = trim((string) (
                        data_get($assoc, 'AssociatedDeviceMACAddress._value')
                        ?? data_get($assoc, 'MACAddress._value')
                        ?? ''
                    ));
                    $normMac = $this->normalizeMac($rawAssocMac);
                    if ($normMac === '') {
                        continue;
                    }
                    $authState = data_get($assoc, 'AssociatedDeviceAuthenticationState._value');
                    if ($authState !== null && in_array(strtolower(trim((string) $authState)), ['0', 'false'], true)) {
                        continue;
                    }
                    $assocIp = trim((string) (
                        data_get($assoc, 'AssociatedDeviceIPAddress._value')
                        ?? data_get($assoc, 'IPAddress._value')
                        ?? ''
                    ));
                    $assocName = trim((string) (
                        data_get($assoc, 'AssociatedDeviceHostName._value')
                        ?? data_get($assoc, 'HostName._value')
                        ?? ''
                    ));

                    if (isset($hostsByMac[$normMac])) {
                        $hostsByMac[$normMac]['active'] = '1';
                        if (($hostsByMac[$normMac]['ip'] === 'N/A' || $hostsByMac[$normMac]['ip'] === '-' || $hostsByMac[$normMac]['ip'] === '') && $assocIp !== '') {
                            $hostsByMac[$normMac]['ip'] = $assocIp;
                        }
                        if ($hostsByMac[$normMac]['interface_type'] === '') {
                            $hostsByMac[$normMac]['interface_type'] = $wlanIf;
                        }
                        if ($assocName !== '' && str_starts_with($hostsByMac[$normMac]['name'], 'Connected ')) {
                            $hostsByMac[$normMac]['name'] = $assocName;
                        }
                    } else {
                        $hostsByMac[$normMac] = [
                            'mac' => $normMac,
                            'ip' => $assocIp !== '' ? $assocIp : 'N/A',
                            'name' => $assocName !== '' ? $assocName : $this->friendlyFallbackDeviceName($normMac, $wlanIf),
                            'active' => '1',
                            'interface_type' => $wlanIf,
                        ];
                    }
                }
            }
        }

        return array_values(array_merge(array_values($hostsByMac), $hostsWithoutMac));
    }

    private function friendlyFallbackDeviceName(string $mac, string $interfaceType): string
    {
        $cleanHex = preg_replace('/[^0-9A-Fa-f]/', '', $mac) ?? '';
        $suffix = strlen($cleanHex) >= 4 ? strtoupper(substr($cleanHex, -4)) : '';
        $prefix = stripos($interfaceType, 'ethernet') !== false ? 'LAN Device' : 'Wi-Fi Device';
        return $suffix !== '' ? "{$prefix} ({$suffix})" : $prefix;
    }

    public function enrichHostsWithBlockedState(int $deviceId, array $rawHosts): array
    {
        $blockedJson = (string) (DB::table('acs_parameters')
            ->where('device_id', $deviceId)
            ->where('parameter', '_acs.blocked_macs')
            ->value('value') ?? '[]');
        $blockedList = json_decode($blockedJson, true);
        if (!is_array($blockedList)) {
            $blockedList = [];
        }
        $blockedSet = [];
        foreach ($blockedList as $m) {
            $norm = $this->normalizeMac((string) $m);
            if ($norm !== '') {
                $blockedSet[$norm] = true;
            }
        }

        $profilesJson = (string) (DB::table('acs_parameters')
            ->where('device_id', $deviceId)
            ->where('parameter', '_acs.blocked_host_profiles')
            ->value('value') ?? '{}');
        $profiles = json_decode($profilesJson, true);
        if (!is_array($profiles)) {
            $profiles = [];
        }

        $seen = [];
        $out = [];
        foreach ($rawHosts as $h) {
            $rawMac = trim((string) ($h['mac'] ?? ''));
            $norm = $this->normalizeMac($rawMac);
            $key = $norm !== '' ? $norm : $rawMac;
            if ($norm !== '') {
                $seen[$norm] = true;
            }
            $h['mac'] = $key !== '' ? $key : 'N/A';
            $name = trim((string) ($h['name'] ?? ''));
            $h['name'] = $name !== '' ? $name : 'Connected Device';
            $h['blocked'] = $norm !== '' && isset($blockedSet[$norm]);
            if ($h['blocked']) {
                $h['active'] = '0';
            }
            $out[] = $h;
        }

        // Preserve previously blocked Wi-Fi clients even after the router disconnects & drops them
        foreach (array_keys($blockedSet) as $bMac) {
            if (!isset($seen[$bMac])) {
                $meta = is_array($profiles[$bMac] ?? null) ? $profiles[$bMac] : [];
                $out[] = [
                    'mac' => $bMac,
                    'ip' => trim((string) ($meta['ip'] ?? '')) ?: '-',
                    'name' => trim((string) ($meta['name'] ?? '')) ?: 'Blocked Device',
                    'active' => '0',
                    'interface_type' => '802.11',
                    'blocked' => true,
                ];
            }
        }

        usort($out, function (array $a, array $b) {
            $rank = fn (array $row) => !empty($row['blocked'])
                ? 2
                : ((string) ($row['active'] ?? '0') === '1' ? 0 : 1);
            return $rank($a) <=> $rank($b);
        });

        return $out;
    }

    private function normalizeMac(string $mac): string
    {
        $hex = strtoupper(preg_replace('/[^0-9a-fA-F]/', '', $mac) ?? '');
        if (strlen($hex) !== 12) {
            return '';
        }
        return implode(':', str_split($hex, 2));
    }

    private function storeAcsParam(int $deviceId, string $parameter, string $value): void
    {
        $now = now();
        $exists = DB::table('acs_parameters')
            ->where('device_id', $deviceId)
            ->where('parameter', $parameter)
            ->exists();
        if ($exists) {
            DB::table('acs_parameters')
                ->where('device_id', $deviceId)
                ->where('parameter', $parameter)
                ->update(['value' => $value, 'updated_at' => $now]);
        } else {
            DB::table('acs_parameters')->insert([
                'device_id' => $deviceId,
                'parameter' => $parameter,
                'value' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function applyBlockHost(AcsDevice $acsDevice, array $payload): array
    {
        $mac = $this->normalizeMac((string) ($payload['mac'] ?? ''));
        $action = strtolower(trim((string) ($payload['action'] ?? 'block')));
        if ($mac === '' || $mac === '00:00:00:00:00:00') {
            return ['ok' => false, 'message' => 'Valid device MAC address is required.'];
        }
        if (!in_array($action, ['block', 'unblock'], true)) {
            return ['ok' => false, 'message' => 'Action must be block or unblock.'];
        }

        $flat = DB::table('acs_parameters')
            ->where('device_id', $acsDevice->id)
            ->pluck('value', 'parameter')
            ->all();

        // Guard against blocking the router's own BSSID / LAN / WAN MAC
        $routerMacs = [];
        if (!empty($acsDevice->mac_address)) {
            $rm = $this->normalizeMac((string) $acsDevice->mac_address);
            if ($rm !== '') $routerMacs[$rm] = true;
        }
        foreach ($flat as $k => $v) {
            if (preg_match('/\.(BSSID|MACAddress)$/', (string) $k)
                && !str_contains((string) $k, 'Hosts.Host.')
                && !str_contains((string) $k, 'AssociatedDevice')) {
                $rm = $this->normalizeMac((string) $v);
                if ($rm !== '') $routerMacs[$rm] = true;
            }
        }
        if ($action === 'block' && isset($routerMacs[$mac])) {
            return ['ok' => false, 'message' => 'Cannot block the router\'s own hardware interface MAC address.'];
        }

        $blockedMacsRaw = json_decode((string) ($flat['_acs.blocked_macs'] ?? '[]'), true);
        $blockedSet = [];
        if (is_array($blockedMacsRaw)) {
            foreach ($blockedMacsRaw as $bm) {
                $n = $this->normalizeMac((string) $bm);
                if ($n !== '') $blockedSet[$n] = true;
            }
        }

        $profiles = json_decode((string) ($flat['_acs.blocked_host_profiles'] ?? '{}'), true);
        if (!is_array($profiles)) $profiles = [];

        // Gather all currently known household/LAN/Wi-Fi MACs so allow-list never locks out unblocked devices
        $knownSet = [];
        $knownRaw = json_decode((string) ($flat['_acs.known_host_macs'] ?? '[]'), true);
        if (is_array($knownRaw)) {
            foreach ($knownRaw as $km) {
                $n = $this->normalizeMac((string) $km);
                if ($n !== '') $knownSet[$n] = true;
            }
        }
        $hostNames = [];
        $hostIps = [];
        foreach ($flat as $k => $v) {
            if (preg_match('/LANDevice\.\d+\.Hosts\.Host\.(\d+)\.(MACAddress|HostName|IPAddress)$/', (string) $k, $m)) {
                $idx = $m[1];
                if ($m[2] === 'MACAddress') {
                    $n = $this->normalizeMac((string) $v);
                    if ($n !== '') {
                        $knownSet[$n] = true;
                        $hostMacByIdx[$idx] = $n;
                    }
                } elseif ($m[2] === 'HostName') {
                    $hostNames[$idx] = trim((string) $v);
                } elseif ($m[2] === 'IPAddress') {
                    $hostIps[$idx] = trim((string) $v);
                }
            } elseif (preg_match('/AssociatedDeviceMACAddress$/', (string) $k)
                || preg_match('/Device\.Hosts\.Host\.\d+\.PhysAddress$/', (string) $k)) {
                $n = $this->normalizeMac((string) $v);
                if ($n !== '') $knownSet[$n] = true;
            } elseif (str_ends_with((string) $k, 'AllowedMACAddresses') && trim((string) $v) !== '') {
                foreach (explode(',', (string) $v) as $part) {
                    $n = $this->normalizeMac($part);
                    if ($n !== '') $knownSet[$n] = true;
                }
            }
        }
        $knownSet[$mac] = true;

        $deviceName = trim((string) ($payload['name'] ?? ''));
        $deviceIp = trim((string) ($payload['ip'] ?? ''));
        if (!empty($hostMacByIdx)) {
            foreach ($hostMacByIdx as $idx => $hMac) {
                if ($hMac === $mac) {
                    if ($deviceName === '') $deviceName = $hostNames[$idx] ?? '';
                    if ($deviceIp === '') $deviceIp = $hostIps[$idx] ?? '';
                }
            }
        }

        if ($action === 'block') {
            $blockedSet[$mac] = true;
            $profiles[$mac] = [
                'name' => $deviceName !== '' ? $deviceName : 'Blocked Device',
                'ip' => $deviceIp !== '' ? $deviceIp : '-',
                'blocked_at' => now()->toIso8601String(),
            ];
        } else {
            unset($blockedSet[$mac], $profiles[$mac]);
        }

        $blockedMacs = array_values(array_keys($blockedSet));
        $allowedMacs = array_values(array_diff(array_keys($knownSet), $blockedMacs));

        $this->storeAcsParam($acsDevice->id, '_acs.blocked_macs', json_encode($blockedMacs));
        $this->storeAcsParam($acsDevice->id, '_acs.blocked_host_profiles', json_encode($profiles));
        $this->storeAcsParam($acsDevice->id, '_acs.known_host_macs', json_encode(array_values(array_keys($knownSet))));

        // Apply TR-069 WLAN MAC Association Control + AllowedMACAddresses on CPE so blocked MAC cannot even connect to Wi-Fi
        $params = [];
        $hasBlocked = count($blockedMacs) > 0;
        $allowCsv = $hasBlocked ? implode(',', $allowedMacs) : '';

        if (array_key_exists('InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.AllowedMACAddresses', $flat) || empty($flat)) {
            $params[] = ['InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.AllowedMACAddresses', $allowCsv, 'xsd:string'];
        }

        $wlanIndices = [];
        for ($i = 1; $i <= 10; $i++) {
            $ctrlKey = "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.MACAddressControlEnabled";
            $enKey = "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.Enable";
            if (array_key_exists($ctrlKey, $flat) && (($flat[$enKey] ?? '0') === '1' || !$hasBlocked)) {
                $wlanIndices[] = $i;
            }
        }
        if (empty($wlanIndices)) {
            $wlanIndices = [1, 5];
        }

        foreach ($wlanIndices as $idx) {
            $prefix = "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}.";
            $params[] = [$prefix . 'MACAddressControlEnabled', $hasBlocked, 'xsd:boolean'];
            if (array_key_exists($prefix . 'AllowedMACAddresses', $flat)) {
                $params[] = [$prefix . 'AllowedMACAddresses', $allowCsv, 'xsd:string'];
            }
        }

        $acsService = app(\App\Services\GenieAcsService::class);
        $acsService->setParameterValues($acsDevice->serial_number, $params);
        $acsService->refreshObject($acsDevice->serial_number, 'InternetGatewayDevice.LANDevice.1.WLANConfiguration');
        $acsService->refreshObject($acsDevice->serial_number, 'InternetGatewayDevice.LANDevice.1.Hosts');

        // Auto-discover any vendor-specific X_* MAC filter tree once on builtin CWMP
        if ($acsService->isBuiltin() && empty($flat['_acs.param_names_root'])) {
            app(\App\Services\BuiltinAcsService::class)->queueTask($acsDevice, 'GetParameterNames', [
                'parameterPath' => 'InternetGatewayDevice.',
                'nextLevel' => true,
                'storeKey' => '_acs.param_names_root',
            ], [], false);
        }

        $label = $deviceName !== '' ? "{$deviceName} ({$mac})" : $mac;
        $msg = $action === 'block'
            ? "Device {$label} blocked! Wi-Fi access and internet cut off."
            : "Device {$label} unblocked! Wi-Fi and internet access restored.";

        return [
            'ok' => true,
            'message' => $msg,
            'cmd' => 'BlockHost',
            'action' => $action,
            'mac' => $mac,
            'blocked_macs' => $blockedMacs,
        ];
    }

    public function index()
    {
        $subscriber = Auth::guard('subscriber')->user();
        $acsDevice = $this->getSubscriberAcsDevice($subscriber);
        $extracted = $this->loadWifiDetails($acsDevice);

        $activeCmd = null;
        if (session('success') && session('cmd')) {
            $activeCmd = ['cmd' => session('cmd'), 'time' => 5];
        }

        return view('portal.wifi.index', compact('subscriber', 'acsDevice', 'extracted', 'activeCmd'));
    }

    public function resolveLiveRouterStatus(?AcsDevice $acsDevice, $subscriber = null): array
    {
        if (!$acsDevice) {
            return ['status' => 'offline', 'is_online' => false, 'latency_ms' => null];
        }

        $cacheKey = "router_live_status:{$acsDevice->id}";
        if (!app()->runningUnitTests()) {
            $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $dbStatus = strtolower(trim((string) ($acsDevice->status ?? 'offline')));
        if ($dbStatus === 'rebooting' && $acsDevice->updated_at && $acsDevice->updated_at->diffInSeconds(now()) <= 45) {
            return ['status' => 'rebooting', 'is_online' => false, 'latency_ms' => null];
        }

        $sub = $subscriber ?: ($acsDevice->subscriber_id ? \App\Models\Subscriber::find($acsDevice->subscriber_id) : null);
        $onu = $sub ? $sub->oltOnus()->where('removal_pending', false)->first() : null;
        if ($onu) {
            $op = strtolower(trim((string) ($onu->oper_status ?? '')));
            if ($onu->los_alarm || $op === 'los') {
                return ['status' => 'fiber_los', 'is_online' => false, 'latency_ms' => null];
            }
            if ($onu->dying_gasp || in_array($op, ['power_fail', 'dying_gasp', 'power_off'], true)) {
                return ['status' => 'power_issue', 'is_online' => false, 'latency_ms' => null];
            }
        }

        $resolvedStatus = $dbStatus === 'online' ? 'online' : 'offline';
        $latencyMs = null;
        $probedViaNetwork = false;

        if (!app()->runningUnitTests()) {
            $flat = [];
            try {
                $flat = \Illuminate\Support\Facades\DB::table('acs_parameters')
                    ->where('device_id', $acsDevice->id)
                    ->where(function ($q) {
                        $q->where('parameter', 'like', '%ConnectionRequestURL')
                            ->orWhere('parameter', 'like', '%PeriodicInformInterval');
                    })
                    ->pluck('value', 'parameter')
                    ->all();
            } catch (\Throwable $e) {}

            $crUrl = '';
            $informInterval = 300;
            foreach ($flat as $k => $v) {
                if (str_ends_with((string) $k, 'ConnectionRequestURL') && trim((string) $v) !== '') {
                    $crUrl = trim((string) $v);
                } elseif (str_ends_with((string) $k, 'PeriodicInformInterval') && is_numeric($v)) {
                    $informInterval = max(60, (int) $v);
                }
            }
            $crParts = $crUrl !== '' ? @parse_url($crUrl) : false;
            $crHost = is_array($crParts) ? trim((string) ($crParts['host'] ?? ''), '[]') : '';
            $probeIp = filter_var($acsDevice->ip_address, FILTER_VALIDATE_IP)
                ? (string) $acsDevice->ip_address
                : (filter_var($crHost, FILTER_VALIDATE_IP) ? $crHost : '');

            $subInternetIp = '';
            if ($sub) {
                $candStatic = trim((string) ($sub->static_ip ?? ''));
                $candPub = trim((string) ($sub->public_ip ?? ''));
                $subInternetIp = filter_var($candStatic, FILTER_VALIDATE_IP)
                    ? $candStatic
                    : (filter_var($candPub, FILTER_VALIDATE_IP) ? $candPub : '');
            }
            $isIsolatedMgmtIp = $probeIp !== ''
                && (str_starts_with($probeIp, '10.100.') || ($subInternetIp !== '' && $probeIp !== $subInternetIp));

            // 1. Live MikroTik ICMP check gives sub-second offline detection on routable WAN IPs
            if ($sub && $probeIp !== '') {
                try {
                    $mk = app(\App\Services\MikrotikService::class);
                    if ($mk->setupConnectionForSubscriber($sub)) {
                        $probedViaNetwork = true;
                        $ref = new \ReflectionClass($mk);
                        $prop = $ref->getProperty('client');
                        $prop->setAccessible(true);
                        $client = $prop->getValue($mk);
                        if ($client) {
                            $pingRes = $client->query(
                                (new \RouterOS\Query('/ping'))
                                    ->equal('address', $probeIp)
                                    ->equal('count', '1')
                                    ->equal('interval', '200ms')
                            )->read();
                            $loss = (int) ($pingRes[0]['packet-loss'] ?? 100);

                            // If VLAN 100 mgmt IP (10.100.x.x) blocks ICMP from gateway, verify subscriber's internet WAN IP too
                            if ($loss !== 0 && $isIsolatedMgmtIp && $subInternetIp !== '') {
                                $wanPing = $client->query(
                                    (new \RouterOS\Query('/ping'))
                                        ->equal('address', $subInternetIp)
                                        ->equal('count', '1')
                                        ->equal('interval', '200ms')
                                )->read();
                                $wanLoss = (int) ($wanPing[0]['packet-loss'] ?? 100);
                                if ($wanLoss === 0) {
                                    $loss = 0;
                                    $pingRes = $wanPing;
                                }
                            }

                            if ($loss === 0) {
                                $resolvedStatus = 'online';
                                $rttRaw = (string) ($pingRes[0]['avg-rtt'] ?? $pingRes[0]['time'] ?? '');
                                if (preg_match('/(\d+)\s*ms/i', $rttRaw, $m)) {
                                    $latencyMs = max(1, (int) $m[1]);
                                } elseif (preg_match('/(\d+)\s*us/i', $rttRaw, $m)) {
                                    $latencyMs = 1;
                                }
                            } elseif ($isIsolatedMgmtIp) {
                                // Management VLAN (10.100.100.x) frequently isolates ICMP; reconcile with OLT ONT + fresh CWMP Inform
                                $probedViaNetwork = false;
                            } else {
                                $resolvedStatus = 'offline';
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    $probedViaNetwork = false;
                }
            }

            // 2. Fallback: Direct non-private Connection Request TCP probe
            if (!$probedViaNetwork && $crUrl !== '' && filter_var($crHost, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $port = (int) ($crParts['port'] ?? 7547);
                $t0 = microtime(true);
                $fp = @fsockopen($crHost, $port, $errno, $errstr, 0.9);
                if ($fp) {
                    fclose($fp);
                    $probedViaNetwork = true;
                    $resolvedStatus = 'online';
                    $latencyMs = max(1, (int) round((microtime(true) - $t0) * 1000));
                } else {
                    $probedViaNetwork = true;
                    $resolvedStatus = 'offline';
                }
            }

            // 3. Fallback: Evaluate last_inform freshness + OLT ONT operational state
            if (!$probedViaNetwork) {
                $staleAfter = max(120, (int) ceil($informInterval * 1.5));
                $informFresh = $acsDevice->last_inform && $acsDevice->last_inform->diffInSeconds(now()) <= $staleAfter;
                $ontOp = $onu ? strtolower(trim((string) ($onu->oper_status ?? ''))) : '';
                $ontExplicitlyOnline = $onu && in_array($ontOp, ['online', 'up', 'active', 'working'], true) && !$onu->los_alarm && !$onu->dying_gasp;
                $ontExplicitlyOffline = $onu && !$ontExplicitlyOnline && in_array($ontOp, ['offline', 'down', 'los', 'power_fail', 'dying_gasp', 'inactive'], true);

                if ($ontExplicitlyOffline) {
                    $resolvedStatus = 'offline';
                } elseif ($informFresh || ($ontExplicitlyOnline && $dbStatus === 'online')) {
                    $resolvedStatus = 'online';
                } else {
                    $resolvedStatus = 'offline';
                }
            }

            $persistStatus = in_array($resolvedStatus, ['online', 'offline'], true) ? $resolvedStatus : 'offline';
            if ($acsDevice->status !== $persistStatus && $dbStatus !== 'rebooting') {
                $acsDevice->update(['status' => $persistStatus]);
            }
        }

        $res = [
            'status' => $resolvedStatus,
            'is_online' => $resolvedStatus === 'online',
            'latency_ms' => $latencyMs,
        ];
        if (!app()->runningUnitTests()) {
            \Illuminate\Support\Facades\Cache::put($cacheKey, $res, now()->addSeconds(3));
        }
        return $res;
    }

    public function executeWifiCommand($subscriber, string $command, ?string $payload): array
    {
        $acsDevice = $this->getSubscriberAcsDevice($subscriber);
        if (!$acsDevice) {
            return ['ok' => false, 'message' => 'Router not found or not linked to your account.'];
        }

        if ($command === 'Reboot') {
            try {
                $acsService = app(\App\Services\GenieAcsService::class);
                $acsService->reboot($acsDevice->serial_number);
                $acsDevice->update(['status' => 'rebooting']);
                \Illuminate\Support\Facades\Cache::forget("router_live_status:{$acsDevice->id}");
                return [
                    'ok' => true,
                    'message' => 'Router reboot queued! Your Wi-Fi will restart in 60–90 seconds.',
                    'cmd' => 'Reboot',
                    'device_status' => 'rebooting',
                ];
            } catch (\Exception $e) {
                return ['ok' => false, 'message' => 'Failed to reboot router: ' . $e->getMessage()];
            }
        }

        if ($command === 'BlockHost') {
            $values = json_decode((string) $payload, true) ?: [];
            return $this->applyBlockHost($acsDevice, $values);
        }

        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            if ($command === 'RefreshWiFi2G' || $command === 'RefreshWiFi5G') {
                $acsService->refreshObject($acsDevice->serial_number, 'InternetGatewayDevice.LANDevice.1.WLANConfiguration');
                $acsService->refreshObject($acsDevice->serial_number, 'InternetGatewayDevice.LANDevice.1.Hosts');
            } elseif ($command === 'ChangeWiFi2G' || $command === 'ChangeWiFi5G') {
                $values = json_decode((string) $payload, true) ?: [];
                $idx = $values['idx'] ?? ($command === 'ChangeWiFi2G' ? '1' : '5');
                $params = [];
                $prefix = "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}.";

                if (isset($values['enable'])) {
                    $boolVal = in_array((string)$values['enable'], ['1', 'true', 1], true);
                    $params[] = [$prefix . 'Enable', $boolVal, 'xsd:boolean'];
                }
                if (isset($values['ssid']) && trim((string) $values['ssid']) !== '') {
                    $params[] = [$prefix . 'SSID', trim((string) $values['ssid']), 'xsd:string'];
                }
                if (isset($values['hidden'])) {
                    $boolHidden = in_array((string)$values['hidden'], ['1', 'true', 1], true) ? false : true;
                    $params[] = [$prefix . 'SSIDAdvertisementEnabled', $boolHidden, 'xsd:boolean'];
                }
                if (isset($values['standard'])) {
                    $params[] = [$prefix . 'Standard', $values['standard'], 'xsd:string'];
                }
                if (isset($values['channel']) && is_numeric($values['channel'])) {
                    $params[] = [$prefix . 'Channel', (int)$values['channel'], 'xsd:unsignedInt'];
                }
                if (isset($values['power'])) {
                    $params[] = [$prefix . 'TransmitPower', (int)$values['power'], 'xsd:unsignedInt'];
                }
                if (isset($values['beacon_type'])) {
                    $params[] = [$prefix . 'BeaconType', $values['beacon_type'], 'xsd:string'];
                    if ($values['beacon_type'] === '11i' || $values['beacon_type'] === 'WPAand11i') {
                        $params[] = [$prefix . 'WPAAuthenticationMode', 'PSKAuthentication', 'xsd:string'];
                        $params[] = [$prefix . 'IEEE11iAuthenticationMode', 'PSKAuthentication', 'xsd:string'];
                        $params[] = [$prefix . 'BasicAuthenticationMode', 'None', 'xsd:string'];
                    } elseif ($values['beacon_type'] === 'None') {
                        $params[] = [$prefix . 'BasicAuthenticationMode', 'None', 'xsd:string'];
                    }
                }
                if (isset($values['wpa_cipher'])) {
                    $params[] = [$prefix . 'IEEE11iEncryptionModes', $values['wpa_cipher'], 'xsd:string'];
                    $params[] = [$prefix . 'WPAEncryptionModes', $values['wpa_cipher'], 'xsd:string'];
                }
                if (isset($values['password']) && trim((string) $values['password']) !== '') {
                    $pass = trim((string) $values['password']);
                    $params[] = [$prefix . 'KeyPassphrase', $pass, 'xsd:string'];
                    $params[] = [$prefix . 'PreSharedKey.1.PreSharedKey', $pass, 'xsd:string'];
                }

                if (count($params) > 0) {
                    $acsService->setParameterValues($acsDevice->serial_number, $params);
                    $acsService->refreshObject($acsDevice->serial_number, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}");
                }
            } elseif ($command === 'BlockHost') {
                return ['ok' => false, 'message' => 'MAC Filtering is not supported via TR-069 on this specific CPE firmware model.'];
            }

            return ['ok' => true, 'message' => 'Wi-Fi settings updated successfully! Command queued to router.', 'cmd' => $command];
        } catch (\Exception $e) {
            return ['ok' => false, 'message' => 'Failed to update router Wi-Fi: ' . $e->getMessage()];
        }
    }

    public function update(Request $request)
    {
        $subscriber = Auth::guard('subscriber')->user();
        $res = $this->executeWifiCommand(
            $subscriber,
            (string) $request->input('command'),
            $request->input('payload')
        );
        if (!$res['ok']) {
            return redirect()->back()->with('error', $res['message']);
        }
        return redirect()->back()->with([
            'success' => $res['message'],
            'cmd' => $res['cmd'] ?? $request->input('command'),
        ]);
    }

    public function testConnectivity(Request $request)
    {
        $subscriber = Auth::guard('subscriber')->user();
        $acsDevice = $this->getSubscriberAcsDevice($subscriber);

        if (!$acsDevice) {
            return back()->withErrors(['error' => 'Router not found or not linked to your account.']);
        }

        // Queue PingDiagnostics task on linked ACS CPE
        DB::table('acs_tasks')->insert([
            'device_id' => $acsDevice->id,
            'command' => 'PingDiagnostics',
            'value' => json_encode(['Host' => '8.8.8.8']),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            app(\App\Services\GenieAcsService::class)->refreshObject($acsDevice->serial_number, 'InternetGatewayDevice.WANDevice');
        } catch (\Exception $e) {
            // Non-fatal: task remains queued for next inform
        }

        $isOnline = strtolower((string) $acsDevice->status) === 'online';
        $status = $isOnline ? 'Connected & Online' : 'Offline / Unreachable';
        $color = $isOnline ? 'success' : 'danger';
        $msg = $isOnline
            ? "Router diagnostic test executed. Status: {$status}"
            : "Diagnostic queued, but router is currently {$status}. Check power or fiber connection.";

        return back()->with('test_result', [
            'status' => $status,
            'message' => $msg,
            'color' => $color
        ]);
    }
}
