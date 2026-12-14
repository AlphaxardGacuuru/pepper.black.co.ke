<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuItemResource extends JsonResource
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
            "name" => $this->name,
            "category" => $this->category,
            "description" => $this->description,
            "price" => (float) $this->price,
            "isAvailable" => (bool) $this->is_available,
            "createdAt" => $this->created_at,
        ];
    }
}
