<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RechargeController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'subscriber_id' => 'required|exists:subscribers,id',
            'plan_id' => 'required|exists:plans,id',
            'months' => 'required|integer|min:1'
        ]);

        \Log::info('Recharge attempt received: ', $request->all());

        $subscriber = Subscriber::findOrFail($request->subscriber_id);
        $plan = Plan::findOrFail($request->plan_id);
        $user = Auth::user();

        $totalPrice = $plan->monthly_price * $request->months;
        $isAdmin = $user->is_admin || strtolower($user->role) === 'admin';

        try {
            DB::beginTransaction();

            $reference = "RECHARGE_" . time();

            if (!$isAdmin) {
                // Check wallet balance for Reseller/LCO
                if ((float) $user->wallet_balance < (float) $totalPrice) {
                    $msg = 'Insufficient wallet balance to recharge this subscriber. Required: Rs ' . number_format($totalPrice, 2);
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $msg]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                
                // Deduct from wallet
                $user->debitWallet($totalPrice, "Recharge for " . $subscriber->username . " (Plan: " . $plan->plan_name . ")", $reference);

                // Calculate and Add Commission
                $commissionPercent = 0;
                if (strtolower($user->role) === 'reseller' && $user->reseller) {
                    $commissionPercent = $user->reseller->commission_percent;
                } elseif (strtolower($user->role) === 'lco' && $user->lco) {
                    $commissionPercent = $user->lco->commission_percent;
                }

                if ($commissionPercent > 0) {
                    $commissionAmount = $totalPrice * ($commissionPercent / 100);
                    $user->creditWallet($commissionAmount, "Commission for recharging " . $subscriber->username, "COMMISSION_" . time());
                }
            }

            // Record Recharge History
            \App\Models\Recharge::create([
                'subscriber_id' => $subscriber->id,
                'plan_id' => $plan->id,
                'plan_name' => $plan->plan_name,
                'months' => (int) $request->months,
                'amount' => $totalPrice,
                'reference' => $reference
            ]);

            $invoice = null;

            // Generate Invoice if selected
            if ($request->boolean('generate_invoice')) {
                $tax = \App\Models\Tax::where('is_active', true)->where('name', 'GST')->first();
                $taxRate = $tax ? $tax->rate_percent : 18;
                $taxAmount = round($totalPrice * ($taxRate / 100), 2);
                $grandTotal = $totalPrice + $taxAmount;

                $invoiceStatus = $request->boolean('record_payment') ? 'Paid' : 'Unpaid';

                $issueDate = date('Y-m-d');
                $dueDate = \App\Models\Invoice::calculateDueDate($issueDate);

                $invoice = \App\Models\Invoice::create([
                    'subscriber_id' => $subscriber->id,
                    'invoice_number' => \App\Models\Invoice::generateNextInvoiceNumber($issueDate),
                    'issue_date' => $issueDate,
                    'due_date' => $dueDate,
                    'subtotal' => $totalPrice,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $grandTotal,
                    'status' => $invoiceStatus,
                    'related_month' => date('Y-m'),
                ]);

                $invoice->items()->create([
                    'description' => 'Plan Recharge (' . $request->months . ' Month' . ($request->months > 1 ? 's' : '') . ') - ' . $plan->plan_name,
                    'quantity' => 1,
                    'unit_price' => $totalPrice,
                    'total' => $totalPrice,
                ]);
            }

            // Record Payment Receipt if selected
            if ($request->boolean('record_payment')) {
                $tax = \App\Models\Tax::where('is_active', true)->where('name', 'GST')->first();
                $taxRate = $tax ? $tax->rate_percent : 18;
                $taxAmount = round($totalPrice * ($taxRate / 100), 2);
                $grandTotal = $totalPrice + $taxAmount;

                \App\Models\Payment::create([
                    'subscriber_id' => $subscriber->id,
                    'invoice_id' => $invoice ? $invoice->id : null,
                    'receipt_number' => 'REC-' . strtoupper(uniqid()),
                    'amount' => $grandTotal,
                    'payment_method' => 'Cash',
                    'reference_number' => $reference,
                    'date' => date('Y-m-d'),
                    'notes' => 'Automatic payment on recharge via ' . ($user->username ?? 'System'),
                ]);
            }

            $currentExpiry = $subscriber->expiry_date ? Carbon::parse($subscriber->expiry_date) : null;
            
            if (!$currentExpiry || $currentExpiry->isPast()) {
                $newExpiry = Carbon::now()->addMonths((int) $request->months);
            } else {
                $newExpiry = $currentExpiry->copy()->addMonths((int) $request->months);
            }

            $subscriber->update([
                'plan_id' => $plan->id,
                'plan_name' => $plan->plan_name,
                'monthly_price' => $plan->monthly_price,
                'expiry_date' => $newExpiry->format('Y-m-d'),
                'expires_at' => $newExpiry->format('Y-m-d H:i:s'),
                'status' => 'Active'
            ]);

            $subscriber->reconcileInvoicesAndPayments();
            DB::commit();

            // Send subscriber data to MikroTik Router
            $routerSynced = false;
            $routerStatusMsg = '';
            
            $router = null;
            if ($subscriber->mikrotik_id) {
                $router = \App\Models\MikrotikRouter::find($subscriber->mikrotik_id);
            }
            if (!$router) {
                $router = \App\Models\MikrotikRouter::where('is_active', true)->first();
                if ($router) {
                    $subscriber->mikrotik_id = $router->id;
                    try { $subscriber->saveQuietly(); } catch (\Exception $e) {}
                }
            }

            if ($router && $router->is_active) {
                try {
                    $service = new \App\Services\MikrotikService($router);
                    $routerSynced = $service->syncSubscriberToRouter($subscriber);
                    if ($routerSynced) {
                        $routerStatusMsg = ' & synced to router (' . $router->name . ')';
                    } else {
                        $routerStatusMsg = ' (Router sync returned false)';
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Failed to sync router on recharge for subscriber {$subscriber->id}: " . $e->getMessage());
                    $routerStatusMsg = ' (Router sync error: ' . $e->getMessage() . ')';
                }
            }

            $msg = 'Subscriber recharged successfully! Expiry extended to ' . $newExpiry->format('M d, Y') . $routerStatusMsg;

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }
            return redirect()->back()->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            $msg = 'Failed to process recharge: ' . $e->getMessage();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg]);
            }
            return redirect()->back()->with('error', $msg);
        }
    }
}
