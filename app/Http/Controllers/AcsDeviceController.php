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

        $genie = app(\App\Services\GenieAcsService::class)->getOverviewSummary();

        return view('acs-devices.index', compact('items', 'stats', 'genie'));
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
            'ping_status' => 'N/A',
            'ping_success' => 'N/A',
            'ping_avg' => 'N/A',
            'traceroute_status' => 'N/A',
            'hosts' => [],
            'speedtest_status' => 'N/A',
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

                        $vlan = data_get($connDevice, 'WANEthernetLinkConfig.X_BROADCOM_COM_VLANID._value', '');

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

                // Extract Optical Signal (Support multiple vendor paths like Huawei, ZTE, Realtek, Broadcom)
                $opt = data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANPONInterfaceConfig.RXPower._value')
                    ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANGPONInterfaceConfig.RXPower._value')
                    ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.X_HW_GponInterfaceConfig.RXPower._value')
                    ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.X_CT-COM_GponInterfaceConfig.RXPower._value')
                    ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANPONInterfaceConfig.OpticalSignalLevel._value')
                    ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANDSLInterfaceConfig.X_BROADCOM_COM_RxPower._value')
                    ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANDSLDiagnostics.RxPower._value')
                    ?? data_get($deviceData, 'InternetGatewayDevice.WANDevice.1.WANDSLInterfaceConfig.UpstreamAttenuation._value');

                $extracted['optical_signal'] = $opt !== null ? $opt . ' dBm' : 'N/A';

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

                // Diagnostics
                $extracted['ping_status'] = data_get($deviceData, 'InternetGatewayDevice.IPPingDiagnostics.DiagnosticsState._value', 'None');
                $extracted['ping_success'] = data_get($deviceData, 'InternetGatewayDevice.IPPingDiagnostics.SuccessCount._value', '0');
                $extracted['ping_avg'] = data_get($deviceData, 'InternetGatewayDevice.IPPingDiagnostics.AverageResponseTime._value', '0');

                $extracted['traceroute_status'] = data_get($deviceData, 'InternetGatewayDevice.TraceRouteDiagnostics.DiagnosticsState._value', 'None');

                // Associated Hosts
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
                $extracted['hosts'] = app(\App\Http\Controllers\PortalWifiController::class)
                    ->enrichHostsWithBlockedState($acs_device->id, $extracted['hosts']);

                // Speed Test (TR-143)
                $extracted['speedtest_status'] = data_get($deviceData, 'InternetGatewayDevice.DownloadDiagnostics.DiagnosticsState._value', 'None');
                $bytes = data_get($deviceData, 'InternetGatewayDevice.DownloadDiagnostics.TestBytesReceived._value', 0);
                $bom = data_get($deviceData, 'InternetGatewayDevice.DownloadDiagnostics.BOMTime._value');
                $eom = data_get($deviceData, 'InternetGatewayDevice.DownloadDiagnostics.EOMTime._value');
                if ($bom && $eom && $bytes) {
                    $diff = strtotime($eom) - strtotime($bom);
                    if ($diff > 0) {
                        $mbps = ($bytes * 8) / ($diff * 1000000);
                        $extracted['speedtest_speed'] = round($mbps, 2) . ' Mbps';
                    }
                }

                // Neighboring Wi-Fi
                $extracted['wifi_scan_status'] = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.NeighboringWiFiDiagnostic.DiagnosticsState._value', 'None');
                $neighborsNode = data_get($deviceData, 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.NeighboringWiFiDiagnostic.Result');
                if (is_array($neighborsNode)) {
                    foreach ($neighborsNode as $key => $neighbor) {
                        if (is_array($neighbor) && isset($neighbor['SSID']) && !str_starts_with($key, '_')) {
                            $extracted['wifi_neighbors'][] = [
                                'ssid' => data_get($neighbor, 'SSID._value', 'Hidden'),
                                'bssid' => data_get($neighbor, 'BSSID._value', 'N/A'),
                                'channel' => data_get($neighbor, 'Channel._value', 'N/A'),
                                'signal' => data_get($neighbor, 'SignalStrength._value', 'N/A'),
                            ];
                        }
                    }
                }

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

        $acs_device->update($validated);
        return redirect()->route('acs-devices.index')->with('success', 'ACS Device updated successfully.');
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
        $command = $request->input('command');
        $payload = $request->input('payload'); // Capture JSON payload

        // We'll queue the task in acs_tasks
        \DB::table('acs_tasks')->insert([
            'device_id' => $acs_device->id,
            'command' => $command,
            'value' => $payload,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $acsService = app(\App\Services\GenieAcsService::class);
            // If the command is to set parameter values, we can parse it
            if ($command === 'RefreshParams') {
                $acsService->refreshObject($acs_device->serial_number, "");
            } elseif ($command === 'RefreshWiFi2G' || $command === 'RefreshWiFi5G') {
                $acsService->refreshObject($acs_device->serial_number, "InternetGatewayDevice.LANDevice.1.WLANConfiguration");
            } elseif ($command === 'ChangeWiFi2G' || $command === 'ChangeWiFi5G') {
                $values = json_decode($payload, true);
                $idx = $values['idx'] ?? ($command === 'ChangeWiFi2G' ? '1' : '5');
                $params = [];
                $prefix = "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}.";

                if (isset($values['enable'])) {
                    $boolVal = in_array((string) $values['enable'], ['1', 'true', 1], true);
                    $params[] = [$prefix . 'Enable', $boolVal, 'xsd:boolean'];
                }
                if (isset($values['ssid']) && trim($values['ssid']) !== '') {
                    $params[] = [$prefix . 'SSID', trim($values['ssid']), 'xsd:string'];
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
                if (isset($values['password']) && trim($values['password']) !== '') {
                    $pass = trim($values['password']);
                    $params[] = [$prefix . 'KeyPassphrase', $pass, 'xsd:string'];
                    $params[] = [$prefix . 'PreSharedKey.1.PreSharedKey', $pass, 'xsd:string'];
                }

                if (count($params) > 0) {
                    $acsService->setParameterValues($acs_device->serial_number, $params);
                    $acsService->refreshObject($acs_device->serial_number, "InternetGatewayDevice.LANDevice.1.WLANConfiguration.{$idx}");
                }
            } elseif ($command === 'BlockHost') {
                $values = json_decode((string) $payload, true) ?: [];
                $res = app(\App\Http\Controllers\PortalWifiController::class)->applyBlockHost($acs_device, $values);
                if (!$res['ok']) {
                    return redirect()->back()->with('error', $res['message']);
                }
                return redirect()->back()->with('success', $res['message']);
            } elseif ($command === 'UpdateLAN') {
                $values = json_decode($payload, true);
                if (!empty($values['ip'])) {
                    $params = [
                        ['InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.IPInterface.1.IPInterfaceIPAddress', $values['ip'], 'xsd:string']
                    ];
                    $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'UpdateWAN') {
                $values = json_decode($payload, true);
                $type = $values['type'] ?? 'PPPoE';
                $path = $values['path'] ?? 'WANConnectionDevice.1.WANPPPConnection.1'; // fallback
                $fullPath = 'InternetGatewayDevice.WANDevice.1.' . $path;
                $params = [];
                if (isset($values['enable'])) {
                    $params[] = [$fullPath . '.Enable', $values['enable'] == '1' ? '1' : '0', 'xsd:boolean'];
                }
                if (isset($values['channel_mode'])) {
                    $params[] = [$fullPath . '.ConnectionType', $values['channel_mode'], 'xsd:string'];
                }
                if (isset($values['napt'])) {
                    $params[] = [$fullPath . '.NATEnabled', $values['napt'] ? '1' : '0', 'xsd:boolean'];
                }
                if (isset($values['igmp'])) {
                    $params[] = [$fullPath . '.X_RTK_IGMPProxy', $values['igmp'] ? '1' : '0', 'xsd:boolean'];
                }
                if (isset($values['service'])) {
                    $params[] = [$fullPath . '.X_RTK_ServiceType', $values['service'], 'xsd:int'];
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

                if (!empty($values['vlan'])) {
                    if (preg_match('/WANConnectionDevice\.(\d+)/', $path, $m)) {
                        $devIdx = $m[1];
                        $params[] = ["InternetGatewayDevice.WANDevice.1.WANConnectionDevice.{$devIdx}.WANEthernetLinkConfig.X_BROADCOM_COM_VLANID", $values['vlan'], 'xsd:unsignedInt'];
                    }
                }

                if (count($params) > 0) {
                    $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'AddWANConnection') {
                // Creates a new WANConnectionDevice tree
                $acsService->addObject($acs_device->serial_number, 'InternetGatewayDevice.WANDevice.1.WANConnectionDevice');
            } elseif ($command === 'UpdatePPPoE') {
                $values = json_decode($payload, true);
                if (isset($values['username']) && isset($values['password'])) {
                    $params = [
                        ['InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Username', $values['username'], 'xsd:string'],
                        ['InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.Password', $values['password'], 'xsd:string']
                    ];
                    $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'FirmwareUpgrade') {
                $values = json_decode($payload, true);
                if (isset($values['url'])) {
                    $acsService->queueTask($acs_device->serial_number, 'download', [
                        'fileType' => '1 Firmware Upgrade Image',
                        'url' => $values['url']
                    ]);
                }
            } elseif ($command === 'UpdateDHCP') {
                $values = json_decode($payload, true);
                if (isset($values['enable'])) {
                    $enabled = $values['enable'] === '1' ? 'true' : 'false';
                    $params = [
                        ['InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.DHCPServerEnable', $enabled, 'xsd:boolean']
                    ];
                    if (!empty($values['min']) && !empty($values['max'])) {
                        $params[] = ['InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.MinAddress', $values['min'], 'xsd:string'];
                        $params[] = ['InternetGatewayDevice.LANDevice.1.LANHostConfigManagement.MaxAddress', $values['max'], 'xsd:string'];
                    }
                    $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'UpdateVOIP') {
                $values = json_decode($payload, true);
                if (isset($values['user']) && isset($values['pass'])) {
                    $params = [
                        ['InternetGatewayDevice.Services.VoiceService.1.VoiceProfile.1.Line.1.SIP.AuthUserName', $values['user'], 'xsd:string'],
                        ['InternetGatewayDevice.Services.VoiceService.1.VoiceProfile.1.Line.1.SIP.AuthPassword', $values['pass'], 'xsd:string']
                    ];
                    $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'RunPing') {
                $values = json_decode($payload, true);
                if (isset($values['host'])) {
                    $params = [
                        ['InternetGatewayDevice.IPPingDiagnostics.Host', $values['host'], 'xsd:string'],
                        ['InternetGatewayDevice.IPPingDiagnostics.NumberOfRepetitions', '4', 'xsd:unsignedInt'],
                        ['InternetGatewayDevice.IPPingDiagnostics.DiagnosticsState', 'Requested', 'xsd:string']
                    ];
                    $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'RunTraceRoute') {
                $values = json_decode($payload, true);
                if (isset($values['host'])) {
                    $params = [
                        ['InternetGatewayDevice.TraceRouteDiagnostics.Host', $values['host'], 'xsd:string'],
                        ['InternetGatewayDevice.TraceRouteDiagnostics.DiagnosticsState', 'Requested', 'xsd:string']
                    ];
                    $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'RunSpeedTest') {
                $values = json_decode($payload, true);
                if (isset($values['url'])) {
                    $params = [
                        ['InternetGatewayDevice.DownloadDiagnostics.DownloadURL', $values['url'], 'xsd:string'],
                        ['InternetGatewayDevice.DownloadDiagnostics.DiagnosticsState', 'Requested', 'xsd:string']
                    ];
                    $acsService->setParameterValues($acs_device->serial_number, $params);
                }
            } elseif ($command === 'RunWifiScan') {
                $params = [
                    ['InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.NeighboringWiFiDiagnostic.DiagnosticsState', 'Requested', 'xsd:string']
                ];
                $acsService->setParameterValues($acs_device->serial_number, $params);
            } elseif ($command === 'DeletePortMapping') {
                $values = json_decode($payload, true);
                if (isset($values['id'])) {
                    $acsService->queueTask($acs_device->serial_number, 'deleteObject', [
                        'objectName' => 'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANPPPConnection.1.PortMapping.' . $values['id']
                    ]);
                }
            } elseif ($command === 'RefreshPing') {
                $acsService->refreshObject($acs_device->serial_number, "InternetGatewayDevice.IPPingDiagnostics");
            } elseif ($command === 'RefreshTraceRoute') {
                $acsService->refreshObject($acs_device->serial_number, "InternetGatewayDevice.TraceRouteDiagnostics");
            } elseif ($command === 'RefreshSpeedTest') {
                $acsService->refreshObject($acs_device->serial_number, "InternetGatewayDevice.DownloadDiagnostics");
            } elseif ($command === 'setParameterValues') {
                $values = json_decode($payload, true);
                if (is_array($values)) {
                    $acsService->setParameterValues($acs_device->serial_number, $values);
                } else {
                    throw new \Exception("Invalid JSON payload for setParameterValues.");
                }
            } else {
                // Generic queue task
                $acsService->queueTask($acs_device->serial_number, $command);
            }
            return back()->with('success', "Command '{$command}' has been queued for execution successfully on ACS.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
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

            return back()->with('success', "Synced {$count} valid CPE(s) from GenieACS (auto-linked {$linked} subscriber(s), filtered {$skipped} scanner/probe entries).");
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
                // Continue with DB fields if GenieACS is temporarily unreachable
            }

            $builtinAcs = app(\App\Services\BuiltinAcsService::class);
            $unassigned = AcsDevice::whereNull('subscriber_id')->get();
            $linked = 0;
            foreach ($unassigned as $cpe) {
                if ($builtinAcs->syncAndAutoLinkDevice($cpe)) {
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
                    $cpe->update(['subscriber_id' => $subId]);
                    $linked++;
                }
            }

            return back()->with('success', "Auto-linking complete: matched {$linked} unassigned CPE(s) to subscribers.");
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
            return back()->with('success', "Queued full parameter refresh for {$queued} GenieACS device(s).");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function clearAllGenieFaults()
    {
        try {
            $cleared = app(\App\Services\GenieAcsService::class)->deleteAllFaults();
            return back()->with('success', "Cleared {$cleared} fault(s) from GenieACS.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function deleteGenieFault(string $id)
    {
        try {
            $ok = app(\App\Services\GenieAcsService::class)->deleteFault($id);
            return back()->with($ok ? 'success' : 'error', $ok ? 'Fault cleared from GenieACS.' : 'Could not delete fault.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function deleteGenieTask(string $id)
    {
        try {
            $ok = app(\App\Services\GenieAcsService::class)->deleteTask($id);
            return back()->with($ok ? 'success' : 'error', $ok ? 'Task deleted from GenieACS queue.' : 'Could not delete task.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storePreset(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|string|regex:/^[A-Za-z0-9_-]+$/',
            'channel' => 'nullable|string',
            'weight' => 'nullable|integer',
            'events' => 'nullable|array',
            'precondition' => 'nullable|string',
            'provision' => 'nullable|string',
            'configurations_json' => 'nullable|string',
            'configurations' => 'nullable|array',
        ]);

        $eventsMap = [];
        foreach ($request->input('events', []) as $ev) {
            $ev = trim((string) $ev);
            if ($ev !== '') {
                $eventsMap[$ev] = true;
            }
        }

        // Build configurations list
        $configurations = [];

        // Check if configurations_json was submitted
        if (!empty($validated['configurations_json'])) {
            $decoded = json_decode($validated['configurations_json'], true);
            if (is_array($decoded)) {
                $configurations = $decoded;
            }
        }

        // If no JSON configurations, check structured configurations array from form
        if (empty($configurations) && !empty($validated['configurations']) && is_array($validated['configurations'])) {
            foreach ($validated['configurations'] as $cfg) {
                $type = $cfg['type'] ?? 'provision';
                if ($type === 'provision' && !empty($cfg['name'])) {
                    $configurations[] = [
                        'type' => 'provision',
                        'name' => trim((string) $cfg['name']),
                        'args' => !empty($cfg['args']) ? trim((string) $cfg['args']) : null,
                    ];
                } elseif ($type === 'value' && !empty($cfg['name'])) {
                    $configurations[] = [
                        'type' => 'value',
                        'name' => trim((string) $cfg['name']),
                        'value' => (string) ($cfg['value'] ?? ''),
                        'type' => !empty($cfg['data_type']) ? trim((string) $cfg['data_type']) : 'xsd:string',
                    ];
                } elseif ($type === 'age' && !empty($cfg['name'])) {
                    $configurations[] = [
                        'type' => 'age',
                        'name' => trim((string) $cfg['name']),
                        'age' => isset($cfg['age']) ? (int) $cfg['age'] : 300,
                    ];
                } elseif ($type === 'add_tag' && !empty($cfg['tag'])) {
                    $configurations[] = [
                        'type' => 'add_tag',
                        'tag' => trim((string) $cfg['tag']),
                    ];
                } elseif ($type === 'remove_tag' && !empty($cfg['tag'])) {
                    $configurations[] = [
                        'type' => 'remove_tag',
                        'tag' => trim((string) $cfg['tag']),
                    ];
                } elseif ($type === 'reboot') {
                    $configurations[] = ['type' => 'reboot'];
                } elseif ($type === 'factory_reset') {
                    $configurations[] = ['type' => 'factory_reset'];
                } elseif ($type === 'download' && !empty($cfg['url'])) {
                    $dl = [
                        'type' => 'download',
                        'file_type' => $cfg['file_type'] ?? '1 Firmware Upgrade Image',
                        'url' => trim((string) $cfg['url']),
                    ];
                    if (!empty($cfg['username'])) $dl['username'] = $cfg['username'];
                    if (!empty($cfg['password'])) $dl['password'] = $cfg['password'];
                    $configurations[] = $dl;
                }
            }
        }

        // Fallback: If no configurations were provided, use default provision
        if (empty($configurations)) {
            $provName = !empty($validated['provision']) ? trim((string) $validated['provision']) : 'default';
            $configurations[] = ['type' => 'provision', 'name' => $provName, 'args' => null];
        }

        $payload = [
            'channel' => !empty($validated['channel']) ? trim((string) $validated['channel']) : 'default',
            'weight' => (int) ($validated['weight'] ?? 0),
            'precondition' => trim((string) ($validated['precondition'] ?? '')),
            'events' => count($eventsMap) > 0 ? $eventsMap : (object) [],
            'configurations' => $configurations,
        ];

        try {
            $ok = app(\App\Services\GenieAcsService::class)->savePreset($validated['id'], $payload);
            return back()->with($ok ? 'success' : 'error', $ok ? "Preset '{$validated['id']}' saved successfully with " . count($configurations) . " action(s)." : "Failed to save preset on GenieACS.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroyPreset(string $id)
    {
        try {
            $ok = app(\App\Services\GenieAcsService::class)->deletePreset($id);
            return back()->with($ok ? 'success' : 'error', $ok ? "Preset '{$id}' deleted." : "Could not delete preset.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeProvision(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|string|regex:/^[A-Za-z0-9_-]+$/',
            'script' => 'required|string',
        ]);

        try {
            $ok = app(\App\Services\GenieAcsService::class)->saveProvision($validated['id'], $validated['script']);
            return back()->with($ok ? 'success' : 'error', $ok ? "Provision '{$validated['id']}' deployed successfully." : "Failed to deploy provision.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroyProvision(string $id)
    {
        if (in_array($id, ['default', 'inform', 'bootstrap'], true)) {
            return back()->with('error', "Core provision '{$id}' cannot be deleted.");
        }
        try {
            $ok = app(\App\Services\GenieAcsService::class)->deleteProvision($id);
            return back()->with($ok ? 'success' : 'error', $ok ? "Provision '{$id}' deleted." : "Could not delete provision.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeVirtualParameter(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|string|regex:/^[A-Za-z0-9_]+$/',
            'script' => 'required|string',
        ]);

        try {
            $ok = app(\App\Services\GenieAcsService::class)->saveVirtualParameter($validated['id'], $validated['script']);
            return back()->with($ok ? 'success' : 'error', $ok ? "VirtualParameter '{$validated['id']}' saved successfully." : "Failed to save VirtualParameter.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroyVirtualParameter(string $id)
    {
        try {
            $ok = app(\App\Services\GenieAcsService::class)->deleteVirtualParameter($id);
            return back()->with($ok ? 'success' : 'error', $ok ? "VirtualParameter '{$id}' deleted." : "Could not delete VirtualParameter.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function savePageSize(Request $request)
    {
        $validated = $request->validate([
            'page_size' => 'required|integer|in:10,25,50,100,200',
        ]);

        try {
            $ok = app(\App\Services\GenieAcsService::class)->saveUiConfigKey('ui.pageSize', (string) $validated['page_size']);
            return back()->with($ok ? 'success' : 'error', $ok ? "GenieACS page size set to {$validated['page_size']} devices." : "Could not update page size.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storePermission(Request $request)
    {
        $validated = $request->validate([
            'role' => 'required|string|regex:/^[A-Za-z0-9_-]+$/',
            'resource' => 'required|string|in:devices,faults,presets,provisions,virtualParameters,files,config,permissions,users',
            'access' => 'required|integer|in:0,1,2,3',
            'validate' => 'nullable|string',
        ]);

        try {
            $ok = app(\App\Services\GenieAcsService::class)->savePermission(
                $validated['role'],
                $validated['resource'],
                (int) $validated['access'],
                $validated['validate'] ?? 'true'
            );
            return back()->with($ok ? 'success' : 'error', $ok ? "Permission for role '{$validated['role']}' on '{$validated['resource']}' saved." : "Failed to save permission.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroyPermission(string $id)
    {
        try {
            $ok = app(\App\Services\GenieAcsService::class)->deletePermission($id);
            return back()->with($ok ? 'success' : 'error', $ok ? "Permission '{$id}' removed." : "Could not remove permission.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
