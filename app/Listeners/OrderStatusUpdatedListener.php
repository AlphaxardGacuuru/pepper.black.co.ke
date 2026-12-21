<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdatedEvent;
use App\Notifications\OrderStatusNotification;
use Illuminate\Support\Facades\Notification;

class OrderStatusUpdatedListener
{
    /**
     * Tell the customer about each step: a signed-in customer on the channels
     * they chose, a guest by email when they left one.
     */
    public function handle(OrderStatusUpdatedEvent $event): void
    {
        $notification = new OrderStatusNotification($event->order);

        if ($event->order->user) {
            $event->order->user->notify($notification);

            return;
        }

        if ($event->order->customer_email) {
            Notification::route("mail", $event->order->customer_email)
                ->notify($notification);
        }
    }
}
