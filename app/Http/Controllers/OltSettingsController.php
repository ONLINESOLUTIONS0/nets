<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Olt;
use App\Models\OltAuthPreset;
use App\Models\OltAlertState;
use App\Services\OltSettings;
use Illuminate\Support\Facades\DB;
use App\Models\OltBackup;
use App\Models\OltDiscoveredOnu;
use App\Models\OltOdb;
use App\Models\OltOnuType;
use App\Models\OltPort;
use App\Models\OltTcontProfile;
use App\Models\OltVlanProfile;
use App\Models\OltZone;
use App\Services\AirtelFibreArchitecture;
use Illuminate\Http\Request;

/**
 * Manages SmartOLT global profiles, zones, ODB splitters, ONU types, presets, and backups.
 */
class OltSettingsController extends Controller
{
    public function settings(Request $request)
    {
        $tab = $request->query('tab', 'zones');
        $zones = OltZone::with(['olts:id,zone_id,name', 'engineers:id,username,full_name'])
            ->withCount(['odbs', 'onus'])
            ->orderBy('district')
            ->orderBy('name')
            ->get();
        $engineers = \App\Models\User::where('is_active', true)->orderBy('full_name')->orderBy('username')->get();
        $speedProfiles = OltTcontProfile::orderBy('eir_kbps')->get();
        $onuTypes = OltOnuType::withCount('onus')->orderBy('vendor')->orderBy('name')->get();
        $vlans = OltVlanProfile::with('olt')->orderBy('vlan_id')->get();
        $presets = OltAuthPreset::with(['olt', 'zone', 'onuType'])->orderBy('name')->get();
        $backups = OltBackup::with('olt')->latest()->limit(50)->get();
        $olts = Olt::orderBy('name')->get();

        $automation = [];
        foreach (array_keys(OltSettings::defaults()) as $k) {
            $automation[$k] = OltSettings::get($k);
        }
        $alertStates = $tab === 'automation'
            ? OltAlertState::with('olt')->orderByDesc('active')->orderByDesc('updated_at')->limit(40)->get()
            : collect();
        $commandLog = $tab === 'audit'
            ? DB::table('olt_command_logs')
                ->leftJoin('olts', 'olts.id', '=', 'olt_command_logs.olt_id')
                ->leftJoin('users', 'users.id', '=', 'olt_command_logs.user_id')
                ->select('olt_command_logs.*', 'olts.name as olt_name', 'users.username as user_name')
                ->orderByDesc('olt_command_logs.id')->limit(200)->get()
            : collect();

        $pendingRemovals = $tab === 'automation'
            ? \App\Models\OltDiscoveredOnu::with('olt')->where('removal_pending', true)->orderBy('removal_requested_at')->get()
            : collect();

        return view('olts.settings', compact(
            'tab', 'zones', 'engineers', 'speedProfiles', 'onuTypes', 'vlans', 'presets', 'backups', 'olts',
            'automation', 'pendingRemovals', 'alertStates', 'commandLog'
        ));
    }

    public function updateAutomation(Request $request)
    {
        $data = $request->validate([
            'olt_write_mode'                 => 'required|in:dry_run,live',
            'olt_removal_max_per_run'        => 'required|integer|min:1|max:200',
            'olt_alert_pon_threshold'        => 'required|integer|min:2|max:64',
            'olt_alert_temp_c'               => 'required|integer|min:30|max:120',
            'olt_alert_cpu_pct'              => 'required|integer|min:30|max:100',
            'olt_alert_mem_pct'              => 'required|integer|min:30|max:100',
            'olt_alert_failures_before_down' => 'required|integer|min:1|max:20',
            'olt_alert_reminder_minutes'     => 'required|integer|min:5|max:10080',
        ]);

        $previousMode = OltSettings::writeMode();
        if ($data['olt_write_mode'] === 'live' && $previousMode !== 'live' && $request->input('confirm_live') !== 'LIVE') {
            return back()->with('error', 'Live mode was NOT enabled: type LIVE in the confirmation box to allow the panel to change configuration on real OLTs.');
        }

        foreach ($data as $key => $value) {
            OltSettings::set($key, $value);
        }
        foreach (['olt_allow_unverified_vendors', 'olt_cli_write_enabled', 'olt_remove_onu_on_subscriber_delete', 'olt_alerts_enabled', 'olt_alert_new_onu'] as $flag) {
            OltSettings::set($flag, $request->boolean($flag) ? '1' : '0');
        }

        AuditLog::log('OLT', 'Safety Settings', "Write mode: {$previousMode} → {$data['olt_write_mode']}; ONT removal on subscriber delete " . ($request->boolean('olt_remove_onu_on_subscriber_delete') ? 'ON' : 'OFF') . '; CLI write ' . ($request->boolean('olt_cli_write_enabled') ? 'ON' : 'OFF') . '.');

        return redirect()->route('olts.settings', ['tab' => 'automation'])->with('success', 'Safety & automation settings saved.');
    }

    public function storeZone(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'code'           => 'nullable|string|max:30',
            'city'           => 'nullable|string|max:100',
            'district'       => 'nullable|string|max:120',
            'default_vlan'   => 'nullable|integer|min:1|max:4094',
            'description'    => 'nullable|string|max:500',
            'olt_ids'        => 'nullable|array',
            'olt_ids.*'      => 'exists:olts,id',
            'engineer_ids'   => 'nullable|array',
            'engineer_ids.*' => 'exists:users,id',
        ]);
        $district = trim((string) ($data['district'] ?? $data['city'] ?? ''));
        $city = trim((string) ($data['city'] ?? $district));
        $zone = OltZone::create([
            'name'         => $data['name'],
            'code'         => $data['code'] ?? null,
            'city'         => $city !== '' ? $city : null,
            'district'     => $district !== '' ? $district : null,
            'default_vlan' => $data['default_vlan'] ?? null,
            'description'  => $data['description'] ?? null,
        ]);
        if (!empty($data['olt_ids'])) {
            Olt::whereIn('id', $data['olt_ids'])->update(['zone_id' => $zone->id]);
        }
        if (!empty($data['engineer_ids'])) {
            $zone->engineers()->sync($data['engineer_ids']);
        }
        AuditLog::log('OLT', 'Create Zone', "Created District/Zone '{$zone->name}'" . ($zone->district ? " (District: {$zone->district})" : '') . '.');
        return redirect()->route('olts.settings', ['tab' => 'zones'])->with('success', "District Zone '{$zone->name}' created.");
    }

    public function updateZone(Request $request, OltZone $zone)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'code'           => 'nullable|string|max:30',
            'city'           => 'nullable|string|max:100',
            'district'       => 'nullable|string|max:120',
            'default_vlan'   => 'nullable|integer|min:1|max:4094',
            'description'    => 'nullable|string|max:500',
            'olt_ids'        => 'nullable|array',
            'olt_ids.*'      => 'exists:olts,id',
            'engineer_ids'   => 'nullable|array',
            'engineer_ids.*' => 'exists:users,id',
        ]);
        $district = trim((string) ($data['district'] ?? $data['city'] ?? ''));
        $city = trim((string) ($data['city'] ?? $district));
        $zone->update([
            'name'         => $data['name'],
            'code'         => $data['code'] ?? null,
            'city'         => $city !== '' ? $city : null,
            'district'     => $district !== '' ? $district : null,
            'default_vlan' => $data['default_vlan'] ?? null,
            'description'  => $data['description'] ?? null,
        ]);
        if ($request->has('olt_ids_submitted') || $request->has('olt_ids')) {
            $newOltIds = array_values(array_unique(array_map('intval', (array) ($data['olt_ids'] ?? []))));
            Olt::where('zone_id', $zone->id)->whereNotIn('id', $newOltIds ?: [0])->update(['zone_id' => null]);
            if (!empty($newOltIds)) {
                Olt::whereIn('id', $newOltIds)->update(['zone_id' => $zone->id]);
            }
        }
        if ($request->has('engineer_ids_submitted') || $request->has('engineer_ids')) {
            $zone->engineers()->sync(array_values(array_unique(array_map('intval', (array) ($data['engineer_ids'] ?? [])))));
        }
        AuditLog::log('OLT', 'Update Zone', "Updated District/Zone '{$zone->name}'.");
        return redirect()->route('olts.settings', ['tab' => 'zones'])->with('success', "District Zone '{$zone->name}' updated.");
    }

    public function deleteZone(OltZone $zone)
    {
        $name = $zone->name;
        $zone->delete();
        AuditLog::log('OLT', 'Delete Zone', "Deleted OLT Zone '{$name}'.");
        return redirect()->route('olts.settings', ['tab' => 'zones'])->with('success', "Zone '{$name}' removed.");
    }

    public function storeProfile(Request $request)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:60',
            'direction'        => 'required|in:both,download,upload',
            'traffic_type'     => 'required|in:internet,iptv,voip,tr069',
            'pon_type'         => 'required|in:any,gpon,xg,xgs',
            'olt_profile_name' => 'nullable|string|max:80',
            'cir_kbps'         => 'required|integer|min:0',
            'air_kbps'         => 'required|integer|min:0',
            'eir_kbps'         => 'required|integer|min:64',
            'tcont_type'       => 'required|integer|min:1|max:5',
            'is_default'       => 'nullable|boolean',
        ]);
        $data['olt_profile_name'] = $data['olt_profile_name'] ?: ('HSI_' . $data['name']);
        $data['is_default'] = $request->boolean('is_default');

        if ($data['is_default']) {
            OltTcontProfile::query()->update(['is_default' => false]);
        }

        OltTcontProfile::create($data);
        AuditLog::log('OLT', 'Create Speed Profile', "Created speed profile '{$data['name']}'.");
        return redirect()->route('olts.settings', ['tab' => 'profiles'])->with('success', "Speed profile '{$data['name']}' created.");
    }

    public function deleteProfile(OltTcontProfile $profile)
    {
        $name = $profile->name;
        $profile->delete();
        AuditLog::log('OLT', 'Delete Speed Profile', "Deleted speed profile '{$name}'.");
        return redirect()->route('olts.settings', ['tab' => 'profiles'])->with('success', "Profile '{$name}' deleted.");
    }

    public function storeOnuType(Request $request)
    {
        $data = $request->validate([
            'name'                 => 'required|string|max:100',
            'vendor'               => 'required|string|max:60',
            'pon_type'             => 'required|in:GPON,EPON,XGS-PON',
            'ethernet_ports'       => 'required|integer|min:1|max:24',
            'wifi_ssids'           => 'required|integer|min:0|max:8',
            'voip_ports'           => 'required|integer|min:0|max:4',
            'capability'           => 'required|in:Bridge/Route,Bridge,Route',
            'default_profile_hint' => 'nullable|string|max:16',
        ]);
        $data['has_catv'] = $request->boolean('has_catv');
        OltOnuType::create($data);
        AuditLog::log('OLT', 'Create ONU Type', "Added ONU model '{$data['name']}'.");
        return redirect()->route('olts.settings', ['tab' => 'onu-types'])->with('success', "ONU type '{$data['name']}' added.");
    }

    public function deleteOnuType(OltOnuType $onuType)
    {
        $name = $onuType->name;
        $onuType->delete();
        return redirect()->route('olts.settings', ['tab' => 'onu-types'])->with('success', "ONU type '{$name}' removed.");
    }

    public function storeVlan(Request $request)
    {
        $data = $request->validate([
            'olt_id'       => 'nullable|exists:olts,id',
            'vlan_id'      => 'required|integer|min:1|max:4094',
            'name'         => 'required|string|max:100',
            'service_type' => 'required|in:internet,management,iptv,voip',
            'svlan'        => 'nullable|integer|min:1|max:4094',
        ]);
        $data['dhcp_snooping'] = $request->boolean('dhcp_snooping');
        $data['igmp_snooping'] = $request->boolean('igmp_snooping');
        $data['is_default'] = $request->boolean('is_default');

        OltVlanProfile::create($data);
        AuditLog::log('OLT', 'Create VLAN Profile', "Added VLAN {$data['vlan_id']} ({$data['name']}).");
        return redirect()->route('olts.settings', ['tab' => 'vlans'])->with('success', "VLAN {$data['vlan_id']} added.");
    }

    public function deleteVlan(OltVlanProfile $vlan)
    {
        $vid = $vlan->vlan_id;
        $vlan->delete();
        return redirect()->route('olts.settings', ['tab' => 'vlans'])->with('success', "VLAN {$vid} deleted.");
    }

    public function storePreset(Request $request)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:100',
            'olt_id'           => 'nullable|exists:olts,id',
            'pon_port_pattern' => 'nullable|string|max:60',
            'vendor_prefix'    => 'nullable|string|max:16',
            'onu_type_id'      => 'nullable|exists:olt_onu_types,id',
            'zone_id'          => 'nullable|exists:olt_zones,id',
            'connection_mode'  => 'required|in:Route,Bridge',
            'wan_mode'         => 'required|in:pppoe,dhcp,static,bridge',
            'vlan_id'          => 'required|integer|min:1|max:4094',
            'download_profile' => 'required|string|max:60',
            'upload_profile'   => 'required|string|max:60',
        ]);
        $data['tr069_enabled'] = $request->boolean('tr069_enabled');
        $data['is_active'] = true;

        OltAuthPreset::create($data);
        return redirect()->route('olts.settings', ['tab' => 'presets'])->with('success', "Authorization preset '{$data['name']}' created.");
    }

    public function deletePreset(OltAuthPreset $preset)
    {
        $preset->delete();
        return redirect()->route('olts.settings', ['tab' => 'presets'])->with('success', 'Preset deleted.');
    }

    public function odbs(Request $request)
    {
        $olts = Olt::withCount('ports')->orderBy('name')->get();
        $showAllOlts = $request->input('olt_id') === 'all';
        $selectedOlt = (!$showAllOlts && $request->filled('olt_id'))
            ? ($olts->firstWhere('id', $request->integer('olt_id')) ?? $olts->first())
            : $olts->first();

        $q = OltOdb::with(['zone', 'olt', 'ponPort', 'parent', 'children', 'onus.subscriber'])
            ->orderBy('olt_id')
            ->orderBy('pon_port_id')
            ->orderByRaw("CASE WHEN splitter_role = 'primary' THEN 0 ELSE 1 END")
            ->orderBy('parent_port')
            ->orderBy('id');
        if ($selectedOlt && !$showAllOlts) {
            $q->where('olt_id', $selectedOlt->id);
        }
        if ($request->filled('pon_port_id')) {
            $q->where('pon_port_id', $request->integer('pon_port_id'));
        }
        if (in_array($request->input('status'), ['installed', 'not_installed'], true)) {
            $q->where('install_status', $request->input('status'));
        }
        if (in_array($request->input('role'), ['primary', 'fat'], true)) {
            $q->where('splitter_role', $request->input('role'));
        }
        $odbs = $q->get();
        $zones = OltZone::orderBy('name')->get();
        $ports = OltPort::with('olt')->orderBy('olt_id')->orderBy('id')->get()
            ->sortBy(fn (OltPort $p) => sprintf('%06d-%06d-%06d', (int) $p->olt_id, (int) $p->port_number, (int) $p->id))
            ->values();
        $selectedOltPorts = $selectedOlt
            ? OltPort::with(['odbs' => fn ($x) => $x->with([
                    'parent',
                    'children' => fn ($c) => $c->with(['onus' => fn ($q) => $q->where('removal_pending', false)]),
                    'onus' => fn ($q) => $q->where('removal_pending', false)->with('subscriber'),
                ])
                    ->orderByRaw("CASE WHEN splitter_role = 'primary' THEN 0 ELSE 1 END")
                    ->orderBy('parent_port')
                    ->orderBy('id')])
                ->where('olt_id', $selectedOlt->id)
                ->orderBy('id')
                ->get()
                ->sortBy(fn (OltPort $p) => sprintf('%06d-%06d', (int) $p->port_number, (int) $p->id))
                ->values()
            : collect();
        $primaries = OltOdb::with([
                'olt', 'ponPort', 'zone',
                'children' => fn ($x) => $x->with(['onus' => fn ($q) => $q->where('removal_pending', false)->with('subscriber:id,full_name')])->orderBy('parent_port')->orderBy('id'),
            ])
            ->where('splitter_role', 'primary')
            ->when($selectedOlt && !$showAllOlts, fn ($x) => $x->where('olt_id', $selectedOlt->id))
            ->when($request->filled('pon_port_id'), fn ($x) => $x->where('pon_port_id', $request->integer('pon_port_id')))
            ->when(in_array($request->input('status'), ['installed', 'not_installed'], true), fn ($x) => $x->where('install_status', $request->input('status')))
            ->orderBy('olt_id')
            ->orderBy('pon_port_id')
            ->orderBy('id')
            ->get()
            ->sortBy(fn (OltOdb $pr) => sprintf('%06d-%06d-%06d', (int) $pr->olt_id, (int) ($pr->ponPort?->port_number ?? 999999), (int) $pr->id))
            ->values();
        $unlinkedFats = OltOdb::with(['zone', 'olt', 'ponPort', 'onus' => fn ($q) => $q->where('removal_pending', false)->with('subscriber')])
            ->where('splitter_role', '!=', 'primary')
            ->whereNull('parent_id')
            ->when($selectedOlt && !$showAllOlts, fn ($x) => $x->where('olt_id', $selectedOlt->id))
            ->when($request->filled('pon_port_id'), fn ($x) => $x->where('pon_port_id', $request->integer('pon_port_id')))
            ->orderBy('olt_id')
            ->orderBy('pon_port_id')
            ->orderBy('id')
            ->get();
        $allPrimaries = OltOdb::with(['olt', 'ponPort', 'children:id,parent_id,parent_port,name,fat_name'])
            ->where('splitter_role', 'primary')
            ->orderBy('olt_id')
            ->orderBy('pon_port_id')
            ->orderBy('name')
            ->get()
            ->sortBy(fn (OltOdb $pr) => sprintf('%06d-%06d-%06d', (int) $pr->olt_id, (int) ($pr->ponPort?->port_number ?? 999999), (int) $pr->id))
            ->values();
        $airtelPresets = AirtelFibreArchitecture::presets();

        return view('olts.odbs', compact(
            'odbs', 'zones', 'olts', 'ports', 'primaries', 'allPrimaries', 'unlinkedFats',
            'selectedOlt', 'selectedOltPorts', 'showAllOlts', 'airtelPresets'
        ));
    }

    /** Focused Page 2: shows ONLY the selected Primary Splitter and its Secondary / FAT boxes. */
    public function showPrimary(OltOdb $odb)
    {
        if ($odb->splitter_role !== 'primary') {
            if ($odb->parent_id) {
                return redirect()->route('olts.odbs.primary', $odb->parent_id);
            }
            return redirect()->route('olts.odbs', ['olt_id' => $odb->olt_id]);
        }

        $odb->load([
            'olt', 'ponPort', 'zone',
            'children' => fn ($x) => $x->with([
                    'zone',
                    'ponPort',
                    'parent',
                    'onus' => fn ($q) => $q->where('removal_pending', false)->with('subscriber'),
                ])
                ->orderBy('parent_port')
                ->orderBy('id'),
        ]);
        $siblingPrimaries = OltOdb::with('ponPort')
            ->where('olt_id', $odb->olt_id)
            ->where('splitter_role', 'primary')
            ->orderBy('pon_port_id')
            ->orderBy('id')
            ->get()
            ->sortBy(fn (OltOdb $pr) => sprintf('%06d-%06d', (int) ($pr->ponPort?->port_number ?? 999999), (int) $pr->id))
            ->values();
        $zones = OltZone::orderBy('name')->get();

        return view('olts.odb-primary', [
            'primary'          => $odb,
            'fats'             => $odb->children,
            'siblingPrimaries' => $siblingPrimaries,
            'zones'            => $zones,
        ]);
    }

    /** Update an OLT's declared PON port capacity (e.g. 4, 8, 16, 32 PON ports). */
    public function updatePonCapacity(Request $request, Olt $olt)
    {
        $data = $request->validate([
            'pon_port_capacity' => 'required|integer|min:1|max:64',
        ]);
        $newCap = (int) $data['pon_port_capacity'];
        $existing = OltPort::where('olt_id', $olt->id)->count();
        if ($newCap < $existing) {
            return back()->with('error', "OLT '{$olt->name}' already has {$existing} PON port(s); remove unused PON ports before shrinking capacity to {$newCap}.");
        }
        $olt->update(['pon_port_capacity' => $newCap]);
        AuditLog::log('OLT', 'Update PON Capacity', "Set PON capacity of '{$olt->name}' to {$newCap} port(s).");
        return redirect()->route('olts.odbs', ['olt_id' => $olt->id])->with('success', "OLT '{$olt->name}' PON capacity updated to {$newCap} port(s).");
    }

    /** Manually create PON port(s) for an OLT (batch up to OLT capacity, or single manual port). */
    public function storePonPorts(Request $request, Olt $olt)
    {
        $data = $request->validate([
            'mode'               => 'nullable|in:batch,single',
            'count'              => 'nullable|integer|min:1|max:64',
            'start_port'         => 'nullable|integer|min:1|max:64',
            'port_number'        => 'nullable|integer|min:1|max:64',
            'name'               => 'nullable|string|max:80',
            'description'        => 'nullable|string|max:100',
            'description_prefix' => 'nullable|string|max:60',
            'pon_type'           => 'nullable|in:GPON,EPON,XGS-PON',
            'tx_power'           => 'nullable|string|max:24',
        ]);

        $mode = $data['mode'] ?? 'batch';
        $cap = max(1, min(64, (int) ($olt->pon_port_capacity ?: 16)));
        $existingPorts = OltPort::where('olt_id', $olt->id)->orderBy('id')->get();
        $existingCount = $existingPorts->count();
        $remaining = max(0, $cap - $existingCount);

        if ($remaining === 0) {
            return back()->with('error', "OLT '{$olt->name}' already has {$existingCount}/{$cap} PON ports configured. Update OLT PON capacity first if it supports more ports.");
        }

        $existingNames = $existingPorts->pluck('name')->map(fn ($n) => mb_strtolower(trim((string) $n)))->flip();
        $existingNums = $existingPorts->map(fn ($p) => (int) $p->port_number)->flip();
        $ponType = $data['pon_type'] ?? 'GPON';
        $txPower = trim((string) ($data['tx_power'] ?? '')) ?: null;

        if ($mode === 'single') {
            $portNum = (int) ($data['port_number'] ?? 0);
            if ($portNum < 1 || $portNum > $cap) {
                return back()->withInput()->with('error', "Port # must be between 1 and {$cap} (OLT '{$olt->name}' has {$cap} PON capacity).");
            }
            $ifaceName = trim((string) ($data['name'] ?? '')) ?: AirtelFibreArchitecture::ponInterfaceName($olt->vendor, $portNum);
            if ($existingNames->has(mb_strtolower($ifaceName)) || $existingNums->has($portNum)) {
                return back()->withInput()->with('error', "PON Port #{$portNum} ('{$ifaceName}') already exists on OLT '{$olt->name}'.");
            }

            OltPort::create([
                'olt_id'       => $olt->id,
                'name'         => $ifaceName,
                'description'  => trim((string) ($data['description'] ?? '')) ?: null,
                'pon_type'     => $ponType,
                'tx_power'     => $txPower,
                'status'       => 'active',
                'admin_status' => 'enabled',
                'max_onus'     => 128,
            ]);

            AuditLog::log('OLT', 'Add PON Port', "Manually added PON port '{$ifaceName}' on '{$olt->name}'.");
            return redirect()->route('olts.odbs', ['olt_id' => $olt->id])->with('success', "Added PON Port '{$ifaceName}' on OLT '{$olt->name}'.");
        }

        $wantCount = (int) ($data['count'] ?? $remaining);
        if ($wantCount < 1) {
            return back()->with('error', 'Specify at least 1 PON port to add.');
        }
        if ($wantCount > $remaining) {
            return back()->withInput()->with('error', "OLT '{$olt->name}' is a {$cap}-PON OLT with {$existingCount} existing port(s). You can add at most {$remaining} more PON port(s).");
        }

        $startPort = max(1, min($cap, (int) ($data['start_port'] ?? 1)));
        $descPrefix = trim((string) ($data['description_prefix'] ?? ''));
        $created = 0;

        DB::transaction(function () use ($olt, $cap, $startPort, $wantCount, $ponType, $txPower, $descPrefix, &$existingNames, &$existingNums, &$created) {
            for ($n = $startPort; $n <= $cap && $created < $wantCount; $n++) {
                $ifaceName = AirtelFibreArchitecture::ponInterfaceName($olt->vendor, $n);
                if ($existingNums->has($n) || $existingNames->has(mb_strtolower($ifaceName))) {
                    continue;
                }
                OltPort::create([
                    'olt_id'       => $olt->id,
                    'name'         => $ifaceName,
                    'description'  => $descPrefix !== '' ? "{$descPrefix} {$n}" : null,
                    'pon_type'     => $ponType,
                    'tx_power'     => $txPower,
                    'status'       => 'active',
                    'admin_status' => 'enabled',
                    'max_onus'     => 128,
                ]);
                $existingNums->put($n, true);
                $existingNames->put(mb_strtolower($ifaceName), true);
                $created++;
            }
        });

        AuditLog::log('OLT', 'Batch Add PON Ports', "Created {$created} PON port(s) on OLT '{$olt->name}' (capacity {$cap}).");
        return redirect()->route('olts.odbs', ['olt_id' => $olt->id])
            ->with($created > 0 ? 'success' : 'warning', $created > 0 ? "Added {$created} PON port(s) to OLT '{$olt->name}'." : 'No new free PON port slots found within capacity.');
    }

    /** Safely remove an empty PON port from an OLT. */
    public function deletePonPort(Olt $olt, OltPort $port)
    {
        if ((int) $port->olt_id !== (int) $olt->id) {
            abort(404);
        }
        if (OltOdb::where('pon_port_id', $port->id)->exists()) {
            return back()->with('error', "PON port '{$port->name}' still has Primary/FAT splitters attached; remove them first.");
        }
        if (OltDiscoveredOnu::where('olt_id', $olt->id)->where('pon_port', $port->name)->exists()) {
            return back()->with('error', "PON port '{$port->name}' has discovered ONUs linked to it and cannot be deleted.");
        }
        $pName = $port->name;
        $port->delete();
        AuditLog::log('OLT', 'Delete PON Port', "Removed empty PON port '{$pName}' from '{$olt->name}'.");
        return redirect()->route('olts.odbs', ['olt_id' => $olt->id])->with('success', "PON port '{$pName}' removed.");
    }

    public function storeOdb(Request $request)
    {
        $ratioRule = ['nullable', 'regex:' . AirtelFibreArchitecture::ratioRegex()];
        $data = $request->validate([
            'name'           => 'nullable|string|max:100',
            'fat_count'      => 'nullable|integer|min:1|max:64',
            'auto_fat_count' => 'nullable|integer|min:0|max:64',
            'auto_fat_type'  => $ratioRule,
            'zone_id'        => 'nullable|exists:olt_zones,id',
            'olt_id'         => 'nullable|exists:olts,id',
            'pon_port_id'    => 'nullable|exists:olt_ports,id',
            'splitter_type'  => $ratioRule,
            'manual_ports'   => 'nullable|integer|min:1|max:64',
            'splitter_role'  => 'nullable|in:primary,fat',
            'parent_id'      => 'nullable|exists:olt_odbs,id',
            'parent_port'    => 'nullable|integer|min:1|max:64',
            'feeder_cable'   => 'nullable|string|max:80',
            'latitude'       => 'nullable|numeric',
            'longitude'      => 'nullable|numeric',
            'location_notes' => 'nullable|string|max:255',
            'fat_name'       => 'nullable|string|max:100',
            'fat_location'   => 'nullable|string|max:255',
            'install_status' => 'nullable|in:installed,not_installed',
        ]);

        if (empty($data['splitter_type']) && !$request->filled('manual_ports')) {
            return back()->withInput()->with('error', 'Choose a splitter ratio or enter the number of ports (1–64).');
        }
        $data['splitter_type'] = AirtelFibreArchitecture::resolveRatio(
            $data['splitter_type'] ?? null,
            $request->filled('manual_ports') ? $request->integer('manual_ports') : null
        );
        unset($data['manual_ports']);

        $fatCount = max(1, (int) ($data['fat_count'] ?? 1));
        $autoFatCount = max(0, (int) ($data['auto_fat_count'] ?? 0));
        $autoFatType = $data['auto_fat_type'] ?? null;
        unset($data['fat_count'], $data['auto_fat_count'], $data['auto_fat_type']);

        $role = $data['splitter_role'] ?? 'fat';
        $data['splitter_role'] = $role;
        $rawName = trim((string) ($data['name'] ?? ''));

        if ($fatCount > 1 && ($role !== 'fat' || empty($data['parent_id']))) {
            return back()->withInput()->with('error', 'Batch FAT creation requires adding inside a Primary Splitter.');
        }
        if ($rawName === '' && ($role !== 'fat' || empty($data['parent_id']))) {
            return back()->withInput()->with('error', 'Splitter name is required.');
        }

        if (!empty($data['pon_port_id'])) {
            $selectedPon = OltPort::find($data['pon_port_id']);
            if ($selectedPon) {
                if (!empty($data['olt_id']) && (int) $data['olt_id'] !== (int) $selectedPon->olt_id) {
                    return back()->withInput()->with('error', "PON port '{$selectedPon->name}' belongs to a different OLT.");
                }
                $data['olt_id'] = $selectedPon->olt_id;
            }
        }

        $data['total_ports'] = AirtelFibreArchitecture::ratioDenominator($data['splitter_type']);
        $data['install_status'] = $data['install_status'] ?? 'not_installed';
        if ($data['install_status'] === 'installed') {
            $data['installed_on'] = now()->toDateString();
        }

        $parent = null;
        if ($role === 'primary') {
            if (empty($data['pon_port_id'])) {
                return back()->withInput()->with('error', 'Select a PON port on the OLT to add a Primary splitter.');
            }
            $data['name'] = $rawName;
            $data['parent_id'] = null;
            $data['parent_port'] = null;
        } elseif (!empty($data['parent_id'])) {
            $parent = OltOdb::find($data['parent_id']);
            if (!$parent || $parent->splitter_role !== 'primary') {
                return back()->withInput()->with('error', 'Fed-from splitter must have role Primary splitter.');
            }
            $data['olt_id'] = !empty($data['olt_id']) ? $data['olt_id'] : $parent->olt_id;
            $data['pon_port_id'] = !empty($data['pon_port_id']) ? $data['pon_port_id'] : $parent->pon_port_id;
            if ((int) $data['olt_id'] !== (int) $parent->olt_id || (int) $data['pon_port_id'] !== (int) $parent->pon_port_id) {
                return back()->withInput()->with('error', "FAT '{$rawName}' must belong to the same OLT and PON port as Primary '{$parent->name}'.");
            }
            $usedPorts = OltOdb::where('parent_id', $parent->id)->whereNotNull('parent_port')->pluck('parent_port')->map(fn ($v) => (int) $v)->flip();

            $existingChildNames = OltOdb::where('parent_id', $parent->id)->pluck('name');
            $existingOltNames = OltOdb::where('olt_id', $data['olt_id'])->pluck('name')->map(fn ($v) => mb_strtolower((string) $v))->flip();
            $nextSeqAfter = function (string $prefix) use ($existingChildNames, $existingOltNames): int {
                $maxSeq = 0;
                $regex = '/^' . preg_quote($prefix, '/') . '(\d+)$/i';
                foreach ($existingChildNames as $childName) {
                    if (preg_match($regex, (string) $childName, $m)) {
                        $maxSeq = max($maxSeq, (int) $m[1]);
                    }
                }
                $seq = $maxSeq + 1;
                while ($existingOltNames->has(mb_strtolower($prefix . str_pad((string) $seq, 2, '0', STR_PAD_LEFT)))) {
                    $seq++;
                }
                return $seq;
            };

            if ($fatCount > 1) {
                $openLegs = [];
                $startLeg = !empty($data['parent_port']) ? (int) $data['parent_port'] : 1;
                if ($startLeg < 1 || $startLeg > (int) $parent->total_ports) {
                    return back()->withInput()->with('error', "Primary '{$parent->name}' has only {$parent->total_ports} ports; port {$startLeg} does not exist.");
                }
                if (!empty($data['parent_port']) && $usedPorts->has($startLeg)) {
                    return back()->withInput()->with('error', "Port {$startLeg} of Primary '{$parent->name}' already feeds another FAT box.");
                }
                for ($leg = $startLeg; $leg <= (int) $parent->total_ports; $leg++) {
                    if (!$usedPorts->has($leg)) {
                        $openLegs[] = $leg;
                    }
                }
                for ($leg = 1; $leg < $startLeg; $leg++) {
                    if (!$usedPorts->has($leg)) {
                        $openLegs[] = $leg;
                    }
                }
                if (count($openLegs) < $fatCount) {
                    return back()->withInput()->with('error', "Primary '{$parent->name}' only has " . count($openLegs) . " free leg(s); cannot create {$fatCount} FAT box(es).");
                }

                $prefix = $rawName !== '' ? $rawName : $parent->name;
                $seq = $nextSeqAfter($prefix);
                $createdNames = [];

                DB::transaction(function () use ($fatCount, $openLegs, $prefix, &$seq, $existingOltNames, $data, $parent, &$createdNames) {
                    $pLabels = $parent->port_labels ?: [];
                    for ($i = 0; $i < $fatCount; $i++) {
                        while ($existingOltNames->has(mb_strtolower($prefix . str_pad((string) $seq, 2, '0', STR_PAD_LEFT)))) {
                            $seq++;
                        }
                        $suffix = str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
                        $fatCode = mb_substr($prefix . $suffix, 0, 100);
                        $leg = $openLegs[$i];
                        $row = $data;
                        $row['name'] = $fatCode;
                        $row['fat_name'] = !empty($data['fat_name'])
                            ? mb_substr(trim((string) $data['fat_name']) . $suffix, 0, 100)
                            : $fatCode;
                        $row['parent_port'] = $leg;
                        if (empty($row['feeder_cable'])) {
                            $row['feeder_cable'] = "F2-Leg-{$leg}";
                        }
                        $odb = OltOdb::create($row);
                        $existingOltNames->put(mb_strtolower($fatCode), true);
                        if ($parent->portLabel((int) $leg) === null) {
                            $pLabels[(string) $leg] = $odb->fat_name ?: $odb->name;
                        }
                        $createdNames[] = $fatCode;
                        $seq++;
                    }
                    if ($pLabels) {
                        ksort($pLabels, SORT_NUMERIC);
                        $parent->update(['port_labels' => $pLabels]);
                    }
                });

                $summary = count($createdNames) > 4
                    ? implode(', ', array_slice($createdNames, 0, 3)) . ' … ' . end($createdNames)
                    : implode(', ', $createdNames);
                AuditLog::log('OLT', 'Batch Create FAT Boxes', "Created {$fatCount} FAT(s) under '{$parent->name}': " . implode(', ', $createdNames) . " ({$data['splitter_type']}).");
                return back()->with('success', "Created {$fatCount} FAT box(es) under '{$parent->name}' ({$data['splitter_type']} • {$data['total_ports']} ports each): {$summary}.");
            }

            if (!empty($data['parent_port'])) {
                $pp = (int) $data['parent_port'];
                if ($pp < 1 || $pp > $parent->total_ports) {
                    return back()->withInput()->with('error', "Primary '{$parent->name}' has only {$parent->total_ports} ports; port {$pp} does not exist.");
                }
                if ($usedPorts->has($pp)) {
                    return back()->withInput()->with('error', "Port {$pp} of Primary '{$parent->name}' already feeds another FAT box.");
                }
            } else {
                // Auto-select the next free leg on the Primary splitter when creating a FAT inside it
                $assigned = null;
                for ($leg = 1; $leg <= (int) $parent->total_ports; $leg++) {
                    if (!$usedPorts->has($leg)) {
                        $assigned = $leg;
                        break;
                    }
                }
                if ($assigned === null) {
                    return back()->withInput()->with('error', "All {$parent->total_ports} ports of Primary '{$parent->name}' are already wired to FAT boxes.");
                }
                $data['parent_port'] = $assigned;
            }

            if ($rawName === '') {
                $seq = $nextSeqAfter($parent->name);
                $data['name'] = mb_substr($parent->name . str_pad((string) $seq, 2, '0', STR_PAD_LEFT), 0, 100);
                if (empty($data['fat_name'])) {
                    $data['fat_name'] = $data['name'];
                }
            } else {
                $data['name'] = $rawName;
            }
        } else {
            $data['name'] = $rawName;
            $data['parent_port'] = null;
        }

        $odb = OltOdb::create($data);
        if ($parent && $odb->parent_port && $parent->portLabel((int) $odb->parent_port) === null) {
            $pLabels = $parent->port_labels ?: [];
            $pLabels[(string) $odb->parent_port] = $odb->fat_name ?: $odb->name;
            ksort($pLabels, SORT_NUMERIC);
            $parent->update(['port_labels' => $pLabels]);
        }

        if ($role === 'primary' && $autoFatCount > 0) {
            $toCreate = min($autoFatCount, (int) $odb->total_ports);
            $fatRatio = AirtelFibreArchitecture::resolveRatio($autoFatType ?: AirtelFibreArchitecture::recommendedFatType($odb->splitter_type));
            $fatPorts = AirtelFibreArchitecture::ratioDenominator($fatRatio);
            $existingOltNames = OltOdb::where('olt_id', $odb->olt_id)->pluck('name')->map(fn ($v) => mb_strtolower((string) $v))->flip();
            $pLabels = $odb->port_labels ?: [];
            $seq = 1;
            $fatNames = [];
            for ($leg = 1; $leg <= $toCreate; $leg++) {
                while ($existingOltNames->has(mb_strtolower($odb->name . str_pad((string) $seq, 2, '0', STR_PAD_LEFT)))) {
                    $seq++;
                }
                $fatCode = mb_substr($odb->name . str_pad((string) $seq, 2, '0', STR_PAD_LEFT), 0, 100);
                OltOdb::create([
                    'olt_id'         => $odb->olt_id,
                    'pon_port_id'    => $odb->pon_port_id,
                    'zone_id'        => $odb->zone_id,
                    'name'           => $fatCode,
                    'fat_name'       => $fatCode,
                    'feeder_cable'   => "F2-Leg-{$leg}",
                    'splitter_type'  => $fatRatio,
                    'splitter_role'  => 'fat',
                    'parent_id'      => $odb->id,
                    'parent_port'    => $leg,
                    'total_ports'    => $fatPorts,
                    'install_status' => $odb->install_status,
                    'installed_on'   => $odb->installed_on,
                ]);
                $existingOltNames->put(mb_strtolower($fatCode), true);
                $pLabels[(string) $leg] = $fatCode;
                $fatNames[] = $fatCode;
                $seq++;
            }
            if ($pLabels) {
                ksort($pLabels, SORT_NUMERIC);
                $odb->update(['port_labels' => $pLabels]);
            }
            AuditLog::log('OLT', 'Create ODB Splitter', "Created Primary '{$odb->name}' ({$odb->splitter_type}) + {$toCreate} FAT(s) ({$fatRatio}): " . implode(', ', $fatNames));
            return back()->with('success', "Primary splitter '{$odb->name}' ({$odb->splitter_type} • {$odb->total_ports} legs) created with {$toCreate} FAT box(es) ({$fatRatio}).");
        }

        AuditLog::log('OLT', 'Create ODB Splitter', "Created ODB '{$data['name']}' ({$data['splitter_type']}, role={$role}).");
        return back()->with('success', ($role === 'primary' ? 'Primary' : 'Secondary / FAT') . " splitter '{$data['name']}' ({$data['splitter_type']} • {$data['total_ports']} ports) created.");
    }

    /** Dynamically resize/update one Primary or FAT splitter from the ODB manager. */
    public function updateOdb(Request $request, OltOdb $odb)
    {
        $ratioRule = ['nullable', 'regex:' . AirtelFibreArchitecture::ratioRegex()];
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'splitter_type'  => $ratioRule,
            'manual_ports'   => 'nullable|integer|min:1|max:64',
            'splitter_role'  => 'required|in:primary,fat',
            'parent_id'      => 'nullable|exists:olt_odbs,id',
            'parent_port'    => 'nullable|integer|min:1|max:64',
            'feeder_cable'   => 'nullable|string|max:80',
            'fat_name'       => 'nullable|string|max:100',
            'fat_location'   => 'nullable|string|max:255',
            'install_status' => 'required|in:installed,not_installed',
        ]);

        $finalRatio = AirtelFibreArchitecture::resolveRatio(
            $data['splitter_type'] ?? $odb->splitter_type,
            $request->filled('manual_ports') ? $request->integer('manual_ports') : null
        );
        $data['splitter_type'] = $finalRatio;
        $newTotal = AirtelFibreArchitecture::ratioDenominator($finalRatio);
        $maxOnuPort = (int) $odb->onus()->max('odb_port');
        if ($newTotal < $maxOnuPort) {
            return back()->with('error', "'{$odb->name}' has an ONU on port {$maxOnuPort}; cannot shrink to {$data['splitter_type']}.");
        }
        $maxChildPort = (int) $odb->children()->max('parent_port');
        if ($odb->children()->exists()) {
            if ($data['splitter_role'] !== 'primary') {
                return back()->with('error', "'{$odb->name}' currently feeds FAT box(es); detach them before changing it from Primary.");
            }
            if ($newTotal < $maxChildPort) {
                return back()->with('error', "Primary '{$odb->name}' feeds a FAT on leg {$maxChildPort}; cannot shrink to {$data['splitter_type']}.");
            }
        }

        $role = $data['splitter_role'];
        $parentId = $role === 'primary' ? null : (!empty($data['parent_id']) ? (int) $data['parent_id'] : null);
        $parentPort = ($role === 'primary' || $parentId === null || empty($data['parent_port'])) ? null : (int) $data['parent_port'];

        if ($parentId !== null) {
            $parent = OltOdb::find($parentId);
            if (!$parent || $parent->id === $odb->id || $parent->splitter_role !== 'primary' || (int) $parent->pon_port_id !== (int) $odb->pon_port_id) {
                return back()->with('error', "FAT '{$odb->name}' can only feed from a Primary splitter on the same PON port.");
            }
            if ($parentPort !== null) {
                if ($parentPort < 1 || $parentPort > (int) $parent->total_ports) {
                    return back()->with('error', "Primary '{$parent->name}' has only {$parent->total_ports} ports; leg {$parentPort} does not exist.");
                }
                if (OltOdb::where('parent_id', $parent->id)->where('parent_port', $parentPort)->where('id', '!=', $odb->id)->exists()) {
                    return back()->with('error', "Leg {$parentPort} of Primary '{$parent->name}' is already used by another FAT box.");
                }
            }
        }

        $odb->update([
            'name'           => trim($data['name']),
            'splitter_type'  => $data['splitter_type'],
            'total_ports'    => $newTotal,
            'splitter_role'  => $role,
            'parent_id'      => $parentId,
            'parent_port'    => $parentPort,
            'feeder_cable'   => trim((string) ($data['feeder_cable'] ?? '')) ?: null,
            'fat_name'       => trim((string) ($data['fat_name'] ?? '')) ?: null,
            'fat_location'   => trim((string) ($data['fat_location'] ?? '')) ?: null,
            'install_status' => $data['install_status'],
            'installed_on'   => $data['install_status'] === 'installed' ? ($odb->installed_on ?: now()->toDateString()) : null,
        ]);

        AuditLog::log('OLT', 'Update ODB Splitter', "Updated '{$odb->name}' ({$odb->splitter_type}, {$newTotal} ports).");
        return back()->with('success', "Updated '{$odb->name}' ({$data['splitter_type']} • {$newTotal} ports).");
    }

    /** Give each output port (1..N) of a splitter / FAT box a custom name, state (free/reserved/faulty), and drop note. */
    public function saveOdbPorts(Request $request, OltOdb $odb)
    {
        $request->validate([
            'labels'   => 'nullable|array',
            'labels.*' => 'nullable|string|max:60',
            'states'   => 'nullable|array',
            'states.*' => 'nullable|in:free,reserved,faulty',
            'notes'    => 'nullable|array',
            'notes.*'  => 'nullable|string|max:80',
        ]);

        $activePorts = $odb->onus()->whereNotNull('odb_port')->pluck('odb_port')->map(fn ($v) => (int) $v)->flip();
        $clean = [];
        $seen = [];
        foreach (($request->input('labels') ?? []) as $n => $label) {
            $n = (int) $n;
            $label = trim((string) $label);
            if ($n < 1 || $n > $odb->total_ports || $label === '') {
                continue;
            }
            $key = mb_strtolower($label);
            if (isset($seen[$key])) {
                return back()->withInput()->with('error', "The name '{$label}' is used for port {$seen[$key]} and port {$n} of {$odb->name}. Names must be different inside one splitter — nothing was saved.");
            }
            $seen[$key] = $n;
            $clean[(string) $n] = $label;
        }
        ksort($clean, SORT_NUMERIC);

        $cleanMeta = [];
        $states = $request->input('states') ?? [];
        $notes = $request->input('notes') ?? [];
        for ($n = 1; $n <= $odb->total_ports; $n++) {
            $st = $activePorts->has($n) ? 'free' : ($states[$n] ?? $states[(string) $n] ?? 'free');
            if (!in_array($st, ['free', 'reserved', 'faulty'], true)) {
                $st = 'free';
            }
            $nt = trim((string) ($notes[$n] ?? $notes[(string) $n] ?? ''));
            if ($st !== 'free' || $nt !== '') {
                $entry = ['state' => $st];
                if ($nt !== '') {
                    $entry['note'] = $nt;
                }
                $cleanMeta[(string) $n] = $entry;
            }
        }

        $odb->update([
            'port_labels' => $clean ?: null,
            'port_meta'   => $cleanMeta ?: null,
        ]);
        AuditLog::log('OLT', 'Name Splitter Ports', "Updated ports for splitter '{$odb->name}' (" . count($clean) . " named, " . count($cleanMeta) . " flagged).");
        return back()->with('success', 'Saved ' . count($clean) . " port name(s) and drop statuses for {$odb->name}.");
    }

    public function deleteOdb(OltOdb $odb)
    {
        $name = $odb->name;
        $oltId = $odb->olt_id;
        $wasViewingThisPrimary = str_contains((string) request()->headers->get('referer'), '/olts/odbs/primary/' . $odb->id);
        $odb->delete();
        AuditLog::log('OLT', 'Delete ODB Splitter', "Deleted splitter '{$name}'.");
        if ($wasViewingThisPrimary) {
            return redirect()->route('olts.odbs', ['olt_id' => $oltId])->with('success', "Primary splitter '{$name}' deleted.");
        }
        return back()->with('success', "Splitter '{$name}' deleted.");
    }

    /**
     * Save PON-port labels and the name / FAT box / location / install status of every splitter of one OLT.
     * PON port labels are display names only — the OLT's own interface name (used to match ONUs) is never changed.
     */
    public function saveLayout(Request $request, Olt $olt)
    {
        $ratioRule = ['required', 'regex:' . AirtelFibreArchitecture::ratioRegex()];
        $request->validate([
            'ports'                    => 'nullable|array',
            'ports.*.label'            => 'nullable|string|max:80',
            'odbs'                     => 'nullable|array',
            'odbs.*.name'              => 'required|string|max:100',
            'odbs.*.splitter_type'     => $ratioRule,
            'odbs.*.fat_name'          => 'nullable|string|max:100',
            'odbs.*.fat_location'      => 'nullable|string|max:255',
            'odbs.*.install_status'    => 'required|in:installed,not_installed',
            'odbs.*.splitter_role'     => 'nullable|in:primary,fat',
            'odbs.*.parent_id'         => 'nullable|integer',
            'odbs.*.parent_port'       => 'nullable|integer|min:1|max:64',
            'odbs.*.feeder_cable'      => 'nullable|string|max:80',
        ]);

        $submittedPorts = $request->input('ports', []);
        $submittedOdbs = $request->input('odbs', []);

        $ports = OltPort::where('olt_id', $olt->id)->whereIn('id', array_keys($submittedPorts))->get()->keyBy('id');
        $odbs = OltOdb::withCount('onus')->where('olt_id', $olt->id)->get()->keyBy('id');

        // splitter names must stay unique inside one OLT
        $final = [];
        foreach ($odbs as $id => $odb) {
            $final[$id] = mb_strtolower(trim((string) ($submittedOdbs[$id]['name'] ?? $odb->name)));
        }
        $dupes = array_keys(array_filter(array_count_values($final), fn ($c) => $c > 1));
        if ($dupes) {
            return back()->withInput()->with('error', 'Two splitters would have the same name: ' . implode(', ', $dupes) . '. Names must be unique on one OLT — nothing was saved.');
        }

        // never shrink a splitter below the ports already used by ONUs or wired FAT children
        foreach ($submittedOdbs as $id => $row) {
            $odb = $odbs->get($id);
            if (!$odb) continue;
            $newTotal = AirtelFibreArchitecture::ratioDenominator($row['splitter_type']);
            $maxUsed = (int) $odb->onus()->max('odb_port');
            if ($newTotal < max($maxUsed, $odb->onus_count)) {
                return back()->withInput()->with('error', "Splitter '{$odb->name}' already has ONUs on port {$maxUsed}; it cannot be changed to {$row['splitter_type']}. Nothing was saved.");
            }
            $maxChildLeg = (int) $odb->children()->max('parent_port');
            if ($maxChildLeg > 0 && $newTotal < $maxChildLeg) {
                return back()->withInput()->with('error', "Primary '{$odb->name}' feeds a FAT box on leg {$maxChildLeg}; it cannot be changed to {$row['splitter_type']}. Nothing was saved.");
            }
        }

        // role / upstream / Airtel primary-output-port rules: a FAT may be fed by a PRIMARY splitter of the same PON port; a primary has no parent
        $claimedPrimaryPorts = [];
        foreach ($submittedOdbs as $id => $row) {
            $odb = $odbs->get($id);
            if (!$odb) continue;
            $role = $row['splitter_role'] ?? $odb->splitter_role ?? 'fat';
            $parentId = $role === 'primary' ? null : (($row['parent_id'] ?? '') !== '' ? (int) $row['parent_id'] : null);
            $parentPort = ($role === 'primary' || $parentId === null || ($row['parent_port'] ?? '') === '') ? null : (int) $row['parent_port'];
            if ($parentId !== null) {
                $parentRole = $submittedOdbs[$parentId]['splitter_role'] ?? optional($odbs->get($parentId))->splitter_role;
                $parent = $odbs->get($parentId);
                if (!$parent || $parentId === (int) $id || $parent->pon_port_id !== $odb->pon_port_id || $parentRole !== 'primary') {
                    return back()->withInput()->with('error', "Splitter '{$odb->name}' can only be fed from a PRIMARY splitter on the same PON port. Nothing was saved.");
                }
                if ($parentPort !== null) {
                    $parentType = $submittedOdbs[$parentId]['splitter_type'] ?? $parent->splitter_type;
                    $parentMax = (int) (explode(':', (string) $parentType)[1] ?? $parent->total_ports);
                    if ($parentPort < 1 || $parentPort > $parentMax) {
                        return back()->withInput()->with('error', "Primary '{$parent->name}' has only {$parentMax} ports; '{$odb->name}' cannot plug into port {$parentPort}.");
                    }
                    $claimKey = $parentId . ':' . $parentPort;
                    if (isset($claimedPrimaryPorts[$claimKey])) {
                        return back()->withInput()->with('error', "Two FAT boxes ('{$claimedPrimaryPorts[$claimKey]}' and '{$row['name']}') cannot use the same Port {$parentPort} on Primary '{$parent->name}'. Nothing was saved.");
                    }
                    $claimedPrimaryPorts[$claimKey] = trim((string) $row['name']);
                }
            }
        }

        DB::transaction(function () use ($ports, $odbs, $submittedPorts, $submittedOdbs) {
            foreach ($ports as $id => $port) {
                $label = trim((string) ($submittedPorts[$id]['label'] ?? ''));
                $port->update(['description' => $label !== '' ? $label : null]);
            }
            foreach ($submittedOdbs as $id => $row) {
                $odb = $odbs->get($id);
                if (!$odb) continue;
                $status = $row['install_status'];
                $role = $row['splitter_role'] ?? $odb->splitter_role ?? 'fat';
                $parentId = $role === 'primary' ? null : ((($row['parent_id'] ?? '') !== '') ? (int) $row['parent_id'] : null);
                $parentPort = ($role === 'primary' || $parentId === null || ($row['parent_port'] ?? '') === '') ? null : (int) $row['parent_port'];
                $odb->update([
                    'splitter_role'  => $role,
                    'parent_id'      => $parentId,
                    'parent_port'    => $parentPort,
                    'feeder_cable'   => trim((string) ($row['feeder_cable'] ?? '')) ?: null,
                    'name'           => trim($row['name']),
                    'splitter_type'  => $row['splitter_type'],
                    'total_ports'    => (int) (explode(':', $row['splitter_type'])[1] ?? 16),
                    'fat_name'       => trim((string) ($row['fat_name'] ?? '')) ?: null,
                    'fat_location'   => trim((string) ($row['fat_location'] ?? '')) ?: null,
                    'install_status' => $status,
                    'installed_on'   => $status === 'installed' ? ($odb->installed_on ?: now()->toDateString()) : null,
                ]);
            }

            // Fill blank output labels on Primary splitters from connected FAT boxes so the hierarchy is legible everywhere
            $freshOdbs = OltOdb::whereIn('id', $odbs->keys())->get()->keyBy('id');
            foreach ($freshOdbs as $fat) {
                if ($fat->splitter_role !== 'primary' && $fat->parent_id && $fat->parent_port) {
                    $p = $freshOdbs->get($fat->parent_id);
                    if ($p && $p->portLabel((int) $fat->parent_port) === null) {
                        $lbls = $p->port_labels ?: [];
                        $lbls[(string) $fat->parent_port] = $fat->fat_name ?: $fat->name;
                        ksort($lbls, SORT_NUMERIC);
                        $p->update(['port_labels' => $lbls]);
                    }
                }
            }
        });

        AuditLog::log('OLT', 'Update Ports & Splitters', "Saved Airtel ODN layout and FAT details for OLT '{$olt->name}'.");
        return back()->with('success', 'Port names, Primary-to-FAT links and FAT details saved.');
    }

    /**
     * Step 1->2 Airtel PON initializer: adds dynamic Primary Splitters (default 1:16, or 1:8 / 1:32 / etc.)
     * per selected PON port, optionally seeding N wired FAT boxes inside each Primary with user-selected ratio.
     */
    public function deployAirtelTree(Request $request, Olt $olt)
    {
        $ratioRule = ['nullable', 'regex:' . AirtelFibreArchitecture::ratioRegex()];
        $data = $request->validate([
            'primary_type'   => $ratioRule,
            'preset'         => 'nullable|string|max:30',
            'fat_count'      => 'nullable|integer|min:0|max:64',
            'fat_type'       => $ratioRule,
            'prefix'         => 'nullable|string|max:40',
            'zone_id'        => 'nullable|exists:olt_zones,id',
            'install_status' => 'nullable|in:installed,not_installed',
            'port_ids'       => 'nullable|array',
        ]);

        $primaryType = $data['primary_type'] ?? null;
        if (!$primaryType && !empty($data['preset'])) {
            $presets = AirtelFibreArchitecture::presets();
            $primaryType = $presets[$data['preset']]['primary_type'] ?? (in_array($data['preset'], AirtelFibreArchitecture::splitRatios(), true) ? $data['preset'] : '1:16');
        }
        $primaryType = $primaryType ?: '1:16';

        $priTotal = AirtelFibreArchitecture::ratioDenominator($primaryType);
        $fatType = (!empty($data['fat_type'])) ? $data['fat_type'] : AirtelFibreArchitecture::recommendedFatType($primaryType);
        $fatTotal = AirtelFibreArchitecture::ratioDenominator($fatType);
        $fatCount = min($priTotal, max(0, (int) ($data['fat_count'] ?? 0)));
        $prefix = trim((string) ($data['prefix'] ?? '')) ?: $olt->name;
        $status = $data['install_status'] ?? 'not_installed';
        $installedOn = $status === 'installed' ? now()->toDateString() : null;

        $portsQ = OltPort::where('olt_id', $olt->id)->orderBy('id');
        if (!empty($data['port_ids'])) {
            $portsQ->whereIn('id', $data['port_ids']);
        }
        $ports = $portsQ->get();
        if ($ports->isEmpty()) {
            return back()->with('error', 'Select at least one PON port.');
        }

        $existingByName = OltOdb::where('olt_id', $olt->id)->get()->keyBy(fn ($o) => mb_strtolower($o->name));
        $priCreated = 0;
        $fatCreated = 0;
        $skipped = 0;

        DB::transaction(function () use ($ports, $olt, $primaryType, $fatType, $fatCount, $prefix, $status, $installedOn, $data, $priTotal, $fatTotal, &$existingByName, &$priCreated, &$fatCreated, &$skipped) {
            foreach ($ports as $port) {
                $pNum = $port->port_number;
                $priName = mb_substr("{$prefix}-P{$pNum}-PRI", 0, 100);
                $priKey = mb_strtolower($priName);
                $primary = $existingByName->get($priKey);

                if ($primary && ($primary->splitter_role !== 'primary' || (int) $primary->pon_port_id !== (int) $port->id)) {
                    $skipped += 1 + $fatCount;
                    continue;
                }
                if (!$primary) {
                    $primary = OltOdb::create([
                        'olt_id'         => $olt->id,
                        'pon_port_id'    => $port->id,
                        'zone_id'        => $data['zone_id'] ?? $port->zone_id,
                        'name'           => $priName,
                        'feeder_cable'   => "F1-PON-{$pNum}",
                        'splitter_type'  => $primaryType,
                        'splitter_role'  => 'primary',
                        'total_ports'    => $priTotal,
                        'install_status' => $status,
                        'installed_on'   => $installedOn,
                    ]);
                    $existingByName->put($priKey, $primary);
                    $priCreated++;
                }

                if ($fatCount > 0) {
                    $usedPriPorts = OltOdb::where('parent_id', $primary->id)->whereNotNull('parent_port')->pluck('parent_port')->flip();
                    $pLabels = $primary->port_labels ?: [];

                    for ($leg = 1; $leg <= $fatCount; $leg++) {
                        if ($usedPriPorts->has($leg)) {
                            $skipped++;
                            continue;
                        }
                        $fatCode = mb_substr("{$prefix}-P{$pNum}-FAT-{$leg}", 0, 100);
                        $fatKey = mb_strtolower($fatCode);
                        if ($existingByName->has($fatKey)) {
                            $skipped++;
                            continue;
                        }
                        $fatShort = "FAT-P{$pNum}-{$leg}";
                        $fat = OltOdb::create([
                            'olt_id'         => $olt->id,
                            'pon_port_id'    => $port->id,
                            'zone_id'        => $data['zone_id'] ?? $port->zone_id,
                            'name'           => $fatCode,
                            'fat_name'       => $fatShort,
                            'feeder_cable'   => "F2-Leg-{$leg}",
                            'splitter_type'  => $fatType,
                            'splitter_role'  => 'fat',
                            'parent_id'      => $primary->id,
                            'parent_port'    => $leg,
                            'total_ports'    => $fatTotal,
                            'install_status' => $status,
                            'installed_on'   => $installedOn,
                        ]);
                        $existingByName->put($fatKey, $fat);
                        if (empty($pLabels[(string) $leg])) {
                            $pLabels[(string) $leg] = $fatShort;
                        }
                        $fatCreated++;
                    }

                    if ($pLabels) {
                        ksort($pLabels, SORT_NUMERIC);
                        $primary->update(['port_labels' => $pLabels]);
                    }
                }
            }
        });

        AuditLog::log('OLT', 'Deploy Airtel Primary Tree', "Created {$priCreated} Primary ({$primaryType}) + {$fatCreated} FAT ({$fatType}) across {$ports->count()} PON port(s) on '{$olt->name}'.");
        $msg = "Created {$priCreated} Primary splitter(s) ({$primaryType})"
            . ($fatCreated > 0 ? " and {$fatCreated} FAT box(es) ({$fatType})" : '')
            . " across {$ports->count()} PON port(s)."
            . ($skipped ? " Skipped {$skipped} already existing." : '');
        return back()->with(($priCreated + $fatCreated) > 0 ? 'success' : 'warning', $msg);
    }

    /**
     * Create N splitters on each selected PON port using a naming pattern.
     * Placeholders: {olt} OLT name, {port} port number, {label} port label, {n} splitter number.
     */
    public function generateSplitters(Request $request, Olt $olt)
    {
        $ratioRule = ['required', 'regex:' . AirtelFibreArchitecture::ratioRegex()];
        $data = $request->validate([
            'count'         => 'required|integer|min:1|max:32',
            'start'         => 'nullable|integer|min:1|max:99',
            'pattern'       => 'required|string|max:80',
            'splitter_type' => $ratioRule,
            'splitter_role' => 'nullable|in:primary,fat',
            'zone_id'       => 'nullable|exists:olt_zones,id',
            'port_ids'      => 'nullable|array',
        ]);

        if (!str_contains($data['pattern'], '{n}')) {
            return back()->withInput()->with('error', 'The name pattern must contain {n} (the splitter number), e.g. {olt}-P{port}-S{n}.');
        }

        $portsQ = OltPort::where('olt_id', $olt->id)->orderBy('id');
        if (!empty($data['port_ids'])) {
            $portsQ->whereIn('id', $data['port_ids']);
        }
        $ports = $portsQ->get();
        if ($ports->isEmpty()) {
            return back()->with('error', 'Select at least one PON port.');
        }
        if ($ports->count() > 1 && !str_contains($data['pattern'], '{port}') && !str_contains($data['pattern'], '{label}')) {
            return back()->withInput()->with('error', 'For several ports the pattern must also contain {port} or {label}, otherwise the names would repeat.');
        }

        $start = (int) ($data['start'] ?? 1);
        $total = (int) (explode(':', $data['splitter_type'])[1] ?? 16);
        $existing = OltOdb::where('olt_id', $olt->id)->pluck('name')->map(fn ($n) => mb_strtolower($n))->flip();
        $created = 0;
        $skipped = [];

        DB::transaction(function () use ($ports, $data, $olt, $start, $total, &$existing, &$created, &$skipped) {
            foreach ($ports as $port) {
                for ($i = 0; $i < (int) $data['count']; $i++) {
                    $name = trim(strtr($data['pattern'], [
                        '{olt}'   => $olt->name,
                        '{port}'  => $port->port_number,
                        '{label}' => $port->display_name,
                        '{n}'     => (string) ($start + $i),
                    ]));
                    $name = mb_substr($name, 0, 100);
                    if ($name === '' || $existing->has(mb_strtolower($name))) {
                        $skipped[] = $name;
                        continue;
                    }
                    OltOdb::create([
                        'olt_id'         => $olt->id,
                        'pon_port_id'    => $port->id,
                        'zone_id'        => $data['zone_id'] ?? null,
                        'name'           => $name,
                        'splitter_type'  => $data['splitter_type'],
                        'splitter_role'  => $data['splitter_role'] ?? 'fat',
                        'total_ports'    => $total,
                        'install_status' => 'not_installed',
                    ]);
                    $existing->put(mb_strtolower($name), true);
                    $created++;
                }
            }
        });

        AuditLog::log('OLT', 'Generate Splitters', "Created {$created} splitters on {$ports->count()} PON ports of '{$olt->name}'.");
        $msg = "Created {$created} splitters on {$ports->count()} PON port(s)." . ($skipped ? ' Skipped ' . count($skipped) . ' that already existed.' : '');
        return back()->with($created > 0 ? 'success' : 'warning', $msg);
    }
}
