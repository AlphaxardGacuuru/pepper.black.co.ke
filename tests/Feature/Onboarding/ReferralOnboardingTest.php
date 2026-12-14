<?php

namespace Tests\Feature\Onboarding;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReferralOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_complete_the_referral_step(): void
    {
        $this->postJson('/api/onboarding/referral')->assertUnauthorized();
    }

    public function test_completing_the_referral_step_keeps_other_settings(): void
    {
        $user = User::factory()->create([
            'settings' => ['permissionsOnboardedAt' => '2026-01-01T00:00:00+00:00', 'announcementNotification' => false],
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/onboarding/referral')->assertOk();

        $settings = (array) $user->fresh()->settings;

        $this->assertNotEmpty($settings['referralOnboardedAt']);
        $this->assertSame('2026-01-01T00:00:00+00:00', $settings['permissionsOnboardedAt']);
        $this->assertFalse($settings['announcementNotification']);
    }

    public function test_onboarding_steps_set_only_their_own_key(): void
    {
        $user = User::factory()->create(['settings' => null]);

        $this->actingAs($user, 'sanctum')->postJson('/api/onboarding/permissions')->assertOk();
        $user->forceFill(['settings' => array_merge((array) $user->fresh()->settings, ['announcementNotification' => false])])->save();
        $this->actingAs($user, 'sanctum')->postJson('/api/onboarding/referral')->assertOk();

        $settings = (array) $user->fresh()->settings;
        $this->assertArrayHasKey('permissionsOnboardedAt', $settings);
        $this->assertArrayHasKey('referralOnboardedAt', $settings);
        $this->assertFalse($settings['announcementNotification']);
    }
}
