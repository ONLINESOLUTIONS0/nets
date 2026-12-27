<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $location = $request->query('location');
        
        $query = Device::query();
        
        if ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('mac_address', 'like', "%{$search}%");
        }
        
        if ($location) {
            $query->where('location', $location);
        }
        
        $devices = $query->orderBy('name')->get();
        $locations = Device::select('location')->distinct()->whereNotNull('location')->pluck('location');
        
        return view('devices.index', compact('devices', 'locations', 'search', 'location'));
    }

    public function create()
    {
        $zones = \App\Models\OltZone::orderBy('name')->get();
        return view('devices.create', compact('zones'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'zone_id' => 'nullable|exists:olt_zones,id',
            'connection_type' => 'nullable|in:Fiber,Wireless',
            'name' => 'required|string|max:255',
            'ip_address' => 'required|ip|unique:devices,ip_address',
            'mac_address' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'ssid' => 'nullable|string|max:100',
            'frequency' => 'nullable|string|max:40',
            'vendor' => 'nullable|string|max:255',
            'device_type' => 'required|string|max:255',
            'enable_alerts' => 'nullable|boolean',
        ]);

        $validated['connection_type'] = $validated['connection_type']
            ?? (preg_match('/wireless|ap|ptp/i', (string) ($validated['device_type'] ?? '')) ? 'Wireless' : 'Fiber');
        if ($validated['connection_type'] === 'Fiber') {
            $validated['ssid'] = null;
            $validated['frequency'] = null;
        }
        $validated['monitoring_protocol'] = $request->input('monitoring_protocol', 'ICMP');
        $validated['monitoring_port'] = $request->filled('monitoring_port') ? (int) $request->input('monitoring_port') : 80;
        $validated['ping_interval'] = $request->filled('ping_interval') ? (int) $request->input('ping_interval') : 60;
        $validated['snmp_community'] = $request->input('snmp_community', 'public');
        $validated['enable_alerts'] = $request->has('enable_alerts');

        Device::create($validated);
        return redirect()->route('devices.index')->with('success', 'Device added successfully.');
    }

    public function edit(Device $device)
    {
        $zones = \App\Models\OltZone::orderBy('name')->get();
        return view('devices.edit', compact('device', 'zones'));
    }

    public function update(Request $request, Device $device)
    {
        $validated = $request->validate([
            'zone_id' => 'nullable|exists:olt_zones,id',
            'connection_type' => 'nullable|in:Fiber,Wireless',
            'name' => 'required|string|max:255',
            'ip_address' => 'required|ip|unique:devices,ip_address,' . $device->id,
            'mac_address' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'ssid' => 'nullable|string|max:100',
            'frequency' => 'nullable|string|max:40',
            'vendor' => 'nullable|string|max:255',
            'device_type' => 'required|string|max:255',
            'enable_alerts' => 'nullable|boolean',
        ]);

        $validated['connection_type'] = $validated['connection_type']
            ?? (preg_match('/wireless|ap|ptp/i', (string) ($validated['device_type'] ?? '')) ? 'Wireless' : 'Fiber');
        if ($validated['connection_type'] === 'Fiber') {
            $validated['ssid'] = null;
            $validated['frequency'] = null;
        }
        $validated['enable_alerts'] = $request->has('enable_alerts');

        $device->update($validated);
        return redirect()->route('devices.index')->with('success', 'Device updated successfully.');
    }

    public function destroy(Device $device)
    {
        $device->delete();
        return redirect()->route('devices.index')->with('success', 'Device deleted successfully.');
    }

    public function show(Device $device)
    {
        return response()->json($device);
    }

    public function ping(Request $request, Device $device)
    {
        $count = intval($request->input('count', 4));
        $pingService = app(\App\Services\NetworkPingService::class);
        
        $result = $pingService->ping(
            $device->ip_address,
            $count,
            $device->monitoring_port
        );

        // Auto-update device status and last_seen if pinged manually
        $newStatus = $result['success'] ? 'Online' : 'Offline';
        if ($device->status !== $newStatus) {
            $device->status = $newStatus;
            $device->save();
        }

        return response()->json([
            'success' => $result['success'],
            'output' => $result['output'],
            'status' => $result['status_code'],
            'method' => $result['method'],
            'latency_ms' => $result['latency_ms']
        ]);
    }

    public function fetchMac(Request $request)
    {
        $ip = trim($request->input('ip_address'));
        if (!$ip) {
            return response()->json(['success' => false, 'error' => 'IP Address is required.']);
        }
        
        // Ensure IP is valid to prevent command injection
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
             return response()->json(['success' => false, 'error' => 'Invalid IP address.']);
        }

        // Ping the IP first to ensure it's in the ARP cache
        $osFamily = defined('PHP_OS_FAMILY') ? PHP_OS_FAMILY : PHP_OS;
        if (strtolower($osFamily) === 'windows') {
            @exec("ping -n 1 {$ip}");
        } else {
            $escapedIp = escapeshellarg($ip);
            @exec("ping -c 1 {$escapedIp} 2>&1");
        }

        // Now check the ARP table
        $arpOutput = [];
        @exec("arp -a", $arpOutput);

        $mac = null;
        foreach ($arpOutput as $line) {
            // Looking for the IP in the arp table
            if (strpos($line, $ip) !== false) {
                if (preg_match('/([0-9a-fA-F]{2}[:-]){5}([0-9a-fA-F]{2})/', $line, $matches)) {
                    $mac = strtoupper(str_replace('-', ':', $matches[0]));
                    break;
                }
            }
        }

        if ($mac) {
            $vendor = $this->resolveVendor($mac, $request->input('name'), $ip);
            return response()->json(['success' => true, 'mac' => $mac, 'vendor' => $vendor]);
        } else {
            return response()->json(['success' => false, 'error' => 'MAC not found in ARP cache. Device must be reachable on the local network.']);
        }
    }

    public function detectVendor(Request $request)
    {
        $mac = strtoupper(trim((string)$request->input('mac_address')));
        $name = trim((string)$request->input('name'));
        $ip = trim((string)$request->input('ip_address'));

        $detectedVendor = $this->resolveVendor($mac, $name, $ip);

        return response()->json([
            'success' => !empty($detectedVendor),
            'vendor' => $detectedVendor ?: 'Unknown / Generic',
        ]);
    }

    public function resolveVendor($mac = '', $name = '', $ip = '')
    {
        // 1. Check MAC OUI Prefix
        if (!empty($mac)) {
            $cleanMac = strtoupper(preg_replace('/[^0-9A-F]/', '', $mac));
            if (strlen($cleanMac) >= 6) {
                $prefix = substr($cleanMac, 0, 6);

                $ouis = [
                    // MikroTik
                    '000C42' => 'MikroTik', '001F1F' => 'MikroTik', '04D6AA' => 'MikroTik', '2C16DB' => 'MikroTik',
                    '488F5A' => 'MikroTik', '4C5E0C' => 'MikroTik', '64D154' => 'MikroTik', '6C3B6B' => 'MikroTik',
                    '744D28' => 'MikroTik', 'A0E0AF' => 'MikroTik', 'B869F4' => 'MikroTik', 'C4AD34' => 'MikroTik',
                    'CC2DE0' => 'MikroTik', 'D4CA6D' => 'MikroTik', 'E828C1' => 'MikroTik', 'F41E26' => 'MikroTik',
                    '18FD74' => 'MikroTik', '789A18' => 'MikroTik', '904E91' => 'MikroTik',

                    // Ubiquiti Networks
                    '00156D' => 'Ubiquiti', '002722' => 'Ubiquiti', '0418D6' => 'Ubiquiti', '18E829' => 'Ubiquiti',
                    '24A43C' => 'Ubiquiti', '687251' => 'Ubiquiti', '7483C2' => 'Ubiquiti', '788A20' => 'Ubiquiti',
                    '802AA8' => 'Ubiquiti', '8B4FBE' => 'Ubiquiti', 'B4FBE4' => 'Ubiquiti', 'DC9FDB' => 'Ubiquiti',
                    'F09FC2' => 'Ubiquiti', 'FCECDA' => 'Ubiquiti', 'AC8B78' => 'Ubiquiti', '70A741' => 'Ubiquiti',

                    // Cisco Systems
                    '00000C' => 'Cisco', '000142' => 'Cisco', '000143' => 'Cisco', '000163' => 'Cisco',
                    '000164' => 'Cisco', '000196' => 'Cisco', '000197' => 'Cisco', '0001C7' => 'Cisco',
                    '0001C9' => 'Cisco', '00024A' => 'Cisco', '00024B' => 'Cisco', '00027D' => 'Cisco',
                    '00027E' => 'Cisco', '00028A' => 'Cisco', '0002B9' => 'Cisco', '0002BA' => 'Cisco',

                    // Huawei
                    '00000E' => 'Huawei', '000B01' => 'Huawei', '000FE2' => 'Huawei', '001882' => 'Huawei',
                    '00188B' => 'Huawei', '001E10' => 'Huawei', '0021A0' => 'Huawei', '00259E' => 'Huawei',
                    '042544' => 'Huawei', '04F938' => 'Huawei', '0C37DC' => 'Huawei', '0CDA41' => 'Huawei',
                    '101B54' => 'Huawei', '104780' => 'Huawei', '10C61F' => 'Huawei', '200BC7' => 'Huawei',

                    // TP-Link
                    '000FE2' => 'TP-Link', '001EE3' => 'TP-Link', '002389' => 'TP-Link', '00259E' => 'TP-Link',
                    '04B0E7' => 'TP-Link', '0C8268' => 'TP-Link', '0CA402' => 'TP-Link', '107B44' => 'TP-Link',
                    '14D64D' => 'TP-Link', '18E829' => 'TP-Link', '200CC8' => 'TP-Link', '20E09C' => 'TP-Link',
                    '5065F3' => 'TP-Link', '54BE53' => 'TP-Link', '58696C' => 'TP-Link', '5CE30E' => 'TP-Link',

                    // Fiberhome / Syrotech / VSOL / D-Link
                    '000D0B' => 'D-Link', '000E8E' => 'D-Link', '080027' => 'VirtualBox',
                    'E005C5' => 'Fiberhome', '54A050' => 'Syrotech', '200BC7' => 'VSOL',
                ];

                if (isset($ouis[$prefix])) {
                    return $ouis[$prefix];
                }
            }
        }

        // 2. Check Device Name / Model Keywords
        if (!empty($name)) {
            $lcName = strtolower($name);
            if (str_contains($lcName, 'mikrotik') || str_contains($lcName, 'ccr') || str_contains($lcName, 'routerboard') || str_contains($lcName, 'crs') || str_contains($lcName, 'hap') || str_contains($lcName, 'hex') || str_contains($lcName, 'netpower') || str_contains($lcName, 'routeros')) {
                return 'MikroTik';
            }
            if (str_contains($lcName, 'huawei') || str_contains($lcName, 'hg8') || str_contains($lcName, 'ma56') || str_contains($lcName, 'optix')) {
                return 'Huawei';
            }
            if (str_contains($lcName, 'cisco') || str_contains($lcName, 'catalyst') || str_contains($lcName, 'nexus') || str_contains($lcName, 'meraki')) {
                return 'Cisco';
            }
            if (str_contains($lcName, 'ubiquiti') || str_contains($lcName, 'ubnt') || str_contains($lcName, 'unifi') || str_contains($lcName, 'edgerouter') || str_contains($lcName, 'edgeswitch') || str_contains($lcName, 'powerbeam')) {
                return 'Ubiquiti';
            }
            if (str_contains($lcName, 'syrotech') || str_contains($lcName, 'sy-gpon') || str_contains($lcName, 'sy-epon')) {
                return 'Syrotech';
            }
            if (str_contains($lcName, 'vsol') || str_contains($lcName, 'v1600') || str_contains($lcName, 'v2800')) {
                return 'VSOL';
            }
            if (str_contains($lcName, 'fiberhome') || str_contains($lcName, 'an5516')) {
                return 'Fiberhome';
            }
            if (str_contains($lcName, 'tplink') || str_contains($lcName, 'tp-link') || str_contains($lcName, 'archer') || str_contains($lcName, 'omada')) {
                return 'TP-Link';
            }
            if (str_contains($lcName, 'dlink') || str_contains($lcName, 'd-link')) {
                return 'D-Link';
            }
            if (str_contains($lcName, 'zte')) {
                return 'ZTE';
            }
        }

        // 3. Probe MikroTik API port 8728 if IP provided
        if (!empty($ip) && filter_var($ip, FILTER_VALIDATE_IP)) {
            $mtSock = @fsockopen($ip, 8728, $errno, $errstr, 0.3);
            if ($mtSock) {
                fclose($mtSock);
                return 'MikroTik';
            }
        }

        return null;
    }

    public function export()
    {
        $devices = Device::all();
        $csvFileName = 'devices_' . date('Y-m-d_H-i-s') . '.csv';
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$csvFileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];
        
        $columns = ['name', 'ip_address', 'mac_address', 'location', 'vendor', 'ping_interval', 'port_speed', 'port_count', 'upstream_speed', 'downstream_speed'];

        $callback = function() use($devices, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($devices as $device) {
                $row['name']  = $device->name;
                $row['ip_address']    = $device->ip_address;
                $row['mac_address']    = $device->mac_address;
                $row['location']  = $device->location;
                $row['vendor']  = $device->vendor;
                $row['ping_interval']  = $device->ping_interval;
                $row['port_speed']  = $device->port_speed;
                $row['port_count']  = $device->port_count;
                $row['upstream_speed']  = $device->upstream_speed;
                $row['downstream_speed']  = $device->downstream_speed;

                fputcsv($file, array($row['name'], $row['ip_address'], $row['mac_address'], $row['location'], $row['vendor'], $row['ping_interval'], $row['port_speed'], $row['port_count'], $row['upstream_speed'], $row['downstream_speed']));
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function sample()
    {
        $csvFileName = 'devices_sample.csv';
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$csvFileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];
        
        $columns = ['name', 'ip_address', 'mac_address', 'location', 'vendor', 'ping_interval', 'port_speed', 'port_count', 'upstream_speed', 'downstream_speed'];
        
        $sampleData = [
            ['Core Switch', '192.168.1.10', '00:1A:2B:3C:4D:5E', 'Server Room', 'Cisco', '60', '1G', '24', '1G', '1G'],
            ['Edge Router', '10.0.0.1', '', 'Building A', 'MikroTik', '30', '10G', '4', '', '']
        ];

        $callback = function() use($columns, $sampleData) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($sampleData as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt'
        ]);

        $file = $request->file('file');
        
        if ($file) {
            $filename = $file->getClientOriginalName();
            $location = 'uploads';
            
            $file->move(public_path($location), $filename);
            
            $filepath = public_path($location . "/" . $filename);
            
            $fileHandle = fopen($filepath, "r");
            
            $importData_arr = array();
            $i = 0;
            
            while (($filedata = fgetcsv($fileHandle, 1000, ",")) !== FALSE) {
                $num = count($filedata);
                
                // Skip header row
                if ($i == 0) {
                    $i++;
                    continue; 
                }
                
                for ($c = 0; $c < $num; $c++) {
                    $importData_arr[$i][] = $filedata[$c];
                }
                $i++;
            }
            fclose($fileHandle);
            
            foreach ($importData_arr as $importData) {
                $name = $importData[0] ?? null;
                $ip_address = $importData[1] ?? null;
                if (!$name || !$ip_address) continue;

                $device = Device::where('ip_address', $ip_address)->first();
                if (!$device) {
                    Device::create([
                        'name' => $name,
                        'ip_address' => $ip_address,
                        'mac_address' => $importData[2] ?? null,
                        'location' => $importData[3] ?? null,
                        'vendor' => $importData[4] ?? null,
                        'ping_interval' => (isset($importData[5]) && $importData[5] !== '') ? $importData[5] : null,
                        'port_speed' => $importData[6] ?? null,
                        'port_count' => (isset($importData[7]) && $importData[7] !== '') ? $importData[7] : null,
                        'upstream_speed' => $importData[8] ?? null,
                        'downstream_speed' => $importData[9] ?? null,
                    ]);
                } else {
                    $device->update([
                        'name' => $name,
                        'mac_address' => $importData[2] ?? null,
                        'location' => $importData[3] ?? null,
                        'vendor' => $importData[4] ?? null,
                        'ping_interval' => (isset($importData[5]) && $importData[5] !== '') ? $importData[5] : null,
                        'port_speed' => $importData[6] ?? null,
                        'port_count' => (isset($importData[7]) && $importData[7] !== '') ? $importData[7] : null,
                        'upstream_speed' => $importData[8] ?? null,
                        'downstream_speed' => $importData[9] ?? null,
                    ]);
                }
            }
            return redirect()->back()->with('success', 'Devices imported successfully!');
        } else {
            return redirect()->back()->with('error', 'File not found');
        }
    }

    public function toggleAlerts(Request $request, $id)
    {
        $device = Device::findOrFail($id);
        $device->enable_alerts = !$device->enable_alerts;
        $device->save();

        if ($request->expectsJson() || $request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'enable_alerts' => (bool)$device->enable_alerts,
                'message' => 'Notification alerts ' . ($device->enable_alerts ? 'enabled' : 'disabled') . ' for ' . $device->name
            ]);
        }

        return back()->with('success', 'Device notification alerts updated successfully.');
    }
}
