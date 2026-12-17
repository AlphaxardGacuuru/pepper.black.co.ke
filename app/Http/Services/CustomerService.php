<?php

namespace App\Http\Services;

use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The customer portal: the orders a user placed while signed in.
 */
class CustomerService extends Service
{
    /**
     * How many orders the customer has placed, how many are still on their
     * way, what they've spent (cancelled orders don't count) and their
     * latest orders.
     *
     * @return array<string, mixed>
     */
    public function dashboard(User $user): array
    {
        $orders = fn (): Builder => Order::query()
            ->placedBy($user);

        return [
            "ordersCount" => $orders()
                ->count(),
            "openOrdersCount" => $orders()
                ->open()
                ->count(),
            "totalSpent" => (float) $orders()
                ->where("status", "!=", Order::CANCELLED)
                ->sum("total"),
            "recentOrders" => OrderResource::collection($orders()
                ->with(["orderItems", "kitchen:id,name"])
                ->orderByDesc("created_at")
                ->limit(5)
                ->get()),
        ];
    }

    /**
     * The customer's orders, newest first, filtered by `status` ("open"
     * for everything still on its way, or a comma separated list).
     */
    public function orders(Request $request): AnonymousResourceCollection
    {
        $statuses = str($request->input("status"))
            ->explode(",")
            ->filter();

        $orders = Order::query()
            ->placedBy($request->user())
            ->with(["orderItems", "kitchen:id,name"])
            ->when(
                $statuses->contains("open"),
                fn (Builder $query) => $query->open(),
                fn (Builder $query) => $query->when(
                    $statuses->isNotEmpty(),
                    fn (Builder $query) => $query->whereIn("status", $statuses)
                )
            )
            ->orderByDesc("created_at")
            ->paginate(min(max($request->integer("perPage", 20), 1), 100))
            ->withQueryString();

        return OrderResource::collection($orders);
    }
}
