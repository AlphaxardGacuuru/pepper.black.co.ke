<?php

namespace Tests\Feature\Staff;

use App\Models\UserStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Stores\CreatesStores;
use Tests\TestCase;

class StaffIndexTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    public function test_all_stores_lists_staff_on_every_store_the_user_manages(): void
    {
        $owner = $this->owner();
        $first = $this->staffOn($this->storeFor($owner));
        $second = $this->staffOn($this->storeFor($owner));
        $this->staffOn($this->storeFor($this->owner()));

        $staffUserIds = $this->actingAs($owner, 'sanctum')
            ->getJson('/api/staff?storeId=All')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->json('data.*.userId');

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $staffUserIds);
    }

    public function test_picking_a_store_lists_only_its_staff(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $staff = $this->staffOn($store);
        $this->staffOn($this->storeFor($owner));

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/staff?storeId={$store->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.userId', $staff->id);
    }

    public function test_an_owner_adds_staff_to_their_store(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'name' => 'Otieno Cook',
                'email' => 'otieno@example.com',
                'phone' => '0711111111',
                'gender' => 'male',
                'storeId' => $store->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('user_stores', [
            'store_id' => $store->id,
            'type' => 'staff',
        ]);
    }

    public function test_nobody_adds_staff_to_another_owners_store(): void
    {
        $store = $this->storeFor($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/staff', [
                'name' => 'Intruder',
                'email' => 'intruder@example.com',
                'phone' => '0722222222',
                'gender' => 'male',
                'storeId' => $store->id,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('user_stores', 0);
    }

    public function test_another_owners_staff_cannot_be_seen_changed_or_removed(): void
    {
        $this->staffOn($this->storeFor($this->owner()));

        $staff = UserStore::query()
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
