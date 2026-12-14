<?php

namespace Database\Factories;

use App\Models\Kitchen;
use App\Models\User;
use App\Models\UserKitchen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserKitchen>
 */
class UserKitchenFactory extends Factory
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
            "kitchen_id" => Kitchen::factory(),
            "type" => "staff",
        ];
    }
}
