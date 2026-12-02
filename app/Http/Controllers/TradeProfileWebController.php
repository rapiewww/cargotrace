<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TradeProfileWebController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function show(): View
    {
        $user = Auth::user()->load('verifier');

        return view('account.trade-profile', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $submitKyb = $request->boolean('submit_verification');

        $rules = [
            'company_name' => [$submitKyb ? 'required' : 'nullable', 'string', 'max:255'],
            'tax_id' => [$submitKyb ? 'required' : 'nullable', 'string', 'max:80'],
            'country_code' => [$submitKyb ? 'required' : 'nullable', 'string', 'size:2'],
            'business_type' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:50'],
            'preferred_currency' => ['required', Rule::in(['USD', 'EUR', 'IDR', 'SGD', 'INR', 'GBP'])],
        ];

        $validated = $request->validate($rules);

        $oldValues = $user->only([
            'company_name', 'tax_id', 'country_code', 'business_type', 'phone', 'preferred_currency', 'trade_account_status',
        ]);

        $payload = [
            'company_name' => $validated['company_name'] ?? $user->company_name,
            'tax_id' => $validated['tax_id'] ?? $user->tax_id,
            'country_code' => isset($validated['country_code']) ? strtoupper($validated['country_code']) : $user->country_code,
            'business_type' => $validated['business_type'] ?? $user->business_type,
            'phone' => $validated['phone'] ?? $user->phone,
            'preferred_currency' => strtoupper($validated['preferred_currency']),
        ];

        $transitionedToPending = false;
        if ($submitKyb && $user->trade_account_status === User::TRADE_STATUS_STANDARD) {
            $payload['trade_account_status'] = User::TRADE_STATUS_PENDING;
            $transitionedToPending = true;
        }

        $user->update($payload);

        if ($transitionedToPending) {
            $this->auditService->log('TRADE_KYB_SUBMITTED', $user, $oldValues, $user->only([
                'company_name', 'tax_id', 'country_code', 'business_type', 'trade_account_status',
            ]));

            $admins = User::where('role', 'admin')->where('is_active', true)->get();
            foreach ($admins as $admin) {
                Notification::create([
                    'user_id' => $admin->id,
                    'shipment_id' => null,
                    'type' => 'TRADE_KYB_SUBMITTED',
                    'title' => __('KYB Verification Requested: :company', ['company' => $user->company_name ?? $user->name]),
                    'message' => __('Customer :name (:email) submitted tax ID :tax for B2B trade verification.', [
                        'name' => $user->name,
                        'email' => $user->email,
                        'tax' => $user->tax_id ?? '-',
                    ]),
                ]);
            }

            return redirect()->route('account.trade-profile')->with('success', __('Corporate KYB profile submitted for administrator review.'));
        }

        $this->auditService->log('TRADE_PROFILE_UPDATED', $user, $oldValues, $user->only([
            'company_name', 'tax_id', 'country_code', 'business_type', 'phone', 'preferred_currency',
        ]));

        return redirect()->route('account.trade-profile')->with('success', __('Trade profile updated successfully.'));
    }
}
