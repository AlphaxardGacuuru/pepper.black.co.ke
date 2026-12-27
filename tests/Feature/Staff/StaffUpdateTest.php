<?php

namespace Tests\Feature\Staff;

use App\Models\User;
use App\Models\UserStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Stores\CreatesStores;
use Tests\TestCase;

/**
 * Saving the edit staff form, which sends every field back, unchanged ones
 * included.
 */
class StaffUpdateTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    public function test_staff_save_with_their_own_email_and_phone(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $staff = $this->staffOn($store);
        $staff->forceFill(['phone' => '0711111111'])
            ->save();
        $userStore = UserStore::query()
            ->where('user_id', $staff->id)
            ->firstOrFail();

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/staff/{$userStore->id}", [
                'name' => 'Wanjiru Njoroge',
                'email' => $staff->email,
                'phone' => '0711111111',
                'gender' => 'female',
                'storeId' => $store->id,
            ])
            ->assertOk();

        $this->assertSame('Wanjiru Njoroge', $staff->fresh()->name);
    }

    public function test_another_users_email_and_phone_are_taken(): void
    {
        $owner = $this->owner();
        $store = $this->storeFor($owner);
        $staff = $this->staffOn($store);
        $other = User::factory()->create(['phone' => '0722222222']);
        $userStore = UserStore::query()
            ->where('user_id', $staff->id)
            ->firstOrFail();

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/staff/{$userStore->id}", [
                'email' => $other->email,
                'phone' => '0722222222',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'phone']);
    }
}
