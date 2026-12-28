<?php

namespace Tests\Unit;

use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Services\AirtelFibreArchitecture;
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
        $this->assertSame('admin save', end($authWithTr069));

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
            'save'          => 'admin save',
        ], $enableCmds);
        $this->assertSame('write', OltCommandGuard::batchRisk($enableCmds));

        $disableCmds = $driver->buildConfigureTr069Commands('GPON 1/1/1/2', 5, 100, false);
        $this->assertSame([
            'tr069_serv' => 'configure tr069serv ont 1/1/1/2/5/14/1 admin-state down',
            'save'       => 'admin save',
        ], $disableCmds);
        $this->assertSame('write', OltCommandGuard::batchRisk($disableCmds));
        $this->assertSame([], $driver->buildConfigureTr069Commands('GPON 1/1/1/2', null, 100, true));

        $this->assertSame(
            ['reboot' => 'admin equipment ont interface 1/1/1/3/1 reboot with-active-image'],
            $driver->buildRebootOntCommands('GPON 1/1/1/3', 1, 'ALCLB4283DFA')
        );
    }
}
