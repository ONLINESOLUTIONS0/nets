<?php

namespace App\Services\OltDrivers;

/**
 * Shared parsing, serial formatting, and optical math utilities across OLT drivers.
 */
abstract class AbstractOltDriver implements OltDriverInterface
{
    protected function stripPonPrefix(string $ponPort): string
    {
        return \App\Services\OltCommandGuard::assertPonPort($ponPort);
    }

    protected function buildOntIndex(string $ponPort, ?int $ontId): string
    {
        $clean = $this->stripPonPrefix($ponPort);
        if ($ontId !== null) {
            \App\Services\OltCommandGuard::assertOntId($ontId);
        }
        return $ontId !== null ? "{$clean}/{$ontId}" : $clean;
    }

    protected function formatNokiaSerial(string $serial): string
    {
        $clean = \App\Services\OltCommandGuard::assertSerial($serial);
        if (strlen($clean) >= 8) {
            return substr($clean, 0, 4) . ':' . substr($clean, 4);
        }
        return $clean;
    }

    protected function cleanAnsi(string $raw): string
    {
        $raw = preg_replace('/\x1b\[[0-9;]*[a-zA-Z]/', '', $raw) ?? $raw;
        $raw = str_replace(["\r", "\x08"], '', $raw);
        $raw = preg_replace('/\[\d+D/', '', $raw) ?? $raw;
        // Strip Nokia ISAM CLI spinner sequences (e.g. "-\|/-\|/" or "-\|   ") without touching separator lines, path slashes, or negative dBm values
        return preg_replace('/^(?=[\\\\|\/-]*[\\\\|\/])(?![\\\\|\/-]*--)(?!\/\/|\\\\\\\\|\|\|)[\\\\|\/-]{2,}[ \t]*/m', '', $raw) ?? $raw;
    }

    protected function parseCpuValue(string $raw): ?string
    {
        if (preg_match('/nt\s+\S+\s+(\d+)\s+/i', $raw, $m)) return $m[1] . '%';
        if (preg_match('/cpu[- ]?(?:load|usage|utilization)\s*[:=]?\s*(\d+)\s*%?/i', $raw, $m)) return $m[1] . '%';
        if (preg_match('/5sec:\s*(\d+)%/i', $raw, $m)) return $m[1] . '%';
        if (preg_match('/(\d+)\s*%/i', $raw, $m)) return $m[1] . '%';
        return null;
    }

    protected function parseMemoryValue(string $raw): ?string
    {
        if (preg_match('/nt\s+\d+\s+\d+\s+(\d+)/i', $raw, $m)) return $m[1] . '%';
        if (preg_match('/used-pct\s*[:=]?\s*(\d+)/i', $raw, $m)) return $m[1] . '%';
        if (preg_match('/(?:memory|mem).*?(\d+)\s*%/i', $raw, $m)) return $m[1] . '%';
        return null;
    }

    protected function parseTempValue(string $raw): ?string
    {
        $clean = $this->cleanAnsi($raw);
        if (preg_match_all('/^(?:nt|lt:\d+\/\d+\/\d+)\s+\d+\s+(\d+)/im', $clean, $m) && !empty($m[1])) {
            $temps = array_map('intval', $m[1]);
            $valid = array_filter($temps, fn ($t) => $t >= 15 && $t <= 120);
            $val = !empty($valid) ? max($valid) : max($temps);
            return $val . '°C';
        }
        if (preg_match('/(?:temp|temperature)[^0-9]*?(\d{2,3})\s*(?:°?C|C\b)?/i', $clean, $m)) return $m[1] . '°C';
        return null;
    }

    protected function parseUptimeValue(string $raw): ?string
    {
        if (preg_match('/(?:up\s*time|uptime)\s*[:=]?\s*(\d+\s*(?:days?|d).*)/i', $raw, $m)) return trim($m[1]);
        if (preg_match('/up\s+(\d+\s*days?,\s*\d+:\d+)/i', $raw, $m)) return trim($m[1]);
        return null;
    }

    protected function parseField(string $raw, string $field): ?string
    {
        $clean = $this->cleanAnsi($raw);
        if (preg_match("/^\s*{$field}\s*[:=]?\s*(\S.*)$/im", $clean, $m)) {
            return trim($m[1], " \t\r\n\"'");
        }
        return null;
    }

    public function buildBackupCommands(): array
    {
        return ['backup' => $this->getBackupCommand()];
    }

    public function writeStatus(): string
    {
        return 'unverified';
    }

    public function unsupportedActions(): array
    {
        return [];
    }

    public function buildOntConfigReadCommand(string $ponPort, ?int $ontId): ?string
    {
        return null;
    }

    public function ontConfigPresence(string $raw, string $serial): string
    {
        return 'unknown';
    }

    public function parseOntAdminStates(string $raw): array
    {
        return [];
    }

    public function buildQosProfileListCommand(): ?string
    {
        return null;
    }

    public function parseQosProfiles(string $raw): array
    {
        return [];
    }

    public function buildConfigureTr069Commands(string $ponPort, ?int $ontId, int $vlan = 100, bool $enable = true): array
    {
        return [];
    }

    public function parseOntFdbMacs(string $raw): array
    {
        return [];
    }

    abstract protected function getBackupCommand(): string;
}
