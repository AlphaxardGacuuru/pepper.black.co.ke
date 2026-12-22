<?php

namespace Tests\Feature\Stores;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Store;
use App\Models\User;
use App\Models\UserStore;
use Database\Seeders\RoleSeeder;

/**
 * Builds store owners, their stores, menus and staff, and the Super
 * Admin for the feature tests.
 */
trait CreatesStores
{
    protected function owner(): User
    {
        return User::factory()
            ->create();
    }

    protected function superAdmin(): User
    {
        $this->seed(RoleSeeder::class);

        return tap(User::factory()->create())
            ->assignRole('Super Admin');
    }

    protected function storeFor(User $owner, array $attributes = []): Store
    {
        return Store::factory()
            ->create([
                'user_id' => $owner->id,
                ...$attributes,
            ]);
    }

    protected function menuItemFor(Store $store, array $attributes = []): MenuItem
    {
        return MenuItem::factory()
            ->create([
                'store_id' => $store->id,
                ...$attributes,
            ]);
    }

    protected function menuCategoryFor(Store $store, array $attributes = []): MenuCategory
    {
        return MenuCategory::factory()
            ->create([
                'store_id' => $store->id,
                ...$attributes,
            ]);
    }

    protected function staffOn(Store $store): User
    {
        $staff = User::factory()
            ->create();

        UserStore::query()
            ->forceCreate([
                'user_id' => $staff->id,
                'store_id' => $store->id,
            ]);

        return $staff;
    }
}
