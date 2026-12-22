<?php

use App\Models\Store;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function($user, $id) {
    return (string) $user->id === (string) $id;
});

// The store's live order queue: its owner, its staff and the Super Admin.
Broadcast::channel('store.{storeId}', function($user, $storeId) {
    $store = Store::query()
        ->find($storeId);

    return $store && ($user->isSuperAdmin() || $store->isManagedBy($user));
});
