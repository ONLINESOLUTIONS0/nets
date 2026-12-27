<?php

namespace App\Console\Commands;

use App\Models\Olt;
use App\Services\OltAlertService;
use App\Services\OltService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Polls all registered OLTs (read-only), refreshes telemetry/ONU state and raises alerts.
 */
class PollOlts extends Command
{
    protected $signature = 'olts:poll {--olt= : Poll a specific OLT ID}';
    protected $description = 'Poll OLTs via SSH/Telnet for live telemetry, PON optics, ONU state and pending discoveries, then evaluate alerts';

    public function handle(OltService $oltService, OltAlertService $alerts): int
    {
        $oltId = $this->option('olt');
        $olts = $oltId ? Olt::where('id', $oltId)->get() : Olt::all();

        if ($olts->isEmpty()) {
            $this->info('No OLTs configured to poll.');
            return Command::SUCCESS;
        }

        foreach ($olts as $olt) {
            $this->line("Polling OLT #{$olt->id} ({$olt->name} @ {$olt->ip_address})...");
            $res = $oltService->syncOltData($olt, false);
            $olt->refresh();

            if ($res['success']) {
                $olt->update(['consecutive_failures' => 0]);
                $this->info("  OK [{$res['transport']}]: {$res['ports']} PON ports, {$res['onus']} active ONUs, {$res['pending']} pending.");
            } else {
                $olt->update(['consecutive_failures' => (int) $olt->consecutive_failures + 1]);
                $this->warn("  Offline/Error ({$olt->consecutive_failures}x): {$res['error']}");
            }

            $alerts->evaluateOlt($olt->fresh(), (bool) $res['success']);
        }

        DB::table('olt_onu_signal_logs')->where('recorded_at', '<', now()->subDays(30))->delete();
        DB::table('olt_command_logs')->where('created_at', '<', now()->subDays(180))->delete();

        return Command::SUCCESS;
    }
}
