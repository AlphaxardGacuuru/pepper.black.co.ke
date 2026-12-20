<?php

namespace Tests\Feature\Kitchens;

use App\Models\Kitchen;
use App\Models\UserKitchen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KitchenTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => "Mama Oliech's Kitchen",
            'location' => 'Block C, Kileleshwa Gardens',
            'phone' => '0712345678',
            'description' => 'Home-cooked lunches.',
            'deliveryFee' => 30,
            ...$overrides,
        ];
    }

    public function test_guests_cannot_list_kitchens(): void
    {
        $this->getJson('/api/kitchens')
            ->assertUnauthorized();
    }

    public function test_an_owner_creates_a_kitchen_with_a_public_link(): void
    {
        $owner = $this->owner();

        $response = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/kitchens', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.name', "Mama Oliech's Kitchen")
            ->assertJsonPath('data.slug', 'mama-oliechs-kitchen')
            ->assertJsonPath('data.deliveryFee', 30)
            ->assertJsonPath('data.isOpen', true);

        $response->assertJsonPath('data.url', url('/customer/kitchens/' . $response->json('data.id')));

        $this->assertDatabaseHas('kitchens', [
            'user_id' => $owner->id,
            'slug' => 'mama-oliechs-kitchen',
        ]);
    }

    public function test_kitchens_with_the_same_name_get_different_links(): void
    {
        $this->kitchenFor($this->owner(), ['name' => 'Tamu Bites']);
        $this->kitchenFor($this->owner(), ['name' => 'Tamu Bites']);

        $this->assertEqualsCanonicalizing(
            ['tamu-bites', 'tamu-bites-2'],
            Kitchen::query()
                ->pluck('slug')
                ->all()
        );
    }

    public function test_a_new_kitchen_needs_a_name_location_and_phone(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/kitchens', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'location', 'phone']);
    }

    public function test_an_owner_lists_only_their_own_and_assigned_kitchens(): void
    {
        $owner = $this->owner();
        $this->kitchenFor($owner, ['name' => 'Own']);

        $other = $this->owner();
        $assigned = $this->kitchenFor($other, ['name' => 'Assigned']);
        $this->kitchenFor($other, ['name' => 'Foreign']);

        UserKitchen::query()
            ->forceCreate([
                'user_id' => $owner->id,
                'kitchen_id' => $assigned->id,
            ]);

        $names = $this->actingAs($owner, 'sanctum')
            ->getJson('/api/kitchens')
            ->assertOk()
            ->json('data.*.name');

        $this->assertEqualsCanonicalizing(['Own', 'Assigned'], $names);
    }

    public function test_client_supplied_kitchen_ids_cannot_widen_the_list(): void
    {
        $owner = $this->owner();
        $this->kitchenFor($owner, ['name' => 'Own']);
        $foreign = $this->kitchenFor($this->owner(), ['name' => 'Foreign']);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/kitchens?kitchenId=' . $foreign->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/kitchens?idAndName=1&kitchenId=All')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Own');
    }

    public function test_staff_can_update_but_not_delete_the_kitchen(): void
    {
        $kitchen = $this->kitchenFor($this->owner());
        $staff = $this->staffOn($kitchen);

        $this->actingAs($staff, 'sanctum')
            ->putJson("/api/kitchens/{$kitchen->id}", ['isOpen' => false])
            ->assertOk()
            ->assertJsonPath('data.isOpen', false);

        $this->actingAs($staff, 'sanctum')
            ->deleteJson("/api/kitchens/{$kitchen->id}")
            ->assertForbidden();
    }

    public function test_a_kitchen_offers_delivery_pickup_or_both_but_never_neither(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/kitchens/{$kitchen->id}", ['offersPickup' => true])
            ->assertOk()
            ->assertJsonPath('data.offersDelivery', true)
            ->assertJsonPath('data.offersPickup', true);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/kitchens/{$kitchen->id}", ['offersDelivery' => false])
            ->assertOk()
            ->assertJsonPath('data.offersDelivery', false)
            ->assertJsonPath('data.offersPickup', true);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/kitchens/{$kitchen->id}", ['offersPickup' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['offersDelivery' => 'Offer delivery, pickup or both.']);
    }

    public function test_renaming_a_kitchen_changes_its_link(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner, ['name' => 'Old Name']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/kitchens/{$kitchen->id}", ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.slug', 'new-name');
    }

    public function test_another_owners_kitchen_is_off_limits(): void
    {
        $kitchen = $this->kitchenFor($this->owner());
        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/kitchens/{$kitchen->id}")
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/kitchens/{$kitchen->id}", ['name' => 'Mine now'])
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->deleteJson("/api/kitchens/{$kitchen->id}")
            ->assertForbidden();
    }

    public function test_the_owner_deletes_their_kitchen(): void
    {
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/kitchens/{$kitchen->id}")
            ->assertOk();

        $this->assertModelMissing($kitchen);
    }

    public function test_the_super_admin_sees_every_kitchen_outside_the_admin_portal(): void
    {
        $this->kitchenFor($this->owner());
        $this->kitchenFor($this->owner());

        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/kitchens', ['X-Portal' => 'super'])
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/kitchens', ['X-Portal' => 'admin'])
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
