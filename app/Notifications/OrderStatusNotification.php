<?php

namespace App\Notifications;

use App\Enums\EmailNotificationCategory;
use App\Models\Order;
use App\Notifications\Concerns\HasEmailPreferenceAndWebPush;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the customer their order moved along: being prepared, on the way,
 * delivered or cancelled.
 */
class OrderStatusNotification extends Notification implements ShouldQueue
{
    use HasEmailPreferenceAndWebPush, Queueable;

    public function __construct(public Order $order) {}

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ["mail"];
    }

    protected function statusLine(): string
    {
        $kitchen = $this->order->kitchen->name;

        return match ($this->order->status) {
            Order::PREPARING => "{$kitchen} is preparing your order.",
            Order::OUT_FOR_DELIVERY => $this->order->isPickup()
                ? "Your order is ready. Collect it from {$kitchen} at {$this->order->kitchen->location}."
                : "Your order is on its way to house {$this->order->house_number}.",
            Order::DELIVERED => $this->order->isPickup()
                ? "You've collected your order. Enjoy your meal!"
                : "Your order has been delivered. Enjoy your meal!",
            Order::CANCELLED => "{$kitchen} cancelled your order. Call them on {$this->order->kitchen->phone} if you have any questions.",
            default => "Your order is waiting for {$kitchen} to accept it.",
        };
    }

    public function toMail($notifiable): MailMessage
    {
        // Pickup orders move through the same statuses under their own names.
        $status = match (true) {
            $this->order->isPickup() && $this->order->status === Order::OUT_FOR_DELIVERY => "Ready to collect",
            $this->order->isPickup() && $this->order->status === Order::DELIVERED => "Collected",
            default => str($this->order->status)
                ->replace("_", " ")
                ->ucfirst(),
        };

        $message = (new MailMessage)
            ->subject("Order " . $this->order->reference() . ": " . $status)
            ->greeting("Hi " . $this->order->customer_name . ",")
            ->line($this->statusLine())
            ->action("Follow your order", $this->order->trackingUrl());

        // Guests have no settings to turn these off in, so no unsubscribe link.
        return $this->order->user
            ? $this->withUnsubscribe($message, $this->order->user, EmailNotificationCategory::ORDER_UPDATES)
            : $message;
    }
}
