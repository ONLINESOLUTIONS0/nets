<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Olt;
use App\Models\OltDiscoveredOnu;
use App\Models\Subscriber;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Automated ONT LOS / Low-Power (<= -27 dBm) Complaint Filing,
 * Healthy-Before-Close Verification Guard, and Customer Dashboard Visibility Rules.
 */
class OntFaultTicketService
{
    public const WEAK_RX_THRESHOLD_DBM = -27.0;

    public static function parseRxDbm(?string $raw): ?float
    {
        return AirtelFibreArchitecture::parseDbm($raw);
    }

    public static function isWeakRx(?string $raw, float $limitDbm = self::WEAK_RX_THRESHOLD_DBM): bool
    {
        $val = self::parseRxDbm($raw);
        return $val !== null && $val <= -abs($limitDbm);
    }

    public function isAutoFaultTicket(Ticket $ticket): bool
    {
        $cat = strtolower((string) ($ticket->category ?? ''));
        $subj = (string) ($ticket->subject ?? '');
        return $cat === 'los'
            || str_starts_with($subj, '[AUTO-LOS]')
            || str_starts_with($subj, '[AUTO-RX]');
    }

    /**
     * Automatically raise complaints for authorized subscriber ONTs exhibiting
     * active LOS or weak optical signal (<= -27.0 dBm). Never auto-closes tickets:
     * engineers close them manually once subscriber comes UP and Rx > -27.0 dBm.
     */
    public function syncAutoComplaintsForOlt(Olt $olt): array
    {
        $created = 0;
        $updated = 0;
        $checked = 0;

        $onus = OltDiscoveredOnu::with(['subscriber', 'odb', 'zone'])
            ->where('olt_id', $olt->id)
            ->where('status', 'authorized')
            ->where(function ($q) {
                $q->where('removal_pending', false)->orWhereNull('removal_pending');
            })
            ->where(function ($q) {
                $q->where('admin_status', '!=', 'disabled')->orWhereNull('admin_status');
            })
            ->whereNotNull('subscriber_id')
            ->get();

        if ($onus->isEmpty()) {
            return compact('checked', 'created', 'updated');
        }

        $fallbackEngineerId = DB::table('olt_user')->where('olt_id', $olt->id)->value('user_id');

        foreach ($onus as $onu) {
            $sub = $onu->subscriber;
            if (!$sub) {
                continue;
            }
            $checked++;

            $op = strtolower((string) ($onu->oper_status ?? ''));
            $isLos = $op === 'los' || (bool) $onu->los_alarm;
            $rxDbm = self::parseRxDbm($onu->rx_power ?: $onu->signal_strength);
            $isWeakRx = ($op === 'online') && $rxDbm !== null && $rxDbm <= self::WEAK_RX_THRESHOLD_DBM;

            // Only Red LOS Light and Weak Rx (<= -27 dBm) auto-file complaints; never Dying Gasp / Down Inactive / Disabled.
            if (!$isLos && !$isWeakRx) {
                continue;
            }

            $existing = Ticket::where('subscriber_id', $sub->id)
                ->whereIn('status', ['Open', 'Pending', 'In Progress'])
                ->where(function ($q) {
                    $q->where('category', 'los')
                        ->orWhere('subject', 'like', '[AUTO-%');
                })
                ->orderByDesc('id')
                ->first();

            $ponLabel = trim((string) ($onu->pon_port ?: 'PON')) . ($onu->ont_id ? " • ONT #{$onu->ont_id}" : '');
            $fatCode = ($onu->odb?->name && $onu->odb_port)
                ? ($onu->odb->name . str_pad((string) $onu->odb_port, 2, '0', STR_PAD_LEFT))
                : ($onu->odb?->name ?: 'Unassigned');
            $rxText = $rxDbm !== null ? (number_format($rxDbm, 2) . ' dBm') : ($onu->rx_power ?: 'N/A');

            $newSubject = $isLos
                ? "[AUTO-LOS] Fiber LOS / No Optical Signal • {$ponLabel}"
                : "[AUTO-RX] Weak Optical Signal ({$rxText}) • {$ponLabel}";

            $detailText = "Automated OLT fault detection on {$olt->name} ({$ponLabel}).\n"
                . "Customer: " . ($sub->full_name ?: $sub->username) . ($sub->phone ? " ({$sub->phone})" : '') . "\n"
                . "ONT Serial: {$onu->serial_number} • FAT/Port: {$fatCode}\n"
                . "Condition: " . ($isLos ? 'Red LOS Alarm (Loss of Signal)' : "Weak Optical Rx {$rxText} (threshold -27.0 dBm)") . "\n"
                . 'Detected at: ' . now()->format('Y-m-d H:i:s');

            $assigneeId = $sub->assigned_engineer_id ?: $fallbackEngineerId;
            if (!$assigneeId && ($onu->zone_id ?: $sub->zone_id ?: $olt->zone_id)) {
                $zoneTarget = $onu->zone_id ?: ($sub->zone_id ?: $olt->zone_id);
                $assigneeId = DB::table('olt_zone_user')->where('olt_zone_id', $zoneTarget)->value('user_id');
            }
            if (!$assigneeId) {
                $assigneeId = User::where('is_active', true)
                    ->whereRaw('LOWER(role) = ?', ['field engineer'])
                    ->value('id');
            }

            if ($existing) {
                // Escalate an existing weak-Rx ticket to LOS if subscriber drops to LOS
                if ($isLos && str_starts_with((string) $existing->subject, '[AUTO-RX]')) {
                    $existing->update([
                        'subject'  => $newSubject,
                        'priority' => 'High',
                    ]);
                    $updated++;
                }
                continue;
            }

            $ticket = Ticket::create([
                'subscriber_id' => $sub->id,
                'assigned_to'   => $assigneeId,
                'zone_id'       => $onu->zone_id ?: ($sub->zone_id ?: $olt->zone_id),
                'category'      => 'los',
                'subject'       => $newSubject,
                'description'   => $detailText,
                'priority'      => 'High',
                'status'        => 'Open',
                'happy_code'    => (string) random_int(100000, 999999),
            ]);
            $created++;

            AuditLog::log(
                'Ticket',
                'Auto Fault Complaint',
                "Auto-created Complaint #{$ticket->id} ({$newSubject}) for " . ($sub->full_name ?: $sub->username)
            );

            try {
                if (class_exists(NotificationService::class)) {
                    $msg = "🚨 *Auto Complaint #{$ticket->id}*\n"
                        . "*Customer:* " . ($sub->full_name ?: $sub->username) . ($sub->phone ? " ({$sub->phone})" : '') . "\n"
                        . "*OLT / PON:* {$olt->name} • {$ponLabel}\n"
                        . "*FAT:* {$fatCode}\n"
                        . "*Issue:* " . ($isLos ? 'Red LOS Light / Signal Loss' : "Low Power {$rxText} (≤ -27 dBm)");
                    app(NotificationService::class)->sendEvent('new_ticket', $msg);
                }
            } catch (\Throwable $e) {
                Log::warning('Auto complaint notification failed: ' . $e->getMessage());
            }
        }

        return compact('checked', 'created', 'updated');
    }

    /**
     * Evaluate whether a subscriber's ONT is UP and has healthy optical power (> -27.0 dBm).
     * When $tryLiveProbe is true (on close attempt), queries the OLT live if cached state still shows unhealthy.
     */
    public function evaluateSubscriberOntHealth(?Subscriber $sub, bool $tryLiveProbe = false): array
    {
        if (!$sub) {
            return ['healthy' => true, 'reason' => null, 'oper_status' => null, 'rx_power' => null, 'rx_dbm' => null];
        }

        $onu = OltDiscoveredOnu::with('olt')
            ->where('subscriber_id', $sub->id)
            ->where(function ($q) {
                $q->where('removal_pending', false)->orWhereNull('removal_pending');
            })
            ->orderByDesc('updated_at')
            ->first();

        if (!$onu) {
            // No OLT ONT mapped (e.g., Wireless/PPPoE-only); allow normal closure unless LOS doesn't apply.
            return ['healthy' => true, 'reason' => null, 'oper_status' => null, 'rx_power' => null, 'rx_dbm' => null];
        }

        $checkHealth = function (OltDiscoveredOnu $o): array {
            $op = strtolower((string) ($o->oper_status ?? ''));
            $isUp = in_array($op, ['online', 'up', 'active', 'working'], true) && !$o->los_alarm;
            $rxStr = $o->rx_power ?: $o->signal_strength;
            $rxDbm = self::parseRxDbm($rxStr);

            if (!$isUp) {
                $statusTxt = $o->offline_reason ?: ($o->los_alarm ? 'Down (LOS)' : strtoupper($op ?: 'OFFLINE'));
                return [
                    'healthy'     => false,
                    'reason'      => "Cannot close complaint: Customer ONT ({$o->serial_number}) is currently {$statusTxt}. Customer must be UP/Online first.",
                    'oper_status' => $op,
                    'rx_power'    => $rxStr,
                    'rx_dbm'      => $rxDbm,
                ];
            }

            if ($rxDbm !== null && $rxDbm <= self::WEAK_RX_THRESHOLD_DBM) {
                $fmt = number_format($rxDbm, 2) . ' dBm';
                return [
                    'healthy'     => false,
                    'reason'      => "Cannot close complaint: Optical Rx power is {$fmt} (must improve better than -27.0 dBm before closing).",
                    'oper_status' => $op,
                    'rx_power'    => $fmt,
                    'rx_dbm'      => $rxDbm,
                ];
            }

            return [
                'healthy'     => true,
                'reason'      => null,
                'oper_status' => $op,
                'rx_power'    => $rxStr,
                'rx_dbm'      => $rxDbm,
            ];
        };

        $initial = $checkHealth($onu);
        if (!$initial['healthy'] && $tryLiveProbe && $onu->olt && $onu->ont_id) {
            try {
                app(OltService::class)->fetchOnuDiagnostics($onu->olt, $onu);
                $onu->refresh();
                return $checkHealth($onu);
            } catch (\Throwable $e) {
                Log::warning("Live ONT closure check failed for ONU #{$onu->id}: " . $e->getMessage());
            }
        }

        return $initial;
    }

    /**
     * Active complaints for a subscriber's dashboard (Customer App & Web Portal).
     * Auto-fault complaints (LOS / <= -27 dBm) vanish immediately once customer is UP and healthy,
     * while staying open for the engineer until manually closed.
     */
    public function getCustomerDashboardComplaints(Subscriber $sub): Collection
    {
        $open = Ticket::with(['assignee:id,username,full_name,phone'])
            ->where('subscriber_id', $sub->id)
            ->whereIn('status', ['Open', 'Pending', 'In Progress'])
            ->orderByDesc('id')
            ->get();

        if ($open->isEmpty()) {
            return collect();
        }

        $health = null;
        return $open->filter(function (Ticket $t) use ($sub, &$health) {
            if (!$this->isAutoFaultTicket($t)) {
                return true;
            }
            if ($health === null) {
                $health = $this->evaluateSubscriberOntHealth($sub, false);
            }
            // Disappear automatically from Customer App/Portal as soon as ONT is UP and Rx > -27.0 dBm
            return !$health['healthy'];
        })->values();
    }
}
