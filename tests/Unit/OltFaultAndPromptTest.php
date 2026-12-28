<?php

namespace Tests\Unit;

use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Services\AirtelFibreArchitecture;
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
}
