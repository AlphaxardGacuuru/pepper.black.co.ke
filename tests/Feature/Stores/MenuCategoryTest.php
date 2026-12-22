<?php

namespace Tests\Feature\Stores;

use App\Models\MenuItem;
use App\Models\TemporaryUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Categories the owner names once, orders and switches off, items they
 * drag into place, and photos on the dishes.
 */
class MenuCategoryTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    public function test_items_share_one_category_whatever_its_spelling(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);

        collect(['Drinks', ' drinks  ', 'DRINKS'])
            ->each(fn (string $category, int $index) => $this->actingAs($owner, 'sanctum')
                ->postJson('/api/menu-items', [
                    'storeId' => $store->id,
                    'name' => "Soda {$index}",
                    'category' => $category,
                    'price' => 80,
                ])
                ->assertCreated()
                ->assertJsonPath('data.category', 'Drinks')
                ->assertJsonPath('data.position', $index + 1));

        $this->assertSame(1, $store
            ->menuCategories()
            ->count());
    }

    public function test_the_menu_comes_back_in_the_owners_order(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $drinks = $this->menuCategoryFor($store, ['name' => 'Drinks', 'position' => 1]);
        $meals = $this->menuCategoryFor($store, ['name' => 'Meals', 'position' => 0]);
        $this->menuItemFor($store, ['menu_category_id' => $meals->id, 'name' => 'Pilau', 'position' => 1]);
        $this->menuItemFor($store, ['menu_category_id' => $meals->id, 'name' => 'Githeri', 'position' => 0]);
        $this->menuItemFor($store, ['menu_category_id' => $drinks->id, 'name' => 'Tea']);
        $this->menuItemFor($store, ['name' => 'Toothpick']);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/menu-categories?storeId={$store->id}")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Meals')
            ->assertJsonPath('data.0.menuItems.0.name', 'Githeri')
            ->assertJsonPath('data.0.menuItems.1.name', 'Pilau')
            ->assertJsonPath('data.1.name', 'Drinks')
            ->assertJsonPath('uncategorised.0.name', 'Toothpick');
    }

    public function test_nobody_reads_another_owners_menu(): void
    {
        $store = $this->storeFor($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->getJson("/api/menu-categories?storeId={$store->id}")
            ->assertForbidden();
    }

    public function test_an_owner_reorders_categories(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $meals = $this->menuCategoryFor($store, ['name' => 'Meals', 'position' => 0]);
        $drinks = $this->menuCategoryFor($store, ['name' => 'Drinks', 'position' => 1]);

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/menu-categories/reorder', [
                'storeId' => $store->id,
                'ids' => [$drinks->id, $meals->id],
            ])
            ->assertOk();

        $this->assertSame(0, $drinks
            ->refresh()
            ->position);
        $this->assertSame(1, $meals
            ->refresh()
            ->position);
    }

    public function test_dragging_an_item_into_another_category_moves_it(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $meals = $this->menuCategoryFor($store, ['name' => 'Meals']);
        $snacks = $this->menuCategoryFor($store, ['name' => 'Snacks']);
        $samosa = $this->menuItemFor($store, ['menu_category_id' => $meals->id, 'name' => 'Samosa']);
        $mandazi = $this->menuItemFor($store, ['menu_category_id' => $snacks->id, 'name' => 'Mandazi']);

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/menu-items/reorder', [
                'storeId' => $store->id,
                'menuCategoryId' => $snacks->id,
                'ids' => [$samosa->id, $mandazi->id],
            ])
            ->assertOk();

        $this->assertSame($snacks->id, $samosa
            ->refresh()
            ->menu_category_id);
        $this->assertSame(0, $samosa->position);
        $this->assertSame(1, $mandazi
            ->refresh()
            ->position);
    }

    public function test_reordering_leaves_other_stores_items_alone(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $foreign = $this->menuItemFor($this->storeFor($this->owner()), ['position' => 7]);

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/menu-items/reorder', [
                'storeId' => $store->id,
                'menuCategoryId' => null,
                'ids' => [$foreign->id],
            ])
            ->assertOk();

        $this->assertSame(7, $foreign
            ->refresh()
            ->position);
    }

    public function test_nobody_reorders_another_owners_menu(): void
    {
        $store = $this->storeFor($this->owner());
        $category = $this->menuCategoryFor($store);

        $this->actingAs($this->owner(), 'sanctum')
            ->putJson('/api/menu-categories/reorder', [
                'storeId' => $store->id,
                'ids' => [$category->id],
            ])
            ->assertForbidden();
    }

    public function test_a_category_switched_off_hides_its_items_from_customers(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner, ['is_open' => true]);
        $breakfast = $this->menuCategoryFor($store, ['name' => 'Breakfast']);
        $chai = $this->menuItemFor($store, ['menu_category_id' => $breakfast->id, 'name' => 'Chai']);
        $this->menuItemFor($store, ['name' => 'Soda']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/menu-categories/{$breakfast->id}", ['isAvailable' => false])
            ->assertOk()
            ->assertJsonPath('data.isAvailable', false);

        $this
            ->getJson("/api/public/stores/{$store->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.menuItems')
            ->assertJsonPath('data.menuItems.0.name', 'Soda');

        $this
            ->postJson("/api/public/stores/{$store->id}/orders", [
                'customerName' => 'Wanjiru',
                'customerPhone' => '0712345678',
                'houseNumber' => 'B4',
                'paymentMethod' => 'cash',
                'items' => [['menuItemId' => $chai->id, 'quantity' => 1]],
                'terms' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.menuItemId']);
    }

    public function test_a_category_cannot_be_renamed_to_one_the_store_has(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $this->menuCategoryFor($store, ['name' => 'Drinks']);
        $meals = $this->menuCategoryFor($store, ['name' => 'Meals']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/menu-categories/{$meals->id}", ['name' => 'drinks'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/menu-categories/{$meals->id}", ['name' => ' main meals'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Main meals');
    }

    public function test_removing_a_category_keeps_its_items(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $meals = $this->menuCategoryFor($store);
        $pilau = $this->menuItemFor($store, ['menu_category_id' => $meals->id]);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/menu-categories/{$meals->id}")
            ->assertOk();

        $this->assertModelMissing($meals);
        $this->assertNull($pilau
            ->refresh()
            ->menu_category_id);
    }

    public function test_an_item_gets_the_photo_its_owner_uploaded(): void
    {
        Storage::fake('public');
        $owner = $this->owner();
        $store = $this->storeFor($owner);

        $uploadId = $this->actingAs($owner, 'sanctum')
            ->post('/api/filepond/uploads', [
                'filepond-uploads' => UploadedFile::fake()->image('pilau.jpg'),
            ])
            ->assertOk()
            ->getContent();

        $image = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-items', [
                'storeId' => $store->id,
                'name' => 'Pilau',
                'price' => 250,
                'imageUploadId' => (int) $uploadId,
            ])
            ->assertCreated()
            ->json('data.image');

        $item = MenuItem::query()
            ->firstOrFail();

        $this->assertSame("/storage/{$item->image}", $image);
        Storage::disk('public')->assertExists($item->image);
        $this->assertDatabaseCount(TemporaryUpload::class, 0);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/menu-items/{$item->id}", ['removeImage' => true])
            ->assertOk()
            ->assertJsonPath('data.image', null);

        Storage::disk('public')->assertMissing($item->image);
    }

    public function test_a_duplicate_lands_after_the_original_switched_off(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $meals = $this->menuCategoryFor($store);
        $pilau = $this->menuItemFor($store, ['menu_category_id' => $meals->id, 'name' => 'Pilau', 'position' => 0]);
        $stew = $this->menuItemFor($store, ['menu_category_id' => $meals->id, 'name' => 'Stew', 'position' => 1]);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/menu-items/{$pilau->id}/duplicate")
            ->assertCreated()
            ->assertJsonPath('data.name', 'Pilau (copy)')
            ->assertJsonPath('data.category', $meals->name)
            ->assertJsonPath('data.position', 1)
            ->assertJsonPath('data.isAvailable', false);

        $this->assertSame(2, $stew
            ->refresh()
            ->position);
    }

    public function test_customers_see_the_menu_in_the_owners_order(): void
    {
        $store = $this->storeFor($this->owner());
        $drinks = $this->menuCategoryFor($store, ['name' => 'Drinks', 'position' => 0]);
        $meals = $this->menuCategoryFor($store, ['name' => 'Meals', 'position' => 1]);
        $this->menuItemFor($store, ['menu_category_id' => $meals->id, 'name' => 'Pilau']);
        $this->menuItemFor($store, ['menu_category_id' => $drinks->id, 'name' => 'Tea', 'position' => 1]);
        $this->menuItemFor($store, ['menu_category_id' => $drinks->id, 'name' => 'Soda', 'position' => 0]);

        $this
            ->getJson("/api/public/stores/{$store->id}")
            ->assertOk()
            ->assertJsonPath('data.menuItems.0.name', 'Soda')
            ->assertJsonPath('data.menuItems.1.name', 'Tea')
            ->assertJsonPath('data.menuItems.2.name', 'Pilau')
            ->assertJsonPath('data.menuItems.2.category', 'Meals');
    }

    public function test_an_owner_adds_a_subcategory_under_a_main_category(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $mains = $this->menuCategoryFor($store, ['name' => 'Main course']);
        $breakfast = $this->menuCategoryFor($store, ['name' => 'Breakfast']);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-categories', ['storeId' => $store->id, 'parentId' => $mains->id, 'name' => 'rice'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Rice')
            ->assertJsonPath('data.parentId', $mains->id);

        // The same name is fine under another category.
        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-categories', ['storeId' => $store->id, 'parentId' => $breakfast->id, 'name' => 'Rice'])
            ->assertCreated();

        $this->assertSame(2, $store
            ->menuCategories()
            ->where('name', 'Rice')
            ->count());
    }

    public function test_subcategories_go_only_one_level_deep(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $mains = $this->menuCategoryFor($store, ['name' => 'Main course']);
        $rice = $this->menuCategoryFor($store, ['name' => 'Rice', 'parent_id' => $mains->id]);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-categories', ['storeId' => $store->id, 'parentId' => $rice->id, 'name' => 'Pilau'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['parentId']);

        $foreign = $this->menuCategoryFor($this->storeFor($this->owner()));

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-categories', ['storeId' => $store->id, 'parentId' => $foreign->id, 'name' => 'Rice'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['parentId']);
    }

    public function test_the_menu_nests_subcategories_under_their_category(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $mains = $this->menuCategoryFor($store, ['name' => 'Main course']);
        $rice = $this->menuCategoryFor($store, ['name' => 'Rice', 'parent_id' => $mains->id]);
        $this->menuItemFor($store, ['menu_category_id' => $rice->id, 'name' => 'Beef']);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/menu-categories?storeId={$store->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subcategories.0.name', 'Rice')
            ->assertJsonPath('data.0.subcategories.0.menuItems.0.name', 'Beef');
    }

    public function test_an_item_goes_in_a_subcategory_by_its_id(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $mains = $this->menuCategoryFor($store, ['name' => 'Main course']);
        $rice = $this->menuCategoryFor($store, ['name' => 'Rice', 'parent_id' => $mains->id]);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-items', [
                'storeId' => $store->id,
                'menuCategoryId' => $rice->id,
                'name' => 'Beef',
                'price' => 400,
            ])
            ->assertCreated()
            ->assertJsonPath('data.menuCategoryId', $rice->id)
            ->assertJsonPath('data.category', 'Rice');

        $foreign = $this->menuCategoryFor($this->storeFor($this->owner()));

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-items', [
                'storeId' => $store->id,
                'menuCategoryId' => $foreign->id,
                'name' => 'Chicken',
                'price' => 450,
            ])
            ->assertNotFound();
    }

    public function test_customers_see_subcategories_and_the_order_says_what_it_comes_with(): void
    {
        $store = $this->storeFor($this->owner(), ['is_open' => true]);
        $mains = $this->menuCategoryFor($store, ['name' => 'Main course']);
        $rice = $this->menuCategoryFor($store, ['name' => 'Rice', 'parent_id' => $mains->id, 'position' => 0]);
        $spaghetti = $this->menuCategoryFor($store, ['name' => 'Spaghetti', 'parent_id' => $mains->id, 'position' => 1]);
        $this->menuItemFor($store, ['menu_category_id' => $spaghetti->id, 'name' => 'Bolognese']);
        $beef = $this->menuItemFor($store, ['menu_category_id' => $rice->id, 'name' => 'Beef', 'price' => 400]);
        $this->menuItemFor($store, ['menu_category_id' => $mains->id, 'name' => 'Chef special']);

        $this
            ->getJson("/api/public/stores/{$store->id}")
            ->assertOk()
            ->assertJsonPath('data.menuItems.0.name', 'Chef special')
            ->assertJsonPath('data.menuItems.0.subcategory', null)
            ->assertJsonPath('data.menuItems.1.name', 'Beef')
            ->assertJsonPath('data.menuItems.1.category', 'Main course')
            ->assertJsonPath('data.menuItems.1.subcategory', 'Rice')
            ->assertJsonPath('data.menuItems.2.subcategory', 'Spaghetti');

        $this
            ->actingAs($this->owner(), 'sanctum')
            ->postJson("/api/public/stores/{$store->id}/orders", [
                'customerName' => 'Wanjiru',
                'customerPhone' => '0712345678',
                'houseNumber' => 'B4',
                'paymentMethod' => 'cash',
                'items' => [['menuItemId' => $beef->id, 'quantity' => 1]],
                'terms' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.items.0.name', 'Rice · Beef');
    }

    public function test_switching_a_category_off_hides_its_subcategories_items(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $mains = $this->menuCategoryFor($store, ['name' => 'Main course', 'is_available' => false]);
        $rice = $this->menuCategoryFor($store, ['name' => 'Rice', 'parent_id' => $mains->id]);
        $this->menuItemFor($store, ['menu_category_id' => $rice->id, 'name' => 'Beef']);

        $this
            ->getJson("/api/public/stores/{$store->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.menuItems');
    }

    public function test_removing_a_category_keeps_its_subcategories_items(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $mains = $this->menuCategoryFor($store, ['name' => 'Main course']);
        $rice = $this->menuCategoryFor($store, ['name' => 'Rice', 'parent_id' => $mains->id]);
        $beef = $this->menuItemFor($store, ['menu_category_id' => $rice->id]);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/menu-categories/{$mains->id}")
            ->assertOk();

        $this->assertModelMissing($rice);
        $this->assertNull($beef
            ->refresh()
            ->menu_category_id);
    }
}
