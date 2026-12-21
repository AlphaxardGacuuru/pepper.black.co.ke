<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_update_preferences(): void
    {
        $this->patchJson('/settings/notifications', ['newOrderNotification' => false])->assertUnauthorized();
    }

    public function test_preferences_update_without_wiping_other_settings(): void
    {
        $user = User::factory()->create([
            'settings' => ['onboardingStep' => 4, 'referralSignupNotification' => true],
        ]);

        Sanctum::actingAs($user);

        $this->patchJson('/settings/notifications', [
            'newOrderNotification' => false,
            'referralSignupNotification' => '0',
            'orderUpdateNotification' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.orderUpdateNotification', false)
            ->assertJsonPath('data.newOrderNotification', false)
            ->assertJsonPath('data.referralSignupNotification', false)
            ->assertJsonMissingPath('data.superInvoicesGeneratedNotification');

        $settings = (array) $user->fresh()->settings;

        $this->assertSame(4, $settings['onboardingStep']);
        $this->assertFalse($settings['newOrderNotification']);
        $this->assertFalse($settings['referralSignupNotification']);
    }

    public function test_values_must_be_boolean_and_unknown_keys_are_ignored(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->patchJson('/settings/notifications', ['newOrderNotification' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('newOrderNotification');

        $this->patchJson('/settings/notifications', ['isAdmin' => true, 'newOrderNotification' => true])->assertOk();

        $this->assertObjectNotHasProperty('isAdmin', $user->fresh()->settings);
    }
}
