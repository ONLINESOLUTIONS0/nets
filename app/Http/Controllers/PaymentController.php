<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Voucher;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['subscriber', 'invoice']);
        
        if ($request->has('search')) {
            $search = $request->search;
            $query->where('receipt_number', 'like', "%{$search}%")
                  ->orWhereHas('subscriber', function($q) use ($search) {
                      $q->where('username', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%");
                  });
        }

        $payments = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(50);
        return view('payments.index', compact('payments'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subscriber_id' => 'required|exists:subscribers,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,UPI,Bank Transfer,Credit Card,Gateway',
            'reference_number' => 'nullable|string',
            'date' => 'required|date',
            'notes' => 'nullable|string',
            'deposit_account_id' => 'required|exists:chart_of_accounts,id',
        ]);

        DB::transaction(function () use ($request) {
            $receiptNumber = 'REC-' . strtoupper(uniqid());

            $payment = Payment::create([
                'subscriber_id' => $request->subscriber_id,
                'invoice_id' => $request->invoice_id,
                'receipt_number' => $receiptNumber,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'reference_number' => $request->reference_number,
                'date' => $request->date,
                'notes' => $request->notes,
            ]);

            // If linked to invoice, update invoice status
            if ($request->invoice_id) {
                $invoice = Invoice::with('subscriber')->find($request->invoice_id);
                $totalPaid = Payment::where('invoice_id', $invoice->id)->sum('amount');
                
                if ($totalPaid >= $invoice->total_amount) {
                    $invoice->status = 'Paid';
                    
                    // Activate user on DB & MikroTik
                    if ($invoice->subscriber) {
                        $sub = $invoice->subscriber;
                        if (in_array($sub->status, ['Suspended', 'Expired', 'Deactivated'])) {
                            $sub->status = 'Active';
                            $sub->save();
                        }
                        try {
                            $mikrotikService = app(\App\Services\MikrotikService::class);
                            $mikrotikService->activatePppoeUser($sub);
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::warning("Payment recorded but MikroTik activation failed for subscriber {$sub->id}: " . $e->getMessage());
                        }
                    }
                } else {
                    $invoice->status = 'Partial';
                }
                $invoice->save();
            }

            // Create Receipt Voucher in Accounting
            $depositAccount = ChartOfAccount::find($request->deposit_account_id);
            // We need an Income or Accounts Receivable account for the credit side.
            // For now, let's just find the first Income account or create one if it doesn't exist
            $incomeAccount = ChartOfAccount::where('type', 'Income')->first();
            if (!$incomeAccount) {
                $incomeAccount = ChartOfAccount::create([
                    'code' => '4000',
                    'name' => 'Subscription Revenue',
                    'type' => 'Income'
                ]);
            }

            $voucher = Voucher::create([
                'voucher_number' => 'RCT-' . date('Ymd') . '-' . rand(1000, 9999),
                'date' => $request->date,
                'type' => 'Receipt',
                'total_amount' => $request->amount,
                'reference' => $receiptNumber,
                'narration' => 'Payment from Subscriber #' . $request->subscriber_id . ' via ' . $request->payment_method,
            ]);

            // Debit the deposit account (e.g. Cash/Bank)
            $voucher->journalEntries()->create([
                'chart_of_account_id' => $depositAccount->id,
                'debit' => $request->amount,
                'credit' => 0,
            ]);
            $depositAccount->current_balance += $request->amount; // Asset increases with Debit
            $depositAccount->save();

            // Credit the Income account
            $voucher->journalEntries()->create([
                'chart_of_account_id' => $incomeAccount->id,
                'debit' => 0,
                'credit' => $request->amount,
            ]);
            $incomeAccount->current_balance += $request->amount; // Income increases with Credit
            $incomeAccount->save();

            // Reconcile invoices and subscriber balance
            $subscriber = \App\Models\Subscriber::find($request->subscriber_id);
            if ($subscriber) {
                $subscriber->reconcileInvoicesAndPayments();
            }
        });

        return redirect()->back()->with('success', 'Payment recorded successfully and voucher generated.');
    }
}
