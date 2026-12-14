<?php

namespace App\Listeners;

use App\Events\OrderCreatedEvent;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Support\Facades\Notification;

class OrderCreatedListener
{
    /**
     * Tell the kitchen's owner and staff, and send the customer a receipt
     * with the tracking link when they left an email.
     */
    public function handle(OrderCreatedEvent $event): void
    {
        $kitchen = $event
            ->order
            ->kitchen;

        $managers = User::query()
            ->whereKey($kitchen->user_id)
            ->orWhereIn("id", $kitchen
                ->userKitchens()
                ->select("user_id"))
            ->get();

        Notification::send($managers, new NewOrderNotification($event->order));

        if ($event->order->customer_email) {
            Notification::route("mail", $event->order->customer_email)
                ->notify(new OrderPlacedNotification($event->order));
        }
    }
}
