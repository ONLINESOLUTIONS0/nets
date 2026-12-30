<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class MobileAppThemeService
{
    public const VALID_APPS = ['customer', 'engineer'];

    public const VALID_MODES = ['user_choice', 'light', 'dark'];

    /**
     * Curated color palettes selectable with one click from the Admin Panel.
     */
    public static function presets(): array
    {
        return [
            'ocean_cobalt' => [
                'id' => 'ocean_cobalt',
                'name' => 'Ocean Cobalt',
                'description' => 'Default Customer Crisp Cobalt & Sky',
                'primary_color' => '#2563EB',
                'secondary_color' => '#0EA5E9',
                'accent_deep_color' => '#1D4ED8',
                'teal_color' => '#0D9488',
                'hero_start' => '#0F172A',
                'hero_mid' => '#162C51',
                'hero_end' => '#0D4F6B',
                'light_bg' => '#F5F7FA',
                'dark_bg' => '#0A0F1A',
                'default_mode' => 'user_choice',
            ],
            'stripe_indigo' => [
                'id' => 'stripe_indigo',
                'name' => 'Stripe Indigo',
                'description' => 'Default Field Engineer Indigo & Pearl',
                'primary_color' => '#4F46E5',
                'secondary_color' => '#0284C7',
                'accent_deep_color' => '#4338CA',
                'teal_color' => '#7C3AED',
                'hero_start' => '#1E1B4B',
                'hero_mid' => '#312E81',
                'hero_end' => '#4338CA',
                'light_bg' => '#F6F8FB',
                'dark_bg' => '#09090B',
                'default_mode' => 'user_choice',
            ],
            'airtel_crimson' => [
                'id' => 'airtel_crimson',
                'name' => 'Airtel Crimson',
                'description' => 'Bold Telecom Red & Obsidian Header',
                'primary_color' => '#DC2626',
                'secondary_color' => '#E11D48',
                'accent_deep_color' => '#B91C1C',
                'teal_color' => '#F97316',
                'hero_start' => '#1F070B',
                'hero_mid' => '#5C0F1C',
                'hero_end' => '#991B1B',
                'light_bg' => '#FFF7F7',
                'dark_bg' => '#140709',
                'default_mode' => 'user_choice',
            ],
            'emerald_fiber' => [
                'id' => 'emerald_fiber',
                'name' => 'Emerald Fiber',
                'description' => 'Fresh Gigabit Green & Forest Header',
                'primary_color' => '#059669',
                'secondary_color' => '#10B981',
                'accent_deep_color' => '#047857',
                'teal_color' => '#0D9488',
                'hero_start' => '#041D15',
                'hero_mid' => '#064E3B',
                'hero_end' => '#0F766E',
                'light_bg' => '#F3FAF7',
                'dark_bg' => '#06130F',
                'default_mode' => 'user_choice',
            ],
            'sunset_saffron' => [
                'id' => 'sunset_saffron',
                'name' => 'Sunset Saffron',
                'description' => 'Vibrant Orange & Warm Amber Accent',
                'primary_color' => '#EA580C',
                'secondary_color' => '#F59E0B',
                'accent_deep_color' => '#C2410C',
                'teal_color' => '#D97706',
                'hero_start' => '#230F05',
                'hero_mid' => '#5A230B',
                'hero_end' => '#9A3412',
                'light_bg' => '#FFFBF5',
                'dark_bg' => '#170C05',
                'default_mode' => 'user_choice',
            ],
            'royal_violet' => [
                'id' => 'royal_violet',
                'name' => 'Royal Amethyst',
                'description' => 'Premium Purple & Magenta Accent',
                'primary_color' => '#7C3AED',
                'secondary_color' => '#EC4899',
                'accent_deep_color' => '#5B21B6',
                'teal_color' => '#6366F1',
                'hero_start' => '#190B2E',
                'hero_mid' => '#3B1670',
                'hero_end' => '#5B21B6',
                'light_bg' => '#FAF7FF',
                'dark_bg' => '#0E071A',
                'default_mode' => 'user_choice',
            ],
            'midnight_gold' => [
                'id' => 'midnight_gold',
                'name' => 'Midnight Gold',
                'description' => 'Executive Slate Onyx & Gold Accent',
                'primary_color' => '#D97706',
                'secondary_color' => '#38BDF8',
                'accent_deep_color' => '#B45309',
                'teal_color' => '#0EA5E9',
                'hero_start' => '#090D16',
                'hero_mid' => '#172033',
                'hero_end' => '#292524',
                'light_bg' => '#F8FAFC',
                'dark_bg' => '#070A10',
                'default_mode' => 'user_choice',
            ],
        ];
    }

    public static function defaultTheme(string $app): array
    {
        $normApp = in_array($app, self::VALID_APPS, true) ? $app : 'customer';
        $presets = self::presets();
        $base = $normApp === 'engineer' ? $presets['stripe_indigo'] : $presets['ocean_cobalt'];

        return [
            'app' => $normApp,
            'preset' => $base['id'],
            'primary_color' => $base['primary_color'],
            'secondary_color' => $base['secondary_color'],
            'accent_deep_color' => $base['accent_deep_color'],
            'teal_color' => $base['teal_color'],
            'hero_start' => $base['hero_start'],
            'hero_mid' => $base['hero_mid'],
            'hero_end' => $base['hero_end'],
            'light_bg' => $base['light_bg'],
            'dark_bg' => $base['dark_bg'],
            'default_mode' => 'user_choice',
            'version' => 1,
            'updated_at' => null,
        ];
    }

    public static function normalizeHex(?string $raw, string $fallback): string
    {
        $val = strtoupper(trim((string) $raw));
        if (preg_match('/^#[0-9A-F]{6}$/', $val)) {
            return $val;
        }
        return strtoupper($fallback);
    }

    public static function getTheme(string $app): array
    {
        $normApp = in_array($app, self::VALID_APPS, true) ? $app : 'customer';
        $cacheKey = "mobile_app_theme:{$normApp}";

        $resolver = function () use ($normApp): array {
            $defaults = self::defaultTheme($normApp);
            try {
                $rawJson = Setting::where('group', 'mobile_app_theme')
                    ->where('key', "{$normApp}_theme_json")
                    ->value('value');
                $decoded = is_string($rawJson) && $rawJson !== '' ? json_decode($rawJson, true) : null;
                if (!is_array($decoded)) {
                    return $defaults;
                }

                $mode = strtolower(trim((string) ($decoded['default_mode'] ?? $defaults['default_mode'])));
                if (!in_array($mode, self::VALID_MODES, true)) {
                    $mode = 'user_choice';
                }

                return [
                    'app' => $normApp,
                    'preset' => trim((string) ($decoded['preset'] ?? $defaults['preset'])) ?: 'custom',
                    'primary_color' => self::normalizeHex($decoded['primary_color'] ?? null, $defaults['primary_color']),
                    'secondary_color' => self::normalizeHex($decoded['secondary_color'] ?? null, $defaults['secondary_color']),
                    'accent_deep_color' => self::normalizeHex($decoded['accent_deep_color'] ?? null, $defaults['accent_deep_color']),
                    'teal_color' => self::normalizeHex($decoded['teal_color'] ?? null, $defaults['teal_color']),
                    'hero_start' => self::normalizeHex($decoded['hero_start'] ?? null, $defaults['hero_start']),
                    'hero_mid' => self::normalizeHex($decoded['hero_mid'] ?? null, $defaults['hero_mid']),
                    'hero_end' => self::normalizeHex($decoded['hero_end'] ?? null, $defaults['hero_end']),
                    'light_bg' => self::normalizeHex($decoded['light_bg'] ?? null, $defaults['light_bg']),
                    'dark_bg' => self::normalizeHex($decoded['dark_bg'] ?? null, $defaults['dark_bg']),
                    'default_mode' => $mode,
                    'version' => max(1, (int) ($decoded['version'] ?? 1)),
                    'updated_at' => $decoded['updated_at'] ?? null,
                ];
            } catch (\Throwable $e) {
                return $defaults;
            }
        };

        if (app()->runningUnitTests()) {
            return $resolver();
        }

        return Cache::remember($cacheKey, 3600, $resolver);
    }

    public static function saveTheme(string $app, array $input): array
    {
        $normApp = in_array($app, self::VALID_APPS, true) ? $app : 'customer';
        $current = self::getTheme($normApp);
        $defaults = self::defaultTheme($normApp);
        $presets = self::presets();

        $presetKey = trim((string) ($input['preset'] ?? $current['preset']));
        $presetBase = ($presetKey !== '' && isset($presets[$presetKey])) ? $presets[$presetKey] : $defaults;
        if ($presetKey === '') {
            $presetKey = 'custom';
        }

        $mode = strtolower(trim((string) ($input['default_mode'] ?? $current['default_mode'])));
        if (!in_array($mode, self::VALID_MODES, true)) {
            $mode = 'user_choice';
        }

        $clean = [
            'app' => $normApp,
            'preset' => $presetKey,
            'primary_color' => self::normalizeHex($input['primary_color'] ?? null, $presetBase['primary_color']),
            'secondary_color' => self::normalizeHex($input['secondary_color'] ?? null, $presetBase['secondary_color']),
            'accent_deep_color' => self::normalizeHex($input['accent_deep_color'] ?? null, $presetBase['accent_deep_color']),
            'teal_color' => self::normalizeHex($input['teal_color'] ?? null, $presetBase['teal_color']),
            'hero_start' => self::normalizeHex($input['hero_start'] ?? null, $presetBase['hero_start']),
            'hero_mid' => self::normalizeHex($input['hero_mid'] ?? null, $presetBase['hero_mid']),
            'hero_end' => self::normalizeHex($input['hero_end'] ?? null, $presetBase['hero_end']),
            'light_bg' => self::normalizeHex($input['light_bg'] ?? null, $presetBase['light_bg']),
            'dark_bg' => self::normalizeHex($input['dark_bg'] ?? null, $presetBase['dark_bg']),
            'default_mode' => $mode,
            'version' => ((int) ($current['version'] ?? 1)) + 1,
            'updated_at' => now()->toIso8601String(),
        ];

        Setting::updateOrCreate(
            ['key' => "{$normApp}_theme_json"],
            ['value' => json_encode($clean), 'group' => 'mobile_app_theme']
        );
        Cache::forget("mobile_app_theme:{$normApp}");

        return $clean;
    }

    public static function resetTheme(string $app): array
    {
        $normApp = in_array($app, self::VALID_APPS, true) ? $app : 'customer';
        return self::saveTheme($normApp, self::defaultTheme($normApp));
    }
}
