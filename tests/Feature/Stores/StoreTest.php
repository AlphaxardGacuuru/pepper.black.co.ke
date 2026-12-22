<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\UserStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => "Mama Oliech's Store",
            'location' => 'Block C, Kileleshwa Gardens',
            'phone' => '0712345678',
            'description' => 'Home-cooked lunches.',
            'deliveryFee' => 30,
            ...$overrides,
        ];
    }

    public function test_guests_cannot_list_stores(): void
    {
        $this->getJson('/api/stores')
            ->assertUnauthorized();
    }

    public function test_an_owner_creates_a_store_with_a_public_link(): void
    {
        $owner = $this->owner();

        $response = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/stores', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.name', "Mama Oliech's Store")
            ->assertJsonPath('data.slug', 'mama-oliechs-store')
            ->assertJsonPath('data.deliveryFee', 30)
            ->assertJsonPath('data.isOpen', true);

        $response->assertJsonPath('data.url', url('/customer/stores/' . $response->json('data.id')));

        $this->assertDatabaseHas('stores', [
            'user_id' => $owner->id,
            'slug' => 'mama-oliechs-store',
        ]);
    }

    public function test_stores_with_the_same_name_get_different_links(): void
    {
        $this->storeFor($this->owner(), ['name' => 'Tamu Bites']);
        $this->storeFor($this->owner(), ['name' => 'Tamu Bites']);

        $this->assertEqualsCanonicalizing(
            ['tamu-bites', 'tamu-bites-2'],
            Store::query()
                ->pluck('slug')
                ->all()
        );
    }

    public function test_a_new_store_needs_a_name_location_and_phone(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/stores', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'location', 'phone']);
    }

    public function test_an_owner_lists_only_their_own_and_assigned_stores(): void
    {
        $owner = $this->owner();
        $this->storeFor($owner, ['name' => 'Own']);

        $other = $this->owner();
        $assigned = $this->storeFor($other, ['name' => 'Assigned']);
        $this->storeFor($other, ['name' => 'Foreign']);

        UserStore::query()
            ->forceCreate([
                'user_id' => $owner->id,
                'store_id' => $assigned->id,
            ]);

        $names = $this->actingAs($owner, 'sanctum')
            ->getJson('/api/stores')
            ->assertOk()
            ->json('data.*.name');

        $this->assertEqualsCanonicalizing(['Own', 'Assigned'], $names);
    }

    public function test_client_supplied_store_ids_cannot_widen_the_list(): void
    {
        $owner = $this->owner();
        $this->storeFor($owner, ['name' => 'Own']);
        $foreign = $this->storeFor($this->owner(), ['name' => 'Foreign']);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/stores?storeId=' . $foreign->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/stores?idAndName=1&storeId=All')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Own');
    }

    public function test_staff_can_update_but_not_delete_the_store(): void
    {
        $store = $this->storeFor($this->owner());
        $staff = $this->staffOn($store);

        $this->actingAs($staff, 'sanctum')
            ->putJson("/api/stores/{$store->id}", ['isOpen' => false])
            ->assertOk()
            ->assertJsonPath('data.isOpen', false);

        $this->actingAs($staff, 'sanctum')
            ->deleteJson("/api/stores/{$store->id}")
            ->assertForbidden();
    }

    public function test_a_store_offers_delivery_pickup_or_both_but_never_neither(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/stores/{$store->id}", ['offersPickup' => true])
            ->assertOk()
            ->assertJsonPath('data.offersDelivery', true)
            ->assertJsonPath('data.offersPickup', true);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/stores/{$store->id}", ['offersDelivery' => false])
            ->assertOk()
            ->assertJsonPath('data.offersDelivery', false)
            ->assertJsonPath('data.offersPickup', true);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/stores/{$store->id}", ['offersPickup' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['offersDelivery' => 'Offer delivery, pickup or both.']);
    }

    public function test_renaming_a_store_changes_its_link(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner, ['name' => 'Old Name']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/stores/{$store->id}", ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.slug', 'new-name');
    }

    public function test_another_owners_store_is_off_limits(): void
    {
        $store = $this->storeFor($this->owner());
        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/stores/{$store->id}")
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/stores/{$store->id}", ['name' => 'Mine now'])
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->deleteJson("/api/stores/{$store->id}")
            ->assertForbidden();
    }

    public function test_the_owner_deletes_their_store(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/stores/{$store->id}")
            ->assertOk();

        $this->assertModelMissing($store);
    }

    public function test_the_super_admin_sees_every_store_outside_the_admin_portal(): void
    {
        $this->storeFor($this->owner());
        $this->storeFor($this->owner());

        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/stores', ['X-Portal' => 'super'])
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/stores', ['X-Portal' => 'admin'])
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
