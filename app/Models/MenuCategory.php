<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A heading on a kitchen's menu (Meals, Snacks, Drinks), or a subcategory
 * under one (Main course → Rice), one level deep. Switching one off hides
 * every item in it, and in its subcategories.
 */
class MenuCategory extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table's defaults, so a category that was just created has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        "position" => 0,
        "is_available" => true,
    ];

    protected $casts = [
        "position" => "integer",
        "is_available" => "boolean",
    ];

    /*
     * Relationships
     */

    public function kitchen()
    {
        return $this->belongsTo(Kitchen::class);
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class)
            ->orderBy("position");
    }

    public function parent()
    {
        return $this->belongsTo(MenuCategory::class, "parent_id");
    }

    public function subcategories()
    {
        return $this->hasMany(MenuCategory::class, "parent_id")
            ->orderBy("position");
    }

    /*
     * Scopes
     */

    /**
     * Categories on the kitchens the user owns or is staff on (every
     * category for the Super Admin).
     *
     * @param  Builder<MenuCategory>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        $query->whereIn("menu_categories.kitchen_id", Kitchen::query()
            ->accessibleBy($user)
            ->select("kitchens.id"));
    }

    /**
     * Categories customers can see: switched on, and under a category
     * that's switched on.
     *
     * @param  Builder<MenuCategory>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query
            ->where("menu_categories.is_available", true)
            ->where(fn (Builder $query) => $query
                ->whereNull("menu_categories.parent_id")
                ->orWhereHas("parent", fn (Builder $query) => $query->where("is_available", true)));
    }

    /**
     * Headings at the top of the menu, not subcategories.
     *
     * @param  Builder<MenuCategory>  $query
     */
    public function scopeTopLevel(Builder $query): void
    {
        $query->whereNull("menu_categories.parent_id");
    }
}
