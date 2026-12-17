<?php

namespace App\Http\Controllers;

use App\Http\Services\FoodPhotoService;
use App\Models\Kitchen;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Suggested photos for a dish, for the people who run a kitchen.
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
        $this->ensureRunsAKitchen($request);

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

    protected function ensureRunsAKitchen(Request $request): void
    {
        abort_unless(Kitchen::query()
            ->accessibleBy($request->user())
            ->exists(), 403, "Only kitchens can look for menu photos.");
    }
}
