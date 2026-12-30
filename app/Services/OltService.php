<?php

namespace App\Services;

use App\Models\MikrotikRouter;
use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Models\Subscriber;
use App\Services\OltDrivers\NokiaIsamDriver;
use App\Services\OltDrivers\OltDriverFactory;
use App\Services\OltDrivers\OltDriverInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use phpseclib3\Net\SSH2;
use RouterOS\Client as RouterOsClient;
use RouterOS\Query as RouterOsQuery;

/**
 * Unified OLT communication, telemetry polling, provisioning, and sync service.
 */
class OltService
{
    protected static array $cmdLog = [];

    protected static ?bool $pythonBridgeAvailable = null;

    protected string $lastTransportError = '';

    const PROMPT_REGEX = '/[A-Za-z0-9_.\-\/():]+[:\s]*[A-Za-z0-9_.\-()]*\s*[>#\$]+\s*$/m';
    const TCP_TIMEOUT = 1.5;
    const SSH_TIMEOUT = 8;

    public static function getLog(): array
    {
        return self::$cmdLog;
    }

    private static function logCmd(string $command, string $output): void
    {
        self::$cmdLog[] = [
            'timestamp' => now()->format('H:i:s'),
            'command'   => $command,
            'output'    => $output,
        ];
    }

    public function isMock(string $host): bool
    {
        return in_array(trim($host), ['127.0.0.1', 'localhost', '10.10.10.10'], true);
    }

    public function driverFor(Olt|string|null $oltOrVendor): OltDriverInterface
    {
        $vendor = $oltOrVendor instanceof Olt ? $oltOrVendor->vendor : $oltOrVendor;
        return OltDriverFactory::forVendor($vendor);
    }

    /**
     * Execute a map of CLI commands on an OLT in one session — the ONLY entry point to OLT hardware.
     *
     * Safety pipeline for anything that is not a pure read:
     *   1. every line is sanitized (no control chars / '?' help trigger / chaining),
     *   2. vendor drivers that were never tested on real hardware are blocked unless explicitly allowed,
     *   3. in dry-run mode (the default) nothing is sent — the plan is returned and logged,
     *   4. live writes take a per-OLT lock, never fall back to a second transport (no double-apply),
     *      are scanned for CLI errors, and are written to the command audit log.
     *
     * Returns ['success','dry_run','simulated','transport','outputs','error','planned','warnings'].
     */
    public function executeBatch(Olt $olt, array $commands, array $ctx = []): array
    {
        $source = (string) ($ctx['source'] ?? 'ui');

        $clean = [];
        foreach ($commands as $key => $cmd) {
            $san = OltCommandGuard::sanitize((string) $cmd);
            if ($san === null) {
                $this->logWrite($olt, $source, 'blocked', 'write', [(string) $cmd], false, ['rejected' => 'Unsafe characters in command']);
                return $this->cliFailure('Command rejected by safety filter (control characters, "?" or oversized input).', 'rejected');
            }
            $clean[$key] = $san;
        }

        if (empty($clean)) {
            return ['success' => true, 'dry_run' => false, 'simulated' => false, 'transport' => 'none', 'outputs' => [], 'error' => null, 'planned' => [], 'warnings' => []];
        }

        $risk = OltCommandGuard::batchRisk($clean);
        if ($risk === 'read') {
            return $this->executeBatchRaw($olt, $clean, false) + ['dry_run' => false, 'planned' => [], 'warnings' => []];
        }

        foreach ($clean as $cmd) {
            if (OltCommandGuard::hasChaining($cmd)) {
                $this->logWrite($olt, $source, 'blocked', $risk, $clean, false, ['rejected' => 'Command chaining is not allowed in write commands']);
                return $this->cliFailure('Chained commands (; && | `) are not allowed in write commands.', 'rejected');
            }
        }

        $driver = $this->driverFor($olt);
        $mock = $this->isMock((string) $olt->ip_address);

        if (!$mock && $driver->writeStatus() === 'unverified' && !OltSettings::bool('olt_allow_unverified_vendors')) {
            $this->logWrite($olt, $source, 'blocked', $risk, $clean, false, ['blocked' => 'Unverified vendor driver']);
            return $this->cliFailure("Write blocked: the {$olt->vendor} driver has never been verified on real hardware. Enable 'Allow unverified vendor drivers' in OLT Settings → Safety only after testing on a spare ONU.", 'blocked');
        }

        if (!$mock && !OltSettings::isLive()) {
            $this->logWrite($olt, $source, 'dry_run', $risk, $clean, true, []);
            return [
                'success'   => true,
                'dry_run'   => true,
                'simulated' => true,
                'transport' => 'dry-run',
                'outputs'   => [],
                'error'     => null,
                'planned'   => array_values($clean),
                'warnings'  => [],
            ];
        }

        $lock = null;
        try {
            $lock = Cache::lock('olt-write-' . ($olt->id ?? md5((string) $olt->ip_address)), 90);
            if (!$lock->block(20)) {
                return $this->cliFailure('Another change is already being applied to this OLT. Try again in a few seconds.', 'locked');
            }
        } catch (\Throwable $e) {
            $lock = null; // cache driver without lock support — continue without it
        }

        try {
            $res = $this->executeBatchRaw($olt, $clean, true);
        } finally {
            if ($lock) {
                try { $lock->release(); } catch (\Throwable $e) {}
            }
        }

        $warnings = [];
        if ($res['success']) {
            $check = OltCommandGuard::detectErrors($clean, $res['outputs']);
            $warnings = $check['warnings'];
            if ($check['error']) {
                $res['success'] = false;
                $res['error'] = 'OLT rejected part of the change (it may be partially applied): ' . $check['error'];
            }
        }

        $this->logWrite($olt, $source, $mock ? 'simulated' : 'live', $risk, $clean, (bool) $res['success'], $res['outputs'] ?? [], $res['error'] ?? null);

        return $res + ['dry_run' => false, 'planned' => array_values($clean), 'warnings' => $warnings];
    }

    private function cliFailure(string $error, string $transport = 'error'): array
    {
        self::logCmd('[BLOCKED]', $error);
        return ['success' => false, 'dry_run' => false, 'simulated' => false, 'transport' => $transport, 'outputs' => [], 'error' => $error, 'planned' => [], 'warnings' => []];
    }

    private function logWrite(Olt $olt, string $source, string $mode, string $risk, array $commands, bool $success, array $outputs, ?string $error = null): void
    {
        try {
            $userId = auth()->check() ? auth()->id() : null;
            $now = now();
            $rows = [];
            foreach ($commands as $key => $cmd) {
                $out = $outputs[$key] ?? ($error && $mode !== 'dry_run' ? $error : null);
                $rows[] = [
                    'olt_id'     => $olt->id ?? null,
                    'user_id'    => $userId,
                    'source'     => $source,
                    'mode'       => $mode,
                    'risk'       => $risk === 'danger' ? 'danger' : 'write',
                    'command'    => (string) $cmd,
                    'success'    => $success,
                    'output'     => $out !== null ? substr((string) $out, 0, 1500) : null,
                    'created_at' => $now,
                ];
            }
            if ($rows && ($olt->id ?? null)) {
                DB::table('olt_command_logs')->insert($rows);
            }
        } catch (\Throwable $e) {
            Log::warning('OLT command audit log failed: ' . $e->getMessage());
        }
    }

    protected function executeBatchRaw(Olt $olt, array $commands, bool $isWrite = false): array
    {
        $driver = $this->driverFor($olt);
        $host = (string) $olt->ip_address;
        $user = (string) ($olt->username ?: 'isadmin');
        $pass = (string) ($olt->password ?: 'isadmin');
        $sshPort = (int) ($olt->port ?: 22);
        $telnetPort = (int) ($olt->telnet_port ?: 23);
        $protocol = strtolower((string) ($olt->protocol ?: 'auto'));

        if ($this->isMock($host)) {
            $outputs = [];
            foreach ($commands as $key => $cmd) {
                $out = $driver->getMockOutput($cmd);
                self::logCmd($cmd, $out);
                $outputs[$key] = $out;
            }
            return [
                'success'   => true,
                'simulated' => true,
                'transport' => 'demo-mock',
                'outputs'   => $outputs,
                'error'     => null,
            ];
        }

        $sshOpen = ($protocol !== 'telnet') && $this->isTcpPortOpen($host, $sshPort);
        $telnetOpen = ($protocol === 'telnet' || ($protocol === 'auto' && !$sshOpen))
            && $this->isTcpPortOpen($host, $telnetPort);

        if (!$sshOpen && !$telnetOpen) {
            $err = "OLT unreachable on {$host} (TCP {$sshPort}/{$telnetPort} timed out)";
            self::logCmd('[CONNECT]', $err);
            return [
                'success'   => false,
                'simulated' => false,
                'transport' => 'offline',
                'outputs'   => [],
                'error'     => $err,
            ];
        }

        $errors = [];

        if ($sshOpen) {
            // Prefer Python Paramiko bridge only when explicitly requested and Paramiko is actually available
            $pythonReady = $this->hasWorkingPythonBridge();
            $preferPython = ($protocol === 'python_ssh' && $pythonReady) || ($driver->vendorKey() === 'nokia' && $pythonReady);

            if ($preferPython && $this->hasAnyShellAvailable()) {
                $pyRes = $this->runCommandsViaPythonBridge($host, $user, $pass, $commands, $sshPort, $driver->paginationDisableCommands());
                if (is_array($pyRes) && !isset($pyRes['error'])) {
                    foreach ($commands as $k => $cmd) {
                        self::logCmd($cmd, (string) ($pyRes[$k] ?? ''));
                    }
                    return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => $pyRes, 'error' => null];
                }
                if (is_array($pyRes) && isset($pyRes['error'])) {
                    $errors[] = 'Python SSH: ' . $pyRes['error'];
                }
                if ($isWrite) {
                    // never retry a write on another transport — it could be applied twice
                    return $this->cliFailure(implode(' | ', $errors) ?: 'No response from the Python SSH bridge', 'error');
                }
            } elseif ($protocol === 'python_ssh' && !$pythonReady) {
                $errors[] = 'Python Paramiko bridge not installed on server (using PHP SSH2/Telnet fallback)';
            }

            if ($protocol !== 'python_ssh' || !$pythonReady) {
                $this->lastTransportError = '';
                $phpSsh = $this->runCommandsViaPurePhpSsh($host, $user, $pass, $commands, $sshPort, $driver->paginationDisableCommands());
                if (is_array($phpSsh)) {
                    foreach ($commands as $k => $cmd) {
                        self::logCmd($cmd, (string) ($phpSsh[$k] ?? ''));
                    }
                    return ['success' => true, 'simulated' => false, 'transport' => 'php-ssh2', 'outputs' => $phpSsh, 'error' => null];
                }
                $errors[] = $this->lastTransportError !== '' ? $this->lastTransportError : 'PHP SSH2 failed';
                if ($isWrite) {
                    return $this->cliFailure(implode(' | ', $errors), 'error');
                }
            }

            if (!$preferPython && $pythonReady) {
                $pyRes = $this->runCommandsViaPythonBridge($host, $user, $pass, $commands, $sshPort, $driver->paginationDisableCommands());
                if (is_array($pyRes) && !isset($pyRes['error'])) {
                    foreach ($commands as $k => $cmd) {
                        self::logCmd($cmd, (string) ($pyRes[$k] ?? ''));
                    }
                    return ['success' => true, 'simulated' => false, 'transport' => 'python-ssh', 'outputs' => $pyRes, 'error' => null];
                }
                if (is_array($pyRes) && isset($pyRes['error'])) {
                    $errors[] = 'Python SSH: ' . $pyRes['error'];
                }
            }
        }

        if ($telnetOpen && $protocol !== 'ssh') {
            $this->lastTransportError = '';
            $telnetRes = $this->runCommandsViaPurePhpTelnet($host, $user, $pass, $commands, $telnetPort, $driver->paginationDisableCommands());
            if (is_array($telnetRes)) {
                foreach ($commands as $k => $cmd) {
                    self::logCmd($cmd, (string) ($telnetRes[$k] ?? ''));
                }
                return ['success' => true, 'simulated' => false, 'transport' => 'telnet', 'outputs' => $telnetRes, 'error' => null];
            }
            $errors[] = $this->lastTransportError !== '' ? $this->lastTransportError : "Telnet auth/read failed on port {$telnetPort}";
        }

        $finalError = implode(' | ', $errors) ?: "Failed to authenticate or execute CLI on {$host}";
        self::logCmd('[CLI-ERROR]', $finalError);

        return [
            'success'   => false,
            'simulated' => false,
            'transport' => 'error',
            'outputs'   => [],
            'error'     => $finalError,
        ];
    }

    /**
     * Fetch live chassis telemetry for an OLT and cache metrics on the OLT record.
     */
    public function fetchLiveTelemetry(Olt $olt): array
    {
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, $driver->getTelemetryCommands());

        if (!$batch['success']) {
            $olt->update([
                'status'           => 'offline',
                'last_polled_at'   => now(),
                'last_poll_status' => 'unreachable',
                'last_poll_error'  => $batch['error'],
            ]);

            return [
                'cpu'         => $olt->cpu_usage ?: '—',
                'memory'      => $olt->memory_usage ?: '—',
                'temperature' => $olt->temperature ?: '—',
                'uptime'      => $olt->uptime ?: 'Offline',
                'hostname'    => $olt->hostname ?: strtoupper($olt->name),
                'sw_version'  => $olt->sw_version ?: 'Unknown',
                'simulated'   => false,
                'ssh_offline' => true,
                'error'       => $batch['error'],
                'cached'      => true,
            ];
        }

        $parsed = $driver->parseTelemetry($batch['outputs'], $olt->hardware_model);
        $olt->update([
            'status'           => 'online',
            'cpu_usage'        => $parsed['cpu'],
            'memory_usage'     => $parsed['memory'],
            'temperature'      => $parsed['temperature'],
            'uptime'           => $parsed['uptime'],
            'hostname'         => $parsed['hostname'],
            'sw_version'       => $parsed['sw_version'],
            'last_polled_at'   => now(),
            'last_poll_status' => $batch['simulated'] ? 'simulated' : 'ok',
            'last_poll_error'  => null,
        ]);

        return array_merge($parsed, [
            'simulated'   => $batch['simulated'],
            'ssh_offline' => false,
            'transport'   => $batch['transport'],
            'cached'      => false,
        ]);
    }

    /**
     * Perform a complete single-session sync of chassis telemetry, cards, PON optics, ONTs, alarms, and VLANs.
     */
    public function syncOltData(Olt $olt, bool $pruneMissing = false): array
    {
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, $driver->getSyncBundleCommands());

        if (!$batch['success']) {
            $olt->update([
                'status'           => 'offline',
                'last_polled_at'   => now(),
                'last_poll_status' => 'unreachable',
                'last_poll_error'  => $batch['error'],
            ]);

            return [
                'success' => false,
                'error'   => $batch['error'],
                'ports'   => 0,
                'cards'   => 0,
                'onus'    => 0,
            ];
        }

        $out = $batch['outputs'];
        $telemetry = $driver->parseTelemetry($out, $olt->hardware_model);
        $slots = $driver->parseSlots($out['slots'] ?? '');
        $ponPorts = $driver->parsePonPorts($out['pon_optics'] ?? '');
        $interfaces = $driver->parseOntInterfaces($out['ont_interfaces'] ?? '');
        $optics = $driver->parseOntOptics($out['ont_optics'] ?? '');
        $discovered = $driver->parseDiscoveredOnus($out['unprovisioned'] ?? '');
        $alarms = $driver->parseOntAlarms($out['alarms'] ?? '');
        $vlans = $driver->parseOntVlans($out['vlans'] ?? '');
        $fdbByOnt = $driver->parseOntFdbMacs($out['fdb'] ?? '');
        $adminStates = $driver->parseOntAdminStates($out['ont_admin'] ?? '');

        $now = now();

        $olt->update([
            'status'           => 'online',
            'cpu_usage'        => $telemetry['cpu'],
            'memory_usage'     => $telemetry['memory'],
            'temperature'      => $telemetry['temperature'],
            'uptime'           => $telemetry['uptime'],
            'hostname'         => $telemetry['hostname'],
            'sw_version'       => $telemetry['sw_version'],
            'last_polled_at'   => $now,
            'last_poll_status' => $batch['simulated'] ? 'simulated' : 'ok',
            'last_poll_error'  => null,
        ]);

        foreach ($slots as $slot) {
            $slotNum = strtoupper($slot['slot_number']);
            DB::table('olt_cards')->updateOrInsert(
                ['olt_id' => $olt->id, 'slot_number' => $slotNum],
                [
                    'card_type'  => $slot['card_type'],
                    'status'     => $slot['status'] ?? 'active',
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        foreach ($ponPorts as $p) {
            DB::table('olt_ports')->updateOrInsert(
                ['olt_id' => $olt->id, 'name' => $p['pon_idx']],
                [
                    'status'             => 'active',
                    'tx_power'           => $p['tx_power'],
                    'temperature'        => $p['temperature'],
                    'voltage'            => $p['voltage'],
                    'laser_bias_current' => $p['laser_bias_current'],
                    'max_onus'           => 128,
                    'updated_at'         => $now,
                ]
            );
        }

        $seenSerials = [];
        $defaultZoneId = DB::table('olt_zones')->value('id');
        $onuTypes = DB::table('olt_onu_types')->get();
        $maps = $this->loadSubscriberSyncMaps($olt->id);

        $assignedSlotKeys = [];
        $assignedSerials = [];
        foreach (DB::table('olt_discovered_onus')->where('olt_id', $olt->id)->get(['pon_port', 'ont_id', 'serial_number', 'subscriber_id', 'removal_pending']) as $row) {
            if (!empty($row->subscriber_id) || !empty($row->removal_pending)) {
                if ($row->ont_id !== null) {
                    $assignedSlotKeys[$row->pon_port . ':' . $row->ont_id] = true;
                } else {
                    $assignedSerials[$row->serial_number] = true;
                }
            }
        }

        $onlineSerials = [];
        $neededMikrotikMacs = [];
        foreach ($interfaces as $ontIdx => $iface) {
            $opt = $optics[$ontIdx] ?? null;
            $alarm = $alarms[$ontIdx] ?? null;
            $inactiveAlarm = (bool) ($alarm && !empty($alarm['inactive']));
            $dyingGasp = (bool) ($alarm && !empty($alarm['dying_gasp']));
            $hasRx = $opt !== null && !empty($opt['rx_power']) && $opt['rx_power'] !== 'N/A';
            $hasOltRx = $opt !== null && !empty($opt['olt_rx_power']) && $opt['olt_rx_power'] !== 'N/A';
            $adminDisabled = ($adminStates[$ontIdx] ?? 'enabled') === 'disabled';
            $isUp = !$adminDisabled && !$inactiveAlarm && !$dyingGasp && !($alarm && !empty($alarm['loss_sig'])) && ($hasRx || $hasOltRx);
            if ($isUp) {
                $onlineSerials[$iface['serial_number']] = true;
            }
            $idxParts = explode('/', $ontIdx);
            $slotKey = $iface['pon_port'] . ':' . (int) end($idxParts);
            if (isset($assignedSlotKeys[$slotKey]) || isset($assignedSerials[$iface['serial_number']])) {
                continue;
            }
            foreach ($fdbByOnt[$ontIdx] ?? [] as $entry) {
                if ((int) ($entry['vlan'] ?? 0) === 100) {
                    continue;
                }
                $fMac = $entry['mac'] ?? null;
                if ($fMac && !isset($maps['subsByMac'][$fMac])) {
                    $neededMikrotikMacs[$fMac] = true;
                }
            }
        }
        foreach ($discovered as $disc) {
            $dMac = BuiltinAcsService::normalizeMac($disc['mac_address'] ?? null);
            if ($dMac && !isset($maps['subsByMac'][$dMac])) {
                $neededMikrotikMacs[$dMac] = true;
            }
        }
        if (!empty($neededMikrotikMacs) && empty($batch['simulated'])) {
            $this->enrichSubsByMacFromMikroTik(array_keys($neededMikrotikMacs), $maps);
        }

        foreach ($interfaces as $ontIdx => $iface) {
            $serial = $iface['serial_number'];
            $seenSerials[] = $serial;
            $idxParts = explode('/', $ontIdx);
            $ontId = (int) end($idxParts);

            $existing = DB::table('olt_discovered_onus')
                ->where('olt_id', $olt->id)
                ->where('pon_port', $iface['pon_port'])
                ->where('ont_id', $ontId)
                ->first();

            if (!$existing) {
                $existing = DB::table('olt_discovered_onus')
                    ->where('olt_id', $olt->id)
                    ->where('serial_number', $serial)
                    ->whereNull('ont_id')
                    ->first();
            }

            $opt = $optics[$ontIdx] ?? null;
            $alarm = $alarms[$ontIdx] ?? null;
            $estDist = $this->estimateDistance($opt['tx_power'] ?? null, $opt['olt_rx_power'] ?? null)
                ?? ($existing->distance ?? null);

            $inactiveAlarm = (bool) ($alarm && !empty($alarm['inactive']));
            $dyingGasp = (bool) ($alarm && !empty($alarm['dying_gasp']));
            $losAlarm = (bool) ($alarm && !empty($alarm['loss_sig']));
            $hasRx = $opt !== null && !empty($opt['rx_power']) && $opt['rx_power'] !== 'N/A';
            $hasOltRx = $opt !== null && !empty($opt['olt_rx_power']) && $opt['olt_rx_power'] !== 'N/A';
            if (!$inactiveAlarm && !$dyingGasp && !$hasRx && !$hasOltRx) {
                $losAlarm = true;
            }

            $adminStatus = $adminStates[$ontIdx] ?? ($existing->admin_status ?? 'enabled');
            $adminSource = $existing->admin_source ?? null;
            if ($adminStatus === 'enabled') {
                $adminSource = null;
            } elseif ($adminSource === null) {
                $adminSource = 'olt';
            }
            $operStatus = 'online';
            $offlineReason = null;
            if ($adminStatus === 'disabled') {
                $operStatus = 'disabled';
                $offlineReason = 'Down (Admin Disabled)';
            } elseif ($dyingGasp) {
                $operStatus = 'power_fail';
                $offlineReason = 'Down (Dying Gasp)';
            } elseif ($losAlarm) {
                $operStatus = 'los';
                $offlineReason = 'Down (LOS)';
            } elseif ($inactiveAlarm) {
                $operStatus = 'inactive';
                $offlineReason = 'Down Inactive';
            }

            $wasOnline = !$existing || ($existing->oper_status ?? 'online') === 'online';
            $matchedType = $onuTypes->first(fn ($t) => $t->default_profile_hint && str_starts_with($serial, $t->default_profile_hint));

            $syntheticMac = $this->generateMacFromSerial($serial, $iface['vendor'] ?? $olt->vendor);
            $existingMac = $existing->mac_address ?? null;
            $normExistingMac = BuiltinAcsService::normalizeMac($existingMac);
            $isSynthetic = $normExistingMac === null || strcasecmp($normExistingMac, $syntheticMac) === 0;
            $acsMatch = $maps['acsBySerial'][strtoupper($serial)] ?? null;

            $ontVlan = is_numeric($vlans[$ontIdx] ?? null) ? (int) $vlans[$ontIdx] : (is_numeric($existing->vlan ?? null) ? (int) $existing->vlan : null);
            $orderedFdb = $this->orderFdbEntries($fdbByOnt[$ontIdx] ?? [], $ontVlan);
            $fdbCustomerMacs = array_values(array_map(fn ($e) => $e['mac'], array_filter($orderedFdb, fn ($e) => (int) $e['vlan'] !== 100)));
            $fdbAllMacs = array_values(array_map(fn ($e) => $e['mac'], $orderedFdb));
            $mgmtVlan100Macs = array_values(array_map(fn ($e) => $e['mac'], array_filter($orderedFdb, fn ($e) => (int) $e['vlan'] === 100)));
            $existingIsMgmt100 = $normExistingMac !== null && in_array($normExistingMac, $mgmtVlan100Macs, true) && !empty($fdbCustomerMacs) && !in_array($normExistingMac, $fdbCustomerMacs, true);

            $resolvedSubId = $existing->subscriber_id ?? null;
            $matchedMacFromSub = null;
            $newlyAssigned = false;

            // Link unassigned non-stale ONUs via live OLT FDB MAC -> Subscriber MAC/ARP, ACS serial, or real CPE MAC.
            if (empty($resolvedSubId) && empty($existing->removal_pending) && ($operStatus === 'online' || empty($onlineSerials[$serial]))) {
                $fdbMatch = $this->matchSubscriberFromMacs($fdbCustomerMacs ?: $fdbAllMacs, $maps['subsByMac'], $maps['claimedSubIds']);
                if ($fdbMatch) {
                    $resolvedSubId = (int) $fdbMatch['sub']->id;
                    $matchedMacFromSub = $fdbMatch['mac'];
                } elseif ($acsMatch && !empty($acsMatch->subscriber_id) && isset($maps['subsById'][(int) $acsMatch->subscriber_id])) {
                    $resolvedSubId = (int) $acsMatch->subscriber_id;
                } else {
                    $fallbackMacs = array_filter([
                        $isSynthetic ? null : $normExistingMac,
                        BuiltinAcsService::normalizeMac($acsMatch->mac_address ?? null),
                    ]);
                    $fbMatch = $this->matchSubscriberFromMacs($fallbackMacs, $maps['subsByMac'], $maps['claimedSubIds']);
                    if ($fbMatch) {
                        $resolvedSubId = (int) $fbMatch['sub']->id;
                        $matchedMacFromSub = $fbMatch['mac'];
                    }
                }
                if ($resolvedSubId) {
                    $newlyAssigned = true;
                    $maps['claimedSubIds'][$resolvedSubId] = true;
                }
            }

            $resolvedSub = $resolvedSubId ? ($maps['subsById'][(int) $resolvedSubId] ?? null) : null;
            $realMac = null;
            if ($isSynthetic || $existingIsMgmt100 || $newlyAssigned) {
                $candidateMacs = array_merge(
                    $matchedMacFromSub ? [$matchedMacFromSub] : [],
                    $fdbCustomerMacs,
                    [
                        $resolvedSub?->mac_address,
                        $acsMatch->mac_address ?? null,
                    ],
                    $fdbAllMacs
                );
                foreach ($candidateMacs as $cand) {
                    $norm = BuiltinAcsService::normalizeMac($cand);
                    if ($norm && strcasecmp($norm, $syntheticMac) !== 0 && (empty($fdbCustomerMacs) || !in_array($norm, $mgmtVlan100Macs, true) || in_array($norm, $fdbCustomerMacs, true))) {
                        $realMac = $norm;
                        break;
                    }
                }
            }

            $finalMac = $realMac ?? ($isSynthetic ? $syntheticMac : $normExistingMac) ?? $syntheticMac;
            $bestCustomerMac = $fdbCustomerMacs[0] ?? $matchedMacFromSub ?? $realMac;
            if ($resolvedSub && BuiltinAcsService::normalizeMac($resolvedSub->mac_address) === null && $bestCustomerMac && strcasecmp($bestCustomerMac, $syntheticMac) !== 0 && !in_array($bestCustomerMac, $mgmtVlan100Macs, true)) {
                DB::table('subscribers')->where('id', $resolvedSub->id)->update(['mac_address' => $bestCustomerMac]);
                $resolvedSub->mac_address = $bestCustomerMac;
                $maps['subsByMac'][$bestCustomerMac] = $resolvedSub;
            }

            $existingName = trim((string) ($existing->name ?? ''));
            $resolvedName = $existingName !== ''
                ? $existing->name
                : ($newlyAssigned && $resolvedSub ? Str::limit((string) ($resolvedSub->full_name ?: $resolvedSub->username), 120, '') : ($existing->name ?? null));

            $payload = [
                'olt_id'            => $olt->id,
                'pon_port'          => $iface['pon_port'],
                'serial_number'     => $serial,
                'mac_address'       => $finalMac,
                'vendor'            => $iface['vendor'] ?? 'Unknown',
                'signal_strength'   => $opt['rx_power'] ?? 'N/A',
                'rx_power'          => $opt['rx_power'] ?? 'N/A',
                'tx_power'          => $opt['tx_power'] ?? 'N/A',
                'olt_rx_power'      => $opt['olt_rx_power'] ?? 'N/A',
                'ont_temperature'   => $opt['ont_temperature'] ?? 'N/A',
                'mac_table_json'    => !empty($orderedFdb)
                    ? json_encode(array_map(fn ($e) => ['port' => $e['port'], 'vlan' => (string) $e['vlan'], 'mac' => $e['mac']], $orderedFdb))
                    : ($existing->mac_table_json ?? null),
                'status'            => 'authorized',
                'oper_status'       => $operStatus,
                'offline_reason'    => $offlineReason,
                'last_online_at'    => $operStatus === 'online' ? $now : ($existing->last_online_at ?? null),
                'last_offline_at'   => $operStatus !== 'online'
                    ? ($wasOnline || empty($existing->last_offline_at) ? $now : $existing->last_offline_at)
                    : ($existing->last_offline_at ?? null),
                'admin_status'      => $adminStatus,
                'admin_source'      => $adminSource,
                'ont_id'            => $ontId,
                'vlan'              => $vlans[$ontIdx] ?? ($existing->vlan ?? null),
                'bandwidth_profile' => $existing->bandwidth_profile ?? '50M',
                'download_profile'  => $existing->download_profile ?? ($existing->bandwidth_profile ?? '50M'),
                'upload_profile'    => $existing->upload_profile ?? ($existing->bandwidth_profile ?? '50M'),
                'distance'          => $estDist,
                'connection_mode'   => $existing->connection_mode ?? 'Route',
                'zone_id'           => $existing->zone_id ?? $defaultZoneId,
                'onu_type_id'       => $existing->onu_type_id ?? ($matchedType->id ?? null),
                'onu_model'         => $existing->onu_model ?? ($matchedType->name ?? null),
                'name'              => $resolvedName,
                'los_alarm'         => $losAlarm,
                'dying_gasp'        => $dyingGasp,
                'authorized_at'     => $existing->authorized_at ?? $now,
                'updated_at'        => $now,
            ];

            if ($existing) {
                DB::table('olt_discovered_onus')->where('id', $existing->id)->update($payload);
                $onuId = $existing->id;
            } else {
                $payload['created_at'] = $now;
                $onuId = DB::table('olt_discovered_onus')->insertGetId($payload);
            }

            $this->recordSignalSample($olt->id, $onuId, $opt['rx_power'] ?? null, $opt['tx_power'] ?? null, $opt['olt_rx_power'] ?? null, $opt['ont_temperature'] ?? null, $operStatus, $now);

            // Persist subscriber auto-link resolved above.
            if (empty($existing->subscriber_id) && empty($existing->removal_pending) && $resolvedSubId) {
                DB::table('olt_discovered_onus')->where('id', $onuId)->update(['subscriber_id' => $resolvedSubId]);
            }
        }

        foreach ($discovered as $disc) {
            $serial = $disc['serial_number'];
            $seenSerials[] = $serial;
            $exists = DB::table('olt_discovered_onus')
                ->where('olt_id', $olt->id)
                ->where('serial_number', $serial)
                ->first();

            $syntheticDiscMac = $this->generateMacFromSerial($serial, $disc['vendor'] ?? $olt->vendor);
            $acsMatch = $maps['acsBySerial'][strtoupper($serial)] ?? null;
            $candMacs = array_values(array_filter([
                BuiltinAcsService::normalizeMac($disc['mac_address'] ?? null),
                ($exists && strcasecmp((string) $exists->mac_address, $syntheticDiscMac) !== 0)
                    ? BuiltinAcsService::normalizeMac($exists->mac_address)
                    : null,
                BuiltinAcsService::normalizeMac($acsMatch->mac_address ?? null),
            ]));

            $resolvedSubId = $exists && !empty($exists->subscriber_id) && isset($maps['subsById'][(int) $exists->subscriber_id])
                ? (int) $exists->subscriber_id
                : null;
            $matchedMac = null;

            if (!$resolvedSubId && (!$exists || empty($exists->removal_pending))) {
                $macMatch = $this->matchSubscriberFromMacs($candMacs, $maps['subsByMac']);
                if ($macMatch) {
                    $resolvedSubId = (int) $macMatch['sub']->id;
                    $matchedMac = $macMatch['mac'];
                } elseif ($acsMatch && !empty($acsMatch->subscriber_id) && isset($maps['subsById'][(int) $acsMatch->subscriber_id])) {
                    $resolvedSubId = (int) $acsMatch->subscriber_id;
                }
            }

            $matchedSub = $resolvedSubId ? ($maps['subsById'][$resolvedSubId] ?? null) : null;
            $realDiscMac = $candMacs[0] ?? $matchedMac ?? BuiltinAcsService::normalizeMac($matchedSub?->mac_address) ?? null;

            if (!$exists) {
                $matchedType = $onuTypes->first(fn ($t) => $t->default_profile_hint && str_starts_with($serial, $t->default_profile_hint));
                DB::table('olt_discovered_onus')->insert([
                    'olt_id'          => $olt->id,
                    'pon_port'        => $disc['pon_port'],
                    'serial_number'   => $serial,
                    'mac_address'     => $realDiscMac ?? $syntheticDiscMac,
                    'vendor'          => $disc['vendor'] ?? 'Generic',
                    'onu_type_id'     => $matchedType->id ?? null,
                    'onu_model'       => $matchedType->name ?? null,
                    'name'            => $matchedSub ? Str::limit((string) ($matchedSub->full_name ?: $matchedSub->username), 120, '') : null,
                    'subscriber_id'   => $resolvedSubId,
                    'signal_strength' => $disc['signal_strength'] ?? 'N/A',
                    'status'          => 'unauthorized',
                    'oper_status'     => 'unconfigured',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            } elseif ($exists->status === 'unauthorized' && empty($exists->removal_pending)) {
                $updates = [
                    'pon_port'        => $disc['pon_port'],
                    'signal_strength' => $disc['signal_strength'] ?? $exists->signal_strength,
                    'updated_at'      => $now,
                ];
                if ($realDiscMac && (empty($exists->mac_address) || strcasecmp((string) $exists->mac_address, $syntheticDiscMac) === 0)) {
                    $updates['mac_address'] = $realDiscMac;
                }
                if (empty($exists->subscriber_id) && $resolvedSubId) {
                    $updates['subscriber_id'] = $resolvedSubId;
                    if (trim((string) ($exists->name ?? '')) === '' && $matchedSub) {
                        $updates['name'] = Str::limit((string) ($matchedSub->full_name ?: $matchedSub->username), 120, '');
                    }
                }
                DB::table('olt_discovered_onus')->where('id', $exists->id)->update($updates);
            }
        }

        if ($pruneMissing && !empty($seenSerials)) {
            DB::table('olt_discovered_onus')
                ->where('olt_id', $olt->id)
                ->whereNotIn('serial_number', $seenSerials)
                ->delete();
        } elseif (!empty($out['unprovisioned']) && (!empty($discovered) || preg_match('/unprovision-onu\s+count\s*:\s*0\b/i', (string) $out['unprovisioned']))) {
            // Remove stale 'unauthorized' rows that were unplugged or moved elsewhere when live unprovisioned query succeeded
            $liveUnprovSerials = array_values(array_unique(array_column($discovered, 'serial_number')));
            $staleQuery = DB::table('olt_discovered_onus')
                ->where('olt_id', $olt->id)
                ->where('status', 'unauthorized')
                ->where(function ($q) {
                    $q->where('removal_pending', false)->orWhereNull('removal_pending');
                });
            if (!empty($liveUnprovSerials)) {
                $staleQuery->whereNotIn('serial_number', $liveUnprovSerials);
            }
            $staleQuery->delete();
        }

        $this->recalculatePortCounts($olt->id);

        try {
            app(OntFaultTicketService::class)->syncAutoComplaintsForOlt($olt);
        } catch (\Throwable $e) {
            Log::warning("Auto fault complaint sync failed for OLT #{$olt->id}: " . $e->getMessage());
        }

        return [
            'success'   => true,
            'simulated' => $batch['simulated'],
            'transport' => $batch['transport'],
            'ports'     => count($ponPorts),
            'cards'     => count($slots),
            'onus'      => count($interfaces),
            'pending'   => count($discovered),
        ];
    }

    /**
     * Fetch detailed UNI port status, MAC table, and line stats for a single ONU.
     */
    public function fetchOnuDiagnostics(Olt $olt, OltDiscoveredOnu $onu): array
    {
        if (!$onu->ont_id) {
            return ['success' => false, 'error' => 'ONU has no ONT ID assigned yet.'];
        }
        $driver = $this->driverFor($olt);
        $cmds = $driver->buildOnuDiagnosticsCommands((string) $onu->pon_port, (int) $onu->ont_id);
        $batch = $this->executeBatch($olt, $cmds);

        if (!$batch['success']) {
            return ['success' => false, 'error' => $batch['error']];
        }

        $parsed = $driver->parseOnuDiagnostics($batch['outputs'], preg_replace('/^(GPON|EPON)\s+/i', '', (string) $onu->pon_port) . '/' . $onu->ont_id);
        $optics = $driver->parseOntOptics($batch['outputs']['optics'] ?? '');
        $firstOpt = reset($optics) ?: null;

        $updateData = [
            'eth_ports_json'   => json_encode($parsed['eth_ports']),
            'mac_table_json'   => json_encode($parsed['mac_table']),
            'line_errors_json' => json_encode($parsed['line_errors']),
            'updated_at'       => now(),
        ];

        if ($firstOpt) {
            $updateData['signal_strength'] = $firstOpt['rx_power'];
            $updateData['rx_power'] = $firstOpt['rx_power'];
            $updateData['tx_power'] = $firstOpt['tx_power'];
            $updateData['olt_rx_power'] = $firstOpt['olt_rx_power'] ?? $onu->olt_rx_power;
            $updateData['ont_temperature'] = $firstOpt['ont_temperature'] ?? $onu->ont_temperature;
            $updateData['los_alarm'] = false;
            $updateData['oper_status'] = $onu->admin_status === 'disabled' ? 'disabled' : 'online';
            $this->recordSignalSample($olt->id, $onu->id, $firstOpt['rx_power'], $firstOpt['tx_power'], $firstOpt['olt_rx_power'] ?? null, $firstOpt['ont_temperature'] ?? null, $updateData['oper_status'], now());
        }

        DB::table('olt_discovered_onus')->where('id', $onu->id)->update($updateData);

        return array_merge($parsed, [
            'success'   => true,
            'simulated' => $batch['simulated'],
            'optics'    => $firstOpt,
        ]);
    }

    /**
     * Capture full OLT running configuration backup into olt_backups.
     */
    public function captureBackup(Olt $olt, string $type = 'manual', ?string $notes = null): array
    {
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, $driver->buildBackupCommands());

        if (!$batch['success']) {
            return ['success' => false, 'error' => $batch['error']];
        }

        $content = trim((string) ($batch['outputs']['backup'] ?? ''));
        if ($content === '') {
            return ['success' => false, 'error' => 'OLT returned empty configuration output.'];
        }

        $slug = preg_replace('/[^a-z0-9\-]/i', '_', strtolower((string) $olt->name));
        $filename = "{$slug}_" . now()->format('Ymd_His') . '.cfg';

        $id = DB::table('olt_backups')->insertGetId([
            'olt_id'      => $olt->id,
            'filename'    => $filename,
            'size_bytes'  => strlen($content),
            'content'     => $content,
            'backup_type' => $type,
            'notes'       => $notes ?? ($batch['simulated'] ? 'Simulated backup' : "Captured via {$batch['transport']}"),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        return ['success' => true, 'backup_id' => $id, 'filename' => $filename, 'size_bytes' => strlen($content)];
    }

    public function recalculatePortCounts(int $oltId): void
    {
        $ports = DB::table('olt_ports')->where('olt_id', $oltId)->get();
        $onus = DB::table('olt_discovered_onus')
            ->where('olt_id', $oltId)
            ->where('status', 'authorized')
            ->where('removal_pending', false)
            ->get();

        $normPon = fn (?string $raw) => strtoupper(preg_replace('/^(?:GPON|EPON|PON)\s+/i', '', trim((string) $raw)) ?? '');

        foreach ($ports as $port) {
            $pKey = $normPon($port->name);
            $portOnus = $onus->filter(fn ($o) => $normPon($o->pon_port) === $pKey);
            $authCount = $portOnus->count();
            $offCount = $portOnus->where('oper_status', '!=', 'online')->count();
            DB::table('olt_ports')->where('id', $port->id)->update([
                'authorized_onus' => $authCount,
                'offline_onus'    => $offCount,
            ]);
        }
    }

    public function recordSignalSample(int $oltId, int $onuId, ?string $rx, ?string $tx, ?string $oltRx, ?string $temp, string $operStatus, $timestamp): void
    {
        DB::table('olt_onu_signal_logs')->insert([
            'olt_id'      => $oltId,
            'onu_id'      => $onuId,
            'rx_power'    => $this->parseNumericDbm($rx),
            'tx_power'    => $this->parseNumericDbm($tx),
            'olt_rx_power'=> $this->parseNumericDbm($oltRx),
            'temperature' => $this->parseNumericDbm($temp),
            'oper_status' => $operStatus,
            'recorded_at' => $timestamp,
        ]);
    }

    public function estimateDistance(?string $txPower, ?string $oltRxPower): ?string
    {
        $tx = $this->parseNumericDbm($txPower);
        $rx = $this->parseNumericDbm($oltRxPower);
        if ($tx !== null && $rx !== null && ($tx - $rx) > 0) {
            return round(($tx - $rx) / 0.35) . 'm';
        }
        return null;
    }

    public function parseNumericDbm(?string $raw): ?float
    {
        if (!$raw || strtoupper(trim($raw)) === 'N/A') {
            return null;
        }
        if (preg_match('/(-?\d+(?:\.\d+)?)/', $raw, $m)) {
            return (float) $m[1];
        }
        return null;
    }

    public function generateMacFromSerial(string $serial, ?string $vendor = null): string
    {
        $prefix = 'A0:E0:AF';
        $vUpper = strtoupper((string) $vendor);
        $sUpper = strtoupper($serial);
        if (str_contains($vUpper, 'HUAW') || str_contains($sUpper, 'HWTC')) {
            $prefix = '00:25:9E';
        } elseif (str_contains($vUpper, 'ZTE') || str_contains($sUpper, 'ZXHN')) {
            $prefix = '00:15:EB';
        } elseif (str_contains($vUpper, 'SYRO')) {
            $prefix = '54:A0:50';
        } elseif (str_contains($vUpper, 'VSOL')) {
            $prefix = '20:0B:C7';
        }
        $cleanSer = preg_replace('/[^0-9A-F]/', '', $sUpper) ?: $sUpper;
        $suffix = substr(md5($cleanSer), 0, 6);
        return $prefix . ':' . implode(':', str_split($suffix, 2));
    }

    /**
     * Resolve subscriber by an ONU's real (non-synthetic) MAC or linked ACS serial.
     */
    public function resolveSubscriberForMacOrSerial(?string $mac, ?string $serial, ?string $vendor = null): ?Subscriber
    {
        $synthetic = $serial ? $this->generateMacFromSerial($serial, $vendor) : null;
        $normMac = BuiltinAcsService::normalizeMac($mac);
        if ($normMac && (!$synthetic || strcasecmp($normMac, $synthetic) !== 0)) {
            $maps = $this->loadSubscriberSyncMaps();
            $match = $this->matchSubscriberFromMacs([$normMac], $maps['subsByMac']);
            if ($match) {
                return Subscriber::find($match['sub']->id);
            }
        }
        if ($serial) {
            $acsSubId = DB::table('acs_devices')->where('serial_number', strtoupper(trim($serial)))->value('subscriber_id');
            if ($acsSubId) {
                return Subscriber::find($acsSubId);
            }
        }
        return null;
    }

    /**
     * Link any unassigned (registered or unregistered) OLT ONUs whose MAC already matches this subscriber.
     */
    public function assignUnassignedOnusForSubscriber(Subscriber $subscriber): int
    {
        $normMac = BuiltinAcsService::normalizeMac($subscriber->mac_address);
        if (!$normMac) {
            return 0;
        }

        $unassigned = OltDiscoveredOnu::whereNull('subscriber_id')
            ->where('removal_pending', false)
            ->get();

        $onlineSerials = OltDiscoveredOnu::where('status', 'authorized')
            ->where('oper_status', 'online')
            ->pluck('serial_number')
            ->map(fn ($s) => strtoupper((string) $s))
            ->flip()
            ->all();

        $assigned = 0;
        $displayName = Str::limit((string) ($subscriber->full_name ?: $subscriber->username), 120, '');

        foreach ($unassigned as $onu) {
            if ($onu->status === 'authorized' && $onu->oper_status !== 'online' && isset($onlineSerials[strtoupper((string) $onu->serial_number)])) {
                continue;
            }
            $matchesOnuMac = BuiltinAcsService::normalizeMac($onu->mac_address) === $normMac;
            $matchesFdb = false;
            if (!$matchesOnuMac && is_array($onu->mac_table_json)) {
                foreach ($onu->mac_table_json as $entry) {
                    if (BuiltinAcsService::normalizeMac($entry['mac'] ?? null) === $normMac) {
                        $matchesFdb = true;
                        break;
                    }
                }
            }
            if (!$matchesOnuMac && !$matchesFdb) {
                continue;
            }

            $onu->subscriber_id = $subscriber->id;
            if ($matchesFdb && !$matchesOnuMac) {
                $onu->mac_address = $normMac;
            }
            if (trim((string) ($onu->name ?? '')) === '' && $displayName !== '') {
                $onu->name = $displayName;
            }
            $onu->save();
            $assigned++;
        }

        return $assigned;
    }

    private function loadSubscriberSyncMaps(?int $oltId = null): array
    {
        $subs = DB::table('subscribers')
            ->select(['id', 'full_name', 'username', 'status', 'static_ip', 'public_ip', 'pppoe_username', 'mac_address'])
            ->orderByRaw("CASE WHEN status = 'Active' THEN 0 WHEN status = 'Suspended' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get();

        $subsById = [];
        $subsByMac = [];
        foreach ($subs as $s) {
            $subsById[(int) $s->id] = $s;
            if ($norm = BuiltinAcsService::normalizeMac($s->mac_address)) {
                $subsByMac[$norm] ??= $s;
            }
        }

        $acsBySerial = [];
        foreach (DB::table('acs_devices')->select(['id', 'serial_number', 'subscriber_id', 'mac_address'])->get() as $d) {
            $acsBySerial[strtoupper((string) $d->serial_number)] = $d;
        }

        $claimedSubIds = [];
        if ($oltId !== null) {
            $linked = DB::table('olt_discovered_onus')
                ->where('olt_id', $oltId)
                ->where('status', 'authorized')
                ->where('removal_pending', false)
                ->whereNotNull('subscriber_id')
                ->pluck('subscriber_id');
            foreach ($linked as $sid) {
                $claimedSubIds[(int) $sid] = true;
            }
        }

        return [
            'subsById'      => $subsById,
            'subsByMac'     => $subsByMac,
            'acsBySerial'   => $acsBySerial,
            'claimedSubIds' => $claimedSubIds,
        ];
    }

    private function orderFdbEntries(array $entries, ?int $preferredVlan): array
    {
        usort($entries, static function (array $a, array $b) use ($preferredVlan): int {
            $rank = static function (array $e) use ($preferredVlan): int {
                $v = (int) ($e['vlan'] ?? 0);
                if ($preferredVlan && $v === $preferredVlan) {
                    return 0;
                }
                return $v !== 100 ? 1 : 2;
            };
            return $rank($a) <=> $rank($b);
        });
        return $entries;
    }

    private function matchSubscriberFromMacs(array $macs, array $subsByMac, array $claimedSubIds = []): ?array
    {
        $fallback = null;
        foreach ($macs as $cand) {
            $norm = BuiltinAcsService::normalizeMac($cand);
            if (!$norm || !isset($subsByMac[$norm])) {
                continue;
            }
            $sub = $subsByMac[$norm];
            if (!isset($claimedSubIds[(int) $sub->id])) {
                return ['sub' => $sub, 'mac' => $norm];
            }
            $fallback ??= ['sub' => $sub, 'mac' => $norm];
        }
        return $fallback;
    }

    private function enrichSubsByMacFromMikroTik(array $neededMacs, array &$maps): void
    {
        $neededSet = array_flip($neededMacs);
        $subsByIp = [];
        $subsByPpp = [];
        foreach ($maps['subsById'] as $s) {
            foreach ([$s->static_ip ?? null, $s->public_ip ?? null] as $ip) {
                $ip = trim((string) $ip);
                if ($ip !== '') {
                    $subsByIp[$ip] ??= $s;
                }
            }
            $ppp = trim((string) ($s->pppoe_username ?? ''));
            if ($ppp !== '') {
                $subsByPpp[strtolower($ppp)] ??= $s;
            }
        }

        foreach (MikrotikRouter::all() as $router) {
            if (empty($router->ip_address) || empty($router->username)) {
                continue;
            }
            try {
                $client = new RouterOsClient([
                    'host'    => $router->ip_address,
                    'user'    => $router->username,
                    'pass'    => $router->password,
                    'port'    => (int) ($router->port ?: 8728),
                    'timeout' => 3,
                ]);

                foreach ($client->query((new RouterOsQuery('/ip/arp/print')))->read() as $arp) {
                    $mac = BuiltinAcsService::normalizeMac($arp['mac-address'] ?? null);
                    $ip = trim((string) ($arp['address'] ?? ''));
                    if ($mac && isset($neededSet[$mac]) && $ip !== '' && isset($subsByIp[$ip]) && !isset($maps['subsByMac'][$mac])) {
                        $maps['subsByMac'][$mac] = $subsByIp[$ip];
                    }
                }

                foreach ($client->query((new RouterOsQuery('/ppp/active/print')))->read() as $ppp) {
                    $mac = BuiltinAcsService::normalizeMac($ppp['caller-id'] ?? null);
                    $name = strtolower(trim((string) ($ppp['name'] ?? '')));
                    if ($mac && isset($neededSet[$mac]) && $name !== '' && isset($subsByPpp[$name]) && !isset($maps['subsByMac'][$mac])) {
                        $maps['subsByMac'][$mac] = $subsByPpp[$name];
                    }
                }
            } catch (\Throwable $e) {
                Log::debug("MikroTik ARP lookup skipped for {$router->name}: " . $e->getMessage());
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // BACKWARD-COMPATIBLE ADAPTER METHODS (legacy callers)
    // ─────────────────────────────────────────────────────────────────

    public function getTelemetry(string $host, string $user, string $pass, int $port = 22, ?string $vendor = null, ?string $model = null): array
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port, $vendor, $model);
        return $this->fetchLiveTelemetry($olt);
    }

    public function getSlots(string $host, string $user, string $pass, int $port = 22, ?string $vendor = null): array
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port, $vendor);
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, ['slots' => $driver->getSyncBundleCommands()['slots']]);
        return $batch['success'] ? $driver->parseSlots($batch['outputs']['slots'] ?? '') : [];
    }

    public function getDiscoveredOnus(string $host, string $user, string $pass, int $port = 22, ?string $vendor = null): array
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port, $vendor);
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, ['unprovisioned' => $driver->getSyncBundleCommands()['unprovisioned']]);
        return $batch['success'] ? $driver->parseDiscoveredOnus($batch['outputs']['unprovisioned'] ?? '') : [];
    }

    public function getOntOptics(string $host, string $user, string $pass, int $port = 22, ?string $vendor = null): array
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port, $vendor);
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, ['ont_optics' => $driver->getSyncBundleCommands()['ont_optics']]);
        return $batch['success'] ? $driver->parseOntOptics($batch['outputs']['ont_optics'] ?? '') : [];
    }

    public function getPonPorts(string $host, string $user, string $pass, int $port = 22, ?string $vendor = null): array
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port, $vendor);
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, ['pon_optics' => $driver->getSyncBundleCommands()['pon_optics']]);
        return $batch['success'] ? $driver->parsePonPorts($batch['outputs']['pon_optics'] ?? '') : [];
    }

    public function getOntInterfaces(string $host, string $user, string $pass, int $port = 22, ?string $vendor = null): array
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port, $vendor);
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, ['ont_interfaces' => $driver->getSyncBundleCommands()['ont_interfaces']]);
        return $batch['success'] ? $driver->parseOntInterfaces($batch['outputs']['ont_interfaces'] ?? '') : [];
    }

    public function getOntVlans(string $host, string $user, string $pass, int $port = 22, ?string $vendor = null): array
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port, $vendor);
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, ['vlans' => $driver->getSyncBundleCommands()['vlans']]);
        return $batch['success'] ? $driver->parseOntVlans($batch['outputs']['vlans'] ?? '') : [];
    }

    public function getOntAlarms(string $host, string $user, string $pass, int $port = 22, ?string $vendor = null): array
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port, $vendor);
        $driver = $this->driverFor($olt);
        $batch = $this->executeBatch($olt, ['alarms' => $driver->getSyncBundleCommands()['alarms']]);
        return $batch['success'] ? $driver->parseOntAlarms($batch['outputs']['alarms'] ?? '') : [];
    }

    public function rebootOnt(string $host, string $user, string $pass, string $ponPort, $ontId, int $port = 22): string|false
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port);
        $cmds = (new NokiaIsamDriver())->buildRebootOntCommands($ponPort, is_numeric($ontId) ? (int) $ontId : null, '');
        $res = $this->executeBatch($olt, $cmds);
        return $res['success'] ? implode("\n", $res['outputs']) : false;
    }

    public function provisionOnt(string $host, string $user, string $pass, string $ponPort, int $ontId, string $serial, int $vlan, int $port = 22): array
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port);
        $cmds = (new NokiaIsamDriver())->buildAuthorizeCommands($ponPort, $ontId, $serial, ['vlan' => $vlan]);
        $res = $this->executeBatch($olt, $cmds);
        return $res['outputs'];
    }

    public function rebootChassis(string $host, string $user, string $pass, int $port = 22): string|false
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port);
        $cmds = (new NokiaIsamDriver())->buildRebootChassisCommands();
        $res = $this->executeBatch($olt, $cmds);
        return $res['success'] ? implode("\n", $res['outputs']) : false;
    }

    public function saveConfiguration(string $host, string $user, string $pass, int $port = 22): string|false
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port);
        $cmds = (new NokiaIsamDriver())->buildSaveConfigCommands();
        $res = $this->executeBatch($olt, $cmds);
        return $res['success'] ? implode("\n", $res['outputs']) : false;
    }

    public function executeCustom(string $host, string $user, string $pass, string $command, int $port = 22): string|false
    {
        $olt = $this->makeTransientOlt($host, $user, $pass, $port);
        $res = $this->executeBatch($olt, ['cmd' => $command]);
        return $res['success'] ? (string) ($res['outputs']['cmd'] ?? '') : false;
    }

    private function makeTransientOlt(string $host, string $user, string $pass, int $port = 22, ?string $vendor = 'Nokia', ?string $model = null): Olt
    {
        $olt = new Olt([
            'ip_address'     => $host,
            'username'       => $user,
            'port'           => $port,
            'vendor'         => $vendor ?: 'Nokia',
            'hardware_model' => $model,
        ]);
        $olt->setRawAttributes(array_merge($olt->getAttributes(), ['password' => $pass]));
        return $olt;
    }

    // ─────────────────────────────────────────────────────────────────
    // TRANSPORT IMPLEMENTATIONS (TCP / PHP SSH2 / TELNET / PYTHON)
    // ─────────────────────────────────────────────────────────────────

    private function isTcpPortOpen(string $host, int $port): bool
    {
        if ($port <= 0) {
            return false;
        }
        $fp = @fsockopen($host, $port, $errno, $errstr, self::TCP_TIMEOUT);
        if ($fp) {
            fclose($fp);
            return true;
        }
        return false;
    }

    private function runCommandsViaPurePhpSsh(string $host, string $user, string $pass, array $commands, int $port = 22, array $paginationCmds = []): array|false
    {
        if (!class_exists(SSH2::class)) {
            $this->lastTransportError = 'PHP SSH2 library missing';
            return false;
        }

        try {
            $createSsh = function () use ($host, $port): SSH2 {
                $client = new SSH2($host, $port, self::SSH_TIMEOUT);
                $client->setPreferredAlgorithms([
                    'kex' => ['ecdh-sha2-nistp256', 'diffie-hellman-group14-sha256', 'diffie-hellman-group14-sha1', 'diffie-hellman-group1-sha1', 'diffie-hellman-group-exchange-sha256'],
                    'hostkey' => ['ssh-rsa', 'rsa-sha2-256', 'rsa-sha2-512', 'ecdsa-sha2-nistp256', 'ssh-ed25519'],
                ]);
                return $client;
            };

            $ssh = $createSsh();
            $loggedIn = @$ssh->login($user, $pass);

            // Nokia ISAM IPSSH replies ["none"] to phpseclib3's initial "none" probe, skipping password auth.
            // Retry on a fresh connection forcing direct 'password' auth when only 'none' was returned.
            if (!$loggedIn) {
                $methods = method_exists($ssh, 'getAuthMethodsToContinue') ? $ssh->getAuthMethodsToContinue() : null;
                if ($methods === null || $methods === [] || $methods === ['none']) {
                    @$ssh->disconnect();
                    $ssh = $createSsh();
                    $ref = new \ReflectionProperty(SSH2::class, 'auth_methods_to_continue');
                    $ref->setValue($ssh, ['password']);
                    $loggedIn = @$ssh->login($user, $pass);
                    $methods = method_exists($ssh, 'getAuthMethodsToContinue') ? $ssh->getAuthMethodsToContinue() : $methods;
                }
            }

            if (!$loggedIn) {
                $this->lastTransportError = (!empty($methods) && $methods !== ['none'])
                    ? "SSH authentication rejected username '{$user}' / password on {$host}:{$port} (verify OLT CLI password)"
                    : "SSH handshake or login failed for '{$user}' on {$host}:{$port}";
                return false;
            }

            $ssh->setTimeout(self::SSH_TIMEOUT);
            @$ssh->read(self::PROMPT_REGEX, SSH2::READ_REGEX);
            foreach ($paginationCmds as $initCmd) {
                $ssh->write($initCmd . "\n");
                @$ssh->read(self::PROMPT_REGEX, SSH2::READ_REGEX);
            }

            $results = [];
            foreach ($commands as $key => $cmd) {
                $ssh->write($cmd . "\n");
                $out = $ssh->read(self::PROMPT_REGEX, SSH2::READ_REGEX);
                if (empty($out)) {
                    $out = $ssh->read();
                }
                $lines = explode("\n", (string) $out);
                if (count($lines) > 2) {
                    array_shift($lines);
                    array_pop($lines);
                }
                $results[$key] = trim(implode("\n", $lines));
            }

            @$ssh->disconnect();
            return $results;
        } catch (\Throwable $t) {
            $this->lastTransportError = "PHP SSH2 error on {$host}:{$port} — " . $t->getMessage();
            Log::warning("PHP SSH2 failed for {$host}:{$port} — " . $t->getMessage());
            return false;
        }
    }

    private function runCommandsViaPurePhpTelnet(string $host, string $user, string $pass, array $commands, int $port = 23, array $paginationCmds = []): array|false
    {
        $sock = @fsockopen($host, $port, $errno, $errstr, 3);
        if (!$sock) {
            $this->lastTransportError = "Telnet TCP {$host}:{$port} unreachable ({$errstr})";
            return false;
        }

        try {
            stream_set_timeout($sock, 5);
            $readUntil = function ($fp, string $pattern, int $timeoutSec = 5): string {
                $buffer = '';
                $iacBuf = '';
                $start = microtime(true);
                while (!feof($fp) && (microtime(true) - $start < $timeoutSec)) {
                    $c = fgetc($fp);
                    if ($c === false) {
                        break;
                    }
                    // Handle 3-byte Telnet IAC option negotiation cleanly without corrupting login prompts
                    if ($c === "\xff") {
                        $cmd = fgetc($fp);
                        $opt = fgetc($fp);
                        if ($cmd === false || $opt === false) {
                            break;
                        }
                        if ($cmd === "\xfd") {
                            fwrite($fp, "\xff\xfc" . $opt); // DO -> WONT
                        } elseif ($cmd === "\xfb") {
                            fwrite($fp, "\xff\xfe" . $opt); // WILL -> DONT
                        }
                        continue;
                    }
                    $buffer .= $c;
                    if ($pattern !== '' && preg_match($pattern, $buffer)) {
                        break;
                    }
                }
                return $buffer;
            };

            $banner = $readUntil($sock, '/(login|username|user):|Connection closed/i', 4);
            if (stripos($banner, 'Connection closed') !== false || !preg_match('/(login|username|user):/i', $banner)) {
                $this->lastTransportError = "Telnet {$host}:{$port} closed or refused session (" . trim($banner) . ')';
                fclose($sock);
                return false;
            }
            fwrite($sock, $user . "\n");

            $pwPrompt = $readUntil($sock, '/password:/i', 4);
            if (!preg_match('/password:/i', $pwPrompt)) {
                $this->lastTransportError = "Telnet {$host}:{$port} did not prompt for password";
                fclose($sock);
                return false;
            }
            fwrite($sock, $pass . "\n");

            $loginOutput = $readUntil($sock, '/(Login incorrect|Authentication failed|Permission denied|invalid password|' . substr(self::PROMPT_REGEX, 1, -2) . ')/im', 5);
            if (preg_match('/(Login incorrect|Authentication failed|Permission denied|invalid password)/i', $loginOutput)
                || !preg_match(self::PROMPT_REGEX, $loginOutput)) {
                $this->lastTransportError = "Telnet authentication failed for '{$user}' on {$host}:{$port} (Login incorrect — verify OLT CLI password)";
                fclose($sock);
                return false;
            }

            foreach ($paginationCmds as $initCmd) {
                fwrite($sock, $initCmd . "\n");
                $readUntil($sock, self::PROMPT_REGEX, 3);
            }

            $results = [];
            foreach ($commands as $key => $cmd) {
                fwrite($sock, $cmd . "\n");
                $out = $readUntil($sock, self::PROMPT_REGEX, 7);
                $lines = explode("\n", (string) $out);
                if (count($lines) > 2) {
                    array_shift($lines);
                    array_pop($lines);
                }
                $results[$key] = trim(implode("\n", $lines));
            }

            fwrite($sock, "logout\n");
            fclose($sock);
            return $results;
        } catch (\Throwable $t) {
            $this->lastTransportError = "Telnet error on {$host}:{$port} — " . $t->getMessage();
            if (is_resource($sock)) fclose($sock);
            return false;
        }
    }

    private function hasAnyShellAvailable(): bool
    {
        foreach (['proc_open', 'exec', 'shell_exec'] as $f) {
            if ($this->isFuncAvailable($f)) return true;
        }
        return false;
    }

    private function runCommandsViaPythonBridge(string $host, string $user, string $pass, array $commands, int $port = 22, array $paginationCmds = []): array|false
    {
        $payload = json_encode([
            'host'            => $host,
            'port'            => $port,
            'username'        => $user,
            'password'        => $pass,
            'commands'        => $commands,
            'pagination_cmds' => $paginationCmds,
            'timeout'         => 10,
        ]);

        $tempFile = tempnam(sys_get_temp_dir(), 'olt_');
        file_put_contents($tempFile, $payload);

        $scriptPath = base_path('olt_ssh_bridge.py');
        if (!file_exists($scriptPath)) {
            $scriptPath = __DIR__ . '/../../olt_ssh_bridge.py';
        }

        $pythonBin = $this->getPythonExecutable();
        $pythonCmd = (str_contains($pythonBin, ' ') || str_contains($pythonBin, '\\') || str_contains($pythonBin, '/'))
            ? '"' . $pythonBin . '"'
            : $pythonBin;
        $cmd = $pythonCmd . ' ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($tempFile);

        $output = null;
        if (class_exists(Process::class) && $this->isFuncAvailable('proc_open')) {
            try {
                $env = array_merge($_ENV, $_SERVER, [
                    'SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows',
                    'windir'     => getenv('windir') ?: 'C:\\Windows',
                ]);
                $output = Process::timeout(25)->env($env)->run([$pythonBin, $scriptPath, $tempFile])->output();
            } catch (\Throwable $t) {
                $output = null;
            }
        }

        if ($output === null && $this->isFuncAvailable('exec')) {
            $lines = [];
            @exec($cmd . ' 2>&1', $lines);
            $output = implode("\n", $lines);
        } elseif ($output === null && $this->isFuncAvailable('shell_exec')) {
            $output = @shell_exec($cmd . ' 2>&1');
        }

        @unlink($tempFile);
        if (empty($output)) {
            return false;
        }
        $decoded = json_decode($output, true);
        return is_array($decoded) ? $decoded : false;
    }

    private function isFuncAvailable(string $func): bool
    {
        if (!function_exists($func)) {
            return false;
        }
        $disabled = array_map('trim', explode(',', ini_get('disable_functions') ?: ''));
        return !in_array($func, $disabled, true);
    }

    private function hasWorkingPythonBridge(): bool
    {
        if (self::$pythonBridgeAvailable !== null) {
            return self::$pythonBridgeAvailable;
        }
        if (!$this->hasAnyShellAvailable() || !$this->isFuncAvailable('exec')) {
            return self::$pythonBridgeAvailable = false;
        }
        $pythonBin = $this->getPythonExecutable();
        $out = [];
        $status = 1;
        @exec(escapeshellarg($pythonBin) . ' -c "import paramiko" 2>&1', $out, $status);
        return self::$pythonBridgeAvailable = ($status === 0);
    }

    private function getPythonExecutable(): string
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            if ($this->isFuncAvailable('exec')) {
                @exec('python --version 2>&1', $out, $status);
                if (isset($status) && $status === 0) {
                    return 'python';
                }
            }
            $userProfile = getenv('USERPROFILE') ?: 'C:\Users\ABSNET';
            foreach ([
                $userProfile . '\AppData\Local\Programs\Python\Python313\python.exe',
                $userProfile . '\AppData\Local\Programs\Python\Python312\python.exe',
                $userProfile . '\AppData\Local\Programs\Python\Python311\python.exe',
                'C:\Python313\python.exe',
                'C:\Python312\python.exe',
                'C:\Python311\python.exe',
            ] as $path) {
                if (file_exists($path)) {
                    return $path;
                }
            }
        }
        if ($this->isFuncAvailable('exec')) {
            foreach (['python3', 'python'] as $bin) {
                $out = [];
                $status = 1;
                @exec('command -v ' . escapeshellarg($bin) . ' 2>/dev/null', $out, $status);
                if ($status === 0 && !empty($out[0])) {
                    return trim($out[0]);
                }
            }
        }
        return 'python3';
    }
}
