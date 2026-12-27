<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Stores\CreatesStores;
use Tests\TestCase;

/**
 * Settings > Notifications: in app, push and email for each category on the
 * user's portal, saved one checkbox at a time.
 */
class NotificationPreferencesTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    public function test_guests_cannot_see_or_change_preferences(): void
    {
        $this->getJson('/settings/notifications/preferences')->assertUnauthorized();
        $this->putJson('/settings/notifications', ['preferences' => []])->assertUnauthorized();
    }

    public function test_customers_see_the_customer_categories_with_email_off(): void
    {
        Sanctum::actingAs(User::factory()->create(['email' => 'wanjiru@example.com']));

        $this->getJson('/settings/notifications/preferences')
            ->assertOk()
            ->assertJsonCount(1, 'categories')
            ->assertJsonPath('categories.0.key', 'order-updates')
            ->assertJsonPath('categories.0.group', 'Your orders')
            ->assertJsonPath('categories.0.channels', ['inApp' => true, 'push' => true, 'email' => false])
            ->assertJsonPath('email', 'wanjiru@example.com');
    }

    public function test_store_staff_see_the_store_categories(): void
    {
        $owner = $this->owner();
        $this->storeFor($owner);

        Sanctum::actingAs($owner);

        $this->getJson('/settings/notifications/preferences')
            ->assertOk()
            ->assertJsonPath('categories.*.key', ['new-order', 'referral-signup']);
    }

    public function test_one_checkbox_saves_without_touching_the_others_or_other_settings(): void
    {
        $user = User::factory()
            ->create(['settings' => ['onboardingStep' => 4]]);

        Sanctum::actingAs($user);

        $this->putJson('/settings/notifications', ['preferences' => ['order-updates' => ['email' => true]]])
            ->assertOk()
            ->assertJsonPath('categories.0.channels', ['inApp' => true, 'push' => true, 'email' => true]);

        $this->putJson('/settings/notifications', ['preferences' => ['order-updates' => ['push' => '0']]])
            ->assertOk()
            ->assertJsonPath('categories.0.channels', ['inApp' => true, 'push' => false, 'email' => true]);

        $this->assertSame(4, $user->fresh()->settings->onboardingStep);
    }

    public function test_only_the_users_own_categories_and_known_channels_are_accepted(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/settings/notifications', ['preferences' => ['new-order' => ['email' => true]]])
            ->assertUnprocessable();

        $this->putJson('/settings/notifications', ['preferences' => ['order-updates' => ['sms' => true]]])
            ->assertUnprocessable();

        $this->putJson('/settings/notifications', ['preferences' => ['order-updates' => ['email' => 'nope']]])
            ->assertUnprocessable();
    }

    public function test_push_for_new_ones_stays_on(): void
    {
        $owner = $this->owner();
        $this->storeFor($owner);

        Sanctum::actingAs($owner);

        $this->putJson('/settings/notifications', ['preferences' => ['new-order' => ['push' => false]]])
            ->assertOk()
            ->assertJsonPath('categories.0.channels.push', true)
            ->assertJsonPath('categories.0.locked', ['push']);
    }
}
