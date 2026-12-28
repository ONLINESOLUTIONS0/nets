<?php

namespace App\Console\Commands;

use App\Models\NotificationSetting;
use App\Models\Subscriber;
use App\Services\NotificationService;
use App\Support\InputValidator;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendExpiryReminders extends Command
{
    protected $signature = 'subscribers:expiry-reminders';

    protected $description = 'Send pre-expiry renewal reminders at 7, 3, 2, 1, and 0 days before plan expiry';

    public function handle(): int
    {
        $today = Carbon::today()->toDateString();
        $horizon = Carbon::today()->addDays(7)->toDateString();
        $milestones = [7, 3, 2, 1, 0];

        $subs = Subscriber::with('plan')
            ->where('status', 'Active')
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$today, $horizon])
            ->get();

        if ($subs->isEmpty()) {
            $this->info('No subscribers expiring within the next 7 days.');
            return self::SUCCESS;
        }

        $activeNotifs = NotificationSetting::where('is_active', true)->get()->keyBy('provider');
        $provider = $activeNotifs->has('whatsapp') ? 'whatsapp' : ($activeNotifs->has('sms') ? 'sms' : null);

        $sent = 0;
        foreach ($subs as $sub) {
            $daysLeft = (int) Carbon::today()->diffInDays(Carbon::parse($sub->expiry_date)->startOfDay(), false);
            if (!in_array($daysLeft, $milestones, true)) {
                continue;
            }
            $phone = InputValidator::normalizePhone((string) ($sub->phone ?? ''));
            if ($phone === '' || !$provider) {
                continue;
            }
            $guardKey = "expiry_reminded:{$sub->id}:m{$daysLeft}:{$today}";
            if (!Cache::add($guardKey, 1, now()->addHours(23))) {
                continue;
            }
            $dueTxt = match ($daysLeft) {
                7 => 'in 1 week (7 days)',
                1 => 'tomorrow',
                0 => 'today',
                default => "in {$daysLeft} days",
            };
            $dueDateFmt = Carbon::parse($sub->expiry_date)->format('d M Y');
            $planName = $sub->plan?->plan_name ?: ($sub->plan_name ?: 'Broadband');
            $msg = "Hello {$sub->full_name}, reminder: your ABSNET {$planName} plan expires {$dueTxt} ({$dueDateFmt}). Renew early via the ABSNET Customer App or https://user.absnet.in/portal to avoid interruption.";

            try {
                $cfg = is_array($activeNotifs[$provider]->config) ? $activeNotifs[$provider]->config : [];
                $cfg['phone_number'] = $phone;
                app(NotificationService::class)->sendTest($provider, $cfg, $msg);
                $sent++;
            } catch (\Throwable $e) {
                Cache::forget($guardKey);
                Log::warning("Expiry reminder skipped for sub #{$sub->id}: " . $e->getMessage());
            }
        }

        $this->info("Pre-expiry reminder pass complete ({$sent} queued/sent).");
        return self::SUCCESS;
    }
}
