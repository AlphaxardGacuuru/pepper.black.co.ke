<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The customer's receipt for a new order, with the link to follow it.
 * Customers have no account, so this goes to the email on the order.
 */
class OrderPlacedNotification extends Notification implements ShouldQueue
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

    public function toMail($notifiable): MailMessage
    {
        return $this
            ->order
            ->orderItems
            ->reduce(
                fn (MailMessage $message, OrderItem $item) => $message
                    ->line("{$item->quantity} × {$item->name}: KES " . number_format($item->subtotal)),
                (new MailMessage)
                    ->subject("Your order " . $this->order->reference() . " from " . $this->order->kitchen->name)
                    ->greeting("Thanks " . $this->order->customer_name . ",")
                    ->line($this->order->isPickup()
                        ? $this->order->kitchen->name . " has your order. Collect it from them at " . $this->order->kitchen->location . "."
                        : $this->order->kitchen->name . " has your order and will deliver it to house " . $this->order->house_number . ".")
            )
            ->when(
                $this->order->delivery_fee > 0,
                fn (MailMessage $message) => $message
                    ->line("Delivery: KES " . number_format($this->order->delivery_fee))
            )
            ->when(
                $this->order->service_fee > 0,
                fn (MailMessage $message) => $message
                    ->line("Service fee: KES " . number_format($this->order->service_fee))
            )
            ->line("Total: KES " . number_format($this->order->total) . ($this->order->isPickup() ? ", paid when you collect it." : ", paid on delivery."))
            ->action("Follow your order", $this->order->trackingUrl());
    }
}
