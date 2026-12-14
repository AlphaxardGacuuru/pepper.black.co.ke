<?php

namespace App\Notifications;

use App\Models\Order;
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
    use Queueable;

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
            Order::OUT_FOR_DELIVERY => "Your order is on its way to house {$this->order->house_number}.",
            Order::DELIVERED => "Your order has been delivered. Enjoy your meal!",
            Order::CANCELLED => "{$kitchen} cancelled your order. Call them on {$this->order->kitchen->phone} if you have any questions.",
            default => "Your order is waiting for {$kitchen} to accept it.",
        };
    }

    public function toMail($notifiable): MailMessage
    {
        $status = str($this->order->status)
            ->replace("_", " ")
            ->ucfirst();

        return (new MailMessage)
            ->subject("Order " . $this->order->reference() . ": " . $status)
            ->greeting("Hi " . $this->order->customer_name . ",")
            ->line($this->statusLine())
            ->action("Follow your order", $this->order->trackingUrl());
    }
}
