<?php

use App\Models\Kitchen;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function($user, $id) {
    return (string) $user->id === (string) $id;
});

// The kitchen's live order queue: its owner, its staff and the Super Admin.
Broadcast::channel('kitchen.{kitchenId}', function($user, $kitchenId) {
    $kitchen = Kitchen::query()
        ->find($kitchenId);

    return $kitchen && ($user->isSuperAdmin() || $kitchen->isManagedBy($user));
});
