<?php

namespace App\Notifications\Concerns;

use App\Enums\NotificationCategory;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Shared plumbing for the notifications: sending a category only on the
 * channels the user picked for it in Settings > Notifications, and a
 * consistent web push payload.
 */
trait RespectsNotificationPreferences
{
    /**
     * The channels the user picked for this category. Anyone without
     * preferences (an email address on its own) gets the email.
     *
     * @return array<int, string>
     */
    protected function channelsFor(object $notifiable, NotificationCategory $category): array
    {
        if (! $notifiable instanceof User) {
            return ['mail'];
        }

        $drivers = [
            'in_app' => 'database',
            'push' => WebPushChannel::class,
            'email' => 'mail',
        ];

        return collect($drivers)
            ->filter(fn (string $driver, string $channel) => $notifiable->wantsNotification($category, $channel))
            ->values()
            ->all();
    }

    /**
     * Add the one-click unsubscribe footer for the given category.
     */
    protected function withUnsubscribe(MailMessage $message, object $notifiable, NotificationCategory $category): MailMessage
    {
        if (! method_exists($notifiable, 'unsubscribeUrlFor')) {
            return $message;
        }

        return $message->markdown('notifications::email', [
            'unsubscribeUrl' => $notifiable->unsubscribeUrlFor($category),
        ]);
    }

    /**
     * Sent as high urgency, so an idle phone shows it straight away instead
     * of holding it until it next wakes up.
     */
    protected function pushMessage(string $title, string $body, string $url): WebPushMessage
    {
        return (new WebPushMessage)
            ->options(['urgency' => 'high'])
            ->title($title)
            ->icon('/android-chrome-192x192.png')
            ->badge('/notification-badge-192x192.png')
            ->body($body)
            ->data(['url' => $url]);
    }
}
