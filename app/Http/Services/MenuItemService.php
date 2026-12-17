<?php

namespace App\Http\Services;

use App\Http\Resources\MenuItemResource;
use App\Models\Kitchen;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuItemService extends Service
{
    /**
     * Fields the forms send, keyed by request name, with their columns.
     *
     * @var array<string, string>
     */
    protected const FIELDS = [
        "name" => "name",
        "description" => "description",
        "price" => "price",
        "isAvailable" => "is_available",
    ];

    public function __construct(
        protected MenuCategoryService $menuCategoryService,
        protected TemporaryUploadService $temporaryUploadService,
        protected FoodPhotoService $foodPhotoService,
    ) {
        parent::__construct();
    }

    /**
     * Menu items on the kitchens the user manages, in menu order, filtered
     * by `kitchenId`, `search`, `menuCategoryId` and `isAvailable`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $menuItems = MenuItem::query()
            ->accessibleBy($request->user())
            ->with(["kitchen:id,name", "menuCategory:id,name"])
            ->when(
                $request->filled("kitchenId") && $request->input("kitchenId") !== "All",
                fn (Builder $query) => $query->where("kitchen_id", $request->input("kitchenId"))
            )
            ->when(
                $request->filled("search"),
                fn (Builder $query) => $query->where("name", "LIKE", "%" . $request->input("search") . "%")
            )
            ->when(
                $request->filled("menuCategoryId"),
                fn (Builder $query) => $query->where("menu_category_id", $request->input("menuCategoryId"))
            )
            ->when(
                $request->filled("isAvailable"),
                fn (Builder $query) => $query->where("is_available", $request->boolean("isAvailable"))
            )
            ->orderBy(MenuCategory::query()
                ->select("position")
                ->whereColumn("menu_categories.id", "menu_items.menu_category_id"))
            ->orderBy("position")
            ->paginate(min(max($request->integer("perPage", 20), 1), 100))
            ->withQueryString();

        return MenuItemResource::collection($menuItems);
    }

    /**
     * @return array{0: bool, 1: string, 2: MenuItem}
     */
    public function store(Request $request, Kitchen $kitchen): array
    {
        $menuItem = new MenuItem;
        $menuItem->kitchen_id = $kitchen->id;
        $this->fill($menuItem, $request);
        $this->placeInCategory($menuItem, $request);
        $this->attachImage($menuItem, $request);

        $saved = $menuItem->save();

        return [$saved, $menuItem->name . " Added to the Menu", $menuItem->load("menuCategory:id,name")];
    }

    /**
     * Update the fields that were sent.
     *
     * @return array{0: bool, 1: string, 2: MenuItem}
     */
    public function update(Request $request, MenuItem $menuItem): array
    {
        $this->fill($menuItem, $request);

        if ($request->hasAny(["menuCategoryId", "category"])) {
            $this->placeInCategory($menuItem, $request);
        }

        $this->attachImage($menuItem, $request);

        $saved = $menuItem->save();

        return [$saved, $menuItem->name . " Updated Successfully", $menuItem->load("menuCategory:id,name")];
    }

    /**
     * A copy straight after the original, with its own copy of the photo,
     * switched off until the owner has changed what makes it different.
     *
     * @return array{0: bool, 1: string, 2: MenuItem}
     */
    public function duplicate(MenuItem $menuItem): array
    {
        $copy = DB::transaction(function() use ($menuItem): MenuItem {
            MenuItem::query()
                ->where("kitchen_id", $menuItem->kitchen_id)
                ->where("menu_category_id", $menuItem->menu_category_id)
                ->where("position", ">", $menuItem->position)
                ->increment("position");

            return tap($menuItem->replicate(), function(MenuItem $copy) use ($menuItem): void {
                $copy->name = Str::limit($menuItem->name . " (copy)", 255, "");
                $copy->position = $menuItem->position + 1;
                $copy->is_available = false;
                $copy->image = $this->copyImage($menuItem);
                $copy->save();
            });
        });

        return [true, $copy->name . " Added to the Menu", $copy->load("menuCategory:id,name")];
    }

    /**
     * Put the given items in this order, in this category (or none), so a
     * drag into another category moves the item too.
     *
     * @param  array<int, string>  $ids
     */
    public function reorder(Kitchen $kitchen, ?MenuCategory $menuCategory, array $ids): void
    {
        DB::transaction(fn () => collect($ids)
            ->values()
            ->each(fn (string $id, int $position) => $kitchen
                ->menuItems()
                ->whereKey($id)
                ->update([
                    "menu_category_id" => $menuCategory?->id,
                    "position" => $position,
                ])));
    }

    /**
     * Past orders keep the item's name and price (order_items copies them).
     *
     * @return array{0: bool, 1: string, 2: MenuItem}
     */
    public function destroy(MenuItem $menuItem): array
    {
        $deleted = (bool) $menuItem->delete();

        if ($deleted && $menuItem->hasStoredImage()) {
            Storage::disk("public")->delete($menuItem->image);
        }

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
                "description" => $request->input($input) ?: null,
                default => $request->input($input),
            });
    }

    /**
     * File the item under `menuCategoryId` (one of its kitchen's categories
     * or subcategories), or else the top-level category named `category`
     * (made if it's new), at the end of it, unless it's already there.
     */
    protected function placeInCategory(MenuItem $menuItem, Request $request): void
    {
        $menuCategory = match (true) {
            $request->filled("menuCategoryId") => MenuCategory::query()
                ->where("kitchen_id", $menuItem->kitchen_id)
                ->findOrFail($request->input("menuCategoryId")),
            $request->has("menuCategoryId") => null,
            default => $this->menuCategoryService->resolve(
                Kitchen::query()
                    ->findOrFail($menuItem->kitchen_id),
                $request->input("category")
            ),
        };

        if ($menuItem->exists && $menuItem->menu_category_id === $menuCategory?->id) {
            return;
        }

        $menuItem->menu_category_id = $menuCategory?->id;
        $menuItem->position = MenuItem::query()
            ->where("kitchen_id", $menuItem->kitchen_id)
            ->where("menu_category_id", $menuCategory?->id)
            ->max("position") + 1;
    }

    /**
     * Claim a newly uploaded photo, use one picked from Unsplash, or drop
     * the photo when `removeImage` is sent; either way the old file goes.
     */
    protected function attachImage(MenuItem $menuItem, Request $request): void
    {
        $suggested = $request->filled("suggestedPhotoId")
            ? $this->foodPhotoService->use($request->input("suggestedPhotoId"))
            : null;

        abort_if(
            $request->filled("suggestedPhotoId") && ! $suggested,
            422,
            "That photo couldn't be used. Please pick another or upload your own."
        );

        $path = ! $suggested && $request->filled("imageUploadId")
            ? collect($this->temporaryUploadService->claim(
                [$request->input("imageUploadId")],
                $request->user(),
                "menu-items"
            ))->first()
            : null;

        if (! $suggested && ! $path && ! $request->boolean("removeImage")) {
            return;
        }

        if ($menuItem->hasStoredImage()) {
            Storage::disk("public")->delete($menuItem->image);
        }

        $menuItem->image = $suggested["url"] ?? $path;
        $menuItem->image_credit = $suggested["credit"] ?? null;
    }

    /**
     * A copy of the photo for a duplicate: its own file for an upload, the
     * same link for an Unsplash photo.
     */
    protected function copyImage(MenuItem $menuItem): ?string
    {
        $image = $menuItem->image;

        if (! $menuItem->hasStoredImage()) {
            return $image;
        }

        if (! Storage::disk("public")->exists($image)) {
            return null;
        }

        $copy = "menu-items/" . Str::uuid() . "." . pathinfo($image, PATHINFO_EXTENSION);

        Storage::disk("public")->copy($image, $copy);

        return $copy;
    }
}
