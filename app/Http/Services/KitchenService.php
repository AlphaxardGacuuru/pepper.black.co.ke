<?php

namespace App\Http\Services;

use App\Http\Resources\KitchenResource;
use App\Models\Kitchen;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class KitchenService extends Service
{
    /**
     * Fields the forms send, keyed by request name, with their columns.
     *
     * @var array<string, string>
     */
    protected const FIELDS = [
        "name" => "name",
        "location" => "location",
        "phone" => "phone",
        "description" => "description",
        "deliveryFee" => "delivery_fee",
        "offersDelivery" => "offers_delivery",
        "offersPickup" => "offers_pickup",
        "isOpen" => "is_open",
        "openingHours" => "opening_hours",
    ];

    /**
     * The kitchens the user owns or is staff on (every kitchen for the
     * Super Admin), optionally narrowed by `kitchenId`, `name` and sorted.
     * `idAndName` returns a plain id/name list for pickers.
     */
    public function index(Request $request): Response|AnonymousResourceCollection
    {
        $kitchenQuery = Kitchen::query()
            ->accessibleBy($request->user())
            ->tap(fn (Builder $query) => $this->search($query, $request));

        if ($request->filled("idAndName")) {
            return response([
                "data" => $kitchenQuery
                    ->select(["id", "name", "slug"])
                    ->orderBy("name")
                    ->get(),
            ], 200);
        }

        [$sortColumn, $sortDirection] = $this->sort($request);

        $kitchens = $kitchenQuery
            ->with("user:id,name")
            ->withCount([
                "menuItems",
                "orders as open_orders_count" => fn (Builder $query) => $query->open(),
            ])
            ->orderBy($sortColumn, $sortDirection)
            ->paginate(min(max($request->integer("perPage", 15), 1), 100))
            ->withQueryString();

        return KitchenResource::collection($kitchens);
    }

    /**
     * One kitchen with its menu and open order counts.
     */
    public function show(Kitchen $kitchen): KitchenResource
    {
        $kitchen->loadCount([
            "menuItems",
            "orders as open_orders_count" => fn (Builder $query) => $query->open(),
        ]);

        return new KitchenResource($kitchen);
    }

    /**
     * Store a kitchen for the current user.
     *
     * @return array{0: bool, 1: string, 2: Kitchen}
     */
    public function store(Request $request): array
    {
        $kitchen = new Kitchen;
        $kitchen->user_id = $request->user()->id;
        $this->fill($kitchen, $request);

        $saved = $kitchen->save();

        return [$saved, $kitchen->name . " Created Successfully", $kitchen];
    }

    /**
     * Update the fields that were sent. A new name gives the kitchen a new
     * link.
     *
     * @return array{0: bool, 1: string, 2: Kitchen}
     */
    public function update(Request $request, Kitchen $kitchen): array
    {
        $this->fill($kitchen, $request);

        if ($kitchen->isDirty("name")) {
            $kitchen->slug = Kitchen::uniqueSlug($kitchen->name, $kitchen->id);
        }

        $saved = $kitchen->save();

        return [$saved, $kitchen->name . " Updated Successfully", $kitchen];
    }

    /**
     * @return array{0: bool, 1: string, 2: Kitchen}
     */
    public function destroy(Kitchen $kitchen): array
    {
        $deleted = (bool) $kitchen->delete();

        return [$deleted, $kitchen->name . " Deleted Successfully", $kitchen];
    }

    /**
     * Filters from the query string. `kitchenId` can only narrow the list
     * (the access scope is applied first); "All" means no narrowing.
     *
     * @param  Builder<Kitchen>  $query
     * @return Builder<Kitchen>
     */
    public function search(Builder $query, Request $request): Builder
    {
        $kitchenIds = str($request->input("kitchenId"))
            ->explode(",")
            ->filter();

        return $query
            ->when(
                $kitchenIds->isNotEmpty() && ! $kitchenIds->contains("All"),
                fn (Builder $query) => $query->whereIn("id", $kitchenIds)
            )
            ->when(
                $request->filled("name"),
                fn (Builder $query) => $query->where("name", "LIKE", "%" . $request->input("name") . "%")
            );
    }

    /**
     * Copy the sent fields onto the kitchen.
     */
    protected function fill(Kitchen $kitchen, Request $request): void
    {
        collect(self::FIELDS)
            ->filter(fn (string $column, string $input) => $request->has($input))
            ->each(fn (string $column, string $input) => $kitchen->{$column} = match ($input) {
                "isOpen", "offersDelivery", "offersPickup" => $request->boolean($input),
                "openingHours" => $request->input($input)
                    ? collect(Kitchen::DAYS)
                        ->mapWithKeys(fn (string $day) => [$day => $request->input("{$input}.{$day}")
                            ? collect($request->input("{$input}.{$day}"))->only(["open", "close"])->all()
                            : null])
                        ->all()
                    : null,
                "deliveryFee" => round((float) $request->input($input), 2),
                "description" => $request->input($input) ?: null,
                default => $request->input($input),
            });
    }

    /**
     * Resolve the sort column/direction from the request, falling back to
     * the default "created_at desc" when no valid sort is requested.
     *
     * @return array{0: string, 1: string}
     */
    protected function sort(Request $request): array
    {
        $sortColumn = collect([
            "name" => "name",
            "location" => "location",
            "deliveryFee" => "delivery_fee",
        ])->get($request->query("sort"));

        if (! $sortColumn) {
            return ["created_at", "desc"];
        }

        return [$sortColumn, $request->query("direction") === "asc" ? "asc" : "desc"];
    }
}
