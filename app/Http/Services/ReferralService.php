<?php

namespace App\Http\Services;

use App\Models\Referral;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Who referred whom. A referral counts as "active" once the referee has
 * set up a kitchen.
 */
class ReferralService extends Service
{
    /**
     * Every referrer with how many people they brought in (super admin).
     */
    public function index(Request $request): LengthAwarePaginator
    {
        $referrers = User::query()
            ->whereIn('id', Referral::query()
                ->select('referer_id'))
            ->when(
                $request->filled('name'),
                fn ($query) => $query->where('name', 'LIKE', '%' . $request->input('name') . '%')
            )
            ->when(
                $request->filled('email'),
                fn ($query) => $query->where('email', 'LIKE', '%' . $request->input('email') . '%')
            )
            ->orderBy('name')
            ->paginate(20)
            ->appends($request->all());

        return $referrers->setCollection($referrers
            ->getCollection()
            ->map(fn (User $referrer) => $this
                ->referrals($referrer)
                ->pipe(fn (Collection $referrals) => [
                    'userId' => $referrer->id,
                    'name' => $referrer->name,
                    'email' => $referrer->email,
                    'phone' => $referrer->phone,
                    'avatar' => $referrer->avatar,
                    'referralsCount' => $referrals->count(),
                    'activeReferralsCount' => $referrals
                        ->where('hasKitchen', true)
                        ->count(),
                ])));
    }

    /**
     * The requester's referral link, who referred them and the people they
     * referred.
     *
     * @return array<string, mixed>
     */
    public function mine(User $user): array
    {
        $referredBy = Referral::query()
            ->with('referer:id,name')
            ->where('referee_id', $user->id)
            ->first()
            ?->referer;

        return [
            'link' => rtrim(config('app.url'), '/') . '/?ref=' . $user->id,
            // Who credited this user, if anyone (a user can only be referred once).
            'referredBy' => $referredBy ? ['id' => $referredBy->id, 'name' => $referredBy->name] : null,
            'referrals' => $this
                ->referrals($user)
                ->values(),
        ];
    }

    /**
     * The people $referrer brought in, newest first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function referrals(User $referrer): Collection
    {
        return Referral::query()
            ->with('referee:id,name')
            ->withExists('referee as referee_has_kitchen', fn ($query) => $query->has('kitchens'))
            ->where('referer_id', $referrer->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Referral $referral) => [
                'id' => $referral->id,
                'refereeId' => $referral->referee_id,
                'refereeName' => $referral->referee?->name,
                'hasKitchen' => (bool) $referral->referee_has_kitchen,
                'createdAt' => $referral->created_at,
            ]);
    }

    /**
     * Credit the requester to the referrer with this email (for someone who
     * signed up without a referral link).
     *
     * @return array{0: bool, 1: string, 2: ?Referral}
     */
    public function store(Request $request): array
    {
        $referer = User::query()
            ->where('email', $request->input('referer'))
            ->first();

        $referee = auth('sanctum')->user();

        $referral = $referer && $referee ? Referral::attach($referer->id, $referee) : null;

        if (! $referral) {
            $message = $referer
                ? 'You can only be referred once, and not by yourself.'
                : 'No user with that email.';

            return [false, $message, null];
        }

        return [true, 'Referral Saved Successfully', $referral];
    }
}
