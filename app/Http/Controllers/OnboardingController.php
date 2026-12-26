<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Http\Services\OnboardingService;
use Illuminate\Http\JsonResponse;

class OnboardingController extends Controller
{
    public function __construct(protected OnboardingService $service)
    {
        //
    }

    public function completePermissions(): JsonResponse
    {
        $user = $this->service->completePermissionsStep();

        return response()->json([
            'data' => UserResource::make($user),
        ]);
    }

    public function completeReferral(): JsonResponse
    {
        $user = $this->service->completeReferralStep();

        return response()->json([
            'data' => UserResource::make($user),
        ]);
    }

    public function recordPwaInstalled(): JsonResponse
    {
        $user = $this->service->recordPwaInstalled();

        return response()->json([
            'data' => UserResource::make($user),
        ]);
    }
}
