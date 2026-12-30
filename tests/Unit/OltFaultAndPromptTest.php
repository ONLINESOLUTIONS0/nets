<?php

namespace Tests\Unit;

use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Services\AirtelFibreArchitecture;
use App\Services\BuiltinAcsService;
use App\Services\OltCommandGuard;
use App\Services\OltDrivers\NokiaIsamDriver;
use App\Services\OltService;
use Tests\TestCase;

class OltFaultAndPromptTest extends TestCase
{
    private function makeOnu(string $ponPort, string $operStatus, int $oltId = 1, ?int $odbId = null): OltDiscoveredOnu
    {
        $olt = new Olt(['name' => 'pulwama']);
        $olt->id = $oltId;

        $onu = new OltDiscoveredOnu([
            'olt_id'      => $oltId,
            'pon_port'    => $ponPort,
            'status'      => 'authorized',
            'oper_status' => $operStatus,
            'odb_id'      => $odbId,
        ]);
        $onu->setRelation('olt', $olt);
        return $onu;
    }

    public function test_does_not_flag_pon_outage_when_other_onus_on_same_pon_are_online(): void
    {
        $onus = collect([
            // Mirrors live GPON 1/1/1/1: 4 online, 3 power_fail, 1 los, 4 inactive
            $this->makeOnu('GPON 1/1/1/1', 'online'),
            $this->makeOnu('GPON 1/1/1/1', 'online'),
            $this->makeOnu('GPON 1/1/1/1', 'online'),
            $this->makeOnu('GPON 1/1/1/1', 'online'),
            $this->makeOnu('GPON 1/1/1/1', 'power_fail'),
            $this->makeOnu('GPON 1/1/1/1', 'power_fail'),
            $this->makeOnu('GPON 1/1/1/1', 'power_fail'),
            $this->makeOnu('GPON 1/1/1/1', 'los'),
            $this->makeOnu('GPON 1/1/1/1', 'inactive'),
            $this->makeOnu('GPON 1/1/1/1', 'inactive'),
            // Mirrors live GPON 1/1/1/2: 2 online, 2 power_fail
            $this->makeOnu('GPON 1/1/1/2', 'online'),
            $this->makeOnu('GPON 1/1/1/2', 'online'),
            $this->makeOnu('GPON 1/1/1/2', 'power_fail'),
            $this->makeOnu('GPON 1/1/1/2', 'power_fail'),
        ]);

        $faults = AirtelFibreArchitecture::analyzeFaults($onus);
        $this->assertCount(0, $faults['ponOutages']);
    }

    public function test_flags_whole_pon_outage_when_zero_onus_online_or_mass_collapse(): void
    {
        $onus = collect([
            // True F1 fiber cut: 3 los, 0 online, 1 inactive
            $this->makeOnu('GPON 1/1/1/3', 'los'),
            $this->makeOnu('GPON 1/1/1/3', 'los'),
            $this->makeOnu('GPON 1/1/1/3', 'los'),
            $this->makeOnu('GPON 1/1/1/3', 'inactive'),
            // Large PON mass power outage (4/5 = 80%)
            $this->makeOnu('GPON 1/1/1/4', 'power_fail'),
            $this->makeOnu('GPON 1/1/1/4', 'power_fail'),
            $this->makeOnu('GPON 1/1/1/4', 'power_fail'),
            $this->makeOnu('GPON 1/1/1/4', 'power_fail'),
            $this->makeOnu('GPON 1/1/1/4', 'online'),
        ]);

        $faults = AirtelFibreArchitecture::analyzeFaults($onus);
        $this->assertCount(2, $faults['ponOutages']);
        $this->assertSame('GPON 1/1/1/3', $faults['ponOutages'][0]['pon_port']);
        $this->assertSame(3, $faults['ponOutages'][0]['total']);
        $this->assertSame('GPON 1/1/1/4', $faults['ponOutages'][1]['pon_port']);
    }

    public function test_nokia_and_multivendor_prompts_match_prompt_regex(): void
    {
        $this->assertSame(1, preg_match(OltService::PROMPT_REGEX, "banner\r\nleg:isadmin># "));
        $this->assertSame(1, preg_match(OltService::PROMPT_REGEX, "env\r\nleg:isadmin>environment# "));
        $this->assertSame(1, preg_match(OltService::PROMPT_REGEX, "MA5800(config)#"));
        $this->assertSame(1, preg_match(OltService::PROMPT_REGEX, "ZXAN(config)# "));
        $this->assertSame(0, preg_match(OltService::PROMPT_REGEX, "================================================================"));
        $this->assertSame([], (new NokiaIsamDriver())->paginationDisableCommands());

        $combinedTelnetPattern = '/(Login incorrect|Authentication failed|Permission denied|invalid password|' . substr(OltService::PROMPT_REGEX, 1, -2) . ')/im';
        $this->assertSame(1, preg_match($combinedTelnetPattern, "\r\nLogin incorrect\r\nlogin: "));
        $this->assertSame(1, preg_match($combinedTelnetPattern, "typ:isadmin># "));
    }

    public function test_nokia_tr069_omci_commands_for_vlan_100_and_guard_risk(): void
    {
        $driver = new NokiaIsamDriver();

        $authWithTr069 = $driver->buildAuthorizeCommands('GPON 1/1/1/1', 12, 'ALCLB2D1DB1D', [
            'vlan'          => 4002,
            'tr069_enabled' => true,
            'tr069_vlan'    => 100,
        ]);
        $this->assertSame(
            'configure bridge port 1/1/1/1/12/14/1 vlan-id 100 tag single-tagged',
            $authWithTr069['tr069_br_vlan'] ?? null
        );
        $this->assertSame(
            'configure interface port vlan-port:1/1/1/1/12/14/1:100 admin-up',
            $authWithTr069['tr069_vp'] ?? null
        );
        $this->assertSame(
            'configure tr069serv ont 1/1/1/1/12/14/1 admin-state down',
            $authWithTr069['tr069_reset'] ?? null
        );
        $this->assertSame(
            'configure tr069serv ont 1/1/1/1/12/14/1 vlan 100 pbit 0 admin-state up',
            $authWithTr069['tr069_serv'] ?? null
        );
        $this->assertSame(
            'configure interface port vlan-port:1/1/1/1/12/14/1:4002 admin-up',
            $authWithTr069['vp_user'] ?? null
        );
        $authKeys = array_keys($authWithTr069);
        $this->assertLessThan(array_search('br_vlan', $authKeys, true), array_search('qos_shaper', $authKeys, true));
        $this->assertLessThan(array_search('br_vlan', $authKeys, true), array_search('qos_up', $authKeys, true));
        $this->assertSame('exit all', end($authWithTr069));

        $authWithoutTr069 = $driver->buildAuthorizeCommands('GPON 1/1/1/1', 12, 'ALCLB2D1DB1D', [
            'vlan' => 4002,
        ]);
        $this->assertArrayNotHasKey('tr069_serv', $authWithoutTr069);

        $enableCmds = $driver->buildConfigureTr069Commands('GPON 1/1/1/2', 5, 100, true);
        $this->assertSame([
            'tr069_br_vlan' => 'configure bridge port 1/1/1/2/5/14/1 vlan-id 100 tag single-tagged',
            'tr069_vp'      => 'configure interface port vlan-port:1/1/1/2/5/14/1:100 admin-up',
            'tr069_reset'   => 'configure tr069serv ont 1/1/1/2/5/14/1 admin-state down',
            'tr069_serv'    => 'configure tr069serv ont 1/1/1/2/5/14/1 vlan 100 pbit 0 admin-state up',
            'save'          => 'exit all',
        ], $enableCmds);
        $this->assertSame('write', OltCommandGuard::batchRisk($enableCmds));

        $disableCmds = $driver->buildConfigureTr069Commands('GPON 1/1/1/2', 5, 100, false);
        $this->assertSame([
            'tr069_serv' => 'configure tr069serv ont 1/1/1/2/5/14/1 admin-state down',
            'save'       => 'exit all',
        ], $disableCmds);
        $this->assertSame('write', OltCommandGuard::batchRisk($disableCmds));
        $this->assertSame([], $driver->buildConfigureTr069Commands('GPON 1/1/1/2', null, 100, true));

        $this->assertSame(
            ['reboot' => 'admin equipment ont interface 1/1/1/3/1 reboot with-active-image'],
            $driver->buildRebootOntCommands('GPON 1/1/1/3', 1, 'ALCLB4283DFA')
        );
    }

    public function test_nokia_optics_parser_preserves_olt_rx_when_ont_side_rx_is_unknown(): void
    {
        $driver = new NokiaIsamDriver();
        $raw = implode("\n", [
            '1/1/1/1/1     unknown         unknown         unknown         unknown     unknown         invalid',
            '1/1/1/1/18    unknown         unknown         unknown         unknown     unknown         -23.7',
            '1/1/1/1/4     -19.100         2.500           39.301          3.24        7104.0          -23.0',
        ]);
        $parsed = $driver->parseOntOptics($raw);

        $this->assertArrayNotHasKey('1/1/1/1/1', $parsed);
        $this->assertSame('N/A', $parsed['1/1/1/1/18']['rx_power'] ?? null);
        $this->assertSame('-23.7 dBm', $parsed['1/1/1/1/18']['olt_rx_power'] ?? null);
        $this->assertSame('-19.100 dBm', $parsed['1/1/1/1/4']['rx_power'] ?? null);
        $this->assertSame('-23.0 dBm', $parsed['1/1/1/1/4']['olt_rx_power'] ?? null);
    }

    public function test_builtin_acs_extracts_customer_wan_mac_over_tr069_vlan100_mac(): void
    {
        $this->assertNull(BuiltinAcsService::normalizeMac('249493'));
        $this->assertNull(BuiltinAcsService::normalizeMac('00:00:00:00:00:00'));
        $this->assertSame('AC:37:28:71:FA:44', BuiltinAcsService::normalizeMac('ac-37-28-71-fa-44'));

        $acs = new BuiltinAcsService();
        $id = $acs->extractNetworkIdentity([
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.WANIPConnection.1.ExternalIPAddress' => '10.100.100.247',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.4.WANIPConnection.1.MACAddress'        => 'ac:37:28:71:fa:47',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.ExternalIPAddress' => '192.168.66.217',
            'InternetGatewayDevice.WANDevice.1.WANConnectionDevice.1.WANIPConnection.1.MACAddress'        => 'ac:37:28:71:fa:44',
        ]);

        $this->assertSame('AC:37:28:71:FA:44', $id['best_mac']);
        $this->assertSame('192.168.66.217', $id['ips'][0] ?? null);
        $this->assertContains('AC:37:28:71:FA:47', $id['macs']);
    }

    public function test_nokia_fdb_parser_extracts_customer_and_mgmt_macs_ignoring_uplink(): void
    {
        $driver = new NokiaIsamDriver();
        $raw = implode("\n", [
            'port               |vlan-id          |mac              |fdb-id           |status |vmac',
            'nt:xfp:1            4002              18:fd:74:7e:de:44 4002              learned 00:00:00:00:00:00',
            '1/1/1/1/4/14/1      100               4c:06:17:8a:a0:57 100               learned 00:00:00:00:00:00',
            '1/1/1/1/4/14/1      4002              4c:06:17:8a:a0:54 4002              learned 00:00:00:00:00:00',
            '1/1/1/3/3/14/1      4002              b8:19:04:d9:9e:f6 4002              learned 00:00:00:00:00:00',
        ]);

        $fdb = $driver->parseOntFdbMacs($raw);
        $this->assertArrayHasKey('1/1/1/1/4', $fdb);
        $this->assertCount(2, $fdb['1/1/1/1/4']);
        $this->assertSame(100, $fdb['1/1/1/1/4'][0]['vlan']);
        $this->assertSame('4C:06:17:8A:A0:57', $fdb['1/1/1/1/4'][0]['mac']);
        $this->assertSame(4002, $fdb['1/1/1/1/4'][1]['vlan']);
        $this->assertSame('4C:06:17:8A:A0:54', $fdb['1/1/1/1/4'][1]['mac']);
        $this->assertSame('B8:19:04:D9:9E:F6', $fdb['1/1/1/3/3'][0]['mac'] ?? null);
        $this->assertCount(2, $fdb);
    }

    public function test_nokia_unprovisioned_parser_handles_spinner_prefix_and_whitespace_rows(): void
    {
        $driver = new NokiaIsamDriver();

        $raw = implode("\n", [
            'alarm-idx |gpon-index   |sernum      |subscriber-locid                                                                                 |actual-us-rate',
            '----------|-------------|------------|-------------------------------------------------------------------------------------------------|--------------',
            '-\|/-\|/-\|/-\|/-\|/-\|/-\|/-\|/-\|/-\|/-\| 44         1/1/1/1       ALCLFBCDE554 DEFAULT                                                                                           1.25g         ',
            '44         1/1/1/1       ALCLFBCDE554 DEFAULT                                                                                           1.25g         ',
            'unprovision-onu count : 1',
        ]);

        $parsed = $driver->parseDiscoveredOnus($raw);
        $this->assertCount(1, $parsed);
        $this->assertSame('GPON 1/1/1/1', $parsed[0]['pon_port']);
        $this->assertSame('ALCLFBCDE554', $parsed[0]['serial_number']);
        $this->assertSame('ALCL', $parsed[0]['vendor']);

        $pipeRaw = implode("\n", [
            '44 | 1/1/1/2 | ALCL:B2D1DB1D | DEFAULT | 1.25g',
            '1/1/1/3 | HWTC93220D3E | G-2425G-A',
        ]);
        $pipeParsed = $driver->parseDiscoveredOnus($pipeRaw);
        $this->assertCount(2, $pipeParsed);
        $this->assertSame('GPON 1/1/1/2', $pipeParsed[0]['pon_port']);
        $this->assertSame('ALCLB2D1DB1D', $pipeParsed[0]['serial_number']);
        $this->assertSame('ALCL', $pipeParsed[0]['vendor']);
        $this->assertSame('GPON 1/1/1/3', $pipeParsed[1]['pon_port']);
        $this->assertSame('HWTC93220D3E', $pipeParsed[1]['serial_number']);
        $this->assertSame('HWTC', $pipeParsed[1]['vendor']);
        $this->assertSame('N/A', $pipeParsed[1]['signal_strength']);

        $cleanAnsi = new \ReflectionMethod($driver, 'cleanAnsi');
        $cleanAnsi->setAccessible(true);
        $cleaned = $cleanAnsi->invoke(
            $driver,
            "----------|-------------\n-\\|   ont-ploam-diff-reach : no\n-19.100 dBm"
        );
        $this->assertSame(
            "----------|-------------\nont-ploam-diff-reach : no\n-19.100 dBm",
            $cleaned
        );
    }
}
