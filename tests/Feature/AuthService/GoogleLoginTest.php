<?php

namespace Tests\Feature\AuthService;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\Referral;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private const COOKIE = AuthenticatedSessionController::REFERRAL_COOKIE;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function fakeGoogleUser(string $email = 'google-user@example.com', string $id = 'google-123'): void
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn($id);
        $googleUser->shouldReceive('getEmail')->andReturn($email);
        $googleUser->shouldReceive('getName')->andReturn('Google User');
        $googleUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/a/avatar');

        $provider = Mockery::mock();
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_redirect_stashes_the_referrer_id_in_a_cookie(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/login/google/redirect?ref=abc-123')
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth')
            ->assertCookie(self::COOKIE, 'abc-123');
    }

    public function test_redirect_without_a_ref_sets_no_cookie(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/login/google/redirect')->assertCookieMissing(self::COOKIE);
    }

    public function test_callback_creates_the_user_issues_a_token_and_credits_the_referrer(): void
    {
        $referrer = User::factory()->create();
        $this->fakeGoogleUser();

        $response = $this->withCookie(self::COOKIE, $referrer->id)->get('/login/google/callback');

        $user = User::firstWhere('email', 'google-user@example.com');
        $this->assertNotNull($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/a/avatar', $user->avatar);
        $this->assertNotNull($user->getRawOriginal('email_verified_at'));
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame(1, $user->tokens()->count());

        $this->assertStringContainsString('/socialite-callback?token=', $response->headers->get('Location'));
        $this->assertStringContainsString('&provider=google', $response->headers->get('Location'));
        $this->assertDatabaseHas('referrals', ['referer_id' => $referrer->id, 'referee_id' => $user->id]);
        Notification::assertSentTo($user, WelcomeNotification::class);
    }

    public function test_existing_users_are_not_credited_to_a_referrer(): void
    {
        $existing = User::factory()->create(['email' => 'google-user@example.com']);
        $referrer = User::factory()->create();
        $this->fakeGoogleUser();

        $this->withCookie(self::COOKIE, $referrer->id)->get('/login/google/callback')->assertRedirect();

        $this->assertSame('google-123', $existing->fresh()->google_id);
        $this->assertSame(0, Referral::count());
        Notification::assertNotSentTo($existing, WelcomeNotification::class);
    }

    public function test_an_unknown_referrer_cookie_is_ignored(): void
    {
        $this->fakeGoogleUser();

        $this->withCookie(self::COOKIE, 'nobody')->get('/login/google/callback')->assertRedirect();

        $this->assertNotNull(User::firstWhere('email', 'google-user@example.com'));
        $this->assertSame(0, Referral::count());
    }

    public function test_provider_failures_redirect_to_login(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andThrow(new Exception('bad state'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/login/google/callback')
            ->assertRedirect('/login?error='.urlencode('Authentication failed. Please try again.'));
    }
}
