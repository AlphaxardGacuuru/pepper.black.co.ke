<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\User;

/**
 * Owners and their staff (user_stores) manage a store; only the owner
 * deletes it. The Super Admin may do anything.
 */
class StorePolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function view(User $user, Store $store): bool
    {
        return $store->isManagedBy($user);
    }

    public function update(User $user, Store $store): bool
    {
        return $store->isManagedBy($user);
    }

    public function delete(User $user, Store $store): bool
    {
        return $store->user_id === $user->id;
    }
}
