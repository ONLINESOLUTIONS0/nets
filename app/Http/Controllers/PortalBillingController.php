<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscriber;
use Carbon\Carbon;

class PortalBillingController extends Controller
{
    private function getActiveGateways()
    {
        $cashfreeAppId = trim((string) DB::table('settings')->where('key', 'cashfree_app_id')->value('value'));
        $cashfreeSecret = trim((string) DB::table('settings')->where('key', 'cashfree_secret_key')->value('value'));
        $cashfreeEnabled = DB::table('settings')->where('key', 'cashfree_enabled')->value('value') == '1' && !empty($cashfreeAppId) && !empty($cashfreeSecret);

        $razorpayKeyId = trim((string) DB::table('settings')->where('key', 'razorpay_key_id')->value('value'));
        $razorpaySecret = trim((string) DB::table('settings')->where('key', 'razorpay_key_secret')->value('value'));
        $razorpayEnabled = DB::table('settings')->where('key', 'razorpay_enabled')->value('value') == '1' && !empty($razorpayKeyId) && !empty($razorpaySecret);

        $payuMerchantKey = trim((string) DB::table('settings')->where('key', 'payu_merchant_key')->value('value'));
        $payuMerchantSalt = trim((string) DB::table('settings')->where('key', 'payu_merchant_salt')->value('value'));
        $payuEnabled = DB::table('settings')->where('key', 'payu_enabled')->value('value') == '1' && !empty($payuMerchantKey) && !empty($payuMerchantSalt);

        $gateways = [];
        if ($razorpayEnabled) $gateways['razorpay'] = ['label' => 'Razorpay', 'key_id' => $razorpayKeyId, 'secret' => $razorpaySecret];
        if ($cashfreeEnabled) $gateways['cashfree'] = ['label' => 'Cashfree', 'app_id' => $cashfreeAppId, 'secret' => $cashfreeSecret];
        if ($payuEnabled) $gateways['payu'] = ['label' => 'PayU Money', 'merchant_key' => $payuMerchantKey, 'salt' => $payuMerchantSalt];

        return $gateways;
    }

    public function index()
    {
        $subscriber = Auth::guard('subscriber')->user();
        
        // Fetch invoices
        if (class_exists(Invoice::class)) {
            $invoices = Invoice::where('subscriber_id', $subscriber->id)->orderBy('issue_date', 'desc')->get();
        } else {
            $invoices = DB::table('invoices')->where('subscriber_id', $subscriber->id)->orderBy('issue_date', 'desc')->get();
        }

        // Fetch payments
        if (class_exists(Payment::class)) {
            $payments = Payment::where('subscriber_id', $subscriber->id)->orderBy('date', 'desc')->get();
        } else {
            $payments = DB::table('payments')->where('subscriber_id', $subscriber->id)->orderBy('date', 'desc')->get();
        }

        // Calculate total outstanding amount for all unpaid/overdue invoices
        $unpaidInvoices = collect($invoices)->filter(function($inv) {
            $st = is_object($inv) ? $inv->status : ($inv['status'] ?? '');
            return strtolower($st) !== 'paid';
        });
        $totalOutstanding = $unpaidInvoices->sum(function($inv) {
            return is_object($inv) ? $inv->total_amount : ($inv['total_amount'] ?? 0);
        });

        $activeGateways = $this->getActiveGateways();

        // Calculate GST Tax
        $taxRate = DB::table('taxes')->where('is_active', true)->where('name', 'GST')->value('rate_percent') ?? 18;
        $taxAmount = ($subscriber->monthly_price * $taxRate) / 100;
        $totalAmount = $subscriber->monthly_price + $taxAmount;

        return view('portal.billing.index', compact('subscriber', 'invoices', 'payments', 'activeGateways', 'taxAmount', 'totalAmount', 'unpaidInvoices', 'totalOutstanding'));
    }

    public function processPayment(Request $request)
    {
        $subscriber = Auth::guard('subscriber')->user();
        $activeGateways = $this->getActiveGateways();

        if (empty($activeGateways)) {
            return back()->with('error', 'Payment gateway is not fully configured.');
        }

        $selectedGateway = $request->input('gateway_type');
        if (!$selectedGateway || !isset($activeGateways[$selectedGateway])) {
            $selectedGateway = key($activeGateways);
        }

        if ($request->has('invoice_id')) {
            $inv = DB::table('invoices')->where('id', $request->invoice_id)->where('subscriber_id', $subscriber->id)->first();
            if (!$inv || strtolower($inv->status) === 'paid') {
                return back()->with('error', 'Invoice not found or already paid.');
            }
            $amount = $inv->total_amount;
            $orderId = 'INV_' . $inv->id . '_' . time() . rand(10, 99);
        } elseif ($request->has('pay_all_outstanding')) {
            $unpaidInvoices = DB::table('invoices')->where('subscriber_id', $subscriber->id)->where('status', '!=', 'Paid')->get();
            $amount = $unpaidInvoices->sum('total_amount');
            if ($amount <= 0) {
                return back()->with('error', 'No outstanding invoices to pay.');
            }
            $orderId = 'ALLINV_' . $subscriber->id . '_' . time() . rand(10, 99);
        } else {
            $request->validate([
                'amount' => 'required|numeric|min:1'
            ]);
            $amount = $request->amount;
            $orderId = 'ORD_' . time() . rand(100, 999);
        }

        $phoneDigits = preg_replace('/[^0-9]/', '', $subscriber->phone ?? '');
        if (strlen($phoneDigits) > 10 && str_starts_with($phoneDigits, '91')) {
            $phoneDigits = substr($phoneDigits, 2);
        }
        if (strlen($phoneDigits) !== 10) {
            $phoneDigits = '9999999999';
        }

        // 1. RAZORPAY
        if ($selectedGateway === 'razorpay') {
            $razorpayKeyId = $activeGateways['razorpay']['key_id'];
            $razorpaySecret = $activeGateways['razorpay']['secret'];
            $amountPaise = (int) round($amount * 100);

            $ch = curl_init('https://api.razorpay.com/v1/orders');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'amount' => $amountPaise,
                'currency' => 'INR',
                'receipt' => $orderId
            ]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode($razorpayKeyId . ':' . $razorpaySecret)
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $responseData = json_decode($response, true);

            if ($httpCode == 200 && isset($responseData['id'])) {
                $razorpayOrderId = $responseData['id'];
                $companyName = DB::table('settings')->where('key', 'company_name')->value('value') ?? 'ABSNET';
                return view('portal.billing.razorpay_checkout', compact('subscriber', 'amount', 'razorpayKeyId', 'orderId', 'razorpayOrderId', 'phoneDigits', 'companyName'));
            } else {
                \Log::error('Razorpay Order Error', ['response' => $response]);
                $errorMsg = 'Failed to initialize Razorpay checkout.';
                if (isset($responseData['error']['description'])) {
                    $errorMsg .= ' Razorpay says: ' . $responseData['error']['description'];
                }
                return back()->with('error', $errorMsg);
            }
        }

        // 2. CASHFREE
        if ($selectedGateway === 'cashfree') {
            $cashfreeAppId = $activeGateways['cashfree']['app_id'];
            $cashfreeSecret = $activeGateways['cashfree']['secret'];
            $environment = DB::table('settings')->where('key', 'cashfree_environment')->value('value') ?? 'sandbox';
            $isProduction = in_array(strtolower($environment), ['production', 'live']);
            $apiUrl = $isProduction ? 'https://api.cashfree.com/pg/orders' : 'https://sandbox.cashfree.com/pg/orders';

            $cashfreeCallbackBase = DB::table('settings')->where('key', 'cashfree_callback_url')->value('value');
            $callbackUrl = $cashfreeCallbackBase
                ? rtrim($cashfreeCallbackBase, '/') . '/portal/billing/callback?order_id={order_id}'
                : route('portal.billing.callback') . '?order_id={order_id}';

            if (str_starts_with($callbackUrl, 'http://')) {
                $callbackUrl = 'https://' . substr($callbackUrl, 7);
            }

            $orderData = [
                'order_id' => $orderId,
                'order_amount' => round($amount, 2),
                'order_currency' => 'INR',
                'customer_details' => [
                    'customer_id' => 'SUB_' . $subscriber->id,
                    'customer_name' => $subscriber->full_name ?: ($subscriber->username ?: 'Subscriber'),
                    'customer_email' => $subscriber->email ?: 'no-email@absnet.in',
                    'customer_phone' => $phoneDigits
                ],
                'order_meta' => [
                    'return_url' => $callbackUrl,
                ]
            ];

            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'x-client-id: ' . $cashfreeAppId,
                'x-client-secret: ' . $cashfreeSecret,
                'x-api-version: 2023-08-01'
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $responseData = json_decode($response, true);

            if ($httpCode == 200 && isset($responseData['payment_session_id'])) {
                $paymentSessionId = $responseData['payment_session_id'];
                return view('portal.billing.checkout', compact('subscriber', 'amount', 'cashfreeAppId', 'orderId', 'paymentSessionId', 'environment'));
            } else {
                \Log::error('Cashfree Order Error', ['response' => $response]);
                $errorMsg = 'Failed to initialize payment gateway. Check your Cashfree credentials.';
                if (isset($responseData['message'])) {
                    $errorMsg .= ' Cashfree says: ' . $responseData['message'];
                }
                return back()->with('error', $errorMsg);
            }
        }

        // 3. PAYU
        if ($selectedGateway === 'payu') {
            $payuKey = $activeGateways['payu']['merchant_key'];
            $payuSalt = $activeGateways['payu']['salt'];
            $environment = DB::table('settings')->where('key', 'payu_environment')->value('value') ?? 'test';
            $payuUrl = in_array(strtolower($environment), ['production', 'live']) ? 'https://secure.payu.in/_payment' : 'https://test.payu.in/_payment';
            $productInfo = 'Internet Plan Renewal';
            $firstName = $subscriber->full_name ?: ($subscriber->username ?: 'Subscriber');
            $email = $subscriber->email ?: 'no-email@absnet.in';
            $payuAmount = number_format((float)$amount, 2, '.', '');

            $hashString = "{$payuKey}|{$orderId}|{$payuAmount}|{$productInfo}|{$firstName}|{$email}|||||||||||{$payuSalt}";
            $hash = strtolower(hash('sha512', $hashString));

            $surl = route('portal.billing.payu.callback');
            $furl = route('portal.billing.payu.callback');

            return view('portal.billing.payu_checkout', compact('subscriber', 'amount', 'payuAmount', 'orderId', 'payuUrl', 'payuKey', 'productInfo', 'firstName', 'email', 'phoneDigits', 'hash', 'surl', 'furl'));
        }

        return back()->with('error', 'Unsupported payment gateway selection.');
    }

    public function callback(Request $request)
    {
        $subscriber = Auth::guard('subscriber')->user();
        
        $orderId = $request->query('order_id') ?? $request->order_id;
        if (!$orderId) {
            return redirect()->route('portal.billing')->with('error', 'Invalid payment return. No order ID found.');
        }

        $environment = DB::table('settings')->where('key', 'cashfree_environment')->value('value') ?? 'sandbox';
        $apiUrl = $environment === 'production' ? "https://api.cashfree.com/pg/orders/{$orderId}" : "https://sandbox.cashfree.com/pg/orders/{$orderId}";
        
        $cashfreeAppId = DB::table('settings')->where('key', 'cashfree_app_id')->value('value');
        $cashfreeSecret = DB::table('settings')->where('key', 'cashfree_secret_key')->value('value');

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'x-client-id: ' . $cashfreeAppId,
            'x-client-secret: ' . $cashfreeSecret,
            'x-api-version: 2023-08-01'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode != 200) {
            return redirect()->route('portal.billing')->with('error', 'Unable to verify payment status with gateway.');
        }

        $orderData = json_decode($response, true);

        if (isset($orderData['order_status']) && $orderData['order_status'] === 'PAID') {
            $amountPaid = $orderData['order_amount'] ?? 0;
            return $this->finalizePaymentSuccess($subscriber, $orderId, $orderId, $amountPaid, 'Cashfree');
        }

        return redirect()->route('portal.billing')->with('error', 'Payment failed or was incomplete.');
    }

    public function razorpayCallback(Request $request)
    {
        $subscriber = Auth::guard('subscriber')->user();
        
        $rzpPaymentId = $request->input('razorpay_payment_id');
        $rzpOrderId = $request->input('razorpay_order_id');
        $rzpSignature = $request->input('razorpay_signature');
        $internalOrderId = $request->input('internal_order_id');

        if (!$rzpPaymentId || !$rzpOrderId || !$rzpSignature) {
            return redirect()->route('portal.billing')->with('error', 'Payment verification failed: missing payment signatures.');
        }

        $razorpaySecret = trim((string) DB::table('settings')->where('key', 'razorpay_key_secret')->value('value'));
        $generatedSignature = hash_hmac('sha256', $rzpOrderId . '|' . $rzpPaymentId, $razorpaySecret);

        if (hash_equals($generatedSignature, $rzpSignature)) {
            $razorpayKeyId = trim((string) DB::table('settings')->where('key', 'razorpay_key_id')->value('value'));
            $ch = curl_init("https://api.razorpay.com/v1/payments/{$rzpPaymentId}");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Basic ' . base64_encode($razorpayKeyId . ':' . $razorpaySecret)
            ]);
            $response = curl_exec($ch);
            curl_close($ch);
            $payData = json_decode($response, true);

            $amountPaid = isset($payData['amount']) ? ($payData['amount'] / 100) : 0;

            return $this->finalizePaymentSuccess($subscriber, $internalOrderId ?? $rzpPaymentId, $rzpPaymentId, $amountPaid, 'Razorpay');
        }

        return redirect()->route('portal.billing')->with('error', 'Payment verification failed: invalid signature.');
    }

    public function payuCallback(Request $request)
    {
        $subscriber = Auth::guard('subscriber')->user();
        
        $status = $request->input('status');
        $txnid = $request->input('txnid');
        $amount = $request->input('amount');
        $email = $request->input('email');
        $firstname = $request->input('firstname');
        $productinfo = $request->input('productinfo');
        $postedHash = $request->input('hash');
        $key = $request->input('key');

        $payuMerchantSalt = trim((string) DB::table('settings')->where('key', 'payu_merchant_salt')->value('value'));

        if ($status === 'success' && $txnid && $postedHash) {
            $retHashSeq = "{$payuMerchantSalt}|{$status}|||||||||||{$email}|{$firstname}|{$productinfo}|{$amount}|{$txnid}|{$key}";
            $calculatedHash = strtolower(hash('sha512', $retHashSeq));

            if (hash_equals($calculatedHash, strtolower($postedHash))) {
                return $this->finalizePaymentSuccess($subscriber, $txnid, $txnid, (float)$amount, 'PayU');
            }
        }

        return redirect()->route('portal.billing')->with('error', 'PayU payment failed or signature verification failed.');
    }

    private function finalizePaymentSuccess($subscriber, $orderId, $referenceNumber, $amountPaid, $paymentMethod)
    {
        $payment = DB::table('payments')->where('reference_number', $referenceNumber)->first();
        
        if (!$payment && $amountPaid > 0) {
            $paymentId = DB::table('payments')->insertGetId([
                'subscriber_id' => $subscriber->id,
                'amount' => $amountPaid,
                'payment_method' => $paymentMethod,
                'reference_number' => $referenceNumber,
                'receipt_number' => 'RCPT-' . strtoupper(uniqid()),
                'date' => Carbon::now()->toDateString(),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ]);

            if (str_starts_with($orderId, 'INV_')) {
                $parts = explode('_', $orderId);
                $invId = $parts[1] ?? null;
                if ($invId) {
                    DB::table('invoices')->where('id', $invId)->update([
                        'status' => 'Paid',
                        'updated_at' => Carbon::now()
                    ]);
                    DB::table('payments')->where('id', $paymentId)->update(['invoice_id' => $invId]);
                }
                return redirect()->route('portal.billing')->with('success', 'Payment successful! Invoice has been marked as Paid.')->with('latest_payment_id', $paymentId);
            } elseif (str_starts_with($orderId, 'ALLINV_')) {
                DB::table('invoices')->where('subscriber_id', $subscriber->id)
                    ->where('status', '!=', 'Paid')
                    ->update([
                        'status' => 'Paid',
                        'updated_at' => Carbon::now()
                    ]);

                $subModel = Subscriber::find($subscriber->id);
                if ($subModel) {
                    $currentExpiry = $subModel->expiry_date ? Carbon::parse($subModel->expiry_date) : null;
                    $newExpiry = (!$currentExpiry || $currentExpiry->isPast()) ? Carbon::now()->addMonth() : $currentExpiry->addMonth();
                    $subModel->expiry_date = $newExpiry->toDateString();
                    $subModel->status = 'Active';
                    $subModel->save();

                    // Re-sync subscriber to MikroTik and remove any firewall drop rules
                    if ($subModel->mikrotik_id) {
                        try {
                            $router = \App\Models\MikrotikRouter::find($subModel->mikrotik_id);
                            if ($router && $router->is_active) {
                                $mkService = new \App\Services\MikrotikService($router);
                                $mkService->syncSubscriberToRouter($subModel);
                            }
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error("Portal renewal router sync failed for subscriber {$subModel->id}: " . $e->getMessage());
                        }
                    }
                }

                return redirect()->route('portal.billing')->with('success', 'Payment successful! All outstanding invoices have been paid.')->with('latest_payment_id', $paymentId);
            } else {
                $subModel = Subscriber::find($subscriber->id);
                if ($subModel) {
                    $currentExpiry = $subModel->expiry_date ? Carbon::parse($subModel->expiry_date) : null;
                    $newExpiry = (!$currentExpiry || $currentExpiry->isPast()) ? Carbon::now()->addMonth() : $currentExpiry->addMonth();
                    $subModel->expiry_date = $newExpiry->toDateString();
                    $subModel->status = 'Active';
                    $subModel->save();

                    // Re-sync subscriber to MikroTik and remove any firewall drop rules
                    if ($subModel->mikrotik_id) {
                        try {
                            $router = \App\Models\MikrotikRouter::find($subModel->mikrotik_id);
                            if ($router && $router->is_active) {
                                $mkService = new \App\Services\MikrotikService($router);
                                $mkService->syncSubscriberToRouter($subModel);
                            }
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error("Portal renewal router sync failed for subscriber {$subModel->id}: " . $e->getMessage());
                        }
                    }
                }

                // Generate Paid Invoice for successful portal recharge
                $tax = \App\Models\Tax::where('is_active', true)->where('name', 'GST')->first();
                $taxRate = $tax ? $tax->rate_percent : 18;

                $subtotal = round($amountPaid / (1 + ($taxRate / 100)), 2);
                $taxAmount = round($amountPaid - $subtotal, 2);

                $issueDate = Carbon::now()->toDateString();
                $dueDate = Invoice::calculateDueDate($issueDate);
                $invNum = Invoice::generateNextInvoiceNumber($issueDate);

                $invoice = Invoice::create([
                    'subscriber_id' => $subscriber->id,
                    'invoice_number' => $invNum,
                    'issue_date' => $issueDate,
                    'due_date' => $dueDate,
                    'subtotal' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $amountPaid,
                    'status' => 'Paid',
                    'related_month' => Carbon::now()->format('Y-m'),
                ]);

                $planName = $subModel->plan_name ?? ($subModel->plan->plan_name ?? 'Internet Plan Renewal');

                $invoice->items()->create([
                    'description' => 'Plan Recharge (1 Month) - ' . $planName,
                    'quantity' => 1,
                    'unit_price' => $subtotal,
                    'total' => $subtotal,
                ]);

                DB::table('payments')->where('id', $paymentId)->update(['invoice_id' => $invoice->id]);

                return redirect()->route('portal.billing')->with('success', "Payment successful! Recharge invoice {$invNum} generated.")->with('latest_payment_id', $paymentId);
            }
        } else if ($payment) {
            return redirect()->route('portal.billing')->with('success', 'Payment was already processed.')->with('latest_payment_id', $payment->id);
        }

        return redirect()->route('portal.billing')->with('error', 'Payment failed or was incomplete.');
    }

    public function printReceipt($id)
    {
        $subscriber = Auth::guard('subscriber')->user();
        
        $payment = DB::table('payments')
            ->where('id', $id)
            ->where('subscriber_id', $subscriber->id)
            ->first();

        if (!$payment) {
            abort(404, 'Payment receipt not found.');
        }

        $company = DB::table('settings')->where('group', 'company_profile')->pluck('value', 'key')->toArray();

        $invoice = null;
        if (!empty($payment->invoice_id)) {
            $invoice = DB::table('invoices')->where('id', $payment->invoice_id)->first();
        }

        return view('portal.billing.receipt_print', compact('payment', 'subscriber', 'company', 'invoice'));
    }

    public function viewInvoice($id)
    {
        $subscriber = Auth::guard('subscriber')->user();
        if (class_exists(Invoice::class)) {
            $invoice = Invoice::with(['subscriber.kyc', 'items', 'payments'])
                ->where('subscriber_id', $subscriber->id)
                ->findOrFail($id);
        } else {
            $invoice = DB::table('invoices')->where('id', $id)->where('subscriber_id', $subscriber->id)->first();
            if (!$invoice) abort(404);
            $invoice->subscriber = $subscriber;
            $invoice->items = [];
            $invoice->payments = [];
        }

        return view('invoices.print', compact('invoice'));
    }

    public function printInvoice($id)
    {
        $subscriber = Auth::guard('subscriber')->user();
        if (class_exists(Invoice::class)) {
            $invoice = Invoice::with(['subscriber.kyc', 'items', 'payments'])
                ->where('subscriber_id', $subscriber->id)
                ->findOrFail($id);
        } else {
            $invoice = DB::table('invoices')->where('id', $id)->where('subscriber_id', $subscriber->id)->first();
            if (!$invoice) abort(404);
            $invoice->subscriber = $subscriber;
            $invoice->items = [];
            $invoice->payments = [];
        }

        return view('invoices.print', compact('invoice'));
    }
}
