<?php

namespace App\Notifications\Concerns;

use App\Enums\EmailNotificationCategory;
use Illuminate\Notifications\Messages\MailMessage;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Shared plumbing for PROPERTY's notifications: optional email categories
 * that only ever drop the mail channel, and a consistent web push payload.
 */
trait HasEmailPreferenceAndWebPush
{
    /**
     * In-app and push always; mail unless the user turned this category off.
     *
     * @return array<int, string>
     */
    protected function channelsFor(object $notifiable, EmailNotificationCategory $category): array
    {
        $channels = ['database', WebPushChannel::class];

        if (! method_exists($notifiable, 'wantsEmail') || $notifiable->wantsEmail($category)) {
            array_unshift($channels, 'mail');
        }

        return $channels;
    }

    /**
     * Add the one-click unsubscribe footer for the given category.
     */
    protected function withUnsubscribe(MailMessage $message, object $notifiable, EmailNotificationCategory $category): MailMessage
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
