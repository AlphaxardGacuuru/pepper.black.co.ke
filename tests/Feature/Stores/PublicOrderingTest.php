<?php

namespace Tests\Feature\Stores;

use App\Events\OrderCreatedEvent;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\TestCase;

/**
 * Anyone sees a store's menu and follows an order by its id. Signed-in
 * customers order with their name, phone, email and house number.
 */
class PublicOrderingTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    private Store $store;

    private MenuItem $pilau;

    private MenuItem $chapati;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = $this->storeFor($this->owner(), ['name' => 'Tamu Bites', 'delivery_fee' => 30]);
        $this->pilau = $this->menuItemFor($this->store, ['name' => 'Pilau', 'price' => 250]);
        $this->chapati = $this->menuItemFor($this->store, ['name' => 'Chapati', 'price' => 20]);

        // Signed in with Google: a name and email, but no phone yet.
        $this->customer = User::factory()->create([
            'name' => 'Wanjiru Kamau',
            'email' => 'wanjiru@example.com',
            'phone' => null,
        ]);

        $this->actingAs($this->customer, 'sanctum');
    }

    /**
     * @return array<string, mixed>
     */
    private function order(array $overrides = []): array
    {
        return [
            'customerPhone' => '0712 345 678',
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

    public function test_anyone_sees_the_stores_available_menu(): void
    {
        $this->menuItemFor($this->store, ['name' => 'Sold out', 'is_available' => false]);

        $names = $this
            ->getJson('/api/public/stores/tamu-bites')
            ->assertOk()
            ->assertJsonPath('data.name', 'Tamu Bites')
            ->assertJsonPath('data.deliveryFee', 30)
            ->assertJsonPath('data.isOpen', true)
            ->assertJsonMissingPath('data.userId')
            ->json('data.menuItems.*.name');

        $this->assertEqualsCanonicalizing(['Pilau', 'Chapati'], $names);
    }

    public function test_a_store_is_linked_by_its_id_and_old_slug_links_still_work(): void
    {
        $this
            ->getJson("/api/public/stores/{$this->store->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $this->store->id)
            ->assertJsonPath('data.name', 'Tamu Bites');

        $this
            ->getJson('/api/public/stores/tamu-bites')
            ->assertOk()
            ->assertJsonPath('data.id', $this->store->id);
    }

    public function test_anyone_sees_every_store_open_ones_first(): void
    {
        $this->storeFor($this->owner(), ['name' => 'Akinyi Eats', 'is_open' => false]);
        $this->storeFor($this->owner(), ['name' => 'Zawadi Grill', 'is_open' => true]);
        $this->menuItemFor($this->store, ['name' => 'Sold out', 'is_available' => false]);

        $this
            ->getJson('/api/public/stores')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Tamu Bites')
            ->assertJsonPath('data.0.itemsCount', 2)
            ->assertJsonPath('data.1.name', 'Zawadi Grill')
            ->assertJsonPath('data.2.name', 'Akinyi Eats')
            ->assertJsonPath('data.2.isOpen', false)
            ->assertJsonMissingPath('data.0.userId');

        $this
            ->getJson('/api/public/stores?search=zawadi')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_an_unknown_store_is_not_found(): void
    {
        $this->getJson('/api/public/stores/nowhere')
            ->assertNotFound();
    }

    public function test_a_customer_places_an_order(): void
    {
        Notification::fake();

        $response = $this
            ->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertCreated()
            ->assertJsonPath('data.reference', '#0001')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.subtotal', 560)
            ->assertJsonPath('data.deliveryFee', 30)
            ->assertJsonPath('data.total', 590)
            ->assertJsonCount(2, 'data.items');

        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'store_id' => $this->store->id,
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

    public function test_orders_are_numbered_per_store(): void
    {
        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertJsonPath('data.reference', '#0001');

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertJsonPath('data.reference', '#0002');

        $other = $this->storeFor($this->owner(), ['name' => 'Other']);
        $item = $this->menuItemFor($other);

        $this->postJson('/api/public/stores/other/orders', $this->order([
            'items' => [['menuItemId' => $item->id, 'quantity' => 1]],
        ]))
            ->assertJsonPath('data.reference', '#0001');
    }

    public function test_the_price_comes_from_the_menu_not_the_customer(): void
    {
        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order([
            'items' => [['menuItemId' => $this->pilau->id, 'quantity' => 1, 'price' => 1]],
            'total' => 1,
        ]))
            ->assertCreated()
            ->assertJsonPath('data.total', 280);
    }

    public function test_the_store_and_customer_are_told_about_the_order(): void
    {
        Notification::fake();

        // Push for new ones can't be turned off.
        $this->store->user->updateNotificationPreferences(['new-order' => ['push' => false]]);
        $staff = $this->staffOn($this->store);

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertCreated();

        Notification::assertSentTo(
            [$this->store->user, $staff],
            NewOrderNotification::class,
            fn ($notification, array $channels) => in_array(WebPushChannel::class, $channels, true)
        );
        Notification::assertSentTo(
            new AnonymousNotifiable,
            OrderPlacedNotification::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'wanjiru@example.com'
        );
    }

    public function test_the_name_and_email_come_from_the_customers_account(): void
    {
        $id = $this->postJson('/api/public/stores/tamu-bites/orders', $this->order([
            'customerName' => 'Someone Else',
            'customerEmail' => 'someone@example.com',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.customerName', 'Wanjiru Kamau')
            ->json('data.id');

        $this->assertDatabaseHas('orders', [
            'id' => $id,
            'customer_name' => 'Wanjiru Kamau',
            'customer_email' => 'wanjiru@example.com',
        ]);
    }

    public function test_a_phone_given_at_checkout_is_saved_to_an_empty_profile(): void
    {
        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order(['customerPhone' => '0712 345 678']))
            ->assertCreated();

        $this->assertSame('0712 345 678', $this->customer->refresh()->phone);

        // From then on the profile's phone is used, and none is asked for.
        $id = $this->postJson('/api/public/stores/tamu-bites/orders', $this->order(['customerPhone' => null]))
            ->assertCreated()
            ->json('data.id');

        $this->assertDatabaseHas('orders', ['id' => $id, 'customer_phone' => '0712 345 678']);
    }

    public function test_a_phone_given_at_checkout_does_not_replace_the_profiles(): void
    {
        $this->customer
            ->forceFill(['phone' => '0722 000 111'])
            ->save();

        $id = $this->postJson('/api/public/stores/tamu-bites/orders', $this->order(['customerPhone' => '0712 345 678']))
            ->assertCreated()
            ->json('data.id');

        $this->assertDatabaseHas('orders', ['id' => $id, 'customer_phone' => '0712 345 678']);
        $this->assertSame('0722 000 111', $this->customer->refresh()->phone);
    }

    public function test_a_new_order_is_broadcast_to_the_store(): void
    {
        Event::fake([OrderCreatedEvent::class]);

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertCreated();

        Event::assertDispatched(
            OrderCreatedEvent::class,
            fn (OrderCreatedEvent $event) => $event->broadcastOn()[0]->name === "private-store.{$this->store->id}"
        );
    }

    public function test_an_order_needs_a_phone_a_house_and_items(): void
    {
        $this->postJson('/api/public/stores/tamu-bites/orders', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customerPhone', 'houseNumber', 'paymentMethod', 'items'])
            ->assertJsonMissingValidationErrors(['customerName', 'customerEmail']);

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order([
            'customerPhone' => 'call me',
            'paymentMethod' => 'card',
            'items' => [['menuItemId' => $this->pilau->id, 'quantity' => 0]],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customerPhone', 'paymentMethod', 'items.0.quantity']);
    }

    public function test_an_account_that_never_agreed_to_the_terms_must_accept_them_to_order(): void
    {
        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order(['terms' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['terms' => 'Please accept the Terms of Service and Privacy Policy to place your order.']);

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order(['terms' => false]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['terms']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_accepting_the_terms_on_an_order_records_them_on_the_account(): void
    {
        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertCreated();

        $this->assertNotNull($this->customer->fresh()->terms_accepted_at);
    }

    public function test_a_customer_who_agreed_on_sign_up_is_not_asked_again(): void
    {
        $this->customer
            ->forceFill(['terms_accepted_at' => now()->subMonth()])
            ->save();

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order(['terms' => null]))
            ->assertCreated();

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_sold_out_items_cannot_be_ordered(): void
    {
        $this->pilau
            ->forceFill(['is_available' => false])
            ->save();

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.menuItemId']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_another_stores_items_cannot_be_ordered(): void
    {
        $foreign = $this->menuItemFor($this->storeFor($this->owner()));

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order([
            'items' => [['menuItemId' => $foreign->id, 'quantity' => 1]],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.menuItemId']);
    }

    public function test_a_closed_store_takes_no_orders(): void
    {
        $this->store
            ->forceFill(['is_open' => false])
            ->save();

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);
    }

    public function test_a_customer_follows_their_order_by_its_id(): void
    {
        $id = $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->json('data.id');

        Order::query()
            ->whereKey($id)
            ->update(['status' => Order::PREPARING]);

        $this->getJson("/api/public/orders/{$id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'preparing')
            ->assertJsonPath('data.store.name', 'Tamu Bites')
            ->assertJsonMissingPath('data.customerPhone')
            ->assertJsonMissingPath('data.customerEmail');

        $this->getJson('/api/public/orders/' . fake()->uuid())
            ->assertNotFound();
    }

    public function test_tracking_shows_who_moved_the_order_by_first_name(): void
    {
        $cook = User::factory()
            ->create(['name' => 'Otieno Ochieng']);
        $id = $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->json('data.id');

        Order::query()
            ->whereKey($id)
            ->update([
                'status' => Order::PREPARING,
                'picked_at' => now(),
                'picked_by' => $cook->id,
            ]);

        $this->getJson("/api/public/orders/{$id}")
            ->assertOk()
            ->assertJsonPath('data.steps.pending.by', 'Wanjiru Kamau')
            ->assertJsonPath('data.steps.preparing.by', 'Otieno')
            ->assertJsonMissingPath('data.steps.out_for_delivery');
    }

    public function test_every_order_pays_the_platform_service_fee(): void
    {
        Setting::query()->create(['key' => Order::SERVICE_FEE_SETTING, 'value' => '15']);

        $this->getJson('/api/public/stores/tamu-bites')
            ->assertOk()
            ->assertJsonPath('data.serviceFee', ['type' => 'flat', 'value' => 15]);

        $id = $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertCreated()
            ->assertJsonPath('data.subtotal', 560)
            ->assertJsonPath('data.deliveryFee', 30)
            ->assertJsonPath('data.serviceFee', 15)
            ->assertJsonPath('data.total', 605)
            ->json('data.id');

        // A later change doesn't touch orders already placed.
        Setting::query()
            ->where('key', Order::SERVICE_FEE_SETTING)
            ->update(['value' => '20']);

        $this->getJson("/api/public/orders/{$id}")
            ->assertJsonPath('data.serviceFee', 15)
            ->assertJsonPath('data.total', 605);
    }

    public function test_the_service_fee_can_be_a_percentage_of_the_dishes(): void
    {
        Setting::query()->create(['key' => Order::SERVICE_FEE_SETTING, 'value' => '5']);
        Setting::query()->create(['key' => Order::SERVICE_FEE_TYPE_SETTING, 'value' => 'percentage']);

        $this->getJson('/api/public/stores/tamu-bites')
            ->assertJsonPath('data.serviceFee', ['type' => 'percentage', 'value' => 5]);

        // 5% of the 560 in dishes, not of the delivery fee.
        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order())
            ->assertCreated()
            ->assertJsonPath('data.subtotal', 560)
            ->assertJsonPath('data.serviceFee', 28)
            ->assertJsonPath('data.total', 618);
    }

    public function test_a_pickup_order_has_no_delivery_fee_or_house_number(): void
    {
        $this->store
            ->forceFill(['offers_pickup' => true])
            ->save();

        $this->getJson('/api/public/stores/tamu-bites')
            ->assertJsonPath('data.offersDelivery', true)
            ->assertJsonPath('data.offersPickup', true);

        $id = $this->postJson('/api/public/stores/tamu-bites/orders', $this->order([
            'fulfilment' => 'pickup',
            'houseNumber' => '',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.fulfilment', 'pickup')
            ->assertJsonPath('data.houseNumber', null)
            ->assertJsonPath('data.deliveryFee', 0)
            ->assertJsonPath('data.total', 560)
            ->json('data.id');

        $this->assertDatabaseHas('orders', ['id' => $id, 'fulfilment' => 'pickup', 'house_number' => null]);
    }

    public function test_customers_only_choose_what_the_store_offers(): void
    {
        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order(['fulfilment' => 'pickup']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fulfilment' => "Tamu Bites doesn't offer pickup."]);

        $this->store
            ->forceFill(['offers_delivery' => false, 'offers_pickup' => true])
            ->save();

        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order(['fulfilment' => 'delivery']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fulfilment' => "Tamu Bites doesn't offer delivery."]);
    }

    public function test_a_delivery_still_needs_a_house_number(): void
    {
        $this->postJson('/api/public/stores/tamu-bites/orders', $this->order([
            'fulfilment' => 'delivery',
            'houseNumber' => '',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['houseNumber']);
    }

    public function test_links_shared_before_the_move_redirect_under_customer(): void
    {
        $this->get('/stores')
            ->assertRedirect('/customer/dashboard');

        $this->get('/customer/stores')
            ->assertRedirect('/customer/dashboard');

        $this->get('/stores/tamu-bites')
            ->assertRedirect('/customer/stores/tamu-bites');

        $this->get("/orders/{$this->store->id}")
            ->assertRedirect("/customer/orders/{$this->store->id}");
    }
}
