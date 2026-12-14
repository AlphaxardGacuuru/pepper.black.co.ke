<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateNotificationPreferencesRequest;
use Illuminate\Http\JsonResponse;

class NotificationPreferencesController extends Controller
{
    /**
     * Update which optional emails the user wants. Only the given keys are
     * merged into users.settings; every other settings key is left alone.
     */
    public function update(UpdateNotificationPreferencesRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->updateEmailPreferences($request->preferences());

        return response()->json([
            'status' => 'success',
            'message' => __('Notification preferences updated.'),
            'data' => $user->emailPreferences(),
        ]);
    }
}
