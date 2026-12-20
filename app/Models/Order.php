<?php

namespace App\Models;

use Carbon\CarbonInterface;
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

    public const DELIVERY = "delivery";

    public const PICKUP = "pickup";

    /**
     * How the customer gets the order: brought to their house, or collected
     * from the kitchen. Each kitchen offers one or both (Kitchen::fulfilments()).
     *
     * @var array<int, string>
     */
    public const FULFILMENTS = [self::DELIVERY, self::PICKUP];

    /**
     * The settings holding the platform's service fee, added to every order
     * and set by the super admin: a flat amount (KES) or a percentage of the
     * dishes' subtotal.
     */
    public const SERVICE_FEE_SETTING = "service_fee";

    public const SERVICE_FEE_TYPE_SETTING = "service_fee_type";

    public const SERVICE_FEE_FLAT = "flat";

    public const SERVICE_FEE_PERCENTAGE = "percentage";

    /**
     * The step each status stamps (`{step}_at`, `{step}_by`): picking an
     * order up starts preparing it, preparing ends when it's sent out or
     * ready to collect.
     *
     * @var array<string, string>
     */
    public const STATUS_STEPS = [
        self::PREPARING => "picked",
        self::OUT_FOR_DELIVERY => "prepared",
        self::DELIVERED => "delivered",
        self::CANCELLED => "cancelled",
    ];

    /**
     * The staff on each step, loaded with every order the kitchen sees.
     *
     * @var array<int, string>
     */
    public const STEP_USERS = [
        "pickedBy:id,name",
        "preparedBy:id,name",
        "deliveredBy:id,name",
        "cancelledBy:id,name",
        "paidBy:id,name",
    ];

    protected $casts = [
        "subtotal" => "float",
        "delivery_fee" => "float",
        "service_fee" => "float",
        "total" => "float",
        "paid_at" => "datetime",
        "picked_at" => "datetime",
        "prepared_at" => "datetime",
        "delivered_at" => "datetime",
        "cancelled_at" => "datetime",
        "terms_accepted_at" => "datetime",
    ];

    /**
     * How new orders' service fee is worked out now: flat (KES) or a
     * percentage, and the amount or rate, never below zero.
     *
     * @return array{type: string, value: float}
     */
    public static function serviceFeeRule(): array
    {
        return [
            "type" => Setting::valueOf(self::SERVICE_FEE_TYPE_SETTING) === self::SERVICE_FEE_PERCENTAGE
                ? self::SERVICE_FEE_PERCENTAGE
                : self::SERVICE_FEE_FLAT,
            "value" => max(0, round((float) Setting::valueOf(self::SERVICE_FEE_SETTING, 0), 2)),
        ];
    }

    /**
     * The service fee (KES) a new order with this subtotal pays now.
     */
    public static function serviceFeeFor(float $subtotal): float
    {
        $rule = self::serviceFeeRule();

        return $rule["type"] === self::SERVICE_FEE_PERCENTAGE
            ? round($subtotal * $rule["value"] / 100, 2)
            : $rule["value"];
    }

    /**
     * Collected from the kitchen rather than delivered.
     */
    public function isPickup(): bool
    {
        return $this->fulfilment === self::PICKUP;
    }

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

    public function pickedBy()
    {
        return $this->belongsTo(User::class, "picked_by");
    }

    public function preparedBy()
    {
        return $this->belongsTo(User::class, "prepared_by");
    }

    public function deliveredBy()
    {
        return $this->belongsTo(User::class, "delivered_by");
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, "cancelled_by");
    }

    public function paidBy()
    {
        return $this->belongsTo(User::class, "paid_by");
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
     * Orders delivered (or collected) on the given day.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeDeliveredOn(Builder $query, \DateTimeInterface $date): void
    {
        $query
            ->where("status", self::DELIVERED)
            ->whereDate("delivered_at", $date);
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
     * Stamp the step the status belongs to with when and by whom.
     */
    public function stampStep(string $status, User $user): void
    {
        $step = self::STATUS_STEPS[$status] ?? null;

        if ($step) {
            $this->{"{$step}_at"} = now();
            $this->{"{$step}_by"} = $user->id;
        }
    }

    /**
     * Who is handling the order at its current status: whoever moved it
     * there (nobody yet for a new order).
     */
    public function handler(): ?User
    {
        $step = self::STATUS_STEPS[$this->status] ?? null;

        return $step ? $this->{str($step)->append("By")->toString()} : null;
    }

    /**
     * Minutes between two of the order's times, if both happened.
     */
    public function minutesBetween(?CarbonInterface $from, ?CarbonInterface $to): ?int
    {
        return $from && $to
            ? (int) round($from->diffInMinutes($to))
            : null;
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
        return url("/customer/orders/{$this->id}");
    }
}
