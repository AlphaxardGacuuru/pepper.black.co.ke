<?php

namespace App\Listeners;

use App\Concerns\NotifiesSuperAdmins;
use App\Models\User;
use App\Notifications\AdminNewUserSignupNotification;
use Illuminate\Auth\Events\Registered;

class NewUserSignupListener
{
    use NotifiesSuperAdmins;

    /**
     * Tell the platform owner (the admin email and every Super Admin) about
     * each new signup, other than their own.
     */
    public function handle(Registered $event): void
    {
        $this->superAdmins()
            ->reject(fn(User $admin) => $admin->is($event->user))
            ->each(fn(User $admin) => $admin->notify(new AdminNewUserSignupNotification($event->user)));
    }
}
