<?php

namespace App\Models;

use App\Enums\EmailNotificationCategory;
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
        'settings' => 'object',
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

    public function kitchens()
    {
        return $this->hasMany(Kitchen::class);
    }

    public function userKitchens()
    {
        return $this->hasMany(UserKitchen::class);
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
     * kitchens and the customer portal their own orders and tickets, even
     * to the Super Admin.
     */
    public function isSuperAdminForPortal(?string $portal = null): bool
    {
        $portal ??= request()->header("X-Portal");

        return $this->isSuperAdmin() && ! in_array($portal, ["admin", "customer"], true);
    }

    /**
     * Whether the user owns a kitchen or is staff on one.
     */
    public function managesKitchen(): bool
    {
        return $this->kitchens()->exists()
            || $this->userKitchens()->exists();
    }

    /*
     * Email notification preferences
     */

    /**
     * Whether the user still wants emails of the given optional category.
     * A missing key means yes: everything is on until turned off.
     */
    public function wantsEmail(EmailNotificationCategory $category): bool
    {
        return (bool) ($this->settings?->{$category->settingsKey()} ?? true);
    }

    /**
     * The effective on/off value of every category this user can change,
     * keyed by settings key (super admin summaries only for the super admin).
     *
     * @return array<string, bool>
     */
    public function emailPreferences(): array
    {
        $isSuperAdmin = $this->isSuperAdmin();

        return collect(EmailNotificationCategory::cases())
            ->reject(fn (EmailNotificationCategory $category) => $category->isSuperAdminOnly() && ! $isSuperAdmin)
            ->mapWithKeys(fn (EmailNotificationCategory $category) => [
                $category->settingsKey() => $this->wantsEmail($category),
            ])
            ->all();
    }

    /**
     * Merge the given preference keys into users.settings, leaving every
     * other key (onboarding progress and so on) untouched.
     *
     * @param  array<string, bool>  $preferences
     */
    public function updateEmailPreferences(array $preferences): void
    {
        $this->settings = array_merge((array) ($this->settings ?? []), $preferences);
        $this->save();
    }

    /**
     * Turn a single category off, from a signed unsubscribe link.
     */
    public function unsubscribeFrom(EmailNotificationCategory $category): void
    {
        $this->updateEmailPreferences([$category->settingsKey() => false]);
    }

    /**
     * A signed, no-login-required link that turns the given category off,
     * embedded in every email of that category.
     */
    public function unsubscribeUrlFor(EmailNotificationCategory $category): string
    {
        return URL::signedRoute('unsubscribe.show', [
            'user' => $this->getKey(),
            'category' => $category->value,
        ]);
    }
}
