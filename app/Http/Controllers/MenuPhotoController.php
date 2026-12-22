<?php

namespace App\Http\Controllers;

use App\Http\Services\FoodPhotoService;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Suggested photos for a dish, for the people who run a store.
 */
class MenuPhotoController extends Controller
{
    public function __construct(protected FoodPhotoService $service)
    {
        //
    }

    /**
     * Photos that match the dish, found by the AI's searches.
     */
    public function suggest(Request $request): Response
    {
        $this->ensureRunsAStore($request);

        $request->validate([
            "name" => ["required", "string", "max:255"],
            "category" => ["nullable", "string", "max:100"],
            "subcategory" => ["nullable", "string", "max:100"],
            "description" => ["nullable", "string", "max:1000"],
        ]);

        return response([
            "data" => $this->service->suggest(
                $request->input("name"),
                $request->input("category"),
                $request->input("subcategory"),
                $request->input("description"),
            ),
        ], 200);
    }

    protected function ensureRunsAStore(Request $request): void
    {
        abort_unless(Store::query()
            ->accessibleBy($request->user())
            ->exists(), 403, "Only stores can look for menu photos.");
    }
}
