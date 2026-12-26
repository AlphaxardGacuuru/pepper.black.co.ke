<?php

namespace Tests\Feature\Super;

use App\Enums\NotificationCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Stores\CreatesStores;
use Tests\TestCase;

class SuperUsersTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    private const PORTAL = ['X-Portal' => 'super'];

    public function test_the_users_list_reports_install_state_and_notification_channels(): void
    {
        $installed = User::factory()
            ->create([
                'name' => 'Ivy Installed',
                'settings' => ['pwaInstalledAt' => '2026-01-01T00:00:00+00:00'],
                'notification_preferences' => [NotificationCategory::NEW_ORDER->value => ['email' => true]],
            ]);
        $installed->updatePushSubscription('https://push.example.com/a', 'key', 'token');

        $notInstalled = User::factory()
            ->create(['name' => 'Nia Notyet']);

        $users = $this->actingAs($this->superAdmin(), 'sanctum')
            ->getJson('/api/users', self::PORTAL)
            ->assertOk()
            ->collect('data')
            ->keyBy('id');

        $this->assertSame('2026-01-01T00:00:00+00:00', $users[$installed->id]['settings']['pwaInstalledAt']);
        $this->assertSame(1, $users[$installed->id]['pushSubscriptionsCount']);
        $this->assertSame([NotificationCategory::NEW_ORDER->label()], $users[$installed->id]['emailNotifications']);

        $this->assertNull($users[$notInstalled->id]['settings']['pwaInstalledAt'] ?? null);
        $this->assertSame(0, $users[$notInstalled->id]['pushSubscriptionsCount']);
        $this->assertSame([], $users[$notInstalled->id]['emailNotifications']);
    }

    public function test_a_recorded_install_shows_in_the_users_list(): void
    {
        $user = User::factory()
            ->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/onboarding/pwa-installed')
            ->assertOk();

        $users = $this->actingAs($this->superAdmin(), 'sanctum')
            ->getJson('/api/users', self::PORTAL)
            ->assertOk()
            ->collect('data')
            ->keyBy('id');

        $this->assertNotEmpty($users[$user->id]['settings']['pwaInstalledAt']);
    }
}
