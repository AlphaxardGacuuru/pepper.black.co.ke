<?php

namespace App\Http\Services;

use App\Http\Resources\StoreResource;
use App\Models\Store;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class StoreService extends Service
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
     * The stores the user owns or is staff on (every store for the
     * Super Admin), optionally narrowed by `storeId`, `name` and sorted.
     * `idAndName` returns a plain id/name list for pickers.
     */
    public function index(Request $request): Response|AnonymousResourceCollection
    {
        $storeQuery = Store::query()
            ->accessibleBy($request->user())
            ->tap(fn (Builder $query) => $this->search($query, $request));

        if ($request->filled("idAndName")) {
            return response([
                "data" => $storeQuery
                    ->select(["id", "name", "slug"])
                    ->orderBy("name")
                    ->get(),
            ], 200);
        }

        [$sortColumn, $sortDirection] = $this->sort($request);

        $stores = $storeQuery
            ->with("user:id,name")
            ->withCount([
                "menuItems",
                "orders as open_orders_count" => fn (Builder $query) => $query->open(),
            ])
            ->orderBy($sortColumn, $sortDirection)
            ->paginate(min(max($request->integer("perPage", 15), 1), 100))
            ->withQueryString();

        return StoreResource::collection($stores);
    }

    /**
     * One store with its menu and open order counts.
     */
    public function show(Store $store): StoreResource
    {
        $store->loadCount([
            "menuItems",
            "orders as open_orders_count" => fn (Builder $query) => $query->open(),
        ]);

        return new StoreResource($store);
    }

    /**
     * Store a store for the current user.
     *
     * @return array{0: bool, 1: string, 2: Store}
     */
    public function store(Request $request): array
    {
        $store = new Store;
        $store->user_id = $request->user()->id;
        $this->fill($store, $request);

        $saved = $store->save();

        return [$saved, $store->name . " Created Successfully", $store];
    }

    /**
     * Update the fields that were sent. A new name gives the store a new
     * link.
     *
     * @return array{0: bool, 1: string, 2: Store}
     */
    public function update(Request $request, Store $store): array
    {
        $this->fill($store, $request);

        if ($store->isDirty("name")) {
            $store->slug = Store::uniqueSlug($store->name, $store->id);
        }

        $saved = $store->save();

        return [$saved, $store->name . " Updated Successfully", $store];
    }

    /**
     * @return array{0: bool, 1: string, 2: Store}
     */
    public function destroy(Store $store): array
    {
        $deleted = (bool) $store->delete();

        return [$deleted, $store->name . " Deleted Successfully", $store];
    }

    /**
     * Filters from the query string. `storeId` can only narrow the list
     * (the access scope is applied first); "All" means no narrowing.
     *
     * @param  Builder<Store>  $query
     * @return Builder<Store>
     */
    public function search(Builder $query, Request $request): Builder
    {
        $storeIds = str($request->input("storeId"))
            ->explode(",")
            ->filter();

        return $query
            ->when(
                $storeIds->isNotEmpty() && ! $storeIds->contains("All"),
                fn (Builder $query) => $query->whereIn("id", $storeIds)
            )
            ->when(
                $request->filled("name"),
                fn (Builder $query) => $query->where("name", "LIKE", "%" . $request->input("name") . "%")
            );
    }

    /**
     * Copy the sent fields onto the store.
     */
    protected function fill(Store $store, Request $request): void
    {
        collect(self::FIELDS)
            ->filter(fn (string $column, string $input) => $request->has($input))
            ->each(fn (string $column, string $input) => $store->{$column} = match ($input) {
                "isOpen", "offersDelivery", "offersPickup" => $request->boolean($input),
                "openingHours" => $request->input($input)
                    ? collect(Store::DAYS)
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
