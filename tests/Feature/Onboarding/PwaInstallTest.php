<?php

namespace Tests\Feature\Onboarding;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaInstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_record_an_install(): void
    {
        $this->postJson('/api/onboarding/pwa-installed')
            ->assertUnauthorized();
    }

    public function test_recording_an_install_sets_its_own_timestamp_and_keeps_other_settings(): void
    {
        $user = User::factory()
            ->create([
                'settings' => ['permissionsOnboardedAt' => '2026-01-01T00:00:00+00:00'],
            ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/onboarding/pwa-installed')
            ->assertOk()
            ->assertJsonPath('data.settings.permissionsOnboardedAt', '2026-01-01T00:00:00+00:00');

        $settings = (array) $user->fresh()->settings;

        $this->assertNotEmpty($settings['pwaInstalledAt']);
        $this->assertSame('2026-01-01T00:00:00+00:00', $settings['permissionsOnboardedAt']);
    }

    public function test_recording_an_install_only_affects_the_signed_in_user(): void
    {
        $user = User::factory()
            ->create();
        $other = User::factory()
            ->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/onboarding/pwa-installed')
            ->assertOk();

        $this->assertNull($other->fresh()->settings->pwaInstalledAt ?? null);
    }
}
