<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stores\StoreStoreRequest;
use App\Http\Requests\Stores\UpdateStoreRequest;
use App\Http\Resources\StoreResource;
use App\Http\Services\StoreService;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class StoreController extends Controller
{
    public function __construct(protected StoreService $service)
    {
        //
    }

    /**
     * The stores the user owns or is staff on.
     */
    public function index(Request $request): Response|AnonymousResourceCollection
    {
        return $this->service->index($request);
    }

    /**
     * Add a store for the current user.
     */
    public function store(StoreStoreRequest $request): Response
    {
        [$saved, $message, $store] = $this->service->store($request);

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new StoreResource($store),
        ], 201);
    }

    /**
     * One store the user owns or is staff on.
     */
    public function show(string $id): StoreResource
    {
        $store = Store::query()
            ->findOrFail($id);

        Gate::authorize("view", $store);

        return $this->service->show($store);
    }

    /**
     * Update the fields that were sent.
     */
    public function update(UpdateStoreRequest $request, string $id): Response
    {
        [$saved, $message, $store] = $this->service->update($request, $request->store());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new StoreResource($store),
        ], 200);
    }

    /**
     * Delete a store the user owns.
     */
    public function destroy(string $id): Response
    {
        $store = Store::query()
            ->findOrFail($id);

        Gate::authorize("delete", $store);

        [$deleted, $message, $store] = $this->service->destroy($store);

        return response([
            "status" => $deleted,
            "message" => $message,
            "data" => ["id" => $store->id],
        ], 200);
    }
}
