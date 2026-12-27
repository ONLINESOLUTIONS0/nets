<?php

namespace App\Services;

/**
 * Validates and classifies raw OLT CLI lines before they are ever sent to hardware.
 */
class OltCommandGuard
{
    /** Commands that only enter/leave a CLI mode and change nothing by themselves. */
    private const NEUTRAL = '/^(config|configure terminal|conf t|enable|end|exit|quit|return|terminal length \d+|scroll \d+|environment mode \w+|interface [\w\-\/:_ ]+|pon-onu-mng [\w\-\/:_]+|undo smart|mmi-mode \w+)$/i';

    private const READ_PREFIX = '/^(show|info|display|ping|traceroute|list|more)\b/i';

    private const DANGER = '/(\breboot\b|\breload\b|\berase\b|\bformat\b|\bfactory\b|\brestore\b|\bdelete\b|\badmin\s+software-mngt\b|\bundo\s+ont\s+delete\b|\bno\s+onu\b|\bno\s+ont\b|\bont\s+no\s+interface\b|\bno\s+interface\b|\bno\s+slot\b|\bshutdown\b|\bdeactivate\b|\bunprovision|\bdeprovision|\breset\b|\bclear\b|\bflash\b|\bdisable\s+all\b)/i';

    /**
     * Returns the trimmed command, or null if it contains anything that could smuggle in
     * extra commands (control chars, newlines, '?' help trigger) or is absurdly long.
     */
    public static function sanitize(string $command): ?string
    {
        $cmd = trim($command);
        if ($cmd === '' || strlen($cmd) > 500) {
            return null;
        }
        if (preg_match('/[\x00-\x1F\x7F?]/', $cmd)) {
            return null;
        }
        return $cmd;
    }

    /** Write commands may not use shell-style chaining tokens at all. */
    public static function hasChaining(string $command): bool
    {
        return (bool) preg_match('/(;|&&|\|\||\||`|\$\()/', $command);
    }

    /** read | write | danger */
    public static function classify(string $command): string
    {
        $cmd = trim($command);
        if (preg_match(self::NEUTRAL, $cmd)) {
            return 'read';
        }
        if (preg_match(self::DANGER, $cmd) && !preg_match(self::READ_PREFIX, $cmd)) {
            return 'danger';
        }
        if (preg_match(self::READ_PREFIX, $cmd)) {
            return 'read';
        }
        return 'write';
    }

    /** Highest risk level across a batch. */
    public static function batchRisk(array $commands): string
    {
        $rank = ['read' => 0, 'write' => 1, 'danger' => 2];
        $risk = 'read';
        foreach ($commands as $cmd) {
            $c = self::classify((string) $cmd);
            if ($rank[$c] > $rank[$risk]) {
                $risk = $c;
            }
        }
        return $risk;
    }

    /**
     * Inspect CLI output of write commands for error markers.
     *
     * @param array $ignoreKeys command keys whose failure must not abort the whole operation (e.g. "save")
     * @return array{error: ?string, warnings: array}
     */
    public static function detectErrors(array $commands, array $outputs, array $ignoreKeys = ['save']): array
    {
        $pattern = '/(invalid token|^\s*error\s*:|syntax error|unknown command|unrecognized|invalid (?:input|command|parameter|argument)|incomplete command|% ?(?:invalid|unknown|incomplete)|command failed|\bfailure\b\s*:|not allowed|permission denied|does not exist|already exists|in use)/im';
        $errors = [];
        $warnings = [];
        foreach ($commands as $key => $cmd) {
            $out = (string) ($outputs[$key] ?? '');
            $out = preg_replace('/\x1b\[[0-9;]*[a-zA-Z]/', '', $out) ?? $out;
            // strip the echoed command line so a command containing e.g. "exists" never self-triggers
            $out = str_replace($cmd, '', $out);
            if (preg_match($pattern, $out, $m)) {
                $snippet = trim(preg_replace('/\s+/', ' ', substr($out, max(0, strpos($out, $m[0]) - 10), 140)));
                if (in_array((string) $key, $ignoreKeys, true)) {
                    $warnings[] = "'{$cmd}' reported: {$snippet}";
                } else {
                    $errors[] = "'{$cmd}' → {$snippet}";
                }
            }
        }
        return ['error' => $errors ? implode(' | ', $errors) : null, 'warnings' => $warnings];
    }

    public static function assertPonPort(string $ponPort): string
    {
        $clean = trim((string) preg_replace('/^(GPON|EPON|XG-PON|XGS-PON)\s+/i', '', trim($ponPort)));
        if (!preg_match('/^\d+(\/\d+){1,4}$/', $clean)) {
            throw new \InvalidArgumentException("Invalid PON port identifier '{$ponPort}'.");
        }
        return $clean;
    }

    public static function assertSerial(string $serial): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $serial));
        if (!preg_match('/^[A-Z0-9]{12}$/', $clean) && !preg_match('/^[A-Z0-9]{8,16}$/', $clean)) {
            throw new \InvalidArgumentException("Invalid ONU serial number '{$serial}'.");
        }
        return $clean;
    }

    public static function assertOntId(?int $ontId): int
    {
        if ($ontId === null || $ontId < 1 || $ontId > 255) {
            throw new \InvalidArgumentException('This ONU has no valid ONT ID on the OLT yet.');
        }
        return $ontId;
    }
}
