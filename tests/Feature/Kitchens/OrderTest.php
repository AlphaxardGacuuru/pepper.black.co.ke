<?php

namespace Tests\Feature\Kitchens;

use App\Events\OrderStatusUpdatedEvent;
use App\Models\Kitchen;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The kitchen's side: the order queue, moving orders along and recording
 * payment.
 */
class OrderTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    private User $owner;

    private Kitchen $kitchen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->owner();
        $this->kitchen = $this->kitchenFor($this->owner);
    }

    private function orderFor(Kitchen $kitchen, array $attributes = []): Order
    {
        return Order::factory()
            ->forKitchen($kitchen)
            ->create($attributes);
    }

    public function test_the_queue_lists_only_the_users_kitchens_orders(): void
    {
        $this->orderFor($this->kitchen, ['customer_name' => 'Mine']);
        $this->orderFor($this->kitchenFor($this->owner()), ['customer_name' => 'Theirs']);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customerName', 'Mine');
    }

    public function test_open_lists_only_orders_still_to_do(): void
    {
        $this->orderFor($this->kitchen, ['status' => Order::PENDING]);
        $this->orderFor($this->kitchen, ['status' => Order::OUT_FOR_DELIVERY]);
        $this->orderFor($this->kitchen, ['status' => Order::DELIVERED]);
        $this->orderFor($this->kitchen, ['status' => Order::CANCELLED]);

        $statuses = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/orders?status=open')
            ->assertOk()
            ->json('data.*.status');

        $this->assertEqualsCanonicalizing(['pending', 'out_for_delivery'], $statuses);
    }

    public function test_the_queue_searches_by_customer_house_or_number(): void
    {
        $this->orderFor($this->kitchen, ['customer_name' => 'Achieng', 'house_number' => 'A1']);
        $this->orderFor($this->kitchen, ['customer_name' => 'Kamau', 'house_number' => 'B7']);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/orders?search=B7')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customerName', 'Kamau');
    }

    public function test_staff_move_an_order_along_and_the_customer_is_emailed(): void
    {
        Notification::fake();

        $order = $this->orderFor($this->kitchen, ['customer_email' => 'kamau@example.com']);

        $this->actingAs($this->staffOn($this->kitchen), 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonPath('data.status', 'preparing')
            ->assertJsonPath('data.nextStatuses', ['out_for_delivery', 'cancelled']);

        Notification::assertSentTo(
            new AnonymousNotifiable,
            OrderStatusNotification::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'kamau@example.com'
        );
    }

    public function test_status_changes_are_broadcast_to_the_kitchen(): void
    {
        Event::fake([OrderStatusUpdatedEvent::class]);

        $order = $this->orderFor($this->kitchen);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'preparing'])
            ->assertOk();

        Event::assertDispatched(OrderStatusUpdatedEvent::class);
    }

    public function test_orders_only_move_forward(): void
    {
        $order = $this->orderFor($this->kitchen, ['status' => Order::PENDING]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'delivered'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $delivered = $this->orderFor($this->kitchen, ['status' => Order::DELIVERED]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$delivered->id}", ['status' => 'cancelled'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_an_order_on_its_way_cannot_be_cancelled(): void
    {
        $order = $this->orderFor($this->kitchen, ['status' => Order::OUT_FOR_DELIVERY]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'cancelled'])
            ->assertUnprocessable();
    }

    public function test_delivering_an_order_marks_it_paid(): void
    {
        $order = $this->orderFor($this->kitchen, ['status' => Order::OUT_FOR_DELIVERY]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'delivered'])
            ->assertOk()
            ->assertJsonPath('data.isPaid', true);
    }

    public function test_the_kitchen_records_and_undoes_payment(): void
    {
        $order = $this->orderFor($this->kitchen, ['payment_method' => 'cash']);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['paid' => true, 'paymentMethod' => 'mpesa'])
            ->assertOk()
            ->assertJsonPath('data.isPaid', true)
            ->assertJsonPath('data.paymentMethod', 'mpesa');

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['paid' => false])
            ->assertOk()
            ->assertJsonPath('data.isPaid', false);
    }

    public function test_another_owner_cannot_see_or_change_an_order(): void
    {
        $order = $this->orderFor($this->kitchen);
        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/orders/{$order->id}")
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'cancelled'])
            ->assertForbidden();
    }
}
