<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Kitchen extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table's defaults, so a kitchen that was just created has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        "delivery_fee" => 0,
        "offers_delivery" => true,
        "offers_pickup" => false,
        "is_open" => true,
    ];

    protected $casts = [
        "delivery_fee" => "float",
        "offers_delivery" => "boolean",
        "offers_pickup" => "boolean",
        "is_open" => "boolean",
        "opening_hours" => "array",
    ];

    /**
     * The days opening_hours is keyed by, Monday first.
     *
     * @var array<int, string>
     */
    public const DAYS = ["mon", "tue", "wed", "thu", "fri", "sat", "sun"];

    protected static function booted(): void
    {
        static::creating(function (Kitchen $kitchen) {
            $kitchen->slug ??= static::uniqueSlug($kitchen->name);
        });
    }

    /**
     * Accesors.
     */
    protected function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    protected function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    /*
     * Relationships
     */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function userKitchens()
    {
        return $this->hasMany(UserKitchen::class);
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class);
    }

    /**
     * Every category, subcategories included.
     */
    public function menuCategories()
    {
        return $this->hasMany(MenuCategory::class)
            ->orderBy("position");
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /*
     * Access
     */

    /**
     * Limit the query to the kitchens the user may see: the ones they own
     * or are staff on (user_kitchens), or every kitchen for the Super
     * Admin.
     *
     * @param  Builder<Kitchen>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        if ($user->isSuperAdminForPortal()) {
            return;
        }

        $userKitchenIds = UserKitchen::query()
            ->select("kitchen_id")
            ->where("user_id", $user->id);

        $query->where(function (Builder $query) use ($user, $userKitchenIds): void {
            $query
                ->where("kitchens.user_id", $user->id)
                ->orWhereIn("kitchens.id", $userKitchenIds);
        });
    }

    /**
     * Whether the user owns the kitchen or is staff on it.
     */
    public function isManagedBy(User $user): bool
    {
        return $this->user_id === $user->id
            || $this->userKitchens()
            ->where("user_id", $user->id)
            ->exists();
    }

    /*
     * Custom functions
     */

    /**
     * "mama-oliech", or "mama-oliech-2" when that's taken. Customers reach
     * the kitchen's menu at /kitchens/{slug}.
     */
    /**
     * Whether customers can order now: taking orders is switched on, and
     * it's within today's hours (or last night's, when they run past
     * midnight). Without set hours, the switch alone decides.
     */
    /**
     * How customers can get their orders from this kitchen: Order::DELIVERY,
     * Order::PICKUP or both.
     *
     * @return array<int, string>
     */
    public function fulfilments(): array
    {
        return collect([
            Order::DELIVERY => $this->offers_delivery,
            Order::PICKUP => $this->offers_pickup,
        ])
            ->filter()
            ->keys()
            ->all();
    }

    public function isOpenNow(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $this->is_open && ($this->opening_hours === null || $this->withinHours($at));
    }

    /**
     * When it next opens by its hours, for "Opens Tue 08:00". Null when it
     * has no set hours or no working days, or is switched off.
     */
    public function opensAt(?CarbonInterface $at = null): ?CarbonInterface
    {
        $at ??= now();

        if (! $this->is_open || $this->opening_hours === null) {
            return null;
        }

        return collect(range(0, 7))
            ->map(fn(int $offset) => $at->copy()->startOfDay()->addDays($offset))
            ->map(fn(CarbonInterface $day) => ($hours = $this->hoursOn($day))
                ? $day->copy()->setTimeFromTimeString($hours["open"])
                : null)
            ->filter(fn(?CarbonInterface $opening) => $opening?->greaterThan($at))
            ->first();
    }

    /**
     * The day's hours, or null for a day off.
     *
     * @return array{open: string, close: string}|null
     */
    public function hoursOn(CarbonInterface $day): ?array
    {
        return $this->opening_hours[self::DAYS[$day->dayOfWeekIso - 1]] ?? null;
    }

    protected function withinHours(CarbonInterface $at): bool
    {
        $time = $at->format("H:i");
        $today = $this->hoursOn($at);
        $yesterday = $this->hoursOn($at->copy()->subDay());

        $openToday = $today && ($today["close"] > $today["open"]
            ? $time >= $today["open"] && $time < $today["close"]
            : $time >= $today["open"]);

        // Last night's hours that run past midnight.
        $openFromYesterday = $yesterday
            && $yesterday["close"] <= $yesterday["open"]
            && $time < $yesterday["close"];

        return $openToday || $openFromYesterday;
    }

    /**
     * The kitchen a customer link points at: its id, or its slug for links
     * shared before kitchens were linked by id.
     */
    public static function findForCustomers(string $key): self
    {
        return static::query()
            ->whereKey($key)
            ->orWhere("slug", $key)
            ->firstOrFail();
    }

    public static function uniqueSlug(string $name, ?string $ignoreId = null): string
    {
        $base = Str::of($name)
            ->slug()
            ->whenEmpty(fn() => Str::of("kitchen"))
            ->limit(60, "")
            ->toString();

        $taken = static::query()
            ->where(fn(Builder $query) => $query
                ->where("slug", $base)
                ->orWhere("slug", "LIKE", "{$base}-%"))
            ->when($ignoreId, fn(Builder $query) => $query->whereKeyNot($ignoreId))
            ->pluck("slug");

        if (! $taken->contains($base)) {
            return $base;
        }

        return collect(range(2, $taken->count() + 2))
            ->map(fn(int $suffix) => "{$base}-{$suffix}")
            ->first(fn(string $slug) => ! $taken->contains($slug));
    }
}
