<?php

namespace App\Services\OltDrivers;

/**
 * VSOL / BDCOM / Fiberhome style GPON & EPON OLT driver.
 */
class VsolBdcomDriver extends AbstractOltDriver
{
    public function vendorKey(): string
    {
        return 'vsol';
    }

    public function paginationDisableCommands(): array
    {
        return ['enable', 'terminal length 0'];
    }

    public function getTelemetryCommands(): array
    {
        return [
            'cpu'         => 'show cpu',
            'memory'      => 'show memory',
            'temperature' => 'show temperature',
            'uptime'      => 'show version',
            'sysinfo'     => 'show version',
        ];
    }

    public function getSyncBundleCommands(): array
    {
        return [
            'cpu'            => 'show cpu',
            'memory'         => 'show memory',
            'temperature'    => 'show temperature',
            'uptime'         => 'show version',
            'sysinfo'        => 'show version',
            'slots'          => 'show board',
            'pon_optics'     => 'show gpon transceiver-info',
            'ont_interfaces' => 'show gpon onu state',
            'ont_optics'     => 'show gpon onu optical-info',
            'unprovisioned'  => 'show gpon onu autofind',
            'alarms'         => 'show gpon onu state',
            'vlans'          => 'show running-config',
        ];
    }

    public function parseTelemetry(array $raw, ?string $hardwareModel = null): array
    {
        return [
            'cpu'         => $this->parseCpuValue($raw['cpu'] ?? '') ?? '—',
            'memory'      => $this->parseMemoryValue($raw['memory'] ?? '') ?? '—',
            'temperature' => $this->parseTempValue($raw['temperature'] ?? '') ?? '—',
            'uptime'      => $this->parseUptimeValue($raw['uptime'] ?? '') ?? 'N/A',
            'hostname'    => $this->parseField($raw['sysinfo'] ?? '', 'Hostname') ?? ('VSOL-' . strtoupper(str_replace(' ', '-', $hardwareModel ?: 'V1600G'))),
            'sw_version'  => $this->parseField($raw['sysinfo'] ?? '', 'Software Version') ?? 'V3.2.1',
        ];
    }

    public function parseSlots(string $raw): array
    {
        return [];
    }

    public function parsePonPorts(string $raw): array
    {
        $ports = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/(\d+\/\d+)\s+([-\d\.]+)\s*dBm\s+([-\d\.]+)\s*C/i', $line, $m)) {
                $ports[] = [
                    'pon_idx'            => 'GPON ' . $m[1],
                    'tx_power'           => $m[2] . ' dBm',
                    'temperature'        => $m[3] . ' °C',
                    'voltage'            => '3.30 V',
                    'laser_bias_current' => '10 mA',
                ];
            }
        }
        return $ports;
    }

    public function parseOntInterfaces(string $raw): array
    {
        $onts = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/(\d+\/\d+):(\d+)\s+.*\s+([A-Z0-9]{12,16})/i', $line, $m)) {
                $ontIdx = "{$m[1]}/{$m[2]}";
                $sn = strtoupper($m[3]);
                $onts[$ontIdx] = [
                    'ont_idx'       => $ontIdx,
                    'pon_port'      => 'GPON ' . $m[1],
                    'serial_number' => $sn,
                    'vendor'        => substr($sn, 0, 4),
                ];
            }
        }
        return $onts;
    }

    public function parseOntOptics(string $raw): array
    {
        $optics = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/(\d+\/\d+):(\d+)\s+([-\d\.]+)\s+([-\d\.]+)/i', $line, $m)) {
                $ontIdx = "{$m[1]}/{$m[2]}";
                $optics[$ontIdx] = [
                    'ont_idx'         => $ontIdx,
                    'rx_power'        => $m[3] . ' dBm',
                    'tx_power'        => $m[4] . ' dBm',
                    'olt_rx_power'    => $m[3] . ' dBm',
                    'ont_temperature' => 'N/A',
                    'temp'            => 'N/A',
                ];
            }
        }
        return $optics;
    }

    public function parseDiscoveredOnus(string $raw): array
    {
        $onus = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/(\d+\/\d+).*?([A-Z0-9]{12,16}|[0-9a-fA-F:]{17})/i', $line, $m)) {
                $sn = strtoupper(str_replace(':', '', $m[2]));
                $onus[] = [
                    'pon_port'        => 'GPON ' . $m[1],
                    'serial_number'   => $sn,
                    'vendor'          => substr($sn, 0, 4),
                    'signal_strength' => 'N/A',
                ];
            }
        }
        return $onus;
    }

    public function parseOntAlarms(string $raw): array
    {
        $alarms = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/(\d+\/\d+):(\d+).*(los|offline|dying)/i', $line, $m)) {
                $st = strtolower($m[3]);
                $alarms["{$m[1]}/{$m[2]}"] = [
                    'inactive'   => true,
                    'loss_sig'   => str_contains($st, 'los'),
                    'dying_gasp' => str_contains($st, 'dying'),
                ];
            }
        }
        return $alarms;
    }

    public function parseOntVlans(string $raw): array
    {
        return [];
    }

    public function buildAuthorizeCommands(string $ponPort, int $ontId, string $serial, array $options = []): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $vlan = (int) ($options['vlan'] ?? 100);
        $sn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $serial));
        return [
            'conf'   => 'configure terminal',
            'iface'  => "interface gpon {$clean}",
            'add'    => "onu {$ontId} type auto sn {$sn}",
            'vlan'   => "onu {$ontId} gemport 1 flow add vlan {$vlan}",
            'end'    => 'end',
            'save'   => 'write',
        ];
    }

    public function buildDeauthorizeCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        return [
            'conf'  => 'configure terminal',
            'iface' => "interface gpon {$clean}",
            'del'   => "no onu {$id}",
            'end'   => 'end',
            'save'  => 'write',
        ];
    }

    public function buildRebootOntCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        return [
            'conf'   => 'configure terminal',
            'iface'  => "interface gpon {$clean}",
            'reboot' => "onu {$id} reboot",
            'end'    => 'end',
        ];
    }

    public function buildFactoryResetCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        return [
            'conf'  => 'configure terminal',
            'iface' => "interface gpon {$clean}",
            'reset' => "onu {$id} reset",
            'end'   => 'end',
        ];
    }

    public function buildToggleAdminCommands(string $ponPort, ?int $ontId, bool $enable, string $serial): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        $cmd = $enable ? "no onu {$id} shutdown" : "onu {$id} shutdown";
        return [
            'conf'  => 'configure terminal',
            'iface' => "interface gpon {$clean}",
            'state' => $cmd,
            'end'   => 'end',
            'save'  => 'write',
        ];
    }

    public function buildChangeVlanCommands(string $ponPort, ?int $ontId, int $vlan, string $connectionMode = 'Route', ?int $oldVlan = null): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        return [
            'conf'  => 'configure terminal',
            'iface' => "interface gpon {$clean}",
            'vlan'  => "onu {$id} port 1 vlan mode tag {$vlan}",
            'end'   => 'end',
            'save'  => 'write',
        ];
    }

    public function buildChangeProfileCommands(string $ponPort, ?int $ontId, string $downProfile, string $upProfile): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        $down = preg_replace('/[^A-Za-z0-9_\-]/', '', $downProfile);
        return [
            'conf'    => 'configure terminal',
            'iface'   => "interface gpon {$clean}",
            'profile' => "onu {$id} sla-profile {$down}",
            'end'     => 'end',
            'save'    => 'write',
        ];
    }

    public function buildToggleEthPortCommands(string $ponPort, int $ontId, int $ethPort, bool $enable): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $state = $enable ? 'enable' : 'disable';
        return [
            'conf'  => 'configure terminal',
            'iface' => "interface gpon {$clean}",
            'eth'   => "onu {$ontId} port {$ethPort} {$state}",
            'end'   => 'end',
            'save'  => 'write',
        ];
    }

    public function buildOnuDiagnosticsCommands(string $ponPort, int $ontId): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        return [
            'detail' => "show gpon onu detail-info {$clean} {$ontId}",
            'optics' => "show gpon onu optical-info {$clean} {$ontId}",
            'fdb'    => "show mac address-table gpon {$clean} {$ontId}",
        ];
    }

    public function parseOnuDiagnostics(array $raw, ?string $ontIdx = null): array
    {
        $ethPorts = [];
        for ($i = 1; $i <= 4; $i++) {
            $ethPorts[] = ['port' => "ETH-{$i}", 'index' => $i, 'admin' => 'up', 'link' => 'unknown'];
        }
        return [
            'eth_ports'   => $ethPorts,
            'mac_table'   => [],
            'line_errors' => ['bip_errors' => 0, 'fec_uncorrected' => 0],
            'raw_detail'  => trim($this->cleanAnsi($raw['detail'] ?? '')),
        ];
    }

    public function buildSaveConfigCommands(): array
    {
        return ['save' => 'write'];
    }

    public function buildRebootChassisCommands(): array
    {
        return ['reboot' => 'reboot'];
    }

    protected function getBackupCommand(): string
    {
        return 'show running-config';
    }

    public function quickCliPresets(): array
    {
        return [
            'show gpon onu autofind',
            'show gpon onu state',
            'show gpon onu optical-info',
            'show gpon transceiver-info',
            'show cpu',
            'show version',
            'write',
        ];
    }

    public function getMockOutput(string $command): string
    {
        return "VSOL/BDCOM Mock Output for: {$command}";
    }
}
