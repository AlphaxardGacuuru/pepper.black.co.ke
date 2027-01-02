<?php

namespace Tests\Feature;

use App\Enums\NotificationCategory;
use App\Models\Order;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\TestCase;

class PushActionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The web push payload a notification would send $notifiable.
     *
     * @return array<string, mixed>
     */
    private function push(object $notification, User $notifiable): array
    {
        return $notification
            ->toWebPush($notifiable, $notification)
            ->toArray();
    }

    private function turnOffUrl(User $user, string $category): string
    {
        return URL::temporarySignedRoute(
            'push-actions.notifications.turn-off',
            now()->addDay(),
            ['user' => $user->id, 'category' => $category],
            absolute: false
        );
    }

    public function test_turn_off_stops_only_that_categorys_pushes(): void
    {
        $user = User::factory()->create();
        $notification = new OrderStatusNotification(Order::factory()
            ->create());

        $push = $this->push($notification, $user);

        $this->assertSame(['turn-off'], array_column($push['actions'], 'action'));
        $this->assertSame('/settings/notifications', $push['data']['actions']['turn-off']['url']);

        $this->postJson($push['data']['actions']['turn-off']['post'])
            ->assertOk()
            ->assertJsonPath('confirmation.title', 'Notifications turned off')
            ->assertJsonPath('confirmation.url', '/settings/notifications');

        $user->refresh();

        $this->assertFalse($user->wantsNotification(NotificationCategory::ORDER_UPDATES, 'push'));
        $this->assertTrue($user->wantsNotification(NotificationCategory::ORDER_UPDATES, 'in_app'));
        $this->assertTrue($user->wantsNotification(NotificationCategory::REFERRAL_SIGNUP, 'push'));
        $this->assertNotContains(WebPushChannel::class, $notification->via($user));
    }

    public function test_new_order_pushes_cant_be_turned_off(): void
    {
        $user = User::factory()->create();

        $push = $this->push(new NewOrderNotification(Order::factory()
            ->create()), $user);

        $this->assertArrayNotHasKey('actions', $push['data']);

        $this->postJson($this->turnOffUrl($user, NotificationCategory::NEW_ORDER->value))
            ->assertForbidden();

        $this->assertTrue($user->fresh()->wantsNotification(NotificationCategory::NEW_ORDER, 'push'));
    }

    public function test_turn_off_needs_a_valid_signature_and_a_known_category(): void
    {
        $user = User::factory()->create();

        $this->postJson("/api/push-actions/{$user->id}/notifications/order-updates/turn-off")
            ->assertForbidden();

        $this->postJson($this->turnOffUrl($user, 'not-a-category'))
            ->assertNotFound();

        $push = $this->push(new OrderStatusNotification(Order::factory()
            ->create()), $user);

        $this->travel(8)
            ->days();

        $this->postJson($push['data']['actions']['turn-off']['post'])
            ->assertForbidden();

        $this->assertTrue($user->fresh()->wantsNotification(NotificationCategory::ORDER_UPDATES, 'push'));
    }
}
