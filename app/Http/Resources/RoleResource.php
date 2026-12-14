<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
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
            // Roles and permissions are keyed by a `uuid` column (no `id`).
            "id" => $this->getKey(),
            "name" => $this->name,
            "permissions" => $this->permissions->map(fn ($permission) => [
                "id" => $permission->getKey(),
                "name" => $permission->name,
            ]),
            "createdAt" => $this->created_at,
        ];
    }
}
