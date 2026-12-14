<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Admin Email
    |--------------------------------------------------------------------------
    |
    | The platform owner's account. Together with the "Super Admin" role
    | (see User::isSuperAdmin()) it gates the platform-only API routes
    | (the "super-admin" middleware) and receives system notifications.
    |
    */

    'email' => env('ADMIN_EMAIL', 'al@pepper.black.co.ke'),
];
