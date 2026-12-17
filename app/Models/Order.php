<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory, HasUuids;

    public const PENDING = "pending";

    public const PREPARING = "preparing";

    public const OUT_FOR_DELIVERY = "out_for_delivery";

    public const DELIVERED = "delivered";

    public const CANCELLED = "cancelled";

    /**
     * Every status, in the order an order moves through them.
     *
     * @var array<int, string>
     */
    public const STATUSES = [
        self::PENDING,
        self::PREPARING,
        self::OUT_FOR_DELIVERY,
        self::DELIVERED,
        self::CANCELLED,
    ];

    /**
     * The statuses an order can move to from each status. Delivered and
     * cancelled orders are done.
     *
     * @var array<string, array<int, string>>
     */
    public const TRANSITIONS = [
        self::PENDING => [self::PREPARING, self::CANCELLED],
        self::PREPARING => [self::OUT_FOR_DELIVERY, self::CANCELLED],
        self::OUT_FOR_DELIVERY => [self::DELIVERED],
        self::DELIVERED => [],
        self::CANCELLED => [],
    ];

    /**
     * Orders the kitchen still has to deal with.
     *
     * @var array<int, string>
     */
    public const OPEN_STATUSES = [self::PENDING, self::PREPARING, self::OUT_FOR_DELIVERY];

    /**
     * How a customer pays on delivery.
     *
     * @var array<int, string>
     */
    public const PAYMENT_METHODS = ["cash", "mpesa"];

    protected $casts = [
        "subtotal" => "float",
        "delivery_fee" => "float",
        "total" => "float",
        "paid_at" => "datetime",
        "terms_accepted_at" => "datetime",
    ];

    /*
     * Relationships
     */

    public function kitchen()
    {
        return $this->belongsTo(Kitchen::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /*
     * Scopes
     */

    /**
     * Orders on the kitchens the user owns or is staff on (every order for
     * the Super Admin).
     *
     * @param  Builder<Order>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        $query->whereIn("orders.kitchen_id", Kitchen::query()
            ->accessibleBy($user)
            ->select("kitchens.id"));
    }

    /**
     * Orders the user placed while signed in: what the customer portal shows.
     *
     * @param  Builder<Order>  $query
     */
    public function scopePlacedBy(Builder $query, User $user): void
    {
        $query->where("orders.user_id", $user->id);
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn("status", self::OPEN_STATUSES);
    }

    /*
     * Custom functions
     */

    /**
     * Whether the order may move to the given status from where it is now.
     */
    public function canMoveTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * "#0007": the kitchen's own running number.
     */
    public function reference(): string
    {
        return "#" . str_pad((string) $this->number, 4, "0", STR_PAD_LEFT);
    }

    /**
     * Where the customer follows the order: no login, the order's UUID is
     * the key.
     */
    public function trackingUrl(): string
    {
        return url("/orders/{$this->id}");
    }
}
