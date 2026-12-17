<?php

namespace Tests\Feature\Kitchens;

use App\Events\OrderCreatedEvent;
use App\Models\Kitchen;
use App\Models\MenuItem;
use App\Models\Order;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Customers have no account: they see a kitchen's menu, order with their
 * name, phone, email and house number, and follow the order by its id.
 */
class PublicOrderingTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    private Kitchen $kitchen;

    private MenuItem $pilau;

    private MenuItem $chapati;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kitchen = $this->kitchenFor($this->owner(), ['name' => 'Tamu Bites', 'delivery_fee' => 30]);
        $this->pilau = $this->menuItemFor($this->kitchen, ['name' => 'Pilau', 'price' => 250]);
        $this->chapati = $this->menuItemFor($this->kitchen, ['name' => 'Chapati', 'price' => 20]);
    }

    /**
     * @return array<string, mixed>
     */
    private function order(array $overrides = []): array
    {
        return [
            'customerName' => 'Wanjiru Kamau',
            'customerPhone' => '0712 345 678',
            'customerEmail' => 'wanjiru@example.com',
            'houseNumber' => 'C12',
            'notes' => 'No onions please',
            'paymentMethod' => 'mpesa',
            'items' => [
                ['menuItemId' => $this->pilau->id, 'quantity' => 2],
                ['menuItemId' => $this->chapati->id, 'quantity' => 3],
            ],
            'terms' => true,
            ...$overrides,
        ];
    }

    public function test_anyone_sees_the_kitchens_available_menu(): void
    {
        $this->menuItemFor($this->kitchen, ['name' => 'Sold out', 'is_available' => false]);

        $names = $this
            ->getJson('/api/public/kitchens/tamu-bites')
            ->assertOk()
            ->assertJsonPath('data.name', 'Tamu Bites')
            ->assertJsonPath('data.deliveryFee', 30)
            ->assertJsonPath('data.isOpen', true)
            ->assertJsonMissingPath('data.userId')
            ->json('data.menuItems.*.name');

        $this->assertEqualsCanonicalizing(['Pilau', 'Chapati'], $names);
    }

    public function test_a_kitchen_is_linked_by_its_id_and_old_slug_links_still_work(): void
    {
        $this
            ->getJson("/api/public/kitchens/{$this->kitchen->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $this->kitchen->id)
            ->assertJsonPath('data.name', 'Tamu Bites');

        $this
            ->getJson('/api/public/kitchens/tamu-bites')
            ->assertOk()
            ->assertJsonPath('data.id', $this->kitchen->id);
    }

    public function test_anyone_sees_every_kitchen_open_ones_first(): void
    {
        $this->kitchenFor($this->owner(), ['name' => 'Akinyi Eats', 'is_open' => false]);
        $this->kitchenFor($this->owner(), ['name' => 'Zawadi Grill', 'is_open' => true]);
        $this->menuItemFor($this->kitchen, ['name' => 'Sold out', 'is_available' => false]);

        $this
            ->getJson('/api/public/kitchens')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Tamu Bites')
            ->assertJsonPath('data.0.itemsCount', 2)
            ->assertJsonPath('data.1.name', 'Zawadi Grill')
            ->assertJsonPath('data.2.name', 'Akinyi Eats')
            ->assertJsonPath('data.2.isOpen', false)
            ->assertJsonMissingPath('data.0.userId');

        $this
            ->getJson('/api/public/kitchens?search=zawadi')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_an_unknown_kitchen_is_not_found(): void
    {
        $this->getJson('/api/public/kitchens/nowhere')
            ->assertNotFound();
    }

    public function test_a_customer_places_an_order(): void
    {
        Notification::fake();

        $response = $this
            ->postJson('/api/public/kitchens/tamu-bites/orders', $this->order())
            ->assertCreated()
            ->assertJsonPath('data.reference', '#0001')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.subtotal', 560)
            ->assertJsonPath('data.deliveryFee', 30)
            ->assertJsonPath('data.total', 590)
            ->assertJsonCount(2, 'data.items');

        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'kitchen_id' => $this->kitchen->id,
            'number' => 1,
            'customer_name' => 'Wanjiru Kamau',
            'customer_phone' => '0712 345 678',
            'customer_email' => 'wanjiru@example.com',
            'house_number' => 'C12',
            'payment_method' => 'mpesa',
        ]);

        $this->assertNotNull(Order::find($response->json('data.id'))->terms_accepted_at);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $response->json('data.id'),
            'name' => 'Pilau',
            'price' => 250,
            'quantity' => 2,
            'subtotal' => 500,
        ]);
    }

    public function test_orders_are_numbered_per_kitchen(): void
    {
        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order())
            ->assertJsonPath('data.reference', '#0001');

        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order())
            ->assertJsonPath('data.reference', '#0002');

        $other = $this->kitchenFor($this->owner(), ['name' => 'Other']);
        $item = $this->menuItemFor($other);

        $this->postJson('/api/public/kitchens/other/orders', $this->order([
            'items' => [['menuItemId' => $item->id, 'quantity' => 1]],
        ]))
            ->assertJsonPath('data.reference', '#0001');
    }

    public function test_the_price_comes_from_the_menu_not_the_customer(): void
    {
        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order([
            'items' => [['menuItemId' => $this->pilau->id, 'quantity' => 1, 'price' => 1]],
            'total' => 1,
        ]))
            ->assertCreated()
            ->assertJsonPath('data.total', 280);
    }

    public function test_the_kitchen_and_customer_are_told_about_the_order(): void
    {
        Notification::fake();

        $staff = $this->staffOn($this->kitchen);

        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order())
            ->assertCreated();

        Notification::assertSentTo([$this->kitchen->user, $staff], NewOrderNotification::class);
        Notification::assertSentTo(
            new AnonymousNotifiable,
            OrderPlacedNotification::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'wanjiru@example.com'
        );
    }

    public function test_no_receipt_is_emailed_without_an_email(): void
    {
        Notification::fake();

        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order(['customerEmail' => null]))
            ->assertCreated();

        Notification::assertNotSentTo(new AnonymousNotifiable, OrderPlacedNotification::class);
    }

    public function test_a_new_order_is_broadcast_to_the_kitchen(): void
    {
        Event::fake([OrderCreatedEvent::class]);

        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order())
            ->assertCreated();

        Event::assertDispatched(
            OrderCreatedEvent::class,
            fn (OrderCreatedEvent $event) => $event->broadcastOn()[0]->name === "private-kitchen.{$this->kitchen->id}"
        );
    }

    public function test_an_order_needs_contact_details_a_house_and_items(): void
    {
        $this->postJson('/api/public/kitchens/tamu-bites/orders', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customerName', 'customerPhone', 'houseNumber', 'paymentMethod', 'items']);

        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order([
            'customerPhone' => 'call me',
            'customerEmail' => 'not-an-email',
            'paymentMethod' => 'card',
            'items' => [['menuItemId' => $this->pilau->id, 'quantity' => 0]],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customerPhone', 'customerEmail', 'paymentMethod', 'items.0.quantity']);
    }

    public function test_an_order_needs_the_terms_accepted(): void
    {
        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order(['terms' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['terms' => 'Please accept the Terms of Service and Privacy Policy to place your order.']);

        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order(['terms' => false]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['terms']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_sold_out_items_cannot_be_ordered(): void
    {
        $this->pilau
            ->forceFill(['is_available' => false])
            ->save();

        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.menuItemId']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_another_kitchens_items_cannot_be_ordered(): void
    {
        $foreign = $this->menuItemFor($this->kitchenFor($this->owner()));

        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order([
            'items' => [['menuItemId' => $foreign->id, 'quantity' => 1]],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.menuItemId']);
    }

    public function test_a_closed_kitchen_takes_no_orders(): void
    {
        $this->kitchen
            ->forceFill(['is_open' => false])
            ->save();

        $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);
    }

    public function test_a_customer_follows_their_order_by_its_id(): void
    {
        $id = $this->postJson('/api/public/kitchens/tamu-bites/orders', $this->order())
            ->json('data.id');

        Order::query()
            ->whereKey($id)
            ->update(['status' => Order::PREPARING]);

        $this->getJson("/api/public/orders/{$id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'preparing')
            ->assertJsonPath('data.kitchen.name', 'Tamu Bites')
            ->assertJsonMissingPath('data.customerPhone')
            ->assertJsonMissingPath('data.customerEmail');

        $this->getJson('/api/public/orders/' . fake()->uuid())
            ->assertNotFound();
    }
}
