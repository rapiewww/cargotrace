<?php

namespace Database\Seeders;

use App\Models\FreightQuote;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\PaymentTransaction;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CommercialSeeder extends Seeder
{
    /**
     * Seed deterministic commercial quotations, invoices, and sandbox payment transactions.
     * Preserves all existing User, Shipment, Notification, and AuditLog counts for SeedInvariantsTest.
     */
    public function run(): void
    {
        $operator = User::where('role', 'operator')->first();
        $customerIdr = User::where('email', 'customer@cargotrace.test')->first();
        $customerUsd = User::where('email', 'customer4@cargotrace.test')->first();
        $customerEur = User::where('email', 'customer2@cargotrace.test')->first();

        if (! $operator || ! $customerIdr || ! $customerUsd || ! $customerEur) {
            return;
        }

        $belawan = Location::where('unlocode', 'IDBLW')->first();
        $rotterdam = Location::where('unlocode', 'NLRTM')->first();
        $kno = Location::where('iata_code', 'KNO')->first();
        $jfk = Location::where('iata_code', 'JFK')->first();

        if (! $belawan || ! $rotterdam || ! $kno || ! $jfk) {
            return;
        }

        $now = Carbon::now();

        // 1. Two SUBMITTED quotes awaiting Operator review
        FreightQuote::firstOrCreate(
            ['quote_number' => 'QT-2026-10421'],
            [
                'customer_id' => $customerIdr->id,
                'origin_location_id' => $belawan->id,
                'destination_location_id' => $rotterdam->id,
                'transport_mode' => 'SEA',
                'cargo_type' => 'REEFER',
                'commodity_description' => 'Whole Banda Nutmeg & Mace Grade A (Humidity Controlled)',
                'hs_code' => '0908.11',
                'packaging' => 'Vacuum Foil Cartons on ISPM-15 Pallets',
                'quantity' => 24,
                'is_hazardous' => false,
                'total_weight_kg' => 14200,
                'total_volume_cbm' => 26.5,
                'declared_value' => 1850000000,
                'currency_code' => 'IDR',
                'desired_departure_date' => $now->copy()->addDays(6)->toDateString(),
                'estimated_transit_days' => 24,
                'distance_km' => 10420,
                'base_freight_amount' => 54768000,
                'insurance_amount' => 6475000,
                'customs_handling_amount' => 2936500,
                'hazmat_surcharge_amount' => 0,
                'discount_amount' => 0,
                'total_amount' => 64179500,
                'tariff_breakdown' => [
                    'chargeable_basis' => '1 x Reefer unit(s) for 26.50 W/M tons',
                    'distance_km' => 10420,
                    'fx_rate_from_usd' => 15873.0,
                    'fx_source' => 'ExchangeRate-API (open.er-api.com)',
                ],
                'incoterms' => 'CIF',
                'status' => FreightQuote::STATUS_SUBMITTED,
                'customer_notes' => 'Requires phytosanitary certificate and 14C reefer ventilation log.',
                'valid_until' => $now->copy()->addDays(7),
            ]
        );

        FreightQuote::firstOrCreate(
            ['quote_number' => 'QT-2026-10422'],
            [
                'customer_id' => $customerUsd->id,
                'origin_location_id' => $kno->id,
                'destination_location_id' => $jfk->id,
                'transport_mode' => 'AIR',
                'cargo_type' => 'AIR_FREIGHT',
                'commodity_description' => 'Aceh Patchouli Essential Oil (Pogostemon cablin, Epoxy Drums)',
                'hs_code' => '3301.29',
                'packaging' => '200L UN-Certified Epoxy-Lined Steel Drums',
                'quantity' => 6,
                'is_hazardous' => true,
                'total_weight_kg' => 1280,
                'total_volume_cbm' => 3.2,
                'declared_value' => 84500,
                'currency_code' => 'USD',
                'desired_departure_date' => $now->copy()->addDays(4)->toDateString(),
                'estimated_transit_days' => 6,
                'distance_km' => 14920,
                'base_freight_amount' => 6208.00,
                'insurance_amount' => 295.75,
                'customs_handling_amount' => 140.00,
                'hazmat_surcharge_amount' => 280.00,
                'discount_amount' => 0,
                'total_amount' => 6923.75,
                'tariff_breakdown' => [
                    'chargeable_basis' => '1280.00 chargeable kg (max weight 1280.00 kg, volumetric 534.40 kg)',
                    'distance_km' => 14920,
                    'fx_rate_from_usd' => 1.0,
                    'fx_source' => 'Direct',
                ],
                'incoterms' => 'CIP',
                'status' => FreightQuote::STATUS_SUBMITTED,
                'customer_notes' => 'Include GC-MS purity certificate and IATA DGD declaration.',
                'valid_until' => $now->copy()->addDays(7),
            ]
        );

        // 2. Two ISSUED invoices linked to existing customer shipments (ready to pay via Midtrans IDR & Stripe USD)
        $idrShipment = Shipment::where('customer_id', $customerIdr->id)->orderBy('id')->first();
        $usdShipment = Shipment::where('customer_id', $customerUsd->id)->orderBy('id')->first();
        $eurShipment = Shipment::where('customer_id', $customerEur->id)->orderBy('id')->first();
        $idrPaidShipment = Shipment::where('customer_id', $customerIdr->id)->orderByDesc('id')->first();

        if ($idrShipment) {
            Invoice::firstOrCreate(
                ['invoice_number' => 'INV-2026-20101'],
                [
                    'customer_id' => $customerIdr->id,
                    'shipment_id' => $idrShipment->id,
                    'issued_by' => $operator->id,
                    'currency_code' => 'IDR',
                    'incoterms' => 'FOB',
                    'subtotal_amount' => 48750000,
                    'tax_amount' => 0,
                    'total_amount' => 48750000,
                    'usd_equivalent_amount' => 3071.25,
                    'idr_equivalent_amount' => 48750000,
                    'line_items' => [
                        ['code' => 'FRT-SHP', 'description' => "Freight Charge for {$idrShipment->tracking_number} (IDBLW Corridor)", 'amount' => 42500000],
                        ['code' => 'INS-CRG', 'description' => 'Cargo Marine / Transit Insurance (0.35% Declared Value)', 'amount' => 3313500],
                        ['code' => 'CUS-DOC', 'description' => 'Export Phytosanitary, COO & Customs Clearance Handling', 'amount' => 2936500],
                    ],
                    'status' => Invoice::STATUS_ISSUED,
                    'due_date' => $now->copy()->addDays(5)->toDateString(),
                    'notes' => 'Payable via Midtrans IDR (QRIS / Virtual Account) or Stripe USD.',
                ]
            );
        }

        if ($usdShipment) {
            Invoice::firstOrCreate(
                ['invoice_number' => 'INV-2026-20102'],
                [
                    'customer_id' => $customerUsd->id,
                    'shipment_id' => $usdShipment->id,
                    'issued_by' => $operator->id,
                    'currency_code' => 'USD',
                    'incoterms' => 'CIF',
                    'subtotal_amount' => 5420.00,
                    'tax_amount' => 0,
                    'total_amount' => 5420.00,
                    'usd_equivalent_amount' => 5420.00,
                    'idr_equivalent_amount' => 86031660,
                    'line_items' => [
                        ['code' => 'FRT-SHP', 'description' => "Freight Charge for {$usdShipment->tracking_number}", 'amount' => 4850.00],
                        ['code' => 'INS-CRG', 'description' => 'Cargo Marine / Transit Insurance (0.35% Declared Value)', 'amount' => 385.00],
                        ['code' => 'CUS-DOC', 'description' => 'Export Phytosanitary, COO & Customs Clearance Handling', 'amount' => 185.00],
                    ],
                    'status' => Invoice::STATUS_ISSUED,
                    'due_date' => $now->copy()->addDays(6)->toDateString(),
                    'notes' => 'Settle via Stripe Checkout (USD) or Midtrans Snap (IDR).',
                ]
            );
        }

        // 3. Two PAID invoices + SUCCEEDED PaymentTransactions (Midtrans + Stripe)
        if ($idrPaidShipment && $idrPaidShipment->id !== $idrShipment?->id) {
            $paidIdrInvoice = Invoice::firstOrCreate(
                ['invoice_number' => 'INV-2026-20088'],
                [
                    'receipt_number' => 'RCP-2026-20088',
                    'customer_id' => $customerIdr->id,
                    'shipment_id' => $idrPaidShipment->id,
                    'issued_by' => $operator->id,
                    'currency_code' => 'IDR',
                    'incoterms' => 'FOB',
                    'subtotal_amount' => 36400000,
                    'tax_amount' => 0,
                    'total_amount' => 36400000,
                    'usd_equivalent_amount' => 2293.20,
                    'idr_equivalent_amount' => 36400000,
                    'line_items' => [
                        ['code' => 'FRT-SHP', 'description' => "Freight Charge for {$idrPaidShipment->tracking_number}", 'amount' => 31800000],
                        ['code' => 'INS-CRG', 'description' => 'Cargo Marine / Transit Insurance', 'amount' => 1663500],
                        ['code' => 'CUS-DOC', 'description' => 'Export Phytosanitary & Customs Handling', 'amount' => 2936500],
                    ],
                    'status' => Invoice::STATUS_PAID,
                    'due_date' => $now->copy()->subDays(10)->toDateString(),
                    'paid_at' => $now->copy()->subDays(12),
                    'paid_gateway' => PaymentTransaction::GATEWAY_MIDTRANS,
                    'paid_reference' => 'MID-SBX-884210FA',
                ]
            );

            PaymentTransaction::firstOrCreate(
                ['transaction_reference' => 'NUSA-MID-20261120-88421A'],
                [
                    'invoice_id' => $paidIdrInvoice->id,
                    'customer_id' => $customerIdr->id,
                    'gateway' => PaymentTransaction::GATEWAY_MIDTRANS,
                    'gateway_mode' => PaymentTransaction::MODE_LOCAL_SANDBOX,
                    'gateway_session_id' => 'snap_seeded_20088',
                    'gateway_transaction_id' => 'MID-SBX-884210FA',
                    'idempotency_key' => 'seeded-midtrans-20088',
                    'payment_method_type' => 'bca_va',
                    'settlement_currency' => 'IDR',
                    'settlement_amount' => 36400000,
                    'fx_rate_used' => 1.0,
                    'status' => PaymentTransaction::STATUS_SUCCEEDED,
                    'signature_verified' => true,
                    'paid_at' => $now->copy()->subDays(12),
                ]
            );
        }

        if ($eurShipment) {
            $paidEurInvoice = Invoice::firstOrCreate(
                ['invoice_number' => 'INV-2026-20091'],
                [
                    'receipt_number' => 'RCP-2026-20091',
                    'customer_id' => $customerEur->id,
                    'shipment_id' => $eurShipment->id,
                    'issued_by' => $operator->id,
                    'currency_code' => 'EUR',
                    'incoterms' => 'CIF',
                    'subtotal_amount' => 4180.00,
                    'tax_amount' => 0,
                    'total_amount' => 4180.00,
                    'usd_equivalent_amount' => 4543.48,
                    'idr_equivalent_amount' => 72118658,
                    'line_items' => [
                        ['code' => 'FRT-SHP', 'description' => "Freight Charge for {$eurShipment->tracking_number}", 'amount' => 3720.00],
                        ['code' => 'INS-CRG', 'description' => 'Cargo Marine / Transit Insurance', 'amount' => 290.00],
                        ['code' => 'CUS-DOC', 'description' => 'Export Phytosanitary & Customs Handling', 'amount' => 170.00],
                    ],
                    'status' => Invoice::STATUS_PAID,
                    'due_date' => $now->copy()->subDays(8)->toDateString(),
                    'paid_at' => $now->copy()->subDays(9),
                    'paid_gateway' => PaymentTransaction::GATEWAY_STRIPE,
                    'paid_reference' => 'pi_sbx_20091eur',
                ]
            );

            PaymentTransaction::firstOrCreate(
                ['transaction_reference' => 'NUSA-STR-20261123-20091B'],
                [
                    'invoice_id' => $paidEurInvoice->id,
                    'customer_id' => $customerEur->id,
                    'gateway' => PaymentTransaction::GATEWAY_STRIPE,
                    'gateway_mode' => PaymentTransaction::MODE_LOCAL_SANDBOX,
                    'gateway_session_id' => 'cs_seeded_20091',
                    'gateway_transaction_id' => 'pi_sbx_20091eur',
                    'idempotency_key' => 'seeded-stripe-20091',
                    'payment_method_type' => 'card',
                    'settlement_currency' => 'EUR',
                    'settlement_amount' => 4180.00,
                    'fx_rate_used' => 1.0,
                    'status' => PaymentTransaction::STATUS_SUCCEEDED,
                    'signature_verified' => true,
                    'paid_at' => $now->copy()->subDays(9),
                ]
            );
        }
    }
}
