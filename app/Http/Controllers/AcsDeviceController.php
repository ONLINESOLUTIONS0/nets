<?php

namespace App\Http\Controllers;

use App\Models\AcsDevice;

use Illuminate\Http\Request;

class AcsDeviceController extends Controller
{

    public function index(Request $request)
    {
        $query = AcsDevice::with('subscriber');

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('serial_number', 'like', "%{$search}%")
                    ->orWhere('mac_address', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('model_name', 'like', "%{$search}%")
                    ->orWhere('manufacturer', 'like', "%{$search}%")
                    ->orWhereHas('subscriber', function ($sq) use ($search) {
                        $sq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $items = $query->orderByDesc('last_inform')->orderByDesc('id')->paginate(50);

        $stats = [
            'total' => AcsDevice::count(),
            'online' => AcsDevice::where('status', 'online')->count(),
            'offline' => AcsDevice::where('status', '!=', 'online')->orWhereNull('status')->count(),
        ];

        $acsSummary = app(\App\Services\GenieAcsService::class)->getOverviewSummary();

        return view('acs-devices.index', compact('items', 'stats', 'acsSummary'));
    }

    public function create()
    {
        return view('acs-devices.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'serial_number' => 'required|string|unique:acs_devices,serial_number',
            'mac_address' => 'nullable|string',
            'ip_address' => 'nullable|string',
            'manufacturer' => 'nullable|string',
            'model_name' => 'nullable|string',
            'software_version' => 'nullable|string',
            'status' => 'nullable|string',
        ]);

        AcsDevice::create($validated);
        return redirect()->route('acs-devices.index')->with('success', 'ACS Device added successfully.');
    }

    public function show(AcsDevice $acs_device)
    {
        $deviceData = null;
        $extracted = [
            'mac_address' => 'N/A',
            'wan_ip' => 'N/A',
            'lan_ip' => 'N/A',
            'pppoe_username' => 'N/A',
            'wifi_ssid' => 'N/A',
            'wifi_password' => 'N/A',
            'wifi_ssid_5g' => 'N/A',
            'wifi_password_5g' => 'N/A',
            'cpu_usage' => 'N/A',
            'memory_usage' => 'N/A',
            'optical_signal' => 'N/A',
            'uptime' => 'N/A',
            'dhcp_min' => 'N/A',
            'dhcp_max' => 'N/A',
            'dhcp_enabled' => 'N/A',
            'voip_user' => 'N/A',
            'voip_pass' => 'N/A',
            'optical_tx' => null,
            'optical_temp' => null,
            'ping_status' => 'N/A',
            'ping_host' => '',
            'ping_reps' => '4',
            'ping_success' => 'N/A',
            'ping_failure' => '0',
            'ping_min' => '0',
            'ping_avg' => 'N/A',
            'ping_max' => '0',
            'traceroute_status' => 'N/A',
            'traceroute_host' => '',
            'traceroute_time' => '0',
            'traceroute_hops' => [],
            'hosts' => [],
            'speedtest_status' => 'N/A',
            'speedtest_url' => '',
            'speedtest_bytes' => 0,
            'speedtest_speed' => 'N/A',
            'wifi_scan_status' => 'N/A',
            'wifi_neighbors' => [],
            'port_mappings' => [],
            'wan_connections' => []
        ];

        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            $deviceData = $acsService->getDeviceData($acs_device->serial_number);

            if ($deviceData) {
                // Find all WAN connections
                $wanDeviceNode = data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANConnectionDevice');
                if (is_array($wanDeviceNode)) {
                    foreach ($wanDeviceNode as $i => $connDevice) {
                        if (str_starts_with($i, '_'))
                            continue;

                        $vlan = data_get($connDevice, 'WANEthernetLinkConfig.X_BROADCOM_COM_VLANID._value')
                            ?? data_get($connDevice, 'X_CT-COM_WANGponLinkConfig.VLANIDMark._value')
                            ?? data_get($connDevice, 'WANGponLinkConfig.VLANIDMark._value')
                            ?? data_get($connDevice, 'X_HW_VLAN._value')
                            ?? '';

                        // IP Connections
                        $ipConns = data_get($connDevice, 'WANIPConnection');
                        if (is_array($ipConns)) {
                            foreach ($ipConns as $j => $ipConn) {
                                if (str_starts_with($j, '_'))
                                    continue;
                                $name = data_get($ipConn, 'Name._value');
                                if (empty($name))
                                    $name = "WAN Connection {$i}.{$j} (IP)";
                                $type = data_get($ipConn, 'AddressingType._value', 'DHCP');
                                $extracted['wan_connections'][] = [
                                    'path' => "WANConnectionDevice.{$i}.WANIPConnection.{$j}",
                                    'name' => $name,
                                    'vlan' => $vlan,
                                    'type' => $type,
                                    'enable' => data_get($ipConn, 'Enable._value', true),
                                    'channel_mode' => data_get($ipConn, 'ConnectionType._value', 'IP_Routed'),
                                    'nat_enabled' => data_get($ipConn, 'NATEnabled._value', true),
                                    'igmp_proxy' => data_get($ipConn, 'X_RTK_IGMPProxy._value', false),
                                    'service_type' => data_get($ipConn, 'X_RTK_ServiceType._value', 1),
                                    'supports_rtk' => is_array($ipConn) && (array_key_exists('X_RTK_IGMPProxy', $ipConn) || array_key_exists('X_RTK_ServiceType', $ipConn)),
                                    'ip' => data_get($ipConn, 'ExternalIPAddress._value', ''),
                                    'subnet' => data_get($ipConn, 'SubnetMask._value', ''),
                                    'gateway' => data_get($ipConn, 'DefaultGateway._value', ''),
                                    'dns' => data_get($ipConn, 'DNSServers._value', ''),
                                    'status' => data_get($ipConn, 'ConnectionStatus._value', '')
                                ];
                                if (data_get($ipConn, 'ExternalIPAddress._value') && data_get($ipConn, 'ExternalIPAddress._value') !== '0.0.0.0' && $extracted['wan_ip'] === 'N/A') {
                                    $extracted['wan_ip'] = data_get($ipConn, 'ExternalIPAddress._value');
                                    $extracted['mac_address'] = data_get($ipConn, 'MACAddress._value', 'N/A');
                                }
                            }
                        }

                        // PPP Connections
                        $pppConns = data_get($connDevice, 'WANPPPConnection');
                        if (is_array($pppConns)) {
                            foreach ($pppConns as $j => $pppConn) {
                                if (str_starts_with($j, '_'))
                                    continue;
                                $name = data_get($pppConn, 'Name._value');
                                if (empty($name))
                                    $name = "WAN Connection {$i}.{$j} (PPPoE)";
                                $extracted['wan_connections'][] = [
                                    'path' => "WANConnectionDevice.{$i}.WANPPPConnection.{$j}",
                                    'name' => $name,
                                    'vlan' => $vlan,
                                    'type' => 'PPPoE',
                                    'enable' => data_get($pppConn, 'Enable._value', true),
                                    'channel_mode' => data_get($pppConn, 'ConnectionType._value', 'IP_Routed'),
                                    'nat_enabled' => data_get($pppConn, 'NATEnabled._value', true),
                                    'igmp_proxy' => data_get($pppConn, 'X_RTK_IGMPProxy._value', false),
                                    'service_type' => data_get($pppConn, 'X_RTK_ServiceType._value', 1),
                                    'supports_rtk' => is_array($pppConn) && (array_key_exists('X_RTK_IGMPProxy', $pppConn) || array_key_exists('X_RTK_ServiceType', $pppConn)),
                                    'user' => data_get($pppConn, 'Username._value', ''),
                                    'pass' => data_get($pppConn, 'Password._value', ''),
                                    'ip' => data_get($pppConn, 'ExternalIPAddress._value', ''),
                                    'status' => data_get($pppConn, 'ConnectionStatus._value', '')
                                ];
                                if (data_get($pppConn, 'Username._value') && $extracted['pppoe_username'] === 'N/A') {
                                    $extracted['pppoe_username'] = data_get($pppConn, 'Username._value');
                                }
                                if (data_get($pppConn, 'ExternalIPAddress._value') && data_get($pppConn, 'ExternalIPAddress._value') !== '0.0.0.0' && $extracted['wan_ip'] === 'N/A') {
                                    $extracted['wan_ip'] = data_get($pppConn, 'ExternalIPAddress._value');
                                    $extracted['mac_address'] = data_get($pppConn, 'MACAddress._value', 'N/A');
                                }
                            }
                        }
                    }
                }

                // Fallbacks
                if ($extracted['wan_ip'] === 'N/A' && $acs_device->ip_address) {
                    $extracted['wan_ip'] = $acs_device->ip_address;
                }
                if ($extracted['mac_address'] === 'N/A' && $acs_device->mac_address) {
                    $extracted['mac_address'] = $acs_device->mac_address;
                }

                // Extract LAN IP
                $extracted['lan_ip'] = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.IPInterface.1.IPInterfaceIPAddress._value', 'N/A');

                // Extract WiFi 2.4G and 5G
                $extracted['wifi_2g'] = null;
                $extracted['wifi_5g'] = null;
                $extracted['wifi_2g_idx'] = null;
                $extracted['wifi_5g_idx'] = null;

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

                        $pass = data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.KeyPassphrase._value");
                        $passStr = ($pass === '' || $pass === null) ? 'N/A' : $pass;

                        $data = [
                            'idx' => $i,
                            'enable' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.Enable._value", '1'),
                            'ssid' => $ssid,
                            'hidden' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.SSIDAdvertisementEnabled._value", '1') === '0' ? '1' : '0',
                            'password' => $pass,
                            'standard' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.Standard._value", ''),
                            'channel' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.Channel._value", 'Auto'),
                            'power' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.TransmitPower._value", '100'),
                            'beacon_type' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.BeaconType._value", '11i'),
                            'wpa_cipher' => data_get($deviceData, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$i}.IEEE11iEncryptionModes._value", 'AESEncryption'),
                        ];

                        if (!$is_5g && ($extracted['wifi_2g'] === null || ($extracted['wifi_2g']['enable'] !== '1' && $data['enable'] === '1'))) {
                            $extracted['wifi_ssid'] = $ssid;
                            $extracted['wifi_password'] = $passStr;
                            $extracted['wifi_2g'] = $data;
                            $extracted['wifi_2g_idx'] = $i;
                        } elseif ($is_5g && ($extracted['wifi_5g'] === null || ($extracted['wifi_5g']['enable'] !== '1' && $data['enable'] === '1'))) {
                            $extracted['wifi_ssid_5g'] = $ssid;
                            $extracted['wifi_password_5g'] = $passStr;
                            $extracted['wifi_5g'] = $data;
                            $extracted['wifi_5g_idx'] = $i;
                        }
                    }
                }

                // Extract Hardware Stats
                $cpu = data_get($deviceData, 'InternetGatewayDevice.DeviceInfo.ProcessStatus.CPUUsage._value');
                $extracted['cpu_usage'] = $cpu !== null ? $cpu . '%' : 'N/A';

                $memTotal = (float) data_get($deviceData, 'InternetGatewayDevice.DeviceInfo.MemoryStatus.Total._value', 0);
                $memFree = data_get($deviceData, 'InternetGatewayDevice.DeviceInfo.MemoryStatus.Free._value');
                if ($memTotal > 0 && $memFree !== null) {
                    $extracted['memory_usage'] = round((($memTotal - (float) $memFree) / $memTotal) * 100) . '%';
                }

                $up = data_get($deviceData, 'InternetGatewayDevice.DeviceInfo.UpTime._value');
                if ($up !== null) {
                    $up = (int) $up;
                    $extracted['uptime'] = floor($up / 86400) . 'd ' . floor(($up % 86400) / 3600) . 'h';
                }

                // DHCP
                $extracted['dhcp_min'] = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.MinAddress._value', 'N/A');
                $extracted['dhcp_max'] = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.MaxAddress._value', 'N/A');
                $extracted['dhcp_enabled'] = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.DHCPServerEnable._value', 'N/A');

                // VOIP
                $extracted['voip_user'] = data_get($deviceData, 'InternetGatewayDevice.Services.VoiceService.1.VoiceProfile.1.Line.1.SIP.AuthUserName._value', 'N/A');
                $extracted['voip_pass'] = data_get($deviceData, 'InternetGatewayDevice.Services.VoiceService.1.VoiceProfile.1.Line.1.SIP.AuthPassword._value', 'N/A');

                // Calculate real-time online status based on _lastInform
                $lastInformString = data_get($deviceData, '_lastInform');
                if ($lastInformString) {
                    $lastInformTime = strtotime($lastInformString);
                    $isOffline = (time() - $lastInformTime > 600); // 10 minutes threshold

                    $newStatus = $isOffline ? 'offline' : 'online';
                    if ($acs_device->status !== $newStatus) {
                        $acs_device->status = $newStatus;
                        $acs_device->save();
                    }
                }

                // Optical & Diagnostics (shared with live diagnostics polling endpoint)
                $extracted = array_merge($extracted, $this->extractDiagnosticsAndOptical($acs_device, $deviceData));

                // Associated LAN & Wi-Fi Hosts (Hosts.Host + WLANConfiguration AssociatedDevice)
                $wifiCtrl = app(\App\Http\Controllers\PortalWifiController::class);
                $extracted['hosts'] = $wifiCtrl->enrichHostsWithBlockedState(
                    $acs_device->id,
                    $wifiCtrl->extractLanHostsFromDeviceData($deviceData)
                );

                // Port Mapping (scan all WANConnectionDevice PPP & IP connections)
                if (is_array($wanDeviceNode)) {
                    foreach ($wanDeviceNode as $i => $connDevice) {
                        if (str_starts_with((string) $i, '_') || !is_array($connDevice))
                            continue;
                        foreach (['WANPPPConnection', 'WANIPConnection'] as $connType) {
                            $conns = data_get($connDevice, $connType);
                            if (!is_array($conns))
                                continue;
                            foreach ($conns as $j => $conn) {
                                if (str_starts_with((string) $j, '_') || !is_array($conn))
                                    continue;
                                $pmList = data_get($conn, 'PortMapping');
                                if (!is_array($pmList))
                                    continue;
                                foreach ($pmList as $key => $pm) {
                                    if (is_array($pm) && isset($pm['ExternalPort']) && !str_starts_with((string) $key, '_')) {
                                        $extracted['port_mappings'][] = [
                                            'id' => $key,
                                            'enabled' => data_get($pm, 'PortMappingEnabled._value', '0'),
                                            'external' => data_get($pm, 'ExternalPort._value', 'N/A'),
                                            'internal' => data_get($pm, 'InternalPort._value', 'N/A'),
                                            'ip' => data_get($pm, 'InternalClient._value', 'N/A'),
                                            'protocol' => data_get($pm, 'PortMappingProtocol._value', 'TCP'),
                                            'description' => data_get($pm, 'PortMappingDescription._value', ''),
                                        ];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to get real data for device ' . $acs_device->serial_number . ': ' . $e->getMessage());
        }

        return view('acs-devices.show', compact('acs_device', 'deviceData', 'extracted'));
    }

    public function edit(AcsDevice $acs_device)
    {
        $subscribers = \App\Models\Subscriber::all();
        return view('acs-devices.edit', compact('acs_device', 'subscribers'));
    }

    public function update(Request $request, AcsDevice $acs_device)
    {
        $validated = $request->validate([
            'serial_number' => 'required|string|unique:acs_devices,serial_number,' . $acs_device->id,
            'mac_address' => 'nullable|string',
            'ip_address' => 'nullable|string',
            'manufacturer' => 'nullable|string',
            'model_name' => 'nullable|string',
            'software_version' => 'nullable|string',
            'status' => 'nullable|string',
            'subscriber_id' => 'nullable|exists:subscribers,id',
        ]);

        $newSubId = !empty($validated['subscriber_id']) ? (int) $validated['subscriber_id'] : null;
        $acs_device->update(collect($validated)->except('subscriber_id')->all());

        $provSvc = app(\App\Services\SubscriberRouterProvisioningService::class);
        $provRes = $provSvc->assignSubscriberToAcsDevice($acs_device->fresh(), $newSubId);
        $note    = $provSvc->formatResultNote($provRes);

        return redirect()->route('acs-devices.index')->with(
            'success',
            'ACS Device updated successfully.' . ($note !== '' ? " {$note}" : '')
        );
    }

    public function destroy(AcsDevice $acs_device)
    {
        $acs_device->delete();
        return redirect()->route('acs-devices.index')->with('success', 'ACS Device deleted successfully.');
    }

    public function reboot(AcsDevice $acs_device)
    {
        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            $acsService->reboot($acs_device->serial_number);
            $acs_device->update(['status' => 'rebooting']);
            return back()->with('success', 'Reboot command sent successfully to ACS.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reset(AcsDevice $acs_device)
    {
        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            $acsService->factoryReset($acs_device->serial_number);
            $acs_device->update(['status' => 'offline']);
            return back()->with('success', 'Factory reset command sent successfully to ACS.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function refresh(AcsDevice $acs_device)
    {
        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            $acsService->refreshObject($acs_device->serial_number, "");
            $acs_device->update([
                'status' => 'online',
                'last_inform' => now()
            ]);
            return back()->with('success', 'Device parameter sync requested successfully from ACS.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function sendCommand(Request $request, AcsDevice $acs_device)
    {
        $command = trim((string) $request->input('command', ''));
        $payload = $request->input('payload'); // Capture JSON payload

        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            $builtin = app(\App\Services\BuiltinAcsService::class);
            $taskId = null;
            $queuedResult = null;
            $customSuccess = null;

            if ($command === 'RefreshParams') {
                $queuedResult = $acsService->refreshObject($acs_device->serial_number, "");
            } elseif ($command === 'RefreshWiFi2G' || $command === 'RefreshWiFi5G') {
                $queuedResult = $acsService->refreshObject($acs_device->serial_number, "InternetGatewayDevice.LANDevice.1.WLANConfiguration");
            } elseif ($command === 'ChangeWiFi2G' || $command === 'ChangeWiFi5G') {
                $values = json_decode((string) $payload, true) ?: [];
                $idx = $values['idx'] ?? ($command === 'ChangeWiFi2G' ? '1' : '5');
                $params = [];
                $prefix = "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}.";

                if (isset($values['enable'])) {
                    $boolVal = in_array((string) $values['enable'], ['1', 'true', 1], true);
                    $params[] = [$prefix . 'Enable', $boolVal, 'xsd:boolean'];
                }
                if (isset($values['ssid']) && trim((string) $values['ssid']) !== '') {
                    $params[] = [$prefix . 'SSID', trim((string) $values['ssid']), 'xsd:string'];
                }
                if (isset($values['hidden'])) {
                    $boolHidden = in_array((string) $values['hidden'], ['1', 'true', 1], true) ? false : true;
                    $params[] = [$prefix . 'SSIDAdvertisementEnabled', $boolHidden, 'xsd:boolean'];
                }
                if (isset($values['standard'])) {
                    $params[] = [$prefix . 'Standard', $values['standard'], 'xsd:string'];
                }
                if (isset($values['channel'])) {
                    $params[] = [$prefix . 'Channel', (int) $values['channel'], 'xsd:unsignedInt'];
                }
                if (isset($values['power'])) {
                    $params[] = [$prefix . 'TransmitPower', (int) $values['power'], 'xsd:unsignedInt'];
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
                    $queuedResult = $acsService->setParameterValues($acs_device->serial_number, $params);
                    $acsService->refreshObject($acs_device->serial_number, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}");
                }
            } elseif ($command === 'BlockHost') {
                $values = json_decode((string) $payload, true) ?: [];
                $res = app(\App\Http\Controllers\PortalWifiController::class)->applyBlockHost($acs_device, $values);
                if (!$res['ok']) {
                    return redirect()->back()->with('error', $res['message']);
                }
                return redirect()->back()->with('success', $res['message']);
            } elseif ($command === 'BackupConfig') {
                return $this->backup($acs_device);
            } elseif ($command === 'UpdateLAN') {
                $values = json_decode((string) $payload, true) ?: [];
                if (!empty($values['ip'])) {
                    $params = [
                        ['InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.IPInterface.1.IPInterfaceIPAddress', $values['ip'], 'xsd:string']
                    ];
                    $queuedResult = $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'UpdateWAN') {
                $values = json_decode((string) $payload, true) ?: [];
                $type = $values['type'] ?? 'PPPoE';
                $path = trim((string) ($values['path'] ?? 'WANConnectionDevice.1.WANPPPConnection.1'));
                if (!preg_match('/^WANConnectionDevice\.\d+\.(WANPPPConnection|WANIPConnection)\.\d+$/', $path)) {
                    throw new \InvalidArgumentException('Invalid WAN connection path.');
                }
                $fullPath = 'InternetGatewayDevice.WANDevice.1.' . $path;
                $deviceData = $acsService->getDeviceData($acs_device->serial_number);
                $connNode = is_array($deviceData) ? data_get($deviceData, $fullPath) : null;
                $supportsRtkIgmp = is_array($connNode) && array_key_exists('X_RTK_IGMPProxy', $connNode);
                $supportsRtkService = is_array($connNode) && array_key_exists('X_RTK_ServiceType', $connNode);

                $params = [];
                if (isset($values['enable'])) {
                    $params[] = [$fullPath . '.Enable', in_array((string) $values['enable'], ['1', 'true'], true) ? '1' : '0', 'xsd:boolean'];
                }
                if (isset($values['channel_mode'])) {
                    $params[] = [$fullPath . '.ConnectionType', $values['channel_mode'], 'xsd:string'];
                }
                if (isset($values['napt'])) {
                    $params[] = [$fullPath . '.NATEnabled', $values['napt'] ? '1' : '0', 'xsd:boolean'];
                }
                if ($supportsRtkIgmp && isset($values['igmp'])) {
                    $params[] = [$fullPath . '.X_RTK_IGMPProxy', $values['igmp'] ? '1' : '0', 'xsd:boolean'];
                }
                if ($supportsRtkService && isset($values['service'])) {
                    $params[] = [$fullPath . '.X_RTK_ServiceType', (string) (int) $values['service'], 'xsd:int'];
                }

                if (isset($values['channel_mode']) && $values['channel_mode'] === 'IP_Routed') {
                    if ($type === 'PPPoE') {
                        $params[] = [$fullPath . '.Username', $values['pppoe_user'] ?? '', 'xsd:string'];
                        if (!empty($values['pppoe_pass'])) {
                            $params[] = [$fullPath . '.Password', $values['pppoe_pass'], 'xsd:string'];
                        }
                    } elseif ($type === 'Static') {
                        $params[] = [$fullPath . '.AddressingType', 'Static', 'xsd:string'];
                        $params[] = [$fullPath . '.ExternalIPAddress', $values['ip'] ?? '', 'xsd:string'];
                        $params[] = [$fullPath . '.SubnetMask', $values['subnet'] ?? '', 'xsd:string'];
                        $params[] = [$fullPath . '.DefaultGateway', $values['gateway'] ?? '', 'xsd:string'];
                        $params[] = [$fullPath . '.DNSServers', $values['dns'] ?? '', 'xsd:string'];
                    } elseif ($type === 'DHCP') {
                        $params[] = [$fullPath . '.AddressingType', 'DHCP', 'xsd:string'];
                    }
                }

                if (isset($values['vlan']) && $values['vlan'] !== '' && is_numeric($values['vlan'])) {
                    if (preg_match('/WANConnectionDevice\.(\d+)/', $path, $m)) {
                        $devIdx = $m[1];
                        $vlanParam = $this->detectWanVlanParam($acs_device, $deviceData, $devIdx);
                        $params[] = [$vlanParam, (string) (int) $values['vlan'], 'xsd:unsignedInt'];
                    }
                }

                if (count($params) > 0) {
                    $queuedResult = $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'AddWANConnection') {
                // Creates a new WANConnectionDevice tree
                $queuedResult = $acsService->addObject($acs_device->serial_number, 'InternetGatewayDevice.WANDevice.1.WANConnectionDevice');
            } elseif ($command === 'UpdatePPPoE') {
                $values = json_decode((string) $payload, true) ?: [];
                if (isset($values['username']) && isset($values['password'])) {
                    $params = [
                        ['InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Username', $values['username'], 'xsd:string'],
                        ['InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Password', $values['password'], 'xsd:string']
                    ];
                    $queuedResult = $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'FirmwareUpgrade') {
                $values = json_decode((string) $payload, true) ?: [];
                if (empty($values['url']) || !filter_var($values['url'], FILTER_VALIDATE_URL)) {
                    throw new \InvalidArgumentException('Please enter a valid HTTP/HTTPS firmware image URL.');
                }
                $queuedResult = $acsService->queueTask($acs_device->serial_number, 'download', [
                    'fileType' => '1 Firmware Upgrade Image',
                    'url' => $values['url']
                ]);
            } elseif ($command === 'UpdateDHCP') {
                $values = json_decode((string) $payload, true) ?: [];
                if (isset($values['enable'])) {
                    $enabled = $values['enable'] === '1' ? 'true' : 'false';
                    $params = [
                        ['InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.DHCPServerEnable', $enabled, 'xsd:boolean']
                    ];
                    if (!empty($values['min']) && !empty($values['max'])) {
                        $params[] = ['InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.MinAddress', $values['min'], 'xsd:string'];
                        $params[] = ['InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.MaxAddress', $values['max'], 'xsd:string'];
                    }
                    $queuedResult = $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'UpdateVOIP') {
                $values = json_decode((string) $payload, true) ?: [];
                if (isset($values['user']) && isset($values['pass'])) {
                    $params = [
                        ['InternetGatewayDevice.Services.VoiceService.1.VoiceProfile.1.Line.1.SIP.AuthUserName', $values['user'], 'xsd:string'],
                        ['InternetGatewayDevice.Services.VoiceService.1.VoiceProfile.1.Line.1.SIP.AuthPassword', $values['pass'], 'xsd:string']
                    ];
                    $queuedResult = $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'RunPing') {
                $values = json_decode((string) $payload, true) ?: [];
                $host = trim((string) ($values['host'] ?? ''));
                if ($host === '') {
                    throw new \InvalidArgumentException('Please enter a valid host or IP address for Ping.');
                }
                $count = max(1, min(20, (int) ($values['count'] ?? 4)));
                $queuedResult = $builtin->queueAcsTask($acs_device->serial_number, 'RunPing', array_filter([
                    'host' => $host,
                    'count' => $count,
                    'interface' => !empty($values['interface']) ? (string) $values['interface'] : null,
                ], static fn ($v) => $v !== null));
            } elseif ($command === 'RunTraceRoute') {
                $values = json_decode((string) $payload, true) ?: [];
                $host = trim((string) ($values['host'] ?? ''));
                if ($host === '') {
                    throw new \InvalidArgumentException('Please enter a valid host or IP address for TraceRoute.');
                }
                $queuedResult = $builtin->queueAcsTask($acs_device->serial_number, 'RunTraceRoute', array_filter([
                    'host' => $host,
                    'interface' => !empty($values['interface']) ? (string) $values['interface'] : null,
                ], static fn ($v) => $v !== null));
            } elseif ($command === 'RunSpeedTest') {
                $values = json_decode((string) $payload, true) ?: [];
                $url = trim((string) ($values['url'] ?? ''));
                if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
                    throw new \InvalidArgumentException('Please enter a valid HTTP/HTTPS download test URL.');
                }
                $params = [
                    ['InternetGatewayDevice.DownloadDiagnostics.DownloadURL', $url, 'xsd:string'],
                    ['InternetGatewayDevice.DownloadDiagnostics.DiagnosticsState', 'Requested', 'xsd:string']
                ];
                $queuedResult = $acsService->setParameterValues($acs_device->serial_number, $params);
            } elseif ($command === 'RunWifiScan') {
                $diagBase = $this->wifiNeighborBasePath($acs_device);
                $params = [
                    [$diagBase . '.DiagnosticsState', 'Requested', 'xsd:string']
                ];
                $queuedResult = $acsService->setParameterValues($acs_device->serial_number, $params);
            } elseif ($command === 'RefreshWifiScan') {
                $diagBase = $this->wifiNeighborBasePath($acs_device);
                $queuedResult = $acsService->refreshObject($acs_device->serial_number, $diagBase . '.');
            } elseif ($command === 'DeletePortMapping') {
                $values = json_decode((string) $payload, true) ?: [];
                if (isset($values['id'])) {
                    $queuedResult = $acsService->queueTask($acs_device->serial_number, 'deleteObject', [
                        'objectName' => 'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.PortMapping.' . $values['id']
                    ]);
                }
            } elseif ($command === 'RefreshPing') {
                $queuedResult = $acsService->refreshObject($acs_device->serial_number, 'InternetGatewayDevice.IPPingDiagnostics.');
            } elseif ($command === 'RefreshTraceRoute') {
                $queuedResult = $acsService->refreshObject($acs_device->serial_number, 'InternetGatewayDevice.TraceRouteDiagnostics.');
            } elseif ($command === 'RefreshSpeedTest') {
                $queuedResult = $acsService->refreshObject($acs_device->serial_number, 'InternetGatewayDevice.DownloadDiagnostics.');
            } elseif (strtolower($command) === 'ztp') {
                $queuedResult = $builtin->queueAcsTask($acs_device->serial_number, 'ztp');
                $customSuccess = 'Zero-Touch Provisioning (ZTP) configuration queued.';
            } elseif ($command === 'setParameterValues') {
                $values = json_decode((string) $payload, true);
                if (is_array($values)) {
                    $queuedResult = $acsService->setParameterValues($acs_device->serial_number, $values);
                } else {
                    throw new \Exception("Invalid JSON payload for setParameterValues.");
                }
            } else {
                // Generic queue task
                $queuedResult = $acsService->queueTask($acs_device->serial_number, $command);
            }

            if (is_array($queuedResult) && !empty($queuedResult['task_id'])) {
                $taskId = (int) $queuedResult['task_id'];
            } else {
                $taskId = \Illuminate\Support\Facades\DB::table('acs_tasks')
                    ->where('device_id', $acs_device->id)
                    ->max('id');
            }

            $cr = $builtin->triggerConnectionRequest($acs_device);
            $crSent = (bool) ($cr['sent'] ?? false);
            $crNote = $crSent
                ? 'Connection Request HTTP ' . ($cr['status'] ?? 200) . ' sent (running now).'
                : 'Waiting for next Periodic Inform (' . ($cr['reason'] ?? ($cr['error'] ?? 'CR unreachable')) . ').';

            $message = ($customSuccess ?? "Command '{$command}' queued on ACS.") . ' ' . $crNote;

            $diagMeta = [
                'RunPing' => ['tab' => 'ping', 'label' => 'ICMP Ping Diagnostic'],
                'RefreshPing' => ['tab' => 'ping', 'label' => 'Refresh Ping Results'],
                'RunTraceRoute' => ['tab' => 'traceroute', 'label' => 'TraceRoute Diagnostic'],
                'RefreshTraceRoute' => ['tab' => 'traceroute', 'label' => 'Refresh TraceRoute Results'],
                'RunSpeedTest' => ['tab' => 'speedtest', 'label' => 'Download Speed Test'],
                'RefreshSpeedTest' => ['tab' => 'speedtest', 'label' => 'Refresh Speed Test Results'],
                'RunWifiScan' => ['tab' => 'neighboring', 'label' => 'Neighboring Wi-Fi Scan'],
                'RefreshWifiScan' => ['tab' => 'neighboring', 'label' => 'Refresh Neighboring Wi-Fi'],
            ];

            $redirect = back()->with('success', $message);
            if (isset($diagMeta[$command])) {
                $redirect->with('active_diag', [
                    'tab' => $diagMeta[$command]['tab'],
                    'cmd' => $command,
                    'label' => $diagMeta[$command]['label'],
                    'task_id' => $taskId,
                    'cr_sent' => $crSent,
                    'cr_status' => $cr['status'] ?? null,
                    'cr_reason' => $cr['reason'] ?? ($cr['error'] ?? null),
                    'started_at' => now()->toIso8601String(),
                ]);
            }

            return $redirect;
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Poll queued diagnostic task status and fresh TR-069 diagnostic metrics as JSON.
     */
    public function diagnosticsStatus(Request $request, AcsDevice $acs_device)
    {
        $taskId = $request->integer('task_id') ?: null;
        $diag = trim((string) $request->input('diag', ''));
        $nudge = $request->boolean('nudge');

        $task = $taskId
            ? \Illuminate\Support\Facades\DB::table('acs_tasks')
                ->where('id', $taskId)
                ->where('device_id', $acs_device->id)
                ->first()
            : \Illuminate\Support\Facades\DB::table('acs_tasks')
                ->where('device_id', $acs_device->id)
                ->orderByDesc('id')
                ->first();

        $followUpTask = null;
        if ($task) {
            $followUpTask = \Illuminate\Support\Facades\DB::table('acs_tasks')
                ->where('device_id', $acs_device->id)
                ->where('id', '>', $task->id)
                ->whereIn('command', ['GetParameterValues', 'getParameterValues', 'get_values'])
                ->orderByDesc('id')
                ->first();
        }

        $acsService = app(\App\Services\GenieAcsService::class);
        $builtin = app(\App\Services\BuiltinAcsService::class);
        $deviceData = $acsService->getDeviceData($acs_device->serial_number);
        $diagData = $this->extractDiagnosticsAndOptical($acs_device, $deviceData);

        $stateKeyMap = [
            'ping' => 'ping_status',
            'traceroute' => 'traceroute_status',
            'speedtest' => 'speedtest_status',
            'neighboring' => 'wifi_scan_status',
        ];
        $diagObjectMap = [
            'ping' => 'InternetGatewayDevice.IPPingDiagnostics.',
            'traceroute' => 'InternetGatewayDevice.TraceRouteDiagnostics.',
            'speedtest' => 'InternetGatewayDevice.DownloadDiagnostics.',
            'neighboring' => $this->wifiNeighborBasePath($acs_device, $deviceData) . '.',
        ];

        $currentState = isset($stateKeyMap[$diag]) ? (string) ($diagData[$stateKeyMap[$diag]] ?? 'None') : 'None';

        // If the SetParameterValues task finished cleanly, wait for any automatic refresh task;
        // if no refresh is queued yet and the CPE still reports Requested/None, queue one follow-up refresh.
        if ($task && $task->status === 'completed' && isset($diagObjectMap[$diag]) && in_array($currentState, ['Requested', 'None', 'N/A', ''], true)) {
            $followUpCount = \Illuminate\Support\Facades\DB::table('acs_tasks')
                ->where('device_id', $acs_device->id)
                ->where('id', '>', $task->id)
                ->whereIn('command', ['GetParameterValues', 'getParameterValues', 'get_values'])
                ->count();
            $followUpBusy = $followUpTask && in_array($followUpTask->status, ['pending', 'processing'], true);

            if (!$followUpBusy && $followUpCount < 2) {
                $queuedFollowUp = $builtin->queueAcsTask($acs_device->serial_number, 'getParameterValues', [
                    'parameterNames' => [$diagObjectMap[$diag]],
                ]);
                if (!empty($queuedFollowUp['task_id'])) {
                    $followUpTask = \Illuminate\Support\Facades\DB::table('acs_tasks')
                        ->where('id', (int) $queuedFollowUp['task_id'])
                        ->first();
                }
                $builtin->triggerConnectionRequest($acs_device);
            }
        } elseif ($nudge && (($task && in_array($task->status, ['pending', 'processing'], true)) || ($followUpTask && in_array($followUpTask->status, ['pending', 'processing'], true)))) {
            $builtin->triggerConnectionRequest($acs_device);
        }

        $taskFinished = !$task || in_array($task->status, ['completed', 'failed', 'cancelled'], true);
        $followUpFinished = !$followUpTask || in_array($followUpTask->status, ['completed', 'failed', 'cancelled'], true);
        $hasTerminalDiagState = !isset($stateKeyMap[$diag]) || !in_array($currentState, ['Requested', 'None', 'N/A', ''], true);
        $failed = ($task && $task->status === 'failed') || ($followUpTask && $followUpTask->status === 'failed');
        $ready = $failed || ($taskFinished && $followUpFinished && $hasTerminalDiagState);

        $taskError = ($task && $task->status === 'failed') ? ($task->parameter ?? null) : null;
        $followUpError = ($followUpTask && $followUpTask->status === 'failed') ? ($followUpTask->parameter ?? null) : null;

        return response()->json([
            'ok' => true,
            'task_id' => $task?->id,
            'task_status' => $task?->status ?? 'unknown',
            'task_error' => $taskError ?: $followUpError,
            'followup_task_id' => $followUpTask?->id,
            'followup_status' => $followUpTask?->status,
            'diag_state' => $currentState,
            'ready' => $ready,
            'failed' => $failed,
            'last_inform' => is_array($deviceData) ? data_get($deviceData, '_lastInform') : null,
            'data' => $diagData,
        ]);
    }

    /**
     * Download a JSON configuration and parameter snapshot for this CPE.
     */
    public function backup(AcsDevice $acs_device)
    {
        $acsService = app(\App\Services\GenieAcsService::class);
        $builtin = app(\App\Services\BuiltinAcsService::class);
        $deviceData = $acsService->getDeviceData($acs_device->serial_number);
        $extracted = $this->extractDiagnosticsAndOptical($acs_device, $deviceData);
        $parameters = $builtin->flatParameters($acs_device->id);

        $snapshot = [
            'exported_at' => now()->toIso8601String(),
            'device' => [
                'id' => $acs_device->id,
                'serial_number' => $acs_device->serial_number,
                'manufacturer' => $acs_device->manufacturer,
                'model_name' => $acs_device->model_name,
                'software_version' => $acs_device->software_version,
                'ip_address' => $acs_device->ip_address,
                'mac_address' => $acs_device->mac_address,
                'status' => $acs_device->status,
                'last_inform' => optional($acs_device->last_inform)->toIso8601String(),
            ],
            'diagnostics_and_optical' => $extracted,
            'parameter_count' => count($parameters),
            'parameters' => $parameters,
        ];

        $safeSerial = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $acs_device->serial_number) ?: ('device_' . $acs_device->id);
        $filename = 'acs-backup-' . $safeSerial . '-' . now()->format('Ymd-His') . '.json';

        return response()->streamDownload(function () use ($snapshot) {
            echo json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=utf-8',
        ]);
    }

    /**
     * Extract optical telemetry and TR-069 diagnostic results from cached/normalized device data.
     */
    protected function extractDiagnosticsAndOptical(AcsDevice $acs_device, ?array $deviceData): array
    {
        $deviceData = is_array($deviceData) ? $deviceData : [];

        // Optical RX/TX/Temp across Nokia (X_ALU_OntOpticalParam), Huawei, ZTE, Realtek, Broadcom
        $opt = data_get($deviceData, 'InternetGatewayDevice.X_ALU_OntOpticalParam.RXPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANPONInterfaceConfig.RXPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANGPONInterfaceConfig.RXPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.X_HW_GponInterfaceConfig.RXPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.X_CT-COM_GponInterfaceConfig.RXPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANPONInterfaceConfig.OpticalSignalLevel._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANDSLInterfaceConfig.X_BROADCOM_COM_RxPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANDSLDiagnostics.RxPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANDSLInterfaceConfig.UpstreamAttenuation._value');

        $optTx = data_get($deviceData, 'InternetGatewayDevice.X_ALU_OntOpticalParam.TXPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANPONInterfaceConfig.TXPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANGPONInterfaceConfig.TXPower._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.X_HW_GponInterfaceConfig.TXPower._value');

        $optTemp = data_get($deviceData, 'InternetGatewayDevice.X_ALU_OntOpticalParam.TransceiverTemperature._value')
            ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.X_HW_GponInterfaceConfig.TransceiverTemperature._value');

        $opticalSource = $opt !== null ? 'acs' : null;
        if ($opt === null) {
            $serialUpper = strtoupper((string) $acs_device->serial_number);
            $onu = \App\Models\OltDiscoveredOnu::where('removal_pending', false)
                ->whereRaw('UPPER(serial_number) = ?', [$serialUpper])
                ->orderByDesc('updated_at')
                ->first();
            if (!$onu && $acs_device->subscriber_id) {
                $onu = \App\Models\OltDiscoveredOnu::where('removal_pending', false)
                    ->where('subscriber_id', $acs_device->subscriber_id)
                    ->orderByDesc('updated_at')
                    ->first();
            }
            if ($onu && $onu->rx_power !== null) {
                $opt = (string) $onu->rx_power;
                $opticalSource = 'olt';
                $optTx ??= $onu->tx_power;
                $optTemp ??= $onu->ont_temperature;
            }
        }

        $opticalSignal = 'N/A';
        if ($opt !== null && $opt !== '') {
            $opticalSignal = $opticalSource === 'olt' ? ($opt . ' dBm (OLT)') : ($opt . ' dBm');
        }

        // Ping Diagnostics (TR-098 / TR-181 aliased)
        $pingNode = data_get($deviceData, 'InternetGatewayDevice.IPPingDiagnostics', []);
        $pingStatus = data_get($pingNode, 'DiagnosticsState._value', 'None');
        $pingHost = data_get($pingNode, 'Host._value', '');
        $pingReps = data_get($pingNode, 'NumberOfRepetitions._value', '4');
        $pingSuccess = data_get($pingNode, 'SuccessCount._value', '0');
        $pingFailure = data_get($pingNode, 'FailureCount._value', '0');
        $pingMin = data_get($pingNode, 'MinimumResponseTime._value', '0');
        $pingAvg = data_get($pingNode, 'AverageResponseTime._value', '0');
        $pingMax = data_get($pingNode, 'MaximumResponseTime._value', '0');

        // TraceRoute Diagnostics + RouteHops table
        $traceNode = data_get($deviceData, 'InternetGatewayDevice.TraceRouteDiagnostics', []);
        $traceStatus = data_get($traceNode, 'DiagnosticsState._value', 'None');
        $traceHost = data_get($traceNode, 'Host._value', '');
        $traceTime = data_get($traceNode, 'ResponseTime._value', '0');
        $traceHops = [];
        $rawHops = data_get($traceNode, 'RouteHops');
        if (is_array($rawHops)) {
            $sortedKeys = array_filter(array_keys($rawHops), static fn ($k) => !str_starts_with((string) $k, '_') && is_numeric($k));
            usort($sortedKeys, static fn ($a, $b) => (int) $a <=> (int) $b);
            foreach ($sortedKeys as $key) {
                $hop = $rawHops[$key];
                if (!is_array($hop) || (!isset($hop['HopHost']) && !isset($hop['HopHostAddress']) && !isset($hop['HopRTTimes']))) {
                    continue;
                }
                $traceHops[] = [
                    'hop' => (int) $key,
                    'host' => (string) data_get($hop, 'HopHost._value', ''),
                    'ip' => (string) data_get($hop, 'HopHostAddress._value', ''),
                    'error' => (string) data_get($hop, 'HopErrorCode._value', '0'),
                    'rtt' => (string) data_get($hop, 'HopRTTimes._value', ''),
                ];
            }
        }

        // Speed Test (TR-143 DownloadDiagnostics)
        $dlNode = data_get($deviceData, 'InternetGatewayDevice.DownloadDiagnostics', []);
        $speedStatus = data_get($dlNode, 'DiagnosticsState._value', 'None');
        $speedUrl = data_get($dlNode, 'DownloadURL._value', '');
        $bytes = (int) data_get($dlNode, 'TestBytesReceived._value', 0);
        $bom = data_get($dlNode, 'BOMTime._value');
        $eom = data_get($dlNode, 'EOMTime._value');
        $speedMbps = 'N/A';
        if ($bom && $eom && $bytes > 0) {
            try {
                $t1 = (float) (new \DateTimeImmutable((string) $bom))->format('U.u');
                $t2 = (float) (new \DateTimeImmutable((string) $eom))->format('U.u');
                $diff = $t2 - $t1;
                if ($diff <= 0) {
                    $diff = (float) (strtotime((string) $eom) - strtotime((string) $bom));
                }
                if ($diff > 0) {
                    $speedMbps = round(($bytes * 8) / ($diff * 1000000), 2) . ' Mbps';
                }
            } catch (\Throwable $e) {
                $diff = strtotime((string) $eom) - strtotime((string) $bom);
                if ($diff > 0) {
                    $speedMbps = round(($bytes * 8) / ($diff * 1000000), 2) . ' Mbps';
                }
            }
        }

        // Neighboring Wi-Fi (Nokia X_ALU-COM_NeighboringWiFiDiagnostic or standard WLANConfiguration.1.NeighboringWiFiDiagnostic)
        $aluNeigh = data_get($deviceData, 'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic');
        $stdNeigh = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.NeighboringWiFiDiagnostic');
        $neighNode = null;
        if (is_array($aluNeigh) && (!empty(data_get($aluNeigh, 'Result')) || !in_array((string) data_get($aluNeigh, 'DiagnosticsState._value', 'None'), ['None', ''], true))) {
            $neighNode = $aluNeigh;
        } elseif (is_array($stdNeigh) && (!empty(data_get($stdNeigh, 'Result')) || !in_array((string) data_get($stdNeigh, 'DiagnosticsState._value', 'None'), ['None', ''], true))) {
            $neighNode = $stdNeigh;
        } else {
            $neighNode = is_array($aluNeigh) ? $aluNeigh : (is_array($stdNeigh) ? $stdNeigh : []);
        }

        $wifiScanStatus = data_get($neighNode, 'DiagnosticsState._value', 'None');
        $wifiNeighbors = [];
        $neighborsNode = data_get($neighNode, 'Result');
        if (is_array($neighborsNode)) {
            foreach ($neighborsNode as $key => $neighbor) {
                if (is_array($neighbor) && isset($neighbor['SSID']) && !str_starts_with((string) $key, '_')) {
                    $wifiNeighbors[] = [
                        'ssid' => data_get($neighbor, 'SSID._value', 'Hidden'),
                        'bssid' => data_get($neighbor, 'BSSID._value', 'N/A'),
                        'channel' => data_get($neighbor, 'Channel._value', 'N/A'),
                        'signal' => data_get($neighbor, 'SignalStrength._value', 'N/A'),
                        'band' => data_get($neighbor, 'OperatingFrequencyBand._value', data_get($neighbor, 'Band._value', '')),
                        'security' => data_get($neighbor, 'SecurityModeEnabled._value', ''),
                    ];
                }
            }
        }

        return [
            'optical_signal' => $opticalSignal,
            'optical_tx' => $optTx !== null && $optTx !== '' ? (string) $optTx : null,
            'optical_temp' => $optTemp !== null && $optTemp !== '' ? (string) $optTemp : null,
            'ping_status' => (string) $pingStatus,
            'ping_host' => (string) $pingHost,
            'ping_reps' => (string) $pingReps,
            'ping_success' => (string) $pingSuccess,
            'ping_failure' => (string) $pingFailure,
            'ping_min' => (string) $pingMin,
            'ping_avg' => (string) $pingAvg,
            'ping_max' => (string) $pingMax,
            'traceroute_status' => (string) $traceStatus,
            'traceroute_host' => (string) $traceHost,
            'traceroute_time' => (string) $traceTime,
            'traceroute_hops' => $traceHops,
            'speedtest_status' => (string) $speedStatus,
            'speedtest_url' => (string) $speedUrl,
            'speedtest_bytes' => $bytes,
            'speedtest_speed' => $speedMbps,
            'wifi_scan_status' => (string) $wifiScanStatus,
            'wifi_neighbors' => $wifiNeighbors,
        ];
    }

    protected function wifiNeighborBasePath(AcsDevice $acs_device, ?array $deviceData = null): string
    {
        if (is_array($deviceData) && is_array(data_get($deviceData, 'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic'))) {
            return 'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic';
        }
        $hasAluParam = \Illuminate\Support\Facades\DB::table('acs_parameters')
            ->where('device_id', $acs_device->id)
            ->where('parameter', 'like', 'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic.%')
            ->exists();
        if ($hasAluParam) {
            return 'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic';
        }
        $serial = strtoupper((string) $acs_device->serial_number);
        $mfg = strtoupper((string) $acs_device->manufacturer);
        if (str_starts_with($serial, 'ALCL') || str_contains($mfg, 'ALCATEL') || str_contains($mfg, 'NOKIA')) {
            return 'InternetGatewayDevice.X_ALU-COM_NeighboringWiFiDiagnostic';
        }
        return 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.NeighboringWiFiDiagnostic';
    }

    protected function detectWanVlanParam(AcsDevice $acs_device, ?array $deviceData, string $devIdx): string
    {
        $connDevPrefix = "InternetGatewayDevice.WANDevice.1.WANConnectionDevice.{$devIdx}.";
        $candidates = [
            'X_CT-COM_WANGponLinkConfig.VLANIDMark',
            'WANGponLinkConfig.VLANIDMark',
            'WANEthernetLinkConfig.X_BROADCOM_COM_VLANID',
            'X_HW_VLAN',
        ];
        if (is_array($deviceData)) {
            foreach ($candidates as $cand) {
                if (data_get($deviceData, $connDevPrefix . $cand) !== null) {
                    return $connDevPrefix . $cand;
                }
            }
        }
        $serial = strtoupper((string) $acs_device->serial_number);
        $mfg = strtoupper((string) $acs_device->manufacturer);
        if (str_starts_with($serial, 'ALCL') || str_contains($mfg, 'ALCATEL') || str_contains($mfg, 'NOKIA')) {
            return $connDevPrefix . 'X_CT-COM_WANGponLinkConfig.VLANIDMark';
        }
        return $connDevPrefix . 'WANEthernetLinkConfig.X_BROADCOM_COM_VLANID';
    }

    public function syncFromAcs()
    {
        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            $devices = $acsService->getDevices();

            $count = 0;
            $skipped = 0;
            $linked = 0;
            $ignoredManufacturers = ['discoveryservice', 'probe', 'poc', 'acme networks', 'probetest'];

            if (is_array($devices)) {
                foreach ($devices as $device) {
                    $serial = trim((string) ($device['_deviceId']['_SerialNumber'] ?? ''));
                    $manufacturer = trim((string) ($device['_deviceId']['_Manufacturer'] ?? ''));

                    // Skip scanner bots, PoC probes, and malformed/injection serial numbers
                    if (
                        $serial === ''
                        || !preg_match('/^[A-Za-z0-9._-]+$/', $serial)
                        || in_array(strtolower($manufacturer), $ignoredManufacturers, true)
                    ) {
                        $skipped++;
                        continue;
                    }

                    $t = $acsService->extractTelemetry($device);
                    $existing = AcsDevice::where('serial_number', $serial)->first();

                    $payload = [
                        'mac_address' => $t['mac'] ?? $existing?->mac_address,
                        'manufacturer' => $t['manufacturer'] !== 'Unknown' ? $t['manufacturer'] : ($manufacturer ?: null),
                        'model_name' => $t['model'] ?: ($device['_deviceId']['_ProductClass'] ?? null),
                        'software_version' => $t['sw_version'] ?? $existing?->software_version,
                        'ip_address' => $t['wan_ip'] ?? $existing?->ip_address,
                        'status' => $t['online'] ? 'online' : 'offline',
                        'last_inform' => $t['last_inform'] ? \Carbon\Carbon::parse($t['last_inform']) : now(),
                    ];

                    if (empty($existing?->subscriber_id)) {
                        $matchedSubId = $this->matchSubscriberId($t['pppoe_user'], $t['mac'], $t['wan_ip']);
                        if ($matchedSubId) {
                            $payload['subscriber_id'] = $matchedSubId;
                            $linked++;
                        }
                    }

                    AcsDevice::updateOrCreate(['serial_number' => $serial], $payload);
                    $count++;
                }
            }

            // Clean up previously imported unassigned scanner/malformed entries
            AcsDevice::whereNull('subscriber_id')
                ->where(function ($q) {
                    $q->whereIn(\DB::raw('LOWER(COALESCE(manufacturer, ""))'), ['discoveryservice', 'probe', 'poc', 'acme networks', 'probetest'])
                        ->orWhere('serial_number', 'like', '% %')
                        ->orWhere('serial_number', 'like', '%|%');
                })
                ->delete();

            return back()->with('success', "Synced {$count} valid CPE(s) from Built-in ACS (auto-linked {$linked} subscriber(s), filtered {$skipped} scanner/probe entries).");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Find a Subscriber ID matching PPPoE username, MAC address, or static WAN IP.
     */
    protected function matchSubscriberId(?string $pppoeUser, ?string $mac, ?string $ip): ?int
    {
        if ($pppoeUser) {
            $sub = \App\Models\Subscriber::where('pppoe_username', $pppoeUser)
                ->orWhere('username', $pppoeUser)
                ->first(['id']);
            if ($sub) {
                return (int) $sub->id;
            }
        }

        if ($mac) {
            $normMac = strtoupper(str_replace(['-', '.'], ':', trim($mac)));
            $sub = \App\Models\Subscriber::whereRaw('UPPER(REPLACE(COALESCE(mac_address, ""), "-", ":")) = ?', [$normMac])->first(['id']);
            if ($sub) {
                return (int) $sub->id;
            }
        }

        if ($ip && $ip !== '0.0.0.0') {
            $sub = \App\Models\Subscriber::where('static_ip', $ip)
                ->orWhere('public_ip', $ip)
                ->first(['id']);
            if ($sub) {
                return (int) $sub->id;
            }
        }

        return null;
    }

    public function autoLinkSubscribers()
    {
        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            $telemetryBySerial = [];
            try {
                foreach ($acsService->getDevices() as $dev) {
                    $t = $acsService->extractTelemetry($dev);
                    if (!empty($t['serial'])) {
                        $telemetryBySerial[$t['serial']] = $t;
                    }
                }
            } catch (\Throwable $e) {
                // Continue with DB fields if built-in ACS summary fetch fails
            }

            $builtinAcs = app(\App\Services\BuiltinAcsService::class);
            $provSvc    = app(\App\Services\SubscriberRouterProvisioningService::class);
            $unassigned = AcsDevice::whereNull('subscriber_id')->get();
            $linked = 0;
            $provisioned = 0;
            foreach ($unassigned as $cpe) {
                $matchedSubId = $builtinAcs->syncAndAutoLinkDevice($cpe);
                if ($matchedSubId) {
                    $res = $provSvc->assignSubscriberToAcsDevice($cpe->fresh(), (int) $matchedSubId, false, true);
                    if (!empty($res['provision']['queued'])) {
                        $provisioned++;
                    }
                    $linked++;
                    continue;
                }
                $t = $telemetryBySerial[$cpe->serial_number] ?? null;
                $subId = $this->matchSubscriberId(
                    $t['pppoe_user'] ?? null,
                    $t['mac'] ?? $cpe->mac_address,
                    $t['wan_ip'] ?? $cpe->ip_address
                );
                if ($subId) {
                    $sub = \App\Models\Subscriber::find($subId);
                    if ($sub && $provSvc->shouldPreventStaleMacTakeover($sub, (string) $cpe->serial_number)) {
                        continue;
                    }
                    $res = $provSvc->assignSubscriberToAcsDevice($cpe->fresh(), (int) $subId, false, true);
                    if (!empty($res['provision']['queued'])) {
                        $provisioned++;
                    }
                    $linked++;
                }
            }

            return back()->with('success', "Auto-linking complete: matched {$linked} unassigned CPE(s) to subscribers ({$provisioned} auto-provisioned).");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:refresh,reboot,delete',
            'device_ids' => 'required|array|min:1',
            'device_ids.*' => 'integer|exists:acs_devices,id',
        ]);

        $devices = AcsDevice::whereIn('id', $validated['device_ids'])->get();
        $acsService = app(\App\Services\GenieAcsService::class);
        $ok = 0;
        $errors = [];

        foreach ($devices as $cpe) {
            try {
                if ($validated['action'] === 'refresh') {
                    $acsService->refreshObject($cpe->serial_number, '');
                } elseif ($validated['action'] === 'reboot') {
                    $acsService->reboot($cpe->serial_number);
                    $cpe->update(['status' => 'rebooting']);
                } elseif ($validated['action'] === 'delete') {
                    $cpe->delete();
                }
                $ok++;
            } catch (\Throwable $e) {
                $errors[] = "{$cpe->serial_number}: {$e->getMessage()}";
            }
        }

        if ($ok > 0 && empty($errors)) {
            return back()->with('success', ucfirst($validated['action']) . " queued/applied for {$ok} CPE(s).");
        }
        if ($ok > 0) {
            return back()->with('success', ucfirst($validated['action']) . " succeeded for {$ok} CPE(s). Partial errors: " . implode('; ', array_slice($errors, 0, 3)));
        }
        return back()->with('error', 'Bulk action failed: ' . implode('; ', array_slice($errors, 0, 3)));
    }

    public function quickWifi(Request $request, AcsDevice $acs_device)
    {
        $validated = $request->validate([
            'ssid' => 'required|string|max:32',
            'password' => 'nullable|string|min:8|max:63',
            'wlan_idx' => 'nullable|integer|min:1|max:8',
        ]);

        $idx = $validated['wlan_idx'] ?? null;
        if ($idx === null) {
            $wifi = app(\App\Http\Controllers\PortalWifiController::class)->loadWifiDetails($acs_device);
            $idx = $wifi['wifi_2g_idx'] ?? 1;
        }
        $prefix = "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}.";
        $params = [
            [$prefix . 'Enable', true, 'xsd:boolean'],
            [$prefix . 'SSID', trim($validated['ssid']), 'xsd:string'],
        ];

        if (!empty($validated['password'])) {
            $pass = trim($validated['password']);
            $params[] = [$prefix . 'KeyPassphrase', $pass, 'xsd:string'];
            $params[] = [$prefix . 'PreSharedKey.1.PreSharedKey', $pass, 'xsd:string'];
        }

        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            $acsService->setParameterValues($acs_device->serial_number, $params);
            $acsService->refreshObject($acs_device->serial_number, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}");
            return back()->with('success', "Wi-Fi update queued for {$acs_device->serial_number} (SSID: {$validated['ssid']}).");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function refreshAllLive()
    {
        try {
            $queued = app(\App\Services\GenieAcsService::class)->refreshAllLive();
            return back()->with('success', "Queued full parameter refresh for {$queued} CPE(s) in Built-in ACS.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function clearAllFaults()
    {
        try {
            $cleared = app(\App\Services\GenieAcsService::class)->deleteAllFaults();
            return back()->with('success', "Cleared {$cleared} fault(s) from Built-in ACS.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function deleteFault(string $id)
    {
        try {
            $ok = app(\App\Services\GenieAcsService::class)->deleteFault($id);
            return back()->with($ok ? 'success' : 'error', $ok ? 'Fault cleared from Built-in ACS.' : 'Could not clear fault.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function deleteTask(string $id)
    {
        try {
            $ok = app(\App\Services\GenieAcsService::class)->deleteTask($id);
            return back()->with($ok ? 'success' : 'error', $ok ? 'Task cancelled in Built-in ACS queue.' : 'Could not cancel task.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
