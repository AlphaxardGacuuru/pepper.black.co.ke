<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Order;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Notifications\Messages\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the customer their order moved along: being prepared, on the way,
 * delivered or cancelled. A signed-in customer gets it on the channels they
 * chose (in the app and by push to start with); a guest by email.
 */
class OrderStatusNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(public Order $order) {}

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return $this->channelsFor($notifiable, NotificationCategory::ORDER_UPDATES);
    }

    /**
     * "Preparing", or for pickup orders their own names for the last steps.
     */
    protected function statusName(): string
    {
        return match (true) {
            $this->order->isPickup() && $this->order->status === Order::OUT_FOR_DELIVERY => "Ready to collect",
            $this->order->isPickup() && $this->order->status === Order::DELIVERED => "Collected",
            $this->order->status === Order::OUT_FOR_DELIVERY => "On the way",
            default => str($this->order->status)
                ->replace("_", " ")
                ->ucfirst()
                ->toString(),
        };
    }

    protected function title(): string
    {
        return "Order " . $this->order->reference() . ": " . $this->statusName();
    }

    protected function trackingPath(): string
    {
        return "/customer/orders/" . $this->order->id;
    }

    protected function statusLine(): string
    {
        $store = $this->order->store->name;

        return match ($this->order->status) {
            Order::PREPARING => "{$store} is preparing your order.",
            Order::OUT_FOR_DELIVERY => $this->order->isPickup()
                ? "Your order is ready. Collect it from {$store} at {$this->order->store->location}."
                : "Your order is on its way to house {$this->order->house_number}.",
            Order::DELIVERED => $this->order->isPickup()
                ? "You've collected your order. Enjoy your meal!"
                : "Your order has been delivered. Enjoy your meal!",
            Order::CANCELLED => "{$store} cancelled your order. Call them on {$this->order->store->phone} if you have any questions.",
            default => "Your order is waiting for {$store} to accept it.",
        };
    }

    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->title())
            ->greeting("Hi " . $this->order->customer_name . ",")
            ->line($this->statusLine())
            ->action("Follow your order", $this->order->trackingUrl());

        // Guests have no settings to turn these off in, so no unsubscribe link.
        return $this->withUnsubscribe($message, $notifiable, NotificationCategory::ORDER_UPDATES);
    }

    /**
     * @return array<string, string>
     */
    public function toArray($notifiable): array
    {
        return [
            "url" => $this->trackingPath(),
            "from" => $this->order->store->name,
            "message" => $this->statusLine(),
        ];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return $this->pushMessage($this->title(), $this->statusLine(), $this->trackingPath())
            ->turnOffAction($notifiable, NotificationCategory::ORDER_UPDATES);
    }
}
