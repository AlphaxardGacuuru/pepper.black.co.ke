<?php

namespace Tests\Feature\Customers;

use App\Models\Kitchen;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Kitchens\CreatesKitchens;
use Tests\TestCase;

/**
 * Every signed-in user is a customer too: orders they place while signed
 * in show in their customer portal, with their own support tickets.
 */
class CustomerPortalTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    private Kitchen $kitchen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kitchen = $this->kitchenFor($this->owner(), ['name' => 'Tamu Bites', 'delivery_fee' => 30]);
    }

    private function orderBy(?User $customer, array $attributes = []): Order
    {
        return Order::factory()
            ->forKitchen($this->kitchen)
            ->create([
                'user_id' => $customer?->id,
                ...$attributes,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkout(): array
    {
        return [
            'customerName' => 'Wanjiru Kamau',
            'customerPhone' => '0712 345 678',
            'houseNumber' => 'C12',
            'paymentMethod' => 'cash',
            'items' => [
                ['menuItemId' => $this->menuItemFor($this->kitchen, ['price' => 250])->id, 'quantity' => 1],
            ],
            'terms' => true,
        ];
    }

    public function test_an_order_placed_while_signed_in_belongs_to_the_customer(): void
    {
        $customer = $this->owner();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/public/kitchens/tamu-bites/orders', $this->checkout())
            ->assertCreated();

        $this->assertSame($customer->id, Order::query()
            ->sole()
            ->user_id);
    }

    public function test_a_guest_order_belongs_to_no_one(): void
    {
        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->checkout())
            ->assertCreated();

        $this->assertNull(Order::query()
            ->sole()
            ->user_id);
    }

    public function test_the_customer_sees_only_their_own_orders(): void
    {
        $customer = $this->owner();
        $this->orderBy($customer, ['customer_name' => 'Mine']);
        $this->orderBy($this->owner(), ['customer_name' => 'Theirs']);
        $this->orderBy(null, ['customer_name' => 'Guest']);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/customer/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customerName', 'Mine')
            ->assertJsonPath('data.0.kitchenName', 'Tamu Bites');
    }

    public function test_open_lists_only_orders_still_on_their_way(): void
    {
        $customer = $this->owner();
        $this->orderBy($customer, ['status' => Order::PREPARING]);
        $this->orderBy($customer, ['status' => Order::DELIVERED]);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/customer/orders?status=open')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', Order::PREPARING);
    }

    public function test_the_dashboard_counts_the_customers_orders_and_spending(): void
    {
        $customer = $this->owner();
        $this->orderBy($customer, ['status' => Order::PENDING, 'total' => 280]);
        $this->orderBy($customer, ['status' => Order::DELIVERED, 'total' => 500]);
        $this->orderBy($customer, ['status' => Order::CANCELLED, 'total' => 1000]);
        $this->orderBy($this->owner(), ['total' => 9000]);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/customer/dashboard')
            ->assertOk()
            ->assertJsonPath('data.ordersCount', 3)
            ->assertJsonPath('data.openOrdersCount', 1)
            ->assertJsonPath('data.totalSpent', 780)
            ->assertJsonCount(3, 'data.recentOrders');
    }

    public function test_guests_cannot_open_the_customer_portal(): void
    {
        $this->getJson('/api/customer/orders')
            ->assertUnauthorized();
    }

    public function test_the_super_admin_sees_only_their_own_conversation_in_the_customer_portal(): void
    {
        $superAdmin = $this->superAdmin();

        $tickets = collect([$superAdmin, $this->owner()])
            ->map(fn (User $user) => SupportTicket::query()
                ->forceCreate([
                    'user_id' => $user->id,
                    'category' => 'orders',
                    'subject' => 'Order late',
                    'status' => 'open',
                ]));

        $this->actingAs($superAdmin, 'sanctum')
            ->withHeader('X-Portal', 'customer')
            ->getJson('/api/support-tickets/mine')
            ->assertOk()
            ->assertJsonPath('data.id', $tickets->first()->id);
    }
}
