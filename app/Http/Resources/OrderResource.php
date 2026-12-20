<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array|Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            "id" => $this->id,
            "kitchenId" => $this->kitchen_id,
            "kitchenName" => $this->whenLoaded("kitchen", fn () => $this->kitchen?->name),
            "number" => $this->number,
            "reference" => $this->reference(),
            "customerName" => $this->customer_name,
            "customerPhone" => $this->customer_phone,
            "customerEmail" => $this->customer_email,
            "fulfilment" => $this->fulfilment,
            "houseNumber" => $this->house_number,
            "notes" => $this->notes,
            "status" => $this->status,
            "nextStatuses" => Order::TRANSITIONS[$this->status] ?? [],
            "paymentMethod" => $this->payment_method,
            "isPaid" => (bool) $this->paid_at,
            "paidAt" => $this->paid_at?->toDateTimeString(),
            "subtotal" => (float) $this->subtotal,
            "deliveryFee" => (float) $this->delivery_fee,
            "serviceFee" => (float) $this->service_fee,
            "total" => (float) $this->total,
            "items" => $this->whenLoaded("orderItems", fn () => $this
                ->orderItems
                ->map(fn ($item) => [
                    "id" => $item->id,
                    "menuItemId" => $item->menu_item_id,
                    "name" => $item->name,
                    "price" => (float) $item->price,
                    "quantity" => (int) $item->quantity,
                    "subtotal" => (float) $item->subtotal,
                ])
                ->values()),
            // Staff names only when the kitchen's view loaded them.
            $this->mergeWhen($this->relationLoaded("pickedBy"), fn () => [
                "handledBy" => $this->handler()?->name,
                "steps" => $this->steps(),
                "waitMinutes" => $this->minutesBetween($this->created_at, $this->picked_at),
                "prepMinutes" => $this->minutesBetween($this->picked_at, $this->prepared_at),
                "deliveryMinutes" => $this->minutesBetween($this->prepared_at, $this->delivered_at),
            ]),
            "createdAt" => $this->created_at?->toDateTimeString(),
            "updatedAt" => $this->updated_at?->toDateTimeString(),
        ];
    }

    /**
     * What has happened to the order so far, in order, each with when and
     * by whom (null for nobody recorded).
     *
     * @return array<int, array{step: string, at: ?string, by: ?string, byCustomer: bool}>
     */
    private function steps(): array
    {
        return collect([
            ["placed", $this->created_at, $this->customer_name, true],
            ["picked", $this->picked_at, $this->pickedBy?->name, false],
            ["prepared", $this->prepared_at, $this->preparedBy?->name, false],
            ["delivered", $this->delivered_at, $this->deliveredBy?->name, false],
            ["cancelled", $this->cancelled_at, $this->cancelledBy?->name, false],
            ["paid", $this->paid_at, $this->paidBy?->name, false],
        ])
            ->filter(fn (array $step) => $step[1] !== null)
            ->sortBy(fn (array $step) => $step[1])
            ->map(fn (array $step) => [
                "step" => $step[0],
                "at" => $step[1]->toDateTimeString(),
                "by" => $step[2],
                "byCustomer" => $step[3],
            ])
            ->values()
            ->all();
    }
}
