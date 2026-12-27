<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Signed server-to-server Payment Gateway Webhooks (Razorpay & Cashfree).
 * Handles asynchronous UPI / NetBanking captures when customers close the WebView before redirect.
 */
class PaymentWebhookController extends Controller
{
    public function handleRazorpay(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $secret = trim((string) DB::table('settings')->where('key', 'razorpay_webhook_secret')->value('value'));

        if ($secret === '') {
            return response()->json(['status' => 'error', 'message' => 'Razorpay webhook secret not configured.'], 503);
        }
        if ($signature === '' || !hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid webhook signature.'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return response()->json(['status' => 'error', 'message' => 'Malformed payload.'], 400);
        }

        $event = (string) ($payload['event'] ?? '');
        if (!in_array($event, ['payment.captured', 'order.paid'], true)) {
            return response()->json(['status' => 'ignored', 'event' => $event]);
        }

        $entity = $payload['payload']['payment']['entity'] ?? [];
        $gatewayOrderId = (string) ($entity['order_id'] ?? ($payload['payload']['order']['entity']['id'] ?? ''));
        $gatewayPaymentId = (string) ($entity['id'] ?? '');

        if ($gatewayOrderId === '' || $gatewayPaymentId === '') {
            return response()->json(['status' => 'ignored', 'reason' => 'missing_order_or_payment_id']);
        }

        return $this->settleByOrderIndex('razorpay', $gatewayOrderId, $gatewayPaymentId);
    }

    public function handleCashfree(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('x-webhook-signature', '');
        $timestamp = (string) $request->header('x-webhook-timestamp', '');

        $secret = trim((string) DB::table('settings')->where('key', 'cashfree_webhook_secret')->value('value'));
        if ($secret === '') {
            $secret = trim((string) DB::table('settings')->where('key', 'cashfree_secret_key')->value('value'));
        }

        if ($secret === '') {
            return response()->json(['status' => 'error', 'message' => 'Cashfree webhook secret not configured.'], 503);
        }
        $expectedSig = base64_encode(hash_hmac('sha256', $timestamp . $rawBody, $secret, true));
        if ($signature === '' || $timestamp === '' || !hash_equals($expectedSig, $signature)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Cashfree webhook signature.'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return response()->json(['status' => 'error', 'message' => 'Malformed payload.'], 400);
        }

        $data = $payload['data'] ?? [];
        $orderStatus = strtoupper((string) ($data['order']['order_status'] ?? ''));
        $paymentStatus = strtoupper((string) ($data['payment']['payment_status'] ?? ''));
        if (!in_array($orderStatus, ['PAID', 'SUCCESS'], true) && !in_array($paymentStatus, ['PAID', 'SUCCESS'], true)) {
            return response()->json(['status' => 'ignored', 'order_status' => $orderStatus ?: $paymentStatus]);
        }

        $gatewayOrderId = (string) ($data['order']['order_id'] ?? '');
        $gatewayPaymentId = (string) ($data['payment']['cf_payment_id'] ?? $gatewayOrderId);
        if ($gatewayOrderId === '') {
            return response()->json(['status' => 'ignored', 'reason' => 'missing_order_id']);
        }

        return $this->settleByOrderIndex('cashfree', $gatewayOrderId, $gatewayPaymentId);
    }

    protected function settleByOrderIndex(string $gateway, string $gatewayOrderId, string $gatewayPaymentId): JsonResponse
    {
        $index = Cache::get("pay_order_idx:{$gateway}:{$gatewayOrderId}");
        if (!is_array($index) || empty($index['token']) || empty($index['scope'])) {
            Log::info("Payment webhook received for untracked {$gateway} order {$gatewayOrderId}");
            return response()->json(['status' => 'ignored', 'reason' => 'order_not_indexed']);
        }

        if ($index['scope'] === 'customer') {
            $res = app(CustomerApiController::class)->settleOrderFromWebhook($index['token'], $gatewayPaymentId);
        } else {
            $res = app(EngineerApiController::class)->settleOrderFromWebhook($index['token'], $gatewayPaymentId);
        }

        if (!$res['ok']) {
            return response()->json(['status' => 'ignored', 'reason' => $res['message'] ?? 'expired']);
        }

        return response()->json([
            'status' => 'ok',
            'scope' => $index['scope'],
            'receipt_number' => $res['receipt_number'] ?? null,
        ]);
    }
}
