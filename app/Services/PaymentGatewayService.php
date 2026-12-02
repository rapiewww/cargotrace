<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\FreightQuote;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\PaymentTransaction;
use App\Models\Shipment;
use App\Models\User;
use App\Support\Awb;
use App\Support\Iso6346;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentGatewayService
{
    public function __construct(
        protected CurrencyService $currencyService,
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService,
        protected AuditService $auditService
    ) {}

    /**
     * Initiate a Stripe (USD/EUR) or Midtrans (IDR) checkout session for an ISSUED invoice.
     */
    public function initiateCheckout(Invoice $invoice, User $payer, string $gateway, ?string $paymentMethod = null): PaymentTransaction
    {
        $gateway = strtoupper(trim($gateway));
        if (! in_array($gateway, [PaymentTransaction::GATEWAY_STRIPE, PaymentTransaction::GATEWAY_MIDTRANS], true)) {
            throw ValidationException::withMessages([
                'gateway' => 'Unsupported payment gateway. Choose STRIPE or MIDTRANS.',
            ]);
        }

        if ($invoice->status !== Invoice::STATUS_ISSUED) {
            throw ValidationException::withMessages([
                'invoice' => "Invoice {$invoice->invoice_number} is {$invoice->status} and cannot be paid.",
            ]);
        }

        $settlement = $this->resolveSettlementAmount($invoice, $gateway);
        $reference = $this->generateTransactionReference($gateway);
        $idempotencyKey = 'pay-'.$invoice->id.'-'.strtolower($gateway).'-'.Str::uuid()->toString();

        $transaction = PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'customer_id' => $invoice->customer_id,
            'transaction_reference' => $reference,
            'gateway' => $gateway,
            'gateway_mode' => PaymentTransaction::MODE_LOCAL_SANDBOX,
            'idempotency_key' => $idempotencyKey,
            'payment_method_type' => $paymentMethod,
            'settlement_currency' => $settlement['currency'],
            'settlement_amount' => $settlement['amount'],
            'fx_rate_used' => $settlement['rate'],
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        if ($gateway === PaymentTransaction::GATEWAY_STRIPE) {
            $stripeResult = $this->createStripeSession($invoice, $transaction);
            $transaction->update($stripeResult);
        } else {
            $midtransResult = $this->createMidtransSnap($invoice, $payer, $transaction);
            $transaction->update($midtransResult);
        }

        $this->auditService->log('PAYMENT_INITIATED', $transaction, null, [
            'invoice_number' => $invoice->invoice_number,
            'gateway' => $gateway,
            'gateway_mode' => $transaction->gateway_mode,
            'settlement_currency' => $transaction->settlement_currency,
            'settlement_amount' => $transaction->settlement_amount,
        ]);

        return $transaction->fresh();
    }

    /**
     * Resolve settlement currency & converted amount for Stripe (USD/EUR) or Midtrans (IDR).
     *
     * @return array{currency: string, amount: float, rate: float}
     */
    public function resolveSettlementAmount(Invoice $invoice, string $gateway): array
    {
        $invoiceCurrency = strtoupper((string) $invoice->currency_code);
        $total = (float) $invoice->total_amount;

        if ($gateway === PaymentTransaction::GATEWAY_STRIPE) {
            if (in_array($invoiceCurrency, ['USD', 'EUR'], true)) {
                return [
                    'currency' => $invoiceCurrency,
                    'amount' => round($total, 2),
                    'rate' => 1.0,
                ];
            }

            $converted = $this->convertAmount($total, $invoiceCurrency, 'USD');

            return [
                'currency' => 'USD',
                'amount' => max(1.0, round($converted['converted'], 2)),
                'rate' => $converted['rate'],
            ];
        }

        // MIDTRANS settles strictly in IDR integer rupiah
        if ($invoiceCurrency === 'IDR') {
            return [
                'currency' => 'IDR',
                'amount' => max(1000.0, round($total, 0)),
                'rate' => 1.0,
            ];
        }

        $converted = $this->convertAmount($total, $invoiceCurrency, 'IDR');

        return [
            'currency' => 'IDR',
            'amount' => max(1000.0, round($converted['converted'], 0)),
            'rate' => $converted['rate'],
        ];
    }

    /**
     * Verify Stripe webhook signature header (`t=...,v1=...`) with 5-minute replay tolerance.
     */
    public function verifyStripeSignature(string $rawPayload, ?string $signatureHeader, ?string $secret = null): bool
    {
        $secret = $secret ?? $this->getStripeWebhookSecret();
        if (empty($signatureHeader) || empty($secret)) {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }
            if ($pair[0] === 't') {
                $timestamp = $pair[1];
            } elseif ($pair[0] === 'v1') {
                $signatures[] = $pair[1];
            }
        }

        if ($timestamp === null || ! ctype_digit($timestamp) || empty($signatures)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$rawPayload}", $secret);

        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verify Midtrans SHA-512 notification signature: sha512(order_id + status_code + gross_amount + ServerKey).
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyMidtransSignature(array $payload, ?string $serverKey = null): bool
    {
        $serverKey = $serverKey ?? $this->getMidtransSigningKey();
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($signatureKey === '' || $serverKey === '') {
            return false;
        }

        $raw = (string) ($payload['order_id'] ?? '')
            .(string) ($payload['status_code'] ?? '')
            .(string) ($payload['gross_amount'] ?? '')
            .$serverKey;

        $expected = hash('sha512', $raw);

        return hash_equals($expected, $signatureKey);
    }

    public function getStripeWebhookSecret(): string
    {
        $configured = (string) config('services.stripe.webhook_secret');
        if ($configured !== '') {
            return $configured;
        }

        return hash_hmac('sha256', 'cargotrace-local-stripe-sandbox', (string) config('app.key'));
    }

    public function getMidtransSigningKey(): string
    {
        $configured = (string) config('services.midtrans.server_key');
        if ($configured !== '') {
            return $configured;
        }

        return hash_hmac('sha256', 'cargotrace-local-midtrans-sandbox', (string) config('app.key'));
    }

    /**
     * Idempotently settle a successful payment transaction, mark invoice PAID,
     * and auto-provision or advance the linked Shipment to BOOKED.
     *
     * @param  array<string, mixed>  $gatewayPayload
     */
    public function settleSuccess(
        PaymentTransaction $transaction,
        array $gatewayPayload,
        string $gatewayTransactionId,
        ?string $paymentMethodType = null,
        bool $signatureVerified = true
    ): Invoice {
        return DB::transaction(function () use ($transaction, $gatewayPayload, $gatewayTransactionId, $paymentMethodType, $signatureVerified) {
            /** @var PaymentTransaction $lockedTx */
            $lockedTx = PaymentTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::whereKey($lockedTx->invoice_id)->lockForUpdate()->firstOrFail();

            // Idempotency guard: already settled
            if ($lockedTx->status === PaymentTransaction::STATUS_SUCCEEDED || $lockedInvoice->status === Invoice::STATUS_PAID) {
                return $lockedInvoice->load(['shipment', 'freightQuote', 'transactions']);
            }

            $lockedTx->update([
                'status' => PaymentTransaction::STATUS_SUCCEEDED,
                'gateway_transaction_id' => $gatewayTransactionId,
                'payment_method_type' => $paymentMethodType ?? $lockedTx->payment_method_type,
                'signature_verified' => $signatureVerified,
                'gateway_payload' => $gatewayPayload,
                'paid_at' => now(),
            ]);

            $receiptNumber = $lockedInvoice->receipt_number
                ?? 'RCP-'.date('Y').'-'.substr($lockedInvoice->invoice_number, -5);
            while (Invoice::where('receipt_number', $receiptNumber)->where('id', '!=', $lockedInvoice->id)->exists()) {
                $receiptNumber = 'RCP-'.date('Y').'-'.random_int(10000, 99999);
            }

            $lockedInvoice->update([
                'status' => Invoice::STATUS_PAID,
                'receipt_number' => $receiptNumber,
                'paid_at' => now(),
                'paid_gateway' => $lockedTx->gateway,
                'paid_reference' => $gatewayTransactionId,
            ]);

            // Auto-provision Shipment from approved Quote or advance existing CREATED Shipment to BOOKED
            $quote = $lockedInvoice->freightQuote;
            if ($quote && $lockedInvoice->shipment_id === null) {
                $shipment = $this->provisionShipmentFromQuote($quote, $lockedInvoice, $lockedTx);
                $lockedInvoice->update(['shipment_id' => $shipment->id]);
                $quote->update([
                    'shipment_id' => $shipment->id,
                    'status' => FreightQuote::STATUS_CONVERTED,
                ]);
            } elseif ($lockedInvoice->shipment_id !== null) {
                $shipment = Shipment::find($lockedInvoice->shipment_id);
                if ($shipment && $shipment->status === 'CREATED') {
                    $this->trackingService->addTrackingEvent($shipment, [
                        'status' => 'BOOKED',
                        'location_id' => $shipment->origin_location_id,
                        'title' => 'Commercial Invoice Settled & Space Booked',
                        'description' => "Invoice {$lockedInvoice->invoice_number} paid via {$lockedTx->gateway} ({$gatewayTransactionId}).",
                        'occurred_at' => now()->addSecond(),
                        'created_by' => $lockedInvoice->customer_id,
                    ]);
                }
            }

            $this->auditService->log('INVOICE_PAID', $lockedInvoice, ['status' => Invoice::STATUS_ISSUED], [
                'status' => Invoice::STATUS_PAID,
                'receipt_number' => $receiptNumber,
                'gateway' => $lockedTx->gateway,
                'gateway_transaction_id' => $gatewayTransactionId,
                'shipment_id' => $lockedInvoice->shipment_id,
            ]);

            Notification::create([
                'user_id' => $lockedInvoice->customer_id,
                'shipment_id' => $lockedInvoice->shipment_id,
                'type' => 'INVOICE_PAID',
                'title' => "Payment Confirmed: {$lockedInvoice->invoice_number}",
                'message' => "Receipt {$receiptNumber} issued via {$lockedTx->gateway}. Your shipment booking is active.",
            ]);

            return $lockedInvoice->fresh(['shipment', 'freightQuote', 'transactions']);
        });
    }

    /**
     * Mark a pending payment transaction as failed or cancelled without altering the invoice.
     *
     * @param  array<string, mixed>  $payload
     */
    public function markFailed(PaymentTransaction $transaction, array $payload = [], string $status = PaymentTransaction::STATUS_FAILED): PaymentTransaction
    {
        if ($transaction->status === PaymentTransaction::STATUS_SUCCEEDED) {
            return $transaction;
        }

        $transaction->update([
            'status' => $status,
            'gateway_payload' => $payload ?: $transaction->gateway_payload,
        ]);

        $this->auditService->log('PAYMENT_FAILED', $transaction, null, [
            'transaction_reference' => $transaction->transaction_reference,
            'status' => $status,
        ]);

        return $transaction->fresh();
    }

    /**
     * Sync live Stripe or Midtrans API status on return URL when webhook has not arrived yet.
     */
    public function syncLiveTransactionStatus(PaymentTransaction $transaction): PaymentTransaction
    {
        if ($transaction->status !== PaymentTransaction::STATUS_PENDING || $transaction->gateway_mode !== PaymentTransaction::MODE_LIVE_SANDBOX_API) {
            return $transaction;
        }

        try {
            if ($transaction->gateway === PaymentTransaction::GATEWAY_STRIPE && $transaction->gateway_session_id) {
                $secret = (string) config('services.stripe.secret_key');
                if ($secret !== '') {
                    $response = Http::withToken($secret)
                        ->timeout(8)
                        ->get("https://api.stripe.com/v1/checkout/sessions/{$transaction->gateway_session_id}");
                    if ($response->successful()) {
                        $json = $response->json();
                        if (($json['payment_status'] ?? '') === 'paid') {
                            $this->settleSuccess(
                                $transaction,
                                $json,
                                (string) ($json['payment_intent'] ?? $transaction->gateway_session_id),
                                'card',
                                true
                            );
                        }
                    }
                }
            } elseif ($transaction->gateway === PaymentTransaction::GATEWAY_MIDTRANS) {
                $serverKey = (string) config('services.midtrans.server_key');
                if ($serverKey !== '') {
                    $baseUrl = config('services.midtrans.is_production')
                        ? 'https://api.midtrans.com'
                        : 'https://api.sandbox.midtrans.com';
                    $response = Http::withBasicAuth($serverKey, '')
                        ->timeout(8)
                        ->get("{$baseUrl}/v2/{$transaction->transaction_reference}/status");
                    if ($response->successful()) {
                        $json = $response->json();
                        $txStatus = $json['transaction_status'] ?? '';
                        if (in_array($txStatus, ['capture', 'settlement'], true)) {
                            $this->settleSuccess(
                                $transaction,
                                $json,
                                (string) ($json['transaction_id'] ?? $transaction->transaction_reference),
                                (string) ($json['payment_type'] ?? 'midtrans'),
                                true
                            );
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            Log::warning('Payment status sync failed: '.$e->getMessage());
        }

        return $transaction->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function createStripeSession(Invoice $invoice, PaymentTransaction $transaction): array
    {
        $secret = (string) config('services.stripe.secret_key');
        if ($secret !== '') {
            try {
                $unitAmount = (int) round(((float) $transaction->settlement_amount) * 100);
                $response = Http::withToken($secret)
                    ->asForm()
                    ->timeout(10)
                    ->post('https://api.stripe.com/v1/checkout/sessions', [
                        'mode' => 'payment',
                        'client_reference_id' => $transaction->transaction_reference,
                        'success_url' => route('payments.return', $transaction).'?status=success',
                        'cancel_url' => route('payments.return', $transaction).'?status=cancelled',
                        'metadata[transaction_reference]' => $transaction->transaction_reference,
                        'metadata[invoice_number]' => $invoice->invoice_number,
                        'line_items[0][quantity]' => 1,
                        'line_items[0][price_data][currency]' => strtolower($transaction->settlement_currency),
                        'line_items[0][price_data][unit_amount]' => $unitAmount,
                        'line_items[0][price_data][product_data][name]' => "Nusa Freight Invoice {$invoice->invoice_number}",
                    ]);

                if ($response->successful()) {
                    $json = $response->json();
                    if (! empty($json['url'])) {
                        return [
                            'gateway_mode' => PaymentTransaction::MODE_LIVE_SANDBOX_API,
                            'gateway_session_id' => $json['id'] ?? null,
                            'checkout_url' => $json['url'],
                            'gateway_payload' => $json,
                        ];
                    }
                }
            } catch (Throwable $e) {
                Log::warning('Stripe Checkout API call failed, falling back to local sandbox: '.$e->getMessage());
            }
        }

        return [
            'gateway_mode' => PaymentTransaction::MODE_LOCAL_SANDBOX,
            'gateway_session_id' => 'cs_sandbox_'.Str::random(16),
            'checkout_url' => route('payments.sandbox', $transaction),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function createMidtransSnap(Invoice $invoice, User $payer, PaymentTransaction $transaction): array
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey !== '') {
            try {
                $snapBase = config('services.midtrans.is_production')
                    ? 'https://app.midtrans.com'
                    : 'https://app.sandbox.midtrans.com';

                $response = Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->timeout(10)
                    ->post("{$snapBase}/snap/v1/transactions", [
                        'transaction_details' => [
                            'order_id' => $transaction->transaction_reference,
                            'gross_amount' => (int) round((float) $transaction->settlement_amount),
                        ],
                        'customer_details' => [
                            'first_name' => $payer->name,
                            'email' => $payer->email,
                            'phone' => $payer->phone ?? '',
                        ],
                        'callbacks' => [
                            'finish' => route('payments.return', $transaction),
                        ],
                    ]);

                if ($response->successful()) {
                    $json = $response->json();
                    if (! empty($json['redirect_url'])) {
                        return [
                            'gateway_mode' => PaymentTransaction::MODE_LIVE_SANDBOX_API,
                            'gateway_session_id' => $json['token'] ?? null,
                            'checkout_url' => $json['redirect_url'],
                            'gateway_payload' => $json,
                        ];
                    }
                }
            } catch (Throwable $e) {
                Log::warning('Midtrans Snap API call failed, falling back to local sandbox: '.$e->getMessage());
            }
        }

        return [
            'gateway_mode' => PaymentTransaction::MODE_LOCAL_SANDBOX,
            'gateway_session_id' => 'snap_sandbox_'.Str::random(16),
            'checkout_url' => route('payments.sandbox', $transaction),
        ];
    }

    protected function provisionShipmentFromQuote(FreightQuote $quote, Invoice $invoice, PaymentTransaction $tx): Shipment
    {
        $mode = strtoupper($quote->transport_mode);
        $carrier = $quote->carrier
            ?? Carrier::where('mode', $mode)->where('is_active', true)->firstOrFail();

        $containerNumber = null;
        $blNumber = null;
        $awbNumber = null;
        $vehiclePlate = null;
        $cmrNumber = null;

        if ($mode === 'SEA') {
            $owner = preg_replace('/[^A-Za-z]/', '', (string) $carrier->code) ?: 'MSK';
            $containerNumber = Iso6346::generate($owner, random_int(100000, 999999));
            $blNumber = 'BL-NUSA-'.date('Y').'-'.random_int(10000, 99999);
        } elseif ($mode === 'AIR') {
            $awbNumber = Awb::generate('126', random_int(1000000, 9999999));
        } else {
            $vehiclePlate = 'BK '.random_int(1000, 9999).' NS';
            $cmrNumber = 'CMR-'.date('Y').'-'.sprintf('%05d', random_int(10000, 99999));
        }

        $departureAt = Carbon::parse($quote->desired_departure_date)->setTime(9, 0);
        $arrivalAt = $departureAt->copy()->addDays(max(1, (int) $quote->estimated_transit_days));

        $unitVal = $quote->quantity > 0 ? round(((float) $quote->declared_value) / $quote->quantity, 2) : (float) $quote->declared_value;

        $shipment = $this->shipmentService->createShipment([
            'transport_mode' => $mode,
            'reference_number' => $quote->quote_number,
            'container_number' => $containerNumber,
            'bill_of_lading_number' => $blNumber,
            'awb_number' => $awbNumber,
            'vehicle_plate' => $vehiclePlate,
            'cmr_number' => $cmrNumber,
            'customer_id' => $quote->customer_id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $quote->origin_location_id,
            'destination_location_id' => $quote->destination_location_id,
            'cargo_type' => $quote->cargo_type,
            'total_weight_kg' => (float) $quote->total_weight_kg,
            'total_volume_cbm' => (float) $quote->total_volume_cbm,
            'declared_value' => (float) $quote->declared_value,
            'currency_code' => $quote->currency_code,
            'shipping_cost' => (float) $invoice->total_amount,
            'expected_departure_at' => $departureAt,
            'expected_arrival_at' => $arrivalAt,
            'estimated_arrival_at' => $arrivalAt,
            'notes' => "Provisioned automatically from Commercial Invoice {$invoice->invoice_number} (Incoterms: {$invoice->incoterms}).",
            'created_by' => $invoice->issued_by ?? $quote->customer_id,
        ], [
            [
                'container_number' => $containerNumber,
                'sku' => $containerNumber ?? ($awbNumber ?? ($cmrNumber ?? 'SKU-SPICE-01')),
                'hs_code' => $quote->hs_code,
                'packaging' => $quote->packaging ?? 'Export Cartons / Drums',
                'description' => $quote->commodity_description,
                'quantity' => (int) $quote->quantity,
                'unit_value' => $unitVal,
                'currency_code' => $quote->currency_code,
                'weight_kg' => (float) $quote->total_weight_kg,
                'volume_cbm' => (float) $quote->total_volume_cbm,
                'is_hazardous' => (bool) $quote->is_hazardous,
            ],
        ]);

        // Advance CREATED -> BOOKED and append BOOKED tracking event
        $this->trackingService->addTrackingEvent($shipment, [
            'status' => 'BOOKED',
            'location_id' => $quote->origin_location_id,
            'title' => 'Carrier Space Booked Upon Payment Settlement',
            'description' => "Invoice {$invoice->invoice_number} settled via {$tx->gateway} ({$tx->transaction_reference}). Carrier: {$carrier->name}.",
            'occurred_at' => now()->addSecond(),
            'created_by' => $invoice->issued_by ?? $quote->customer_id,
        ]);

        return $shipment->fresh();
    }

    protected function convertAmount(float $amount, string $from, string $to): array
    {
        if ($from === $to) {
            return ['converted' => $amount, 'rate' => 1.0];
        }

        try {
            $res = $this->currencyService->convert($amount, $from, $to);

            return [
                'converted' => (float) $res['converted_amount'],
                'rate' => (float) $res['rate'],
            ];
        } catch (Throwable) {
            $fallback = ['USD' => 1.0, 'EUR' => 0.92, 'IDR' => 15873.0];
            $rate = ($fallback[$to] ?? 1.0) / ($fallback[$from] ?? 1.0);

            return ['converted' => $amount * $rate, 'rate' => round($rate, 6)];
        }
    }

    protected function generateTransactionReference(string $gateway): string
    {
        $prefix = $gateway === PaymentTransaction::GATEWAY_MIDTRANS ? 'NUSA-MID' : 'NUSA-STR';
        do {
            $ref = $prefix.'-'.date('Ymd').'-'.strtoupper(Str::random(6));
        } while (PaymentTransaction::where('transaction_reference', $ref)->exists());

        return $ref;
    }
}
