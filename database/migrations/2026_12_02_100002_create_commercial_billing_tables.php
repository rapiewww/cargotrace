<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('freight_quotes', function (Blueprint $table) {
            $table->id();
            $table->string('quote_number', 50)->unique()->index();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('origin_location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('destination_location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('carrier_id')->nullable()->constrained('carriers')->nullOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();

            $table->string('transport_mode', 20)->index();
            $table->string('cargo_type', 50);
            $table->string('commodity_description', 255);
            $table->string('hs_code', 30)->nullable();
            $table->string('packaging', 80)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->boolean('is_hazardous')->default(false);
            $table->decimal('total_weight_kg', 12, 2);
            $table->decimal('total_volume_cbm', 10, 2);
            $table->decimal('declared_value', 15, 2)->default(0);
            $table->string('currency_code', 3)->default('USD');
            $table->date('desired_departure_date');
            $table->unsignedSmallInteger('estimated_transit_days')->default(7);
            $table->decimal('distance_km', 10, 2)->default(0);

            $table->decimal('base_freight_amount', 15, 2)->default(0);
            $table->decimal('insurance_amount', 15, 2)->default(0);
            $table->decimal('customs_handling_amount', 15, 2)->default(0);
            $table->decimal('hazmat_surcharge_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->json('tariff_breakdown')->nullable();

            $table->string('incoterms', 20)->default('FOB');
            $table->string('status', 30)->default('SUBMITTED')->index();
            $table->text('customer_notes')->nullable();
            $table->text('operator_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique()->index();
            $table->string('receipt_number', 50)->nullable()->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('freight_quote_id')->nullable()->constrained('freight_quotes')->nullOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('currency_code', 3)->default('USD');
            $table->string('incoterms', 20)->default('FOB');
            $table->decimal('subtotal_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('usd_equivalent_amount', 15, 2)->default(0);
            $table->decimal('idr_equivalent_amount', 18, 2)->default(0);
            $table->json('exchange_rate_snapshot')->nullable();
            $table->json('line_items');

            $table->string('status', 30)->default('ISSUED')->index();
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->string('paid_gateway', 30)->nullable();
            $table->string('paid_reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->string('transaction_reference', 120)->unique()->index();
            $table->string('gateway', 30)->index();
            $table->string('gateway_mode', 30)->default('LOCAL_SANDBOX');
            $table->string('gateway_session_id', 191)->nullable()->index();
            $table->string('gateway_transaction_id', 191)->nullable()->index();
            $table->string('idempotency_key', 191)->unique();
            $table->string('payment_method_type', 60)->nullable();
            $table->string('settlement_currency', 3);
            $table->decimal('settlement_amount', 18, 2);
            $table->decimal('fx_rate_used', 18, 6)->default(1);
            $table->text('checkout_url')->nullable();
            $table->string('status', 30)->default('PENDING')->index();
            $table->boolean('signature_verified')->default(false);
            $table->json('gateway_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('freight_quotes');
    }
};
