<?php

namespace App\Models;

use App\Events\ReferralCreatedEvent;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    use HasFactory, HasUuids;

    protected function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    protected function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    /*
    * Relationships
    */

    public function referer()
    {
        return $this->belongsTo(User::class, "referer_id");
    }

    public function referee()
    {
        return $this->belongsTo(User::class, "referee_id");
    }

    /*
    * Custom functions
    */

    /**
     * Credit a new user to whoever referred them (from a ?ref=<userId> link
     * or a referrer chosen later). A user can only be referred once, and
     * not by themselves; unknown referrers are ignored. Tells the referrer.
     */
    public static function attach(?string $refererId, User $referee): ?self
    {
        if (! $refererId || (string) $refererId === (string) $referee->id) {
            return null;
        }

        if (! User::query()->whereKey($refererId)->exists()) {
            return null;
        }

        if (static::query()->where('referee_id', $referee->id)->exists()) {
            return null;
        }

        $referral = new static;
        $referral->referer_id = $refererId;
        $referral->referee_id = $referee->id;
        $referral->save();

        ReferralCreatedEvent::dispatch($referral);

        return $referral;
    }
}
