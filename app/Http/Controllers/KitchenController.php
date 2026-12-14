<?php

namespace App\Http\Controllers;

use App\Http\Requests\Kitchens\StoreKitchenRequest;
use App\Http\Requests\Kitchens\UpdateKitchenRequest;
use App\Http\Resources\KitchenResource;
use App\Http\Services\KitchenService;
use App\Models\Kitchen;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class KitchenController extends Controller
{
    public function __construct(protected KitchenService $service)
    {
        //
    }

    /**
     * The kitchens the user owns or is staff on.
     */
    public function index(Request $request): Response|AnonymousResourceCollection
    {
        return $this->service->index($request);
    }

    /**
     * Add a kitchen for the current user.
     */
    public function store(StoreKitchenRequest $request): Response
    {
        [$saved, $message, $kitchen] = $this->service->store($request);

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new KitchenResource($kitchen),
        ], 201);
    }

    /**
     * One kitchen the user owns or is staff on.
     */
    public function show(string $id): KitchenResource
    {
        $kitchen = Kitchen::query()
            ->findOrFail($id);

        Gate::authorize("view", $kitchen);

        return $this->service->show($kitchen);
    }

    /**
     * Update the fields that were sent.
     */
    public function update(UpdateKitchenRequest $request, string $id): Response
    {
        [$saved, $message, $kitchen] = $this->service->update($request, $request->kitchen());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new KitchenResource($kitchen),
        ], 200);
    }

    /**
     * Delete a kitchen the user owns.
     */
    public function destroy(string $id): Response
    {
        $kitchen = Kitchen::query()
            ->findOrFail($id);

        Gate::authorize("delete", $kitchen);

        [$deleted, $message, $kitchen] = $this->service->destroy($kitchen);

        return response([
            "status" => $deleted,
            "message" => $message,
            "data" => ["id" => $kitchen->id],
        ], 200);
    }
}
