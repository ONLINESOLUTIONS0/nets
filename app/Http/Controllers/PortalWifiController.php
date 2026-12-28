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

        // 3. By MAC address
        if (!$acsDevice && !empty($subscriber->mac_address)) {
            $cleanMac = strtolower(str_replace([':', '-'], '', $subscriber->mac_address));
            $acsDevice = AcsDevice::whereRaw("LOWER(REPLACE(REPLACE(mac_address, ':', ''), '-', '')) = ?", [$cleanMac])->first();
        }

        // 4. By IP address
        if (!$acsDevice && (!empty($subscriber->static_ip) || !empty($subscriber->public_ip))) {
            $ip = $subscriber->static_ip ?: $subscriber->public_ip;
            $acsDevice = AcsDevice::where('ip_address', $ip)->first();
        }

        // 5. By serial number (if pppoe_username or username matches serial_number)
        if (!$acsDevice && (!empty($subscriber->pppoe_username) || !empty($subscriber->username))) {
            $un = $subscriber->pppoe_username ?: $subscriber->username;
            $acsDevice = AcsDevice::where('serial_number', $un)->first();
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

                    $hostsNode = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.Hosts.Host');
                    if (is_array($hostsNode)) {
                        foreach ($hostsNode as $key => $host) {
                            if (is_array($host) && isset($host['MACAddress']) && !str_starts_with($key, '_')) {
                                $extracted['hosts'][] = [
                                    'mac' => data_get($host, 'MACAddress._value', 'N/A'),
                                    'ip' => data_get($host, 'IPAddress._value', 'N/A'),
                                    'name' => data_get($host, 'HostName._value', 'Unknown'),
                                    'active' => data_get($host, 'Active._value', '0'),
                                ];
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                // Ignore exceptions, $extracted stays empty
            }
        }

        return $extracted;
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

    public function executeWifiCommand($subscriber, string $command, ?string $payload): array
    {
        $acsDevice = $this->getSubscriberAcsDevice($subscriber);
        if (!$acsDevice) {
            return ['ok' => false, 'message' => 'Router not found or not linked to your account.'];
        }

        \DB::table('acs_tasks')->insert([
            'device_id' => $acsDevice->id,
            'command' => $command,
            'value' => $payload,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            if ($command === 'RefreshWiFi2G' || $command === 'RefreshWiFi5G') {
                $acsService->refreshObject($acsDevice->serial_number, "InternetGatewayDevice.LANDevice.1.WLANConfiguration");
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
