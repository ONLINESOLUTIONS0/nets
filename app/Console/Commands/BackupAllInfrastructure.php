<?php

namespace App\Console\Commands;

use App\Models\MikrotikRouter;
use App\Models\RouterBackup;
use App\Services\MikrotikService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class BackupAllInfrastructure extends Command
{
    protected $signature = 'infrastructure:backup-daily';

    protected $description = 'Automatically capture MikroTik configuration backups and retain the latest 14 snapshots per router';

    public function handle(): int
    {
        $routers = MikrotikRouter::where('is_active', true)->get();
        if ($routers->isEmpty()) {
            $this->info('No active MikroTik routers found.');
            return self::SUCCESS;
        }

        $okCount = 0;
        $failCount = 0;

        foreach ($routers as $router) {
            try {
                $svc = new MikrotikService($router);
                $filePath = $svc->backupConfiguration($router);
                if ($filePath) {
                    RouterBackup::create([
                        'mikrotik_router_id' => $router->id,
                        'router_name' => $router->name,
                        'router_ip' => $router->ip_address,
                        'file_path' => $filePath,
                    ]);
                    $okCount++;
                    $this->info("Backed up router: {$router->name} ({$router->ip_address})");

                    // Retain latest 14 backups per router
                    $stale = RouterBackup::where('mikrotik_router_id', $router->id)
                        ->orderByDesc('id')
                        ->skip(14)
                        ->take(50)
                        ->get();
                    foreach ($stale as $old) {
                        $abs = public_path($old->file_path);
                        if (File::exists($abs)) {
                            @File::delete($abs);
                        }
                        $old->delete();
                    }
                } else {
                    $failCount++;
                    Log::warning("Scheduled backup failed for {$router->name}: " . ($svc->getLastError() ?: 'unknown error'));
                }
            } catch (\Throwable $e) {
                $failCount++;
                Log::warning("Scheduled backup exception for {$router->name}: " . $e->getMessage());
            }
        }

        $this->info("Backup run finished: {$okCount} succeeded, {$failCount} unreachable.");
        return self::SUCCESS;
    }
}
