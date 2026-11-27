<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = WalletTransaction::query();
        
        if ($user->is_admin || strtolower($user->role) === 'admin') {
            // Admin can see all transactions and users
            $query->with('user');
            if ($request->filled('user_id')) {
                $query->where('user_id', $request->user_id);
            }
        } else {
            // Reseller/LCO sees only their own
            $query->where('user_id', $user->id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $transactions = clone $query;
        $totalCredit = (clone $query)->where('type', 'credit')->sum('amount');
        $totalDebit = (clone $query)->where('type', 'debit')->sum('amount');

        $transactions = $transactions->orderBy('created_at', 'desc')->paginate(50)->appends($request->all());

        if ($user->is_admin || strtolower($user->role) === 'admin') {
            $users = User::whereIn('role', ['reseller', 'lco'])->get();
            return view('wallet.index', compact('transactions', 'user', 'users', 'totalCredit', 'totalDebit'));
        } else {
            return view('wallet.index', compact('transactions', 'user', 'totalCredit', 'totalDebit'));
        }
    }

    public function addFunds(Request $request)
    {
        $admin = Auth::user();
        if (!$admin->is_admin && strtolower($admin->role) !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:255'
        ]);

        try {
            DB::beginTransaction();
            $targetUser = User::findOrFail($request->user_id);
            $targetUser->creditWallet(
                $request->amount, 
                $request->description ?? 'Funds added by Admin', 
                'ADMIN_FUND_' . time()
            );
            DB::commit();
            return redirect()->back()->with('success', 'Funds added successfully to ' . $targetUser->username . '.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to add funds: ' . $e->getMessage());
        }
    }

    public function processOnlinePayment(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'amount' => 'required|numeric|min:1'
        ]);
        
        $amount = $request->amount;

        $razorpayKeyId = trim((string) DB::table('settings')->where('key', 'razorpay_key_id')->value('value'));
        $razorpaySecret = trim((string) DB::table('settings')->where('key', 'razorpay_key_secret')->value('value'));
        $razorpayEnabled = DB::table('settings')->where('key', 'razorpay_enabled')->value('value') == '1' && !empty($razorpayKeyId) && !empty($razorpaySecret);

        if ($razorpayEnabled) {
            $amountPaise = (int) round($amount * 100);
            $orderId = 'WALLET_' . time() . rand(100, 999);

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
                return view('wallet.razorpay_checkout', compact('user', 'amount', 'razorpayKeyId', 'orderId', 'razorpayOrderId', 'companyName'));
            }
        }

        $cashfreeAppId = trim((string) DB::table('settings')->where('key', 'cashfree_app_id')->value('value'));
        $cashfreeSecret = trim((string) DB::table('settings')->where('key', 'cashfree_secret_key')->value('value'));
        $cashfreeEnabled = DB::table('settings')->where('key', 'cashfree_enabled')->value('value') == '1';
        
        if (!$cashfreeEnabled || empty($cashfreeAppId) || empty($cashfreeSecret)) {
            return back()->with('error', 'Payment gateway is not fully configured. Please contact the administrator.');
        }

        $environment = DB::table('settings')->where('key', 'cashfree_environment')->value('value') ?? 'sandbox';
        $isProduction = in_array(strtolower($environment), ['production', 'live']);
        $apiUrl = $isProduction ? 'https://api.cashfree.com/pg/orders' : 'https://sandbox.cashfree.com/pg/orders';

        $orderId = 'WALLET_' . time() . rand(100, 999);
        
        $cashfreeCallbackBase = DB::table('settings')->where('key', 'cashfree_callback_url')->value('value');
        $callbackUrl = $cashfreeCallbackBase
            ? rtrim($cashfreeCallbackBase, '/') . '/wallet/callback?order_id={order_id}'
            : route('wallet.callback') . '?order_id={order_id}';

        if (str_starts_with($callbackUrl, 'http://')) {
            $callbackUrl = 'https://' . substr($callbackUrl, 7);
        }

        $orderData = [
            'order_id' => $orderId,
            'order_amount' => round($amount, 2),
            'order_currency' => 'INR',
            'customer_details' => [
                'customer_id' => 'USR_' . $user->id,
                'customer_name' => $user->username,
                'customer_email' => 'no-email@absnet.in',
                'customer_phone' => '9999999999'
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
            return view('wallet.checkout', compact('user', 'amount', 'cashfreeAppId', 'orderId', 'paymentSessionId', 'environment'));
        } else {
            \Log::error('Wallet Cashfree Order Error', ['response' => $response]);
            $errorMsg = 'Failed to initialize payment gateway. Check configuration.';
            if (isset($responseData['message'])) {
                $errorMsg .= ' Cashfree says: ' . $responseData['message'];
            }
            return back()->with('error', $errorMsg);
        }
    }

    public function paymentCallback(Request $request)
    {
        $user = Auth::user();
        
        $orderId = $request->query('order_id') ?? $request->order_id;
        if (!$orderId) {
            return redirect()->route('wallet.index')->with('error', 'Invalid payment return. No order ID found.');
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
            return redirect()->route('wallet.index')->with('error', 'Unable to verify payment status with gateway.');
        }

        $orderData = json_decode($response, true);

        if (isset($orderData['order_status']) && $orderData['order_status'] === 'PAID') {
            $amountPaid = $orderData['order_amount'] ?? 0;
            return $this->finalizeWalletCredit($user, $orderId, $amountPaid);
        }

        return redirect()->route('wallet.index')->with('error', 'Payment failed or was incomplete.');
    }

    public function razorpayCallback(Request $request)
    {
        $user = Auth::user();
        
        $rzpPaymentId = $request->input('razorpay_payment_id');
        $rzpOrderId = $request->input('razorpay_order_id');
        $rzpSignature = $request->input('razorpay_signature');

        if (!$rzpPaymentId || !$rzpOrderId || !$rzpSignature) {
            return redirect()->route('wallet.index')->with('error', 'Payment verification failed: missing payment signatures.');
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

            return $this->finalizeWalletCredit($user, $rzpPaymentId, $amountPaid);
        }

        return redirect()->route('wallet.index')->with('error', 'Payment verification failed: invalid signature.');
    }

    public function payuCallback(Request $request)
    {
        $user = Auth::user();

        $status = $request->input('status');
        $txnid = $request->input('txnid');
        $amount = $request->input('amount');
        $email = $request->input('email');
        $firstname = $request->input('firstname');
        $productinfo = $request->input('productinfo');
        $postedHash = $request->input('hash');
        $key = $request->input('key');

        $payuMerchantSalt = trim((string) DB::table('settings')->where('key', 'payu_merchant_salt')->value('value'));

        if ($status === 'success' && $txnid && $postedHash && $payuMerchantSalt !== '') {
            $retHashSeq = "{$payuMerchantSalt}|{$status}|||||||||||{$email}|{$firstname}|{$productinfo}|{$amount}|{$txnid}|{$key}";
            $calculatedHash = strtolower(hash('sha512', $retHashSeq));

            if (hash_equals($calculatedHash, strtolower((string) $postedHash))) {
                return $this->finalizeWalletCredit($user, $txnid, (float) $amount);
            }
        }

        return redirect()->route('wallet.index')->with('error', 'PayU payment failed or signature verification failed.');
    }

    private function finalizeWalletCredit($user, $referenceId, $amountPaid)
    {
        $exists = WalletTransaction::where('reference_id', $referenceId)->exists();
        
        if (!$exists && $amountPaid > 0) {
            try {
                DB::beginTransaction();
                $user->creditWallet($amountPaid, 'Online Wallet Funding', $referenceId);
                DB::commit();
                return redirect()->route('wallet.index')->with('success', 'Payment successful! Funds have been added to your wallet.');
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->route('wallet.index')->with('error', 'Payment successful, but failed to credit wallet. Contact Admin.');
            }
        } else if ($exists) {
            return redirect()->route('wallet.index')->with('success', 'Payment was already processed.');
        }

        return redirect()->route('wallet.index')->with('error', 'Payment failed or was incomplete.');
    }
}
