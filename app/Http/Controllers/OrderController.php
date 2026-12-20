<?php

namespace App\Http\Controllers;

use App\Http\Requests\Orders\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Http\Services\OrderService;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The kitchen's side of orders: the queue, and moving orders along.
 * Customers place orders through PublicKitchenController.
 */
class OrderController extends Controller
{
    public function __construct(protected OrderService $service)
    {
        //
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            "date" => ["nullable", "date_format:Y-m-d"],
            "deliveredOn" => ["nullable", "date_format:Y-m-d"],
        ]);

        return $this->service->index($request);
    }

    public function show(string $id): OrderResource
    {
        $order = Order::query()
            ->with(["orderItems", "kitchen", ...Order::STEP_USERS])
            ->findOrFail($id);

        Gate::authorize("view", $order);

        return new OrderResource($order);
    }

    /**
     * Move the order to its next status, or mark it paid or not paid.
     */
    public function update(UpdateOrderRequest $request, string $id): Response
    {
        $order = $request->order();

        [$saved, $message, $order] = $request->filled("status")
            ? $this->service->updateStatus($order, $request->input("status"), $request->user())
            : $this->service->updatePayment($order, $request->boolean("paid"), $request->user(), $request->input("paymentMethod"));

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new OrderResource($order->load(["orderItems", ...Order::STEP_USERS])),
        ], 200);
    }
}
