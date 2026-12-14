<?php

namespace Tests\Feature\Notifications;

use App\Enums\EmailNotificationCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class UnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_link_turns_the_category_off_and_keeps_other_settings(): void
    {
        $user = User::factory()->create(['settings' => ['onboardingStep' => 2, 'referralSignupNotification' => true]]);

        $this->get($user->unsubscribeUrlFor(EmailNotificationCategory::NEW_ORDER))
            ->assertOk()
            ->assertSee('new order emails', false);

        $user->refresh();
        $this->assertFalse($user->wantsEmail(EmailNotificationCategory::NEW_ORDER));
        $this->assertTrue($user->wantsEmail(EmailNotificationCategory::REFERRAL_SIGNUP));
        $this->assertSame(2, $user->settings->onboardingStep);
    }

    public function test_tampered_signature_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->get($user->unsubscribeUrlFor(EmailNotificationCategory::NEW_ORDER) . 'x')->assertForbidden();
        $this->get("/unsubscribe/{$user->id}/new-order")->assertForbidden();

        $this->assertTrue($user->fresh()->wantsEmail(EmailNotificationCategory::NEW_ORDER));
    }

    public function test_link_cannot_be_reused_for_another_user_or_category(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $url = $user->unsubscribeUrlFor(EmailNotificationCategory::NEW_ORDER);

        $this->get(str_replace($user->id, $other->id, $url))->assertForbidden();
        $this->get(str_replace('/new-order', '/referral-signup', $url))->assertForbidden();

        $this->assertTrue($other->fresh()->wantsEmail(EmailNotificationCategory::NEW_ORDER));
        $this->assertTrue($user->fresh()->wantsEmail(EmailNotificationCategory::REFERRAL_SIGNUP));
    }

    public function test_unknown_category_is_not_found_even_when_signed(): void
    {
        $user = User::factory()->create();

        $url = URL::signedRoute('unsubscribe.show', ['user' => $user->id, 'category' => 'invoices']);

        $this->get($url)->assertNotFound();
    }
}
