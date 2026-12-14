<?php

namespace App\Http\Controllers;

use App\Http\Services\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReferralController extends Controller
{
    public function __construct(protected ReferralService $service) {}

    /**
     * Every referrer with how many people they referred (super admin).
     */
    public function index(Request $request): JsonResponse
    {
        $referrers = $this->service->index($request);

        return response()->json([
            'status' => true,
            'message' => 'Referrals fetched successfully',
            'data' => $referrers->items(),
            'meta' => [
                'current_page' => $referrers->currentPage(),
                'last_page' => $referrers->lastPage(),
                'per_page' => $referrers->perPage(),
                'total' => $referrers->total(),
            ],
        ]);
    }

    /**
     * The requester's referral link and referrals.
     */
    public function mine(Request $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Referrals fetched successfully',
            'data' => $this->service->mine($request->user()),
        ]);
    }

    /**
     * Credit the requester to a referrer by email.
     */
    public function store(Request $request): Response
    {
        $this->validate($request, [
            "referer" => "required|email",
        ]);

        // Referral::attach (inside the service) fires ReferralCreatedEvent.
        [$saved, $message, $referral] = $this->service->store($request);

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => $referral,
        ], 200);
    }
}
