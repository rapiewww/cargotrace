<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed users table with the four core demo accounts (credentials preserved)
     * plus four fictional spice wholesaler and fragrance house buyer accounts.
     */
    public function run(): void
    {
        $verifiedAt = Carbon::now()->subDays(90);
        $password = Hash::make('password');

        $users = [
            [
                'email' => 'admin@cargotrace.test',
                'name' => 'Hendra Wijaya',
                'role' => 'admin',
                'company_name' => 'Nusa Spice Freight HQ',
                'tax_id' => 'ID-NPWP-01.842.910.4-051.000',
                'country_code' => 'ID',
                'business_type' => 'Freight Forwarder HQ',
                'phone' => '+62-61-555-0100',
                'preferred_currency' => 'USD',
            ],
            [
                'email' => 'operator@cargotrace.test',
                'name' => 'Sari Kusuma',
                'role' => 'operator',
                'company_name' => 'Nusa Spice Freight Operations Desk',
                'tax_id' => 'SG-UEN-202104892K',
                'country_code' => 'SG',
                'business_type' => 'Port Operations Desk',
                'phone' => '+65-6789-0123',
                'preferred_currency' => 'SGD',
            ],
            [
                'email' => 'customer@cargotrace.test',
                'name' => 'PT Rempah Nusantara Sejahtera',
                'role' => 'customer',
                'company_name' => 'PT Rempah Nusantara Sejahtera',
                'tax_id' => 'ID-NPWP-02.415.678.9-121.000',
                'country_code' => 'ID',
                'business_type' => 'Spice Exporter',
                'phone' => '+62-21-555-4321',
                'preferred_currency' => 'IDR',
            ],
            [
                'email' => 'customer2@cargotrace.test',
                'name' => 'Van der Berg Spice Trading B.V.',
                'role' => 'customer',
                'company_name' => 'Van der Berg Spice Trading B.V.',
                'tax_id' => 'NL-EORI-814920341',
                'country_code' => 'NL',
                'business_type' => 'Wholesale Importer',
                'phone' => '+31-10-890-1234',
                'preferred_currency' => 'EUR',
            ],
            [
                'email' => 'customer3@cargotrace.test',
                'name' => "Maison L'Essence Grasse S.A.S.",
                'role' => 'customer',
                'company_name' => "Maison L'Essence Grasse S.A.S.",
                'tax_id' => 'FR-EORI-49201847300019',
                'country_code' => 'FR',
                'business_type' => 'Fragrance House',
                'phone' => '+33-4-93-55-0190',
                'preferred_currency' => 'EUR',
            ],
            [
                'email' => 'customer4@cargotrace.test',
                'name' => 'Hudson Valley Botanicals Inc.',
                'role' => 'customer',
                'company_name' => 'Hudson Valley Botanicals Inc.',
                'tax_id' => 'US-EIN-84-3910482',
                'country_code' => 'US',
                'business_type' => 'Botanical Processor',
                'phone' => '+1-212-555-0184',
                'preferred_currency' => 'USD',
            ],
            [
                'email' => 'customer5@cargotrace.test',
                'name' => 'Deccan Aroma & Spices Pvt. Ltd.',
                'role' => 'customer',
                'company_name' => 'Deccan Aroma & Spices Pvt. Ltd.',
                'tax_id' => 'IN-GSTIN-27AABCU9603R1ZM',
                'country_code' => 'IN',
                'business_type' => 'Botanical Processor',
                'phone' => '+91-22-5550-2410',
                'preferred_currency' => 'INR',
            ],
            [
                'email' => 'customer6@cargotrace.test',
                'name' => 'Al-Mina Gulf Spice Merchants LLC',
                'role' => 'customer',
                'company_name' => 'Al-Mina Gulf Spice Merchants LLC',
                'tax_id' => 'AE-TRN-100492817300003',
                'country_code' => 'AE',
                'business_type' => 'Wholesale Importer',
                'phone' => '+971-4-555-0162',
                'preferred_currency' => 'USD',
            ],
        ];

        $adminId = null;

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => $password,
                    'role' => $data['role'],
                    'company_name' => $data['company_name'],
                    'tax_id' => $data['tax_id'],
                    'country_code' => $data['country_code'],
                    'business_type' => $data['business_type'],
                    'phone' => $data['phone'],
                    'preferred_currency' => $data['preferred_currency'],
                    'is_active' => true,
                    'email_verified_at' => $verifiedAt,
                    'trade_account_status' => User::TRADE_STATUS_VERIFIED,
                    'verified_at' => $verifiedAt,
                    'verified_by' => $adminId,
                    'verification_notes' => 'Corporate onboarding verified during client account provisioning.',
                ]
            );

            if ($data['role'] === 'admin' && $adminId === null) {
                $adminId = $user->id;
            }
        }
    }
}
