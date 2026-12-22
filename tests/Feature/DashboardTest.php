<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Stores\CreatesStores;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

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

    public function test_an_owner_sees_todays_orders_and_sales_for_their_stores(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);

        Order::factory()
            ->forStore($store)
            ->create(['number' => 1, 'total' => 300, 'status' => Order::PENDING]);

        Order::factory()
            ->forStore($store)
            ->create(['number' => 2, 'total' => 200, 'status' => Order::DELIVERED]);

        Order::factory()
            ->forStore($store)
            ->create(['number' => 3, 'total' => 999, 'status' => Order::CANCELLED]);

        Order::factory()
            ->forStore($this->storeFor($this->owner()))
            ->create(['number' => 1, 'total' => 5000]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.storesCount', 1)
            ->assertJsonPath('data.ordersToday', 3)
            ->assertJsonPath('data.salesToday', 500)
            ->assertJsonPath('data.openOrders.pending', 1)
            ->assertJsonPath('data.openOrders.preparing', 0)
            ->assertJsonCount(7, 'data.salesByDay')
            ->assertJsonPath('data.salesByDay.6.sales', 500);
    }

    public function test_one_store_can_be_picked(): void
    {
        $owner = $this->owner();
        $first = $this->storeFor($owner);
        $second = $this->storeFor($owner);

        Order::factory()
            ->forStore($first)
            ->create(['number' => 1]);

        Order::factory()
            ->forStore($second)
            ->create(['number' => 1]);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/dashboard?storeId={$first->id}")
            ->assertOk()
            ->assertJsonPath('data.ordersToday', 1);
    }

    public function test_a_foreign_store_id_shows_nothing(): void
    {
        $foreign = $this->storeFor($this->owner());

        Order::factory()
            ->forStore($foreign)
            ->create(['number' => 1]);

        $this->actingAs($this->owner(), 'sanctum')
            ->getJson("/api/dashboard?storeId={$foreign->id}")
            ->assertOk()
            ->assertJsonPath('data.ordersToday', 0);
    }

    public function test_the_platform_dashboard_is_for_super_admins_only(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->getJson('/api/super/dashboard')
            ->assertForbidden();

        $this->storeFor($this->owner());

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->getJson('/api/super/dashboard')
            ->assertOk()
            ->assertJsonPath('data.storesCount', 1);
    }
}
