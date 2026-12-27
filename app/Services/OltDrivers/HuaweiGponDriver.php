<?php

namespace App\Services\OltDrivers;

/**
 * Huawei SmartAX MA5600T / MA5608T / MA5800 GPON OLT driver.
 */
class HuaweiGponDriver extends AbstractOltDriver
{
    public function vendorKey(): string
    {
        return 'huawei';
    }

    public function paginationDisableCommands(): array
    {
        return ['enable', 'scroll 512'];
    }

    public function getTelemetryCommands(): array
    {
        return [
            'cpu'         => 'display cpu 0',
            'memory'      => 'display mem 0',
            'temperature' => 'display temperature 0',
            'uptime'      => 'display sysuptime',
            'sysinfo'     => 'display version',
        ];
    }

    public function getSyncBundleCommands(): array
    {
        return [
            'cpu'            => 'display cpu 0',
            'memory'         => 'display mem 0',
            'temperature'    => 'display temperature 0',
            'uptime'         => 'display sysuptime',
            'sysinfo'        => 'display version',
            'slots'          => 'display board 0',
            'pon_optics'     => 'display port optic-info 0/1',
            'ont_interfaces' => 'display ont info 0 all',
            'ont_optics'     => 'display ont optical-info 0/1 all',
            'unprovisioned'  => 'display ont autofind all',
            'alarms'         => 'display alarm active all',
            'vlans'          => 'display service-port all',
        ];
    }

    public function parseTelemetry(array $raw, ?string $hardwareModel = null): array
    {
        return [
            'cpu'         => $this->parseCpuValue($raw['cpu'] ?? '') ?? '—',
            'memory'      => $this->parseMemoryValue($raw['memory'] ?? '') ?? '—',
            'temperature' => $this->parseTempValue($raw['temperature'] ?? '') ?? '—',
            'uptime'      => $this->parseUptimeValue($raw['uptime'] ?? '') ?? 'N/A',
            'hostname'    => $this->parseField($raw['sysinfo'] ?? '', 'sysname') ?? ('HUAWEI-' . strtoupper(str_replace(' ', '-', $hardwareModel ?: 'MA5800'))),
            'sw_version'  => $this->parseField($raw['sysinfo'] ?? '', 'VERSION') ?? 'MA5800V100R021',
        ];
    }

    public function parseSlots(string $raw): array
    {
        $slots = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/^\s*(\d+)\s+([A-Z0-9\-]+)\s+(Normal|Active|Standby|Failed|Offline|Config)/i', $line, $m)) {
                $slots[] = [
                    'slot_number'   => "0/{$m[1]}",
                    'card_type'     => strtoupper($m[2]),
                    'status'        => in_array(strtolower($m[3]), ['normal', 'active', 'standby'], true) ? 'active' : strtolower($m[3]),
                    'enabled'       => 'yes',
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
            if (preg_match('/(\d+\/\d+\/\d+)\s+([-\d\.]+)\s+([-\d\.]+)\s+([-\d\.]+)\s+([\d\.]+)/i', $line, $m)) {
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
            if (preg_match('/(\d+\/\s*\d+\/\d+)\s+(\d+)\s+([A-Z0-9]{12,16})/i', $line, $m)) {
                $fsp = str_replace(' ', '', $m[1]);
                $ontIdx = "{$fsp}/{$m[2]}";
                $serial = strtoupper($m[3]);
                $onts[$ontIdx] = [
                    'ont_idx'       => $ontIdx,
                    'pon_port'      => 'GPON ' . $fsp,
                    'serial_number' => $serial,
                    'vendor'        => substr($serial, 0, 4),
                ];
            }
        }
        return $onts;
    }

    public function parseOntOptics(string $raw): array
    {
        $optics = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/^\s*(\d+\/\d+\/\d+\/\d+)\s+([-\d\.]+)\s+([-\d\.]+)\s+([-\d\.]+)\s+([-\d\.]+)/i', $line, $m)) {
                $optics[$m[1]] = [
                    'ont_idx'         => $m[1],
                    'rx_power'        => $m[2] . ' dBm',
                    'tx_power'        => $m[3] . ' dBm',
                    'olt_rx_power'    => $m[4] . ' dBm',
                    'ont_temperature' => $m[5] . ' °C',
                    'temp'            => $m[5] . ' °C',
                ];
            }
        }
        return $optics;
    }

    public function parseDiscoveredOnus(string $raw): array
    {
        $onus = [];
        $currentPort = null;
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/F\/S\/P\s*:\s*(\d+\/\d+\/\d+)/i', $line, $m)) {
                $currentPort = 'GPON ' . $m[1];
            }
            if ($currentPort && preg_match('/Ont SN\s*:\s*([A-Z0-9]{12,16})/i', $line, $m)) {
                $sn = strtoupper($m[1]);
                $onus[] = [
                    'pon_port'        => $currentPort,
                    'serial_number'   => $sn,
                    'vendor'          => substr($sn, 0, 4),
                    'signal_strength' => 'N/A',
                ];
                $currentPort = null;
            }
        }
        return $onus;
    }

    public function parseOntAlarms(string $raw): array
    {
        $alarms = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/(\d+\/\d+\/\d+\/\d+).*(LOS|LOFi|dying-gasp)/i', $line, $m)) {
                $type = strtolower($m[2]);
                $alarms[$m[1]] = [
                    'inactive'   => true,
                    'loss_sig'   => str_contains($type, 'los'),
                    'dying_gasp' => str_contains($type, 'gasp'),
                ];
            }
        }
        return $alarms;
    }

    public function parseOntVlans(string $raw): array
    {
        $vlans = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/^\s*\d+\s+(\d+)\s+\S+\s+gpon\s+(\d+\/\d+\/\d+)\s+(\d+)/i', $line, $m)) {
                $vlans["{$m[2]}/{$m[3]}"] = (int) $m[1];
            }
        }
        return $vlans;
    }

    private function splitFsp(string $ponPort): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $parts = explode('/', $clean);
        $port = array_pop($parts) ?? '0';
        $board = implode('/', $parts) ?: '0/1';
        return [$board, $port, $clean];
    }

    public function buildAuthorizeCommands(string $ponPort, int $ontId, string $serial, array $options = []): array
    {
        [$board, $port, $fsp] = $this->splitFsp($ponPort);
        $vlan = (int) ($options['vlan'] ?? 100);
        $lineProf = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($options['line_profile'] ?? 'ftth'));
        $srvProf = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($options['srv_profile'] ?? 'ftth'));
        $desc = preg_replace('/[^A-Za-z0-9_\-\s]/', '', (string) ($options['description'] ?? "ONT_{$ontId}"));
        $sn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $serial));

        return [
            'config'       => 'config',
            'iface'        => "interface gpon {$board}",
            'ont_add'      => "ont add {$port} {$ontId} sn-auth {$sn} omci ont-lineprofile-name \"{$lineProf}\" ont-srvprofile-name \"{$srvProf}\" desc \"{$desc}\"",
            'quit_iface'   => 'quit',
            'service_port' => "service-port vlan {$vlan} gpon {$fsp} ont {$ontId} gemport 1 multi-service user-vlan {$vlan} tag-transform translate",
            'save'         => 'save',
        ];
    }

    public function buildDeauthorizeCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        [$board, $port] = $this->splitFsp($ponPort);
        $id = $ontId ?? 0;
        return [
            'config'     => 'config',
            'iface'      => "interface gpon {$board}",
            'ont_delete' => "undo ont delete {$port} {$id}",
            'quit'       => 'quit',
            'save'       => 'save',
        ];
    }

    public function buildRebootOntCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        [$board, $port] = $this->splitFsp($ponPort);
        $id = $ontId ?? 0;
        return [
            'config' => 'config',
            'iface'  => "interface gpon {$board}",
            'reboot' => "ont reset {$port} {$id}",
            'quit'   => 'quit',
        ];
    }

    public function buildFactoryResetCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        [$board, $port] = $this->splitFsp($ponPort);
        $id = $ontId ?? 0;
        return [
            'config'        => 'config',
            'iface'         => "interface gpon {$board}",
            'factory_reset' => "ont factory-setting-restore {$port} {$id}",
            'quit'          => 'quit',
        ];
    }

    public function buildToggleAdminCommands(string $ponPort, ?int $ontId, bool $enable, string $serial): array
    {
        [$board, $port] = $this->splitFsp($ponPort);
        $id = $ontId ?? 0;
        $cmd = $enable ? "ont activate {$port} {$id}" : "ont deactivate {$port} {$id}";
        return [
            'config' => 'config',
            'iface'  => "interface gpon {$board}",
            'toggle' => $cmd,
            'quit'   => 'quit',
            'save'   => 'save',
        ];
    }

    public function buildChangeVlanCommands(string $ponPort, ?int $ontId, int $vlan, string $connectionMode = 'Route', ?int $oldVlan = null): array
    {
        [, , $fsp] = $this->splitFsp($ponPort);
        $id = $ontId ?? 0;
        return [
            'config'       => 'config',
            'service_port' => "service-port vlan {$vlan} gpon {$fsp} ont {$id} gemport 1 multi-service user-vlan {$vlan}",
            'save'         => 'save',
        ];
    }

    public function buildChangeProfileCommands(string $ponPort, ?int $ontId, string $downProfile, string $upProfile): array
    {
        [$board, $port] = $this->splitFsp($ponPort);
        $id = $ontId ?? 0;
        $down = preg_replace('/[^A-Za-z0-9_\-]/', '', $downProfile);
        return [
            'config' => 'config',
            'iface'  => "interface gpon {$board}",
            'modify' => "ont modify {$port} {$id} ont-lineprofile-name \"HSI_{$down}\"",
            'quit'   => 'quit',
            'save'   => 'save',
        ];
    }

    public function buildToggleEthPortCommands(string $ponPort, int $ontId, int $ethPort, bool $enable): array
    {
        [$board, $port] = $this->splitFsp($ponPort);
        $state = $enable ? 'unlock' : 'lock';
        return [
            'config' => 'config',
            'iface'  => "interface gpon {$board}",
            'eth'    => "ont port attribute {$port} {$ontId} eth {$ethPort} operational-state {$state}",
            'quit'   => 'quit',
            'save'   => 'save',
        ];
    }

    public function buildOnuDiagnosticsCommands(string $ponPort, int $ontId): array
    {
        [$board, $port, $fsp] = $this->splitFsp($ponPort);
        return [
            'detail' => "display ont info {$board} {$port} {$ontId}",
            'optics' => "display ont optical-info {$board} {$port} {$ontId}",
            'fdb'    => "display mac-address port {$fsp} ont {$ontId}",
        ];
    }

    public function parseOnuDiagnostics(array $raw, ?string $ontIdx = null): array
    {
        $macTable = [];
        foreach (explode("\n", $this->cleanAnsi($raw['fdb'] ?? '')) as $line) {
            if (preg_match('/([0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4})\s+.*\s+(\d+)/', $line, $m)) {
                $macTable[] = ['vlan' => $m[2], 'mac' => strtoupper($m[1]), 'port' => 'GPON'];
            }
        }
        $ethPorts = [];
        for ($i = 1; $i <= 4; $i++) {
            $ethPorts[] = ['port' => "ETH-{$i}", 'index' => $i, 'admin' => 'up', 'link' => 'unknown'];
        }
        return [
            'eth_ports'   => $ethPorts,
            'mac_table'   => $macTable,
            'line_errors' => ['bip_errors' => 0, 'fec_uncorrected' => 0],
            'raw_detail'  => trim($this->cleanAnsi($raw['detail'] ?? '')),
        ];
    }

    public function buildSaveConfigCommands(): array
    {
        return ['save' => 'save'];
    }

    public function buildRebootChassisCommands(): array
    {
        return ['reboot' => 'reboot system'];
    }

    protected function getBackupCommand(): string
    {
        return 'display current-configuration';
    }

    public function quickCliPresets(): array
    {
        return [
            'display board 0',
            'display ont autofind all',
            'display ont info 0 all',
            'display ont optical-info 0/1 all',
            'display alarm active all',
            'display service-port all',
            'display cpu 0',
            'display temperature 0',
            'save',
        ];
    }

    public function getMockOutput(string $command): string
    {
        return "Huawei Mock Output for: {$command}";
    }
}
