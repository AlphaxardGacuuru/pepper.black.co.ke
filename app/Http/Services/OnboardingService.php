<?php

namespace App\Http\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class OnboardingService extends Service
{
    public function completePermissionsStep(): User
    {
        return $this->markStepDone('permissionsOnboardedAt');
    }

    public function completeReferralStep(): User
    {
        return $this->markStepDone('referralOnboardedAt');
    }

    /**
     * Record when an onboarding step was finished. Steps can finish moments
     * apart in separate requests, so the key is set in one atomic UPDATE
     * (leaving every other settings key alone) instead of a read, merge and
     * write that could undo the other request's change.
     */
    private function markStepDone(string $key): User
    {
        $user = User::query()->findOrFail($this->id);

        User::query()->whereKey($user->id)->update([
            'settings' => DB::raw(
                "JSON_SET(COALESCE(settings, JSON_OBJECT()), '$.{$key}', ".DB::getPdo()->quote(now()->toIso8601String()).')'
            ),
        ]);

        return $user->refresh();
    }
}
