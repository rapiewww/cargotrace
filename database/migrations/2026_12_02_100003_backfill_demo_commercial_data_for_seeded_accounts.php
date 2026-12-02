<?php

use App\Models\FreightQuote;
use App\Models\User;
use Database\Seeders\CommercialSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Backfill B2B trade verification metadata on existing seeded demo accounts
     * and populate initial commercial quotes/invoices when upgrading an already-seeded database.
     */
    public function up(): void
    {
        if (! User::where('email', 'customer@cargotrace.test')->exists()) {
            return;
        }

        $corporateProfiles = [
            'admin@cargotrace.test' => ['tax_id' => 'ID-NPWP-01.842.910.4-051.000', 'country_code' => 'ID', 'business_type' => 'Freight Forwarder HQ'],
            'operator@cargotrace.test' => ['tax_id' => 'SG-UEN-202104892K', 'country_code' => 'SG', 'business_type' => 'Port Operations Desk'],
            'customer@cargotrace.test' => ['tax_id' => 'ID-NPWP-02.415.678.9-121.000', 'country_code' => 'ID', 'business_type' => 'Spice Exporter'],
            'customer2@cargotrace.test' => ['tax_id' => 'NL-EORI-814920341', 'country_code' => 'NL', 'business_type' => 'Wholesale Importer'],
            'customer3@cargotrace.test' => ['tax_id' => 'FR-EORI-49201847300019', 'country_code' => 'FR', 'business_type' => 'Fragrance House'],
            'customer4@cargotrace.test' => ['tax_id' => 'US-EIN-84-3910482', 'country_code' => 'US', 'business_type' => 'Botanical Processor'],
            'customer5@cargotrace.test' => ['tax_id' => 'IN-GSTIN-27AABCU9603R1ZM', 'country_code' => 'IN', 'business_type' => 'Botanical Processor'],
            'customer6@cargotrace.test' => ['tax_id' => 'AE-TRN-100492817300003', 'country_code' => 'AE', 'business_type' => 'Wholesale Importer'],
        ];

        $adminId = User::where('email', 'admin@cargotrace.test')->value('id');

        foreach ($corporateProfiles as $email => $meta) {
            User::where('email', $email)
                ->whereNull('tax_id')
                ->update([
                    'tax_id' => $meta['tax_id'],
                    'country_code' => $meta['country_code'],
                    'business_type' => $meta['business_type'],
                    'trade_account_status' => User::TRADE_STATUS_VERIFIED,
                    'verified_at' => now(),
                    'verified_by' => $email === 'admin@cargotrace.test' ? null : $adminId,
                    'verification_notes' => 'Corporate onboarding verified during client account provisioning.',
                ]);
        }

        if (FreightQuote::count() === 0) {
            app(CommercialSeeder::class)->run();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Table drops and column removals are handled by earlier commercial/B2B migrations.
    }
};
