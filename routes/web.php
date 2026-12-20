<?php

use App\Http\Controllers\UnsubscribeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('app'))->name('home');

// One-click unsubscribe from an optional email category, no login needed:
// the signature ties the link to this user and category.
Route::get('/unsubscribe/{user}/{category}', [UnsubscribeController::class, 'show'])
    ->middleware(['signed', 'throttle:20,1'])
    ->name('unsubscribe.show');

require __DIR__ . '/auth.php';

require __DIR__ . '/settings.php';

// Breadcrumbs link the portal root; the dashboard is its landing page.
Route::redirect('admin', '/admin/dashboard');

// Storefront and tracking links shared before they moved under /customer.
Route::permanentRedirect('kitchens', '/customer/dashboard');
Route::permanentRedirect('customer/kitchens', '/customer/dashboard');
Route::permanentRedirect('kitchens/{kitchen}', '/customer/kitchens/{kitchen}');
Route::permanentRedirect('orders/{order}', '/customer/orders/{order}');

Route::fallback(fn () => view('app'));
