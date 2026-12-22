<?php

namespace App\Http\Controllers;

use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Services\OrderService;
use App\Models\Store;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * What customers see without an account: every store, a store's menu,
 * placing an order, and following it by its id.
 */
class PublicStoreController extends Controller
{
    public function __construct(protected OrderService $service)
    {
        //
    }

    /**
     * Every store, open ones (by their switch and hours) first, filtered by `search` (name or
     * location), with how many dishes each has available.
     */
    public function index(Request $request): Response
    {
        $stores = Store::query()
            ->withCount(["menuItems as available_items_count" => fn (Builder $query) => $query->available()])
            ->when(
                $request->filled("search"),
                fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where("name", "LIKE", "%" . $request->input("search") . "%")
                    ->orWhere("location", "LIKE", "%" . $request->input("search") . "%"))
            )
            ->orderBy("name")
            ->limit(200)
            ->get()
            ->sortByDesc(fn (Store $store) => $store->isOpenNow())
            ->values()
            ->map(fn (Store $store) => [
                "id" => $store->id,
                "name" => $store->name,
                "location" => $store->location,
                "description" => $store->description,
                "deliveryFee" => (float) $store->delivery_fee,
                "offersDelivery" => $store->offers_delivery,
                "offersPickup" => $store->offers_pickup,
                "isOpen" => $store->isOpenNow(),
                "opensAt" => $store->opensAt()?->toIso8601String(),
                "itemsCount" => (int) $store->available_items_count,
            ]);

        return response(["data" => $stores], 200);
    }

    /**
     * The store and what's available on its menu, by category. Linked by
     * id (or the slug older links carry).
     */
    public function show(string $store): Response
    {
        $store = Store::findForCustomers($store);

        // The owner's order: categories as arranged (switched-off ones
        // left out), a category's own items before its subcategories, then
        // the items without a category.
        $menuItems = $store
            ->menuItems()
            ->available()
            ->with("menuCategory.parent:id,name,position")
            ->get()
            ->sortBy(fn (MenuItem $menuItem) => [
                ($menuItem->menuCategory?->parent ?? $menuItem->menuCategory)?->position ?? PHP_INT_MAX,
                $menuItem->menuCategory?->parent ? $menuItem->menuCategory->position : -1,
                $menuItem->position,
            ])
            ->values()
            ->map(fn (MenuItem $menuItem) => [
                "id" => $menuItem->id,
                "name" => $menuItem->name,
                "category" => ($menuItem->menuCategory?->parent ?? $menuItem->menuCategory)?->name,
                "subcategory" => $menuItem->menuCategory?->parent ? $menuItem->menuCategory->name : null,
                "description" => $menuItem->description,
                "image" => $menuItem->imageUrl(),
                "imageCredit" => $menuItem->image_credit,
                "price" => (float) $menuItem->price,
            ]);

        return response([
            "data" => [
                "id" => $store->id,
                "name" => $store->name,
                "location" => $store->location,
                "phone" => $store->phone,
                "description" => $store->description,
                "deliveryFee" => (float) $store->delivery_fee,
                "offersDelivery" => $store->offers_delivery,
                "offersPickup" => $store->offers_pickup,
                // The platform's, on every order: flat or a percentage of the
                // dishes, shown above the total.
                "serviceFee" => Order::serviceFeeRule(),
                "isOpen" => $store->isOpenNow(),
                "opensAt" => $store->opensAt()?->toIso8601String(),
                "openingHours" => $store->opening_hours,
                "menuItems" => $menuItems,
            ],
        ], 200);
    }

    /**
     * Place a signed-in customer's order. The response carries the order's
     * id, which is the customer's link to follow it; it's in their customer
     * portal too.
     */
    public function storeOrder(StoreOrderRequest $request, string $store): Response
    {
        $order = $this->service->place($request->store(), $request->validated(), $request->user());

        return response([
            "status" => true,
            "message" => "Order " . $order->reference() . " Placed",
            "data" => $this->orderData($order),
        ], 201);
    }

    /**
     * An order's progress, for the customer's tracking page.
     */
    public function showOrder(string $id): Response
    {
        $order = Order::query()
            ->with(["orderItems", "store"])
            ->findOrFail($id);

        return response(["data" => $this->orderData($order)], 200);
    }

    /**
     * What the customer sees of their order: never the store's other
     * orders, and their own contact details only as they gave them.
     *
     * @return array<string, mixed>
     */
    protected function orderData(Order $order): array
    {
        $order->loadMissing(Order::STEP_USERS);

        return [
            "id" => $order->id,
            "reference" => $order->reference(),
            "status" => $order->status,
            "customerName" => $order->customer_name,
            "fulfilment" => $order->fulfilment,
            "houseNumber" => $order->house_number,
            "notes" => $order->notes,
            "paymentMethod" => $order->payment_method,
            "isPaid" => (bool) $order->paid_at,
            "subtotal" => (float) $order->subtotal,
            "deliveryFee" => (float) $order->delivery_fee,
            "serviceFee" => (float) $order->service_fee,
            "total" => (float) $order->total,
            "items" => $order
                ->orderItems
                ->map(fn (OrderItem $item) => [
                    "name" => $item->name,
                    "price" => (float) $item->price,
                    "quantity" => (int) $item->quantity,
                    "subtotal" => (float) $item->subtotal,
                ])
                ->values(),
            "steps" => $this->steps($order),
            "store" => [
                "id" => $order->store->id,
                "name" => $order->store->name,
                "phone" => $order->store->phone,
            ],
            "createdAt" => $order->created_at?->toDateTimeString(),
            "updatedAt" => $order->updated_at?->toDateTimeString(),
        ];
    }

    /**
     * When each status was reached and who moved the order there, keyed by
     * status. Anyone with the tracking link sees this, so staff show by
     * first name only.
     *
     * @return array<string, array{at: ?string, by: ?string}>
     */
    protected function steps(Order $order): array
    {
        return collect([
            Order::PENDING => [$order->created_at, $order->customer_name],
            Order::PREPARING => [$order->picked_at, $order->pickedBy?->name],
            Order::OUT_FOR_DELIVERY => [$order->prepared_at, $order->preparedBy?->name],
            Order::DELIVERED => [$order->delivered_at, $order->deliveredBy?->name],
            Order::CANCELLED => [$order->cancelled_at, $order->cancelledBy?->name],
        ])
            ->filter(fn (array $step) => $step[0] !== null)
            ->map(fn (array $step, string $status) => [
                "at" => $step[0]->toDateTimeString(),
                "by" => $status === Order::PENDING || $step[1] === null
                    ? $step[1]
                    : str($step[1])->before(" ")->toString(),
            ])
            ->all();
    }
}
