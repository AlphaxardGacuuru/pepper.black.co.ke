<?php

namespace App\Http\Controllers;

use App\Http\Requests\MenuItems\StoreMenuItemRequest;
use App\Http\Requests\MenuItems\UpdateMenuItemRequest;
use App\Http\Resources\MenuItemResource;
use App\Http\Services\MenuItemService;
use App\Models\Kitchen;
use App\Models\MenuCategory;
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
        [$saved, $message, $menuItem] = $this->service->store($request, $request->kitchen());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new MenuItemResource($menuItem),
        ], 201);
    }

    public function show(string $id): MenuItemResource
    {
        $menuItem = MenuItem::query()
            ->with(["kitchen:id,name,user_id", "menuCategory:id,name"])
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

    /**
     * A copy of the item, straight after it on the menu.
     */
    public function duplicate(string $id): Response
    {
        $menuItem = MenuItem::query()
            ->findOrFail($id);

        Gate::authorize("update", $menuItem);

        [$saved, $message, $copy] = $this->service->duplicate($menuItem);

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new MenuItemResource($copy),
        ], 201);
    }

    /**
     * Put the items in `ids` in that order under `menuCategoryId` (none
     * when it's null), which is where a drag dropped them.
     */
    public function reorder(Request $request): Response
    {
        $request->validate([
            "kitchenId" => ["required", "uuid"],
            "menuCategoryId" => ["present", "nullable", "uuid"],
            "ids" => ["required", "array", "max:500"],
            "ids.*" => ["uuid"],
        ]);

        $kitchen = Kitchen::query()
            ->findOrFail($request->input("kitchenId"));

        Gate::authorize("update", $kitchen);

        $menuCategory = $request->filled("menuCategoryId")
            ? MenuCategory::query()
                ->where("kitchen_id", $kitchen->id)
                ->findOrFail($request->input("menuCategoryId"))
            : null;

        $this->service->reorder($kitchen, $menuCategory, $request->input("ids"));

        return response([
            "status" => true,
            "message" => "Menu Reordered",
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
