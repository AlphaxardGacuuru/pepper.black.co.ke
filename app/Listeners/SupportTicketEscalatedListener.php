<?php

namespace App\Listeners;

use App\Concerns\NotifiesSuperAdmins;
use App\Events\SupportTicketEscalatedEvent;
use App\Notifications\AdminSupportTicketEscalatedNotification;

class SupportTicketEscalatedListener
{
    use NotifiesSuperAdmins;

    /**
     * Tell the platform owner a conversation is waiting on a person.
     */
    public function handle(SupportTicketEscalatedEvent $event): void
    {
        $this->notifySuperAdmins(new AdminSupportTicketEscalatedNotification($event->ticket));
    }
}
