<?php

namespace App\Http\Controllers;

use App\Http\Services\TemporaryUploadService;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class FilePondController extends Controller
{
    /**
     * The avatar every new account starts with (users table default).
     */
    protected const DEFAULT_AVATAR = 'avatars/male-avatar.png';

    public function __construct(protected TemporaryUploadService $temporaryUploadService)
    {
        //
    }

    /*
     * Handle Profile Pic Upload (the user themselves or the super admin). */
    public function updateAvatar(Request $request, int|string $id): Response
    {
        $auth = $request->user();
        $user = User::findOrFail($id);

        if ($auth->isNot($user) && ! $auth->isSuperAdmin()) {
            abort(403, 'You can only change your own avatar.');
        }

        $this->validate($request, [
            'filepond-avatar' => 'required|image|max:5120',
        ]);

        $avatar = $request->file('filepond-avatar')->store('avatars', 'public');

        // Delete the old avatar, unless it's the shared default or an
        // external (Google) URL.
        $oldAvatar = $user->getRawOriginal('avatar');

        if ($oldAvatar && $oldAvatar !== self::DEFAULT_AVATAR && ! preg_match('/^https?:\/\//', $oldAvatar)) {
            Storage::disk('public')->delete($oldAvatar);
        }

        $user->avatar = $avatar;
        $user->save();

        return response("Account updated", 200);
    }

    /*
     * Temporary Uploads (menu photos), claimed by the record when it's saved
     */

    public function storeUpload(Request $request): Response
    {
        $this->validate($request, [
            'filepond-uploads' => 'required|image|max:10240|mimes:jpg,jpeg,png,webp',
        ]);

        $temporaryUpload = $this->temporaryUploadService->store(
            $request->file('filepond-uploads'),
            $request->user()
        );

        // FilePond expects a plain server id string.
        return response((string) $temporaryUpload->id, 200);
    }

    public function destroyUpload(Request $request, int|string $id): Response
    {
        try {
            $deleted = $this->temporaryUploadService->destroy($id, $request->user());
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return $deleted
            ? response('Upload deleted', 200)
            : response('Upload already removed', 200);
    }

    /*
     * Support Ticket Attachments
     */

    public function storeSupportTicketAttachment(Request $request): Response
    {
        $this->validate($request, [
            'filepond-support-ticket-attachments' => 'required|file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx',
        ]);

        $temporaryUpload = $this->temporaryUploadService->store(
            $request->file('filepond-support-ticket-attachments'),
            $request->user(),
            'temporary-uploads/support-tickets'
        );

        // FilePond expects a plain server id string.
        return response((string) $temporaryUpload->id, 200);
    }

    public function destroySupportTicketAttachment(Request $request, int|string $id): Response
    {
        try {
            $deleted = $this->temporaryUploadService->destroy($id, $request->user());
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return $deleted
            ? response('Attachment deleted', 200)
            : response('Attachment already removed', 200);
    }
}
