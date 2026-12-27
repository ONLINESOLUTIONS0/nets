<?php

use Illuminate\Support\Facades\Schedule;
use App\Models\Setting;

try {
    $cronSettings = Setting::where('group', 'cron_jobs')->pluck('value', 'key')->toArray();

    $jobsList = [
        'devices:check-status' => 'everyTwoMinutes',
        'olts:poll' => 'everyFiveMinutes',
        'olts:process-removals' => 'everyTenMinutes',
        'subscribers:expire' => 'everyFiveMinutes',
        'subscribers:expiry-reminders' => 'daily',
        'mikrotik:poll-sessions' => 'everyMinute',
        'billing:check-overdue' => 'daily',
        'billing:generate-monthly' => 'monthly',
        'infrastructure:backup-daily' => 'daily',
    ];

    foreach ($jobsList as $command => $defaultFreq) {
        $keySafe = str_replace(':', '_', $command);
        $isEnabled = isset($cronSettings[$keySafe . '_enabled']) ? ($cronSettings[$keySafe . '_enabled'] == '1') : true;
        $freqKey = $cronSettings[$keySafe . '_frequency'] ?? $defaultFreq;

        if ($isEnabled) {
            $event = Schedule::command($command);

            if (str_starts_with($freqKey, 'cron:')) {
                $cronExpr = substr($freqKey, 5);
                $event->cron($cronExpr)->withoutOverlapping();
            } elseif ($freqKey === 'everyTwoMinutes') {
                $event->cron('*/2 * * * *')->withoutOverlapping();
            } elseif ($freqKey === 'everyFifteenMinutes') {
                $event->cron('*/15 * * * *')->withoutOverlapping();
            } elseif ($freqKey === 'everyTwoHours') {
                $event->cron('0 */2 * * *')->withoutOverlapping();
            } elseif ($freqKey === 'everySixHours') {
                $event->cron('0 */6 * * *')->withoutOverlapping();
            } elseif ($freqKey === 'everyTwelveHours') {
                $event->cron('0 */12 * * *')->withoutOverlapping();
            } elseif (method_exists($event, $freqKey)) {
                $event->$freqKey()->withoutOverlapping();
            } else {
                $event->everyMinute()->withoutOverlapping();
            }
        }
    }
} catch (\Throwable $e) {
    // Fallback if DB not accessible during early console boot
    Schedule::command('mikrotik:poll-sessions')->everyFiveMinutes();
    Schedule::command('devices:check-status')->everyTwoMinutes();
    Schedule::command('olts:poll')->everyFiveMinutes();
    Schedule::command('olts:process-removals')->everyTenMinutes();
    Schedule::command('subscribers:expire')->everyFiveMinutes();
    Schedule::command('subscribers:expiry-reminders')->daily();
    Schedule::command('infrastructure:backup-daily')->daily();
}
