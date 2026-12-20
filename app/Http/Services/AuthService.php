<?php

namespace App\Http\Services;

use App\Models\Order;
use App\Models\Referral;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class AuthService extends Service
{
    /**
     * Create an account from the email/password signup form and credit the
     * referrer, if any. Unknown or invalid referrer ids are ignored.
     */
    public function register(
        string $name,
        string $email,
        string $password,
        mixed $referrerId = null
    ): User {
        $user = new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->terms_accepted_at = now();
        $user->settings = [
            'invoicesGeneratedNotification' => true,
            'invoiceReminderNotification' => true,
        ];
        $user->save();

        Referral::attach($this->normalizeReferrerId($referrerId), $user);

        return $user;
    }

    /**
     * Find the local account for a social login (by provider id, then by
     * email) and sync its details, or create one if this is a new user.
     * Only a newly created account is credited to the referrer.
     */
    public function findOrCreateFromSocialite(
        SocialiteUser $socialUser,
        mixed $referrerId = null
    ): User {
        $avatarUrl = $socialUser->getAvatar();

        $user = User::query()
            ->where('google_id', $socialUser->getId())
            ->orWhere('email', $socialUser->getEmail())
            ->first();

        if ($user) {
            $attributes = [];

            if ($user->google_id !== $socialUser->getId()) {
                $attributes['google_id'] = $socialUser->getId();
            }

            if ($user->email_verified_at === null) {
                $attributes['email_verified_at'] = now();
            }

            $name = $socialUser->getName() ?: null;
            if ($name && $user->name !== $name) {
                $attributes['name'] = $name;
            }

            if (filled($avatarUrl) && $user->avatar !== $avatarUrl) {
                $attributes['avatar'] = $avatarUrl;
            }

            if ($attributes !== []) {
                $user->forceFill($attributes)->save();
            }

            $this->claimGuestOrders($user);

            return $user;
        }

        // Assigned directly: User's $fillable doesn't list google_id, avatar
        // or email_verified_at, so mass assignment silently dropped them.
        $user = new User;
        $user->name = $socialUser->getName() ?: 'Google User';
        $user->email = $socialUser->getEmail();
        $user->google_id = $socialUser->getId();
        $user->email_verified_at = now();
        $user->password = Str::random(40);
        // Signing up with Google means agreeing to the terms shown next to the button.
        $user->terms_accepted_at = now();

        if (filled($avatarUrl)) {
            $user->avatar = $avatarUrl;
        }

        $user->save();

        Referral::attach($this->normalizeReferrerId($referrerId), $user);

        $user->notify(new WelcomeNotification);
        event(new Registered($user));

        $this->claimGuestOrders($user);

        return $user;
    }

    /**
     * Orders placed without an account before sign-in was needed, under
     * the email Google just proved is theirs, so their history isn't empty.
     */
    protected function claimGuestOrders(User $user): void
    {
        Order::query()
            ->whereNull('user_id')
            ->where('customer_email', $user->email)
            ->update(['user_id' => $user->id]);
    }

    /**
     * The account matching an email/password login.
     *
     * @throws ValidationException
     */
    public function findByCredentials(string $email, string $password): User
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                "email" => ["The Provided Email Doesn't Exist."]
            ]);
        }

        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['The provided password is incorrect.']
            ]);
        }

        return $user;
    }

    public function findUser(int|string $id): ?User
    {
        return User::find($id);
    }

    /**
     * A referrer id from user input, or null when it can't be one (arrays,
     * blanks, absurdly long strings). Referral::attach checks the rest.
     */
    protected function normalizeReferrerId(mixed $referrerId): ?string
    {
        if (! is_scalar($referrerId)) {
            return null;
        }

        $referrerId = trim((string) $referrerId);

        return $referrerId !== '' && strlen($referrerId) <= 64 ? $referrerId : null;
    }
}
