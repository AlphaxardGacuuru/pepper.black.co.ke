<?php

namespace App\Http\Controllers\Settings;

use App\Enums\NotificationCategory;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Settings > Notifications: for each category on the user's portal, whether
 * it arrives in the app, by push and by email.
 */
class NotificationPreferencesController extends Controller
{
    // Request/response names => stored names.
    protected const CHANNELS = ['inApp' => 'in_app', 'push' => 'push', 'email' => 'email'];

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->state($request->user()));
    }

    /**
     * Accepts any subset of categories and channels, so the page can save one
     * checkbox at a time.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $categories = collect($user->notificationCategories())
            ->map(fn (NotificationCategory $category) => $category->value)
            ->all();

        $data = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.*' => ['array'],
            'preferences.*.*' => ['boolean'],
        ]);

        $request->validate([
            'preferences' => [function(string $attribute, array $value, $fail) use ($categories) {
                collect($value)
                    ->each(fn (array $channels, string $category) => match (true) {
                        ! in_array($category, $categories, true) => $fail("Unknown notification type: {$category}."),
                        (bool) array_diff(array_keys($channels), array_keys(self::CHANNELS)) => $fail("Unknown notification channel for {$category}."),
                        default => null,
                    });
            }],
        ]);

        $user->updateNotificationPreferences(collect($data['preferences'])
            ->map(fn (array $channels) => collect($channels)
                ->mapWithKeys(fn ($enabled, string $channel) => [self::CHANNELS[$channel] => (bool) $enabled])
                ->all())
            ->all());

        return response()->json([
            'message' => 'Notification Settings Saved',
            ...$this->state($user),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function state(User $user): array
    {
        $preferences = $user->notificationPreferences();

        return [
            'categories' => collect($user->notificationCategories())
                ->map(fn (NotificationCategory $category) => [
                    'key' => $category->value,
                    'group' => $category->group(),
                    'label' => $category->label(),
                    'description' => $category->description(),
                    'channels' => array_map(fn (string $stored) => $preferences[$category->value][$stored], self::CHANNELS),
                    'locked' => array_keys(array_intersect(self::CHANNELS, $category->lockedChannels())),
                ])
                ->all(),
            'email' => $user->email,
        ];
    }
}
