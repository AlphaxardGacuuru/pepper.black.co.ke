<?php

namespace Tests\Feature\AuthService;

use App\Http\Services\AuthService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_log_in_with_a_token(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-pass')]);

        $response = $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'secret-pass',
            'device_name' => 'phone',
        ]);

        $response->assertOk()->assertJson(['message' => 'Logged in']);
        $this->assertNotEmpty($response->json('data'));
        $this->assertSame('phone', $user->tokens()->first()->name);
    }

    public function test_unknown_email_and_wrong_password_are_rejected(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-pass')]);

        $this->postJson('/login', [
            'email' => 'nobody@example.com',
            'password' => 'secret-pass',
            'device_name' => 'web',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'wrong',
            'device_name' => 'web',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_two_factor_users_get_a_pending_token_then_complete_the_challenge(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-pass')]);
        // Enabled directly: User doesn't implement Laragear's
        // TwoFactorAuthenticatable contract, so enableTwoFactorAuth()'s
        // events throw a TypeError (pre-existing, outside this area).
        $user->createTwoFactorAuth();
        $user->twoFactorAuth->forceFill(['enabled_at' => now()])->save();

        $response = $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'secret-pass',
            'device_name' => 'web',
        ]);

        $response->assertOk()->assertJson(['two_factor' => true]);
        $pendingToken = $response->json('data');
        $this->assertSame($user->id, Cache::get("2fa_pending:{$pendingToken}"));
        $this->assertSame(0, $user->tokens()->count());

        $this->postJson('/two-factor-challenge', [
            'pending_token' => $pendingToken,
            'code' => '000000',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->postJson('/two-factor-challenge', [
            'pending_token' => $pendingToken,
            'code' => $user->fresh()->makeTwoFactorCode(),
        ])->assertOk()->assertJson(['message' => 'Logged in']);

        $this->assertSame(1, $user->tokens()->count());
        $this->assertNull(Cache::get("2fa_pending:{$pendingToken}"));
    }

    public function test_an_expired_pending_token_is_rejected(): void
    {
        $this->postJson('/two-factor-challenge', [
            'pending_token' => 'expired',
            'code' => '123456',
        ])->assertUnprocessable()->assertJsonValidationErrors('pending_token');
    }

    public function test_service_lookups(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-pass')]);
        $service = app(AuthService::class);

        $this->assertTrue($service->findByCredentials($user->email, 'secret-pass')->is($user));
        $this->assertTrue($service->findUser($user->id)->is($user));
        $this->assertNull($service->findUser('missing'));

        $this->expectException(ValidationException::class);
        $service->findByCredentials($user->email, 'wrong');
    }
}
