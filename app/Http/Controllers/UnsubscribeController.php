<?php

namespace App\Http\Controllers;

use App\Enums\EmailNotificationCategory;
use App\Models\User;
use Illuminate\Contracts\View\View;

class UnsubscribeController extends Controller
{
    /**
     * Turn the given email category off for the user and confirm it. The
     * route is signed, so the link can't be forged or reused for a different
     * user or category than the email it was sent in.
     */
    public function show(User $user, EmailNotificationCategory $category): View
    {
        $user->unsubscribeFrom($category);

        return view('unsubscribed', ['category' => $category]);
    }
}
