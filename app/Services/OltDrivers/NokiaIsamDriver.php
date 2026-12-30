<?php

namespace App\Services\OltDrivers;

/**
 * Nokia ISAM 7360 / 7362 GPON OLT CLI driver and output parser.
 *
 * Command templates below mirror the configuration that already exists on the production OLT
 * (captured read-only with "info configure ... flat"), so new ONTs are provisioned exactly like old ones.
 */
class NokiaIsamDriver extends AbstractOltDriver
{
    public function vendorKey(): string
    {
        return 'nokia';
    }

    public function writeStatus(): string
    {
        return 'partial';
    }

    /**
     * HGU ONTs on this network use a VEIP uplink; their LAN ports / factory reset are managed over TR-069 (ACS),
     * not through the OLT CLI (uni:x/1/n does not exist on the OLT).
     */
    public function unsupportedActions(): array
    {
        return ['factory_reset', 'eth_toggle'];
    }

    public function paginationDisableCommands(): array
    {
        // Nokia ISAM SSH sessions stream full non-paginated output cleanly without 'environment mode computer' (unsupported on 7362)
        return [];
    }

    public function getTelemetryCommands(): array
    {
        return [
            'cpu'         => 'show system cpu-load',
            'memory'      => 'show system memory-usage',
            'temperature' => 'show equipment temperature',
            'uptime'      => 'show equipment slot nt',
            'sysinfo'     => 'info configure system',
        ];
    }

    public function getSyncBundleCommands(): array
    {
        return [
            'cpu'            => 'show system cpu-load',
            'memory'         => 'show system memory-usage',
            'temperature'    => 'show equipment temperature',
            'uptime'         => 'show equipment slot nt',
            'sysinfo'        => 'info configure system',
            'slots'          => 'show equipment slot',
            'pon_optics'     => 'show pon optics',
            'ont_interfaces' => 'show equipment ont interface',
            'ont_optics'     => 'show equipment ont optics',
            'unprovisioned'  => 'show pon unprovision-onu',
            'alarms'         => 'show alarm current ont-ploam',
            'vlans'          => 'info configure bridge port',
            'fdb'            => 'show vlan bridge-port-fdb',
            'ont_admin'      => 'info configure equipment ont interface flat',
        ];
    }

    public function parseTelemetry(array $raw, ?string $hardwareModel = null): array
    {
        return [
            'cpu'         => $this->parseCpuValue($raw['cpu'] ?? '') ?? '—',
            'memory'      => $this->parseMemoryValue($raw['memory'] ?? '') ?? '—',
            'temperature' => $this->parseTempValue($raw['temperature'] ?? '') ?? '—',
            // The OLT clock reports 1970 when SNTP is not configured, so a real uptime cannot be derived.
            'uptime'      => $this->parseUptimeValue($raw['uptime'] ?? '') ?? 'N/A',
            'hostname'    => $this->parseField($raw['sysinfo'] ?? '', 'name') ?? ('NOKIA-' . strtoupper(str_replace(' ', '-', $hardwareModel ?: '7362-ISAM'))),
            'sw_version'  => $this->parseField($raw['sysinfo'] ?? '', 'software-version') ?? 'FP-4.6.2',
        ];
    }

    public function parseSlots(string $raw): array
    {
        $slots = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/^(nt|lt:\d+\/\d+\/\d+)\s+([a-zA-Z0-9\-]+)\s+(yes|no)\s+([a-zA-Z0-9\-]+)\s+([a-zA-Z0-9\-]+)\s+\d+/i', trim($line), $m)) {
                $slots[] = [
                    'slot_number'   => strtoupper(str_replace('lt:', '', $m[1])),
                    'card_type'     => strtoupper($m[2]),
                    'status'        => strtolower($m[4]) === 'no-error' ? 'active' : strtolower($m[4]),
                    'enabled'       => strtolower($m[3]),
                    'temperature'   => 'N/A',
                    'serial_number' => null,
                ];
            }
        }
        return $slots;
    }

    public function parsePonPorts(string $raw): array
    {
        $ports = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/^\s*(\d+\/\d+\/\d+\/\d+)\s+([-\d\.]+)\s+([-\d\.]+)\s+([-\d\.]+)\s+([\d\.]+)/i', $line, $m)) {
                $ports[] = [
                    'pon_idx'            => 'GPON ' . $m[1],
                    'tx_power'           => $m[2] . ' dBm',
                    'temperature'        => $m[3] . ' °C',
                    'voltage'            => $m[4] . ' V',
                    'laser_bias_current' => $m[5] . ' mA',
                ];
            }
        }
        return $ports;
    }

    public function parseOntInterfaces(string $raw): array
    {
        $onts = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/^\s*(\d+\/\d+\/\d+\/\d+\/\d+).*?([A-Z0-9]{4}:[A-Z0-9]{8})/i', $line, $m)) {
                $ontIdx = $m[1];
                $parts = explode('/', $ontIdx);
                $onts[$ontIdx] = [
                    'ont_idx'       => $ontIdx,
                    'pon_port'      => 'GPON ' . implode('/', array_slice($parts, 0, 4)),
                    'serial_number' => str_replace(':', '', strtoupper($m[2])),
                    'vendor'        => substr(strtoupper($m[2]), 0, 4),
                ];
            }
        }
        return $onts;
    }

    public function parseOntOptics(string $raw): array
    {
        $optics = [];
        $tok = '([-\d\.]+|unknown|invalid)';
        $fmt = static fn (string $val, string $unit): string => preg_match('/^-?\d+(?:\.\d+)?$/', $val) ? ($val . $unit) : 'N/A';
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match("/^\\s*(\\d+\\/\\d+\\/\\d+\\/\\d+\\/\\d+)\\s+{$tok}\\s+{$tok}\\s+{$tok}\\s+{$tok}\\s+{$tok}\\s+{$tok}/i", $line, $m)) {
                $rx = $fmt($m[2], ' dBm');
                $tx = $fmt($m[3], ' dBm');
                $temp = $fmt($m[4], ' °C');
                $oltRx = $fmt($m[7], ' dBm');
                if ($rx === 'N/A' && $tx === 'N/A' && $oltRx === 'N/A') {
                    continue;
                }
                $optics[$m[1]] = [
                    'ont_idx'         => $m[1],
                    'rx_power'        => $rx,
                    'tx_power'        => $tx,
                    'ont_temperature' => $temp,
                    'temp'            => $temp,
                    'olt_rx_power'    => $oltRx,
                ];
            }
        }
        return $optics;
    }

    public function parseDiscoveredOnus(string $raw): array
    {
        $onus = [];
        $seen = [];
        $pushOnu = static function (string $rawPort, string $rawSerial, string $sig = 'N/A') use (&$onus, &$seen): void {
            $parts = explode('/', $rawPort);
            $ponPort = count($parts) >= 5 ? implode('/', array_slice($parts, 0, 4)) : $rawPort;
            $serial = str_replace(':', '', strtoupper(trim($rawSerial)));
            if ($serial === '' || isset($seen[$ponPort . ':' . $serial])) {
                return;
            }
            $seen[$ponPort . ':' . $serial] = true;
            $onus[] = [
                'pon_port'        => 'GPON ' . $ponPort,
                'serial_number'   => $serial,
                'vendor'          => substr($serial, 0, 4),
                'signal_strength' => $sig,
            ];
        };

        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/^\s*(?:\d+\s*\|\s*)?(\d+\/\d+\/\d+\/\d+(?:\/\d+)?)\s*\|\s*([A-Z0-9:]{10,15})\s*(?:\||$)/i', $line, $m)) {
                $pushOnu($m[1], $m[2]);
                continue;
            }
            // Real Nokia ISAM 7362 "show pon unprovision-onu" rows are whitespace-delimited after the pipe header:
            // e.g. "44         1/1/1/1       ALCLFBCDE554 DEFAULT ... 1.25g"
            if (preg_match('/^\s*\d+\s+(\d+\/\d+\/\d+\/\d+(?:\/\d+)?)\s+([A-Z0-9]{4}:?[A-Z0-9]{8})\b/i', $line, $m)) {
                $pushOnu($m[1], $m[2]);
                continue;
            }
            if (preg_match('/(\d+\/\d+\/\d+(?:\/\d+)?)\s+([A-Z0-9:]{10,15})\s+\w+\s+(-?\d+\.?\d*)\s*dBm/i', $line, $m)) {
                $pushOnu(preg_replace('/\/\d+$/', '', $m[1]), $m[2], $m[3] . ' dBm');
            }
        }
        return $onus;
    }

    public function parseOntAlarms(string $raw): array
    {
        $alarms = [];
        $clean = $this->cleanAnsi($raw);
        $blocks = preg_split('/-+\s*ont-ploam(?!-)\s*-+/', $clean) ?: [];
        foreach ($blocks as $block) {
            if (preg_match('/ont\s*:\s*(\d+\/\d+\/\d+\/\d+\/\d+)/', $block, $mOnt)) {
                $ontIdx = $mOnt[1];
                $inactive = preg_match('/ont-ploam-inactive\s*:\s*(\w+)/', $block, $m1) && strtolower($m1[1]) === 'yes';
                $dyingGasp = preg_match('/ont-ploam-dying-gasp\s*:\s*(\w+)/', $block, $m2) && strtolower($m2[1]) === 'yes';
                $lossSig = preg_match('/ont-ploam-loss-sig\s*:\s*(\w+)/', $block, $m3) && strtolower($m3[1]) === 'yes';
                $alarms[$ontIdx] = [
                    'inactive'   => $inactive,
                    'dying_gasp' => $dyingGasp,
                    'loss_sig'   => $lossSig,
                ];
            }
        }
        return $alarms;
    }

    public function parseOntVlans(string $raw): array
    {
        $vlanMapping = [];
        $currentOntIdx = null;
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            $line = trim($line);
            if (preg_match('/^port\s+(\d+\/\d+\/\d+\/\d+\/\d+)\/\d+\/\d+/', $line, $m)) {
                $currentOntIdx = $m[1];
            }
            if ($currentOntIdx && preg_match('/vlan-id\s+(\d+)/', $line, $m)) {
                $vlanMapping[$currentOntIdx] = (int) $m[1];
            }
        }
        return $vlanMapping;
    }

    /** "info configure equipment ont interface flat" → admin-state per ONT, as configured on the OLT. */
    public function parseOntAdminStates(string $raw): array
    {
        $states = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/ont interface (\d+\/\d+\/\d+\/\d+\/\d+) admin-state (up|down)\b/i', $line, $m)) {
                $states[$m[1]] = strtolower($m[2]) === 'up' ? 'enabled' : 'disabled';
            }
        }
        return $states;
    }

    public function buildOntConfigReadCommand(string $ponPort, ?int $ontId): ?string
    {
        if ($ontId === null) {
            return null;
        }
        return 'info configure equipment ont interface ' . $this->buildOntIndex($ponPort, $ontId) . ' flat';
    }

    public function ontConfigPresence(string $raw, string $serial): string
    {
        $clean = strtolower($this->cleanAnsi($raw));
        if (str_contains($clean, 'instance does not exist')) {
            return 'absent';
        }
        if (preg_match('/sernum\s+([a-z0-9]{4}:[a-z0-9]{8})/i', $raw, $m)) {
            return strtoupper($m[1]) === $this->formatNokiaSerial($serial) ? 'present_same' : 'present_other';
        }
        return 'unknown';
    }

    public function buildQosProfileListCommand(): ?string
    {
        return 'info configure qos profiles bandwidth flat';
    }

    public function parseQosProfiles(string $raw): array
    {
        preg_match_all('/configure qos profiles bandwidth (\S+) committed-info-rate/i', $this->cleanAnsi($raw), $m);
        return array_values(array_unique($m[1] ?? []));
    }

    public function buildAuthorizeCommands(string $ponPort, int $ontId, string $serial, array $options = []): array
    {
        $idx = $this->buildOntIndex($ponPort, $ontId);
        $sn = $this->formatNokiaSerial($serial);
        $vlan = (int) ($options['vlan'] ?? 4002);
        if ($vlan < 1 || $vlan > 4094) {
            throw new \InvalidArgumentException("VLAN {$vlan} is out of range.");
        }
        $qos = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($options['qos_profile'] ?? 'HSI')) ?: 'HSI';

        // Route and Bridge HGUs are both provisioned as VEIP on the OLT; the WAN mode itself is set over TR-069.
        // Nokia ISAM rejects `bridge port ... vlan-id` (VLAN MGT error 277) unless queue/upstream-queue QoS is bound first.
        $cmds = [
            'create_ont'  => "configure equipment ont interface {$idx} sw-ver-pland disabled sernum {$sn} subslocid WILDCARD fec-up enable sw-dnload-version disabled enable-aes enable planned-us-rate nominal-line-rate",
            'admin_up'    => "configure equipment ont interface {$idx} admin-state up",
            'slot_veip'   => "configure equipment ont slot {$idx}/14 planned-card-type veip plndnumdataports 1 plndnumvoiceports 0",
            'uni_up'      => "configure interface port uni:{$idx}/14/1 admin-up",
            'br_mac'      => "configure bridge port {$idx}/14/1 max-unicast-mac 10",
            'qos_shaper'  => "configure qos interface {$idx}/14/1 queue 0 shaper-profile name:{$qos}",
            'qos_up'      => "configure qos interface {$idx}/14/1 upstream-queue 0 bandwidth-profile name:{$qos}",
            'br_vlan'     => "configure bridge port {$idx}/14/1 vlan-id {$vlan} tag single-tagged",
            'vp_user'     => "configure interface port vlan-port:{$idx}/14/1:{$vlan} admin-up",
        ];
        if (!empty($options['tr069_enabled'])) {
            $tr069Vlan = (int) ($options['tr069_vlan'] ?? 100);
            if ($tr069Vlan < 1 || $tr069Vlan > 4094) {
                throw new \InvalidArgumentException("TR-069 VLAN {$tr069Vlan} is out of range.");
            }
            if ($tr069Vlan !== $vlan) {
                $cmds['tr069_br_vlan'] = "configure bridge port {$idx}/14/1 vlan-id {$tr069Vlan} tag single-tagged";
                $cmds['tr069_vp'] = "configure interface port vlan-port:{$idx}/14/1:{$tr069Vlan} admin-up";
            }
            $cmds['tr069_reset'] = "configure tr069serv ont {$idx}/14/1 admin-state down";
            $cmds['tr069_serv'] = "configure tr069serv ont {$idx}/14/1 vlan {$tr069Vlan} pbit 0 admin-state up";
        }
        // Nokia ISAM FP-4.6.2 auto-commits `configure` changes (no `admin save` command exists); exit all returns to root cleanly.
        $cmds['save'] = 'exit all';

        return $cmds;
    }

    public function buildDeauthorizeCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        if ($ontId === null) {
            return []; // never provisioned on the OLT → nothing to delete
        }
        $idx = $this->buildOntIndex($ponPort, $ontId);
        return [
            'admin_down' => "configure equipment ont interface {$idx} admin-state down",
            'tr069_down' => "configure tr069serv ont {$idx}/14/1 admin-state down",
            'del_bridge' => "configure bridge no port {$idx}/14/1",
            'uni_down'   => "configure interface port uni:{$idx}/14/1 admin-down",
            'del_slot'   => "configure equipment ont no slot {$idx}/14",
            'del_ont'    => "configure equipment ont no interface {$idx}",
            'save'       => 'exit all',
        ];
    }

    public function buildRebootOntCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        if ($ontId === null) {
            return [];
        }
        $idx = $this->buildOntIndex($ponPort, $ontId);
        return ['reboot' => "admin equipment ont interface {$idx} reboot with-active-image"];
    }

    public function buildFactoryResetCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        return []; // unsupported on the OLT CLI — use the TR-069 / ACS reset
    }

    public function buildToggleAdminCommands(string $ponPort, ?int $ontId, bool $enable, string $serial): array
    {
        if ($ontId === null) {
            return [];
        }
        $idx = $this->buildOntIndex($ponPort, $ontId);
        return [
            'admin_state' => "configure equipment ont interface {$idx} admin-state " . ($enable ? 'up' : 'down'),
            'save'        => 'exit all',
        ];
    }

    public function buildChangeVlanCommands(string $ponPort, ?int $ontId, int $vlan, string $connectionMode = 'Route', ?int $oldVlan = null): array
    {
        if ($ontId === null) {
            return [];
        }
        if ($vlan < 1 || $vlan > 4094) {
            throw new \InvalidArgumentException("VLAN {$vlan} is out of range.");
        }
        $idx = $this->buildOntIndex($ponPort, $ontId);
        $cmds = [];
        if ($oldVlan !== null && $oldVlan !== $vlan && $oldVlan >= 1 && $oldVlan <= 4094) {
            $cmds['del_old_vlan'] = "configure bridge port {$idx}/14/1 no vlan-id {$oldVlan}";
        }
        $cmds['set_vlan'] = "configure bridge port {$idx}/14/1 vlan-id {$vlan} tag single-tagged";
        $cmds['set_vp'] = "configure interface port vlan-port:{$idx}/14/1:{$vlan} admin-up";
        $cmds['save'] = 'exit all';
        return $cmds;
    }

    public function buildConfigureTr069Commands(string $ponPort, ?int $ontId, int $vlan = 100, bool $enable = true): array
    {
        if ($ontId === null) {
            return [];
        }
        if ($vlan < 1 || $vlan > 4094) {
            throw new \InvalidArgumentException("TR-069 VLAN {$vlan} is out of range.");
        }
        $idx = $this->buildOntIndex($ponPort, $ontId);
        if (!$enable) {
            return [
                'tr069_serv' => "configure tr069serv ont {$idx}/14/1 admin-state down",
                'save'       => 'exit all',
            ];
        }

        // Nokia ISAM FP-4.6.2 only pushes the OMCI TR-069 WAN/IPHost activation reliably on a down -> up transition
        // after bridge-port and vlan-port are admin-up.
        return [
            'tr069_br_vlan' => "configure bridge port {$idx}/14/1 vlan-id {$vlan} tag single-tagged",
            'tr069_vp'      => "configure interface port vlan-port:{$idx}/14/1:{$vlan} admin-up",
            'tr069_reset'   => "configure tr069serv ont {$idx}/14/1 admin-state down",
            'tr069_serv'    => "configure tr069serv ont {$idx}/14/1 vlan {$vlan} pbit 0 admin-state up",
            'save'          => 'exit all',
        ];
    }

    /** $downProfile / $upProfile are OLT-side profile NAMES that must already exist on the OLT. */
    public function buildChangeProfileCommands(string $ponPort, ?int $ontId, string $downProfile, string $upProfile): array
    {
        if ($ontId === null) {
            return [];
        }
        $idx = $this->buildOntIndex($ponPort, $ontId);
        $up = preg_replace('/[^A-Za-z0-9_\-]/', '', $upProfile);
        $down = preg_replace('/[^A-Za-z0-9_\-]/', '', $downProfile);
        if ($up === '' || $down === '') {
            throw new \InvalidArgumentException('Empty OLT QoS profile name.');
        }
        return [
            'set_up_bw'   => "configure qos interface {$idx}/14/1 upstream-queue 0 bandwidth-profile name:{$up}",
            'set_down_bw' => "configure qos interface {$idx}/14/1 queue 0 shaper-profile name:{$down}",
            'save'        => 'exit all',
        ];
    }

    public function buildToggleEthPortCommands(string $ponPort, int $ontId, int $ethPort, bool $enable): array
    {
        return []; // LAN ports of VEIP/HGU ONTs are not OLT-managed
    }

    public function buildOnuDiagnosticsCommands(string $ponPort, int $ontId): array
    {
        $ontIdx = $this->buildOntIndex($ponPort, $ontId);
        return [
            'detail' => "show equipment ont interface {$ontIdx} detail",
            'optics' => "show equipment ont optics {$ontIdx}",
            'cfg'    => "info configure equipment ont interface {$ontIdx}",
            'fdb'    => 'show vlan bridge-port-fdb',
        ];
    }

    public function parseOntFdbMacs(string $raw): array
    {
        $byOnt = [];
        foreach ($this->parseBridgePortFdbLines($raw) as $entry) {
            $byOnt[$entry['ont_idx']][] = [
                'port' => $entry['port'],
                'vlan' => $entry['vlan'],
                'mac'  => $entry['mac'],
            ];
        }
        return $byOnt;
    }

    /**
     * Parse Nokia "show vlan bridge-port-fdb" lines across real and mock CLI formats.
     *
     * @return list<array{ont_idx: string, port: string, vlan: int, mac: string}>
     */
    private function parseBridgePortFdbLines(string $raw, ?string $filterOntIdx = null): array
    {
        $entries = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            $trimmed = trim($line);
            $port = null;
            $vlan = null;
            $mac = null;

            // Real Nokia FP-4.6.2 format: 1/1/1/1/4/14/1  4002  4c:06:17:8a:a0:54  4002  learned  00:00:00:00:00:00
            if (preg_match('/^(\d+\/\d+\/\d+\/\d+\/\d+\/\S+)\s+(\d+)\s+([0-9a-fA-F:]{17})\b/', $trimmed, $m)) {
                $port = $m[1];
                $vlan = (int) $m[2];
                $mac = $m[3];
            } elseif (preg_match('/^(\d+)\s+([0-9a-fA-F:]{17})\s+(\d+\/\d+\/\d+\/\d+\/\d+\/\S+)/', $trimmed, $m)) {
                // Mock format: 4002  AA:BB:CC:11:22:33  1/1/1/1/1/14/1
                $vlan = (int) $m[1];
                $mac = $m[2];
                $port = $m[3];
            } else {
                continue;
            }

            if (!preg_match('/^(\d+\/\d+\/\d+\/\d+\/\d+)\//', $port, $pm)) {
                continue;
            }
            $ontIdx = $pm[1];
            if ($filterOntIdx && $ontIdx !== $filterOntIdx) {
                continue;
            }
            $normMac = \App\Services\BuiltinAcsService::normalizeMac($mac);
            if ($normMac === null) {
                continue;
            }

            $entries[] = [
                'ont_idx' => $ontIdx,
                'port'    => $port,
                'vlan'    => $vlan,
                'mac'     => $normMac,
            ];
        }
        return $entries;
    }

    public function parseOnuDiagnostics(array $raw, ?string $ontIdx = null): array
    {
        $ethPorts = [];
        $macTable = [];

        foreach ($this->parseBridgePortFdbLines($raw['fdb'] ?? '', $ontIdx) as $entry) {
            $macTable[] = [
                'port' => $entry['port'],
                'vlan' => (string) $entry['vlan'],
                'mac'  => $entry['mac'],
            ];
        }

        $detail = $this->cleanAnsi($raw['detail'] ?? '');
        $isHgu = stripos($detail, 'hgu') !== false;
        for ($i = 1; $i <= 4; $i++) {
            $ethPorts[] = [
                'port'  => $isHgu && $i === 1 ? 'VEIP / LAN-1' : "LAN-{$i}",
                'index' => $i,
                'admin' => 'up',
                'link'  => $i === 1 && !empty($macTable) ? 'up (learned MAC)' : ($isHgu ? 'hgu-managed' : 'unknown'),
            ];
        }

        return [
            'eth_ports'   => $ethPorts,
            'mac_table'   => $macTable,
            'line_errors' => ['bip_errors' => 0, 'fec_uncorrected' => 0],
            'raw_detail'  => trim($detail),
        ];
    }

    public function buildSaveConfigCommands(): array
    {
        return ['save' => 'exit all'];
    }

    public function buildRebootChassisCommands(): array
    {
        return ['reboot' => 'admin reboot shelf 1'];
    }

    protected function getBackupCommand(): string
    {
        return 'info configure flat';
    }

    public function quickCliPresets(): array
    {
        return [
            'show equipment slot',
            'show pon unprovision-onu',
            'show equipment ont interface',
            'show equipment ont optics',
            'show pon optics',
            'show alarm current ont-ploam',
            'show vlan bridge-port-fdb',
            'show system cpu-load',
            'info configure system',
            'info configure equipment ont interface flat',
        ];
    }

    public function getMockOutput(string $command): string
    {
        if (str_contains($command, 'cpu-load') || str_contains($command, 'cpu')) {
            return "slot   type   5sec  1min  15min\nnt     cfnt   18    14    12";
        }
        if (str_contains($command, 'memory-usage') || str_contains($command, 'memory')) {
            return "slot   total-bytes  used-bytes  used-portion(%)\nnt     2147483648   1181116006  55";
        }
        if (str_contains($command, 'temperature')) {
            return "slot   sensor-id  act-temp  max-temp  crit-temp\nnt     0          43        46        75\nlt:1/1/1  0       44        48        75";
        }
        if (str_contains($command, 'slot nt')) {
            return "slot  type      enabled  error-status   availability  uptime\nnt    cfnt-b    yes      no-error       available     76 days, 8 hours";
        }
        if (str_contains($command, 'info configure system')) {
            return "    name Nokia-OLT-Demo\n    software-version FP-4.6.2\n    hardware-version 7362 ISAM FX-8";
        }
        if (str_contains($command, 'info configure flat')) {
            return "# Nokia 7362 ISAM FX-8 Demo Config\nconfigure system name Nokia-OLT-Demo\nconfigure vlan id 4002 mode residential-bridge\nadmin save";
        }
        if (str_contains($command, 'equipment ont interface flat')) {
            return "configure equipment ont interface 1/1/1/1/1 sernum ALCL:B2D1DB1D\nconfigure equipment ont interface 1/1/1/1/1 admin-state up";
        }
        if (preg_match('/info configure equipment ont interface \d+\/\d+\/\d+\/\d+\/\d+ flat/', $command)) {
            return 'Error : instance does not exist';
        }
        if (str_contains($command, 'qos profiles bandwidth')) {
            return "configure qos profiles bandwidth HSI committed-info-rate 0 assured-info-rate 0 excessive-info-rate 1050000";
        }
        if (str_contains($command, 'alarm current ont-ploam')) {
            return "---------------------------------------------------------\nont-ploam\n---------------------------------------------------------\n                 index : 13                                 ont : 1/1/1/1/2      \n---------------------------------------------------------\n    ont-ploam-inactive : yes                 ont-ploam-dying-gasp : no";
        }
        if (str_contains($command, 'unprovision')) {
            return "alarm-idx |gpon-index        |sernum         |state\n----------|------------------|---------------|------\n1         |1/1/1/1/24        |ALCL77884411   |discovered\n2         |1/1/1/2/12        |HWTC99002233   |discovered";
        }
        if (str_contains($command, 'pon optics') && !str_contains($command, 'ont optics')) {
            $lines = "pon-idx      olt-tx-signal-lvl  olt-temperature  olt-voltage  olt-laser-curr\n";
            for ($i = 1; $i <= 16; $i++) {
                $lines .= "1/1/1/{$i}       5.10              41.65            3.32         11\n";
            }
            return $lines;
        }
        if (str_contains($command, 'ont optics')) {
            return "ont-idx      rx-signal-level  tx-signal-level  ont-temperature  ont-voltage  laser-bias-curr  olt-rx-sig-level\n1/1/1/1/1    -19.553          2.388            42.500           3.24         11100.0          -21.300";
        }
        if (str_contains($command, 'ont interface')) {
            return "ont-idx       clei-code       mfg-serial      ont-version  equip-id       vendor-sernum\n1/1/1/1/1     3FE48299DEAB01  3FE49362JJIJ50  2            3FE48299DEAB01 ALCL:B2D1DB1D";
        }
        if (str_contains($command, 'equipment slot')) {
            return "nt       cfnt-b      yes     no-error               available     0\nlt:1/1/1 cglt-16     yes     no-error               available     0\nlt:1/1/2 cxge-2      yes     no-error               available     0";
        }
        if (str_contains($command, 'bridge-port-fdb')) {
            return "vlan   mac-address        bridge-port\n4002   AA:BB:CC:11:22:33  1/1/1/1/1/14/1";
        }
        if (str_contains($command, 'bridge port')) {
            return "port 1/1/1/1/1/14/1\n  vlan-id 4002\nexit";
        }
        return "OK\nCommand: {$command}";
    }
}
