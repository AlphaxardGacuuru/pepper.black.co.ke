<?php

namespace App\Http\Controllers;

use App\Http\Requests\MenuItems\StoreMenuItemRequest;
use App\Http\Requests\MenuItems\UpdateMenuItemRequest;
use App\Http\Resources\MenuItemResource;
use App\Http\Services\MenuItemService;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MenuItemController extends Controller
{
    public function __construct(protected MenuItemService $service)
    {
        //
    }

    /**
     * Menu items on the kitchens the user manages.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return $this->service->index($request);
    }

    public function store(StoreMenuItemRequest $request): Response
    {
        [$saved, $message, $menuItem] = $this->service->store($request);

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new MenuItemResource($menuItem),
        ], 201);
    }

    public function show(string $id): MenuItemResource
    {
        $menuItem = MenuItem::query()
            ->with("kitchen:id,name,user_id")
            ->findOrFail($id);

        Gate::authorize("view", $menuItem);

        return new MenuItemResource($menuItem);
    }

    /**
     * Update the fields that were sent (the availability toggle sends only
     * `isAvailable`).
     */
    public function update(UpdateMenuItemRequest $request, string $id): Response
    {
        [$saved, $message, $menuItem] = $this->service->update($request, $request->menuItem());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new MenuItemResource($menuItem),
        ], 200);
    }

    public function destroy(string $id): Response
    {
        $menuItem = MenuItem::query()
            ->findOrFail($id);

        Gate::authorize("delete", $menuItem);

        [$deleted, $message, $menuItem] = $this->service->destroy($menuItem);

        return response([
            "status" => $deleted,
            "message" => $message,
            "data" => ["id" => $menuItem->id],
        ], 200);
    }
}
