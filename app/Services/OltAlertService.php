<?php

namespace App\Services;

use App\Models\Olt;
use App\Models\OltAlertState;
use App\Models\OltDiscoveredOnu;
use App\Models\OltPort;
use Illuminate\Support\Facades\Log;

/**
 * Edge-triggered OLT/ONU alerting with de-duplication.
 *
 * Every condition has a stable key. An alert is sent once when the condition turns TRUE, a reminder is sent
 * at most every N minutes while it stays true, and a RESOLVED message is sent when it turns FALSE again.
 * This keeps Telegram/SMS quiet during a long outage instead of spamming every poll.
 */
class OltAlertService
{
    public function evaluateOlt(Olt $olt, bool $pollOk): void
    {
        if (!OltSettings::bool('olt_alerts_enabled')) {
            return;
        }

        try {
            $needed = max(1, OltSettings::int('olt_alert_failures_before_down'));
            $this->transition(
                "olt_down:{$olt->id}", $olt->id, 'olt_down',
                $olt->consecutive_failures >= $needed,
                "🔴 *OLT UNREACHABLE*\n*OLT:* {$olt->name} ({$olt->ip_address})\n*Failed polls:* {$olt->consecutive_failures}\n*Error:* " . ($olt->last_poll_error ?: 'no response') . "\n*Time:* " . now()->format('Y-m-d H:i:s'),
                "🟢 *OLT RECOVERED*\n*OLT:* {$olt->name} ({$olt->ip_address}) is reachable again.\n*Time:* " . now()->format('Y-m-d H:i:s')
            );

            if (!$pollOk) {
                return; // do not evaluate metrics from stale data
            }

            $this->transition(
                "olt_temp:{$olt->id}", $olt->id, 'olt_temp',
                ($t = $this->num($olt->temperature)) !== null && $t >= OltSettings::int('olt_alert_temp_c'),
                "🌡️ *OLT HIGH TEMPERATURE*\n*OLT:* {$olt->name}\n*Chassis temp:* {$olt->temperature} (limit " . OltSettings::int('olt_alert_temp_c') . '°C)',
                "✅ *OLT temperature normal*\n*OLT:* {$olt->name} — {$olt->temperature}"
            );
            $this->transition(
                "olt_cpu:{$olt->id}", $olt->id, 'olt_cpu',
                ($c = $this->num($olt->cpu_usage)) !== null && $c >= OltSettings::int('olt_alert_cpu_pct'),
                "⚙️ *OLT HIGH CPU*\n*OLT:* {$olt->name}\n*CPU:* {$olt->cpu_usage}",
                "✅ *OLT CPU normal*\n*OLT:* {$olt->name} — {$olt->cpu_usage}"
            );
            $this->transition(
                "olt_mem:{$olt->id}", $olt->id, 'olt_mem',
                ($m = $this->num($olt->memory_usage)) !== null && $m >= OltSettings::int('olt_alert_mem_pct'),
                "💾 *OLT HIGH MEMORY*\n*OLT:* {$olt->name}\n*Memory:* {$olt->memory_usage}",
                "✅ *OLT memory normal*\n*OLT:* {$olt->name} — {$olt->memory_usage}"
            );

            $this->evaluatePonOutages($olt);
            $this->evaluateNewOnus($olt);
        } catch (\Throwable $e) {
            Log::warning("OLT alert evaluation failed for {$olt->name}: " . $e->getMessage());
        }
    }

    private function evaluatePonOutages(Olt $olt): void
    {
        $threshold = max(2, OltSettings::int('olt_alert_pon_threshold'));
        $onus = OltDiscoveredOnu::where('olt_id', $olt->id)->where('status', 'authorized')->get()->groupBy('pon_port');

        foreach (OltPort::where('olt_id', $olt->id)->get() as $port) {
            $group = $onus->get($port->name, collect());
            // an admin-disabled ONU is not an outage
            $considered = $group->where('oper_status', '!=', 'disabled');
            $down = $considered->whereIn('oper_status', ['los', 'power_fail']);
            $total = max(1, $considered->count());
            $isOutage = $down->count() >= $threshold && ($down->count() / $total) >= 0.5;

            $gasp = $down->where('oper_status', 'power_fail')->count();
            $los = $down->where('oper_status', 'los')->count();
            $cause = $gasp > $los ? 'Area power outage (dying gasp)' : 'Probable fiber cut / splitter fault (mass LOS)';

            $this->transition(
                "pon_outage:{$olt->id}:{$port->name}", $olt->id, 'pon_outage',
                $isOutage,
                "🚨 *PON OUTAGE*\n*OLT:* {$olt->name}\n*Port:* {$port->name}\n*ONUs down:* {$down->count()} of {$considered->count()}\n*Likely cause:* {$cause}\n*Time:* " . now()->format('Y-m-d H:i:s'),
                "✅ *PON recovered*\n*OLT:* {$olt->name}\n*Port:* {$port->name} — ONUs are back online."
            );
        }
    }

    private function evaluateNewOnus(Olt $olt): void
    {
        if (!OltSettings::bool('olt_alert_new_onu')) {
            return;
        }

        $pending = OltDiscoveredOnu::where('olt_id', $olt->id)->where('status', 'unauthorized')->get();
        $pendingKeys = [];
        foreach ($pending as $onu) {
            $key = "new_onu:{$olt->id}:{$onu->serial_number}";
            $pendingKeys[] = $key;
            $this->transition(
                $key, $olt->id, 'new_onu', true,
                "🆕 *New ONU awaiting authorization*\n*OLT:* {$olt->name}\n*Port:* {$onu->pon_port}\n*Serial:* {$onu->serial_number}",
                null, false, false
            );
        }

        // ONUs that are no longer pending (authorized/removed): close their state silently
        OltAlertState::where('olt_id', $olt->id)->where('alert_type', 'new_onu')->where('active', true)
            ->whereNotIn('alert_key', $pendingKeys ?: ['-'])
            ->update(['active' => false, 'resolved_at' => now()]);
    }

    /**
     * @param string|null $resolvedMsg null = resolve silently
     */
    private function transition(string $key, ?int $oltId, string $type, bool $condition, string $alertMsg, ?string $resolvedMsg, bool $remind = true, bool $notifyResolved = true): void
    {
        $state = OltAlertState::firstOrNew(['alert_key' => $key]);
        $now = now();

        if ($condition) {
            if (!$state->exists || !$state->active) {
                $state->fill([
                    'olt_id' => $oltId, 'alert_type' => $type, 'active' => true, 'message' => $alertMsg,
                    'first_triggered_at' => $now, 'last_sent_at' => $now, 'resolved_at' => null,
                ])->save();
                $this->send($alertMsg);
                return;
            }
            $every = max(5, OltSettings::int('olt_alert_reminder_minutes'));
            if ($remind && $state->last_sent_at && $state->last_sent_at->diffInMinutes($now) >= $every) {
                $since = $state->first_triggered_at ? $state->first_triggered_at->diffForHumans(null, true) : 'a while';
                $state->update(['last_sent_at' => $now, 'message' => $alertMsg]);
                $this->send("⏰ *STILL ACTIVE* (for {$since})\n" . $alertMsg);
            }
            return;
        }

        if ($state->exists && $state->active) {
            $state->update(['active' => false, 'resolved_at' => $now]);
            if ($resolvedMsg && $notifyResolved) {
                $this->send($resolvedMsg);
            }
        }
    }

    private function send(string $message): void
    {
        try {
            app(NotificationService::class)->sendEvent('olt_alert', $message);
        } catch (\Throwable $e) {
            Log::warning('OLT alert delivery failed: ' . $e->getMessage());
        }
    }

    private function num(?string $raw): ?float
    {
        if ($raw === null || !preg_match('/(-?\d+(?:\.\d+)?)/', $raw, $m)) {
            return null;
        }
        return (float) $m[1];
    }
}
