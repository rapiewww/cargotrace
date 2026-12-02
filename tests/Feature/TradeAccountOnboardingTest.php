<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('self-registration via web and API creates customer with STANDARD trade status', function () {
    $webResponse = $this->post('/register', [
        'name' => 'Koperasi Pala Banda',
        'email' => 'pala.banda@example.test',
        'password' => 'SecurePass123!',
        'password_confirmation' => 'SecurePass123!',
        'company_name' => 'Koperasi Pala Banda',
        'country_code' => 'id',
        'tax_id' => 'ID-NPWP-99.100.200.3',
        'phone' => '+62-811-0000-111',
    ]);

    $webResponse->assertRedirect('/dashboard');
    $webUser = User::where('email', 'pala.banda@example.test')->first();
    expect($webUser)->not->toBeNull()
        ->and($webUser->role)->toBe('customer')
        ->and($webUser->trade_account_status)->toBe(User::TRADE_STATUS_STANDARD)
        ->and($webUser->country_code)->toBe('ID')
        ->and($webUser->isVerifiedTradeAccount())->toBeFalse();

    $apiResponse = $this->postJson('/api/register', [
        'name' => 'Aroma Traders Ltd',
        'email' => 'aroma.traders@example.test',
        'password' => 'SecurePass123!',
        'password_confirmation' => 'SecurePass123!',
        'company_name' => 'Aroma Traders Ltd',
        'country_code' => 'gb',
        'preferred_currency' => 'GBP',
    ]);

    $apiResponse->assertCreated()
        ->assertJsonPath('user.trade_account_status', User::TRADE_STATUS_STANDARD)
        ->assertJsonPath('user.is_verified_trade_account', false);
});

test('customer can submit KYB verification via web and API which logs audit and notifies admins', function () {
    $customer = User::factory()->create([
        'role' => 'customer',
        'trade_account_status' => User::TRADE_STATUS_STANDARD,
        'company_name' => null,
        'tax_id' => null,
        'country_code' => null,
    ]);

    $this->actingAs($customer)
        ->get('/account/trade-profile')
        ->assertOk()
        ->assertSee('theme-heading');

    $response = $this->actingAs($customer)->put('/account/trade-profile', [
        'company_name' => 'PT Minyak Nilam Aceh',
        'tax_id' => 'ID-NPWP-55.123.456.7',
        'country_code' => 'id',
        'business_type' => 'Spice Exporter',
        'phone' => '+62-651-555-019',
        'preferred_currency' => 'IDR',
        'submit_verification' => '1',
    ]);

    $response->assertRedirect('/account/trade-profile');
    $customer->refresh();

    expect($customer->trade_account_status)->toBe(User::TRADE_STATUS_PENDING)
        ->and($customer->company_name)->toBe('PT Minyak Nilam Aceh')
        ->and($customer->country_code)->toBe('ID');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'TRADE_KYB_SUBMITTED',
        'user_id' => $customer->id,
    ]);

    $admin = User::where('role', 'admin')->first();
    $this->assertDatabaseHas('notifications', [
        'user_id' => $admin->id,
        'type' => 'TRADE_KYB_SUBMITTED',
    ]);

    // API profile update test
    $apiCustomer = User::factory()->create([
        'role' => 'customer',
        'trade_account_status' => User::TRADE_STATUS_STANDARD,
    ]);

    $this->actingAs($apiCustomer, 'sanctum')
        ->patchJson('/api/user/trade-profile', [
            'company_name' => 'Euro Spice GmbH',
            'tax_id' => 'DE-EORI-998877',
            'country_code' => 'DE',
            'preferred_currency' => 'EUR',
            'submit_verification' => true,
        ])
        ->assertOk()
        ->assertJsonPath('user.trade_account_status', User::TRADE_STATUS_PENDING);
});

test('admin provisioned customer defaults to VERIFIED and admin can approve pending KYB accounts', function () {
    $admin = User::where('role', 'admin')->first();
    $operator = User::where('role', 'operator')->first();

    $createResponse = $this->actingAs($admin)->post('/admin/users', [
        'name' => 'B2B Client Provisioned',
        'email' => 'provisioned.client@example.test',
        'password' => 'SecurePass123!',
        'password_confirmation' => 'SecurePass123!',
        'role' => 'customer',
        'company_name' => 'Rotterdam Spice BV',
        'tax_id' => 'NL-EORI-123456',
        'country_code' => 'NL',
        'business_type' => 'Wholesale Importer',
        'preferred_currency' => 'EUR',
        'is_active' => '1',
    ]);

    $createResponse->assertRedirect('/admin/users');
    $provisioned = User::where('email', 'provisioned.client@example.test')->first();
    expect($provisioned->trade_account_status)->toBe(User::TRADE_STATUS_VERIFIED)
        ->and($provisioned->verified_by)->toBe($admin->id)
        ->and($provisioned->verified_at)->not->toBeNull();

    $pendingCustomer = User::factory()->create([
        'role' => 'customer',
        'trade_account_status' => User::TRADE_STATUS_PENDING,
        'company_name' => 'Aceh Botanical CV',
        'tax_id' => 'ID-NPWP-88.777.666.5',
        'country_code' => 'ID',
    ]);

    // Operator cannot verify trade status
    $this->actingAs($operator)->patch("/admin/users/{$pendingCustomer->id}/trade-status", [
        'trade_account_status' => User::TRADE_STATUS_VERIFIED,
    ])->assertForbidden();

    // Admin approves KYB
    $this->actingAs($admin)->patch("/admin/users/{$pendingCustomer->id}/trade-status", [
        'trade_account_status' => User::TRADE_STATUS_VERIFIED,
        'verification_notes' => 'NPWP validated against corporate deed.',
    ])->assertRedirect();

    $pendingCustomer->refresh();
    expect($pendingCustomer->trade_account_status)->toBe(User::TRADE_STATUS_VERIFIED)
        ->and($pendingCustomer->verified_by)->toBe($admin->id)
        ->and($pendingCustomer->verified_at)->not->toBeNull()
        ->and($pendingCustomer->isVerifiedTradeAccount())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'TRADE_ACCOUNT_VERIFIED',
        'user_id' => $admin->id,
    ]);

    $this->assertDatabaseHas('notifications', [
        'user_id' => $pendingCustomer->id,
        'type' => 'TRADE_ACCOUNT_VERIFIED',
    ]);

    // Filter regression check: empty query params (converted to null) must not filter is_active=0
    $this->actingAs($admin)
        ->get('/admin/users?search=&role=&trade_account_status=VERIFIED&is_active=')
        ->assertOk()
        ->assertSee('Admin Portal (10)')
        ->assertSee('Aceh Botanical CV');
});
