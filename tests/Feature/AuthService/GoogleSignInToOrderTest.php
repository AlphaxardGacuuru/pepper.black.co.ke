<?php

namespace Tests\Feature\AuthService;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\Order;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

/**
 * Customers sign in with Google right when they place an order: either
 * through the redirect, which brings them back to their order, or with One
 * Tap, which never leaves the page.
 */
class GoogleSignInToOrderTest extends TestCase
{
    use RefreshDatabase;

    private const REDIRECT_COOKIE = AuthenticatedSessionController::REDIRECT_COOKIE;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function googleUser(bool $emailVerified = true): SocialiteUser
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->allows([
            'getId' => 'google-123',
            'getEmail' => 'wanjiru@example.com',
            'getName' => 'Wanjiru Kamau',
            'getAvatar' => null,
            'getRaw' => ['email_verified' => $emailVerified],
        ]);

        return $googleUser;
    }

    private function fakeRedirect(): void
    {
        $provider = Mockery::mock();
        $provider->allows(['redirect' => redirect('https://accounts.google.com/o/oauth2/auth')]);

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($provider);
    }

    private function fakeOneTap(?SocialiteUser $googleUser): void
    {
        $provider = Mockery::mock();
        $expectation = $provider->shouldReceive('userFromToken')
            ->with('google-id-token');

        $googleUser
            ? $expectation->andReturn($googleUser)
            : $expectation->andThrow(new Exception('Failed to verify Google JWT token'));

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($provider);
    }

    public function test_the_redirect_remembers_the_page_to_return_to(): void
    {
        $this->fakeRedirect();

        $this->get('/login/google/redirect?redirect=' . urlencode('/customer/kitchens/tamu-bites?checkout=1'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth')
            ->assertCookie(self::REDIRECT_COOKIE, '/customer/kitchens/tamu-bites?checkout=1');
    }

    public function test_the_redirect_never_returns_to_another_site(): void
    {
        $this->fakeRedirect();

        collect(['https://evil.test', '//evil.test', '/\\evil.test', 'kitchens'])
            ->each(fn (string $redirect) => $this
                ->get('/login/google/redirect?redirect=' . urlencode($redirect))
                ->assertCookieMissing(self::REDIRECT_COOKIE));
    }

    public function test_the_callback_sends_the_customer_back_to_their_order(): void
    {
        $provider = Mockery::mock();
        $provider->allows(['stateless' => $provider, 'user' => $this->googleUser()]);

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($provider);

        $location = $this
            ->withCookie(self::REDIRECT_COOKIE, '/customer/kitchens/tamu-bites?checkout=1')
            ->get('/login/google/callback')
            ->assertCookieExpired(self::REDIRECT_COOKIE)
            ->headers
            ->get('Location');

        $this->assertStringContainsString('/socialite-callback?token=', $location);
        $this->assertStringContainsString('&redirect=' . rawurlencode('/customer/kitchens/tamu-bites?checkout=1'), $location);
    }

    public function test_one_tap_signs_up_a_new_customer_and_issues_a_token(): void
    {
        $this->fakeOneTap($this->googleUser());

        $token = $this
            ->postJson('/login/google/one-tap', ['credential' => 'google-id-token'])
            ->assertOk()
            ->assertJsonPath('message', 'Signed in as Wanjiru Kamau')
            ->json('data');

        $user = User::firstWhere('email', 'wanjiru@example.com');

        $this->assertNotNull($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertNotNull($user->terms_accepted_at);

        $this
            ->withToken($token)
            ->getJson('/api/auth')
            ->assertOk()
            ->assertJsonPath('data.email', 'wanjiru@example.com');
    }

    public function test_one_tap_signs_in_an_existing_customer(): void
    {
        $existing = User::factory()
            ->create(['email' => 'wanjiru@example.com']);
        $this->fakeOneTap($this->googleUser());

        $this
            ->postJson('/login/google/one-tap', ['credential' => 'google-id-token'])
            ->assertOk();

        $this->assertSame(1, User::query()
            ->where('email', 'wanjiru@example.com')
            ->count());
        $this->assertSame(1, $existing
            ->tokens()
            ->count());
    }

    public function test_one_tap_rejects_a_token_google_did_not_sign(): void
    {
        $this->fakeOneTap(null);

        $this
            ->postJson('/login/google/one-tap', ['credential' => 'google-id-token'])
            ->assertUnprocessable()
            ->assertJsonPath('message', "Couldn't sign you in with Google. Please try again.");

        $this->assertDatabaseMissing('users', ['email' => 'wanjiru@example.com']);
    }

    public function test_one_tap_rejects_an_unverified_email(): void
    {
        $existing = User::factory()
            ->create(['email' => 'wanjiru@example.com']);
        $this->fakeOneTap($this->googleUser(emailVerified: false));

        $this
            ->postJson('/login/google/one-tap', ['credential' => 'google-id-token'])
            ->assertUnprocessable();

        $this->assertSame(0, $existing
            ->tokens()
            ->count());
    }

    public function test_one_tap_needs_a_credential(): void
    {
        $this
            ->postJson('/login/google/one-tap')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('credential');
    }

    public function test_signing_in_brings_in_guest_orders_placed_with_the_same_email(): void
    {
        $guestOrder = Order::factory()
            ->create(['user_id' => null, 'customer_email' => 'wanjiru@example.com']);
        $someoneElses = Order::factory()
            ->create(['user_id' => null, 'customer_email' => 'other@example.com']);
        $this->fakeOneTap($this->googleUser());

        $this
            ->postJson('/login/google/one-tap', ['credential' => 'google-id-token'])
            ->assertOk();

        $user = User::firstWhere('email', 'wanjiru@example.com');

        $this->assertSame($user->id, $guestOrder->fresh()->user_id);
        $this->assertNull($someoneElses->fresh()->user_id);
    }
}
