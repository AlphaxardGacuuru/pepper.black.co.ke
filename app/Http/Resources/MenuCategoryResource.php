<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuCategoryResource extends JsonResource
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
            "parentId" => $this->parent_id,
            "name" => $this->name,
            "position" => (int) $this->position,
            "isAvailable" => (bool) $this->is_available,
            "menuItems" => MenuItemResource::collection($this->whenLoaded("menuItems")),
            "subcategories" => MenuCategoryResource::collection($this->whenLoaded("subcategories")),
        ];
    }
}
