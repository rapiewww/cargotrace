<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'operator', 'customer'], true);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->role === 'operator') {
            return true;
        }

        return $user->role === 'customer' && (int) $invoice->customer_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role === 'operator';
    }

    public function pay(User $user, Invoice $invoice): bool
    {
        return $user->role === 'customer'
            && (int) $invoice->customer_id === (int) $user->id
            && $invoice->status === Invoice::STATUS_ISSUED;
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $user->role === 'operator'
            && $invoice->status === Invoice::STATUS_ISSUED;
    }
}
