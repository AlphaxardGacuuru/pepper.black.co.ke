<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One line on an order. The name and price are copied from the menu item
 * when ordering, so later menu changes don't rewrite past orders.
 */
class OrderItem extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        "menu_item_id",
        "name",
        "price",
        "quantity",
        "subtotal",
    ];

    protected $casts = [
        "price" => "float",
        "quantity" => "integer",
        "subtotal" => "float",
    ];

    /*
     * Relationships
     */

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }
}
