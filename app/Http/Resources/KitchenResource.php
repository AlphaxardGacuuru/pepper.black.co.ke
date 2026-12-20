<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KitchenResource extends JsonResource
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
            "userId" => $this->user_id,
            "ownerName" => $this->whenLoaded("user", fn () => $this->user?->name),
            "name" => $this->name,
            "slug" => $this->slug,
            "url" => url("/customer/kitchens/{$this->id}"),
            "location" => $this->location,
            "phone" => $this->phone,
            "description" => $this->description,
            "deliveryFee" => (float) $this->delivery_fee,
            "offersDelivery" => (bool) $this->offers_delivery,
            "offersPickup" => (bool) $this->offers_pickup,
            "isOpen" => (bool) $this->is_open,
            "openingHours" => $this->opening_hours,
            "isOpenNow" => $this->isOpenNow(),
            "opensAt" => $this->opensAt()?->toIso8601String(),
            "menuItemsCount" => $this->whenCounted("menu_items_count"),
            "openOrdersCount" => $this->whenCounted("open_orders_count"),
            "createdAt" => $this->created_at,
        ];
    }
}
