<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $subtotal = fake()->randomElement([100, 250, 400, 650]);

        return [
            "store_id" => Store::factory(),
            "number" => fn (array $attributes) => (Order::query()
                ->where("store_id", $attributes["store_id"])
                ->max("number") ?? 0) + 1,
            "customer_name" => fake()->name(),
            "customer_phone" => "07" . fake()->numerify("########"),
            "customer_email" => fake()->safeEmail(),
            "house_number" => fake()->randomElement(["A", "B", "C"]) . fake()->numberBetween(1, 40),
            "notes" => null,
            "status" => Order::PENDING,
            "payment_method" => fake()->randomElement(Order::PAYMENT_METHODS),
            "subtotal" => $subtotal,
            "delivery_fee" => 0,
            "total" => $subtotal,
        ];
    }

    /**
     * An order on the given store, numbered after its last order.
     *
     * @return static
     */
    public function forStore(Store $store)
    {
        return $this->state(fn (array $attributes) => [
            "store_id" => $store->id,
        ]);
    }

    /**
     * @return static
     */
    public function status(string $status)
    {
        return $this->state(fn (array $attributes) => [
            "status" => $status,
        ]);
    }
}
