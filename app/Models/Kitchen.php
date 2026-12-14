<?php

namespace App\Models;

use Carbon\Carbon;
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
        "is_open" => true,
    ];

    protected $casts = [
        "delivery_fee" => "float",
        "is_open" => "boolean",
    ];

    protected static function booted(): void
    {
        static::creating(function(Kitchen $kitchen) {
            $kitchen->slug ??= static::uniqueSlug($kitchen->name);
        });
    }

    /**
     * Accesors.
     */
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

        $query->where(function(Builder $query) use ($user): void {
            $query
                ->where("kitchens.user_id", $user->id)
                ->orWhereIn("kitchens.id", UserKitchen::query()
                    ->select("kitchen_id")
                    ->where("user_id", $user->id));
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
    public static function uniqueSlug(string $name, ?string $ignoreId = null): string
    {
        $base = Str::of($name)
            ->slug()
            ->whenEmpty(fn () => Str::of("kitchen"))
            ->limit(60, "")
            ->toString();

        $taken = static::query()
            ->where(fn (Builder $query) => $query
                ->where("slug", $base)
                ->orWhere("slug", "LIKE", "{$base}-%"))
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->pluck("slug");

        if (! $taken->contains($base)) {
            return $base;
        }

        return collect(range(2, $taken->count() + 2))
            ->map(fn (int $suffix) => "{$base}-{$suffix}")
            ->first(fn (string $slug) => ! $taken->contains($slug));
    }
}
