<?php

namespace App\Services;

use App\Models\OltDiscoveredOnu;
use App\Models\OltOdb;
use App\Models\OltPort;
use Illuminate\Support\Collection;

/**
 * Models ABSNET two-stage GPON FTTH Optical Distribution Networks (ODN):
 * OLT PON Port (F1 Feeder) -> Primary Splitter / FDT (1:4 or 1:8)
 *   -> Output Leg (parent_port) / F2 Distribution -> FAT / FDB Box (1:8 or 1:16)
 *   -> Customer Drop Port (1..N) -> Subscriber ONT.
 */
class AirtelFibreArchitecture
{
    /** Typical ITU-T G.984 passive splitter insertion loss in dB. */
    public const SPLITTER_LOSS_DB = [
        '1:2'  => 3.8,
        '1:4'  => 7.4,
        '1:8'  => 10.8,
        '1:16' => 14.1,
        '1:32' => 17.5,
        '1:64' => 20.8,
    ];

    /** Allowance for F1/F2 fiber attenuation + 2-3 fusion splices / APC connectors. */
    public const PASSIVE_LINK_ALLOWANCE_DB = 2.0;

    /** Supported preset splitter ratios for both Primary and FAT levels. */
    public static function splitRatios(): array
    {
        return array_keys(self::SPLITTER_LOSS_DB);
    }

    /** Validation regex accepting standard or custom 1:N ratios (1..64 ports). */
    public static function ratioRegex(): string
    {
        return '/^1:([1-9]|[1-5][0-9]|6[0-4])$/';
    }

    /** Resolve final "1:N" splitter_type from either preset ratio or manual port count (1..64). */
    public static function resolveRatio(?string $ratio, ?int $manualPorts = null): string
    {
        if ($manualPorts !== null && $manualPorts >= 1 && $manualPorts <= 64) {
            return '1:' . $manualPorts;
        }
        $clean = trim((string) $ratio);
        if (preg_match(self::ratioRegex(), $clean)) {
            return $clean;
        }
        return '1:16';
    }

    /** Default vendor-aware PON interface name matching driver parsers. */
    public static function ponInterfaceName(?string $vendor, int $portNumber): string
    {
        $v = strtolower((string) $vendor);
        if (str_contains($v, 'huawei')) {
            return 'GPON 0/1/' . max(0, $portNumber - 1);
        }
        if (str_contains($v, 'zte')) {
            return "GPON 1/1/{$portNumber}";
        }
        if (str_contains($v, 'vsol') || str_contains($v, 'bdcom') || str_contains($v, 'fiberhome')) {
            return "GPON 0/{$portNumber}";
        }
        return "GPON 1/1/1/{$portNumber}";
    }

    /**
     * Quick Primary PON initialization presets (user-selectable dynamic ratios).
     */
    public static function presets(): array
    {
        return [
            '1:16' => [
                'label'           => '1:16 Primary per PON (16 primary ports — pairs cleanly with 1:8 FATs)',
                'primary_type'    => '1:16',
                'recommended_fat' => '1:8',
            ],
            '1:8' => [
                'label'           => '1:8 Primary per PON (8 primary ports — pairs cleanly with 1:16 FATs)',
                'primary_type'    => '1:8',
                'recommended_fat' => '1:16',
            ],
            '1:32' => [
                'label'           => '1:32 Primary per PON (32 primary ports — pairs cleanly with 1:4 FATs)',
                'primary_type'    => '1:32',
                'recommended_fat' => '1:4',
            ],
            '1:4' => [
                'label'           => '1:4 Primary per PON (4 primary ports — pairs cleanly with 1:16 / 1:32 FATs)',
                'primary_type'    => '1:4',
                'recommended_fat' => '1:16',
            ],
        ];
    }

    /**
     * Complementary FAT splitter size keeping PON capacity within <= 1:128:
     * 1:16 Primary -> 1:8 FAT, 1:8 Primary -> 1:16 FAT, 1:32 Primary -> 1:4 FAT.
     */
    public static function recommendedFatType(?string $primaryType): string
    {
        return match (trim((string) $primaryType)) {
            '1:2'   => '1:32',
            '1:4'   => '1:16',
            '1:8'   => '1:16',
            '1:16'  => '1:8',
            '1:32'  => '1:4',
            '1:64'  => '1:2',
            default => '1:8',
        };
    }

    public static function parseDbm(?string $raw): ?float
    {
        if (!$raw || strtoupper(trim($raw)) === 'N/A') {
            return null;
        }
        if (preg_match('/(-?\d+(?:\.\d+)?)/', $raw, $m)) {
            return (float) $m[1];
        }
        return null;
    }

    public static function ratioDenominator(string $splitterType): int
    {
        $parts = explode(':', trim($splitterType));
        return max(1, (int) ($parts[1] ?? 16));
    }

    public static function lossDb(string $splitterType): float
    {
        $key = trim($splitterType);
        if (isset(self::SPLITTER_LOSS_DB[$key])) {
            return self::SPLITTER_LOSS_DB[$key];
        }
        $denom = self::ratioDenominator($key);
        if ($denom <= 1) {
            return 0.5;
        }
        return round(10 * log10($denom) + 0.8, 1);
    }

    /**
     * Compute cascade optical split & expected Rx signal for a splitter (Primary or FAT).
     *
     * @return array{
     *   combined_split:int,grade:string,grade_label:string,tx_dbm:float,tx_estimated:bool,
     *   expected_loss_db:float,expected_rx_dbm:float,actual_avg_rx_dbm:?float,
     *   actual_worst_rx_dbm:?float,excess_loss_db:?float,high_loss:bool
     * }
     */
    public static function opticalBudget(OltOdb $odb, ?OltPort $port = null, ?Collection $onus = null): array
    {
        $port = $port ?? ($odb->relationLoaded('ponPort') ? $odb->ponPort : $odb->ponPort()->first());
        $parent = $odb->splitter_role === 'primary'
            ? null
            : ($odb->relationLoaded('parent') ? $odb->parent : $odb->parent()->first());

        $fatDenom = self::ratioDenominator((string) $odb->splitter_type);
        $priDenom = $parent ? self::ratioDenominator((string) $parent->splitter_type) : 1;
        $combinedSplit = $priDenom * $fatDenom;

        $grade = $combinedSplit <= 64 ? 'good' : ($combinedSplit <= 128 ? 'c_plus' : 'over');
        $gradeLabel = match ($grade) {
            'good'   => "1:{$combinedSplit} (ABSNET B+ Safe)",
            'c_plus' => "1:{$combinedSplit} (Class C+ Dense)",
            default  => "1:{$combinedSplit} (Over-budget)",
        };

        $parsedTx = $port ? self::parseDbm($port->tx_power) : null;
        $txEstimated = $parsedTx === null;
        $txDbm = $parsedTx ?? 4.0;

        $lossDb = self::lossDb((string) $odb->splitter_type)
            + ($parent ? self::lossDb((string) $parent->splitter_type) : 0.0)
            + self::PASSIVE_LINK_ALLOWANCE_DB;
        $expectedRx = round($txDbm - $lossDb, 1);

        $onuList = $onus ?? ($odb->relationLoaded('onus') ? $odb->onus : $odb->onus()->get());
        $rxSamples = $onuList->map(fn ($o) => $o instanceof OltDiscoveredOnu ? $o->rxDbm() : self::parseDbm($o->rx_power ?? null))
            ->filter(fn ($v) => $v !== null);

        $avgRx = $rxSamples->isNotEmpty() ? round((float) $rxSamples->avg(), 1) : null;
        $worstRx = $rxSamples->isNotEmpty() ? round((float) $rxSamples->min(), 1) : null;
        $excess = $avgRx !== null ? round($expectedRx - $avgRx, 1) : null;
        $highLoss = $excess !== null && ($excess >= 4.0 || $avgRx < -25.5);

        return [
            'combined_split'      => $combinedSplit,
            'grade'               => $grade,
            'grade_label'         => $gradeLabel,
            'tx_dbm'              => $txDbm,
            'tx_estimated'        => $txEstimated,
            'expected_loss_db'    => round($lossDb, 1),
            'expected_rx_dbm'     => $expectedRx,
            'actual_avg_rx_dbm'   => $avgRx,
            'actual_worst_rx_dbm' => $worstRx,
            'excess_loss_db'      => $excess,
            'high_loss'           => $highLoss,
        ];
    }

    /**
     * Evaluate whether a PON port's authorized ONUs constitute a whole-PON / F1 feeder outage.
     *
     * Excludes disabled and stale inactive ONUs and avoids false F1 feeder alarms when other ONUs
     * on the same PON port remain actively online (unless >= 80% with >= 4 ONUs are simultaneously down).
     *
     * @return array{down:Collection,total:int,count:int,online:int,gasp:int,los:int,is_power:bool,reason:string}|null
     */
    public static function summarizePonHealth(Collection $ponOnus, int $minDown = 2): ?array
    {
        $considered = $ponOnus->reject(
            fn ($o) => in_array((string) ($o->oper_status ?? ''), ['disabled', 'inactive'], true)
        );
        $onlineCnt = $considered->where('oper_status', 'online')->count();
        $down = $considered->whereIn('oper_status', ['los', 'power_fail']);
        $downCnt = $down->count();
        $activePop = $onlineCnt + $downCnt;

        if ($downCnt < max(2, $minDown) || $activePop < 2) {
            return null;
        }
        if ($onlineCnt > 0 && !($downCnt >= 4 && ($downCnt / $activePop) >= 0.8)) {
            return null;
        }

        $gasp = $down->where('oper_status', 'power_fail')->count();
        $los = $down->where('oper_status', 'los')->count();

        return [
            'down'     => $down,
            'total'    => $activePop,
            'count'    => $downCnt,
            'online'   => $onlineCnt,
            'gasp'     => $gasp,
            'los'      => $los,
            'is_power' => $gasp > $los,
            'reason'   => $gasp > $los ? 'Area Power Outage (Dying Gasp)' : 'F1 Feeder / Whole-PON Cut (Mass LOS)',
        ];
    }

    /**
     * Tiered ODN fault correlation: separates whole-PON feeder cuts (F1)
     * from single-FAT / primary-leg fiber cuts (F2), localized power outages, and degraded FATs.
     *
     * @return array{ponOutages:Collection, fatOutages:Collection, degradedFats:Collection}
     */
    public static function analyzeFaults(Collection $authorizedOnus): array
    {
        // 1) F1 / PON-level outages
        $ponOutages = $authorizedOnus
            ->groupBy(fn ($o) => $o->olt_id . '|' . $o->pon_port)
            ->map(function (Collection $allOnPon) {
                $summary = self::summarizePonHealth($allOnPon, 2);
                if (!$summary) {
                    return null;
                }
                $first = $summary['down']->first();
                $fatCount = $summary['down']->pluck('odb_id')->filter()->unique()->count();
                return [
                    'layer'       => 'F1 / PON Feeder',
                    'olt'         => $first->olt,
                    'olt_id'      => $first->olt_id,
                    'olt_name'    => optional($first->olt)->name ?? ('OLT #' . $first->olt_id),
                    'pon_port'    => $first->pon_port,
                    'total'       => $summary['total'],
                    'count'       => $summary['count'],
                    'gasp'        => $summary['gasp'],
                    'los'         => $summary['los'],
                    'fat_count'   => $fatCount,
                    'is_power'    => $summary['is_power'],
                    'reason'      => $summary['reason'],
                    'onus'        => $summary['down'],
                ];
            })
            ->filter()
            ->values();

        // 2) F2 / FAT-level isolated outages (>= 2 ONUs down on the same FAT box)
        $fatOutages = $authorizedOnus
            ->filter(fn ($o) => !empty($o->odb_id))
            ->groupBy('odb_id')
            ->map(function (Collection $allOnFat) {
                $down = $allOnFat->whereIn('oper_status', ['los', 'power_fail']);
                $total = $allOnFat->count();
                $downCnt = $down->count();
                if ($downCnt < 2) {
                    return null;
                }
                $odb = $allOnFat->first()->odb;
                if (!$odb) {
                    return null;
                }
                $odb->loadMissing(['olt', 'ponPort', 'parent']);
                $gasp = $down->where('oper_status', 'power_fail')->count();
                $los = $down->where('oper_status', 'los')->count();
                $primary = $odb->parent;
                return [
                    'layer'        => 'F2 / FAT Box',
                    'odb'          => $odb,
                    'olt'          => $odb->olt,
                    'pon_port'     => optional($odb->ponPort)->name ?: ($allOnFat->first()->pon_port ?? '—'),
                    'primary_name' => $primary ? $primary->name : null,
                    'primary_port' => $odb->parent_port,
                    'total'        => $total,
                    'count'        => $downCnt,
                    'gasp'         => $gasp,
                    'los'          => $los,
                    'is_power'     => $gasp > $los,
                    'reason'       => $gasp > $los
                        ? 'Local Power Failure at FAT'
                        : ($primary
                            ? "F2 Fiber / FAT Cut (Primary {$primary->name}" . ($odb->parent_port ? " Port {$odb->parent_port}" : '') . ')'
                            : 'FAT Splitter / F2 Drop Fault'),
                    'onus'         => $down,
                ];
            })
            ->filter()
            ->sortByDesc('count')
            ->values();

        // 3) Degraded FAT boxes where optical power averages >= 4 dB worse than ABSNET link budget or < -25.5 dBm
        $degradedFats = $authorizedOnus
            ->filter(fn ($o) => !empty($o->odb_id) && ($o->oper_status ?? 'online') === 'online')
            ->groupBy('odb_id')
            ->map(function (Collection $onlineOnFat) {
                $odb = $onlineOnFat->first()->odb;
                if (!$odb) {
                    return null;
                }
                $odb->loadMissing(['olt', 'ponPort', 'parent']);
                $budget = self::opticalBudget($odb, $odb->ponPort, $onlineOnFat);
                if (!$budget['high_loss']) {
                    return null;
                }
                return [
                    'odb'         => $odb,
                    'olt'         => $odb->olt,
                    'pon_port'    => optional($odb->ponPort)->name ?: ($onlineOnFat->first()->pon_port ?? '—'),
                    'primary'     => $odb->parent,
                    'onu_count'   => $onlineOnFat->count(),
                    'budget'      => $budget,
                ];
            })
            ->filter()
            ->sortBy(fn ($r) => $r['budget']['actual_avg_rx_dbm'] ?? 0)
            ->values();

        return compact('ponOutages', 'fatOutages', 'degradedFats');
    }
}
