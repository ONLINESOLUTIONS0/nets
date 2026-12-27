<?php

namespace App\Services\OltDrivers;

/**
 * ZTE ZXA10 C300 / C320 / C600 GPON OLT driver.
 */
class ZteGponDriver extends AbstractOltDriver
{
    public function vendorKey(): string
    {
        return 'zte';
    }

    public function paginationDisableCommands(): array
    {
        return ['terminal length 0'];
    }

    public function getTelemetryCommands(): array
    {
        return [
            'cpu'         => 'show processor',
            'memory'      => 'show processor',
            'temperature' => 'show card',
            'uptime'      => 'show system-group',
            'sysinfo'     => 'show system-group',
        ];
    }

    public function getSyncBundleCommands(): array
    {
        return [
            'cpu'            => 'show processor',
            'memory'         => 'show processor',
            'temperature'    => 'show card',
            'uptime'         => 'show system-group',
            'sysinfo'        => 'show system-group',
            'slots'          => 'show card',
            'pon_optics'     => 'show interface optical-module-info',
            'ont_interfaces' => 'show gpon onu baseinfo',
            'ont_optics'     => 'show pon power onu-rx',
            'unprovisioned'  => 'show gpon onu uncfg',
            'alarms'         => 'show gpon onu state',
            'vlans'          => 'show running-config interface',
        ];
    }

    public function parseTelemetry(array $raw, ?string $hardwareModel = null): array
    {
        return [
            'cpu'         => $this->parseCpuValue($raw['cpu'] ?? '') ?? '—',
            'memory'      => $this->parseMemoryValue($raw['memory'] ?? '') ?? '—',
            'temperature' => $this->parseTempValue($raw['temperature'] ?? '') ?? '—',
            'uptime'      => $this->parseUptimeValue($raw['uptime'] ?? '') ?? 'N/A',
            'hostname'    => $this->parseField($raw['sysinfo'] ?? '', 'System Name') ?? ('ZXA10-' . strtoupper(str_replace(' ', '-', $hardwareModel ?: 'C320'))),
            'sw_version'  => $this->parseField($raw['sysinfo'] ?? '', 'Version') ?? 'V2.1.0',
        ];
    }

    public function parseSlots(string $raw): array
    {
        $slots = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/^\s*(\d+\s+\d+\s+\d+)\s+([A-Z0-9\-]+)\s+.*\s+(INSERVICE|OFFLINE|STANDBY)/i', $line, $m)) {
                $slot = str_replace(' ', '/', trim($m[1]));
                $slots[] = [
                    'slot_number'   => $slot,
                    'card_type'     => strtoupper($m[2]),
                    'status'        => in_array(strtoupper($m[3]), ['INSERVICE', 'STANDBY'], true) ? 'active' : 'offline',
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
            if (preg_match('/gpon-olt_(\d+\/\d+\/\d+).*?([-\d\.]+)\s*dBm.*?([-\d\.]+)\s*C/i', $line, $m)) {
                $ports[] = [
                    'pon_idx'            => 'GPON ' . $m[1],
                    'tx_power'           => $m[2] . ' dBm',
                    'temperature'        => $m[3] . ' °C',
                    'voltage'            => '3.30 V',
                    'laser_bias_current' => '11 mA',
                ];
            }
        }
        return $ports;
    }

    public function parseOntInterfaces(string $raw): array
    {
        $onts = [];
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/gpon-onu_(\d+\/\d+\/\d+):(\d+)\s+\S+\s+([A-Z0-9]{12,16})/i', $line, $m)) {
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
            if (preg_match('/gpon-onu_(\d+\/\d+\/\d+):(\d+)\s+([-\d\.]+)\(dbm\)/i', $line, $m)) {
                $ontIdx = "{$m[1]}/{$m[2]}";
                $optics[$ontIdx] = [
                    'ont_idx'         => $ontIdx,
                    'rx_power'        => $m[3] . ' dBm',
                    'tx_power'        => '2.20 dBm',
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
            if (preg_match('/gpon-olt_(\d+\/\d+\/\d+).*?([A-Z0-9]{12,16})/i', $line, $m)) {
                $sn = strtoupper($m[2]);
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
            if (preg_match('/(\d+\/\d+\/\d+):(\d+).*(LOS|DyingGasp|OffLine)/i', $line, $m)) {
                $st = strtolower($m[3]);
                $alarms["{$m[1]}/{$m[2]}"] = [
                    'inactive'   => true,
                    'loss_sig'   => str_contains($st, 'los'),
                    'dying_gasp' => str_contains($st, 'gasp'),
                ];
            }
        }
        return $alarms;
    }

    public function parseOntVlans(string $raw): array
    {
        $vlans = [];
        $cur = null;
        foreach (explode("\n", $this->cleanAnsi($raw)) as $line) {
            if (preg_match('/interface\s+gpon-onu_(\d+\/\d+\/\d+):(\d+)/i', $line, $m)) {
                $cur = "{$m[1]}/{$m[2]}";
            }
            if ($cur && preg_match('/user-vlan\s+(\d+)/i', $line, $m)) {
                $vlans[$cur] = (int) $m[1];
            }
        }
        return $vlans;
    }

    public function buildAuthorizeCommands(string $ponPort, int $ontId, string $serial, array $options = []): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $vlan = (int) ($options['vlan'] ?? 100);
        $type = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($options['onu_model'] ?? 'ZTE-F601'));
        $desc = preg_replace('/[^A-Za-z0-9_\-\s]/', '', (string) ($options['description'] ?? "ONT_{$ontId}"));
        $up = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($options['upload_profile'] ?? '50M'));
        $down = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($options['download_profile'] ?? '50M'));
        $sn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $serial));

        return [
            'conf'         => 'configure terminal',
            'olt_iface'    => "interface gpon-olt_{$clean}",
            'add_onu'      => "onu {$ontId} type {$type} sn {$sn}",
            'exit1'        => 'exit',
            'onu_iface'    => "interface gpon-onu_{$clean}:{$ontId}",
            'name'         => "name {$desc}",
            'tcont'        => "tcont 1 profile HSI_{$up}",
            'gemport'      => "gemport 1 tcont 1",
            'gem_traffic'  => "gemport 1 traffic-limit downstream HSI_{$down}",
            'service_port' => "service-port 1 vport 1 user-vlan {$vlan} vlan {$vlan}",
            'exit2'        => 'exit',
            'pon_mgmt'     => "pon-onu-mng gpon-onu_{$clean}:{$ontId}",
            'svc'          => "service 1 gemport 1 vlan {$vlan}",
            'end'          => 'end',
            'save'         => 'write',
        ];
    }

    public function buildDeauthorizeCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        return [
            'conf'      => 'configure terminal',
            'olt_iface' => "interface gpon-olt_{$clean}",
            'del_onu'   => "no onu {$id}",
            'end'       => 'end',
            'save'      => 'write',
        ];
    }

    public function buildRebootOntCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        return [
            'conf'     => 'configure terminal',
            'pon_mgmt' => "pon-onu-mng gpon-onu_{$clean}:{$id}",
            'reboot'   => 'reboot',
            'end'      => 'end',
        ];
    }

    public function buildFactoryResetCommands(string $ponPort, ?int $ontId, string $serial): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        return [
            'conf'     => 'configure terminal',
            'pon_mgmt' => "pon-onu-mng gpon-onu_{$clean}:{$id}",
            'restore'  => 'restore factory',
            'end'      => 'end',
        ];
    }

    public function buildToggleAdminCommands(string $ponPort, ?int $ontId, bool $enable, string $serial): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        return [
            'conf'      => 'configure terminal',
            'onu_iface' => "interface gpon-onu_{$clean}:{$id}",
            'state'     => $enable ? 'state ready' : 'shutdown',
            'end'       => 'end',
            'save'      => 'write',
        ];
    }

    public function buildChangeVlanCommands(string $ponPort, ?int $ontId, int $vlan, string $connectionMode = 'Route', ?int $oldVlan = null): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        return [
            'conf'         => 'configure terminal',
            'onu_iface'    => "interface gpon-onu_{$clean}:{$id}",
            'service_port' => "service-port 1 vport 1 user-vlan {$vlan} vlan {$vlan}",
            'end'          => 'end',
            'save'         => 'write',
        ];
    }

    public function buildChangeProfileCommands(string $ponPort, ?int $ontId, string $downProfile, string $upProfile): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $id = $ontId ?? 1;
        $down = preg_replace('/[^A-Za-z0-9_\-]/', '', $downProfile);
        $up = preg_replace('/[^A-Za-z0-9_\-]/', '', $upProfile);
        return [
            'conf'      => 'configure terminal',
            'onu_iface' => "interface gpon-onu_{$clean}:{$id}",
            'tcont'     => "tcont 1 profile HSI_{$up}",
            'limit'     => "gemport 1 traffic-limit downstream HSI_{$down}",
            'end'       => 'end',
            'save'      => 'write',
        ];
    }

    public function buildToggleEthPortCommands(string $ponPort, int $ontId, int $ethPort, bool $enable): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        $state = $enable ? 'unlock' : 'lock';
        return [
            'conf'     => 'configure terminal',
            'pon_mgmt' => "pon-onu-mng gpon-onu_{$clean}:{$ontId}",
            'eth'      => "interface eth eth_0/{$ethPort} state {$state}",
            'end'      => 'end',
            'save'     => 'write',
        ];
    }

    public function buildOnuDiagnosticsCommands(string $ponPort, int $ontId): array
    {
        $clean = $this->stripPonPrefix($ponPort);
        return [
            'detail' => "show gpon onu detail-info gpon-onu_{$clean}:{$ontId}",
            'optics' => "show pon power attenuation gpon-onu_{$clean}:{$ontId}",
            'fdb'    => "show mac gpon onu gpon-onu_{$clean}:{$ontId}",
        ];
    }

    public function parseOnuDiagnostics(array $raw, ?string $ontIdx = null): array
    {
        $macTable = [];
        foreach (explode("\n", $this->cleanAnsi($raw['fdb'] ?? '')) as $line) {
            if (preg_match('/([0-9a-fA-F\.]{14}|[0-9a-fA-F:]{17})\s+(\d+)/', $line, $m)) {
                $macTable[] = ['vlan' => $m[2], 'mac' => strtoupper($m[1]), 'port' => 'GPON'];
            }
        }
        $ethPorts = [];
        for ($i = 1; $i <= 4; $i++) {
            $ethPorts[] = ['port' => "eth_0/{$i}", 'index' => $i, 'admin' => 'up', 'link' => 'unknown'];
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
        return ['save' => 'write'];
    }

    public function buildRebootChassisCommands(): array
    {
        return ['reboot' => 'reload'];
    }

    protected function getBackupCommand(): string
    {
        return 'show running-config';
    }

    public function quickCliPresets(): array
    {
        return [
            'show card',
            'show gpon onu uncfg',
            'show gpon onu state',
            'show pon power onu-rx',
            'show processor',
            'show system-group',
            'write',
        ];
    }

    public function getMockOutput(string $command): string
    {
        return "ZTE Mock Output for: {$command}";
    }
}
