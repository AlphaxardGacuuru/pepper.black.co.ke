<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Services\AuthService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;

class AuthenticatedSessionController extends Controller
{
    /**
     * Cookie that carries a ?ref=<userId> across the Google OAuth round trip.
     */
    public const REFERRAL_COOKIE = 'referral_ref';

    /**
     * Cookie that carries the page to return to (an order waiting on
     * sign-in) across the Google OAuth round trip.
     */
    public const REDIRECT_COOKIE = 'login_redirect';

    public function __construct(protected AuthService $authService)
    {
        //
    }

    /*
     * Social Logins*/
    public function redirectToProvider(Request $request, string $website): RedirectResponse
    {
        // The provider's redirect back to handleProviderCallback() carries
        // none of our params, so a referrer id picked up on the way in is
        // stashed in a short-lived (encrypted) cookie. It rides along since
        // the callback is a same-site top-level GET.
        if ($request->filled('ref') && is_string($request->query('ref'))) {
            Cookie::queue(self::REFERRAL_COOKIE, Str::limit($request->query('ref'), 64, ''), 10);
        }

        if ($this->isLocalPath($request->query('redirect'))) {
            Cookie::queue(self::REDIRECT_COOKIE, $request->query('redirect'), 10);
        }

        return Socialite::driver($website)->redirect();
    }

    /**
     * Obtain the user information from a social provider and issue a Sanctum token.
     */
    public function handleProviderCallback(Request $request, string $website): RedirectResponse
    {
        try {
            $socialUser = Socialite::driver($website)->stateless()->user();
        } catch (Exception $e) {
            return redirect('/login?error=' . urlencode('Authentication failed. Please try again.'));
        }

        $dbUser = $this->authService->findOrCreateFromSocialite(
            $socialUser,
            $request->cookie(self::REFERRAL_COOKIE)
        );

        Cookie::queue(Cookie::forget(self::REFERRAL_COOKIE));
        Cookie::queue(Cookie::forget(self::REDIRECT_COOKIE));

        $token = $dbUser->createToken('web')->plainTextToken;

        $query = collect([
            'token' => $token,
            'message' => 'Logged in',
            'provider' => $website,
            'redirect' => $this->isLocalPath($request->cookie(self::REDIRECT_COOKIE))
                ? $request->cookie(self::REDIRECT_COOKIE)
                : null,
        ])
            ->filter()
            ->pipe(fn ($query) => http_build_query($query->all(), encoding_type: PHP_QUERY_RFC3986));

        return redirect('/socialite-callback?' . $query);
    }

    /**
     * Google One Tap: sign in (or sign up) with the ID token Google gives
     * the page, without leaving it. Socialite's Google driver checks the
     * token's signature, issuer, audience and expiry.
     */
    public function oneTap(Request $request): Response
    {
        $request->validate([
            'credential' => ['required', 'string', 'max:4096'],
        ]);

        try {
            $socialUser = Socialite::driver('google')
                ->userFromToken((string) $request->input('credential'));
        } catch (Exception $e) {
            return response(['message' => "Couldn't sign you in with Google. Please try again."], 422);
        }

        // Only an address Google has checked can sign in to an account
        // that already uses it.
        if (! ($socialUser->getRaw()['email_verified'] ?? false)) {
            return response(['message' => "Google hasn't verified that email address. Please try another account."], 422);
        }

        $user = $this->authService->findOrCreateFromSocialite($socialUser, $request->input('ref'));

        return response([
            'message' => 'Signed in as ' . $user->name,
            'data' => $user
                ->createToken('web')
                ->plainTextToken,
        ], 200);
    }

    /**
     * A path on this site ("/customer/kitchens/abc?checkout=1"), never another site
     * ("//evil.test" or "/\evil.test", which browsers treat as one).
     */
    protected function isLocalPath(mixed $path): bool
    {
        return is_string($path)
            && strlen($path) <= 500
            && Str::startsWith($path, '/')
            && ! Str::startsWith($path, ['//', '/\\']);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): Response
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required',
            'device_name' => 'required',
        ]);

        $user = $this->authService->findByCredentials(
            (string) $request->email,
            (string) $request->password
        );

        if ($user->hasTwoFactorEnabled()) {
            $pendingToken = Str::uuid();

            Cache::put("2fa_pending:{$pendingToken}", $user->id, now()->addMinutes(5));

            return response([
                'message' => 'Two-factor authentication required',
                'two_factor' => true,
                'data' => $pendingToken,
            ], 200);
        }

        $token = $user
            ->createToken("$request->device_name")
            ->plainTextToken;

        return response([
            "message" => "Logged in",
            "data" => $token,
        ], 200);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): Response
    {
        $user = auth("sanctum")->user();

        if (! $user) {
            return response(["message" => "No active authenticated user found"], 401);
        }

        // A session-authenticated (stateful SPA) request carries a
        // TransientToken rather than a stored token, so there's nothing to
        // revoke; only the web session below needs tearing down.
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response(["message" => "Logged Out"], 200);
    }
}
