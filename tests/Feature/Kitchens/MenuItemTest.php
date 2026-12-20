<?php

namespace Tests\Feature\Kitchens;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuItemTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    public function test_an_owner_adds_an_item_to_their_menu(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-items', [
                'kitchenId' => $kitchen->id,
                'name' => 'Pilau',
                'category' => '  meals ',
                'price' => 250,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Pilau')
            ->assertJsonPath('data.category', 'Meals')
            ->assertJsonPath('data.price', 250)
            ->assertJsonPath('data.isAvailable', true);
    }

    public function test_an_item_needs_a_name_and_a_price(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-items', ['kitchenId' => $kitchen->id, 'price' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price']);
    }

    public function test_nobody_adds_to_another_owners_menu(): void
    {
        $kitchen = $this->kitchenFor($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/menu-items', [
                'kitchenId' => $kitchen->id,
                'name' => 'Chapati',
                'price' => 20,
            ])
            ->assertForbidden();
    }

    public function test_the_menu_lists_only_the_users_kitchens(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);
        $this->menuItemFor($kitchen, ['name' => 'Mine']);
        $this->menuItemFor($this->kitchenFor($this->owner()), ['name' => 'Theirs']);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/menu-items')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mine');
    }

    public function test_staff_mark_an_item_sold_out(): void
    {
        $kitchen = $this->kitchenFor($this->owner());
        $item = $this->menuItemFor($kitchen);

        $this->actingAs($this->staffOn($kitchen), 'sanctum')
            ->putJson("/api/menu-items/{$item->id}", ['isAvailable' => false])
            ->assertOk()
            ->assertJsonPath('data.isAvailable', false);

        $this->assertFalse($item
            ->refresh()
            ->is_available);
    }

    public function test_another_owner_cannot_change_or_remove_an_item(): void
    {
        $item = $this->menuItemFor($this->kitchenFor($this->owner()));
        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/menu-items/{$item->id}", ['price' => 1])
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->deleteJson("/api/menu-items/{$item->id}")
            ->assertForbidden();
    }

    public function test_removing_an_item_keeps_it_on_past_orders(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);
        $item = $this->menuItemFor($kitchen, ['name' => 'Samosa', 'price' => 30]);

        $order = $this
            ->actingAs($this->owner(), 'sanctum')
            ->postJson("/api/public/kitchens/{$kitchen->id}/orders", [
                'customerName' => 'Wanjiru',
                'customerPhone' => '0712345678',
                'houseNumber' => 'B4',
                'paymentMethod' => 'cash',
                'items' => [['menuItemId' => $item->id, 'quantity' => 2]],
                'terms' => true,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/menu-items/{$item->id}")
            ->assertOk();

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order,
            'menu_item_id' => null,
            'name' => 'Samosa',
            'quantity' => 2,
        ]);
    }
}
