<?php

namespace Database\Factories;

use App\Models\Kitchen;
use App\Models\MenuCategory;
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
            "kitchen_id" => Kitchen::factory(),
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
