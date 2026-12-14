<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Kitchens\CreatesKitchens;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    public function test_the_dashboard_page_is_served_by_the_spa(): void
    {
        $this->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_guests_cannot_read_dashboard_data(): void
    {
        $this->getJson('/api/dashboard')
            ->assertUnauthorized();
    }

    public function test_an_owner_sees_todays_orders_and_sales_for_their_kitchens(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);

        Order::factory()
            ->forKitchen($kitchen)
            ->create(['number' => 1, 'total' => 300, 'status' => Order::PENDING]);

        Order::factory()
            ->forKitchen($kitchen)
            ->create(['number' => 2, 'total' => 200, 'status' => Order::DELIVERED]);

        Order::factory()
            ->forKitchen($kitchen)
            ->create(['number' => 3, 'total' => 999, 'status' => Order::CANCELLED]);

        Order::factory()
            ->forKitchen($this->kitchenFor($this->owner()))
            ->create(['number' => 1, 'total' => 5000]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kitchensCount', 1)
            ->assertJsonPath('data.ordersToday', 3)
            ->assertJsonPath('data.salesToday', 500)
            ->assertJsonPath('data.openOrders.pending', 1)
            ->assertJsonPath('data.openOrders.preparing', 0)
            ->assertJsonCount(7, 'data.salesByDay')
            ->assertJsonPath('data.salesByDay.6.sales', 500);
    }

    public function test_one_kitchen_can_be_picked(): void
    {
        $owner = $this->owner();
        $first = $this->kitchenFor($owner);
        $second = $this->kitchenFor($owner);

        Order::factory()
            ->forKitchen($first)
            ->create(['number' => 1]);

        Order::factory()
            ->forKitchen($second)
            ->create(['number' => 1]);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/dashboard?kitchenId={$first->id}")
            ->assertOk()
            ->assertJsonPath('data.ordersToday', 1);
    }

    public function test_a_foreign_kitchen_id_shows_nothing(): void
    {
        $foreign = $this->kitchenFor($this->owner());

        Order::factory()
            ->forKitchen($foreign)
            ->create(['number' => 1]);

        $this->actingAs($this->owner(), 'sanctum')
            ->getJson("/api/dashboard?kitchenId={$foreign->id}")
            ->assertOk()
            ->assertJsonPath('data.ordersToday', 0);
    }

    public function test_the_platform_dashboard_is_for_super_admins_only(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->getJson('/api/super/dashboard')
            ->assertForbidden();

        $this->kitchenFor($this->owner());

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->getJson('/api/super/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kitchensCount', 1);
    }
}
