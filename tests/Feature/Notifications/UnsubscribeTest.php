<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class UnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Emails for new orders and referral signups turned on.
     */
    private function emailedUser(): User
    {
        return User::factory()
            ->create([
                'settings' => ['onboardingStep' => 2],
                'notification_preferences' => [
                    'new-order' => ['email' => true],
                    'referral-signup' => ['email' => true],
                ],
            ]);
    }

    public function test_signed_link_turns_only_that_categorys_email_off(): void
    {
        $user = $this->emailedUser();

        $this->get($user->unsubscribeUrlFor(NotificationCategory::NEW_ORDER))
            ->assertOk()
            ->assertSee('new orders emails', false);

        $user->refresh();
        $this->assertFalse($user->wantsNotification(NotificationCategory::NEW_ORDER, 'email'));
        $this->assertTrue($user->wantsNotification(NotificationCategory::NEW_ORDER, 'push'));
        $this->assertTrue($user->wantsNotification(NotificationCategory::REFERRAL_SIGNUP, 'email'));
        $this->assertSame(2, $user->settings->onboardingStep);
    }

    public function test_tampered_signature_is_rejected(): void
    {
        $user = $this->emailedUser();

        $this->get($user->unsubscribeUrlFor(NotificationCategory::NEW_ORDER) . 'x')->assertForbidden();
        $this->get("/unsubscribe/{$user->id}/new-order")->assertForbidden();

        $this->assertTrue($user->fresh()->wantsNotification(NotificationCategory::NEW_ORDER, 'email'));
    }

    public function test_link_cannot_be_reused_for_another_user_or_category(): void
    {
        $user = $this->emailedUser();
        $other = $this->emailedUser();

        $url = $user->unsubscribeUrlFor(NotificationCategory::NEW_ORDER);

        $this->get(str_replace($user->id, $other->id, $url))->assertForbidden();
        $this->get(str_replace('/new-order', '/referral-signup', $url))->assertForbidden();

        $this->assertTrue($other->fresh()->wantsNotification(NotificationCategory::NEW_ORDER, 'email'));
        $this->assertTrue($user->fresh()->wantsNotification(NotificationCategory::REFERRAL_SIGNUP, 'email'));
    }

    public function test_unknown_category_is_not_found_even_when_signed(): void
    {
        $user = User::factory()->create();

        $url = URL::signedRoute('unsubscribe.show', ['user' => $user->id, 'category' => 'invoices']);

        $this->get($url)->assertNotFound();
    }
}
