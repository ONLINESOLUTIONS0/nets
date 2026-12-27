<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Models\OltOdb;
use App\Models\OltPort;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\AirtelFibreArchitecture;
use App\Services\OltService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Mobile App & Field Installer API for Airtel two-stage FTTH provisioning:
 * OLT -> PON Port -> Primary Splitter (1:16 / 1:8) -> FAT Box (1:8 / 1:16) -> Drop Port (1..N).
 */
class InstallerApiController extends Controller
{
    public function __construct(private readonly OltService $oltService)
    {
    }

    private function normalizePon(string $raw): string
    {
        return strtoupper(preg_replace('/^(?:GPON|EPON|PON)\s+/i', '', trim($raw)) ?? '');
    }

    private function authenticateRequest(Request $request): ?User
    {
        $user = Auth::user();
        if (!$user) {
            $token = $request->bearerToken() ?: (string) $request->header('X-Installer-Token', '');
            if ($token !== '') {
                $user = User::where('api_token', hash('sha256', $token))->first();
            }
        }
        if (!$user) {
            return null;
        }
        $allowed = $user->is_admin
            || strtolower((string) $user->role) === 'admin'
            || $user->hasPermission('manage_olts')
            || $user->hasPermission('manage_subscribers');
        return $allowed ? $user : null;
    }

    private function unauthorized(): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Unauthenticated or insufficient permissions for field installer.'], 401);
    }

    /** Mobile app login: exchanges username/password for a bearer API token. */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('username', $data['username'])->first();
        if (!$user || !Hash::check($data['password'], (string) $user->password)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid username or password.'], 401);
        }

        $allowed = $user->is_admin
            || strtolower((string) $user->role) === 'admin'
            || $user->hasPermission('manage_olts')
            || $user->hasPermission('manage_subscribers');
        if (!$allowed) {
            return response()->json(['status' => 'error', 'message' => 'Account lacks OLT / subscriber installer permission.'], 403);
        }

        $plain = Str::random(48);
        $user->forceFill(['api_token' => hash('sha256', $plain)])->save();

        return response()->json([
            'status' => 'ok',
            'token'  => $plain,
            'user'   => [
                'id'       => $user->id,
                'username' => $user->username,
                'role'     => $user->role,
            ],
        ]);
    }

    /** Cascading OLT -> PON -> Primary (1:16/1:8) -> FAT (1:8/1:16) hierarchy for mobile app dropdowns. */
    public function tree(Request $request): JsonResponse
    {
        if (!$this->authenticateRequest($request)) {
            return $this->unauthorized();
        }

        $oltsQ = Olt::orderBy('name');
        if ($request->filled('olt_id')) {
            $oltsQ->where('id', $request->integer('olt_id'));
        }
        $olts = $oltsQ->get();
        $oltIds = $olts->pluck('id');

        $portsByOlt = OltPort::whereIn('olt_id', $oltIds)->orderBy('id')->get()
            ->sortBy(fn (OltPort $p) => sprintf('%06d-%06d', (int) $p->port_number, (int) $p->id))
            ->groupBy('olt_id');
        $odbsByPon = OltOdb::with(['parent', 'children', 'onus' => fn ($q) => $q->where('removal_pending', false)])
            ->whereIn('olt_id', $oltIds)
            ->orderByRaw("CASE WHEN splitter_role = 'primary' THEN 0 ELSE 1 END")
            ->orderBy('parent_port')
            ->orderBy('id')
            ->get()
            ->groupBy('pon_port_id');

        $result = $olts->map(function (Olt $olt) use ($portsByOlt, $odbsByPon, $request) {
            $ports = $portsByOlt->get($olt->id, collect());
            if ($request->filled('pon_port_id')) {
                $ports = $ports->where('id', $request->integer('pon_port_id'))->values();
            }

            return [
                'id'         => $olt->id,
                'name'       => $olt->name,
                'vendor'     => $olt->vendor,
                'ip_address' => $olt->ip_address,
                'pon_ports'  => $ports->map(function (OltPort $port) use ($odbsByPon) {
                    $all = $odbsByPon->get($port->id, collect());
                    $primaries = $all->where('splitter_role', 'primary')->values();
                    $fats = $all->where('splitter_role', '!=', 'primary')->values();
                    $fatsByParent = $fats->groupBy('parent_id');

                    $serializeFat = function (OltOdb $fat) {
                        $feas = $fat->feasibilitySummary();
                        return [
                            'id'            => $fat->id,
                            'name'          => $fat->name,
                            'fat_name'      => $fat->fat_name,
                            'fat_location'  => $fat->fat_location,
                            'splitter_type' => $fat->splitter_type,
                            'total_ports'   => (int) $fat->total_ports,
                            'parent_id'     => $fat->parent_id,
                            'parent_port'   => $fat->parent_port,
                            'feeder_cable'  => $fat->feeder_cable,
                            'install_status'=> $fat->install_status,
                            'latitude'      => $fat->latitude,
                            'longitude'     => $fat->longitude,
                            'feasibility'   => $feas,
                        ];
                    };

                    return [
                        'id'           => $port->id,
                        'name'         => $port->name,
                        'port_number'  => $port->port_number,
                        'description'  => $port->description,
                        'display_name' => $port->display_name,
                        'tx_power'     => $port->tx_power,
                        'primaries'    => $primaries->map(function (OltOdb $pri) use ($fatsByParent, $serializeFat) {
                            $children = $fatsByParent->get($pri->id, collect())->sortBy('parent_port')->values();
                            return [
                                'id'                   => $pri->id,
                                'name'                 => $pri->name,
                                'splitter_type'        => $pri->splitter_type,
                                'total_ports'          => (int) $pri->total_ports,
                                'recommended_fat_type' => AirtelFibreArchitecture::recommendedFatType($pri->splitter_type),
                                'install_status'       => $pri->install_status,
                                'fats'                 => $children->map($serializeFat)->values(),
                            ];
                        })->values(),
                        'unlinked_fats' => $fatsByParent->get(null, collect())->merge($fatsByParent->get('', collect()))->map($serializeFat)->values(),
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'status' => 'ok',
            'olts'   => $result,
        ]);
    }

    /** Return subscriber & ONU search lists for mobile app installation dropdowns / QR scan lookup. */
    public function lookups(Request $request): JsonResponse
    {
        if (!$this->authenticateRequest($request)) {
            return $this->unauthorized();
        }

        $subs = Subscriber::orderBy('full_name')
            ->get(['id', 'full_name', 'pppoe_username', 'phone', 'address'])
            ->map(fn ($s) => [
                'id'      => $s->id,
                'name'    => $s->full_name,
                'pppoe'   => $s->pppoe_username,
                'phone'   => $s->phone,
                'address' => $s->address,
            ]);

        $onus = OltDiscoveredOnu::orderByRaw("CASE WHEN status = 'unauthorized' THEN 0 ELSE 1 END")
            ->orderBy('serial_number')
            ->get(['id', 'olt_id', 'pon_port', 'serial_number', 'status', 'oper_status', 'odb_id', 'odb_port', 'subscriber_id', 'name', 'rx_power']);

        return response()->json([
            'status'      => 'ok',
            'subscribers' => $subs,
            'onus'        => $onus,
        ]);
    }

    /** Return exact 1..N port matrix (e.g. 1..8 or 1..16 or 1..32) for a selected FAT box. */
    public function fatPorts(Request $request, OltOdb $odb): JsonResponse
    {
        if (!$this->authenticateRequest($request)) {
            return $this->unauthorized();
        }

        return response()->json([
            'status' => 'ok',
            'fat'    => $this->serializeFatDetail($odb),
            'ports'  => $this->buildPortGrid($odb),
        ]);
    }

    /**
     * Mobile app & field installer endpoint: bind a customer installation to exact FAT Port (1..8 or 1..16).
     * Automatically updates the FAT port label/status, links the ONU/subscriber, and marks the FAT box installed.
     */
    public function install(Request $request): JsonResponse
    {
        $actor = $this->authenticateRequest($request);
        if (!$actor) {
            return $this->unauthorized();
        }

        $data = $request->validate([
            'odb_id'        => 'required|exists:olt_odbs,id',
            'odb_port'      => 'required|integer|min:1|max:64',
            'onu_id'        => 'nullable|exists:olt_discovered_onus,id',
            'serial_number' => 'nullable|string|max:60',
            'subscriber_id' => 'nullable|exists:subscribers,id',
            'port_label'    => 'nullable|string|max:60',
            'drop_note'     => 'nullable|string|max:80',
            'opm_dbm'       => 'nullable|numeric|min:-45|max:10',
            'drop_meters'   => 'nullable|integer|min:1|max:5000',
            'latitude'      => 'nullable|numeric',
            'longitude'     => 'nullable|numeric',
            'mode'          => 'nullable|in:install,reserve',
        ]);

        $odb = OltOdb::with(['olt', 'ponPort', 'parent.ponPort', 'children'])->findOrFail($data['odb_id']);
        $portNum = (int) $data['odb_port'];
        $mode = $data['mode'] ?? 'install';

        if ($portNum < 1 || $portNum > (int) $odb->total_ports) {
            return response()->json([
                'status'  => 'error',
                'message' => "FAT '{$odb->name}' ({$odb->splitter_type}) only has ports 1–{$odb->total_ports}. Port {$portNum} does not exist.",
            ], 422);
        }

        if ($odb->splitter_role === 'primary' && $odb->children()->where('parent_port', $portNum)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Port {$portNum} of Primary '{$odb->name}' feeds a FAT box. Select the FAT box instead.",
            ], 422);
        }

        if ($odb->portState($portNum) === 'faulty') {
            return response()->json([
                'status'  => 'error',
                'message' => "Port {$portNum} of '{$odb->name}' is marked FAULTY and cannot be used for installation.",
            ], 422);
        }

        $onu = null;
        $rawSerial = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim((string) ($data['serial_number'] ?? ''))));
        if (!empty($data['onu_id'])) {
            $onu = OltDiscoveredOnu::find($data['onu_id']);
        } elseif ($rawSerial !== '') {
            $onu = OltDiscoveredOnu::where('serial_number', $rawSerial)
                ->when($odb->olt_id, fn ($q) => $q->where('olt_id', $odb->olt_id))
                ->first()
                ?? OltDiscoveredOnu::where('serial_number', $rawSerial)->first();
        }

        $holder = OltDiscoveredOnu::where('odb_id', $odb->id)
            ->where('odb_port', $portNum)
            ->where('removal_pending', false)
            ->when($onu, fn ($q) => $q->where('id', '!=', $onu->id))
            ->first();
        if ($holder) {
            return response()->json([
                'status'  => 'error',
                'message' => "Port {$portNum} of '{$odb->name}' is already occupied by ONU {$holder->serial_number}.",
            ], 422);
        }

        $subscriber = !empty($data['subscriber_id']) ? Subscriber::find($data['subscriber_id']) : null;
        $odbPon = $odb->ponPort?->name ?? $odb->parent?->ponPort?->name;

        if ($onu && $onu->status === 'unauthorized' && !empty($odbPon) && !empty($onu->pon_port)
            && $this->normalizePon((string) $onu->pon_port) !== $this->normalizePon((string) $odbPon)) {
            return response()->json([
                'status'  => 'error',
                'message' => "ONT {$onu->serial_number} is on {$onu->pon_port}, while FAT {$odb->name} is on {$odbPon}. Select matching PON/Primary.",
            ], 422);
        }

        $label = trim((string) ($data['port_label'] ?? ''));
        if ($label === '' && $subscriber) {
            $label = mb_substr((string) $subscriber->full_name, 0, 60);
        } elseif ($label === '' && $onu) {
            $label = mb_substr((string) ($onu->name ?: $onu->serial_number), 0, 60);
        }

        $dropNote = trim((string) ($data['drop_note'] ?? ''));

        // Provision on the OLT (or preview in dry-run) whenever an unprovisioned/new serial is installed
        $oltProvisioned = null;
        if ($mode === 'install' && $odb->olt && (($onu && $onu->status !== 'authorized') || (!$onu && $rawSerial !== ''))) {
            $ponPort = (string) ($odbPon ?: $onu?->pon_port ?: 'GPON 1/1/1/1');
            $normTarget = $this->normalizePon($ponPort);
            $usedIds = OltDiscoveredOnu::where('olt_id', $odb->olt->id)
                ->where('status', 'authorized')
                ->whereNotNull('ont_id')
                ->get(['pon_port', 'ont_id'])
                ->filter(fn ($o) => $this->normalizePon((string) $o->pon_port) === $normTarget)
                ->pluck('ont_id')->map(fn ($v) => (int) $v)->all();

            $ontId = 1;
            while (in_array($ontId, $usedIds, true) && $ontId <= 128) {
                $ontId++;
            }
            if ($ontId <= 128) {
                $sn = $onu ? strtoupper((string) $onu->serial_number) : $rawSerial;
                $vlan = (int) ($odb->zone?->default_vlan ?: 100);
                $driver = $this->oltService->driverFor($odb->olt);
                $cmds = $driver->buildAuthorizeCommands($ponPort, $ontId, $sn, [
                    'vlan'        => $vlan,
                    'qos_profile' => $odb->olt->default_qos_profile ?: 'DEFAULT',
                    'description' => $subscriber?->full_name ?: ($label ?: "ONT_{$ontId}"),
                ]);
                $cli = $this->oltService->executeBatch($odb->olt, $cmds, ['source' => 'web-installer']);
                if (empty($cli['success'])) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'OLT provisioning failed: ' . ($cli['error'] ?? 'CLI error'),
                    ], 422);
                }
                $oltProvisioned = ['pon_port' => $ponPort, 'ont_id' => $ontId, 'vlan' => $vlan, 'serial' => $sn, 'dry_run' => !empty($cli['dry_run'])];
            }
        }

        DB::transaction(function () use ($odb, $portNum, &$onu, $subscriber, $label, $dropNote, $data, $mode, $oltProvisioned) {
            if ($onu) {
                $upd = [
                    'odb_id'          => $odb->id,
                    'odb_port'        => $portNum,
                    'removal_pending' => false,
                ];
                if ($oltProvisioned) {
                    $upd['pon_port'] = $oltProvisioned['pon_port'];
                    $upd['ont_id'] = $oltProvisioned['ont_id'];
                    $upd['vlan'] = $oltProvisioned['vlan'];
                    $upd['status'] = 'authorized';
                    $upd['oper_status'] = 'online';
                    $upd['authorized_at'] = now();
                } elseif ($odb->ponPort && empty($onu->pon_port)) {
                    $upd['pon_port'] = $odb->ponPort->name;
                }
                if ($subscriber) {
                    $upd['subscriber_id'] = $subscriber->id;
                    $upd['name'] = $onu->name ?: $subscriber->full_name;
                }
                if ($dropNote !== '') {
                    $upd['address_note'] = $dropNote;
                }
                $onu->update($upd);
            } elseif ($oltProvisioned) {
                $onu = OltDiscoveredOnu::create([
                    'olt_id'          => $odb->olt_id,
                    'pon_port'        => $oltProvisioned['pon_port'],
                    'serial_number'   => $oltProvisioned['serial'],
                    'vendor'          => substr($oltProvisioned['serial'], 0, 4),
                    'status'          => 'authorized',
                    'oper_status'     => 'online',
                    'subscriber_id'   => $subscriber?->id,
                    'zone_id'         => $odb->zone_id,
                    'odb_id'          => $odb->id,
                    'odb_port'        => $portNum,
                    'ont_id'          => $oltProvisioned['ont_id'],
                    'vlan'            => $oltProvisioned['vlan'],
                    'name'            => $subscriber?->full_name ?: ($label ?: $oltProvisioned['serial']),
                    'admin_status'    => 'enabled',
                    'removal_pending' => false,
                    'authorized_at'   => now(),
                ]);
            }

            $labels = $odb->port_labels ?: [];
            if ($label !== '') {
                $labels[(string) $portNum] = $label;
                ksort($labels, SORT_NUMERIC);
            }

            $meta = $odb->port_meta ?: [];
            $state = $onu ? 'free' : 'reserved';
            $entryNoteParts = [];
            if ($dropNote !== '') $entryNoteParts[] = $dropNote;
            if (!empty($data['drop_meters'])) $entryNoteParts[] = $data['drop_meters'] . 'm';
            if (isset($data['opm_dbm']) && $data['opm_dbm'] !== '') $entryNoteParts[] = 'OPM ' . $data['opm_dbm'] . 'dBm';
            $combinedNote = implode(' • ', $entryNoteParts);

            if ($state !== 'free' || $combinedNote !== '' || (isset($data['opm_dbm']) && $data['opm_dbm'] !== '')) {
                $entry = ['state' => $state];
                if ($combinedNote !== '') {
                    $entry['note'] = mb_substr($combinedNote, 0, 80);
                } elseif (!empty($meta[(string) $portNum]['note'])) {
                    $entry['note'] = $meta[(string) $portNum]['note'];
                }
                if (isset($data['opm_dbm']) && $data['opm_dbm'] !== '') {
                    $entry['opm_dbm'] = (float) $data['opm_dbm'];
                }
                $meta[(string) $portNum] = $entry;
            } else {
                unset($meta[(string) $portNum]);
            }

            $fatUpd = [
                'port_labels'    => $labels ?: null,
                'port_meta'      => $meta ?: null,
                'install_status' => 'installed',
                'installed_on'   => $odb->installed_on ?: now()->toDateString(),
            ];
            if (isset($data['latitude'])) {
                $fatUpd['latitude'] = $data['latitude'];
            }
            if (isset($data['longitude'])) {
                $fatUpd['longitude'] = $data['longitude'];
            }
            $odb->update($fatUpd);
        });

        if ($odb->olt_id) {
            $this->oltService->recalculatePortCounts((int) $odb->olt_id);
        }

        AuditLog::log(
            'OLT',
            'Installer Port Assignment',
            "Installer ({$actor->username}) assigned Port {$portNum} on FAT '{$odb->name}' ({$odb->splitter_type})"
            . ($label ? " to '{$label}'" : '')
            . ($onu ? " [ONU {$onu->serial_number}]" : '') . '.'
        );

        $odb->refresh();
        return response()->json([
            'status'  => 'ok',
            'message' => "Port {$portNum} of FAT '{$odb->name}' ({$odb->splitter_type}) saved" . ($label ? " for {$label}" : '') . '.',
            'fat'     => $this->serializeFatDetail($odb),
            'ports'   => $this->buildPortGrid($odb),
            'onu'     => $onu ? [
                'id'            => $onu->id,
                'serial_number' => $onu->serial_number,
                'odb_id'        => $onu->odb_id,
                'odb_port'      => $onu->odb_port,
                'subscriber_id' => $onu->subscriber_id,
            ] : null,
        ]);
    }

    private function serializeFatDetail(OltOdb $odb): array
    {
        $odb->loadMissing(['olt', 'ponPort', 'parent.ponPort', 'onus' => fn ($q) => $q->where('removal_pending', false)]);
        return [
            'id'            => $odb->id,
            'name'          => $odb->name,
            'fat_name'      => $odb->fat_name,
            'fat_location'  => $odb->fat_location,
            'splitter_role' => $odb->splitter_role,
            'splitter_type' => $odb->splitter_type,
            'total_ports'   => (int) $odb->total_ports,
            'olt_name'      => optional($odb->olt)->name,
            'pon_port'      => optional($odb->ponPort)->name ?: optional(optional($odb->parent)->ponPort)->name,
            'primary_name'  => optional($odb->parent)->name,
            'primary_type'  => optional($odb->parent)->splitter_type,
            'primary_leg'   => $odb->parent_port,
            'install_status'=> $odb->install_status,
            'feasibility'   => $odb->feasibilitySummary(),
        ];
    }

    private function buildPortGrid(OltOdb $odb): array
    {
        $odb->loadMissing(['onus' => fn ($q) => $q->where('removal_pending', false)->with('subscriber'), 'children']);
        $byPort = $odb->onus->where('removal_pending', false)->whereNotNull('odb_port')->keyBy('odb_port');
        $children = $odb->children->whereNotNull('parent_port')->keyBy('parent_port');
        $ports = [];
        for ($i = 1; $i <= (int) $odb->total_ports; $i++) {
            $occ = $byPort->get($i);
            $child = $children->get($i);
            $state = $occ ? 'occupied' : ($child ? 'primary_leg' : $odb->portState($i));
            $ports[] = [
                'port'            => $i,
                'label'           => $odb->portLabel($i),
                'state'           => $state,
                'note'            => $odb->portNote($i),
                'child_fat'       => $child ? ($child->fat_name ?: $child->name) : null,
                'onu_id'          => $occ ? $occ->id : null,
                'onu_serial'      => $occ ? $occ->serial_number : null,
                'oper_status'     => $occ ? $occ->oper_status : null,
                'rx_power'        => $occ ? ($occ->rx_power ?: $occ->signal_strength) : null,
                'subscriber_id'   => $occ ? $occ->subscriber_id : null,
                'subscriber_name' => $occ ? optional($occ->subscriber)->full_name : null,
            ];
        }
        return $ports;
    }
}
