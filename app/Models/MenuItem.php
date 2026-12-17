<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table's defaults, so an item that was just created has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        "is_available" => true,
    ];

    protected $casts = [
        "price" => "float",
        "position" => "integer",
        "is_available" => "boolean",
        "image_credit" => "array",
    ];

    /**
     * The name an order line gets: "Rice · Beef" for Beef in the Rice
     * subcategory, so the kitchen knows what it comes with.
     */
    public function orderName(): string
    {
        return $this->menuCategory?->parent_id
            ? $this->menuCategory->name . " · " . $this->name
            : $this->name;
    }

    /**
     * Where the photo is served from, or null without one: our storage for
     * an upload, Unsplash for a photo picked from there.
     */
    public function imageUrl(): ?string
    {
        return match (true) {
            ! $this->image => null,
            $this->hasStoredImage() => "/storage/" . $this->image,
            default => $this->image,
        };
    }

    /**
     * Whether the photo is a file we keep (an upload), not a link.
     */
    public function hasStoredImage(): bool
    {
        return $this->image && ! str($this->image)->startsWith("https://");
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

    public function kitchen()
    {
        return $this->belongsTo(Kitchen::class);
    }

    public function menuCategory()
    {
        return $this->belongsTo(MenuCategory::class);
    }

    /*
     * Scopes
     */

    /**
     * Items on the kitchens the user owns or is staff on (every item for the
     * Super Admin).
     *
     * @param  Builder<MenuItem>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        $query->whereIn("menu_items.kitchen_id", Kitchen::query()
            ->accessibleBy($user)
            ->select("kitchens.id"));
    }

    /**
     * Items customers can order right now: switched on, and not in a
     * category that's switched off.
     *
     * @param  Builder<MenuItem>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query
            ->where("menu_items.is_available", true)
            ->where(fn (Builder $query) => $query
                ->whereNull("menu_items.menu_category_id")
                ->orWhereHas("menuCategory", fn (Builder $query) => $query->available()));
    }
}
