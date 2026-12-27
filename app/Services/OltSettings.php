<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Central access to OLT safety / automation switches stored in the `settings` table.
 * Every default is the SAFE choice (dry-run, automation off).
 */
class OltSettings
{
    public const GROUP = 'olt_automation';

    public static function defaults(): array
    {
        return [
            'olt_write_mode'                 => 'dry_run',
            'olt_allow_unverified_vendors'   => '0',
            'olt_cli_write_enabled'          => '0',
            'olt_remove_onu_on_subscriber_delete' => '1',
            'olt_removal_max_per_run'        => '10',
            'olt_alerts_enabled'             => '0',
            'olt_alert_pon_threshold'        => '3',
            'olt_alert_temp_c'               => '70',
            'olt_alert_cpu_pct'              => '90',
            'olt_alert_mem_pct'              => '92',
            'olt_alert_new_onu'              => '1',
            'olt_alert_failures_before_down' => '2',
            'olt_alert_reminder_minutes'     => '360',
        ];
    }

    public static function get(string $key): ?string
    {
        try {
            $value = Setting::where('key', $key)->value('value');
        } catch (\Throwable $e) {
            $value = null;
        }
        return $value ?? (self::defaults()[$key] ?? null);
    }

    public static function bool(string $key): bool
    {
        return in_array((string) self::get($key), ['1', 'true', 'yes', 'on'], true);
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    public static function set(string $key, $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => (string) $value, 'group' => self::GROUP]);
    }

    /** 'live' only when explicitly switched on; anything else is dry-run. */
    public static function writeMode(): string
    {
        return self::get('olt_write_mode') === 'live' ? 'live' : 'dry_run';
    }

    public static function isLive(): bool
    {
        return self::writeMode() === 'live';
    }
}
