<?php

namespace Tests\Feature\Super;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Kitchens\CreatesKitchens;
use Tests\TestCase;

class SuperStatsTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    private const PORTAL = ['X-Portal' => 'super'];

    public function test_the_users_list_carries_platform_wide_account_stats(): void
    {
        $superAdmin = $this->superAdmin();

        User::factory()
            ->create(['email_verified_at' => null]);

        User::factory()
            ->create(['created_at' => now()->subMonths(2)]);

        $this->kitchenFor($this->owner());

        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/users?name=nobody-matches-this', self::PORTAL)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('stats.total', User::query()
                ->count())
            ->assertJsonPath('stats.verified', User::query()
                ->whereNotNull('email_verified_at')
                ->count())
            ->assertJsonPath('stats.kitchenOwners', 1)
            ->assertJsonPath('stats.newThisMonth', User::query()
                ->where('created_at', '>=', now()->startOfMonth())
                ->count());
    }

    public function test_kitchen_owners_cannot_read_the_users_list(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->getJson('/api/users', self::PORTAL)
            ->assertForbidden();
    }
}
