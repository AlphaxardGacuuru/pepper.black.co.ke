<?php

namespace App\Http\Resources;

use App\Enums\NotificationCategory;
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

        $userStoreRoles = $this
            ->userStores
            ->map(fn ($userStore) => [
                "storeId" => $userStore->store_id,
                "roles" => $userStore->roles,
            ]);

        $userRoleNames = [
            "userId" => $this->id,
            "roleNames" => $this->getRoleNames(),
        ];

        $userStoreRoleNames = $this
            ->userStores
            ->map(fn ($userStore) => [
                "storeId" => $userStore->store_id,
                "roleNames" => $userStore->getRoleNames(),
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
            "storeIds" => $this
                ->stores
                ->pluck("id"),
            "assignedStoreIds" => $this
                ->userStores
                ->pluck("store_id"),
            "roles" => [$userRoles, ...$userStoreRoles],
            "roleNames" => [$userRoleNames, ...$userStoreRoleNames],
            "permissions" => $this
                ->userStores
                ->flatMap(fn ($userStore) => $userStore
                    ->getAllPermissions()
                    ->pluck('name'))
                ->unique()
                ->values(),
            "twoFactorEnabled" => $this->hasTwoFactorEnabled(),
            "termsAcceptedAt" => $this->terms_accepted_at?->toDateTimeString(),
            "pushSubscriptionsCount" => $this->push_subscriptions_count ?? $this
                ->pushSubscriptions()
                ->count(),
            // Labels of the categories this user gets by email. Email is off
            // until they turn it on, so only their own portal's can be listed.
            "emailNotifications" => collect($this->notificationPreferences())
                ->filter(fn (array $channels) => $channels["email"])
                ->keys()
                ->map(fn (string $category) => NotificationCategory::from($category)
                    ->label())
                ->values(),
            "createdAt" => $this->created_at,
        ];
    }
}
