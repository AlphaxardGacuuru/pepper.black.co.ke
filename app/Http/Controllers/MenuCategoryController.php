<?php

namespace App\Http\Controllers;

use App\Http\Requests\MenuCategories\StoreMenuCategoryRequest;
use App\Http\Requests\MenuCategories\UpdateMenuCategoryRequest;
use App\Http\Resources\MenuCategoryResource;
use App\Http\Services\MenuCategoryService;
use App\Models\Kitchen;
use App\Models\MenuCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MenuCategoryController extends Controller
{
    public function __construct(protected MenuCategoryService $service)
    {
        //
    }

    /**
     * The kitchen's whole menu: categories in order with their items and
     * subcategories, and the items without a category under `uncategorised`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(["kitchenId" => ["required", "uuid"]]);

        $kitchen = Kitchen::query()
            ->findOrFail($request->input("kitchenId"));

        Gate::authorize("view", $kitchen);

        return $this->service->index($kitchen);
    }

    public function store(StoreMenuCategoryRequest $request): Response
    {
        [$saved, $message, $menuCategory] = $this->service->store($request->kitchen(), $request->input("name"), $request->parent());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new MenuCategoryResource($menuCategory),
        ], 201);
    }

    public function update(UpdateMenuCategoryRequest $request, string $id): Response
    {
        [$saved, $message, $menuCategory] = $this->service->update($request, $request->menuCategory());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new MenuCategoryResource($menuCategory),
        ], 200);
    }

    public function destroy(string $id): Response
    {
        $menuCategory = MenuCategory::query()
            ->findOrFail($id);

        Gate::authorize("delete", $menuCategory);

        [$deleted, $message, $menuCategory] = $this->service->destroy($menuCategory);

        return response([
            "status" => $deleted,
            "message" => $message,
            "data" => ["id" => $menuCategory->id],
        ], 200);
    }

    /**
     * Put the kitchen's categories in the order of `ids`.
     */
    public function reorder(Request $request): Response
    {
        $request->validate([
            "kitchenId" => ["required", "uuid"],
            "ids" => ["required", "array", "max:200"],
            "ids.*" => ["uuid"],
        ]);

        $kitchen = Kitchen::query()
            ->findOrFail($request->input("kitchenId"));

        Gate::authorize("update", $kitchen);

        $this->service->reorder($kitchen, $request->input("ids"));

        return response([
            "status" => true,
            "message" => "Menu Reordered",
        ], 200);
    }
}
