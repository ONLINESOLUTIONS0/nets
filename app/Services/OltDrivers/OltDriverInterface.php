<?php

namespace App\Services\OltDrivers;

/**
 * Contract for vendor-specific GPON/EPON OLT CLI command builders and parsers.
 */
interface OltDriverInterface
{
    public function vendorKey(): string;

    /** @return string[] */
    public function paginationDisableCommands(): array;

    /** @return array<string, string> */
    public function getTelemetryCommands(): array;

    /** @return array<string, string> */
    public function getSyncBundleCommands(): array;

    public function parseTelemetry(array $raw, ?string $hardwareModel = null): array;

    public function parseSlots(string $raw): array;

    public function parsePonPorts(string $raw): array;

    public function parseOntInterfaces(string $raw): array;

    public function parseOntOptics(string $raw): array;

    public function parseDiscoveredOnus(string $raw): array;

    public function parseOntAlarms(string $raw): array;

    public function parseOntVlans(string $raw): array;

    /** @return array<string, list<array{port: string, vlan: int, mac: string}>> ont_idx => learned FDB entries */
    public function parseOntFdbMacs(string $raw): array;

    /** @return array<string, string> */
    public function buildAuthorizeCommands(string $ponPort, int $ontId, string $serial, array $options = []): array;

    /** @return array<string, string> */
    public function buildDeauthorizeCommands(string $ponPort, ?int $ontId, string $serial): array;

    /** @return array<string, string> */
    public function buildRebootOntCommands(string $ponPort, ?int $ontId, string $serial): array;

    /** @return array<string, string> */
    public function buildFactoryResetCommands(string $ponPort, ?int $ontId, string $serial): array;

    /** @return array<string, string> */
    public function buildToggleAdminCommands(string $ponPort, ?int $ontId, bool $enable, string $serial): array;

    /** @return array<string, string> */
    public function buildChangeVlanCommands(string $ponPort, ?int $ontId, int $vlan, string $connectionMode = 'Route', ?int $oldVlan = null): array;

    /** @return array<string, string> */
    public function buildConfigureTr069Commands(string $ponPort, ?int $ontId, int $vlan = 100, bool $enable = true): array;

    /** @return array<string, string> */
    public function buildChangeProfileCommands(string $ponPort, ?int $ontId, string $downProfile, string $upProfile): array;

    /** @return array<string, string> */
    public function buildToggleEthPortCommands(string $ponPort, int $ontId, int $ethPort, bool $enable): array;

    /** @return array<string, string> */
    public function buildOnuDiagnosticsCommands(string $ponPort, int $ontId): array;

    public function parseOnuDiagnostics(array $raw, ?string $ontIdx = null): array;

    /** @return array<string, string> */
    public function buildSaveConfigCommands(): array;

    /** @return array<string, string> */
    public function buildRebootChassisCommands(): array;

    /** @return array<string, string> */
    public function buildBackupCommands(): array;

    /** @return string[] */
    public function quickCliPresets(): array;

    public function getMockOutput(string $command): string;

    /** 'partial' = reads verified on real hardware, some writes verified; 'unverified' = never tested on a real OLT. */
    public function writeStatus(): string;

    /** Action keys the OLT CLI cannot perform for this vendor (e.g. factory_reset, eth_toggle). */
    public function unsupportedActions(): array;

    /** Read-only command returning the provisioned config of one ONT, or null if unsupported. */
    public function buildOntConfigReadCommand(string $ponPort, ?int $ontId): ?string;

    /** absent | present_same | present_other | unknown */
    public function ontConfigPresence(string $raw, string $serial): string;

    /** @return array<string, string> ont_idx => enabled|disabled */
    public function parseOntAdminStates(string $raw): array;

    public function buildQosProfileListCommand(): ?string;

    /** @return string[] names of bandwidth profiles that exist on the OLT */
    public function parseQosProfiles(string $raw): array;
}
