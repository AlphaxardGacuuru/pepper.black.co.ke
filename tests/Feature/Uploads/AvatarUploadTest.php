<?php

namespace Tests\Feature\Uploads;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(RoleSeeder::class);
    }

    private function upload(User $target)
    {
        return $this->post("/api/filepond/avatar/{$target->id}", [
            'filepond-avatar' => UploadedFile::fake()->image('me.png'),
        ], ['Accept' => 'application/json']);
    }

    public function test_guests_cannot_upload_avatars(): void
    {
        $this->upload(User::factory()->create())->assertUnauthorized();
    }

    public function test_users_cannot_change_someone_elses_avatar(): void
    {
        $victim = User::factory()->create();

        $this->actingAs(User::factory()->create(), 'sanctum');
        $this->upload($victim)->assertForbidden();

        $this->assertSame('avatars/male-avatar.png', $victim->fresh()->getRawOriginal('avatar'));
    }

    public function test_users_can_change_their_own_avatar_and_the_old_one_is_deleted(): void
    {
        Storage::disk('public')->put('avatars/male-avatar.png', 'default');
        Storage::disk('public')->put('avatars/old.png', 'old');
        $user = User::factory()->create(['avatar' => 'avatars/male-avatar.png']);

        $this->actingAs($user, 'sanctum');
        $this->upload($user)->assertOk();

        $first = $user->fresh()->getRawOriginal('avatar');
        $this->assertStringStartsWith('avatars/', $first);
        Storage::disk('public')->assertExists($first);
        // The shared default is never deleted.
        Storage::disk('public')->assertExists('avatars/male-avatar.png');

        $this->upload($user)->assertOk();
        Storage::disk('public')->assertMissing($first);
    }

    public function test_super_admin_can_change_any_avatar(): void
    {
        $user = User::factory()->create();
        $admin = tap(User::factory()->create())->assignRole('Super Admin');

        $this->actingAs($admin, 'sanctum');
        $this->upload($user)->assertOk();

        $this->assertNotSame('avatars/male-avatar.png', $user->fresh()->getRawOriginal('avatar'));
    }
}
