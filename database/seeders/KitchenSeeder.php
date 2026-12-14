<?php

namespace Database\Seeders;

use App\Models\Kitchen;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class KitchenSeeder extends Seeder
{
    /**
     * A few kitchens with menus and some orders, for local development.
     *
     * @return void
     */
    public function run()
    {
        User::query()
            ->whereNotIn("email", [
                "al@pepper.black.co.ke",
                "alphaxardgacuuru47@gmail.com",
            ])
            ->limit(3)
            ->get()
            ->each(fn (User $user) => Kitchen::factory()
                ->has(MenuItem::factory()->count(8))
                ->create(["user_id" => $user->id]))
            ->each(fn (User $user) => $user
                ->kitchens
                ->each(fn (Kitchen $kitchen) => Order::factory()
                    ->count(5)
                    ->forKitchen($kitchen)
                    ->sequence(fn (Sequence $sequence) => ["number" => $sequence->index + 1])
                    ->create()));
    }
}
