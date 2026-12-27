<?php

namespace Tests\Feature\Staff;

use App\Models\Role;
use App\Models\User;
use App\Models\UserStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Stores\CreatesStores;
use Tests\TestCase;

/**
 * Owners find people who already have an account and add them as staff,
 * seeing only enough to recognise them.
 */
class StaffUserSearchTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    public function test_an_owner_finds_users_with_their_email_masked(): void
    {
        $owner = $this->owner();
        $this->storeFor($owner);
        User::factory()->create(['name' => 'Wanjiru Kamau', 'email' => 'wanjiru@gmail.com']);
        User::factory()->create(['name' => 'Otieno Odhiambo']);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/staff/users?search=wanj')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Wanjiru Kamau')
            ->assertJsonPath('data.0.email', 'wa•••@gmail.com')
            ->assertJsonMissingPath('data.0.phone');
    }

    public function test_searching_needs_three_characters_and_a_store(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/staff/users?search=wanj')
            ->assertForbidden();

        $this->storeFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/staff/users?search=wa')
            ->assertUnprocessable();
    }

    public function test_an_owner_adds_an_existing_user_as_staff(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $wanjiru = User::factory()->create(['name' => 'Wanjiru Kamau']);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'userId' => $wanjiru->id,
                'storeId' => $store->id,
                'userRoles' => [],
            ])
            ->assertOk();

        $this->assertDatabaseHas(UserStore::class, [
            'user_id' => $wanjiru->id,
            'store_id' => $store->id,
            'type' => 'staff',
        ]);
        $this->assertSame(1, User::query()->where('name', 'Wanjiru Kamau')->count());

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'userId' => $wanjiru->id,
                'storeId' => $store->id,
                'userRoles' => [],
            ])
            ->assertUnprocessable();
    }

    public function test_adding_an_existing_user_fills_in_only_what_their_account_lacks(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $signedUp = User::factory()->create(['name' => 'Wanjiru Kamau', 'phone' => null, 'gender' => null]);
        $complete = User::factory()->create(['phone' => '0711111111', 'gender' => 'female']);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/staff/users?search=wanj')
            ->assertOk()
            ->assertJsonPath('data.0.hasPhone', false)
            ->assertJsonPath('data.0.hasGender', false);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'userId' => $signedUp->id,
                'phone' => '0722222222',
                'gender' => 'female',
                'storeId' => $store->id,
                'userRoles' => [],
            ])
            ->assertOk();

        // Typed in by email: their own phone and gender stay.
        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'name' => 'Someone Else',
                'email' => $complete->email,
                'phone' => '0733333333',
                'gender' => 'male',
                'storeId' => $store->id,
                'userRoles' => [],
            ])
            ->assertOk();

        $this->assertSame(['0722222222', 'female'], [$signedUp->fresh()->phone, $signedUp->fresh()->gender]);
        $this->assertSame(['0711111111', 'female'], [$complete->fresh()->phone, $complete->fresh()->gender]);
    }

    public function test_an_owner_cannot_make_staff_a_super_admin(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $wanjiru = User::factory()->create();
        $superAdmin = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
        $cook = Role::create(['name' => 'Cook', 'guard_name' => 'web']);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'userId' => $wanjiru->id,
                'storeId' => $store->id,
                'userRoles' => [$superAdmin->uuid],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('userRoles.0');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'userId' => $wanjiru->id,
                'storeId' => $store->id,
                'userRoles' => [$cook->uuid],
            ])
            ->assertOk();
    }
}
