<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    /**
     * A few stores with menus and some orders, for local development.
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
            ->each(fn (User $user) => Store::factory()
                ->has(MenuItem::factory()->count(8))
                ->create(["user_id" => $user->id]))
            ->each(fn (User $user) => $user
                ->stores
                ->each(fn (Store $store) => Order::factory()
                    ->count(5)
                    ->forStore($store)
                    ->sequence(fn (Sequence $sequence) => ["number" => $sequence->index + 1])
                    ->create()));
    }
}
