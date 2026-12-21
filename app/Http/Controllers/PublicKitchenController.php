<?php

namespace App\Http\Controllers;

use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Services\OrderService;
use App\Models\Kitchen;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * What customers see without an account: every kitchen, a kitchen's menu,
 * placing an order, and following it by its id.
 */
class PublicKitchenController extends Controller
{
    public function __construct(protected OrderService $service)
    {
        //
    }

    /**
     * Every kitchen, open ones (by their switch and hours) first, filtered by `search` (name or
     * location), with how many dishes each has available.
     */
    public function index(Request $request): Response
    {
        $kitchens = Kitchen::query()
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
            ->sortByDesc(fn (Kitchen $kitchen) => $kitchen->isOpenNow())
            ->values()
            ->map(fn (Kitchen $kitchen) => [
                "id" => $kitchen->id,
                "name" => $kitchen->name,
                "location" => $kitchen->location,
                "description" => $kitchen->description,
                "deliveryFee" => (float) $kitchen->delivery_fee,
                "offersDelivery" => $kitchen->offers_delivery,
                "offersPickup" => $kitchen->offers_pickup,
                "isOpen" => $kitchen->isOpenNow(),
                "opensAt" => $kitchen->opensAt()?->toIso8601String(),
                "itemsCount" => (int) $kitchen->available_items_count,
            ]);

        return response(["data" => $kitchens], 200);
    }

    /**
     * The kitchen and what's available on its menu, by category. Linked by
     * id (or the slug older links carry).
     */
    public function show(string $kitchen): Response
    {
        $kitchen = Kitchen::findForCustomers($kitchen);

        // The owner's order: categories as arranged (switched-off ones
        // left out), a category's own items before its subcategories, then
        // the items without a category.
        $menuItems = $kitchen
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
                "id" => $kitchen->id,
                "name" => $kitchen->name,
                "location" => $kitchen->location,
                "phone" => $kitchen->phone,
                "description" => $kitchen->description,
                "deliveryFee" => (float) $kitchen->delivery_fee,
                "offersDelivery" => $kitchen->offers_delivery,
                "offersPickup" => $kitchen->offers_pickup,
                // The platform's, on every order: flat or a percentage of the
                // dishes, shown above the total.
                "serviceFee" => Order::serviceFeeRule(),
                "isOpen" => $kitchen->isOpenNow(),
                "opensAt" => $kitchen->opensAt()?->toIso8601String(),
                "openingHours" => $kitchen->opening_hours,
                "menuItems" => $menuItems,
            ],
        ], 200);
    }

    /**
     * Place a signed-in customer's order. The response carries the order's
     * id, which is the customer's link to follow it; it's in their customer
     * portal too.
     */
    public function storeOrder(StoreOrderRequest $request, string $kitchen): Response
    {
        $order = $this->service->place($request->kitchen(), $request->validated(), $request->user());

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
            ->with(["orderItems", "kitchen"])
            ->findOrFail($id);

        return response(["data" => $this->orderData($order)], 200);
    }

    /**
     * What the customer sees of their order: never the kitchen's other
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
            "kitchen" => [
                "id" => $order->kitchen->id,
                "name" => $order->kitchen->name,
                "phone" => $order->kitchen->phone,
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
