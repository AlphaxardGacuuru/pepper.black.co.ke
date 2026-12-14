<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FilePondController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PublicKitchenController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
 */

// Registration and password resets are served by routes/auth.php
// (POST /register, POST /reset-password), which is what the SPA calls.

Route::middleware('auth:sanctum')->get('/user', function(Request $request) {
    return $request->user();
});

Route::middleware('auth:sanctum')->group(function() {

    Route::get('auth', [UserController::class, 'auth']);

    Route::apiResources([
        "kitchens" => KitchenController::class,
        "menu-items" => MenuItemController::class,
        "staff" => StaffController::class,
        "notifications" => NotificationController::class,
        "support-tickets" => SupportTicketController::class,
    ]);

    Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'update']);

    // Read-only for kitchen owners (staff role pickers, app settings) and
    // their own account; changing them is for the platform owner (see below).
    Route::apiResource('users', UserController::class)->only(['show', 'update']);
    Route::apiResource('roles', RoleController::class)->only(['index', 'show']);
    Route::apiResource('permissions', PermissionController::class)->only(['index', 'show']);
    Route::apiResource('settings', SettingController::class)->only(['index', 'show']);

    /*
    * Referrals: the user's own link and the people they referred
    */
    Route::get('referrals/mine', [ReferralController::class, 'mine']);
    Route::post('referrals', [ReferralController::class, 'store']);

    /*
    * Dashboard
    */
    Route::get("dashboard", [DashboardController::class, "index"]);

    /*
    * Push notifications & onboarding
    */
    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy']);
    Route::post('onboarding/permissions', [OnboardingController::class, 'completePermissions']);
    Route::post('onboarding/referral', [OnboardingController::class, 'completeReferral']);

});

/*
 * Platform owner only (User::isSuperAdmin()): every user, roles, settings
 * and referrals.
 */
Route::middleware(['auth:sanctum', 'super-admin'])->group(function() {
    Route::apiResource('users', UserController::class)->only(['index', 'store', 'destroy']);
    Route::apiResource('roles', RoleController::class)->except(['index', 'show']);
    Route::apiResource('permissions', PermissionController::class)->except(['index', 'show']);
    Route::apiResource('settings', SettingController::class)->except(['index', 'show']);
    Route::get('referrals', [ReferralController::class, 'index']);
    Route::get('super/dashboard', [DashboardController::class, 'platform']);
});

/*
 * Customers: no account. A kitchen's menu, placing an order and following
 * it by its id.
 */
Route::prefix('public')
    ->group(function() {
        Route::get('kitchens/{slug}', [PublicKitchenController::class, 'show']);
        Route::post('kitchens/{slug}/orders', [PublicKitchenController::class, 'storeOrder'])
            ->middleware('throttle:10,1');
        Route::get('orders/{id}', [PublicKitchenController::class, 'showOrder'])
            ->whereUuid('id');
    });

/*
 * Filepond Controller
 */
Route::prefix('filepond')
    ->middleware('auth:sanctum')
    ->controller(FilePondController::class)
    ->group(function() {
        // User (self or super admin; checked in the controller)
        Route::post('avatar/{id}', 'updateAvatar');

        // Support Tickets (uploader only, for deletes)
        Route::post('support-tickets/attachments', 'storeSupportTicketAttachment');
        Route::delete('support-tickets/attachments/{id}', 'destroySupportTicketAttachment');
    });
