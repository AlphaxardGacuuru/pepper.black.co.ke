<?php

namespace Tests\Feature\Kitchens;

use App\Models\Kitchen;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use App\Models\UserKitchen;
use Database\Seeders\RoleSeeder;

/**
 * Builds kitchen owners, their kitchens, menus and staff, and the Super
 * Admin for the feature tests.
 */
trait CreatesKitchens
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

    protected function kitchenFor(User $owner, array $attributes = []): Kitchen
    {
        return Kitchen::factory()
            ->create([
                'user_id' => $owner->id,
                ...$attributes,
            ]);
    }

    protected function menuItemFor(Kitchen $kitchen, array $attributes = []): MenuItem
    {
        return MenuItem::factory()
            ->create([
                'kitchen_id' => $kitchen->id,
                ...$attributes,
            ]);
    }

    protected function menuCategoryFor(Kitchen $kitchen, array $attributes = []): MenuCategory
    {
        return MenuCategory::factory()
            ->create([
                'kitchen_id' => $kitchen->id,
                ...$attributes,
            ]);
    }

    protected function staffOn(Kitchen $kitchen): User
    {
        $staff = User::factory()
            ->create();

        UserKitchen::query()
            ->forceCreate([
                'user_id' => $staff->id,
                'kitchen_id' => $kitchen->id,
            ]);

        return $staff;
    }
}
