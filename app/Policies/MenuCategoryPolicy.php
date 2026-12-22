<?php

namespace App\Policies;

use App\Models\MenuCategory;
use App\Models\User;

/**
 * Whoever manages the category's store manages it. The Super Admin may
 * do anything.
 */
class MenuCategoryPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function update(User $user, MenuCategory $menuCategory): bool
    {
        return $menuCategory->store->isManagedBy($user);
    }

    public function delete(User $user, MenuCategory $menuCategory): bool
    {
        return $menuCategory->store->isManagedBy($user);
    }
}
