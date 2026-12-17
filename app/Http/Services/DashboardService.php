<?php

namespace App\Http\Services;

use App\Models\Kitchen;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardService extends Service
{
    /**
     * Today's orders and sales, the open queue by status, the last 7 days
     * of sales and the best sellers of the last 30 days, across the
     * kitchens the user manages (or just `$kitchenId`).
     *
     * @return array<string, mixed>
     */
    public function index(User $user, ?string $kitchenId = null): array
    {
        $orders = fn (): Builder => Order::query()
            ->accessibleBy($user)
            ->when(
                $kitchenId && $kitchenId !== "All",
                fn (Builder $query) => $query->where("kitchen_id", $kitchenId)
            );

        $today = CarbonImmutable::today();

        $sales = fn (): Builder => $orders()
            ->where("status", "!=", Order::CANCELLED);

        return [
            "kitchensCount" => Kitchen::query()
                ->accessibleBy($user)
                ->count(),
            "ordersToday" => $orders()
                ->whereDate("created_at", $today)
                ->count(),
            "salesToday" => (float) $sales()
                ->whereDate("created_at", $today)
                ->sum("total"),
            "unpaidDelivered" => (float) $orders()
                ->where("status", Order::DELIVERED)
                ->whereNull("paid_at")
                ->sum("total"),
            "openOrders" => collect(Order::OPEN_STATUSES)
                ->mapWithKeys(fn (string $status) => [$status => 0])
                ->merge($orders()
                    ->open()
                    ->groupBy("status")
                    ->selectRaw("status, COUNT(*) as total")
                    ->pluck("total", "status")
                    ->map(fn ($total) => (int) $total)),
            "salesByDay" => $this->salesByDay($sales(), $today),
            "topItems" => OrderItem::query()
                ->whereIn("order_id", $sales()
                    ->where("created_at", ">=", $today->subDays(29))
                    ->select("orders.id"))
                ->groupBy("name")
                ->selectRaw("name, SUM(quantity) as quantity, SUM(subtotal) as sales")
                ->orderByDesc("quantity")
                ->limit(5)
                ->get()
                ->map(fn (OrderItem $item) => [
                    "name" => $item->name,
                    "quantity" => (int) $item->quantity,
                    "sales" => (float) $item->sales,
                ]),
        ];
    }

    /**
     * Platform-wide numbers for the super admin.
     *
     * @return array<string, mixed>
     */
    public function platform(): array
    {
        $today = CarbonImmutable::today();

        return [
            "usersCount" => User::query()
                ->count(),
            "kitchensCount" => Kitchen::query()
                ->count(),
            "openKitchensCount" => Kitchen::query()
                ->where("is_open", true)
                ->get(["id", "is_open", "opening_hours"])
                ->filter(fn (Kitchen $kitchen) => $kitchen->isOpenNow())
                ->count(),
            "ordersToday" => Order::query()
                ->whereDate("created_at", $today)
                ->count(),
            "salesToday" => (float) Order::query()
                ->where("status", "!=", Order::CANCELLED)
                ->whereDate("created_at", $today)
                ->sum("total"),
            "salesByDay" => $this->salesByDay(
                Order::query()
                    ->where("status", "!=", Order::CANCELLED),
                $today
            ),
            "newUsers" => User::query()
                ->latest()
                ->limit(5)
                ->get(["id", "name", "email", "created_at"])
                ->map(fn (User $user) => [
                    "id" => $user->id,
                    "name" => $user->name,
                    "email" => $user->email,
                    "createdAt" => $user->created_at,
                ]),
        ];
    }

    /**
     * The last 7 days (oldest first), with days without orders as 0.
     *
     * @param  Builder<Order>  $orders
     * @return array<int, array{date: string, orders: int, sales: float}>
     */
    protected function salesByDay(Builder $orders, CarbonImmutable $today): array
    {
        $totals = $orders
            ->where("created_at", ">=", $today->subDays(6))
            ->groupBy(DB::raw("DATE(created_at)"))
            ->selectRaw("DATE(created_at) as day, COUNT(*) as orders, SUM(total) as sales")
            ->get()
            ->keyBy("day");

        return collect(range(6, 0))
            ->map(fn (int $daysAgo) => $today->subDays($daysAgo))
            ->map(fn (CarbonImmutable $day) => [
                "date" => $day->toDateString(),
                "orders" => (int) ($totals[$day->toDateString()]->orders ?? 0),
                "sales" => (float) ($totals[$day->toDateString()]->sales ?? 0),
            ])
            ->all();
    }
}
