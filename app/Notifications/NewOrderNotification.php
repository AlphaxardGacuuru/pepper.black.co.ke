<?php

namespace App\Notifications;

use App\Enums\EmailNotificationCategory;
use App\Models\Order;
use App\Notifications\Concerns\HasEmailPreferenceAndWebPush;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Tells a kitchen's owner and staff a customer placed an order. The email
 * is optional (the "new order" category); in-app and push always go out.
 */
class NewOrderNotification extends Notification implements ShouldQueue
{
    use HasEmailPreferenceAndWebPush, Queueable;

    public function __construct(public Order $order) {}

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return $this->channelsFor($notifiable, EmailNotificationCategory::NEW_ORDER);
    }

    protected function title(): string
    {
        return "New order " . $this->order->reference();
    }

    protected function bodyLine(): string
    {
        return str($this->order->customer_name)
            ->append($this->order->isPickup() ? " (pickup)" : " (house " . $this->order->house_number . ")", " ordered KES ")
            ->append(number_format($this->order->total))
            ->append(" from ", $this->order->kitchen->name, ".")
            ->toString();
    }

    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->title())
            ->greeting("Hi " . $notifiable->name . ",")
            ->line($this->bodyLine())
            ->action("Open orders", url("/admin/orders"));

        return $this->withUnsubscribe($message, $notifiable, EmailNotificationCategory::NEW_ORDER);
    }

    /**
     * @return array<string, string>
     */
    public function toArray($notifiable): array
    {
        return [
            "url" => "/admin/orders",
            "from" => $this->order->customer_name,
            "message" => $this->bodyLine(),
        ];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return $this->pushMessage($this->title(), $this->bodyLine(), "/admin/orders");
    }
}
