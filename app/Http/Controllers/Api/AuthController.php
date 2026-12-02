<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Notification;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    /**
     * Register a new customer user account.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
            'company_name' => $validated['company_name'] ?? null,
            'tax_id' => $validated['tax_id'] ?? null,
            'country_code' => isset($validated['country_code']) ? strtoupper($validated['country_code']) : null,
            'business_type' => $validated['business_type'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'preferred_currency' => strtoupper($validated['preferred_currency'] ?? 'USD'),
            'is_active' => true,
            'trade_account_status' => User::TRADE_STATUS_STANDARD,
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Customer account registered successfully.',
            'token' => $token,
            'user' => new UserResource($user),
        ], Response::HTTP_CREATED);
    }

    /**
     * Authenticate user credentials and issue a Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid email or password credentials.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Your account is deactivated. Please contact support.',
            ], Response::HTTP_FORBIDDEN);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Authenticated successfully.',
            'token' => $token,
            'user' => new UserResource($user),
        ], Response::HTTP_OK);
    }

    /**
     * Revoke active token on logout.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Logged out successfully.',
        ], Response::HTTP_OK);
    }

    /**
     * Retrieve authenticated user profile.
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'user' => new UserResource($request->user()),
        ], Response::HTTP_OK);
    }

    /**
     * Update authenticated user's B2B corporate trade profile and optionally submit KYB verification.
     */
    public function updateTradeProfile(Request $request, AuditService $auditService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $submitKyb = $request->boolean('submit_verification');

        $validated = $request->validate([
            'company_name' => [$submitKyb ? 'required' : 'nullable', 'string', 'max:255'],
            'tax_id' => [$submitKyb ? 'required' : 'nullable', 'string', 'max:80'],
            'country_code' => [$submitKyb ? 'required' : 'nullable', 'string', 'size:2'],
            'business_type' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:50'],
            'preferred_currency' => ['nullable', Rule::in(['USD', 'EUR', 'IDR', 'SGD', 'INR', 'GBP'])],
        ]);

        $oldValues = $user->only(['company_name', 'tax_id', 'country_code', 'business_type', 'phone', 'preferred_currency', 'trade_account_status']);

        $payload = array_filter([
            'company_name' => $validated['company_name'] ?? null,
            'tax_id' => $validated['tax_id'] ?? null,
            'country_code' => isset($validated['country_code']) ? strtoupper($validated['country_code']) : null,
            'business_type' => $validated['business_type'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'preferred_currency' => isset($validated['preferred_currency']) ? strtoupper($validated['preferred_currency']) : null,
        ], static fn ($value) => $value !== null);

        if ($submitKyb && $user->trade_account_status === User::TRADE_STATUS_STANDARD) {
            $payload['trade_account_status'] = User::TRADE_STATUS_PENDING;
        }

        $user->update($payload);

        $action = ($payload['trade_account_status'] ?? null) === User::TRADE_STATUS_PENDING
            ? 'TRADE_KYB_SUBMITTED'
            : 'TRADE_PROFILE_UPDATED';

        $auditService->log($action, $user, $oldValues, $user->only(['company_name', 'tax_id', 'country_code', 'business_type', 'trade_account_status']));

        if ($action === 'TRADE_KYB_SUBMITTED') {
            $admins = User::where('role', 'admin')->where('is_active', true)->get();
            foreach ($admins as $admin) {
                Notification::create([
                    'user_id' => $admin->id,
                    'shipment_id' => null,
                    'type' => 'TRADE_KYB_SUBMITTED',
                    'title' => "KYB Verification Requested: {$user->company_name}",
                    'message' => "Customer {$user->name} ({$user->email}) submitted tax ID {$user->tax_id} for B2B trade verification.",
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => $action === 'TRADE_KYB_SUBMITTED'
                ? 'Corporate KYB profile submitted for verification.'
                : 'Trade profile updated successfully.',
            'user' => new UserResource($user->fresh()),
        ], Response::HTTP_OK);
    }
}
