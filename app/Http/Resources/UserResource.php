<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array|Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $userRoles = [
            "userId" => $this->id,
            "roles" => $this->roles,
        ];

        $userKitchenRoles = $this
            ->userKitchens
            ->map(fn ($userKitchen) => [
                "kitchenId" => $userKitchen->kitchen_id,
                "roles" => $userKitchen->roles,
            ]);

        $userRoleNames = [
            "userId" => $this->id,
            "roleNames" => $this->getRoleNames(),
        ];

        $userKitchenRoleNames = $this
            ->userKitchens
            ->map(fn ($userKitchen) => [
                "kitchenId" => $userKitchen->kitchen_id,
                "roleNames" => $userKitchen->getRoleNames(),
            ])
            ->values();

        return [
            "id" => $this->id,
            "name" => $this->name,
            "email" => $this->email,
            "phone" => $this->phone,
            "houseNumber" => $this->house_number,
            "gender" => $this->gender,
            "avatar" => $this->avatar,
            "accountType" => $this->account_type,
            "emailVerifiedAt" => $this->email_verified_at,
            "settings" => $this->settings,
            "kitchenIds" => $this
                ->kitchens
                ->pluck("id"),
            "assignedKitchenIds" => $this
                ->userKitchens
                ->pluck("kitchen_id"),
            "roles" => [$userRoles, ...$userKitchenRoles],
            "roleNames" => [$userRoleNames, ...$userKitchenRoleNames],
            "permissions" => $this
                ->userKitchens
                ->flatMap(fn ($userKitchen) => $userKitchen
                    ->getAllPermissions()
                    ->pluck('name'))
                ->unique()
                ->values(),
            "twoFactorEnabled" => $this->hasTwoFactorEnabled(),
            "termsAcceptedAt" => $this->terms_accepted_at?->toDateTimeString(),
            "createdAt" => $this->created_at,
        ];
    }
}
