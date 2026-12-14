<?php

namespace App\Http\Services;

use App\Models\TemporaryUpload;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class TemporaryUploadService extends Service
{
    /**
     * Store a FilePond upload on the public disk and record who uploaded
     * it, so a later form submit by the same user can claim it by id.
     */
    public function store(
        UploadedFile $file,
        User $uploader,
        string $directory = 'temporary-uploads'
    ): TemporaryUpload {
        $temporaryUpload = new TemporaryUpload;
        $temporaryUpload->user_id = $uploader->id;
        $temporaryUpload->disk = 'public';
        $temporaryUpload->path = $file->store($directory, 'public');
        $temporaryUpload->original_name = $file->getClientOriginalName();
        $temporaryUpload->mime_type = $file->getClientMimeType();
        $temporaryUpload->size = $file->getSize();
        $temporaryUpload->save();

        return $temporaryUpload;
    }

    /**
     * Move the uploader's own pending uploads into their final directory
     * and forget them. Ids that don't exist or belong to someone else are
     * skipped. Returns the final paths (relative to the disk), in order.
     *
     * @param  iterable<int|string>  $ids
     * @return array<int, string>
     */
    public function claim(iterable $ids, User $uploader, string $directory): array
    {
        $ids = collect($ids)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $temporaryUploads = TemporaryUpload::query()
            ->whereIn('id', $ids)
            ->where('user_id', $uploader->id)
            ->orderBy('id')
            ->get();

        $paths = [];

        foreach ($temporaryUploads as $temporaryUpload) {
            $disk = Storage::disk($temporaryUpload->disk ?: 'public');
            $finalPath = trim($directory, '/').'/'.basename($temporaryUpload->path);

            if ($disk->exists($temporaryUpload->path)) {
                $disk->move($temporaryUpload->path, $finalPath);
                $paths[] = $finalPath;
            }

            $temporaryUpload->delete();
        }

        return $paths;
    }

    /**
     * Delete a pending upload and its file on behalf of its uploader.
     * Returns false if it was already gone.
     *
     * @throws AuthorizationException when it belongs to someone else
     */
    public function destroy(int|string $id, User $uploader): bool
    {
        $temporaryUpload = TemporaryUpload::find($id);

        if (! $temporaryUpload) {
            return false;
        }

        if ((string) $temporaryUpload->user_id !== (string) $uploader->id) {
            throw new AuthorizationException('You can only remove your own uploads.');
        }

        $this->delete($temporaryUpload);

        return true;
    }

    /**
     * Delete uploads never claimed by a record, older than $before (default
     * one day ago). Returns how many were removed.
     */
    public function purgeStale(?Carbon $before = null): int
    {
        $before ??= now()->subDay();
        $count = 0;

        TemporaryUpload::query()
            ->where('created_at', '<', $before)
            ->chunkById(100, function ($temporaryUploads) use (&$count) {
                foreach ($temporaryUploads as $temporaryUpload) {
                    $this->delete($temporaryUpload);
                    $count++;
                }
            });

        return $count;
    }

    protected function delete(TemporaryUpload $temporaryUpload): void
    {
        Storage::disk($temporaryUpload->disk ?: 'public')->delete($temporaryUpload->path);

        $temporaryUpload->delete();
    }
}
