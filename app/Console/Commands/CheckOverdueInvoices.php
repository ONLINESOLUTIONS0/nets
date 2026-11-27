<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Services\MikrotikService;
use Carbon\Carbon;

class CheckOverdueInvoices extends Command
{
    protected $signature = 'billing:check-overdue';
    protected $description = 'Check for unpaid invoices past their due date and mark them overdue with a late fee';

    public function handle(MikrotikService $mikrotikService)
    {
        $this->info('Checking for overdue invoices...');
        
        $today = Carbon::today()->toDateString();
        
        // Find unpaid invoices where due_date is in the past
        $overdueInvoices = Invoice::where('status', 'Unpaid')
                                  ->where('due_date', '<', $today)
                                  ->get();
        
        $count = 0;
        $lateFeeAmount = 50.00; // Flat late fee for now

        foreach ($overdueInvoices as $invoice) {
            $invoice->applyLateFee($lateFeeAmount);

            // Suspend the subscriber on MikroTik and update status
            if ($invoice->subscriber) {
                $subscriber = $invoice->subscriber;
                $subscriber->status = 'Suspended';
                $subscriber->save();
                
                $mikrotikService->suspendSubscriber($subscriber);
                $this->info("Suspended {$subscriber->username} on MikroTik.");
            }

            try {
                $notificationService = app(\App\Services\NotificationService::class);
                $subName = $invoice->subscriber ? $invoice->subscriber->full_name : 'Unknown';
                $message = "🔴 *Invoice Overdue*\n\n"
                         . "*Customer:* {$subName}\n"
                         . "*Invoice #:* {$invoice->id}\n"
                         . "*Original Due Date:* {$invoice->due_date}\n"
                         . "*New Total Amount:* ₹{$invoice->total_amount} (Includes Late Fee)\n\n"
                         . "Account suspended until payment is cleared.";
                $notificationService->sendEvent('invoice_overdue', $message);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Failed to send overdue invoice notification: " . $e->getMessage());
            }

            $count++;
        }

        $this->info("Marked {$count} invoices as overdue and applied late fees.");
    }
}
