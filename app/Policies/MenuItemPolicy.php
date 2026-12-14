<?php

namespace App\Policies;

use App\Models\MenuItem;
use App\Models\User;

/**
 * Whoever manages the item's kitchen manages its menu. The Super Admin may
 * do anything.
 */
class MenuItemPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function view(User $user, MenuItem $menuItem): bool
    {
        return $menuItem->kitchen->isManagedBy($user);
    }

    public function update(User $user, MenuItem $menuItem): bool
    {
        return $menuItem->kitchen->isManagedBy($user);
    }

    public function delete(User $user, MenuItem $menuItem): bool
    {
        return $menuItem->kitchen->isManagedBy($user);
    }
}
