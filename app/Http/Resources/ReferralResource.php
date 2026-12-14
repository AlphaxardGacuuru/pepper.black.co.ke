<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReferralResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array|Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        // Payouts are per referrer, not per referral, so a referral only
        // knows what it has earned (see ReferralService::summary()).
        $earnings = $this->resource->earnings();

        return [
            "id" => $this->id,
            "refererId" => $this->referer_id,
            "refererName" => $this->referer->name,
            "refereeId" => $this->referee_id,
            "refereeAvatar" => $this->referee->avatar,
            "refereeName" => $this->referee->name,
            "refereeEmail" => $this->referee->email,
            "refereePhone" => $this->referee->phone,
            "commission" => $this->commission,
            "earnings" => $earnings,
            "createdAt" => $this->created_at,
            "updatedAt" => $this->updated_at,
        ];
    }
}
