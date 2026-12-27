<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        try {
            $settings = \App\Models\Setting::where('group', 'cron_jobs')->pluck('value', 'key')->toArray();
        } catch (\Exception $e) {
            // DB might not be ready during certain artisan commands
            $settings = [];
        }

        $jobsList = [
            'devices:check-status' => 'device-status.log',
            'subscribers:expire' => 'subscriber-expire.log',
            'subscribers:expiry-reminders' => 'expiry-reminders.log',
            'mikrotik:poll-sessions' => 'mikrotik-sessions.log',
            'billing:check-overdue' => 'billing-overdue.log',
            'billing:generate-monthly' => 'billing-monthly.log',
            'infrastructure:backup-daily' => 'infrastructure-backup.log'
        ];

        $defaultFrequencies = [
            'devices:check-status' => 'everyTwoMinutes',
            'subscribers:expire' => 'everyFiveMinutes',
            'subscribers:expiry-reminders' => 'daily',
            'mikrotik:poll-sessions' => 'everyMinute',
            'billing:check-overdue' => 'daily',
            'billing:generate-monthly' => 'monthly',
            'infrastructure:backup-daily' => 'daily'
        ];

        foreach ($jobsList as $job => $logFile) {
            $keySafe = str_replace(':', '_', $job);
            
            $isEnabled = isset($settings[$keySafe . '_enabled']) ? $settings[$keySafe . '_enabled'] == '1' : true;
            
            if ($isEnabled) {
                $frequency = $settings[$keySafe . '_frequency'] ?? $defaultFrequencies[$job];
                
                if (!method_exists($schedule, $frequency)) {
                    $frequency = $defaultFrequencies[$job];
                }

                $schedule->command($job)
                         ->$frequency()
                         ->withoutOverlapping()
                         ->runInBackground()
                         ->appendOutputTo(storage_path('logs/' . $logFile));
            }
        }
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
