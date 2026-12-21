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
use NotificationChannels\WebPush\WebPushChannel;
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

    public function test_a_signed_in_customer_gets_order_updates_in_the_app_and_by_push(): void
    {
        Notification::fake();

        $customer = User::factory()
            ->create();
        $order = $this->orderFor($this->kitchen, [
            'user_id' => $customer->id,
            'customer_email' => $customer->email,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'preparing'])
            ->assertOk();

        Notification::assertSentTo(
            $customer,
            OrderStatusNotification::class,
            fn ($notification, array $channels) => $channels === ['database', WebPushChannel::class]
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

    public function test_each_step_records_who_handled_it_and_when(): void
    {
        $order = $this->orderFor($this->kitchen);
        $picker = $this->staffOn($this->kitchen);
        $rider = $this->staffOn($this->kitchen);

        $this->actingAs($picker, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonPath('data.handledBy', $picker->name);

        $this->travel(12)->minutes();

        $this->actingAs($picker, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'out_for_delivery'])
            ->assertOk();

        $this->travel(8)->minutes();

        $this->actingAs($rider, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'delivered'])
            ->assertOk()
            ->assertJsonPath('data.handledBy', $rider->name)
            ->assertJsonPath('data.prepMinutes', 12)
            ->assertJsonPath('data.deliveryMinutes', 8)
            ->assertJsonPath('data.steps.*.step', ['placed', 'picked', 'prepared', 'delivered', 'paid'])
            ->assertJsonPath('data.steps.1.by', $picker->name)
            ->assertJsonPath('data.steps.3.by', $rider->name)
            ->assertJsonPath('data.steps.4.by', $rider->name);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'picked_by' => $picker->id,
            'prepared_by' => $picker->id,
            'delivered_by' => $rider->id,
            'paid_by' => $rider->id,
        ]);
    }

    public function test_the_queue_shows_who_is_handling_each_order(): void
    {
        $order = $this->orderFor($this->kitchen);
        $this->orderFor($this->kitchen);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'preparing'])
            ->assertOk();

        $handlers = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/orders?status=open')
            ->assertOk()
            ->json('data.*.handledBy');

        $this->assertEqualsCanonicalizing([$this->owner->name, null], $handlers);
    }

    public function test_marking_paid_records_who_and_undoing_clears_it(): void
    {
        $order = $this->orderFor($this->kitchen);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['paid' => true])
            ->assertOk()
            ->assertJsonPath('data.steps.1.step', 'paid')
            ->assertJsonPath('data.steps.1.by', $this->owner->name);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['paid' => false])
            ->assertOk()
            ->assertJsonCount(1, 'data.steps');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'paid_by' => null]);
    }

    public function test_deleting_a_staff_account_keeps_the_order(): void
    {
        $order = $this->orderFor($this->kitchen);
        $staff = $this->staffOn($this->kitchen);

        $this->actingAs($staff, 'sanctum')
            ->putJson("/api/orders/{$order->id}", ['status' => 'preparing'])
            ->assertOk();

        $staff->delete();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'picked_by' => null]);
        $this->assertNotNull($order->fresh()->picked_at);
    }

    public function test_delivered_on_lists_orders_delivered_that_day(): void
    {
        $today = $this->orderFor($this->kitchen, ['status' => Order::OUT_FOR_DELIVERY]);
        $earlier = $this->orderFor($this->kitchen, ['status' => Order::OUT_FOR_DELIVERY]);
        $this->orderFor($this->kitchen, ['status' => Order::PREPARING]);

        $this->travel(-1)->days();
        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$earlier->id}", ['status' => 'delivered'])
            ->assertOk();
        $this->travelBack();

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/orders/{$today->id}", ['status' => 'delivered'])
            ->assertOk();

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/orders?deliveredOn=' . now()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $today->id);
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
