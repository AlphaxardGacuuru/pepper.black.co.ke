<?php

namespace Tests\Feature\Staff;

use App\Models\UserKitchen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Kitchens\CreatesKitchens;
use Tests\TestCase;

class StaffIndexTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    public function test_all_kitchens_lists_staff_on_every_kitchen_the_user_manages(): void
    {
        $owner = $this->owner();
        $first = $this->staffOn($this->kitchenFor($owner));
        $second = $this->staffOn($this->kitchenFor($owner));
        $this->staffOn($this->kitchenFor($this->owner()));

        $staffUserIds = $this->actingAs($owner, 'sanctum')
            ->getJson('/api/staff?kitchenId=All')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->json('data.*.userId');

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $staffUserIds);
    }

    public function test_picking_a_kitchen_lists_only_its_staff(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);
        $staff = $this->staffOn($kitchen);
        $this->staffOn($this->kitchenFor($owner));

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/staff?kitchenId={$kitchen->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.userId', $staff->id);
    }

    public function test_an_owner_adds_staff_to_their_kitchen(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'name' => 'Otieno Cook',
                'email' => 'otieno@example.com',
                'phone' => '0711111111',
                'gender' => 'male',
                'kitchenId' => $kitchen->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('user_kitchens', [
            'kitchen_id' => $kitchen->id,
            'type' => 'staff',
        ]);
    }

    public function test_nobody_adds_staff_to_another_owners_kitchen(): void
    {
        $kitchen = $this->kitchenFor($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/staff', [
                'name' => 'Intruder',
                'email' => 'intruder@example.com',
                'phone' => '0722222222',
                'gender' => 'male',
                'kitchenId' => $kitchen->id,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('user_kitchens', 0);
    }

    public function test_another_owners_staff_cannot_be_seen_changed_or_removed(): void
    {
        $this->staffOn($this->kitchenFor($this->owner()));

        $staff = UserKitchen::query()
            ->firstOrFail();

        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/staff/{$staff->id}")
            ->assertNotFound();

        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/staff/{$staff->id}", ['name' => 'Renamed'])
            ->assertNotFound();

        $this->actingAs($stranger, 'sanctum')
            ->deleteJson("/api/staff/{$staff->id}")
            ->assertNotFound();

        $this->assertModelExists($staff);
    }
}
