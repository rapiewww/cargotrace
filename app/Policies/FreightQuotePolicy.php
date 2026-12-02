<?php

namespace App\Policies;

use App\Models\FreightQuote;
use App\Models\User;

class FreightQuotePolicy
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

    public function view(User $user, FreightQuote $quote): bool
    {
        if ($user->role === 'operator') {
            return true;
        }

        return $user->role === 'customer' && (int) $quote->customer_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['customer', 'operator'], true);
    }

    public function review(User $user, FreightQuote $quote): bool
    {
        return $user->role === 'operator';
    }

    public function cancel(User $user, FreightQuote $quote): bool
    {
        return $user->role === 'customer'
            && (int) $quote->customer_id === (int) $user->id
            && $quote->status === FreightQuote::STATUS_SUBMITTED;
    }
}
