<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\OltDiscoveredOnu;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Log;

/**
 * Removes the ONT of a deleted subscriber from the OLT.
 *
 * Flow: subscriber deleted → linked ONUs are marked "removal pending" (subscriber link cleared) → the ONT is
 * deleted on the OLT through the normal safety pipeline (dry-run by default, audited, verified).
 *
 * Extra safeguards specific to deletion:
 *  - the OLT is re-read first; if the ONT slot now holds a DIFFERENT serial, nothing is deleted;
 *  - after deleting, the OLT is read again to prove the ONT is gone before the panel records it;
 *  - automatic runs refuse to remove more than N ONTs at once (e.g. a bulk delete) — an operator must approve;
 *  - an unreachable OLT just means "try again later"; real CLI rejections stop after 5 attempts.
 */
class OltOnuRemoval
{
    public const MAX_AUTO_ATTEMPTS = 5;

    public function __construct(private readonly OltService $oltService)
    {
    }

    /** Called from the Subscriber "deleted" model event. */
    public function queueForDeletedSubscriber(Subscriber $subscriber): void
    {
        $onus = OltDiscoveredOnu::where('subscriber_id', $subscriber->id)->get();
        if ($onus->isEmpty()) {
            return;
        }

        $enabled = OltSettings::bool('olt_remove_onu_on_subscriber_delete');
        $name = $subscriber->full_name ?: $subscriber->username;
        $queued = [];

        foreach ($onus as $onu) {
            $provisioned = $onu->status === 'authorized' && $onu->ont_id;
            $pending = $enabled && $provisioned;

            $onu->update([
                'subscriber_id'           => null,
                'removed_subscriber_name' => $name,
                'removal_pending'         => $pending,
                'removal_reason'          => $pending ? "Subscriber '{$name}' was deleted" : null,
                'removal_requested_at'    => $pending ? now() : null,
                'removal_attempts'        => 0,
                'removal_last_error'      => null,
            ]);
            if ($pending) {
                $queued[] = $onu->id;
            }
        }

        if ($queued) {
            AuditLog::log('OLT', 'ONT Removal Queued', "Subscriber '{$name}' deleted — " . count($queued) . ' ONT(s) queued for removal from the OLT.');
            $ids = $queued;
            app()->terminating(function () use ($ids) {
                try {
                    $this->processPending($ids, false);
                } catch (\Throwable $e) {
                    Log::warning('Immediate ONT removal failed: ' . $e->getMessage());
                }
            });
        }
    }

    /**
     * @param int[]|null $onuIds restrict to these ONUs (null = every pending ONU)
     * @param bool $manual true when an operator pressed "Remove now" (bypasses the auto cap / attempt limit)
     */
    public function processPending(?array $onuIds = null, bool $manual = false): array
    {
        $query = OltDiscoveredOnu::with('olt')->where('removal_pending', true);
        if ($onuIds !== null) {
            $query->whereIn('id', $onuIds);
        }
        $onus = $query->orderBy('removal_requested_at')->get();

        $result = ['total' => $onus->count(), 'removed' => 0, 'failed' => 0, 'skipped' => 0, 'dry_run' => false, 'blocked' => null, 'planned' => [], 'messages' => []];
        if ($onus->isEmpty()) {
            return $result;
        }

        // Pending flag but nothing provisioned on the OLT → just clear it.
        foreach ($onus as $onu) {
            if ($onu->status !== 'authorized' || !$onu->ont_id) {
                $onu->update(['removal_pending' => false]);
                $result['skipped']++;
            }
        }
        $onus = $onus->filter(fn ($o) => $o->status === 'authorized' && $o->ont_id)->values();

        if (!OltSettings::isLive()) {
            $result['dry_run'] = true;
            foreach ($onus as $onu) {
                if (!$onu->olt) continue;
                try {
                    $cmds = $this->oltService->driverFor($onu->olt)->buildDeauthorizeCommands((string) $onu->pon_port, $onu->ont_id, (string) $onu->serial_number);
                    $result['planned'] = array_merge($result['planned'], array_values($cmds));
                } catch (\InvalidArgumentException $e) {
                    $result['messages'][] = "{$onu->serial_number}: {$e->getMessage()}";
                }
            }
            return $result;
        }

        $cap = max(1, OltSettings::int('olt_removal_max_per_run'));
        if (!$manual && $onus->count() > $cap) {
            $result['blocked'] = "Safety stop: {$onus->count()} ONTs are waiting for removal (automatic limit {$cap}). Nothing was removed — review the list in OLT Settings → Safety & Automation and approve manually.";
            return $result;
        }

        foreach ($onus as $onu) {
            if (!$manual && $onu->removal_attempts >= self::MAX_AUTO_ATTEMPTS) {
                $result['skipped']++;
                continue;
            }
            $r = $this->removeOne($onu);
            $result['messages'][] = "{$onu->serial_number}: {$r['message']}";
            match ($r['status']) {
                'removed', 'already_gone' => $result['removed']++,
                'failed' => $result['failed']++,
                default => $result['skipped']++,
            };
        }

        return $result;
    }

    /** @return array{status: string, message: string} status: removed|already_gone|failed|skipped|retry */
    public function removeOne(OltDiscoveredOnu $onu): array
    {
        $olt = $onu->olt;
        if (!$olt) {
            return $this->fail($onu, 'OLT no longer exists in the panel.', true);
        }

        try {
            $driver = $this->oltService->driverFor($olt);
            $readCmd = $driver->buildOntConfigReadCommand((string) $onu->pon_port, $onu->ont_id);
            $cmds = $driver->buildDeauthorizeCommands((string) $onu->pon_port, $onu->ont_id, (string) $onu->serial_number);
        } catch (\InvalidArgumentException $e) {
            return $this->fail($onu, 'Invalid data, not sent to OLT: ' . $e->getMessage(), true);
        }

        if (!$readCmd) {
            return $this->fail($onu, "Cannot verify the ONT serial on this vendor ({$olt->vendor}); refusing to delete blindly. Remove it from the OLT CLI.", true);
        }

        // 1) Pre-flight: what does the OLT really hold in this slot?
        $pre = $this->oltService->executeBatch($olt, ['chk' => $readCmd], ['source' => 'removal']);
        if (!$pre['success']) {
            return $this->retryLater($onu, $pre['error'] ?? 'OLT unreachable');
        }
        $state = $driver->ontConfigPresence((string) ($pre['outputs']['chk'] ?? ''), (string) $onu->serial_number);

        if ($state === 'absent') {
            $this->finalize($onu, 'already absent on the OLT');
            return ['status' => 'already_gone', 'message' => 'was already absent on the OLT — panel record cleaned up.'];
        }
        if ($state === 'present_other') {
            $onu->update(['removal_pending' => false, 'removal_last_error' => 'ONT slot now holds a different serial — NOT deleted.']);
            AuditLog::log('OLT', 'ONT Removal Refused', "ONT {$onu->pon_port}:{$onu->ont_id} on {$olt->name} holds a different serial than {$onu->serial_number}; nothing deleted.");
            return ['status' => 'skipped', 'message' => 'the OLT slot holds a DIFFERENT serial now — nothing was deleted.'];
        }
        if ($state !== 'present_same') {
            return $this->fail($onu, 'Could not confirm the ONT identity on the OLT; refusing to delete.', false);
        }

        // 2) Delete through the safety pipeline.
        $cli = $this->oltService->executeBatch($olt, $cmds, ['source' => 'removal']);
        if (!empty($cli['dry_run'])) {
            return ['status' => 'skipped', 'message' => 'dry-run mode — nothing was sent.'];
        }
        if (!$cli['success']) {
            if (in_array($cli['transport'] ?? '', ['offline', 'locked'], true)) {
                return $this->retryLater($onu, $cli['error'] ?? 'OLT unreachable');
            }
            return $this->fail($onu, $cli['error'] ?? 'OLT rejected the delete.', false);
        }

        // 3) Prove it is gone.
        $post = $this->oltService->executeBatch($olt, ['chk' => $readCmd], ['source' => 'removal']);
        $after = $post['success'] ? $driver->ontConfigPresence((string) ($post['outputs']['chk'] ?? ''), (string) $onu->serial_number) : 'unknown';
        if (!$cli['simulated'] && in_array($after, ['present_same', 'present_other'], true)) {
            return $this->fail($onu, 'Delete commands ran but the ONT is still present on the OLT.', false);
        }

        $this->finalize($onu, 'deleted from the OLT');
        return ['status' => 'removed', 'message' => 'deleted from the OLT and verified.'];
    }

    public function keepOnOlt(OltDiscoveredOnu $onu): void
    {
        $onu->update(['removal_pending' => false, 'removal_last_error' => null]);
        AuditLog::log('OLT', 'ONT Removal Cancelled', "Operator kept ONT {$onu->serial_number} on the OLT (subscriber '{$onu->removed_subscriber_name}' deleted).");
    }

    private function finalize(OltDiscoveredOnu $onu, string $how): void
    {
        $oltId = $onu->olt_id;
        $onu->update([
            'status'               => 'unauthorized',
            'oper_status'          => 'unconfigured',
            'ont_id'               => null,
            'subscriber_id'        => null,
            'odb_id'               => null,
            'odb_port'             => null,
            'admin_source'         => null,
            'offline_reason'       => 'Removed (subscriber deleted)',
            'removal_pending'      => false,
            'removal_attempts'     => 0,
            'removal_last_error'   => null,
        ]);
        $this->oltService->recalculatePortCounts((int) $oltId);
        AuditLog::log('OLT', 'ONT Removed', "ONT {$onu->serial_number} ({$onu->pon_port}) {$how}; subscriber '{$onu->removed_subscriber_name}' was deleted.");
    }

    private function retryLater(OltDiscoveredOnu $onu, string $error): array
    {
        $onu->update(['removal_last_error' => 'OLT unreachable, will retry: ' . $error]);
        return ['status' => 'retry', 'message' => 'OLT not reachable — will retry automatically.'];
    }

    private function fail(OltDiscoveredOnu $onu, string $error, bool $permanent): array
    {
        $onu->update([
            'removal_attempts'   => $onu->removal_attempts + 1,
            'removal_last_error' => $error,
        ]);
        return ['status' => 'failed', 'message' => $error];
    }
}
