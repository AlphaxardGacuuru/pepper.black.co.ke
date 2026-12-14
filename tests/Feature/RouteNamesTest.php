<?php

namespace Tests\Feature;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteNamesTest extends TestCase
{
    /**
     * Wayfinder emits one export per route name, so a name shared by two
     * routes produces duplicate declarations that break the Vite build.
     */
    public function test_route_names_are_unique(): void
    {
        $duplicateNames = collect(Route::getRoutes()->getRoutes())
            ->map(fn (RoutingRoute $route): ?string => $route->getName())
            ->filter()
            ->countBy()
            ->filter(fn (int $count): bool => $count > 1)
            ->keys()
            ->all();

        $this->assertSame([], $duplicateNames);
    }

    public function test_auth_route_names_resolve_to_the_active_implementations(): void
    {
        $this->assertSame('/user/confirm-password', route('password.confirm', absolute: false));
        $this->assertSame('/email/verify', route('verification.notice', absolute: false));
        $this->assertSame('/two-factor/enable', route('two-factor.enable', absolute: false));
        $this->assertSame('/two-factor/qr-code', route('two-factor.qr-code', absolute: false));
        $this->assertSame('/two-factor/recovery-codes', route('two-factor.recovery-codes.regenerate', absolute: false));
    }
}
