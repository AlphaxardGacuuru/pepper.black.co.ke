<?php

namespace App\Models;

use App\Enums\NotificationCategory;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;
use Laragear\TwoFactor\Contracts\TwoFactorAuthenticatable;
use Laragear\TwoFactor\TwoFactorAuthentication;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'gender', 'google_id', 'avatar', 'email_verified_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements CanResetPassword, MustVerifyEmail, TwoFactorAuthenticatable
{
    use HasApiTokens, HasFactory, HasPushSubscriptions, HasRoles, HasUuids, Notifiable, TwoFactorAuthentication;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'house_number',
        'password',
        'settings',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'password' => 'hashed',
        'settings' => 'object',
        'notification_preferences' => 'array',
        'email_verified_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
        'updated_at' => 'datetime:d M Y',
        'created_at' => 'datetime:d M Y',
    ];

    protected string $guard_name = 'web';

    /**
     * Get the name of the guard associated with the user model.
     */
    public function getDefaultGuardName(): string
    {
        return 'web';
    }

    protected static function booted(): void
    {
        static::creating(function(User $user) {
            if ($user->phone) {
                $normalized = substr_replace($user->phone, '254', 0, -9);
                $user->hashed_phone = hash('sha256', $normalized);
            }
        });
    }

    /**
     * Accesors.
     */
    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => preg_match("/https/", $value) ? $value : "/storage/" . $value
        );
    }

    protected function emailVerifiedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? Carbon::parse($value)->format('d M Y') : null,
        );
    }

    protected function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    protected function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    /*
     * Relationships
     */

    public function stores()
    {
        return $this->hasMany(Store::class);
    }

    public function userStores()
    {
        return $this->hasMany(UserStore::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    /**
     * Orders the user placed as a customer, while signed in.
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Route notifications for the Vonage channel.
     *
     * @return string
     */
    public function routeNotificationForVonage()
    {
        return $this->phone;
    }

    /**
     * The platform owner: anyone with the "Super Admin" role, or the
     * configured admin email (the account the scheduled jobs report to).
     */
    public function isSuperAdmin(): bool
    {
        return $this->email === config('admin.email') || $this->hasRole('Super Admin');
    }

    /**
     * Determine whether this user may use the global data scope in the
     * current portal. The admin portal always shows the user's own
     * stores and the customer portal their own orders and tickets, even
     * to the Super Admin.
     */
    public function isSuperAdminForPortal(?string $portal = null): bool
    {
        $portal ??= request()->header("X-Portal");

        return $this->isSuperAdmin() && ! in_array($portal, ["admin", "customer"], true);
    }

    /**
     * Whether the user owns a store or is staff on one.
     */
    public function managesStore(): bool
    {
        return $this->stores()->exists()
            || $this->userStores()->exists();
    }

    /*
     * Notification preferences
     */

    /**
     * Owns a store or works in one, so the store (admin) notifications
     * are theirs; everyone else gets the customer ones.
     */
    public function managesAStore(): bool
    {
        return $this->stores()->exists() || $this->userStores()->exists();
    }

    /**
     * The categories on this user's settings page: their portal's only.
     *
     * @return array<int, NotificationCategory>
     */
    public function notificationCategories(): array
    {
        $portal = $this->managesAStore() ? 'admin' : 'customer';

        return collect(NotificationCategory::cases())
            ->filter(fn (NotificationCategory $category) => $category->portal() === $portal)
            ->values()
            ->all();
    }

    /**
     * Whether each category arrives in the app, by push and by email,
     * keyed by category value then channel. Unsaved choices use the
     * category's defaults.
     *
     * @return array<string, array<string, bool>>
     */
    public function notificationPreferences(): array
    {
        $saved = $this->notification_preferences ?? [];

        return collect(NotificationCategory::cases())
            ->mapWithKeys(fn (NotificationCategory $category) => [
                $category->value => collect($category->defaults())
                    ->map(fn (bool $default, string $channel) => in_array($channel, $category->lockedChannels(), true)
                        || (bool) ($saved[$category->value][$channel] ?? $default))
                    ->all(),
            ])
            ->all();
    }

    public function wantsNotification(NotificationCategory $category, string $channel): bool
    {
        return $this->notificationPreferences()[$category->value][$channel] ?? false;
    }

    /**
     * Save the given channels, keyed by category value then channel, leaving
     * every other choice as it was.
     *
     * @param  array<string, array<string, bool>>  $preferences
     */
    public function updateNotificationPreferences(array $preferences): void
    {
        $this->notification_preferences = array_replace_recursive($this->notification_preferences ?? [], $preferences);
        $this->save();
    }

    /**
     * Turn a category's push notifications off, from the "Turn off" button
     * on one of them.
     */
    public function turnOffPush(NotificationCategory $category): void
    {
        $this->updateNotificationPreferences([$category->value => ['push' => false]]);
    }

    /**
     * Turn a category's emails off, from a signed unsubscribe link.
     */
    public function unsubscribeFrom(NotificationCategory $category): void
    {
        $this->updateNotificationPreferences([$category->value => ['email' => false]]);
    }

    /**
     * A signed, no-login-required link that turns the given category's
     * emails off, embedded in every email of that category.
     */
    public function unsubscribeUrlFor(NotificationCategory $category): string
    {
        return URL::signedRoute('unsubscribe.show', [
            'user' => $this->getKey(),
            'category' => $category->value,
        ]);
    }
}
