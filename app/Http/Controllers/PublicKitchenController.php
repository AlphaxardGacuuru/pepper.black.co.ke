<?php

namespace App\Http\Controllers;

use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Services\OrderService;
use App\Models\Kitchen;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Response;

/**
 * What customers see without an account: a kitchen's menu, placing an
 * order, and following it by its id.
 */
class PublicKitchenController extends Controller
{
    public function __construct(protected OrderService $service)
    {
        //
    }

    /**
     * The kitchen and what's available on its menu, by category.
     */
    public function show(string $slug): Response
    {
        $kitchen = Kitchen::query()
            ->where("slug", $slug)
            ->firstOrFail();

        $menuItems = $kitchen
            ->menuItems()
            ->available()
            ->orderBy("category")
            ->orderBy("name")
            ->get()
            ->map(fn (MenuItem $menuItem) => [
                "id" => $menuItem->id,
                "name" => $menuItem->name,
                "category" => $menuItem->category,
                "description" => $menuItem->description,
                "price" => (float) $menuItem->price,
            ]);

        return response([
            "data" => [
                "name" => $kitchen->name,
                "slug" => $kitchen->slug,
                "location" => $kitchen->location,
                "phone" => $kitchen->phone,
                "description" => $kitchen->description,
                "deliveryFee" => (float) $kitchen->delivery_fee,
                "isOpen" => (bool) $kitchen->is_open,
                "menuItems" => $menuItems,
            ],
        ], 200);
    }

    /**
     * Place an order. The response carries the order's id, which is the
     * customer's link to follow it.
     */
    public function storeOrder(StoreOrderRequest $request, string $slug): Response
    {
        $order = $this->service->place($request->kitchen(), $request->validated());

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
        return [
            "id" => $order->id,
            "reference" => $order->reference(),
            "status" => $order->status,
            "customerName" => $order->customer_name,
            "houseNumber" => $order->house_number,
            "notes" => $order->notes,
            "paymentMethod" => $order->payment_method,
            "isPaid" => (bool) $order->paid_at,
            "subtotal" => (float) $order->subtotal,
            "deliveryFee" => (float) $order->delivery_fee,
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
            "kitchen" => [
                "name" => $order->kitchen->name,
                "slug" => $order->kitchen->slug,
                "phone" => $order->kitchen->phone,
            ],
            "createdAt" => $order->created_at?->toDateTimeString(),
            "updatedAt" => $order->updated_at?->toDateTimeString(),
        ];
    }
}
