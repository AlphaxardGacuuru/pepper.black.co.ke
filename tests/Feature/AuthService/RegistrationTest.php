<?php

namespace Tests\Feature\AuthService;

use App\Events\ReferralCreatedEvent;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function register(array $overrides = [])
    {
        return $this->postJson('/register', array_merge([
            'name' => 'New Landlord',
            'email' => 'landlord@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'device_name' => 'web',
            'terms' => true,
        ], $overrides));
    }

    public function test_users_can_register_and_get_a_sanctum_token(): void
    {
        $response = $this->register();

        $response->assertOk()
            ->assertJson(['status' => 'success', 'message' => 'Registered Successfully']);

        $user = User::where('email', 'landlord@example.com')->firstOrFail();

        $this->assertNotEmpty($response->json('data'));
        $this->assertSame(1, $user->tokens()->count());
        $this->assertTrue($user->settings->invoicesGeneratedNotification);
        $this->assertTrue($user->settings->invoiceReminderNotification);
        $this->assertDatabaseCount('referrals', 0);
        $this->assertNotNull($user->terms_accepted_at);
    }

    public function test_device_name_is_optional(): void
    {
        $this->register(['device_name' => null])->assertOk();

        $this->assertSame('web', User::firstWhere('email', 'landlord@example.com')->tokens()->first()->name);
    }

    public function test_validation_errors_are_returned(): void
    {
        User::factory()->create(['email' => 'landlord@example.com']);

        $this->register(['password_confirmation' => 'other'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_a_referrer_id_credits_the_referrer(): void
    {
        Event::fake([ReferralCreatedEvent::class]);

        $referrer = User::factory()->create();

        $this->register(['referrer_id' => $referrer->id])->assertOk();

        $user = User::firstWhere('email', 'landlord@example.com');

        $this->assertDatabaseHas('referrals', [
            'referer_id' => $referrer->id,
            'referee_id' => $user->id,
        ]);
        Event::assertDispatchedTimes(ReferralCreatedEvent::class, 1);
    }

    public function test_unknown_or_malformed_referrer_ids_are_ignored(): void
    {
        $this->register(['referrer_id' => 'not-a-user'])->assertOk();
        $this->register(['email' => 'two@example.com', 'referrer_id' => ['x']])->assertOk();
        $this->register(['email' => 'three@example.com', 'referrer_id' => ''])->assertOk();

        $this->assertSame(3, User::count());
        $this->assertSame(0, Referral::count());
    }

    public function test_registration_requires_accepting_the_terms(): void
    {
        $this->register(['terms' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['terms' => 'Please accept the Terms of Service and Privacy Policy to continue.']);

        $this->register(['terms' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['terms']);

        $this->assertDatabaseMissing('users', ['email' => 'landlord@example.com']);
    }

    public function test_the_terms_and_privacy_pages_are_public(): void
    {
        $this->get('/terms')
            ->assertOk();

        $this->get('/privacy')
            ->assertOk();
    }

    public function test_the_broken_api_register_and_reset_routes_are_gone(): void
    {
        // Only the SPA catch-all GET route matches now, so POST is refused.
        $this->postJson('/api/register', [])->assertStatus(405);
        $this->postJson('/api/reset-password', [])->assertStatus(405);
    }
}
