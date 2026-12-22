<?php

namespace Database\Factories;

use App\Models\Store;
use App\Models\User;
use App\Models\UserStore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserStore>
 */
class UserStoreFactory extends Factory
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
            "store_id" => Store::factory(),
            "type" => "staff",
        ];
    }
}
