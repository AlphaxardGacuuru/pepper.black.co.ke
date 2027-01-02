<?php

namespace App\Http\Controllers;

use App\Enums\NotificationCategory;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * The background buttons on web push notifications. The service worker
 * posts to these through the signed links in each push (see
 * App\Notifications\Messages\WebPushMessage::signedAction()), so $user
 * comes from the signed URL, not a token.
 */
class PushActionController extends Controller
{
    /**
     * "Turn off" on a notification the user can switch off in Settings >
     * Notifications: stops its push notifications, leaving in-app and email
     * as they were. The service worker shows the confirmation.
     */
    public function turnOffNotification(User $user, NotificationCategory $category): JsonResponse
    {
        abort_if(in_array('push', $category->lockedChannels(), true), 403);

        $user->turnOffPush($category);

        return response()->json([
            'status' => 'success',
            'message' => 'Notifications turned off.',
            'confirmation' => [
                'title' => 'Notifications turned off',
                'body' => "You won't get \"{$category->label()}\" push notifications any more. Turn them back on in Settings > Notifications.",
                'url' => '/settings/notifications',
            ],
        ]);
    }
}
