<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Notification;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementWebController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): View
    {
        $query = User::query();

        if ($request->filled('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('company_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('trade_account_status')) {
            $query->where('trade_account_status', $request->query('trade_account_status'));
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $request->boolean('is_active', true);

        if (isset($data['country_code'])) {
            $data['country_code'] = strtoupper($data['country_code']);
        }

        // Admin-provisioned B2B client accounts default to VERIFIED unless explicitly chosen otherwise
        $tradeStatus = $data['trade_account_status'] ?? User::TRADE_STATUS_VERIFIED;
        $data['trade_account_status'] = $tradeStatus;
        if ($tradeStatus === User::TRADE_STATUS_VERIFIED) {
            $data['verified_at'] = now();
            $data['verified_by'] = Auth::id();
        }

        $user = User::create($data);

        $this->auditService->log('USER_CREATED', $user, null, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'trade_account_status' => $user->trade_account_status,
        ]);

        return redirect()->route('admin.users.index')->with('success', "User {$user->name} created successfully.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $currentUser = Auth::user();

        // Prevent self-demotion
        if ($currentUser->id === $user->id && $request->input('role') !== 'admin') {
            return back()->withErrors(['role' => 'You cannot demote your own administrator account.']);
        }

        // Prevent self-deactivation
        $isActive = $request->boolean('is_active', true);
        if ($currentUser->id === $user->id && ! $isActive) {
            return back()->withErrors(['is_active' => 'You cannot deactivate your own administrator account.']);
        }

        $data = $request->validated();

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $data['is_active'] = $isActive;
        if (isset($data['country_code'])) {
            $data['country_code'] = strtoupper($data['country_code']);
        }

        if (isset($data['trade_account_status'])) {
            if ($data['trade_account_status'] === User::TRADE_STATUS_VERIFIED && $user->trade_account_status !== User::TRADE_STATUS_VERIFIED) {
                $data['verified_at'] = now();
                $data['verified_by'] = Auth::id();
            } elseif ($data['trade_account_status'] !== User::TRADE_STATUS_VERIFIED) {
                $data['verified_at'] = null;
                $data['verified_by'] = null;
            }
        }

        $oldValues = $user->only(['name', 'email', 'role', 'is_active', 'company_name', 'trade_account_status', 'tax_id']);

        $user->update($data);

        $this->auditService->log('USER_UPDATED', $user, $oldValues, $user->only(['name', 'email', 'role', 'is_active', 'company_name', 'trade_account_status', 'tax_id']));

        return redirect()->route('admin.users.index')->with('success', "User {$user->name} updated successfully.");
    }

    public function updateTradeStatus(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'trade_account_status' => ['required', Rule::in([User::TRADE_STATUS_STANDARD, User::TRADE_STATUS_PENDING, User::TRADE_STATUS_VERIFIED])],
            'verification_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldValues = $user->only(['trade_account_status', 'verified_at', 'verified_by', 'verification_notes']);
        $newStatus = $validated['trade_account_status'];

        $user->update([
            'trade_account_status' => $newStatus,
            'verified_at' => $newStatus === User::TRADE_STATUS_VERIFIED ? now() : null,
            'verified_by' => $newStatus === User::TRADE_STATUS_VERIFIED ? Auth::id() : null,
            'verification_notes' => $validated['verification_notes'] ?? $user->verification_notes,
        ]);

        $action = $newStatus === User::TRADE_STATUS_VERIFIED ? 'TRADE_ACCOUNT_VERIFIED' : 'TRADE_ACCOUNT_STATUS_UPDATED';
        $this->auditService->log($action, $user, $oldValues, $user->only(['trade_account_status', 'verified_at', 'verified_by', 'verification_notes']));

        if ($user->isCustomer()) {
            Notification::create([
                'user_id' => $user->id,
                'shipment_id' => null,
                'type' => $action,
                'title' => $newStatus === User::TRADE_STATUS_VERIFIED
                    ? __('Corporate Trade Account Verified')
                    : __('Trade Account Status Updated'),
                'message' => $newStatus === User::TRADE_STATUS_VERIFIED
                    ? __('Your B2B trade profile has been approved. Corporate credit and priority customs terms are active.')
                    : ($validated['verification_notes'] ?? __('Your trade verification status was returned to Standard.')),
            ]);
        }

        return back()->with('success', __('Trade account status for :name updated to :status.', ['name' => $user->name, 'status' => $newStatus]));
    }

    public function destroy(User $user): RedirectResponse
    {
        $currentUser = Auth::user();

        if ($currentUser->id === $user->id) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        $userName = $user->name;
        $oldValues = $user->toArray();

        $user->delete();

        $this->auditService->log('USER_DELETED', $user, $oldValues, null);

        return redirect()->route('admin.users.index')->with('success', "User {$userName} deleted successfully.");
    }
}
