<?php

namespace App\Listeners;

use App\Enums\EmailNotificationCategory;
use App\Events\OrderStatusUpdatedEvent;
use App\Notifications\OrderStatusNotification;
use Illuminate\Support\Facades\Notification;

class OrderStatusUpdatedListener
{
    /**
     * Email the customer each step, when they left an email and, if they
     * ordered signed in, haven't turned order update emails off.
     */
    public function handle(OrderStatusUpdatedEvent $event): void
    {
        if (! $event->order->customer_email) {
            return;
        }

        if ($event->order->user?->wantsEmail(EmailNotificationCategory::ORDER_UPDATES) === false) {
            return;
        }

        Notification::route("mail", $event->order->customer_email)
            ->notify(new OrderStatusNotification($event->order));
    }
}
