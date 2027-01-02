<?php

namespace App\Notifications\Messages;

use App\Enums\NotificationCategory;
use Illuminate\Support\Facades\URL;
use NotificationChannels\WebPush\WebPushMessage as BaseWebPushMessage;

/**
 * A web push message whose buttons the service worker (sw.ts) can act on in
 * the background: each posts to a signed link, so it works without the
 * user's Sanctum token.
 */
class WebPushMessage extends BaseWebPushMessage
{
    /**
     * How long a button's signed link works after the push is sent.
     */
    public const SIGNED_ACTION_LIFETIME_DAYS = 7;

    /**
     * What each button does, keyed by its action name: the signed link it
     * posts to, and the page to open if that fails.
     *
     * @var array<string, array{post: string, url?: string}>
     */
    protected array $links = [];

    /**
     * A button that posts to the signed $route in the background. The
     * signature stands in for the user's token, and only allows this one
     * action, until it expires. If the post fails, $fallbackUrl opens
     * instead, or the notification's own url when there isn't one.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function signedAction(string $action, string $title, string $route, array $parameters, ?string $fallbackUrl = null): static
    {
        $this->links[$action] = array_filter([
            'post' => URL::temporarySignedRoute(
                $route,
                now()->addDays(self::SIGNED_ACTION_LIFETIME_DAYS),
                $parameters,
                absolute: false
            ),
            'url' => $fallbackUrl,
        ]);

        return $this->action($title, $action);
    }

    /**
     * A "Turn off" button that stops push notifications of this category,
     * in the background. Only for categories whose push isn't locked on.
     */
    public function turnOffAction(object $notifiable, NotificationCategory $category): static
    {
        return $this->signedAction('turn-off', 'Turn off', 'push-actions.notifications.turn-off', [
            'user' => $notifiable->id,
            'category' => $category->value,
        ], '/settings/notifications');
    }

    /**
     * The links go in the notification's data, next to its url, where the
     * service worker reads them when a button is clicked.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return collect(parent::toArray())
            ->when(
                $this->links,
                fn ($message) => $message->put('data', [...(array) $this->data, 'actions' => $this->links])
            )
            ->all();
    }
}
