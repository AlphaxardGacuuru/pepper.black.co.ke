<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * The platform owner accounts the scheduled jobs report to: the configured
 * admin email plus anyone holding the "Super Admin" role (see
 * User::isSuperAdmin()). Never creates an account.
 */
trait NotifiesSuperAdmins
{
    /**
     * @return Collection<int, User>
     */
    protected function superAdmins(): Collection
    {
        return User::query()
            ->where('email', config('admin.email'))
            ->orWhereHas('roles', fn ($query) => $query->where('name', 'Super Admin'))
            ->get()
            ->unique('id')
            ->values();
    }

    protected function notifySuperAdmins(Notification $notification): void
    {
        $this->superAdmins()->each(fn (User $admin) => $admin->notify($notification));
    }
}
