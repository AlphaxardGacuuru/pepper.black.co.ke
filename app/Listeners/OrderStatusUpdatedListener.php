<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdatedEvent;
use App\Notifications\OrderStatusNotification;
use Illuminate\Support\Facades\Notification;

class OrderStatusUpdatedListener
{
    /**
     * Email the customer each step, when they left an email.
     */
    public function handle(OrderStatusUpdatedEvent $event): void
    {
        if (! $event->order->customer_email) {
            return;
        }

        Notification::route("mail", $event->order->customer_email)
            ->notify(new OrderStatusNotification($event->order));
    }
}
