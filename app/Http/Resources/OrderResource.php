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
            "houseNumber" => $this->house_number,
            "notes" => $this->notes,
            "status" => $this->status,
            "nextStatuses" => Order::TRANSITIONS[$this->status] ?? [],
            "paymentMethod" => $this->payment_method,
            "isPaid" => (bool) $this->paid_at,
            "paidAt" => $this->paid_at?->toDateTimeString(),
            "subtotal" => (float) $this->subtotal,
            "deliveryFee" => (float) $this->delivery_fee,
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
            "createdAt" => $this->created_at?->toDateTimeString(),
            "updatedAt" => $this->updated_at?->toDateTimeString(),
        ];
    }
}
