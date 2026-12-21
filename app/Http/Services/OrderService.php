<?php

namespace App\Http\Services;

use App\Events\OrderCreatedEvent;
use App\Events\OrderStatusUpdatedEvent;
use App\Http\Resources\OrderResource;
use App\Models\Kitchen;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class OrderService extends Service
{
    /**
     * Orders on the kitchens the user manages, newest first, filtered by
     * `kitchenId`, `status` ("open" for everything still to do, or a
     * comma separated list), `search` (customer, phone, house or number),
     * `date` (Y-m-d, when placed) and `deliveredOn` (Y-m-d, when
     * delivered). Each order comes with who handled each step.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $statuses = str($request->input("status"))
            ->explode(",")
            ->filter();

        $orders = Order::query()
            ->accessibleBy($request->user())
            ->with(["orderItems", "kitchen:id,name", ...Order::STEP_USERS])
            ->when(
                $request->filled("kitchenId") && $request->input("kitchenId") !== "All",
                fn (Builder $query) => $query->where("kitchen_id", $request->input("kitchenId"))
            )
            ->when(
                $statuses->contains("open"),
                fn (Builder $query) => $query->open(),
                fn (Builder $query) => $query->when(
                    $statuses->isNotEmpty(),
                    fn (Builder $query) => $query->whereIn("status", $statuses)
                )
            )
            ->when(
                $request->filled("search"),
                fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where("customer_name", "LIKE", "%" . $request->input("search") . "%")
                    ->orWhere("customer_phone", "LIKE", "%" . $request->input("search") . "%")
                    ->orWhere("house_number", "LIKE", "%" . $request->input("search") . "%")
                    ->orWhere("number", ltrim((string) $request->input("search"), "#0")))
            )
            ->when(
                $request->filled("date"),
                fn (Builder $query) => $query->whereDate("created_at", $request->date("date"))
            )
            ->when(
                $request->filled("deliveredOn"),
                fn (Builder $query) => $query->deliveredOn($request->date("deliveredOn"))
            )
            ->orderByDesc("created_at")
            ->paginate(min(max($request->integer("perPage", 20), 1), 100))
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    /**
     * Move the order to the next status (the request has checked the
     * move is allowed), stamp the step with when and by whom, and tell the
     * customer and the kitchen's screens.
     * Delivered orders paid in cash or M-Pesa count as paid unless the
     * kitchen already marked them.
     *
     * @return array{0: bool, 1: string, 2: Order}
     */
    public function updateStatus(Order $order, string $status, User $user): array
    {
        $order->status = $status;
        $order->stampStep($status, $user);

        if ($status === Order::DELIVERED && ! $order->paid_at) {
            $order->paid_at = now();
            $order->paid_by = $user->id;
        }

        $saved = $order->save();

        OrderStatusUpdatedEvent::dispatch($order);

        $message = str($status)
            ->replace("_", " ")
            ->ucfirst()
            ->prepend("Order ", $order->reference(), ": ")
            ->toString();

        return [$saved, $message, $order];
    }

    /**
     * Mark the order paid (or not paid, to undo a mistake) and note who did.
     * Only the last person to mark it paid is kept.
     *
     * @return array{0: bool, 1: string, 2: Order}
     */
    public function updatePayment(Order $order, bool $paid, User $user, ?string $paymentMethod = null): array
    {
        $order->paid_at = $paid ? ($order->paid_at ?? now()) : null;
        $order->paid_by = $paid ? $user->id : null;
        $order->payment_method = $paymentMethod ?? $order->payment_method;

        $saved = $order->save();

        $message = "Order " . $order->reference() . ($paid ? " Marked Paid" : " Marked Not Paid");

        return [$saved, $message, $order];
    }

    /**
     * Place a customer's order: copy each item's name (with its
     * subcategory, MenuItem::orderName()) and price from the
     * menu, add the kitchen's delivery fee (delivery only, not pickup) and
     * the platform's service fee, and number it after the kitchen's last
     * order. The request has checked the kitchen is open
     * and every item is on its menu and available. The order is linked to
     * the customer so it shows in their customer portal.
     *
     * The customer's name and email come from their account, and their phone
     * from their profile unless they gave one.
     *
     * @param  array{customerPhone?: ?string, fulfilment: string, houseNumber?: string, notes?: ?string, paymentMethod: string, items: array<int, array{menuItemId: string, quantity: int}>}  $data
     */
    public function place(Kitchen $kitchen, array $data, User $customer): Order
    {
        $order = DB::transaction(function() use ($kitchen, $data, $customer): Order {
            $menuItems = MenuItem::query()
                ->with("menuCategory:id,parent_id,name")
                ->where("kitchen_id", $kitchen->id)
                ->whereIn("id", collect($data["items"])->pluck("menuItemId"))
                ->get()
                ->keyBy("id");

            $lines = collect($data["items"])
                ->map(fn (array $item): array => [
                    "menu_item_id" => $item["menuItemId"],
                    "name" => $menuItems[$item["menuItemId"]]->orderName(),
                    "price" => (float) $menuItems[$item["menuItemId"]]->price,
                    "quantity" => (int) $item["quantity"],
                    "subtotal" => round($menuItems[$item["menuItemId"]]->price * $item["quantity"], 2),
                ]);

            // Lock the kitchen's orders so two customers ordering at once
            // don't get the same number.
            $lastNumber = Order::query()
                ->where("kitchen_id", $kitchen->id)
                ->lockForUpdate()
                ->max("number");

            $order = new Order;
            $order->kitchen_id = $kitchen->id;
            $order->user_id = $customer->id;
            $order->number = ($lastNumber ?? 0) + 1;
            $order->customer_name = $customer->name;
            $order->customer_phone = ($data["customerPhone"] ?? null) ?: $customer->phone;
            $order->customer_email = $customer->email;
            $order->fulfilment = $data["fulfilment"];
            $order->house_number = $order->fulfilment === Order::DELIVERY ? $data["houseNumber"] : null;
            $order->notes = $data["notes"] ?? null;
            $order->payment_method = $data["paymentMethod"];
            $order->status = Order::PENDING;
            $order->subtotal = round($lines->sum("subtotal"), 2);
            $order->delivery_fee = $order->fulfilment === Order::DELIVERY ? (float) $kitchen->delivery_fee : 0;
            $order->service_fee = Order::serviceFeeFor($order->subtotal);
            $order->total = round($order->subtotal + $order->delivery_fee + $order->service_fee, 2);
            // Placed under the terms the customer agreed to on sign up (or
            // just now, on an account that never had).
            $order->terms_accepted_at = now();
            $order->save();

            $order
                ->orderItems()
                ->createMany($lines);

            // Asked for at checkout because the profile had none: keep it
            // there so they aren't asked again.
            if (! $customer->phone) {
                $customer
                    ->forceFill(["phone" => $order->customer_phone])
                    ->save();
            }

            // Accepted on this order, so never asked again.
            if (! $customer->terms_accepted_at) {
                $customer
                    ->forceFill(["terms_accepted_at" => now()])
                    ->save();
            }

            return $order;
        });

        OrderCreatedEvent::dispatch($order);

        return $order->load(["orderItems", "kitchen"]);
    }
}
