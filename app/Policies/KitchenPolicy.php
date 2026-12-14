<?php

namespace App\Policies;

use App\Models\Kitchen;
use App\Models\User;

/**
 * Owners and their staff (user_kitchens) manage a kitchen; only the owner
 * deletes it. The Super Admin may do anything.
 */
class KitchenPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function view(User $user, Kitchen $kitchen): bool
    {
        return $kitchen->isManagedBy($user);
    }

    public function update(User $user, Kitchen $kitchen): bool
    {
        return $kitchen->isManagedBy($user);
    }

    public function delete(User $user, Kitchen $kitchen): bool
    {
        return $kitchen->user_id === $user->id;
    }
}
