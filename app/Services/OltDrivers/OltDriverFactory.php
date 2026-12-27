<?php

namespace App\Services\OltDrivers;

/**
 * Resolves the appropriate CLI driver implementation for an OLT vendor.
 */
class OltDriverFactory
{
    public static function forVendor(?string $vendor): OltDriverInterface
    {
        $v = strtolower(trim((string) $vendor));
        if (str_contains($v, 'huawei')) {
            return new HuaweiGponDriver();
        }
        if (str_contains($v, 'zte')) {
            return new ZteGponDriver();
        }
        if (str_contains($v, 'vsol') || str_contains($v, 'bdcom') || str_contains($v, 'fiberhome') || str_contains($v, 'cdata')) {
            return new VsolBdcomDriver();
        }
        return new NokiaIsamDriver();
    }
}
