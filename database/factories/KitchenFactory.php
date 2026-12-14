<?php

namespace Database\Factories;

use App\Models\Kitchen;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kitchen>
 */
class KitchenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            "user_id" => User::factory(),
            "name" => "Mama " . fake()->firstName() . "'s Kitchen",
            "location" => fake()->streetName(),
            "phone" => "07" . fake()->numerify("########"),
            "description" => fake()->sentence(),
            "delivery_fee" => fake()->randomElement([0, 20, 50]),
            "is_open" => true,
        ];
    }

    /**
     * A kitchen not taking orders.
     *
     * @return static
     */
    public function closed()
    {
        return $this->state(fn (array $attributes) => [
            "is_open" => false,
        ]);
    }
}
