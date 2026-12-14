<?php

namespace Tests\Feature\AuthService;

use App\Events\ReferralCreatedEvent;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * The "enter your referrer's email" flow (POST /api/referrals).
 */
class ReferralStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_name_their_referrer_by_email(): void
    {
        Event::fake([ReferralCreatedEvent::class]);

        $referrer = User::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/referrals', ['referer' => $referrer->email])
            ->assertOk()
            ->assertJson(['status' => true, 'message' => 'Referral Saved Successfully']);

        $this->assertDatabaseHas('referrals', ['referer_id' => $referrer->id, 'referee_id' => $user->id]);
        Event::assertDispatchedTimes(ReferralCreatedEvent::class, 1);
    }

    public function test_unknown_emails_self_referral_and_second_referrers_are_refused(): void
    {
        $user = User::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/referrals', ['referer' => 'nobody@example.com'])
            ->assertOk()->assertJson(['status' => false]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/referrals', ['referer' => $user->email])
            ->assertOk()->assertJson(['status' => false]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/referrals', ['referer' => $first->email])
            ->assertOk()->assertJson(['status' => true]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/referrals', ['referer' => $second->email])
            ->assertOk()->assertJson(['status' => false]);

        $this->assertSame(1, Referral::count());
        $this->assertDatabaseHas('referrals', ['referer_id' => $first->id, 'referee_id' => $user->id]);
    }
}
