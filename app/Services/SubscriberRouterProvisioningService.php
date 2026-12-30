<?php

namespace App\Services;

use App\Models\AcsDevice;
use App\Models\AuditLog;
use App\Models\OltDiscoveredOnu;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Unifies router replacement and zero-touch Built-in ACS WAN provisioning across
 * OLT authorization/linking, ACS device assignment, Engineer activation, and CWMP Inform.
 */
class SubscriberRouterProvisioningService
{
    public function __construct(
        private readonly BuiltinAcsService $acs,
        private readonly OltService $oltService,
        private readonly MikrotikService $mikrotikService
    ) {
    }

    /**
     * Assign (or unlink when $subscriberId is null) a subscriber to an OLT ONU,
     * automatically detaching any previous ONU/ACS router on that subscriber,
     * updating subscriber MAC + MikroTik ARP, and queuing Built-in ACS WAN config.
     */
    public function assignSubscriberToOnu(OltDiscoveredOnu $onu, ?int $subscriberId, array $options = []): array
    {
        if (!$subscriberId) {
            if (!($options['skip_onu_update'] ?? false) && $onu->subscriber_id !== null) {
                $onu->update(['subscriber_id' => null]);
            }
            return [
                'replaced'         => false,
                'replaced_serials' => [],
                'mac_updated'      => false,
                'acs_device'       => null,
                'provision'        => [
                    'status'  => 'unlinked',
                    'queued'  => false,
                    'message' => "ONU {$onu->serial_number} unlinked from subscriber.",
                ],
            ];
        }

        $sub = Subscriber::find($subscriberId);
        if (!$sub) {
            return [
                'replaced'         => false,
                'replaced_serials' => [],
                'mac_updated'      => false,
                'acs_device'       => null,
                'provision'        => [
                    'status'  => 'missing_subscriber',
                    'queued'  => false,
                    'message' => "Subscriber #{$subscriberId} was not found.",
                ],
            ];
        }

        $newSerial = strtoupper(trim((string) $onu->serial_number));

        if (!($options['skip_onu_update'] ?? false)) {
            $onuUpd = ['subscriber_id' => $sub->id];
            if (!($options['preserve_onu_name'] ?? false) && trim((string) ($onu->name ?? '')) === '') {
                $onuUpd['name'] = Str::limit((string) ($sub->full_name ?: $sub->username), 120, '');
            }
            if ((int) $onu->subscriber_id !== (int) $sub->id || isset($onuUpd['name'])) {
                $onu->update($onuUpd);
            }
        }

        $replacedSerials = [];
        $oldRouterMacs   = [];

        // 1. Detach any older OLT ONUs currently linked to this subscriber.
        $oldOnus = OltDiscoveredOnu::where('subscriber_id', $sub->id)
            ->where('id', '!=', $onu->id)
            ->get();

        $subNameCandidates = array_values(array_filter([
            trim((string) $sub->full_name),
            trim((string) $sub->username),
        ]));

        foreach ($oldOnus as $oldOnu) {
            $oldSer = strtoupper(trim((string) $oldOnu->serial_number));
            if ($oldSer !== '' && $oldSer !== $newSerial) {
                $replacedSerials[] = $oldSer;
            }
            $oldOnuRealMac = $this->realNonSyntheticMac($oldOnu->mac_address, $oldOnu->serial_number, $oldOnu->vendor);
            if ($oldOnuRealMac) {
                $oldRouterMacs[] = strtoupper($oldOnuRealMac);
            }

            $oldOnuUpd = ['subscriber_id' => null];
            if (in_array(trim((string) $oldOnu->name), $subNameCandidates, true)) {
                $oldOnuUpd['name'] = null;
            }
            $oldOnu->update($oldOnuUpd);
        }

        // 2. Detach any previous ACS devices for this subscriber and link the matching ACS device if present.
        $newAcs = $newSerial !== ''
            ? AcsDevice::whereRaw('UPPER(serial_number) = ?', [$newSerial])->first()
            : null;

        $oldAcsDevices = AcsDevice::query()
            ->where('subscriber_id', $sub->id)
            ->when($sub->acs_device_id, fn ($q) => $q->orWhere('id', (int) $sub->acs_device_id))
            ->get();

        $hadDifferentAcsId = !empty($sub->acs_device_id)
            && (int) $sub->acs_device_id !== (int) ($newAcs?->id ?? 0);

        foreach ($oldAcsDevices as $oldAcs) {
            $oldAcsSer = strtoupper(trim((string) $oldAcs->serial_number));
            if (($newAcs && (int) $oldAcs->id === (int) $newAcs->id) || ($newSerial !== '' && $oldAcsSer === $newSerial)) {
                continue;
            }
            if ($oldAcsSer !== '') {
                $replacedSerials[] = $oldAcsSer;
            }
            foreach (array_filter([
                BuiltinAcsService::normalizeMac($oldAcs->mac_address),
                $this->extractWanMacFromAcs($oldAcs->id, $oldAcs->serial_number, $oldAcs->manufacturer),
            ]) as $m) {
                $oldRouterMacs[] = strtoupper($m);
            }
            if ((int) $oldAcs->subscriber_id === (int) $sub->id) {
                $oldAcs->update(['subscriber_id' => null]);
            }
        }

        if ($newAcs) {
            if (!empty($newAcs->subscriber_id) && (int) $newAcs->subscriber_id !== (int) $sub->id) {
                Subscriber::where('id', $newAcs->subscriber_id)
                    ->where('acs_device_id', $newAcs->id)
                    ->update(['acs_device_id' => null]);
            }
            if ((int) $newAcs->subscriber_id !== (int) $sub->id) {
                $newAcs->update(['subscriber_id' => $sub->id]);
            }
        }

        $replacedSerials = array_values(array_unique(array_filter($replacedSerials)));
        $replaced        = count($replacedSerials) > 0 || $hadDifferentAcsId;

        // 3. Synchronize subscriber acs_device_id + real non-synthetic MAC + MikroTik static ARP.
        $newRealMac = $this->resolveRealMacForRouter($onu, $newAcs);

        $subUpdates = [];
        if ((int) ($sub->acs_device_id ?: 0) !== (int) ($newAcs?->id ?? 0)) {
            $subUpdates['acs_device_id'] = $newAcs?->id;
        }

        $oldRouterMacs = array_values(array_unique($oldRouterMacs));
        $curSubMac     = BuiltinAcsService::normalizeMac($sub->mac_address);
        $isBridge      = strtolower(trim((string) ($onu->connection_mode ?? ''))) === 'bridge'
            || strtolower(trim((string) ($onu->wan_mode ?? ''))) === 'bridge'
            || strtoupper(trim((string) ($sub->connection_type ?? ''))) === 'BRIDGE';

        if ($newRealMac !== null) {
            $shouldReplaceMac = $curSubMac === null
                || $replaced
                || ($curSubMac !== null && in_array(strtoupper($curSubMac), $oldRouterMacs, true))
                || (!$isBridge && strcasecmp((string) $curSubMac, $newRealMac) !== 0);

            if ($shouldReplaceMac && strcasecmp((string) ($curSubMac ?? ''), $newRealMac) !== 0) {
                $subUpdates['mac_address'] = $newRealMac;
            }
        } elseif ($replaced && $curSubMac !== null && in_array(strtoupper($curSubMac), $oldRouterMacs, true)) {
            // Do not keep the detached old router's MAC pinned on Static ARP before the new router reports its MAC.
            $subUpdates['mac_address'] = null;
        }

        $macChanged = array_key_exists('mac_address', $subUpdates)
            && strcasecmp((string) ($curSubMac ?? ''), (string) ($subUpdates['mac_address'] ?? '')) !== 0;

        if ($subUpdates) {
            $sub->update($subUpdates);
        }

        if ($macChanged && ($options['sync_mikrotik_arp'] ?? true) && !app()->runningUnitTests() && (!empty($sub->mikrotik_id) || !empty($sub->router_id) || !empty($sub->static_ip) || !empty($sub->public_ip))) {
            try {
                $this->mikrotikService->syncArpBinding($sub->fresh());
            } catch (\Throwable $e) {
                Log::warning("Router replacement MikroTik ARP sync failed for subscriber #{$sub->id}: {$e->getMessage()}");
            }
        }

        if ($replaced) {
            $oldLabel = $replacedSerials ? implode(', ', $replacedSerials) : 'previous router';
            AuditLog::log(
                'Subscriber',
                'Replace Router',
                "Replaced {$oldLabel} with {$onu->serial_number} for subscriber #{$sub->id} ({$sub->full_name})."
            );
        }

        // 4. Push WAN configuration automatically via Built-in ACS if registered, otherwise wait cleanly for check-in.
        if ($newAcs) {
            $provision = $this->provisionSubscriberWan(
                $sub->fresh(),
                $newAcs->fresh(),
                $onu->fresh(),
                (bool) ($options['force_provision'] ?? true),
                (bool) ($options['trigger_cr'] ?? true)
            );
        } else {
            $provision = [
                'status'  => 'waiting_for_acs',
                'queued'  => false,
                'message' => "Auto-configuration is armed and will push automatically once {$onu->serial_number} connects to Built-in ACS.",
            ];
        }

        return [
            'replaced'         => $replaced,
            'replaced_serials' => $replacedSerials,
            'mac_updated'      => $macChanged,
            'acs_device'       => $newAcs,
            'provision'        => $provision,
        ];
    }

    /**
     * Assign (or unlink when $subscriberId is null) a subscriber to an ACS device.
     * Delegates to assignSubscriberToOnu when a matching OLT ONU exists so both views stay unified.
     */
    public function assignSubscriberToAcsDevice(
        AcsDevice $device,
        ?int $subscriberId,
        bool $forceProvision = true,
        bool $triggerCr = true
    ): array {
        if (!$subscriberId) {
            $prevSubId = $device->subscriber_id;
            $device->update(['subscriber_id' => null]);
            Subscriber::where('acs_device_id', $device->id)->update(['acs_device_id' => null]);

            return [
                'replaced'         => false,
                'replaced_serials' => [],
                'mac_updated'      => false,
                'acs_device'       => $device->fresh(),
                'provision'        => [
                    'status'  => 'unlinked',
                    'queued'  => false,
                    'message' => $prevSubId ? "ACS device {$device->serial_number} unlinked." : 'ACS device already unlinked.',
                ],
            ];
        }

        $sub = Subscriber::find($subscriberId);
        if (!$sub) {
            return [
                'replaced'         => false,
                'replaced_serials' => [],
                'mac_updated'      => false,
                'acs_device'       => $device,
                'provision'        => [
                    'status'  => 'missing_subscriber',
                    'queued'  => false,
                    'message' => "Subscriber #{$subscriberId} was not found.",
                ],
            ];
        }

        $serial = strtoupper(trim((string) $device->serial_number));
        $matchingOnu = $serial !== ''
            ? OltDiscoveredOnu::whereRaw('UPPER(serial_number) = ?', [$serial])->first()
            : null;

        if ($matchingOnu) {
            return $this->assignSubscriberToOnu($matchingOnu, $sub->id, [
                'force_provision' => $forceProvision,
                'trigger_cr'      => $triggerCr,
            ]);
        }

        // Standalone ACS router (no OLT ONU row): still detach older ONUs and older ACS devices cleanly.
        $replacedSerials = [];
        $oldRouterMacs   = [];

        $oldOnus = OltDiscoveredOnu::where('subscriber_id', $sub->id)->get();
        foreach ($oldOnus as $oldOnu) {
            if (strtoupper(trim((string) $oldOnu->serial_number)) === $serial) {
                continue;
            }
            $replacedSerials[] = strtoupper(trim((string) $oldOnu->serial_number));
            $mac = $this->realNonSyntheticMac($oldOnu->mac_address, $oldOnu->serial_number, $oldOnu->vendor);
            if ($mac) {
                $oldRouterMacs[] = strtoupper($mac);
            }
            $oldOnu->update(['subscriber_id' => null]);
        }

        $oldAcsDevices = AcsDevice::query()
            ->where('subscriber_id', $sub->id)
            ->when($sub->acs_device_id, fn ($q) => $q->orWhere('id', (int) $sub->acs_device_id))
            ->get();

        $hadDifferentAcsId = !empty($sub->acs_device_id) && (int) $sub->acs_device_id !== (int) $device->id;

        foreach ($oldAcsDevices as $oldAcs) {
            if ((int) $oldAcs->id === (int) $device->id) {
                continue;
            }
            $replacedSerials[] = strtoupper(trim((string) $oldAcs->serial_number));
            $mac = BuiltinAcsService::normalizeMac($oldAcs->mac_address)
                ?? $this->extractWanMacFromAcs($oldAcs->id, $oldAcs->serial_number, $oldAcs->manufacturer);
            if ($mac) {
                $oldRouterMacs[] = strtoupper($mac);
            }
            if ((int) $oldAcs->subscriber_id === (int) $sub->id) {
                $oldAcs->update(['subscriber_id' => null]);
            }
        }

        if (!empty($device->subscriber_id) && (int) $device->subscriber_id !== (int) $sub->id) {
            Subscriber::where('id', $device->subscriber_id)
                ->where('acs_device_id', $device->id)
                ->update(['acs_device_id' => null]);
        }
        if ((int) $device->subscriber_id !== (int) $sub->id) {
            $device->update(['subscriber_id' => $sub->id]);
        }

        $replacedSerials = array_values(array_unique(array_filter($replacedSerials)));
        $replaced        = count($replacedSerials) > 0 || $hadDifferentAcsId;

        $newRealMac = $this->resolveRealMacForRouter(null, $device);
        $curSubMac  = BuiltinAcsService::normalizeMac($sub->mac_address);
        $subUpdates = [];
        if ((int) ($sub->acs_device_id ?: 0) !== (int) $device->id) {
            $subUpdates['acs_device_id'] = $device->id;
        }
        $isBridge = strtoupper(trim((string) ($sub->connection_type ?? ''))) === 'BRIDGE';
        if ($newRealMac !== null && ($curSubMac === null || $replaced || in_array(strtoupper($curSubMac), $oldRouterMacs, true) || !$isBridge)) {
            if (strcasecmp((string) ($curSubMac ?? ''), $newRealMac) !== 0) {
                $subUpdates['mac_address'] = $newRealMac;
            }
        }

        $macChanged = array_key_exists('mac_address', $subUpdates)
            && strcasecmp((string) ($curSubMac ?? ''), (string) ($subUpdates['mac_address'] ?? '')) !== 0;

        if ($subUpdates) {
            $sub->update($subUpdates);
        }

        if ($macChanged && !app()->runningUnitTests() && (!empty($sub->mikrotik_id) || !empty($sub->router_id) || !empty($sub->static_ip) || !empty($sub->public_ip))) {
            try {
                $this->mikrotikService->syncArpBinding($sub->fresh());
            } catch (\Throwable $e) {
                Log::warning("ACS replacement MikroTik ARP sync failed for subscriber #{$sub->id}: {$e->getMessage()}");
            }
        }

        if ($replaced) {
            AuditLog::log(
                'ACS',
                'Replace Router',
                "Replaced " . ($replacedSerials ? implode(', ', $replacedSerials) : 'previous router')
                . " with {$device->serial_number} for subscriber #{$sub->id} ({$sub->full_name})."
            );
        }

        $provision = $this->provisionSubscriberWan($sub->fresh(), $device->fresh(), null, $forceProvision, $triggerCr);

        return [
            'replaced'         => $replaced,
            'replaced_serials' => $replacedSerials,
            'mac_updated'      => $macChanged,
            'acs_device'       => $device->fresh(),
            'provision'        => $provision,
        ];
    }

    /**
     * Called during CWMP Inform and after GetParameterValuesResponse so newly connected
     * or newly replaced routers receive WAN settings immediately in the live session.
     */
    public function provisionSubscriberWanIfLinked(AcsDevice $device, ?array $flat = null): ?array
    {
        if (empty($device->subscriber_id)) {
            return null;
        }
        $sub = Subscriber::find($device->subscriber_id);
        if (!$sub) {
            return null;
        }
        $onu = $device->serial_number
            ? OltDiscoveredOnu::whereRaw('UPPER(serial_number) = ?', [strtoupper(trim((string) $device->serial_number))])->first()
            : null;

        return $this->provisionSubscriberWan($sub, $device, $onu, false, false, $flat);
    }

    /**
     * Push subscriber Internet WAN config (Static IP / PPPoE / DHCP / Bridge) to the
     * INTERNET WANConnectionDevice via Built-in ACS without ever modifying TR069/VOIP/VLAN 100.
     */
    public function provisionSubscriberWan(
        Subscriber $sub,
        AcsDevice $device,
        ?OltDiscoveredOnu $onu = null,
        bool $force = false,
        bool $triggerCr = true,
        ?array $flat = null
    ): array {
        $flat ??= $this->acs->flatParameters($device->id);

        if (!$this->hasWanTree($flat)) {
            if (!$this->hasOpenTag($device->id, 'wan_probe_refresh') && !$this->hasOpenTag($device->id, 'auto_refresh')) {
                $this->acs->queueTask(
                    $device,
                    'GetParameterValues',
                    ['tag' => 'wan_probe_refresh', 'names' => ['InternetGatewayDevice.WANDevice.']],
                    [],
                    $triggerCr
                );
            }
            return [
                'status'  => 'awaiting_wan_tree',
                'queued'  => false,
                'message' => 'Inspecting router WAN interfaces via Built-in ACS before pushing Internet settings.',
            ];
        }

        $expectedVlan = (!empty($onu?->vlan) && (int) $onu->vlan !== 100) ? (int) $onu->vlan : null;
        $target       = $this->selectInternetWanTarget($flat, $expectedVlan);
        if (!$target) {
            return [
                'status'  => 'no_internet_wan',
                'queued'  => false,
                'message' => 'No safe Internet WAN interface was found on this router (TR-069 / VLAN 100 left untouched).',
            ];
        }

        $spec = $this->buildWanProvisionSpec($sub, $onu, $flat, $target);
        if (($spec['status'] ?? '') !== 'ready') {
            return $spec;
        }

        $hash = sha1(json_encode([
            'sub_id' => $sub->id,
            'dev_id' => $device->id,
            'action' => $spec['action'],
            'target' => $spec['target_path'] ?? '',
            'params' => $spec['params'] ?? [],
        ]));

        $syncedSubId = (int) ($flat['_acs.wan_provisioned_sub_id'] ?? 0);
        $syncedHash  = (string) ($flat['_acs.wan_provision_hash'] ?? '');
        $failedHash  = (string) ($flat['_acs.wan_provision_failed_hash'] ?? '');

        if (!$force) {
            if ($syncedSubId === (int) $sub->id && $syncedHash === $hash) {
                return [
                    'status'  => 'already_synced',
                    'queued'  => false,
                    'hash'    => $hash,
                    'message' => 'Router WAN configuration already matches this subscriber.',
                ];
            }
            if ($failedHash === $hash) {
                return [
                    'status'  => 'previously_failed',
                    'queued'  => false,
                    'hash'    => $hash,
                    'message' => 'Previous auto-provision attempt for this exact configuration was rejected by router firmware.',
                ];
            }
            if ($this->hasOpenTag($device->id, 'wan_auto_provision', $hash) || $this->hasOpenTag($device->id, 'wan_add_ppp', $hash)) {
                return [
                    'status'  => 'already_queued',
                    'queued'  => false,
                    'hash'    => $hash,
                    'message' => 'WAN auto-configuration task is already queued.',
                ];
            }
        } else {
            // Supersede any stale open WAN auto-provision tasks when operator explicitly replaces or re-saves.
            $this->supersedeOpenWanTasks($device->id);
        }

        if ($spec['action'] === 'add_ppp_and_set') {
            $taskId = $this->acs->queueTask($device, 'AddObject', [
                'tag'                => 'wan_add_ppp',
                'hash'               => $hash,
                'subscriber_id'      => $sub->id,
                'objectName'         => $spec['add_object_name'],
                'conn_dev_prefix'    => $target['prefix'],
                'disable_ip_conns'   => $target['ip_conns'],
                'ppp_params'         => $spec['params'],
            ], [], $triggerCr);

            AuditLog::log('ACS', 'Auto Provision WAN', "Queued AddObject + PPPoE provisioning on {$device->serial_number} for subscriber #{$sub->id}.");

            return [
                'status'  => 'queued',
                'queued'  => true,
                'task_id' => $taskId,
                'hash'    => $hash,
                'mode'    => $spec['mode'],
                'message' => "Auto-configuration queued for {$device->serial_number} ({$spec['summary']}).",
            ];
        }

        $taskId = $this->acs->queueTask($device, 'SetParameterValues', [
            'tag'           => 'wan_auto_provision',
            'hash'          => $hash,
            'subscriber_id' => $sub->id,
            'params'        => $spec['params'],
        ], [], $triggerCr);

        AuditLog::log('ACS', 'Auto Provision WAN', "Queued {$spec['summary']} on {$device->serial_number} ({$spec['target_path']}) for subscriber #{$sub->id}.");

        return [
            'status'      => 'queued',
            'queued'      => true,
            'task_id'     => $taskId,
            'hash'        => $hash,
            'mode'        => $spec['mode'],
            'target_path' => $spec['target_path'],
            'message'     => "Auto-configuration queued for {$device->serial_number} ({$spec['summary']}).",
        ];
    }

    /**
     * Format a consistent operator-friendly suffix describing router replacement + ACS provisioning.
     */
    public function formatResultNote(array $result): string
    {
        $parts = [];
        if (!empty($result['replaced'])) {
            $old = !empty($result['replaced_serials']) ? implode(', ', $result['replaced_serials']) : 'previous router';
            $parts[] = "Replaced old router ({$old})";
        }
        $provMsg = trim((string) ($result['provision']['message'] ?? ''));
        if ($provMsg !== '' && ($result['provision']['status'] ?? '') !== 'unlinked') {
            $parts[] = $provMsg;
        }
        return implode(' — ', $parts);
    }

    /**
     * Check if a CWMP Inform is permitted to update an existing subscriber's router link automatically
     * without letting an old disconnected router steal the subscriber back.
     */
    public function shouldPreventStaleMacTakeover(Subscriber $sub, string $acsSerial): bool
    {
        $normSerial = strtoupper(trim($acsSerial));
        if ($normSerial === '') {
            return false;
        }

        // If OLT explicitly maps a different ONT serial to this subscriber, keep that OLT ONT authoritative.
        $hasOtherOltOnu = OltDiscoveredOnu::where('subscriber_id', $sub->id)
            ->whereRaw('UPPER(serial_number) != ?', [$normSerial])
            ->exists();

        if ($hasOtherOltOnu) {
            return true;
        }

        if (!empty($sub->acs_device_id)) {
            $linkedAcs = AcsDevice::find($sub->acs_device_id);
            if ($linkedAcs && strtoupper(trim((string) $linkedAcs->serial_number)) !== $normSerial) {
                return true;
            }
        }

        return false;
    }

    private function realNonSyntheticMac(?string $mac, ?string $serial, ?string $vendor = null): ?string
    {
        $norm = BuiltinAcsService::normalizeMac($mac);
        if (!$norm) {
            return null;
        }
        if ($serial) {
            $synthetic = $this->oltService->generateMacFromSerial($serial, $vendor);
            if (strcasecmp($norm, $synthetic) === 0) {
                return null;
            }
        }
        return $norm;
    }

    private function extractWanMacFromAcs(int $deviceId, ?string $serial, ?string $vendor = null): ?string
    {
        $rows = DB::table('acs_parameters')
            ->where('device_id', $deviceId)
            ->where('parameter', 'like', '%WANConnectionDevice.%MACAddress')
            ->orderBy('parameter')
            ->pluck('value', 'parameter')
            ->all();

        foreach ($rows as $param => $val) {
            $mac = $this->realNonSyntheticMac((string) $val, $serial, $vendor);
            if ($mac) {
                return $mac;
            }
        }
        return null;
    }

    private function resolveRealMacForRouter(?OltDiscoveredOnu $onu, ?AcsDevice $acs): ?string
    {
        if ($onu) {
            $m = $this->realNonSyntheticMac($onu->mac_address, $onu->serial_number, $onu->vendor);
            if ($m) {
                return $m;
            }
        }
        if ($acs) {
            $m = $this->realNonSyntheticMac($acs->mac_address, $acs->serial_number, $acs->manufacturer);
            if ($m) {
                return $m;
            }
            $m = $this->extractWanMacFromAcs($acs->id, $acs->serial_number, $acs->manufacturer);
            if ($m) {
                return $m;
            }
        }
        return null;
    }

    private function hasWanTree(array $flat): bool
    {
        foreach ($flat as $k => $v) {
            if (preg_match('/^(InternetGatewayDevice|Device)\.WANDevice\.\d+\.WANConnectionDevice\.\d+\.(WANIPConnection|WANPPPConnection)\.\d+\./', (string) $k)) {
                return true;
            }
        }
        return false;
    }

    private function selectInternetWanTarget(array $flat, ?int $expectedVlan): ?array
    {
        $candidates = [];

        foreach ($flat as $key => $val) {
            $k = (string) $key;
            if (!preg_match('/^((?:InternetGatewayDevice|Device)\.WANDevice\.(\d+)\.WANConnectionDevice\.(\d+)\.)(.+)$/', $k, $m)) {
                continue;
            }
            $prefix   = $m[1];
            $wanDev   = (int) $m[2];
            $connDev  = (int) $m[3];
            $suffix   = $m[4];

            if (!isset($candidates[$prefix])) {
                $candidates[$prefix] = [
                    'prefix'       => $prefix,
                    'wan_dev'      => $wanDev,
                    'conn_dev'     => $connDev,
                    'vlan'         => null,
                    'vlan_param'   => null,
                    'ip_conns'     => [],
                    'ppp_conns'    => [],
                    'service_meta' => [],
                ];
            }

            if (preg_match('/^(X_CT-COM_WANGponLinkConfig|WANGponLinkConfig|WANEthernetLinkConfig)\.VLANIDMark$/', $suffix)
                || $suffix === 'X_HW_VLAN'
            ) {
                $candidates[$prefix]['vlan']       = is_numeric($val) ? (int) $val : $candidates[$prefix]['vlan'];
                $candidates[$prefix]['vlan_param'] = $prefix . $suffix;
            }

            if (preg_match('/^(WANIPConnection|WANPPPConnection)\.(\d+)\.(.+)$/', $suffix, $cm)) {
                $type = $cm[1];
                $idx  = (int) $cm[2];
                $leaf = $cm[3];
                if ($type === 'WANIPConnection') {
                    $candidates[$prefix]['ip_conns'][$idx][$leaf] = (string) $val;
                } else {
                    $candidates[$prefix]['ppp_conns'][$idx][$leaf] = (string) $val;
                }

                if (in_array($leaf, ['Name', 'X_D0542D_ServiceList', 'X_CT-COM_ServiceList', 'X_HW_SERVICELIST'], true)) {
                    $candidates[$prefix]['service_meta'][] = strtoupper((string) $val);
                }
                if ($leaf === 'X_CMCC_VLANIDMark' && $candidates[$prefix]['vlan'] === null && is_numeric($val)) {
                    $candidates[$prefix]['vlan'] = (int) $val;
                }
            }
        }

        $best = null;
        $bestScore = -1;

        foreach ($candidates as $c) {
            if (empty($c['ip_conns']) && empty($c['ppp_conns'])) {
                continue;
            }

            $metaText = implode(' ', $c['service_meta']);
            $hasInternet = str_contains($metaText, 'INTERNET');
            $hasTr069    = str_contains($metaText, 'TR069');
            $hasProtected = str_contains($metaText, 'VOIP')
                || str_contains($metaText, 'VOICE')
                || str_contains($metaText, 'IPTV')
                || str_contains($metaText, 'MGMT')
                || str_contains($metaText, 'OMCI')
                || preg_match('/\bOTHER\b/', $metaText) === 1;

            // Never overwrite dedicated TR-069 / VLAN 100 / Voice / IPTV / OTHER management WANs.
            if ($c['vlan'] === 100) {
                continue;
            }
            if ($hasTr069 && !$hasInternet) {
                continue;
            }
            if ($hasProtected && !$hasInternet) {
                continue;
            }

            $score = 0;
            if ($hasInternet && !$hasTr069) {
                $score += 120;
            } elseif ($hasInternet) {
                $score += 70;
            }
            if ($expectedVlan !== null && $c['vlan'] === $expectedVlan) {
                $score += 80;
            }
            if ($c['conn_dev'] === 1) {
                $score += 20;
            }
            $score += 5;

            if ($score > $bestScore) {
                $bestScore = $score;
                $best      = $c;
            }
        }

        if ($best) {
            ksort($best['ip_conns']);
            ksort($best['ppp_conns']);
        }

        return $best;
    }

    private function buildWanProvisionSpec(Subscriber $sub, ?OltDiscoveredOnu $onu, array $flat, array $target): array
    {
        $connType = strtoupper(trim((string) ($sub->connection_type ?? '')));
        $onuWan   = strtolower(trim((string) ($onu?->wan_mode ?? '')));
        $onuMode  = strtolower(trim((string) ($onu?->connection_mode ?? '')));

        $mode = 'static';
        if ($connType === 'BRIDGE' || $onuWan === 'bridge' || $onuMode === 'bridge') {
            $mode = 'bridge';
        } elseif ($connType === 'PPPOE') {
            $mode = 'pppoe';
        } elseif (in_array($connType, ['DHCP', 'IPOE', 'DYNAMIC'], true)) {
            $mode = 'dhcp';
        } elseif (in_array($connType, ['STATIC', 'STATIC IP'], true)) {
            $mode = 'static';
        } elseif (!empty($sub->static_ip) || !empty($sub->public_ip)) {
            $mode = 'static';
        } elseif (!empty($sub->pppoe_username)) {
            $mode = 'pppoe';
        } elseif (in_array($onuWan, ['pppoe', 'dhcp', 'static'], true)) {
            $mode = $onuWan;
        }

        $ipConnIds  = array_keys($target['ip_conns']);
        $pppConnIds = array_keys($target['ppp_conns']);
        $ipIdx      = $ipConnIds ? (int) reset($ipConnIds) : 1;
        $pppIdx     = $pppConnIds ? (int) reset($pppConnIds) : 1;

        if ($mode === 'pppoe') {
            $username = trim((string) ($sub->pppoe_username ?: $sub->username));
            if ($username === '') {
                return [
                    'status'  => 'skipped_missing_pppoe_username',
                    'queued'  => false,
                    'message' => 'Subscriber has PPPoE mode but no PPPoE username is set for auto-provisioning.',
                ];
            }

            $password = (string) ($sub->pppoe_password ?? '');
            if ($password === '' || str_starts_with($password, '$2y$')) {
                $plain = (string) ($sub->password ?? '');
                $password = ($plain !== '' && !str_starts_with($plain, '$2y$')) ? $plain : '';
            }

            if ($pppConnIds) {
                $base = "{$target['prefix']}WANPPPConnection.{$pppIdx}.";
                $params = [
                    [$base . 'Enable', 'true', 'xsd:boolean'],
                    [$base . 'ConnectionType', 'IP_Routed', 'xsd:string'],
                    [$base . 'NATEnabled', 'true', 'xsd:boolean'],
                    [$base . 'Username', $username, 'xsd:string'],
                ];
                if ($password !== '') {
                    $params[] = [$base . 'Password', $password, 'xsd:string'];
                }
                foreach ($ipConnIds as $i) {
                    $params[] = ["{$target['prefix']}WANIPConnection.{$i}.Enable", 'false', 'xsd:boolean'];
                }

                return [
                    'status'      => 'ready',
                    'action'      => 'set',
                    'mode'        => 'pppoe',
                    'target_path' => $base,
                    'summary'     => "PPPoE user {$username}",
                    'params'      => $params,
                ];
            }

            // Router currently exposes WANIPConnection only (like stock Nokia G-2425G-A): AddObject WANPPPConnection first.
            $pppParams = [
                ['Enable', 'true', 'xsd:boolean'],
                ['ConnectionType', 'IP_Routed', 'xsd:string'],
                ['NATEnabled', 'true', 'xsd:boolean'],
                ['Username', $username, 'xsd:string'],
            ];
            if ($password !== '') {
                $pppParams[] = ['Password', $password, 'xsd:string'];
            }

            return [
                'status'          => 'ready',
                'action'          => 'add_ppp_and_set',
                'mode'            => 'pppoe',
                'target_path'     => "{$target['prefix']}WANPPPConnection.",
                'add_object_name' => "{$target['prefix']}WANPPPConnection.",
                'summary'         => "PPPoE user {$username}",
                'params'          => $pppParams,
            ];
        }

        if ($mode === 'bridge') {
            $base = "{$target['prefix']}WANIPConnection.{$ipIdx}.";
            $params = [
                [$base . 'Enable', 'true', 'xsd:boolean'],
                [$base . 'ConnectionType', 'IP_Bridged', 'xsd:string'],
            ];
            return [
                'status'      => 'ready',
                'action'      => 'set',
                'mode'        => 'bridge',
                'target_path' => $base,
                'summary'     => 'IP_Bridged',
                'params'      => $params,
            ];
        }

        if ($mode === 'dhcp') {
            $base = "{$target['prefix']}WANIPConnection.{$ipIdx}.";
            $params = [
                [$base . 'Enable', 'true', 'xsd:boolean'],
                [$base . 'ConnectionType', 'IP_Routed', 'xsd:string'],
                [$base . 'AddressingType', 'DHCP', 'xsd:string'],
                [$base . 'NATEnabled', 'true', 'xsd:boolean'],
            ];
            foreach ($pppConnIds as $p) {
                $params[] = ["{$target['prefix']}WANPPPConnection.{$p}.Enable", 'false', 'xsd:boolean'];
            }

            return [
                'status'      => 'ready',
                'action'      => 'set',
                'mode'        => 'dhcp',
                'target_path' => $base,
                'summary'     => 'IP_Routed / DHCP',
                'params'      => $params,
            ];
        }

        // Static IP mode
        $ip = trim((string) ($sub->static_ip ?: $sub->public_ip));
        if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return [
                'status'  => 'skipped_missing_ip',
                'queued'  => false,
                'message' => 'Subscriber has no valid Static IPv4 address configured for auto-provisioning.',
            ];
        }

        $parts       = explode('.', $ip);
        $defaultGw   = "{$parts[0]}.{$parts[1]}.{$parts[2]}.1";
        $existingGw  = trim((string) ($target['ip_conns'][$ipIdx]['DefaultGateway'] ?? ''));
        $gateway     = ($existingGw !== '' && $existingGw !== '0.0.0.0' && str_starts_with($existingGw, "{$parts[0]}.{$parts[1]}.{$parts[2]}."))
            ? $existingGw
            : $defaultGw;
        $existingMask = trim((string) ($target['ip_conns'][$ipIdx]['SubnetMask'] ?? ''));
        $mask        = ($existingMask !== '' && $existingMask !== '0.0.0.0' && filter_var($existingMask, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4))
            ? $existingMask
            : '255.255.255.0';

        $base = "{$target['prefix']}WANIPConnection.{$ipIdx}.";
        $params = [
            [$base . 'Enable', 'true', 'xsd:boolean'],
            [$base . 'ConnectionType', 'IP_Routed', 'xsd:string'],
            [$base . 'AddressingType', 'Static', 'xsd:string'],
            [$base . 'ExternalIPAddress', $ip, 'xsd:string'],
            [$base . 'SubnetMask', $mask, 'xsd:string'],
            [$base . 'DefaultGateway', $gateway, 'xsd:string'],
            [$base . 'DNSServers', '8.8.8.8,1.1.1.1', 'xsd:string'],
            [$base . 'NATEnabled', 'true', 'xsd:boolean'],
        ];
        if (array_key_exists($base . 'DNSOverrideAllowed', $flat)) {
            $params[] = [$base . 'DNSOverrideAllowed', 'true', 'xsd:boolean'];
        }
        foreach ($pppConnIds as $p) {
            $params[] = ["{$target['prefix']}WANPPPConnection.{$p}.Enable", 'false', 'xsd:boolean'];
        }

        return [
            'status'      => 'ready',
            'action'      => 'set',
            'mode'        => 'static',
            'target_path' => $base,
            'summary'     => "Static IP {$ip}/{$mask} gw {$gateway}",
            'params'      => $params,
        ];
    }

    private function hasOpenTag(int $deviceId, string $tag, ?string $hash = null): bool
    {
        $rows = DB::table('acs_tasks')
            ->where('device_id', $deviceId)
            ->whereIn('status', ['pending', 'processing'])
            ->get(['value']);

        foreach ($rows as $row) {
            $val = json_decode((string) $row->value, true);
            if (!is_array($val) || ($val['tag'] ?? '') !== $tag) {
                continue;
            }
            if ($hash === null || ($val['hash'] ?? '') === $hash) {
                return true;
            }
        }
        return false;
    }

    private function supersedeOpenWanTasks(int $deviceId): void
    {
        $rows = DB::table('acs_tasks')
            ->where('device_id', $deviceId)
            ->where('status', 'pending')
            ->get(['id', 'value']);

        $ids = [];
        foreach ($rows as $row) {
            $val = json_decode((string) $row->value, true);
            if (is_array($val) && in_array($val['tag'] ?? '', ['wan_auto_provision', 'wan_add_ppp'], true)) {
                $ids[] = $row->id;
            }
        }
        if ($ids) {
            DB::table('acs_tasks')->whereIn('id', $ids)->update([
                'status'     => 'superseded',
                'updated_at' => now(),
            ]);
        }
    }
}
