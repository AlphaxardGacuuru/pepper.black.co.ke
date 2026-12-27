<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Store;
use App\Models\UserStore;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\BlackPotSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Black Pot, the store shown to clients, seeded in production.
 */
class BlackPotSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_black_pot_with_staff_categories_and_a_menu(): void
    {
        $this->seed([RoleSeeder::class, AdminUserSeeder::class, BlackPotSeeder::class, BlackPotSeeder::class]);

        $store = Store::query()
            ->where("slug", "black-pot")
            ->sole();

        $this->assertSame("alphaxardgacuuru47@gmail.com", $store->user->email);

        $staff = UserStore::query()
            ->where("store_id", $store->id)
            ->with("user")
            ->get();

        $this->assertCount(7, $staff);
        $staff->each(fn (UserStore $member) => $this->assertStringStartsWith("https://images.unsplash.com/", $member->user->avatar));
        $this->assertCount(7, $staff->pluck("user.avatar")->unique());
        $this->assertEquals(["Delivery"], $staff->firstWhere("user.name", "Samuel Kibet")->getRoleNames()->all());

        $this->assertSame(7, $store->menuCategories()->whereNull("parent_id")->count());
        $this->assertGreaterThan(8, $store->menuCategories()->whereNotNull("parent_id")->count());

        $items = $store
            ->menuItems()
            ->with("menuCategory")
            ->get();

        $this->assertCount(43, $items);
        $this->assertSame("Nyama Choma · Goat (½ kg)", $items->firstWhere("name", "Goat (½ kg)")->orderName());
        $items->each(function (MenuItem $item) {
            $this->assertStringStartsWith("https://images.unsplash.com/", $item->image);
            $this->assertNotEmpty($item->image_credit["name"]);
            $this->assertStringContainsString("utm_source=black_pepper", $item->image_credit["url"]);
        });
    }
}
