<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Subscriber;
use App\Models\Invoice;
use App\Models\Tax;
use Carbon\Carbon;

class GenerateMonthlyInvoices extends Command
{
    protected $signature = 'billing:generate-monthly';
    protected $description = 'Generate monthly invoices for all active subscribers';

    public function handle()
    {
        $this->info('Starting monthly invoice generation...');
        $currentMonth = date('Y-m');
        $dueDate = \App\Models\Invoice::calculateDueDate(date('Y-m-d')); // Due after configured days from generation
        
        $subscribers = Subscriber::where('status', 'Active')->whereNotNull('plan_id')->with('plan')->get();
        $tax = Tax::where('is_active', true)->where('name', 'GST')->first();
        $taxRate = $tax ? $tax->rate_percent : 18;

        $count = 0;
        foreach ($subscribers as $sub) {
            // Check if already invoiced this month
            $exists = Invoice::where('subscriber_id', $sub->id)
                             ->where('related_month', $currentMonth)
                             ->exists();
            if ($exists) {
                continue;
            }

            $price = $sub->plan->monthly_price ?? 0;
            $taxAmount = ($price * $taxRate) / 100;
            $total = $price + $taxAmount;

            $invoice = Invoice::create([
                'subscriber_id' => $sub->id,
                'invoice_number' => Invoice::generateNextInvoiceNumber(),
                'issue_date' => date('Y-m-d'),
                'due_date' => $dueDate,
                'subtotal' => $price,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'status' => 'Unpaid',
                'related_month' => $currentMonth,
            ]);

            $invoice->items()->create([
                'description' => 'Monthly Internet Subscription - ' . ($sub->plan->plan_name ?? 'Plan'),
                'quantity' => 1,
                'unit_price' => $price,
                'total' => $price,
            ]);

            try {
                $notificationService = app(\App\Services\NotificationService::class);
                $message = "📄 *New Invoice Generated*\n\n"
                         . "*Customer:* {$sub->full_name}\n"
                         . "*Invoice #:* {$invoice->invoice_number}\n"
                         . "*Due Date:* {$invoice->due_date}\n"
                         . "*Total Amount:* ₹{$invoice->total_amount}\n\n"
                         . "Please ensure payment is made by the due date.";
                $notificationService->sendEvent('invoice_generated', $message);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Failed to send invoice generation notification: " . $e->getMessage());
            }

            $sub->reconcileInvoicesAndPayments();

            $count++;
        }

        $this->info("Generated {$count} invoices successfully.");
    }
}
