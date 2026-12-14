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
        "is_available" => "boolean",
    ];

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
     * Items customers can order right now.
     *
     * @param  Builder<MenuItem>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where("is_available", true);
    }
}
