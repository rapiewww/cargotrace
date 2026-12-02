<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\FreightQuote;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class FreightQuotationService
{
    public function __construct(
        protected CurrencyService $currencyService,
        protected AuditService $auditService,
        protected InvoiceService $invoiceService
    ) {}

    /**
     * Deterministically compute freight tariff breakdown and transit estimate.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function calculateTariff(array $input): array
    {
        $origin = Location::findOrFail((int) $input['origin_location_id']);
        $destination = Location::findOrFail((int) $input['destination_location_id']);

        if ($origin->id === $destination->id) {
            throw ValidationException::withMessages([
                'destination_location_id' => 'Destination location must differ from origin location.',
            ]);
        }

        $mode = strtoupper((string) ($input['transport_mode'] ?? 'SEA'));
        $this->assertLocationMatchesMode($origin, $mode, 'origin_location_id');
        $this->assertLocationMatchesMode($destination, $mode, 'destination_location_id');

        $weightKg = max(1.0, (float) ($input['total_weight_kg'] ?? 1));
        $volumeCbm = max(0.01, (float) ($input['total_volume_cbm'] ?? 0.1));
        $declaredValue = max(0.0, (float) ($input['declared_value'] ?? 0));
        $cargoType = strtoupper((string) ($input['cargo_type'] ?? 'FCL'));
        $isHazardous = (bool) ($input['is_hazardous'] ?? false);
        $currencyCode = strtoupper((string) ($input['currency_code'] ?? 'USD'));
        $discountInput = max(0.0, (float) ($input['discount_amount'] ?? 0));

        $distanceKm = $this->haversineKm(
            (float) $origin->latitude,
            (float) $origin->longitude,
            (float) $destination->latitude,
            (float) $destination->longitude
        );

        // Compute USD tariff components transparently
        if ($mode === 'AIR') {
            $chargeableKg = max($weightKg, $volumeCbm * 167.0);
            $ratePerKgUsd = $distanceKm > 8000 ? 4.85 : ($distanceKm > 3500 ? 3.90 : 2.95);
            $baseFreightUsd = max(380.0, $chargeableKg * $ratePerKgUsd);
            $customsHandlingUsd = 140.0;
            $hazmatUsd = $isHazardous ? 280.0 : 0.0;
            $transitDays = max(2, (int) ceil($distanceKm / 4200) + 2);
            $chargeableBasis = sprintf('%.2f chargeable kg (max weight %.2f kg, volumetric %.2f kg)', $chargeableKg, $weightKg, $volumeCbm * 167.0);
        } elseif ($mode === 'ROAD') {
            $chargeableKg = max($weightKg, $volumeCbm * 333.0);
            $ratePerKgKm = 0.00055;
            $baseFreightUsd = max(210.0, ($chargeableKg * max(120.0, $distanceKm) * $ratePerKgKm) + 120.0);
            $customsHandlingUsd = 95.0;
            $hazmatUsd = $isHazardous ? 120.0 : 0.0;
            $transitDays = max(1, (int) ceil($distanceKm / 550) + 1);
            $chargeableBasis = sprintf('%.2f chargeable kg over %.0f km road haul', $chargeableKg, $distanceKm);
        } else {
            // SEA
            $revenueTons = max($volumeCbm, $weightKg / 1000.0);
            if ($cargoType === 'REEFER') {
                $containerUnits = max(1, (int) ceil($revenueTons / 28.0));
                $baseFreightUsd = $containerUnits * max(1850.0, 950.0 + ($distanceKm * 0.24));
                $chargeableBasis = sprintf('%d x Reefer unit(s) for %.2f W/M tons', $containerUnits, $revenueTons);
            } elseif ($cargoType === 'FCL') {
                $containerUnits = max(1, (int) ceil($revenueTons / 28.0));
                $baseFreightUsd = $containerUnits * max(1350.0, 680.0 + ($distanceKm * 0.18));
                $chargeableBasis = sprintf('%d x 20ft/40ft FCL unit(s) for %.2f W/M tons', $containerUnits, $revenueTons);
            } else {
                $ratePerTonUsd = max(95.0, 65.0 + ($distanceKm * 0.012));
                $baseFreightUsd = max(320.0, $revenueTons * $ratePerTonUsd);
                $chargeableBasis = sprintf('%.2f W/M revenue tons (LCL)', $revenueTons);
            }
            $customsHandlingUsd = 185.0;
            $hazmatUsd = $isHazardous ? 220.0 : 0.0;
            $transitDays = max(4, (int) ceil($distanceKm / 620) + 3);
        }

        // Cargo insurance: 0.35% of declared value in USD (minimum $35)
        $declaredUsd = $this->convertAmount($declaredValue, $currencyCode, 'USD');
        $insuranceUsd = $declaredUsd > 0 ? max(35.0, round($declaredUsd['converted'] * 0.0035, 2)) : 35.0;

        $baseConversion = $this->convertAmount($baseFreightUsd, 'USD', $currencyCode);
        $insuranceConversion = $this->convertAmount($insuranceUsd, 'USD', $currencyCode);
        $customsConversion = $this->convertAmount($customsHandlingUsd, 'USD', $currencyCode);
        $hazmatConversion = $this->convertAmount($hazmatUsd, 'USD', $currencyCode);

        $roundDecimals = $currencyCode === 'IDR' ? 0 : 2;
        $baseFreight = round($baseConversion['converted'], $roundDecimals);
        $insurance = round($insuranceConversion['converted'], $roundDecimals);
        $customs = round($customsConversion['converted'], $roundDecimals);
        $hazmat = round($hazmatConversion['converted'], $roundDecimals);
        $discount = round(min($discountInput, $baseFreight), $roundDecimals);

        $total = max(0.0, round($baseFreight + $insurance + $customs + $hazmat - $discount, $roundDecimals));

        return [
            'transport_mode' => $mode,
            'currency_code' => $currencyCode,
            'distance_km' => round($distanceKm, 2),
            'estimated_transit_days' => $transitDays,
            'base_freight_amount' => $baseFreight,
            'insurance_amount' => $insurance,
            'customs_handling_amount' => $customs,
            'hazmat_surcharge_amount' => $hazmat,
            'discount_amount' => $discount,
            'total_amount' => $total,
            'tariff_breakdown' => [
                'chargeable_basis' => $chargeableBasis,
                'distance_km' => round($distanceKm, 2),
                'fx_rate_from_usd' => $baseConversion['rate'],
                'fx_source' => $baseConversion['source'],
                'usd_components' => [
                    'base_freight' => round($baseFreightUsd, 2),
                    'insurance' => round($insuranceUsd, 2),
                    'customs_handling' => round($customsHandlingUsd, 2),
                    'hazmat_surcharge' => round($hazmatUsd, 2),
                ],
            ],
        ];
    }

    /**
     * Submit a freight quotation request from a customer or operator.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitQuote(User $actor, array $data): FreightQuote
    {
        return DB::transaction(function () use ($actor, $data) {
            $customerId = $actor->isCustomer()
                ? $actor->id
                : (int) ($data['customer_id'] ?? $actor->id);

            $tariff = $this->calculateTariff($data);

            $quote = FreightQuote::create([
                'quote_number' => $this->generateQuoteNumber(),
                'customer_id' => $customerId,
                'origin_location_id' => (int) $data['origin_location_id'],
                'destination_location_id' => (int) $data['destination_location_id'],
                'carrier_id' => ! empty($data['carrier_id']) ? (int) $data['carrier_id'] : null,
                'transport_mode' => $tariff['transport_mode'],
                'cargo_type' => strtoupper((string) $data['cargo_type']),
                'commodity_description' => trim((string) $data['commodity_description']),
                'hs_code' => $data['hs_code'] ?? null,
                'packaging' => $data['packaging'] ?? null,
                'quantity' => max(1, (int) ($data['quantity'] ?? 1)),
                'is_hazardous' => (bool) ($data['is_hazardous'] ?? false),
                'total_weight_kg' => (float) $data['total_weight_kg'],
                'total_volume_cbm' => (float) $data['total_volume_cbm'],
                'declared_value' => (float) ($data['declared_value'] ?? 0),
                'currency_code' => $tariff['currency_code'],
                'desired_departure_date' => $data['desired_departure_date'],
                'estimated_transit_days' => $tariff['estimated_transit_days'],
                'distance_km' => $tariff['distance_km'],
                'base_freight_amount' => $tariff['base_freight_amount'],
                'insurance_amount' => $tariff['insurance_amount'],
                'customs_handling_amount' => $tariff['customs_handling_amount'],
                'hazmat_surcharge_amount' => $tariff['hazmat_surcharge_amount'],
                'discount_amount' => 0,
                'total_amount' => $tariff['total_amount'],
                'tariff_breakdown' => $tariff['tariff_breakdown'],
                'incoterms' => strtoupper((string) ($data['incoterms'] ?? 'FOB')),
                'status' => FreightQuote::STATUS_SUBMITTED,
                'customer_notes' => $data['customer_notes'] ?? null,
                'valid_until' => now()->addDays(7),
            ]);

            $this->auditService->log('QUOTE_SUBMITTED', $quote, null, [
                'quote_number' => $quote->quote_number,
                'customer_id' => $quote->customer_id,
                'transport_mode' => $quote->transport_mode,
                'total_amount' => $quote->total_amount,
                'currency_code' => $quote->currency_code,
            ]);

            // Notify active operators and admins of pending quote review
            $reviewers = User::whereIn('role', ['admin', 'operator'])->where('is_active', true)->get();
            foreach ($reviewers as $reviewer) {
                Notification::create([
                    'user_id' => $reviewer->id,
                    'shipment_id' => null,
                    'type' => 'QUOTE_SUBMITTED',
                    'title' => "New Freight Quote {$quote->quote_number}",
                    'message' => "{$quote->commodity_description} ({$quote->transport_mode}) awaiting review and commercial invoice issuance.",
                ]);
            }

            return $quote->load(['customer', 'originLocation', 'destinationLocation', 'carrier']);
        });
    }

    /**
     * Approve a submitted quote, assign mode-valid carrier, and issue commercial invoice.
     *
     * @param  array<string, mixed>  $reviewData
     */
    public function approveQuote(FreightQuote $quote, User $reviewer, array $reviewData): Invoice
    {
        return DB::transaction(function () use ($quote, $reviewer, $reviewData) {
            if ($quote->status !== FreightQuote::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => "Quote {$quote->quote_number} is {$quote->status} and cannot be approved.",
                ]);
            }

            $carrier = Carrier::findOrFail((int) $reviewData['carrier_id']);
            if (strtoupper($carrier->mode) !== strtoupper($quote->transport_mode)) {
                throw ValidationException::withMessages([
                    'carrier_id' => "Selected carrier {$carrier->name} ({$carrier->mode}) does not match quote mode {$quote->transport_mode}.",
                ]);
            }

            $discount = max(0.0, (float) ($reviewData['discount_amount'] ?? 0));
            $roundDecimals = $quote->currency_code === 'IDR' ? 0 : 2;
            $grossSubtotal = (float) $quote->base_freight_amount
                + (float) $quote->insurance_amount
                + (float) $quote->customs_handling_amount
                + (float) $quote->hazmat_surcharge_amount;

            $discount = round(min($discount, (float) $quote->base_freight_amount), $roundDecimals);
            $finalTotal = max(0.0, round($grossSubtotal - $discount, $roundDecimals));

            $oldValues = $quote->only(['status', 'carrier_id', 'discount_amount', 'total_amount', 'incoterms']);

            $quote->update([
                'carrier_id' => $carrier->id,
                'incoterms' => strtoupper((string) ($reviewData['incoterms'] ?? $quote->incoterms)),
                'discount_amount' => $discount,
                'total_amount' => $finalTotal,
                'operator_notes' => $reviewData['operator_notes'] ?? null,
                'status' => FreightQuote::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'valid_until' => now()->addDays(7),
            ]);

            $this->auditService->log('QUOTE_APPROVED', $quote, $oldValues, [
                'status' => FreightQuote::STATUS_APPROVED,
                'carrier_id' => $carrier->id,
                'total_amount' => $finalTotal,
            ]);

            $invoice = $this->invoiceService->issueFromQuote($quote->fresh(), $reviewer, [
                'due_date' => $reviewData['due_date'] ?? now()->addDays(5)->toDateString(),
                'notes' => $reviewData['operator_notes'] ?? null,
            ]);

            Notification::create([
                'user_id' => $quote->customer_id,
                'shipment_id' => null,
                'type' => 'QUOTE_APPROVED',
                'title' => "Quote {$quote->quote_number} Approved: Invoice {$invoice->invoice_number} Issued",
                'message' => "Carrier {$carrier->name} assigned. Complete payment via Stripe or Midtrans to book shipment.",
            ]);

            return $invoice;
        });
    }

    /**
     * Reject a submitted freight quote with reason.
     */
    public function rejectQuote(FreightQuote $quote, User $reviewer, string $reason): FreightQuote
    {
        return DB::transaction(function () use ($quote, $reviewer, $reason) {
            if ($quote->status !== FreightQuote::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => "Quote {$quote->quote_number} is {$quote->status} and cannot be rejected.",
                ]);
            }

            $oldStatus = $quote->status;
            $quote->update([
                'status' => FreightQuote::STATUS_REJECTED,
                'rejection_reason' => $reason,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $this->auditService->log('QUOTE_REJECTED', $quote, ['status' => $oldStatus], [
                'status' => FreightQuote::STATUS_REJECTED,
                'rejection_reason' => $reason,
            ]);

            Notification::create([
                'user_id' => $quote->customer_id,
                'shipment_id' => null,
                'type' => 'QUOTE_REJECTED',
                'title' => "Quote {$quote->quote_number} Declined",
                'message' => $reason,
            ]);

            return $quote;
        });
    }

    /**
     * Cancel a submitted quote by the customer.
     */
    public function cancelQuote(FreightQuote $quote, User $actor): FreightQuote
    {
        if ($quote->status !== FreightQuote::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => "Only SUBMITTED quotes can be cancelled (current status: {$quote->status}).",
            ]);
        }

        $quote->update(['status' => FreightQuote::STATUS_CANCELLED]);

        $this->auditService->log('QUOTE_CANCELLED', $quote, ['status' => FreightQuote::STATUS_SUBMITTED], [
            'status' => FreightQuote::STATUS_CANCELLED,
            'cancelled_by' => $actor->id,
        ]);

        return $quote;
    }

    protected function assertLocationMatchesMode(Location $location, string $mode, string $field): void
    {
        $type = strtoupper((string) $location->type);

        $valid = match ($mode) {
            'SEA' => in_array($type, ['PORT', 'SEAPORT'], true),
            'AIR' => $type === 'AIRPORT',
            'ROAD' => in_array($type, ['DEPOT', 'WAREHOUSE', 'BORDER', 'HUB', 'CUSTOMS', 'PORT', 'SEAPORT', 'AIRPORT'], true),
            default => false,
        };

        if (! $valid) {
            throw ValidationException::withMessages([
                $field => "Location {$location->name} ({$type}) is incompatible with {$mode} transport mode.",
            ]);
        }
    }

    /**
     * @return array{converted: float, rate: float, source: string}
     */
    protected function convertAmount(float $amount, string $from, string $to): array
    {
        if ($from === $to) {
            return ['converted' => $amount, 'rate' => 1.0, 'source' => 'Direct'];
        }

        try {
            $res = $this->currencyService->convert($amount, $from, $to);

            return [
                'converted' => (float) $res['converted_amount'],
                'rate' => (float) $res['rate'],
                'source' => (string) ($res['source'] ?? 'ExchangeRate-API'),
            ];
        } catch (Throwable) {
            $fallback = ['USD' => 1.0, 'EUR' => 0.92, 'IDR' => 15873.0];
            $rateFrom = $fallback[$from] ?? 1.0;
            $rateTo = $fallback[$to] ?? 1.0;
            $rate = $rateTo / $rateFrom;

            return [
                'converted' => $amount * $rate,
                'rate' => round($rate, 6),
                'source' => 'Reference Fallback Rate',
            ];
        }
    }

    protected function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);

        return $earthRadiusKm * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    protected function generateQuoteNumber(): string
    {
        $year = date('Y');
        do {
            $number = sprintf('QT-%s-%05d', $year, random_int(10000, 99999));
        } while (FreightQuote::where('quote_number', $number)->exists());

        return $number;
    }
}
