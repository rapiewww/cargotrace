<?php

namespace App\Services;

use App\Models\FreightQuote;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class InvoiceService
{
    public function __construct(
        protected CurrencyService $currencyService,
        protected AuditService $auditService
    ) {}

    /**
     * Issue a Commercial Invoice from an approved FreightQuote.
     *
     * @param  array<string, mixed>  $options
     */
    public function issueFromQuote(FreightQuote $quote, User $issuer, array $options = []): Invoice
    {
        return DB::transaction(function () use ($quote, $issuer, $options) {
            if ($quote->invoice()->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PAID])->exists()) {
                throw ValidationException::withMessages([
                    'freight_quote_id' => "Quote {$quote->quote_number} already has an active invoice.",
                ]);
            }

            $currency = strtoupper($quote->currency_code);
            $decimals = $currency === 'IDR' ? 0 : 2;

            $lineItems = [
                [
                    'code' => 'FRT-BASE',
                    'description' => "Multimodal {$quote->transport_mode} Freight ({$quote->originLocation?->display_code} to {$quote->destinationLocation?->display_code}) - {$quote->commodity_description}",
                    'amount' => round((float) $quote->base_freight_amount, $decimals),
                ],
                [
                    'code' => 'INS-CRG',
                    'description' => 'Cargo Marine / Transit Insurance (0.35% Declared Value)',
                    'amount' => round((float) $quote->insurance_amount, $decimals),
                ],
                [
                    'code' => 'CUS-DOC',
                    'description' => 'Export Phytosanitary, COO & Customs Clearance Handling',
                    'amount' => round((float) $quote->customs_handling_amount, $decimals),
                ],
            ];

            if ((float) $quote->hazmat_surcharge_amount > 0) {
                $lineItems[] = [
                    'code' => 'HZ-OIL',
                    'description' => 'Essential Oil / Hazardous Botanical Handling Surcharge',
                    'amount' => round((float) $quote->hazmat_surcharge_amount, $decimals),
                ];
            }

            if ((float) $quote->discount_amount > 0) {
                $lineItems[] = [
                    'code' => 'CORP-DISC',
                    'description' => 'Corporate Trade Tariff Adjustment',
                    'amount' => -1 * round((float) $quote->discount_amount, $decimals),
                ];
            }

            $total = round((float) $quote->total_amount, $decimals);
            $equivalents = $this->computeEquivalents($total, $currency);

            $invoice = Invoice::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'customer_id' => $quote->customer_id,
                'freight_quote_id' => $quote->id,
                'shipment_id' => $quote->shipment_id,
                'issued_by' => $issuer->id,
                'currency_code' => $currency,
                'incoterms' => $quote->incoterms,
                'subtotal_amount' => $total,
                'tax_amount' => 0,
                'total_amount' => $total,
                'usd_equivalent_amount' => $equivalents['usd'],
                'idr_equivalent_amount' => $equivalents['idr'],
                'exchange_rate_snapshot' => $equivalents['snapshot'],
                'line_items' => $lineItems,
                'status' => Invoice::STATUS_ISSUED,
                'due_date' => $options['due_date'] ?? now()->addDays(5)->toDateString(),
                'notes' => $options['notes'] ?? null,
            ]);

            $this->auditService->log('INVOICE_ISSUED', $invoice, null, [
                'invoice_number' => $invoice->invoice_number,
                'freight_quote_id' => $quote->id,
                'total_amount' => $invoice->total_amount,
                'currency_code' => $invoice->currency_code,
            ]);

            return $invoice;
        });
    }

    /**
     * Issue a Commercial Invoice directly for an existing Shipment.
     *
     * @param  array<string, mixed>  $options
     */
    public function issueForShipment(Shipment $shipment, User $issuer, array $options = []): Invoice
    {
        return DB::transaction(function () use ($shipment, $issuer, $options) {
            if ($shipment->invoices()->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PAID])->exists()) {
                throw ValidationException::withMessages([
                    'shipment_id' => "Shipment {$shipment->tracking_number} already has an active invoice.",
                ]);
            }

            $shipment->loadMissing(['originLocation', 'destinationLocation', 'items']);

            $currency = strtoupper((string) ($options['currency_code'] ?? $shipment->currency_code ?? 'USD'));
            if (! in_array($currency, ['USD', 'EUR', 'IDR'], true)) {
                $currency = 'USD';
            }
            $decimals = $currency === 'IDR' ? 0 : 2;

            $baseFreight = (float) ($options['base_freight_amount'] ?? $shipment->shipping_cost ?? 0);
            if ($baseFreight <= 0) {
                // Deterministic baseline freight from weight/volume/mode
                $mode = strtoupper((string) ($shipment->transport_mode ?? 'SEA'));
                $weightKg = max(100.0, (float) $shipment->total_weight_kg);
                $usdBaseline = match ($mode) {
                    'AIR' => max(420.0, $weightKg * 3.8),
                    'ROAD' => max(260.0, $weightKg * 0.45),
                    default => max(1450.0, ($weightKg / 1000.0) * 320.0 + 950.0),
                };
                $baseFreight = $this->convertAmount($usdBaseline, 'USD', $currency);
            } else {
                // Convert shipment shipping_cost from shipment currency if different
                $shipmentCurrency = strtoupper((string) ($shipment->currency_code ?? 'USD'));
                if ($shipmentCurrency !== $currency && ! isset($options['base_freight_amount'])) {
                    $baseFreight = $this->convertAmount($baseFreight, $shipmentCurrency, $currency);
                }
            }

            $baseFreight = round($baseFreight, $decimals);
            $insuranceUsd = max(35.0, round(((float) ($shipment->converted_value_usd ?: 10000)) * 0.0035, 2));
            $customsUsd = match (strtoupper((string) $shipment->transport_mode)) {
                'AIR' => 140.0,
                'ROAD' => 95.0,
                default => 185.0,
            };

            $insurance = round($this->convertAmount($insuranceUsd, 'USD', $currency), $decimals);
            $customs = round($this->convertAmount($customsUsd, 'USD', $currency), $decimals);

            $lineItems = [
                [
                    'code' => 'FRT-SHP',
                    'description' => "Freight Charge for {$shipment->tracking_number} ({$shipment->originLocation?->display_code} to {$shipment->destinationLocation?->display_code})",
                    'amount' => $baseFreight,
                ],
                [
                    'code' => 'INS-CRG',
                    'description' => 'Cargo Marine / Transit Insurance (0.35% Declared Value)',
                    'amount' => $insurance,
                ],
                [
                    'code' => 'CUS-DOC',
                    'description' => 'Export Phytosanitary, COO & Customs Clearance Handling',
                    'amount' => $customs,
                ],
            ];

            $total = round($baseFreight + $insurance + $customs, $decimals);
            $equivalents = $this->computeEquivalents($total, $currency);

            $invoice = Invoice::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'customer_id' => $shipment->customer_id,
                'freight_quote_id' => $shipment->freightQuote?->id,
                'shipment_id' => $shipment->id,
                'issued_by' => $issuer->id,
                'currency_code' => $currency,
                'incoterms' => strtoupper((string) ($options['incoterms'] ?? 'FOB')),
                'subtotal_amount' => $total,
                'tax_amount' => 0,
                'total_amount' => $total,
                'usd_equivalent_amount' => $equivalents['usd'],
                'idr_equivalent_amount' => $equivalents['idr'],
                'exchange_rate_snapshot' => $equivalents['snapshot'],
                'line_items' => $lineItems,
                'status' => Invoice::STATUS_ISSUED,
                'due_date' => $options['due_date'] ?? now()->addDays(7)->toDateString(),
                'notes' => $options['notes'] ?? null,
            ]);

            if ((float) $shipment->shipping_cost <= 0) {
                $shipment->update(['shipping_cost' => $equivalents['usd']]);
            }

            $this->auditService->log('INVOICE_ISSUED', $invoice, null, [
                'invoice_number' => $invoice->invoice_number,
                'shipment_id' => $shipment->id,
                'total_amount' => $invoice->total_amount,
                'currency_code' => $invoice->currency_code,
            ]);

            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'type' => 'INVOICE_ISSUED',
                'title' => "Commercial Invoice {$invoice->invoice_number} Issued",
                'message' => "Invoice for shipment {$shipment->tracking_number} is ready for Stripe or Midtrans payment.",
            ]);

            return $invoice;
        });
    }

    /**
     * Cancel an unpaid issued invoice.
     */
    public function cancelInvoice(Invoice $invoice, User $actor, ?string $reason = null): Invoice
    {
        if ($invoice->status !== Invoice::STATUS_ISSUED) {
            throw ValidationException::withMessages([
                'status' => "Only ISSUED invoices can be cancelled (current status: {$invoice->status}).",
            ]);
        }

        $invoice->update([
            'status' => Invoice::STATUS_CANCELLED,
            'notes' => $reason ?: $invoice->notes,
        ]);

        $this->auditService->log('INVOICE_CANCELLED', $invoice, ['status' => Invoice::STATUS_ISSUED], [
            'status' => Invoice::STATUS_CANCELLED,
            'cancelled_by' => $actor->id,
            'reason' => $reason,
        ]);

        return $invoice;
    }

    /**
     * @return array{usd: float, idr: float, snapshot: array<string, mixed>}
     */
    protected function computeEquivalents(float $amount, string $currency): array
    {
        $usd = $currency === 'USD' ? round($amount, 2) : round($this->convertAmount($amount, $currency, 'USD'), 2);
        $idr = $currency === 'IDR' ? round($amount, 0) : round($this->convertAmount($amount, $currency, 'IDR'), 0);

        return [
            'usd' => $usd,
            'idr' => $idr,
            'snapshot' => [
                'invoice_currency' => $currency,
                'usd_equivalent' => $usd,
                'idr_equivalent' => $idr,
                'captured_at' => now()->toIso8601String(),
            ],
        ];
    }

    protected function convertAmount(float $amount, string $from, string $to): float
    {
        if ($from === $to) {
            return $amount;
        }

        try {
            $res = $this->currencyService->convert($amount, $from, $to);

            return (float) $res['converted_amount'];
        } catch (Throwable) {
            $fallback = ['USD' => 1.0, 'EUR' => 0.92, 'IDR' => 15873.0];
            $rate = ($fallback[$to] ?? 1.0) / ($fallback[$from] ?? 1.0);

            return $amount * $rate;
        }
    }

    protected function generateInvoiceNumber(): string
    {
        $year = date('Y');
        do {
            $number = sprintf('INV-%s-%05d', $year, random_int(10000, 99999));
        } while (Invoice::where('invoice_number', $number)->exists());

        return $number;
    }
}
