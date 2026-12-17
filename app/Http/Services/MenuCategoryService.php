<?php

namespace App\Http\Services;

use App\Http\Resources\MenuCategoryResource;
use App\Http\Resources\MenuItemResource;
use App\Models\Kitchen;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class MenuCategoryService extends Service
{
    /**
     * A kitchen's whole menu as the owner arranged it: its categories in
     * order with their items and subcategories, then the items without a
     * category.
     */
    public function index(Kitchen $kitchen): AnonymousResourceCollection
    {
        $categories = $kitchen
            ->menuCategories()
            ->topLevel()
            ->with([
                "menuItems.menuCategory:id,name",
                "subcategories.menuItems.menuCategory:id,name",
            ])
            ->get();

        $uncategorised = $kitchen
            ->menuItems()
            ->whereNull("menu_category_id")
            ->orderBy("position")
            ->get();

        return MenuCategoryResource::collection($categories)
            ->additional(["uncategorised" => MenuItemResource::collection($uncategorised)]);
    }

    /**
     * @return array{0: bool, 1: string, 2: MenuCategory}
     */
    public function store(Kitchen $kitchen, string $name, ?MenuCategory $parent = null): array
    {
        $menuCategory = $this->resolve($kitchen, $name, $parent);

        return [true, $menuCategory->name . " Added to the Menu", $menuCategory];
    }

    /**
     * Rename it or switch it on or off.
     *
     * @return array{0: bool, 1: string, 2: MenuCategory}
     */
    public function update(Request $request, MenuCategory $menuCategory): array
    {
        $menuCategory->name = $request->has("name")
            ? self::clean($request->input("name"))
            : $menuCategory->name;
        $menuCategory->is_available = $request->has("isAvailable")
            ? $request->boolean("isAvailable")
            : $menuCategory->is_available;

        $saved = $menuCategory->save();

        return [$saved, $menuCategory->name . " Updated Successfully", $menuCategory];
    }

    /**
     * Its items, and those of its subcategories (which go with it), stay on
     * the menu without a category, after the ones already there.
     *
     * @return array{0: bool, 1: string, 2: MenuCategory}
     */
    public function destroy(MenuCategory $menuCategory): array
    {
        $deleted = DB::transaction(function() use ($menuCategory): bool {
            $next = $menuCategory
                ->kitchen
                ->menuItems()
                ->whereNull("menu_category_id")
                ->max("position") + 1;

            MenuItem::query()
                ->whereIn("menu_category_id", $menuCategory
                    ->subcategories()
                    ->pluck("id")
                    ->push($menuCategory->id))
                ->orderBy("position")
                ->get()
                ->each(function(MenuItem $menuItem, int $index) use ($next): void {
                    $menuItem->menu_category_id = null;
                    $menuItem->position = $next + $index;
                    $menuItem->save();
                });

            return (bool) $menuCategory->delete();
        });

        return [$deleted, $menuCategory->name . " Removed from the Menu", $menuCategory];
    }

    /**
     * Put the kitchen's categories in the given order.
     *
     * @param  array<int, string>  $ids
     */
    public function reorder(Kitchen $kitchen, array $ids): void
    {
        DB::transaction(fn () => collect($ids)
            ->values()
            ->each(fn (string $id, int $position) => $kitchen
                ->menuCategories()
                ->whereKey($id)
                ->update(["position" => $position])));
    }

    /**
     * The category with this name, whatever its case, among the kitchen's
     * top-level categories (or the parent's subcategories), or a new one at
     * the end of them.
     */
    public function resolve(Kitchen $kitchen, ?string $name, ?MenuCategory $parent = null): ?MenuCategory
    {
        $name = self::clean($name);

        if (! $name) {
            return null;
        }

        $siblings = fn () => MenuCategory::query()
            ->where("kitchen_id", $kitchen->id)
            ->where("parent_id", $parent?->id);

        return $siblings()
            ->whereRaw("LOWER(name) = ?", [mb_strtolower($name)])
            ->first() ?? MenuCategory::query()
            ->forceCreate([
                "kitchen_id" => $kitchen->id,
                "parent_id" => $parent?->id,
                "name" => $name,
                "position" => $siblings()->max("position") + 1,
            ]);
    }

    /**
     * " meals  " becomes "Meals".
     */
    public static function clean(?string $name): string
    {
        return str($name)
            ->squish()
            ->ucfirst()
            ->toString();
    }
}
