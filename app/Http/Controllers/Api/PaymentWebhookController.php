<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PaymentWebhookController extends Controller
{
    public function __construct(
        protected PaymentGatewayService $gatewayService
    ) {}

    /**
     * Handle signed Stripe Checkout webhook events (`checkout.session.completed`, `payment_intent.succeeded`).
     */
    public function stripe(Request $request): JsonResponse
    {
        $rawPayload = $request->getContent();
        $signatureHeader = $request->header('Stripe-Signature');

        if (! $this->gatewayService->verifyStripeSignature($rawPayload, $signatureHeader)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Stripe webhook signature.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $payload = json_decode($rawPayload, true);
        if (! is_array($payload)) {
            return response()->json(['status' => 'error', 'message' => 'Malformed JSON payload.'], Response::HTTP_BAD_REQUEST);
        }

        $eventType = (string) ($payload['type'] ?? '');
        $object = $payload['data']['object'] ?? [];
        $reference = $object['metadata']['transaction_reference']
            ?? $object['client_reference_id']
            ?? null;
        $sessionId = $object['id'] ?? null;

        $transaction = PaymentTransaction::query()
            ->where('gateway', PaymentTransaction::GATEWAY_STRIPE)
            ->where(function ($q) use ($reference, $sessionId) {
                if ($reference) {
                    $q->where('transaction_reference', $reference);
                }
                if ($sessionId) {
                    $q->orWhere('gateway_session_id', $sessionId);
                }
            })
            ->first();

        if (! $transaction) {
            return response()->json(['status' => 'ignored', 'message' => 'Transaction not found.'], Response::HTTP_OK);
        }

        if (in_array($eventType, ['checkout.session.completed', 'payment_intent.succeeded'], true)) {
            $gatewayTxId = (string) ($object['payment_intent'] ?? $sessionId ?? $transaction->transaction_reference);
            $invoice = $this->gatewayService->settleSuccess($transaction, $payload, $gatewayTxId, 'card', true);

            return response()->json([
                'status' => 'success',
                'invoice_number' => $invoice->invoice_number,
                'invoice_status' => $invoice->status,
                'shipment_id' => $invoice->shipment_id,
            ]);
        }

        if (in_array($eventType, ['checkout.session.expired', 'payment_intent.payment_failed'], true)) {
            $status = $eventType === 'checkout.session.expired'
                ? PaymentTransaction::STATUS_EXPIRED
                : PaymentTransaction::STATUS_FAILED;
            $this->gatewayService->markFailed($transaction, $payload, $status);
        }

        return response()->json(['status' => 'received']);
    }

    /**
     * Handle signed Midtrans Snap payment notification webhooks.
     */
    public function midtrans(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (! $this->gatewayService->verifyMidtransSignature($payload)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Midtrans signature key.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $transaction = PaymentTransaction::where('gateway', PaymentTransaction::GATEWAY_MIDTRANS)
            ->where('transaction_reference', $orderId)
            ->first();

        if (! $transaction) {
            return response()->json(['status' => 'ignored', 'message' => 'Transaction not found.'], Response::HTTP_OK);
        }

        $txStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');
        $gatewayTxId = (string) ($payload['transaction_id'] ?? $orderId);
        $paymentType = (string) ($payload['payment_type'] ?? 'midtrans');

        if (($txStatus === 'capture' && $fraudStatus === 'accept') || $txStatus === 'settlement') {
            $invoice = $this->gatewayService->settleSuccess($transaction, $payload, $gatewayTxId, $paymentType, true);

            return response()->json([
                'status' => 'success',
                'invoice_number' => $invoice->invoice_number,
                'invoice_status' => $invoice->status,
                'shipment_id' => $invoice->shipment_id,
            ]);
        }

        if (in_array($txStatus, ['deny', 'cancel', 'expire'], true)) {
            $mapped = $txStatus === 'expire'
                ? PaymentTransaction::STATUS_EXPIRED
                : PaymentTransaction::STATUS_FAILED;
            $this->gatewayService->markFailed($transaction, $payload, $mapped);
        }

        return response()->json(['status' => 'received']);
    }
}
