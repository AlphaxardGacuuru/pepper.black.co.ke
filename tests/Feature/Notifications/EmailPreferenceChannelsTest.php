<?php

namespace Tests\Feature\Notifications;

use App\Enums\EmailNotificationCategory;
use App\Models\Order;
use App\Models\User;
use App\Notifications\JobFailedNotification;
use App\Notifications\NewOrderNotification;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use Tests\TestCase;

class EmailPreferenceChannelsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every optional category switched off.
     */
    private function optedOutUser(): User
    {
        return User::factory()
            ->create([
                'settings' => array_fill_keys(EmailNotificationCategory::settingsKeys(), false) + ['onboardingStep' => 3],
            ]);
    }

    private function newOrder(): NewOrderNotification
    {
        return new NewOrderNotification(Order::factory()
            ->create());
    }

    public function test_new_users_get_every_optional_email(): void
    {
        $user = User::factory()
            ->create();

        collect(EmailNotificationCategory::cases())
            ->each(fn (EmailNotificationCategory $category) => $this->assertTrue($user->wantsEmail($category), $category->value));

        $this->assertSame(['mail', 'database', WebPushChannel::class], $this->newOrder()->via($user));
    }

    public function test_opting_out_removes_only_the_mail_channel(): void
    {
        $this->assertSame(['database', WebPushChannel::class], $this->newOrder()->via($this->optedOutUser()));
    }

    public function test_real_send_to_an_opted_out_user_stores_the_in_app_notification_and_sends_no_mail(): void
    {
        Event::fake([MessageSent::class]);

        $user = $this->optedOutUser();
        $user->notify($this->newOrder());

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => NewOrderNotification::class,
        ]);
        Event::assertNotDispatched(MessageSent::class);

        User::factory()
            ->create()
            ->notify($this->newOrder());

        Event::assertDispatched(MessageSent::class);
    }

    public function test_opted_out_user_still_gets_the_in_app_notification(): void
    {
        Notification::fake();

        $user = $this->optedOutUser();
        $user->notify($this->newOrder());

        Notification::assertSentTo($user, NewOrderNotification::class, fn ($notification, array $channels) => ! in_array('mail', $channels, true)
            && in_array('database', $channels, true)
            && in_array(WebPushChannel::class, $channels, true));
    }

    public function test_transactional_notifications_ignore_preferences(): void
    {
        $channels = (new JobFailedNotification('SomeJob', new Exception('boom')))
            ->via($this->optedOutUser());

        $this->assertContains('mail', $channels);
        $this->assertContains(WebPushChannel::class, $channels);
    }

    public function test_optional_email_carries_a_signed_unsubscribe_link(): void
    {
        $user = User::factory()
            ->create();

        $html = (string) $this
            ->newOrder()
            ->toMail($user)
            ->render();

        $this->assertStringContainsString('/unsubscribe/' . $user->id . '/new-order', $html);
        $this->assertStringContainsString('signature=', $html);
    }

    public function test_transactional_email_has_no_unsubscribe_link(): void
    {
        $user = User::factory()
            ->create();

        $html = (string) (new JobFailedNotification('SomeJob', new Exception('boom')))
            ->toMail($user)
            ->render();

        $this->assertStringNotContainsString('/unsubscribe/', $html);
    }

    public function test_web_push_payload_opens_the_order_queue(): void
    {
        $message = $this
            ->newOrder()
            ->toWebPush(User::factory()->create(), null);

        $this->assertInstanceOf(WebPushMessage::class, $message);
        $this->assertSame('/admin/orders', $message->toArray()['data']['url']);
    }
}
