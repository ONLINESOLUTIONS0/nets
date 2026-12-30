<?php

namespace App\Http\Controllers;

use App\Models\AcsDevice;
use App\Models\AuditLog;
use App\Models\Olt;
use App\Models\OltAuthPreset;
use App\Models\OltBackup;
use App\Models\OltCard;
use App\Models\OltDiscoveredOnu;
use App\Models\OltGePort;
use App\Models\OltOdb;
use App\Models\OltOnuSignalLog;
use App\Models\OltOnuType;
use App\Models\OltPort;
use App\Models\OltTcontProfile;
use App\Models\OltVlanProfile;
use App\Models\OltZone;
use App\Models\Subscriber;
use App\Services\AirtelFibreArchitecture;
use App\Services\OltCommandGuard;
use App\Services\OltOnuRemoval;
use App\Services\OltService;
use App\Services\OltSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * SmartOLT-style OLT Fleet, PON Port, Unconfigured/Configured ONU, and Diagnostics controller.
 *
 * Golden rule for every action that changes the OLT: the database is updated ONLY after the OLT confirmed the
 * change (live mode, no CLI error, read-back verified where the vendor driver supports it). In dry-run mode or on
 * any failure the database is left untouched so it can never drift away from the real device.
 */
class OltController extends Controller
{
    public function __construct(private readonly OltService $oltService)
    {
    }

    /** Turn driver-level validation failures (bad PON id / serial / VLAN) into a clean message instead of a 500. */
    public function callAction($method, $parameters)
    {
        try {
            return $this->{$method}(...array_values($parameters));
        } catch (\InvalidArgumentException $e) {
            $msg = 'Safety check blocked this action: ' . $e->getMessage();
            if (request()->expectsJson()) {
                return response()->json(['success' => false, 'output' => $msg, 'error' => $msg], 422);
            }
            return back()->with('error', $msg);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // READ-ONLY VIEWS
    // ─────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $items = Olt::with(['zone', 'engineers:id,username,full_name'])->orderBy('id', 'desc')->paginate(50);
        $validOltIds = Olt::pluck('id')->toArray();

        if (!empty($validOltIds)) {
            DB::table('olt_discovered_onus')->whereNotIn('olt_id', $validOltIds)->delete();
            DB::table('olt_ports')->whereNotIn('olt_id', $validOltIds)->delete();
            DB::table('olt_ge_ports')->whereNotIn('olt_id', $validOltIds)->delete();
            DB::table('olt_cards')->whereNotIn('olt_id', $validOltIds)->delete();
        }

        $doProbe = $request->boolean('probe');
        foreach ($items as $item) {
            if ($doProbe) {
                $errno = 0;
                $errstr = '';
                $t0 = microtime(true);
                $proto = strtolower((string) ($item->protocol ?: 'auto'));
                $portsToCheck = $proto === 'telnet'
                    ? [(int) ($item->telnet_port ?: 23)]
                    : ($proto === 'auto'
                        ? [(int) ($item->port ?: 22), (int) ($item->telnet_port ?: 23)]
                        : [(int) ($item->port ?: 22)]);
                $fp = false;
                foreach ($portsToCheck as $probePort) {
                    if ($probePort <= 0) {
                        continue;
                    }
                    $fp = @fsockopen($item->ip_address, $probePort, $errno, $errstr, 0.8);
                    if ($fp) {
                        break;
                    }
                }
                if ($fp) {
                    fclose($fp);
                    $item->ping_latency = round((microtime(true) - $t0) * 1000, 1);
                    if ($item->status !== 'online') {
                        $item->update(['status' => 'online']);
                    }
                } elseif ($item->status !== 'offline') {
                    $item->update(['status' => 'offline']);
                }
            }

            $onus = OltDiscoveredOnu::where('olt_id', $item->id)->get();
            $authOnus = $onus->where('status', 'authorized');
            $item->active_onus_count = $authOnus->count();
            $item->online_onus_count = $authOnus->where('oper_status', 'online')->count();
            $item->los_onus_count = $authOnus->where('oper_status', 'los')->count();
            $item->power_fail_count = $authOnus->where('oper_status', 'power_fail')->count();
            $item->pending_onus_count = $onus->where('status', 'unauthorized')->count();
            $item->pon_ports_count = OltPort::where('olt_id', $item->id)->count();
        }

        $allOnus = OltDiscoveredOnu::with(['olt', 'odb.parent', 'odb.ponPort', 'odb.olt'])->whereIn('olt_id', $validOltIds ?: [0])->get();
        $authAll = $allOnus->where('status', 'authorized');

        $totalFleetOnus = $authAll->count();
        $totalPendingOnus = $allOnus->where('status', 'unauthorized')->count();
        $onlineOnusCount = $authAll->where('oper_status', 'online')->count();
        $losOnusCount = $authAll->where('oper_status', 'los')->count();
        $powerFailOnusCount = $authAll->where('oper_status', 'power_fail')->count();
        $disabledOnusCount = $authAll->where('oper_status', 'disabled')->count();
        $lowSignalCount = $authAll->filter(fn (OltDiscoveredOnu $o) => in_array($o->signalHealth(), ['warning', 'critical'], true))->count();
        $totalPonPorts = empty($validOltIds) ? 0 : OltPort::whereIn('olt_id', $validOltIds)->count();
        $onlineOltsCount = empty($validOltIds) ? 0 : Olt::where('status', 'online')->count();

        $faultAnalysis = AirtelFibreArchitecture::analyzeFaults($authAll);
        $probableCuts = $faultAnalysis['ponOutages'];
        $fatOutages = $faultAnalysis['fatOutages'];
        $degradedFats = $faultAnalysis['degradedFats'];

        return view('olts.index', compact(
            'items', 'totalFleetOnus', 'totalPendingOnus', 'onlineOnusCount', 'losOnusCount',
            'powerFailOnusCount', 'disabledOnusCount', 'lowSignalCount', 'totalPonPorts',
            'onlineOltsCount', 'probableCuts', 'fatOutages', 'degradedFats'
        ));
    }

    public function create()
    {
        $zones = \App\Models\OltZone::orderBy('district')->orderBy('name')->get();
        $engineers = \App\Models\User::where('is_active', true)->orderBy('full_name')->orderBy('username')->get();
        return view('olts.create', compact('zones', 'engineers'));
    }

    public function store(Request $request)
    {
        $request->validate($this->oltRules());

        $data = $request->only([
            'zone_id', 'name', 'ip_address', 'vendor', 'hardware_model', 'pon_port_capacity',
            'snmp_read_community', 'snmp_write_community', 'snmp_version', 'snmp_port',
            'username', 'password', 'port', 'telnet_port', 'protocol', 'vpn_tunnel_ip', 'tr069_profile',
            'default_qos_profile',
        ]);
        if (empty($data['zone_id']) && $request->filled('new_zone_name')) {
            $nzDistrict = trim((string) $request->input('new_zone_district', ''));
            $nzName = trim((string) $request->input('new_zone_name'));
            $newZone = \App\Models\OltZone::create([
                'name'     => $nzName,
                'district' => $nzDistrict !== '' ? $nzDistrict : $nzName,
                'city'     => $nzDistrict !== '' ? $nzDistrict : $nzName,
                'code'     => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nzName), 0, 8)) ?: null,
            ]);
            $data['zone_id'] = $newZone->id;
        }
        $data['iptv_enabled'] = $request->boolean('iptv_enabled');
        $data['qos_push'] = $request->boolean('qos_push');
        $data['pon_port_capacity'] = max(1, min(64, (int) ($data['pon_port_capacity'] ?? 16)));
        $data['telnet_port'] = $data['telnet_port'] ?? 23;
        $data['snmp_port'] = $data['snmp_port'] ?? 161;
        $data['snmp_version'] = $data['snmp_version'] ?? '2c';
        $data['protocol'] = $data['protocol'] ?? 'auto';
        $data['default_qos_profile'] = !empty($data['default_qos_profile']) ? $data['default_qos_profile'] : 'HSI';

        [$defUser, $defPass] = $this->defaultCredentialsForVendor($data['vendor']);
        if (empty($data['username'])) $data['username'] = $defUser;
        if (empty($data['password'])) $data['password'] = $defPass;

        $olt = Olt::create($data);
        $engIds = array_values(array_unique(array_map('intval', (array) $request->input('engineer_ids', []))));
        if (!empty($engIds)) {
            $olt->engineers()->sync($engIds);
        }
        AuditLog::log('OLT', 'Create OLT', "Registered OLT '{$olt->name}' ({$olt->vendor} @ {$olt->ip_address}, {$olt->pon_port_capacity} PON capacity).");

        $syncRes = $this->oltService->syncOltData($olt, false);
        $this->ensureDemoChassisBaseline($olt);
        $syncedPorts = OltPort::where('olt_id', $olt->id)->count();
        if ($syncedPorts > (int) $olt->pon_port_capacity) {
            $olt->update(['pon_port_capacity' => min(64, $syncedPorts)]);
        }

        if ($syncRes['success']) {
            return redirect()->route('olts.show', $olt->id)
                ->with('success', "OLT '{$olt->name}' added and synchronized ({$syncRes['ports']} PON ports, {$syncRes['onus']} ONUs).");
        }

        return redirect()->route('olts.odbs', ['olt_id' => $olt->id])
            ->with('warning', "OLT '{$olt->name}' ({$olt->pon_port_capacity}-PON capacity) was added (CLI sync pending: {$syncRes['error']}). You can add its PON ports and Primary / Secondary splitters manually right here.");
    }

    public function edit(Olt $olt)
    {
        $zones = \App\Models\OltZone::orderBy('district')->orderBy('name')->get();
        $engineers = \App\Models\User::where('is_active', true)->orderBy('full_name')->orderBy('username')->get();
        $assignedEngineerIds = $olt->engineers()->pluck('users.id')->map(fn ($v) => (int) $v)->all();
        return view('olts.edit', compact('olt', 'zones', 'engineers', 'assignedEngineerIds'));
    }

    public function update(Request $request, Olt $olt)
    {
        $request->validate($this->oltRules());

        $data = $request->only([
            'zone_id', 'name', 'ip_address', 'vendor', 'hardware_model', 'pon_port_capacity',
            'snmp_read_community', 'snmp_write_community', 'snmp_version', 'snmp_port',
            'username', 'password', 'port', 'telnet_port', 'protocol', 'vpn_tunnel_ip', 'tr069_profile',
            'default_qos_profile',
        ]);
        if (empty($data['zone_id']) && $request->filled('new_zone_name')) {
            $nzDistrict = trim((string) $request->input('new_zone_district', ''));
            $nzName = trim((string) $request->input('new_zone_name'));
            $newZone = \App\Models\OltZone::create([
                'name'     => $nzName,
                'district' => $nzDistrict !== '' ? $nzDistrict : $nzName,
                'city'     => $nzDistrict !== '' ? $nzDistrict : $nzName,
                'code'     => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nzName), 0, 8)) ?: null,
            ]);
            $data['zone_id'] = $newZone->id;
        }
        $data['iptv_enabled'] = $request->boolean('iptv_enabled');
        $data['qos_push'] = $request->boolean('qos_push');
        $data['default_qos_profile'] = !empty($data['default_qos_profile']) ? $data['default_qos_profile'] : 'HSI';
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if (isset($data['pon_port_capacity']) && $data['pon_port_capacity'] !== '') {
            $newCap = max(1, min(64, (int) $data['pon_port_capacity']));
            $existingPorts = OltPort::where('olt_id', $olt->id)->count();
            if ($newCap < $existingPorts) {
                return back()->withInput()->with('error', "OLT '{$olt->name}' already has {$existingPorts} PON port(s); remove unused PON ports first before lowering capacity to {$newCap}.");
            }
            $data['pon_port_capacity'] = $newCap;
        } else {
            unset($data['pon_port_capacity']);
        }

        $olt->update($data);
        if ($request->has('engineers_submitted') || $request->has('engineer_ids')) {
            $engIds = array_values(array_unique(array_map('intval', (array) $request->input('engineer_ids', []))));
            $olt->engineers()->sync($engIds);
        }
        AuditLog::log('OLT', 'Update OLT', "Updated OLT '{$olt->name}' settings.");

        $syncRes = $this->oltService->syncOltData($olt->fresh(), false);
        if (!empty($syncRes['success'])) {
            return redirect()->route('olts.show', $olt->id)
                ->with('success', "OLT configuration updated and verified online ({$syncRes['ports']} PON ports, {$syncRes['onus']} ONUs).");
        }

        return redirect()->route('olts.show', $olt->id)
            ->with('warning', 'OLT configuration saved, but live check reported offline: ' . ($syncRes['error'] ?? 'unreachable'));
    }

    private function oltRules(): array
    {
        return [
            'zone_id'              => 'nullable|exists:olt_zones,id',
            'new_zone_name'        => 'nullable|string|max:100',
            'new_zone_district'    => 'nullable|string|max:100',
            'engineer_ids'         => 'nullable|array',
            'engineer_ids.*'       => 'exists:users,id',
            'name'                 => 'required|string|max:255',
            'ip_address'           => 'required|ip',
            'vendor'               => 'required|string|max:80',
            'hardware_model'       => 'nullable|string|max:255',
            'pon_port_capacity'    => 'nullable|integer|min:1|max:64',
            'snmp_read_community'  => 'required|string|max:255',
            'snmp_write_community' => 'nullable|string|max:255',
            'snmp_version'         => 'nullable|in:1,2c,3',
            'snmp_port'            => 'nullable|integer|min:1|max:65535',
            'username'             => 'nullable|string|max:255',
            'password'             => 'nullable|string',
            'port'                 => 'required|integer|min:1|max:65535',
            'telnet_port'          => 'nullable|integer|min:1|max:65535',
            'protocol'             => 'nullable|in:auto,ssh,telnet,python_ssh',
            'vpn_tunnel_ip'        => 'nullable|string|max:60',
            'tr069_profile'        => 'nullable|string|max:100',
            'default_qos_profile'  => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9_\-]+$/'],
        ];
    }

    public function destroy(Olt $olt)
    {
        $name = $olt->name;
        OltPort::where('olt_id', $olt->id)->delete();
        OltGePort::where('olt_id', $olt->id)->delete();
        OltDiscoveredOnu::where('olt_id', $olt->id)->delete();
        OltCard::where('olt_id', $olt->id)->delete();
        $olt->delete();
        AuditLog::log('OLT', 'Delete OLT', "Deleted OLT '{$name}' from the panel (the device itself is untouched).");

        return redirect()->route('olts.index')->with('success', "OLT '{$name}' removed from the panel. The physical OLT was not changed.");
    }

    public function show(Olt $olt)
    {
        $this->ensureDemoChassisBaseline($olt);

        $discoveredOnus = OltDiscoveredOnu::with(['subscriber', 'zone', 'odb', 'onuType'])
            ->where('olt_id', $olt->id)
            ->orderBy('pon_port')
            ->orderBy('ont_id')
            ->get();

        $this->oltService->recalculatePortCounts($olt->id);
        $ports = OltPort::with('zone')->where('olt_id', $olt->id)->orderBy('id')->get();
        $cards = $this->sortedCards($olt->id);
        $gePorts = OltGePort::where('olt_id', $olt->id)->get();
        $subscribers = Subscriber::orderBy('full_name')->get();
        $acsDevices = AcsDevice::all();
        $zones = OltZone::orderBy('name')->get();
        $odbs = OltOdb::with(['ponPort', 'parent:id,name,splitter_type,total_ports', 'onus:id,odb_id,odb_port'])->whereNull('olt_id')->orWhere('olt_id', $olt->id)->orderBy('name')->get();
        $onuTypes = OltOnuType::orderBy('vendor')->orderBy('name')->get();
        $speedProfiles = OltTcontProfile::orderBy('eir_kbps')->get();
        $vlans = OltVlanProfile::whereNull('olt_id')->orWhere('olt_id', $olt->id)->orderBy('vlan_id')->get();
        $backups = OltBackup::where('olt_id', $olt->id)->latest()->limit(15)->get();
        $layoutOdbs = OltOdb::withCount('onus')
            ->with([
                'ponPort:id,name,tx_power,description',
                'parent:id,name,splitter_type,total_ports',
                'children:id,parent_id,parent_port,name,fat_name,fat_location',
                'onus:id,odb_id,odb_port,serial_number,subscriber_id,rx_power,signal_strength',
                'onus.subscriber:id,full_name',
            ])
            ->where('olt_id', $olt->id)
            ->orderByRaw("CASE WHEN splitter_role = 'primary' THEN 0 ELSE 1 END")
            ->orderBy('parent_port')
            ->orderBy('id')
            ->get()
            ->groupBy('pon_port_id');
        $airtelPresets = AirtelFibreArchitecture::presets();
        $driver = $this->oltService->driverFor($olt);
        $cliPresets = $driver->quickCliPresets();
        $cliLogs = OltService::getLog();
        $commandLog = DB::table('olt_command_logs')->where('olt_id', $olt->id)->orderByDesc('id')->limit(40)->get();

        return view('olts.show', compact(
            'olt', 'ports', 'gePorts', 'discoveredOnus', 'subscribers', 'cards', 'cliLogs', 'acsDevices',
            'zones', 'odbs', 'onuTypes', 'speedProfiles', 'vlans', 'backups', 'cliPresets', 'commandLog', 'layoutOdbs', 'airtelPresets'
        ));
    }

    public function unconfigured(Request $request)
    {
        $query = OltDiscoveredOnu::with(['olt', 'onuType', 'subscriber'])->where('status', 'unauthorized');

        if ($request->filled('olt_id')) {
            $query->where('olt_id', $request->integer('olt_id'));
        }
        if ($request->filled('pon_port')) {
            $query->where('pon_port', 'like', '%' . $request->input('pon_port') . '%');
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('serial_number', 'like', "%{$q}%")
                    ->orWhere('pon_port', 'like', "%{$q}%")
                    ->orWhere('vendor', 'like', "%{$q}%");
            });
        }

        $unconfiguredOnus = $query->orderByDesc('updated_at')->get();
        $olts = Olt::orderBy('name')->get();
        $subscribers = Subscriber::orderBy('full_name')->get();
        $acsDevices = AcsDevice::all();
        $zones = OltZone::orderBy('name')->get();
        $odbs = OltOdb::with(['ponPort', 'parent:id,name,splitter_type,total_ports', 'onus:id,odb_id,odb_port'])->orderBy('name')->get();
        $onuTypes = OltOnuType::orderBy('vendor')->orderBy('name')->get();
        $speedProfiles = OltTcontProfile::orderBy('eir_kbps')->get();
        $vlans = OltVlanProfile::orderBy('vlan_id')->get();
        $presets = OltAuthPreset::where('is_active', true)->orderBy('name')->get();

        return view('olts.unconfigured', compact(
            'unconfiguredOnus', 'olts', 'subscribers', 'acsDevices', 'zones', 'odbs', 'onuTypes', 'speedProfiles', 'vlans', 'presets'
        ));
    }

    public function configured(Request $request)
    {
        $base = OltDiscoveredOnu::with(['olt', 'subscriber', 'zone', 'odb', 'onuType'])->where('status', 'authorized');

        $allForCounters = (clone $base)->get();
        $counters = [
            'all'        => $allForCounters->count(),
            'online'     => $allForCounters->where('oper_status', 'online')->count(),
            'los'        => $allForCounters->where('oper_status', 'los')->count(),
            'power_fail' => $allForCounters->where('oper_status', 'power_fail')->count(),
            'disabled'   => $allForCounters->where('oper_status', 'disabled')->count(),
            'good'       => $allForCounters->filter(fn ($o) => $o->signalHealth() === 'good')->count(),
            'warning'    => $allForCounters->filter(fn ($o) => $o->signalHealth() === 'warning')->count(),
            'critical'   => $allForCounters->filter(fn ($o) => $o->signalHealth() === 'critical')->count(),
        ];

        $query = clone $base;
        if ($request->filled('oper_status')) {
            $query->where('oper_status', $request->input('oper_status'));
        }
        if ($request->filled('olt_id')) {
            $query->where('olt_id', $request->integer('olt_id'));
        }
        if ($request->filled('zone_id')) {
            $query->where('zone_id', $request->integer('zone_id'));
        }
        if ($request->filled('odb_id')) {
            $query->where('odb_id', $request->integer('odb_id'));
        }
        if ($request->filled('vlan')) {
            $query->where('vlan', $request->input('vlan'));
        }
        if ($request->filled('profile')) {
            $prof = $request->input('profile');
            $query->where(function ($q) use ($prof) {
                $q->where('download_profile', $prof)->orWhere('bandwidth_profile', $prof);
            });
        }
        if ($request->filled('mode')) {
            $query->where('connection_mode', $request->input('mode'));
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('serial_number', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('pon_port', 'like', "%{$q}%")
                    ->orWhere('mac_address', 'like', "%{$q}%")
                    ->orWhereHas('subscriber', function ($s) use ($q) {
                        $s->where('full_name', 'like', "%{$q}%")
                            ->orWhere('pppoe_username', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        $signalTier = $request->input('signal');
        if ($signalTier) {
            $matchingIds = $query->get()->filter(fn (OltDiscoveredOnu $o) => $o->signalHealth() === $signalTier)->pluck('id');
            $query = OltDiscoveredOnu::with(['olt', 'subscriber', 'zone', 'odb', 'onuType'])->whereIn('id', $matchingIds);
        }

        $onus = $query->orderBy('olt_id')->orderBy('pon_port')->orderBy('ont_id')->paginate(50)->withQueryString();

        $olts = Olt::orderBy('name')->get();
        $zones = OltZone::orderBy('name')->get();
        $odbs = OltOdb::with(['ponPort', 'parent:id,name,splitter_type,total_ports', 'onus:id,odb_id,odb_port'])->orderBy('name')->get();
        $speedProfiles = OltTcontProfile::orderBy('eir_kbps')->get();
        $vlans = OltVlanProfile::orderBy('vlan_id')->get();
        $subscribers = Subscriber::orderBy('full_name')->get(['id', 'full_name', 'pppoe_username', 'phone']);

        return view('olts.configured', compact('onus', 'counters', 'olts', 'zones', 'odbs', 'speedProfiles', 'vlans', 'subscribers'));
    }

    public function showOnu(Olt $olt, OltDiscoveredOnu $onu)
    {
        if ((int) $onu->olt_id !== (int) $olt->id) {
            abort(404);
        }

        $onu->load(['subscriber.mikrotikRouter', 'subscriber.plan', 'zone', 'odb.parent', 'odb.ponPort', 'onuType']);
        $port = OltPort::where('olt_id', $olt->id)->where('name', $onu->pon_port)->first();
        $signalLogs = OltOnuSignalLog::where('onu_id', $onu->id)->orderByDesc('recorded_at')->limit(48)->get()->reverse()->values();

        $acsDevice = null;
        if ($onu->subscriber_id) {
            $acsDevice = AcsDevice::where('subscriber_id', $onu->subscriber_id)->first();
        }
        if (!$acsDevice && $onu->serial_number) {
            $acsDevice = AcsDevice::where('serial_number', $onu->serial_number)->first();
        }

        $subscribers = Subscriber::orderBy('full_name')->get();
        $zones = OltZone::orderBy('name')->get();
        $odbs = OltOdb::with(['ponPort', 'parent:id,name,splitter_type,total_ports', 'onus:id,odb_id,odb_port'])->whereNull('olt_id')->orWhere('olt_id', $olt->id)->orderBy('name')->get();
        $onuTypes = OltOnuType::orderBy('vendor')->orderBy('name')->get();
        $speedProfiles = OltTcontProfile::orderBy('eir_kbps')->get();
        $vlans = OltVlanProfile::whereNull('olt_id')->orWhere('olt_id', $olt->id)->orderBy('vlan_id')->get();
        $cliLogs = OltService::getLog();
        $unsupported = $this->oltService->driverFor($olt)->unsupportedActions();
        $onuBudget = $onu->odb ? AirtelFibreArchitecture::opticalBudget($onu->odb, $port) : null;

        return view('olts.onu', compact(
            'olt', 'onu', 'port', 'signalLogs', 'acsDevice', 'subscribers', 'zones', 'odbs',
            'onuTypes', 'speedProfiles', 'vlans', 'cliLogs', 'unsupported', 'onuBudget'
        ));
    }

    public function showPort(Olt $olt, $portId)
    {
        $port = OltPort::with('zone')->where('olt_id', $olt->id)->where('id', $portId)->first();
        if (!$port) {
            return redirect()->route('olts.show', $olt->id)->with('error', 'PON port not found.');
        }

        $onus = OltDiscoveredOnu::with(['subscriber', 'odb', 'onuType'])
            ->where('olt_id', $olt->id)
            ->where('pon_port', $port->name)
            ->where('status', 'authorized')
            ->orderBy('ont_id', 'asc')
            ->get();

        $zones = OltZone::orderBy('name')->get();
        $vlans = OltVlanProfile::whereNull('olt_id')->orWhere('olt_id', $olt->id)->orderBy('vlan_id')->get();
        $speedProfiles = OltTcontProfile::orderBy('eir_kbps')->get();

        return view('olts.port', compact('olt', 'port', 'onus', 'zones', 'vlans', 'speedProfiles'));
    }

    public function diagnostics(Request $request)
    {
        $olts = Olt::orderBy('name')->get();
        $onus = OltDiscoveredOnu::with(['olt', 'subscriber', 'zone', 'odb.parent', 'odb.ponPort', 'odb.olt'])->where('status', 'authorized')->get();

        $losOnus = $onus->where('oper_status', 'los');
        $powerFailOnus = $onus->where('oper_status', 'power_fail');
        $lowSignalOnus = $onus->filter(fn (OltDiscoveredOnu $o) => in_array($o->signalHealth(), ['warning', 'critical'], true))
            ->sortBy(fn (OltDiscoveredOnu $o) => $o->rxDbm() ?? -99);

        $hotPorts = OltPort::with('olt')->get()->filter(function ($p) {
            return preg_match('/(-?\d+(?:\.\d+)?)/', (string) $p->temperature, $m) && (float) $m[1] >= 55.0;
        });

        $faultAnalysis = AirtelFibreArchitecture::analyzeFaults($onus);
        $probableCuts = $faultAnalysis['ponOutages'];
        $fatOutages = $faultAnalysis['fatOutages'];
        $degradedFats = $faultAnalysis['degradedFats'];

        return view('olts.diagnostics', compact('olts', 'losOnus', 'powerFailOnus', 'lowSignalOnus', 'hotPorts', 'probableCuts', 'fatOutages', 'degradedFats'));
    }

    public function graphs()
    {
        $olts = Olt::with('ports')->orderBy('name')->get();
        $onus = OltDiscoveredOnu::where('status', 'authorized')->get();

        $healthBuckets = [
            'good'     => $onus->filter(fn ($o) => $o->signalHealth() === 'good')->count(),
            'warning'  => $onus->filter(fn ($o) => $o->signalHealth() === 'warning')->count(),
            'critical' => $onus->filter(fn ($o) => $o->signalHealth() === 'critical')->count(),
            'unknown'  => $onus->filter(fn ($o) => $o->signalHealth() === 'unknown')->count(),
        ];

        $recentTrend = OltOnuSignalLog::whereNotNull('rx_power')
            ->orderByDesc('recorded_at')
            ->limit(200)
            ->get()
            ->groupBy(fn ($l) => $l->recorded_at->format('m-d H:i'))
            ->map(fn ($grp, $label) => [
                'label' => $label,
                'avg'   => round($grp->avg('rx_power'), 2),
                'min'   => round($grp->min('rx_power'), 2),
                'max'   => round($grp->max('rx_power'), 2),
            ])
            ->reverse()
            ->values();

        $topPorts = OltPort::with('olt')->orderByDesc('authorized_onus')->limit(16)->get();

        return view('olts.graphs', compact('olts', 'healthBuckets', 'recentTrend', 'topPorts'));
    }

    /** Mobile-first Field Installer workflow: OLT -> PON -> Primary -> FAT (1:8 / 1:16) -> Tap Port 1..N -> Install. */
    public function installer(Request $request)
    {
        $olts = Olt::orderBy('name')->get();
        $subscribers = Subscriber::orderBy('full_name')->get(['id', 'full_name', 'pppoe_username', 'phone', 'address']);
        $onus = OltDiscoveredOnu::with(['olt:id,name', 'subscriber:id,full_name'])
            ->orderByRaw("CASE WHEN status = 'unauthorized' THEN 0 WHEN odb_id IS NULL THEN 1 ELSE 2 END")
            ->orderBy('serial_number')
            ->get();

        return view('olts.installer', compact('olts', 'subscribers', 'onus'));
    }

    // ─────────────────────────────────────────────────────────────────
    // SYNC / TELEMETRY (read-only against the OLT)
    // ─────────────────────────────────────────────────────────────────

    public function sync(Olt $olt)
    {
        $res = $this->oltService->syncOltData($olt, true);
        if ($res['success']) {
            return redirect()->back()->with('success', "Synchronized '{$olt->name}' via {$res['transport']}: {$res['ports']} PON ports, {$res['onus']} ONTs, {$res['pending']} pending.");
        }
        return redirect()->back()->with('error', "OLT sync failed: {$res['error']}");
    }

    public function syncPorts(Request $request, Olt $olt): JsonResponse
    {
        $res = $this->oltService->syncOltData($olt, false);
        return response()->json([
            'success'    => $res['success'],
            'discovered' => $res['ports'] ?? 0,
            'message'    => $res['success'] ? "Synced {$res['ports']} PON ports via {$res['transport']}." : "PON sync failed: {$res['error']}",
        ], $res['success'] ? 200 : 422);
    }

    public function syncCards(Request $request, Olt $olt): JsonResponse
    {
        $res = $this->oltService->syncOltData($olt, false);
        return response()->json([
            'success'    => $res['success'],
            'discovered' => $res['cards'] ?? 0,
            'message'    => $res['success'] ? "Synced {$res['cards']} chassis slots via {$res['transport']}." : "Card sync failed: {$res['error']}",
        ], $res['success'] ? 200 : 422);
    }

    public function liveTelemetry(Request $request, Olt $olt): JsonResponse
    {
        set_time_limit(30);
        return response()->json($this->oltService->fetchLiveTelemetry($olt));
    }

    public function syncOnus(Request $request, Olt $olt): JsonResponse
    {
        $res = $this->oltService->syncOltData($olt, false);
        return response()->json([
            'success'    => $res['success'],
            'discovered' => ($res['onus'] ?? 0) + ($res['pending'] ?? 0),
            'message'    => $res['success']
                ? "Synced {$res['onus']} active ONTs and {$res['pending']} unconfigured ONUs via {$res['transport']}."
                : "ONU discovery failed: {$res['error']}",
        ], $res['success'] ? 200 : 422);
    }

    public function fetchOnuDiagnostics(Request $request, Olt $olt, OltDiscoveredOnu $onu)
    {
        if ((int) $onu->olt_id !== (int) $olt->id) {
            abort(404);
        }

        $res = $this->oltService->fetchOnuDiagnostics($olt, $onu);
        if ($request->expectsJson()) {
            return response()->json($res, $res['success'] ? 200 : 422);
        }

        return $res['success']
            ? back()->with('success', "Live diagnostics refreshed for ONU '{$onu->serial_number}'.")
            : back()->with('warning', "Live diagnostics failed: {$res['error']}");
    }

    public function captureBackup(Olt $olt)
    {
        $res = $this->oltService->captureBackup($olt, 'manual');
        if ($res['success']) {
            AuditLog::log('OLT', 'Backup OLT', "Captured config backup {$res['filename']} for {$olt->name}.");
            return back()->with('success', "Backup '{$res['filename']}' captured (" . number_format($res['size_bytes']) . ' bytes).');
        }
        return back()->with('error', "Backup failed: {$res['error']}");
    }

    public function downloadBackup(Olt $olt, OltBackup $backup)
    {
        if ((int) $backup->olt_id !== (int) $olt->id) abort(404);
        return response($backup->content, 200, [
            'Content-Type'        => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $backup->filename . '"',
        ]);
    }

    public function deleteBackup(Olt $olt, OltBackup $backup)
    {
        if ((int) $backup->olt_id !== (int) $olt->id) abort(404);
        $backup->delete();
        return back()->with('success', 'Backup removed.');
    }

    // ─────────────────────────────────────────────────────────────────
    // WRITE ACTIONS — all gated (dry-run / verification / DB-after-confirm)
    // ─────────────────────────────────────────────────────────────────

    /**
     * Returns a redirect when the change must NOT touch the database (dry-run or CLI failure), else null.
     */
    private function writeGate(array $cli, string $label)
    {
        if (!empty($cli['dry_run'])) {
            return back()
                ->with('dry_run', "{$label} — DRY-RUN: nothing was sent to the OLT and nothing was changed.")
                ->with('dry_run_cmds', $cli['planned'] ?? []);
        }
        if (!$cli['success']) {
            return back()->with('error', "{$label} failed — the panel database was NOT changed. {$cli['error']} Please check the OLT state before retrying.");
        }
        return null;
    }

    private function okMsg(array $cli, string $message): string
    {
        if (!empty($cli['warnings'])) {
            $message .= ' (note: ' . implode('; ', $cli['warnings']) . ')';
        }
        return $message;
    }

    private function runWrite(Olt $olt, array $cmds, string $source = 'ui'): array
    {
        return $this->oltService->executeBatch($olt, $cmds, ['source' => $source]);
    }

    private function notSupported(Olt $olt, string $action, string $hint)
    {
        $unsupported = $this->oltService->driverFor($olt)->unsupportedActions();
        if (in_array($action, $unsupported, true)) {
            return back()->with('error', $hint);
        }
        return null;
    }

    /** absent | present_same | present_other | unknown | error:<msg> */
    private function readOntPresence(Olt $olt, string $ponPort, ?int $ontId, string $serial): string
    {
        $driver = $this->oltService->driverFor($olt);
        $cmd = $driver->buildOntConfigReadCommand($ponPort, $ontId);
        if (!$cmd) {
            return 'unknown';
        }
        $res = $this->oltService->executeBatch($olt, ['chk' => $cmd], ['source' => 'ui']);
        if (!$res['success']) {
            return 'error:' . $res['error'];
        }
        return $driver->ontConfigPresence((string) ($res['outputs']['chk'] ?? ''), $serial);
    }

    private function qosProfileFor(Olt $olt, ?string $speedName): string
    {
        if ($olt->qos_push && $speedName) {
            $name = OltTcontProfile::where('name', $speedName)->value('olt_profile_name');
            if ($name) {
                return $name;
            }
        }
        return $olt->default_qos_profile ?: 'HSI';
    }

    /** When OLT-side QoS push is on, make sure the target profile names really exist on the OLT first. */
    private function qosProfilesExist(Olt $olt, array $names): ?string
    {
        $driver = $this->oltService->driverFor($olt);
        $cmd = $driver->buildQosProfileListCommand();
        if (!$cmd) {
            return null;
        }
        $res = $this->oltService->executeBatch($olt, ['qos' => $cmd]);
        if (!$res['success']) {
            return "Cannot read QoS profiles from the OLT: {$res['error']}";
        }
        $existing = $driver->parseQosProfiles((string) ($res['outputs']['qos'] ?? ''));
        $missing = array_values(array_diff(array_unique($names), $existing));
        if ($missing) {
            return 'These bandwidth profiles do not exist on the OLT: ' . implode(', ', $missing) . '. Create them on the OLT first, or turn off "Push speed profiles to OLT" in OLT settings.';
        }
        return null;
    }

    public function authorizeOnu(Request $request, Olt $olt, $id)
    {
        $onu = OltDiscoveredOnu::where('olt_id', $olt->id)->find($id);
        if (!$onu) {
            return back()->with('error', 'ONU record not found.');
        }
        if ($onu->status === 'authorized') {
            return back()->with('error', "ONU '{$onu->serial_number}' is already authorized.");
        }

        $request->validate([
            'vlan'             => 'required|integer|min:1|max:4094',
            'connection_mode'  => 'nullable|in:Route,Bridge',
            'download_profile' => 'nullable|string|max:60',
            'upload_profile'   => 'nullable|string|max:60',
            'ont_id'           => 'nullable|integer|min:1|max:128',
        ]);

        $subscriberId = $request->input('subscriber_id') ?: null;
        $zoneId = $request->input('zone_id') ?: null;
        $odbId = $request->input('odb_id') ?: null;
        $odbPort = $request->input('odb_port') ?: null;
        $onuTypeId = $request->input('onu_type_id') ?: null;
        $vlan = (int) $request->input('vlan');
        $mode = $request->input('connection_mode', 'Route');
        $wanMode = $request->input('wan_mode', 'pppoe');
        $downProfile = $request->input('download_profile', '50M');
        $upProfile = $request->input('upload_profile', $downProfile);
        $customName = $request->input('name');
        if ($err = $this->odbPortError($odbId, $odbPort, $onu->id)) {
            return back()->with('error', $err);
        }

        $usedIds = OltDiscoveredOnu::where('olt_id', $olt->id)
            ->where('pon_port', $onu->pon_port)
            ->where('status', 'authorized')
            ->whereNotNull('ont_id')
            ->pluck('ont_id')->map(fn ($v) => (int) $v)->toArray();

        $nextOntId = (int) $request->input('ont_id', 0);
        if ($nextOntId <= 0) {
            $nextOntId = 1;
            while (in_array($nextOntId, $usedIds, true) && $nextOntId <= 128) {
                $nextOntId++;
            }
        }
        if ($nextOntId > 128 || in_array($nextOntId, $usedIds, true)) {
            return back()->with('error', "ONT ID {$nextOntId} is unavailable on {$onu->pon_port} (all 128 slots used or ID already taken).");
        }

        $sub = $subscriberId ? Subscriber::find($subscriberId) : null;
        $onuType = $onuTypeId ? OltOnuType::find($onuTypeId) : null;
        $desc = $customName ?: ($sub ? $sub->full_name : "ONT_{$nextOntId}");

        $driver = $this->oltService->driverFor($olt);
        $qosName = $this->qosProfileFor($olt, $downProfile);

        // ── Pre-flight (read-only): is the slot really free, do the QoS profiles exist? ──
        $presence = $this->readOntPresence($olt, (string) $onu->pon_port, $nextOntId, (string) $onu->serial_number);
        if (str_starts_with($presence, 'error:')) {
            return back()->with('error', 'Pre-check failed, authorization aborted: ' . substr($presence, 6));
        }
        if (in_array($presence, ['present_same', 'present_other'], true)) {
            return back()->with('error', "ONT ID {$nextOntId} on {$onu->pon_port} already exists on the OLT"
                . ($presence === 'present_same' ? ' with this same serial — run Full OLT Sync instead of authorizing again.' : ' with a different serial. Pick another ONT ID or run Full OLT Sync.'));
        }
        $qosErr = $this->qosProfilesExist($olt, [$qosName]);
        if ($qosErr) {
            return back()->with('error', "Pre-check failed, authorization aborted: {$qosErr}");
        }

        $tr069Enabled = $request->boolean('tr069_enabled', true);

        $cmds = $driver->buildAuthorizeCommands((string) $onu->pon_port, $nextOntId, (string) $onu->serial_number, [
            'vlan'            => $vlan,
            'connection_mode' => $mode,
            'wan_mode'        => $wanMode,
            'qos_profile'     => $qosName,
            'onu_model'       => $onuType->name ?? $onu->onu_model ?? 'Generic',
            'description'     => $desc,
            'tr069_enabled'   => $tr069Enabled,
            'tr069_vlan'      => 100,
        ]);

        $cli = $this->runWrite($olt, $cmds);
        if (empty($cli['dry_run']) && empty($cli['success']) && empty($cli['simulated']) && $presence === 'absent') {
            $rollbackCmds = $driver->buildDeauthorizeCommands((string) $onu->pon_port, $nextOntId, (string) $onu->serial_number);
            if (!empty($rollbackCmds)) {
                $this->runWrite($olt, $rollbackCmds, 'ui-rollback');
                if ($this->readOntPresence($olt, (string) $onu->pon_port, $nextOntId, (string) $onu->serial_number) === 'absent') {
                    return back()->with('error', "Authorize {$onu->serial_number} on {$onu->pon_port} (ONT {$nextOntId}, VLAN {$vlan}) failed and partial OLT changes were rolled back cleanly so you can retry: {$cli['error']}");
                }
            }
        }
        if ($gate = $this->writeGate($cli, "Authorize {$onu->serial_number} on {$onu->pon_port} (ONT {$nextOntId}, VLAN {$vlan})")) {
            return $gate;
        }

        $after = $this->readOntPresence($olt, (string) $onu->pon_port, $nextOntId, (string) $onu->serial_number);
        if (!$cli['simulated'] && in_array($after, ['absent', 'present_other'], true)) {
            return back()->with('error', "Commands were sent but the OLT does not show ONT {$nextOntId} with serial {$onu->serial_number}. The database was NOT changed — run Full OLT Sync and check the OLT.");
        }

        $onu->update([
            'status'            => 'authorized',
            'oper_status'       => 'online',
            'subscriber_id'     => $subscriberId,
            'zone_id'           => $zoneId,
            'odb_id'            => $odbId,
            'odb_port'          => $odbPort,
            'onu_type_id'       => $onuTypeId ?: $onu->onu_type_id,
            'onu_model'         => $onuType->name ?? $onu->onu_model,
            'name'              => $desc,
            'ont_id'            => $nextOntId,
            'vlan'              => $vlan,
            'bandwidth_profile' => $downProfile,
            'download_profile'  => $downProfile,
            'upload_profile'    => $upProfile,
            'connection_mode'   => $mode,
            'wan_mode'          => $wanMode,
            'catv_enabled'      => $request->boolean('catv_enabled'),
            'voip_enabled'      => $request->boolean('voip_enabled'),
            'tr069_enabled'     => $request->boolean('tr069_enabled', true),
            'admin_status'      => 'enabled',
            'admin_source'      => null,
            'los_alarm'         => false,
            'dying_gasp'        => false,
            'offline_reason'    => null,
            'authorized_at'     => now(),
        ]);

        $assignNote = '';
        if ($subscriberId) {
            $provRes = app(\App\Services\SubscriberRouterProvisioningService::class)->assignSubscriberToOnu(
                $onu->fresh(),
                (int) $subscriberId,
                ['skip_onu_update' => true, 'preserve_onu_name' => true]
            );
            $assignNote = app(\App\Services\SubscriberRouterProvisioningService::class)->formatResultNote($provRes);
        }

        $this->oltService->recalculatePortCounts($olt->id);
        AuditLog::log('OLT', 'Authorize ONU', "Authorized {$onu->serial_number} on {$onu->pon_port} (ONT-ID {$nextOntId}, VLAN {$vlan}).");

        $baseMsg = "ONU '{$onu->serial_number}' authorized on {$onu->pon_port} (ONT ID {$nextOntId}, VLAN {$vlan}) and confirmed on the OLT.";
        if ($assignNote !== '') {
            $baseMsg .= " {$assignNote}";
        }

        return back()->with('success', $this->okMsg($cli, $baseMsg));
    }

    public function updatePort(Request $request, Olt $olt, $portId)
    {
        $port = OltPort::where('olt_id', $olt->id)->where('id', $portId)->firstOrFail();
        $data = $request->validate([
            'description'      => 'nullable|string|max:120',
            'pon_type'         => 'required|in:GPON,EPON,XGS-PON',
            'default_vlan'     => 'nullable|integer|min:1|max:4094',
            'zone_id'          => 'nullable|exists:olt_zones,id',
            'min_rx_threshold' => 'required|numeric|min:-40|max:-10',
            'admin_status'     => 'required|in:enabled,disabled',
        ]);
        $data['autofind_enabled'] = $request->boolean('autofind_enabled');
        // These are panel-side labels/thresholds only; they are not pushed to the OLT.
        $port->update($data);
        AuditLog::log('OLT', 'Update PON Port', "Updated PON port {$port->name} settings on {$olt->name}.");
        return back()->with('success', "PON Port {$port->name} panel settings saved (not pushed to the OLT).");
    }

    public function rebootOnt(Olt $olt, $portId, $id)
    {
        $onu = OltDiscoveredOnu::where('olt_id', $olt->id)->find($id);
        if (!$onu) return back()->with('error', 'ONU not found.');
        if (!$onu->ont_id) return back()->with('error', 'This ONU has no ONT ID on the OLT yet.');

        $cmds = $this->oltService->driverFor($olt)->buildRebootOntCommands((string) $onu->pon_port, $onu->ont_id, (string) $onu->serial_number);
        if (empty($cmds)) return back()->with('error', 'Reboot is not supported for this ONU.');

        $cli = $this->runWrite($olt, $cmds);
        if ($gate = $this->writeGate($cli, "Reboot ONT {$onu->serial_number}")) return $gate;

        AuditLog::log('OLT', 'Reboot ONU', "Rebooted ONT {$onu->serial_number} on {$olt->name}.");
        return back()->with('success', $this->okMsg($cli, "Reboot command sent to '{$onu->serial_number}'."));
    }

    public function deauthorizeOnt(Request $request, Olt $olt, $portId, $id)
    {
        $onu = OltDiscoveredOnu::where('olt_id', $olt->id)->find($id);
        if (!$onu) return back()->with('error', 'ONU not found.');

        $driver = $this->oltService->driverFor($olt);
        $cmds = $driver->buildDeauthorizeCommands((string) $onu->pon_port, $onu->ont_id, (string) $onu->serial_number);

        if (!empty($cmds)) {
            $cli = $this->runWrite($olt, $cmds);
            if ($gate = $this->writeGate($cli, "Delete ONT {$onu->serial_number} from the OLT")) return $gate;

            $after = $this->readOntPresence($olt, (string) $onu->pon_port, $onu->ont_id, (string) $onu->serial_number);
            if (!$cli['simulated'] && in_array($after, ['present_same', 'present_other'], true)) {
                return back()->with('error', "Delete commands ran but ONT {$onu->ont_id} still exists on the OLT. The database was NOT changed — check the OLT, then run Full OLT Sync.");
            }
        } else {
            $cli = ['warnings' => []];
        }

        $matchedSub = !$onu->removal_pending
            ? $this->oltService->resolveSubscriberForMacOrSerial($onu->mac_address, (string) $onu->serial_number, $onu->vendor)
            : null;
        $resolvedName = trim((string) ($onu->name ?? '')) !== ''
            ? $onu->name
            : ($matchedSub ? \Illuminate\Support\Str::limit((string) ($matchedSub->full_name ?: $matchedSub->username), 120, '') : null);

        $onu->update([
            'status'         => 'unauthorized',
            'oper_status'    => 'unconfigured',
            'subscriber_id'  => $matchedSub?->id,
            'name'           => $resolvedName,
            'ont_id'         => null,
            'odb_id'         => null,
            'odb_port'       => null,
            'admin_source'   => null,
            'offline_reason' => 'De-authorized',
        ]);
        $this->oltService->recalculatePortCounts($olt->id);
        AuditLog::log('OLT', 'Deauthorize ONU', "De-authorized ONT {$onu->serial_number} from {$olt->name}.");

        return back()->with('success', $this->okMsg($cli, "ONT '{$onu->serial_number}' was removed from the OLT and returned to the unconfigured list."));
    }

    public function changeOntProfile(Request $request, Olt $olt, $portId, $onuId)
    {
        $onu = OltDiscoveredOnu::where('olt_id', $olt->id)->find($onuId);
        if (!$onu) return back()->with('error', 'ONU not found.');

        $down = (string) ($request->input('download_profile') ?: $request->input('bandwidth_profile', '50M'));
        $up = (string) ($request->input('upload_profile') ?: $down);

        $result = $this->pushSpeedProfile($olt, $onu, $down, $up);
        if ($result instanceof \Illuminate\Http\RedirectResponse) {
            return $result;
        }

        $onu->update(['bandwidth_profile' => $down, 'download_profile' => $down, 'upload_profile' => $up]);
        AuditLog::log('OLT', 'Change ONU Profile', "Changed speed profile to {$down}/{$up} for {$onu->serial_number}.");
        return back()->with('success', $result);
    }

    /**
     * Pushes a speed change to the OLT only when "Push speed profiles to OLT" is enabled for it.
     * Returns a success string (safe to save in DB) or a redirect (blocked / dry-run / failed).
     */
    private function pushSpeedProfile(Olt $olt, OltDiscoveredOnu $onu, string $down, string $up)
    {
        if (!$olt->qos_push) {
            return "Speed profile set to {$down}/{$up} for '{$onu->serial_number}' in the panel. (This OLT shares one bandwidth profile; shaping is enforced elsewhere, e.g. on the router.)";
        }
        if (!$onu->ont_id) {
            return back()->with('error', 'This ONU has no ONT ID on the OLT yet.');
        }
        $downName = $this->qosProfileFor($olt, $down);
        $upName = $this->qosProfileFor($olt, $up);
        if ($err = $this->qosProfilesExist($olt, [$downName, $upName])) {
            return back()->with('error', $err);
        }
        $cmds = $this->oltService->driverFor($olt)->buildChangeProfileCommands((string) $onu->pon_port, $onu->ont_id, $downName, $upName);
        $cli = $this->runWrite($olt, $cmds);
        if ($gate = $this->writeGate($cli, "Change speed profile of {$onu->serial_number} to {$down}/{$up}")) {
            return $gate;
        }
        return $this->okMsg($cli, "Speed profile updated to {$down}/{$up} for '{$onu->serial_number}' on the OLT.");
    }

    public function changeOntVlan(Request $request, Olt $olt, $portId, $onuId)
    {
        $onu = OltDiscoveredOnu::where('olt_id', $olt->id)->find($onuId);
        if (!$onu) return back()->with('error', 'ONU not found.');
        if (!$onu->ont_id) return back()->with('error', 'This ONU has no ONT ID on the OLT yet.');

        $request->validate(['vlan' => 'required|integer|min:1|max:4094']);
        $vlan = (int) $request->input('vlan');
        $old = is_numeric($onu->vlan) ? (int) $onu->vlan : null;

        $cmds = $this->oltService->driverFor($olt)->buildChangeVlanCommands((string) $onu->pon_port, $onu->ont_id, $vlan, (string) $onu->connection_mode, $old);
        $cli = $this->runWrite($olt, $cmds);
        if ($gate = $this->writeGate($cli, "Change VLAN of {$onu->serial_number} to {$vlan}")) return $gate;

        $onu->update(['vlan' => $vlan]);
        AuditLog::log('OLT', 'Change ONU VLAN', "Changed VLAN to {$vlan} for {$onu->serial_number}.");
        return back()->with('success', $this->okMsg($cli, "VLAN updated to {$vlan} for '{$onu->serial_number}' on the OLT."));
    }

    public function toggleOntAdmin(Request $request, Olt $olt, $portId, $onuId)
    {
        $onu = OltDiscoveredOnu::where('olt_id', $olt->id)->find($onuId);
        if (!$onu) return back()->with('error', 'ONU not found.');
        if (!$onu->ont_id) return back()->with('error', 'This ONU has no ONT ID on the OLT yet.');

        $enable = $onu->admin_status !== 'enabled';
        $cmds = $this->oltService->driverFor($olt)->buildToggleAdminCommands((string) $onu->pon_port, $onu->ont_id, $enable, (string) $onu->serial_number);
        $label = ($enable ? 'Enable' : 'Disable') . " ONT {$onu->serial_number}";

        $cli = $this->runWrite($olt, $cmds);
        if ($gate = $this->writeGate($cli, $label)) return $gate;

        $newStatus = $enable ? 'enabled' : 'disabled';
        $onu->update([
            'admin_status'   => $newStatus,
            'admin_source'   => $enable ? null : 'manual',
            'oper_status'    => $enable ? ($onu->los_alarm ? 'los' : 'online') : 'disabled',
            'offline_reason' => $enable ? null : 'Administratively disabled',
        ]);
        $this->oltService->recalculatePortCounts($olt->id);
        AuditLog::log('OLT', 'Toggle ONU Admin', "Set {$onu->serial_number} admin status to {$newStatus}.");

        return back()->with('success', $this->okMsg($cli, "ONT '{$onu->serial_number}' {$newStatus} on the OLT."));
    }

    public function factoryResetOnt(Request $request, Olt $olt, $portId, $onuId)
    {
        $onu = OltDiscoveredOnu::where('olt_id', $olt->id)->find($onuId);
        if (!$onu) return back()->with('error', 'ONU not found.');

        if ($blocked = $this->notSupported($olt, 'factory_reset', 'Factory reset is not available through this OLT\'s CLI for these HGU ONTs. Use the TR-069 reset from TR-069 ACS Fleet instead.')) {
            return $blocked;
        }

        $cmds = $this->oltService->driverFor($olt)->buildFactoryResetCommands((string) $onu->pon_port, $onu->ont_id, (string) $onu->serial_number);
        if (empty($cmds)) return back()->with('error', 'Factory reset is not supported for this ONU.');

        $cli = $this->runWrite($olt, $cmds);
        if ($gate = $this->writeGate($cli, "Factory reset {$onu->serial_number}")) return $gate;

        AuditLog::log('OLT', 'Factory Reset ONU', "Sent factory-reset to {$onu->serial_number} on {$olt->name}.");
        return back()->with('success', $this->okMsg($cli, "Factory reset sent to '{$onu->serial_number}'."));
    }

    public function toggleOnuEthPort(Request $request, Olt $olt, OltDiscoveredOnu $onu, int $ethPort)
    {
        if ((int) $onu->olt_id !== (int) $olt->id || !$onu->ont_id) {
            abort(404);
        }
        if ($blocked = $this->notSupported($olt, 'eth_toggle', 'LAN ports of these HGU ONTs are not controlled by the OLT. Manage them through TR-069 (ACS Fleet).')) {
            return $blocked;
        }

        $enable = $request->boolean('enable', true);
        $cmds = $this->oltService->driverFor($olt)->buildToggleEthPortCommands((string) $onu->pon_port, (int) $onu->ont_id, $ethPort, $enable);
        if (empty($cmds)) return back()->with('error', 'LAN port control is not supported for this ONU.');

        $cli = $this->runWrite($olt, $cmds);
        if ($gate = $this->writeGate($cli, "Set LAN {$ethPort} " . ($enable ? 'UP' : 'DOWN') . " on {$onu->serial_number}")) return $gate;

        $ports = $onu->eth_ports_json ?: [];
        foreach ($ports as &$p) {
            if ((int) ($p['index'] ?? 0) === $ethPort) {
                $p['admin'] = $enable ? 'up' : 'down';
            }
        }
        unset($p);
        $onu->update(['eth_ports_json' => $ports]);
        AuditLog::log('OLT', 'Toggle ONU ETH Port', "Set ETH {$ethPort} " . ($enable ? 'UP' : 'DOWN') . " on {$onu->serial_number}.");
        return back()->with('success', $this->okMsg($cli, "LAN port {$ethPort} " . ($enable ? 'enabled' : 'disabled') . ' on the OLT.'));
    }

    public function updateOnuConfig(Request $request, Olt $olt, OltDiscoveredOnu $onu)
    {
        if ((int) $onu->olt_id !== (int) $olt->id) {
            abort(404);
        }

        $data = $request->validate([
            'name'             => 'nullable|string|max:120',
            'subscriber_id'    => 'nullable|exists:subscribers,id',
            'zone_id'          => 'nullable|exists:olt_zones,id',
            'odb_id'           => 'nullable|exists:olt_odbs,id',
            'odb_port'         => 'nullable|integer|min:1|max:64',
            'onu_type_id'      => 'nullable|exists:olt_onu_types,id',
            'connection_mode'  => 'required|in:Route,Bridge',
            'wan_mode'         => 'required|in:pppoe,dhcp,static,bridge',
            'vlan'             => 'nullable|integer|min:1|max:4094',
            'download_profile' => 'nullable|string|max:60',
            'upload_profile'   => 'nullable|string|max:60',
            'address_note'     => 'nullable|string|max:255',
        ]);

        $oldVlan = is_numeric($onu->vlan) ? (int) $onu->vlan : null;
        $oldDown = (string) ($onu->download_profile ?: $onu->bandwidth_profile);
        $oldUp = (string) ($onu->upload_profile ?: $onu->bandwidth_profile);
        $oldTr069 = (bool) $onu->tr069_enabled;
        $newTr069 = $request->boolean('tr069_enabled');
        $onuType = !empty($data['onu_type_id']) ? OltOnuType::find($data['onu_type_id']) : null;
        $down = ($data['download_profile'] ?? null) ?: $oldDown ?: '50M';
        $up = ($data['upload_profile'] ?? null) ?: $down;
        $newVlan = !empty($data['vlan']) ? (int) $data['vlan'] : $oldVlan;
        $tr069Vlan = 100;
        if ($err = $this->odbPortError($data['odb_id'] ?? null, $data['odb_port'] ?? null, $onu->id)) {
            return back()->with('error', $err);
        }

        $linkedSub = !empty($data['subscriber_id']) ? Subscriber::find($data['subscriber_id']) : null;
        $resolvedName = trim((string) ($data['name'] ?? ''));
        if ($resolvedName === '' && $linkedSub) {
            $resolvedName = $linkedSub->full_name ?: $linkedSub->username;
        }

        $driver = $this->oltService->driverFor($olt);
        $tr069Cmds = ($newTr069 !== $oldTr069 && $onu->ont_id)
            ? $driver->buildConfigureTr069Commands((string) $onu->pon_port, $onu->ont_id, $tr069Vlan, $newTr069)
            : [];

        // Panel-only fields are always saved; TR-069 CLI toggle defers DB commit until OLT confirms.
        $onu->update([
            'name'            => $resolvedName !== '' ? $resolvedName : null,
            'subscriber_id'   => $onu->removal_pending ? null : ($data['subscriber_id'] ?? null ?: null),
            'zone_id'         => (($data['zone_id'] ?? null) ?: null) ?? ($linkedSub?->zone_id ?: null),
            'odb_id'          => ($data['odb_id'] ?? null) ?: null,
            'odb_port'        => ($data['odb_port'] ?? null) ?: null,
            'onu_type_id'     => ($data['onu_type_id'] ?? null) ?: null,
            'onu_model'       => $onuType ? $onuType->name : $onu->onu_model,
            'connection_mode' => $data['connection_mode'],
            'wan_mode'        => $data['wan_mode'],
            'catv_enabled'    => $request->boolean('catv_enabled'),
            'voip_enabled'    => $request->boolean('voip_enabled'),
            'tr069_enabled'   => empty($tr069Cmds) ? $newTr069 : $oldTr069,
            'address_note'    => $data['address_note'] ?? null,
        ]);

        AuditLog::log('OLT', 'Update ONU Config', "Updated ONU {$onu->serial_number} service details.");

        $messages = [];

        if (!empty($onu->subscriber_id)) {
            $provSvc = app(\App\Services\SubscriberRouterProvisioningService::class);
            $provRes = $provSvc->assignSubscriberToOnu($onu->fresh(), (int) $onu->subscriber_id, [
                'skip_onu_update'   => true,
                'preserve_onu_name' => true,
            ]);
            $note = $provSvc->formatResultNote($provRes);
            if ($note !== '') {
                $messages[] = rtrim($note, '.');
            }
        }

        // OLT-affecting fields: only saved once the OLT confirmed.
        if ($newVlan !== null && $newVlan !== $oldVlan && $onu->ont_id) {
            $cmds = $driver->buildChangeVlanCommands((string) $onu->pon_port, $onu->ont_id, $newVlan, $data['connection_mode'], $oldVlan);
            $cli = $this->runWrite($olt, $cmds);
            if ($gate = $this->writeGate($cli, "Change VLAN of {$onu->serial_number} to {$newVlan}")) {
                return $gate->with('success', 'Panel details saved; VLAN was not changed.');
            }
            $onu->update(['vlan' => $newVlan]);
            $messages[] = "VLAN → {$newVlan} applied on OLT";
        }

        if ($down !== $oldDown || $up !== $oldUp) {
            $result = $this->pushSpeedProfile($olt, $onu, $down, $up);
            if ($result instanceof \Illuminate\Http\RedirectResponse) {
                return $result->with('success', 'Panel details saved; speed profile was not changed.');
            }
            $onu->update(['bandwidth_profile' => $down, 'download_profile' => $down, 'upload_profile' => $up]);
            $messages[] = "Speed → {$down}/{$up}";
        }

        if (!empty($tr069Cmds)) {
            $cli = $this->runWrite($olt, $tr069Cmds);
            if ($gate = $this->writeGate($cli, ($newTr069 ? 'Enable' : 'Disable') . " TR-069 OMCI on {$onu->serial_number} (VLAN {$tr069Vlan})")) {
                return $gate->with('success', 'Panel details saved; TR-069 OMCI on OLT was not changed.');
            }
            $onu->update(['tr069_enabled' => $newTr069]);
            $messages[] = 'TR-069 OMCI ' . ($newTr069 ? "enabled on VLAN {$tr069Vlan}" : 'disabled');
        }

        return back()->with('success', "ONU '{$onu->serial_number}' saved." . ($messages ? ' ' . implode(', ', $messages) . '.' : ''));
    }

    public function bulkVlan(Request $request, Olt $olt)
    {
        $request->validate(['pon_port' => 'required|string', 'vlan' => 'required|integer|min:1|max:4094']);

        $ponPort = (string) $request->input('pon_port');
        $vlan = $request->integer('vlan');
        $onus = OltDiscoveredOnu::where('olt_id', $olt->id)->where('pon_port', $ponPort)->where('status', 'authorized')->whereNotNull('ont_id')->get();

        if ($onus->isEmpty()) {
            return back()->with('warning', "No authorized ONUs found on {$ponPort}.");
        }

        $driver = $this->oltService->driverFor($olt);
        $cmds = [];
        foreach ($onus as $onu) {
            $old = is_numeric($onu->vlan) ? (int) $onu->vlan : null;
            foreach ($driver->buildChangeVlanCommands($ponPort, $onu->ont_id, $vlan, (string) $onu->connection_mode, $old) as $k => $c) {
                if ($k !== 'save') {
                    $cmds["o{$onu->id}_{$k}"] = $c;
                }
            }
        }
        $cmds['save'] = $driver->buildSaveConfigCommands()['save'] ?? 'admin save';

        $cli = $this->runWrite($olt, $cmds);
        if ($gate = $this->writeGate($cli, "Bulk VLAN {$vlan} for {$onus->count()} ONUs on {$ponPort}")) return $gate;

        foreach ($onus as $onu) {
            $onu->update(['vlan' => $vlan]);
        }
        AuditLog::log('OLT', 'Bulk Port VLAN', "Changed VLAN to {$vlan} for {$onus->count()} ONUs on {$ponPort}.");
        return back()->with('success', $this->okMsg($cli, "VLAN {$vlan} applied to {$onus->count()} ONUs on {$ponPort}."));
    }

    public function bulkOnuAction(Request $request)
    {
        $request->validate([
            'action'  => 'required|in:reboot,enable,disable,change_vlan,change_profile',
            'onu_ids' => 'required|array|min:1|max:100',
        ]);

        $action = $request->input('action');
        $onus = OltDiscoveredOnu::with('olt')->whereIn('id', $request->input('onu_ids'))->where('status', 'authorized')->whereNotNull('ont_id')->get();
        if ($onus->isEmpty()) {
            return back()->with('error', 'No eligible (authorized, provisioned) ONUs selected.');
        }

        $okCount = 0;
        $errors = [];
        $dryCmds = [];

        foreach ($onus->groupBy('olt_id') as $group) {
            $olt = $group->first()->olt;
            if (!$olt) continue;
            $driver = $this->oltService->driverFor($olt);
            $cmds = [];

            foreach ($group as $onu) {
                $built = match ($action) {
                    'reboot'         => $driver->buildRebootOntCommands((string) $onu->pon_port, $onu->ont_id, (string) $onu->serial_number),
                    'enable'         => $driver->buildToggleAdminCommands((string) $onu->pon_port, $onu->ont_id, true, (string) $onu->serial_number),
                    'disable'        => $driver->buildToggleAdminCommands((string) $onu->pon_port, $onu->ont_id, false, (string) $onu->serial_number),
                    'change_vlan'    => $driver->buildChangeVlanCommands((string) $onu->pon_port, $onu->ont_id, max(1, min(4094, $request->integer('bulk_vlan', 4002))), (string) $onu->connection_mode, is_numeric($onu->vlan) ? (int) $onu->vlan : null),
                    'change_profile' => $olt->qos_push
                        ? $driver->buildChangeProfileCommands((string) $onu->pon_port, $onu->ont_id, $this->qosProfileFor($olt, (string) $request->input('bulk_profile', '50M')), $this->qosProfileFor($olt, (string) $request->input('bulk_profile', '50M')))
                        : [],
                };
                foreach ($built as $k => $c) {
                    if ($k !== 'save') {
                        $cmds["onu{$onu->id}_{$k}"] = $c;
                    }
                }
            }

            $isPanelOnlyProfile = $action === 'change_profile' && !$olt->qos_push;

            if (!$isPanelOnlyProfile) {
                if (empty($cmds)) {
                    $errors[] = "{$olt->name}: nothing to execute for this action";
                    continue;
                }
                if ($action !== 'reboot') {
                    $cmds['save'] = $driver->buildSaveConfigCommands()['save'] ?? 'admin save';
                }
                $cli = $this->runWrite($olt, $cmds);
                if (!empty($cli['dry_run'])) {
                    $dryCmds = array_merge($dryCmds, $cli['planned'] ?? []);
                    continue;
                }
                if (!$cli['success']) {
                    $errors[] = "{$olt->name}: {$cli['error']}";
                    continue;
                }
            }

            foreach ($group as $onu) {
                match ($action) {
                    'enable'         => $onu->update(['admin_status' => 'enabled', 'admin_source' => null, 'oper_status' => $onu->los_alarm ? 'los' : 'online', 'offline_reason' => null]),
                    'disable'        => $onu->update(['admin_status' => 'disabled', 'admin_source' => 'manual', 'oper_status' => 'disabled', 'offline_reason' => 'Administratively disabled']),
                    'change_vlan'    => $onu->update(['vlan' => max(1, min(4094, $request->integer('bulk_vlan', 4002)))]),
                    'change_profile' => (function () use ($onu, $request) {
                        $p = (string) $request->input('bulk_profile', '50M');
                        $onu->update(['bandwidth_profile' => $p, 'download_profile' => $p, 'upload_profile' => $p]);
                    })(),
                    default => null,
                };
                $okCount++;
            }
        }

        foreach ($onus->pluck('olt_id')->unique() as $affectedOltId) {
            $this->oltService->recalculatePortCounts((int) $affectedOltId);
        }
        AuditLog::log('OLT', 'Bulk ONU Action', "Bulk '{$action}': {$okCount} applied, " . count($errors) . ' OLT errors.');

        $resp = back();
        if (!empty($dryCmds)) {
            $resp = $resp->with('dry_run', "Bulk '{$action}' — DRY-RUN: nothing was sent to the OLT and nothing was changed.")->with('dry_run_cmds', $dryCmds);
        }
        if (!empty($errors)) {
            return $resp->with('error', "Bulk '{$action}' partly failed (database unchanged for failed OLTs): " . implode('; ', $errors));
        }
        return $okCount > 0 ? $resp->with('success', "Bulk '{$action}' applied to {$okCount} ONUs.") : $resp;
    }

    public function rebootChassis(Request $request, Olt $olt)
    {
        if ($request->input('confirm') !== 'REBOOT') {
            return back()->with('error', 'Chassis reboot cancelled: confirmation text "REBOOT" was not provided.');
        }
        $cli = $this->runWrite($olt, $this->oltService->driverFor($olt)->buildRebootChassisCommands());
        if ($gate = $this->writeGate($cli, "Reboot chassis of {$olt->name}")) return $gate;

        AuditLog::log('OLT', 'Reboot Chassis', "Rebooted chassis on {$olt->name}.");
        return back()->with('success', "OLT chassis '{$olt->name}' reboot command sent. All subscribers on it will drop.");
    }

    public function saveConfiguration(Olt $olt)
    {
        $cli = $this->runWrite($olt, $this->oltService->driverFor($olt)->buildSaveConfigCommands());
        if ($gate = $this->writeGate($cli, "Save running configuration on {$olt->name}")) return $gate;

        AuditLog::log('OLT', 'Save Config', "Saved running configuration on {$olt->name}.");
        return back()->with('success', $this->okMsg($cli, "Running configuration saved on '{$olt->name}'."));
    }

    public function executeCustomCommand(Request $request, Olt $olt): JsonResponse
    {
        $raw = (string) $request->input('command');
        $command = OltCommandGuard::sanitize($raw);
        if ($command === null) {
            return response()->json(['success' => false, 'output' => 'ERROR: command rejected (empty, too long, or contains control characters / "?").'], 422);
        }

        $risk = OltCommandGuard::classify($command);
        if ($risk !== 'read') {
            if (!Auth::user() || !Auth::user()->hasPermission('manage_settings')) {
                return response()->json(['success' => false, 'output' => 'ERROR: only administrators can run configuration commands from the terminal.'], 403);
            }
            if (!OltSettings::bool('olt_cli_write_enabled')) {
                return response()->json(['success' => false, 'output' => "BLOCKED: configuration commands are disabled in the CLI terminal.\nOnly show/info/display commands are allowed. An administrator can enable this in OLT Settings → Safety & Automation."], 403);
            }
            if ($risk === 'danger' && $request->input('confirm') !== 'CONFIRM') {
                return response()->json(['success' => false, 'needs_confirm' => true, 'output' => 'This looks like a DESTRUCTIVE command. Confirmation required.'], 409);
            }
        }

        $res = $this->oltService->executeBatch($olt, ['cmd' => $command], ['source' => 'cli']);
        AuditLog::log('OLT', 'CLI Command', "[{$risk}] '{$command}' on {$olt->name}.");

        if (!empty($res['dry_run'])) {
            $out = "DRY-RUN (safe mode): this configuration command was NOT sent to the OLT.\n> {$command}";
        } elseif ($res['success']) {
            $out = ($res['outputs']['cmd'] ?? '') ?: '[Empty output]';
        } else {
            $out = "ERROR: {$res['error']}";
        }

        return response()->json([
            'success'   => $res['success'],
            'dry_run'   => !empty($res['dry_run']),
            'risk'      => $risk,
            'transport' => $res['transport'],
            'command'   => $command,
            'output'    => $out,
            'timestamp' => now()->format('H:i:s'),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    // ONT removal for deleted subscribers + ONU ↔ subscriber linking
    // ─────────────────────────────────────────────────────────────────

    public function processRemovals(Request $request, OltOnuRemoval $removal)
    {
        $ids = $request->input('onu_ids');
        $res = $removal->processPending(is_array($ids) ? array_map('intval', $ids) : null, true);

        if ($res['total'] === 0) {
            return back()->with('success', 'No ONTs are waiting for removal.');
        }
        if ($res['dry_run']) {
            return back()
                ->with('dry_run', "Remove {$res['total']} ONT(s) from the OLT — DRY-RUN: nothing was sent to the OLT and nothing was changed.")
                ->with('dry_run_cmds', $res['planned']);
        }

        $summary = "Removed {$res['removed']}, failed {$res['failed']}, skipped {$res['skipped']}." . ($res['messages'] ? ' ' . implode(' | ', $res['messages']) : '');
        if ($res['blocked']) {
            return back()->with('error', $res['blocked']);
        }
        return $res['failed'] > 0 ? back()->with('error', $summary) : back()->with('success', $summary);
    }

    public function cancelRemoval(OltDiscoveredOnu $onu, OltOnuRemoval $removal)
    {
        $removal->keepOnOlt($onu);
        return back()->with('success', "ONT '{$onu->serial_number}' will stay on the OLT (no longer queued for removal).");
    }

    public function linkSubscriber(Request $request, Olt $olt, OltDiscoveredOnu $onu)
    {
        if ((int) $onu->olt_id !== (int) $olt->id) {
            abort(404);
        }
        if ($onu->removal_pending) {
            return back()->with('error', 'This ONU is queued for removal from the OLT; it cannot be linked to a subscriber.');
        }
        $data = $request->validate(['subscriber_id' => 'nullable|exists:subscribers,id']);
        $sub = $data['subscriber_id'] ? Subscriber::find($data['subscriber_id']) : null;
        $updates = ['subscriber_id' => $sub?->id];
        if ($sub && trim((string) ($onu->name ?? '')) === '') {
            $updates['name'] = \Illuminate\Support\Str::limit((string) ($sub->full_name ?: $sub->username), 120, '');
        }
        $onu->update($updates);

        $provSvc = app(\App\Services\SubscriberRouterProvisioningService::class);
        $provRes = $provSvc->assignSubscriberToOnu($onu->fresh(), $sub?->id, [
            'skip_onu_update'   => true,
            'preserve_onu_name' => true,
        ]);
        $note = $provSvc->formatResultNote($provRes);

        AuditLog::log('OLT', 'Link ONU', "ONU {$onu->serial_number} " . ($sub ? "linked to subscriber '{$sub->full_name}'." : 'unlinked from its subscriber.'));
        return back()->with('success', $sub
            ? ("ONU '{$onu->serial_number}' linked to {$sub->full_name}." . ($note !== '' ? " {$note}" : '') . " If that subscriber is deleted, this ONT will be removed from the OLT.")
            : "ONU '{$onu->serial_number}' unlinked.");
    }

    // Slot/card changes are intentionally NOT automated: cards are synced read-only from the OLT.
    public function provisionCard(Request $request, Olt $olt, $cardId)
    {
        return back()->with('error', 'Line-card provisioning is disabled in the panel for safety. Slots are read from the OLT; change cards through the OLT CLI.');
    }

    public function rebootCard(Olt $olt, $cardId)
    {
        return back()->with('error', 'Line-card reboot is disabled in the panel for safety (it would drop every subscriber on that card). Use the OLT CLI.');
    }

    public function deprovisionCard(Olt $olt, $cardId)
    {
        return back()->with('error', 'Line-card de-provisioning is disabled in the panel for safety. Use the OLT CLI.');
    }

    // ─────────────────────────────────────────────────────────────────

    /** A splitter port must exist, not be faulty/fed-to-FAT, and not already carry another ONU. */
    private function odbPortError($odbId, $odbPort, int $ignoreOnuId): ?string
    {
        if (!$odbId || !$odbPort) {
            return null;
        }
        $odb = OltOdb::find($odbId);
        if (!$odb) {
            return 'The selected splitter does not exist.';
        }
        $odbPort = (int) $odbPort;
        if ($odbPort < 1 || $odbPort > $odb->total_ports) {
            return "Splitter '{$odb->name}' has only {$odb->total_ports} ports; port {$odbPort} does not exist.";
        }
        if ($odb->splitter_role === 'primary') {
            $childFat = $odb->children()->where('parent_port', $odbPort)->first();
            if ($childFat) {
                return "Port {$odbPort} of Primary splitter '{$odb->name}' feeds FAT box '{$childFat->name}'. Assign the subscriber ONU to a port on the FAT box instead.";
            }
        }
        if ($odb->portState($odbPort) === 'faulty') {
            return "Port {$odbPort}" . ($odb->portLabel($odbPort) ? " ({$odb->portLabel($odbPort)})" : '') . " of splitter '{$odb->name}' is marked FAULTY. Mark it Free on ODB / Splitters before assigning an ONU.";
        }
        $holder = OltDiscoveredOnu::where('odb_id', $odb->id)->where('odb_port', $odbPort)->where('id', '!=', $ignoreOnuId)->first();
        if ($holder) {
            return "Port {$odbPort}" . ($odb->portLabel($odbPort) ? " ({$odb->portLabel($odbPort)})" : '') . " of splitter '{$odb->name}' is already used by ONU {$holder->serial_number}.";
        }
        return null;
    }

    private function defaultCredentialsForVendor(?string $vendor): array
    {
        $v = strtolower((string) $vendor);
        if (str_contains($v, 'huawei')) return ['root', 'admin'];
        if (str_contains($v, 'zte')) return ['zte', 'zte'];
        if (str_contains($v, 'nokia')) return ['isadmin', 'isadmin'];
        return ['admin', 'admin'];
    }

    private function sortedCards(int $oltId)
    {
        return OltCard::where('olt_id', $oltId)->get()->sortBy(function ($card) {
            $slot = strtoupper($card->slot_number);
            if (in_array($slot, ['NT', 'CFNT', 'CONTROL', '0/0', 'SLOT-0'], true)) return -1;
            if (preg_match('/(\d+)\/(\d+)\/(\d+)/', $slot, $m)) return (int) $m[3];
            if (preg_match('/(\d+)$/', $slot, $m)) return (int) $m[1];
            return 99;
        })->values();
    }

    /** Placeholder ports/cards are created ONLY for demo/mock hosts, never for a real OLT. */
    private function ensureDemoChassisBaseline(Olt $olt): void
    {
        if (!$this->oltService->isMock((string) $olt->ip_address)) {
            return;
        }
        $vLower = strtolower((string) $olt->vendor);

        $cap = max(1, min(64, (int) ($olt->pon_port_capacity ?: 16)));
        if (OltPort::where('olt_id', $olt->id)->count() === 0) {
            for ($i = 1; $i <= $cap; $i++) {
                $name = AirtelFibreArchitecture::ponInterfaceName($olt->vendor, $i);
                OltPort::create(['olt_id' => $olt->id, 'name' => $name, 'status' => 'active', 'admin_status' => 'enabled', 'pon_type' => 'GPON', 'max_onus' => 128, 'authorized_onus' => 0]);
            }
        }
        if (OltGePort::where('olt_id', $olt->id)->count() === 0) {
            foreach (['XGE 1/2/1', 'XGE 1/2/2'] as $geName) {
                OltGePort::create(['olt_id' => $olt->id, 'name' => $geName, 'speed' => '10G', 'status' => 'up', 'type' => 'optical']);
            }
        }
        if (OltCard::where('olt_id', $olt->id)->count() === 0) {
            foreach ([['NT', 'CFNT-B', 'active'], ['1/1/1', 'CGLT-A', 'active'], ['1/1/2', 'Empty', 'unprovisioned']] as [$slot, $type, $st]) {
                OltCard::create(['olt_id' => $olt->id, 'slot_number' => $slot, 'card_type' => $type, 'status' => $st, 'temperature' => $st === 'active' ? '42°C' : 'N/A']);
            }
        }
    }
}
