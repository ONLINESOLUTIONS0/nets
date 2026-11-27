<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Subscriber;
use App\Services\MikrotikService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CheckExpiredSubscribers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscribers:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically suspend subscribers whose expiry date has passed';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::today()->toDateString();

        // Find subscribers who are active but their expiry_date is in the past
        $expiredSubscribers = Subscriber::where('status', 'Active')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', $today)
            ->get();

        if ($expiredSubscribers->isEmpty()) {
            return;
        }

        foreach ($expiredSubscribers as $sub) {
            // Check for pending Future Plan
            $futurePlan = $sub->futurePlans()->where('status', 'Pending')->orderBy('start_date', 'asc')->first();

            if ($futurePlan) {
                // Activate Future Plan
                $sub->update([
                    'plan_id' => $futurePlan->plan_id,
                    'plan_name' => $futurePlan->plan_name,
                    'monthly_price' => $futurePlan->monthly_price,
                    'expiry_date' => $futurePlan->end_date,
                    'expires_at' => Carbon::parse($futurePlan->end_date)->endOfDay(),
                    'status' => 'Active'
                ]);

                $futurePlan->update(['status' => 'Active']);
                $this->info("Activated Future Plan for subscriber: {$sub->username} (New Expiry: {$futurePlan->end_date})");

                if ($sub->mikrotik_id) {
                    try {
                        $router = \App\Models\MikrotikRouter::find($sub->mikrotik_id);
                        if ($router && $router->is_active) {
                            $service = new MikrotikService($router);
                            $service->syncSubscriberToRouter($sub);
                            $this->info(" -> Router synced with new plan for {$sub->username}");
                        }
                    } catch (\Exception $e) {
                        Log::error("Failed to sync new plan to Mikrotik for {$sub->id}: " . $e->getMessage());
                    }
                }
            } else {
                // Suspend as normal
                $sub->status = 'Suspended';
                $sub->save();

                $this->info("Suspended expired subscriber: {$sub->username} (Expired on {$sub->expiry_date})");

                if ($sub->mikrotik_id) {
                    try {
                        $router = \App\Models\MikrotikRouter::find($sub->mikrotik_id);
                        if ($router && $router->is_active) {
                            $service = new MikrotikService($router);
                            $service->suspendSubscriber($sub);
                            $this->info(" -> Router updated for {$sub->username}");
                        }
                    } catch (\Exception $e) {
                        Log::error("Failed to automatically suspend expired subscriber on Mikrotik {$sub->id}: " . $e->getMessage());
                        $this->error(" -> Failed to update router for {$sub->username}");
                    }
                }
            }

            try {
                $notificationService = app(\App\Services\NotificationService::class);
                $message = "⚠️ *Subscriber Expired*\n\n"
                         . "*Username:* {$sub->username}\n"
                         . "*Name:* {$sub->full_name}\n"
                         . "*Expired On:* {$sub->expiry_date}\n\n"
                         . "Account has been suspended.";
                $notificationService->sendEvent('subscriber_expired', $message);
            } catch (\Exception $e) {
                Log::error("Failed to send subscriber expiry notification: " . $e->getMessage());
            }
        }
    }
}
