<?php

namespace App\Http\Services;

use App\Http\Resources\MenuItemResource;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuItemService extends Service
{
    /**
     * Fields the forms send, keyed by request name, with their columns.
     *
     * @var array<string, string>
     */
    protected const FIELDS = [
        "name" => "name",
        "category" => "category",
        "description" => "description",
        "price" => "price",
        "isAvailable" => "is_available",
    ];

    /**
     * Menu items on the kitchens the user manages, by category then name,
     * filtered by `kitchenId`, `search`, `category` and `isAvailable`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $menuItems = MenuItem::query()
            ->accessibleBy($request->user())
            ->with("kitchen:id,name")
            ->when(
                $request->filled("kitchenId") && $request->input("kitchenId") !== "All",
                fn (Builder $query) => $query->where("kitchen_id", $request->input("kitchenId"))
            )
            ->when(
                $request->filled("search"),
                fn (Builder $query) => $query->where("name", "LIKE", "%" . $request->input("search") . "%")
            )
            ->when(
                $request->filled("category"),
                fn (Builder $query) => $query->where("category", $request->input("category"))
            )
            ->when(
                $request->filled("isAvailable"),
                fn (Builder $query) => $query->where("is_available", $request->boolean("isAvailable"))
            )
            ->orderBy("category")
            ->orderBy("name")
            ->paginate(min(max($request->integer("perPage", 20), 1), 100))
            ->withQueryString();

        return MenuItemResource::collection($menuItems);
    }

    /**
     * @return array{0: bool, 1: string, 2: MenuItem}
     */
    public function store(Request $request): array
    {
        $menuItem = new MenuItem;
        $menuItem->kitchen_id = $request->input("kitchenId");
        $this->fill($menuItem, $request);

        $saved = $menuItem->save();

        return [$saved, $menuItem->name . " Added to the Menu", $menuItem];
    }

    /**
     * Update the fields that were sent.
     *
     * @return array{0: bool, 1: string, 2: MenuItem}
     */
    public function update(Request $request, MenuItem $menuItem): array
    {
        $this->fill($menuItem, $request);

        $saved = $menuItem->save();

        return [$saved, $menuItem->name . " Updated Successfully", $menuItem];
    }

    /**
     * Past orders keep the item's name and price (order_items copies them).
     *
     * @return array{0: bool, 1: string, 2: MenuItem}
     */
    public function destroy(MenuItem $menuItem): array
    {
        $deleted = (bool) $menuItem->delete();

        return [$deleted, $menuItem->name . " Removed from the Menu", $menuItem];
    }

    /**
     * Copy the sent fields onto the menu item.
     */
    protected function fill(MenuItem $menuItem, Request $request): void
    {
        collect(self::FIELDS)
            ->filter(fn (string $column, string $input) => $request->has($input))
            ->each(fn (string $column, string $input) => $menuItem->{$column} = match ($input) {
                "isAvailable" => $request->boolean($input),
                "price" => round((float) $request->input($input), 2),
                "category" => str($request->input($input))
                    ->squish()
                    ->ucfirst()
                    ->toString() ?: null,
                "description" => $request->input($input) ?: null,
                default => $request->input($input),
            });
    }
}
