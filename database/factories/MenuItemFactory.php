<?php

namespace Database\Factories;

use App\Models\Kitchen;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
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
            "name" => fake()->randomElement([
                "Chapati",
                "Pilau",
                "Beef stew",
                "Githeri",
                "Mandazi",
                "Ugali & sukuma",
                "Chicken & chips",
                "Tea",
                "Samosa",
                "Rice & beans",
            ]),
            "category" => fake()->randomElement(["Meals", "Snacks", "Drinks"]),
            "description" => fake()->sentence(),
            "price" => fake()->randomElement([20, 50, 80, 120, 150, 250, 350]),
            "is_available" => true,
        ];
    }

    /**
     * Sold out or off the menu for now.
     *
     * @return static
     */
    public function unavailable()
    {
        return $this->state(fn (array $attributes) => [
            "is_available" => false,
        ]);
    }
}
