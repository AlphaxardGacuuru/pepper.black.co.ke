<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Platform-only endpoints are for the Super Admin (role or the configured
 * admin email); kitchen owners and their staff get a 403.
 */
class SuperAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function superAdmin(): User
    {
        return tap(User::factory()->create())->assignRole('Super Admin');
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function platformRoutes(): array
    {
        return [
            'list users' => ['getJson', '/api/users'],
            'change settings' => ['postJson', '/api/settings'],
            'create role' => ['postJson', '/api/roles'],
            'list referrals' => ['getJson', '/api/referrals'],
            'platform dashboard' => ['getJson', '/api/super/dashboard'],
        ];
    }

    #[DataProvider('platformRoutes')]
    public function test_kitchen_owners_cannot_use_platform_routes(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->{$method}($uri)
            ->assertForbidden();
    }

    #[DataProvider('platformRoutes')]
    public function test_guests_cannot_use_platform_routes(string $method, string $uri): void
    {
        $this->{$method}($uri)->assertUnauthorized();
    }

    public function test_the_super_admin_role_can_use_platform_routes(): void
    {
        $this->actingAs($this->superAdmin(), 'sanctum')
            ->getJson('/api/users')
            ->assertOk();
    }

    public function test_the_configured_admin_email_counts_as_super_admin(): void
    {
        $owner = User::factory()->create(['email' => config('admin.email')]);

        $this->assertTrue($owner->isSuperAdmin());
        $this->actingAs($owner, 'sanctum')->getJson('/api/users')->assertOk();
    }

    public function test_kitchen_owners_still_read_roles(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/roles')
            ->assertOk();
    }

    public function test_users_update_their_own_account_only(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/users/{$user->id}", ['phone' => '0712345678'])
            ->assertOk();
        $this->assertSame('0712345678', $user->fresh()->phone);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/users/{$other->id}", ['name' => 'Hacked'])
            ->assertForbidden();
        $this->assertNotSame('Hacked', $other->fresh()->name);
    }

    public function test_users_cannot_give_themselves_roles(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/users/{$user->id}", ['userRoles' => ['Super Admin']])
            ->assertOk();

        $this->assertFalse($user->fresh()->hasRole('Super Admin'));
    }

    public function test_the_super_admin_can_assign_roles(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->putJson("/api/users/{$user->id}", ['userRoles' => ['Kitchen Manager']])
            ->assertOk();

        $this->assertTrue($user->fresh()->hasRole('Kitchen Manager'));
    }

    public function test_the_super_admin_can_remove_every_role(): void
    {
        $user = tap(User::factory()->create())->assignRole('Kitchen Manager');

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->putJson("/api/users/{$user->id}", ['userRoles' => []])
            ->assertOk();

        $this->assertCount(0, $user->fresh()->roles);
    }

    public function test_unknown_roles_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->putJson("/api/users/{$user->id}", ['userRoles' => ['Galaxy Brain']])
            ->assertUnprocessable();
    }

    public function test_users_can_resave_their_own_unchanged_phone(): void
    {
        $user = User::factory()->create(['phone' => '0712345678']);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/users/{$user->id}", ['phone' => '0712345678', 'name' => 'New Name'])
            ->assertOk();

        $this->assertSame('New Name', $user->fresh()->name);
    }

    public function test_settings_updates_merge_instead_of_replacing(): void
    {
        $user = User::factory()->create(['settings' => ['permissionsOnboardedAt' => '2026-01-01']]);

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/users/{$user->id}", ['settings' => ['newOrderNotification' => false]])
            ->assertOk();

        $settings = (array) $user->fresh()->settings;
        $this->assertSame('2026-01-01', $settings['permissionsOnboardedAt']);
        $this->assertFalse($settings['newOrderNotification']);
    }
}
