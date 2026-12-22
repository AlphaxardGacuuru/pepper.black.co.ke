<?php

namespace Database\Factories;

use App\Models\MenuCategory;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuCategory>
 */
class MenuCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            "store_id" => Store::factory(),
            "name" => fake()->unique()->randomElement([
                "Meals",
                "Snacks",
                "Drinks",
                "Breakfast",
                "Specials",
                "Sides",
            ]),
            "position" => 0,
            "is_available" => true,
        ];
    }
}
