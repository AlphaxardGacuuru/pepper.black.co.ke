<?php

namespace Tests\Feature\Staff;

use App\Models\Role;
use App\Models\User;
use App\Models\UserKitchen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Kitchens\CreatesKitchens;
use Tests\TestCase;

/**
 * Owners find people who already have an account and add them as staff,
 * seeing only enough to recognise them.
 */
class StaffUserSearchTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    public function test_an_owner_finds_users_with_their_email_masked(): void
    {
        $owner = $this->owner();
        $this->kitchenFor($owner);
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

    public function test_searching_needs_three_characters_and_a_kitchen(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/staff/users?search=wanj')
            ->assertForbidden();

        $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/staff/users?search=wa')
            ->assertUnprocessable();
    }

    public function test_an_owner_adds_an_existing_user_as_staff(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);
        $wanjiru = User::factory()->create(['name' => 'Wanjiru Kamau']);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'userId' => $wanjiru->id,
                'kitchenId' => $kitchen->id,
                'userRoles' => [],
            ])
            ->assertOk();

        $this->assertDatabaseHas(UserKitchen::class, [
            'user_id' => $wanjiru->id,
            'kitchen_id' => $kitchen->id,
            'type' => 'staff',
        ]);
        $this->assertSame(1, User::query()->where('name', 'Wanjiru Kamau')->count());

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'userId' => $wanjiru->id,
                'kitchenId' => $kitchen->id,
                'userRoles' => [],
            ])
            ->assertUnprocessable();
    }

    public function test_an_owner_cannot_make_staff_a_super_admin(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);
        $wanjiru = User::factory()->create();
        $superAdmin = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
        $cook = Role::create(['name' => 'Cook', 'guard_name' => 'web']);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'userId' => $wanjiru->id,
                'kitchenId' => $kitchen->id,
                'userRoles' => [$superAdmin->uuid],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('userRoles.0');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'userId' => $wanjiru->id,
                'kitchenId' => $kitchen->id,
                'userRoles' => [$cook->uuid],
            ])
            ->assertOk();
    }
}
