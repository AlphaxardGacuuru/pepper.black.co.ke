<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Whoever manages the order's kitchen works through its orders. The Super
 * Admin may do anything.
 */
class OrderPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function view(User $user, Order $order): bool
    {
        return $order->kitchen->isManagedBy($user);
    }

    public function update(User $user, Order $order): bool
    {
        return $order->kitchen->isManagedBy($user);
    }
}
