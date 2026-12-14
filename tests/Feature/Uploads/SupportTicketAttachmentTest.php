<?php

namespace Tests\Feature\Uploads;

use App\Http\Services\TemporaryUploadService;
use App\Jobs\DeleteStaleTemporaryUploadsJob;
use App\Models\TemporaryUpload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupportTicketAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function uploadAs(User $user): TemporaryUpload
    {
        $id = $this->actingAs($user, 'sanctum')
            ->post('/api/filepond/support-tickets/attachments', [
                'filepond-support-ticket-attachments' => UploadedFile::fake()->create('lease.pdf', 10, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->getContent();

        return TemporaryUpload::findOrFail($id);
    }

    public function test_guests_cannot_upload_or_delete(): void
    {
        $this->postJson('/api/filepond/support-tickets/attachments')->assertUnauthorized();
        $this->deleteJson('/api/filepond/support-tickets/attachments/1')->assertUnauthorized();
    }

    public function test_uploads_are_stored_against_the_uploader(): void
    {
        $user = User::factory()->create();

        $upload = $this->uploadAs($user);

        $this->assertSame($user->id, $upload->user_id);
        $this->assertSame('lease.pdf', $upload->original_name);
        $this->assertStringStartsWith('temporary-uploads/support-tickets/', $upload->path);
        Storage::disk('public')->assertExists($upload->path);
    }

    public function test_bad_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->post('/api/filepond/support-tickets/attachments', [
                'filepond-support-ticket-attachments' => UploadedFile::fake()->create('run.exe', 10),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_only_the_uploader_can_delete_a_pending_upload(): void
    {
        $owner = User::factory()->create();
        $upload = $this->uploadAs($owner);

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->deleteJson("/api/filepond/support-tickets/attachments/{$upload->id}")
            ->assertForbidden();
        $this->assertModelExists($upload);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/filepond/support-tickets/attachments/{$upload->id}")
            ->assertOk();
        $this->assertModelMissing($upload);
        Storage::disk('public')->assertMissing($upload->path);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/filepond/support-tickets/attachments/{$upload->id}")
            ->assertOk()
            ->assertSeeText('Attachment already removed');
    }

    public function test_claim_moves_only_the_uploaders_files(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->uploadAs($owner);
        $theirs = $this->uploadAs($other);

        $paths = app(TemporaryUploadService::class)
            ->claim([$mine->id, $theirs->id, 999], $owner, 'support-tickets/attachments');

        $this->assertSame(['support-tickets/attachments/'.basename($mine->path)], $paths);
        Storage::disk('public')->assertExists($paths[0]);
        Storage::disk('public')->assertMissing($mine->path);
        $this->assertModelMissing($mine);

        // Someone else's upload is left where it was.
        $this->assertModelExists($theirs);
        Storage::disk('public')->assertExists($theirs->path);
    }

    public function test_stale_uploads_are_purged(): void
    {
        $user = User::factory()->create();
        $stale = $this->uploadAs($user);
        $fresh = $this->uploadAs($user);
        $stale->forceFill(['created_at' => now()->subDays(2)])->save();

        (new DeleteStaleTemporaryUploadsJob)->handle(app(TemporaryUploadService::class));

        $this->assertModelMissing($stale);
        Storage::disk('public')->assertMissing($stale->path);
        $this->assertModelExists($fresh);
    }
}
