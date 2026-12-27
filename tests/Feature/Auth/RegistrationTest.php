<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessRouteExists('register');
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $this->postJson(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'device_name' => 'web',
            'terms' => true,
        ])
            ->assertOk()
            ->assertJson(['status' => 'success', 'message' => 'Registered Successfully']);

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->assertCount(1, $user->tokens()->get());
        $this->assertNotNull($user->terms_accepted_at);
    }

    public function test_registration_requires_accepting_the_terms()
    {
        $this->postJson(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'device_name' => 'web',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('terms');

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
