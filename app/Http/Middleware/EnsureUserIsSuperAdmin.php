<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsSuperAdmin
{
    /**
     * Platform-only endpoints (all users, roles, settings, referrals,
     * ...) are for the platform owner, not kitchen owners or their staff.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Forbidden');

        return $next($request);
    }
}
