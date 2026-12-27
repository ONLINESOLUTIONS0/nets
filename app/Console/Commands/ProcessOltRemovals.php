<?php

namespace App\Console\Commands;

use App\Services\OltOnuRemoval;
use App\Services\OltSettings;
use Illuminate\Console\Command;

/**
 * Retries/executes removal of ONTs that belonged to deleted subscribers.
 */
class ProcessOltRemovals extends Command
{
    protected $signature = 'olts:process-removals';
    protected $description = 'Remove ONTs of deleted subscribers from the OLT (verified, capped, honours OLT dry-run mode)';

    public function handle(OltOnuRemoval $removal): int
    {
        $res = $removal->processPending(null, false);

        if ($res['total'] === 0) {
            $this->info('No ONTs are waiting for removal.');
            return Command::SUCCESS;
        }

        $this->line('Mode: ' . (OltSettings::isLive() ? 'LIVE' : 'DRY-RUN (nothing is sent to OLTs)'));
        $this->line("Waiting: {$res['total']}   Removed: {$res['removed']}   Failed: {$res['failed']}   Skipped: {$res['skipped']}");
        foreach ($res['messages'] as $m) {
            $this->line('  ' . $m);
        }
        foreach ($res['planned'] as $c) {
            $this->line('  would run: ' . $c);
        }
        if ($res['blocked']) {
            $this->error($res['blocked']);
        }
        return Command::SUCCESS;
    }
}
