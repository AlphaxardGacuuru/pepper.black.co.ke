<?php

namespace App\Http\Requests\Orders;

use App\Models\Kitchen;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A customer's order from a kitchen's public menu. Customers have no
 * account: who they are and where to deliver come with the order.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function kitchen(): Kitchen
    {
        return once(fn () => Kitchen::query()
            ->where("slug", $this->route("slug"))
            ->firstOrFail());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "customerName" => ["required", "string", "max:255"],
            "customerPhone" => ["required", "string", "regex:/^\+?[0-9 ]{9,15}$/"],
            "customerEmail" => ["nullable", "email", "max:255"],
            "houseNumber" => ["required", "string", "max:50"],
            "notes" => ["nullable", "string", "max:500"],
            "paymentMethod" => ["required", Rule::in(Order::PAYMENT_METHODS)],
            "items" => ["required", "array", "min:1", "max:50"],
            "items.*.menuItemId" => ["required", "uuid", "distinct"],
            "items.*.quantity" => ["required", "integer", "between:1,50"],
            "terms" => ["accepted"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            "customerPhone.regex" => "Enter a phone number like 0712 345 678.",
            "items.required" => "Add something to your order.",
            "terms.accepted" => "Please accept the Terms of Service and Privacy Policy to place your order.",
        ];
    }

    /**
     * The kitchen must be taking orders, and every item must be on its menu
     * and available right now.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function(Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->kitchen()->is_open) {
                    $validator->errors()->add("items", $this->kitchen()->name . " isn't taking orders right now.");

                    return;
                }

                $availableIds = MenuItem::query()
                    ->where("kitchen_id", $this->kitchen()->id)
                    ->available()
                    ->whereIn("id", collect($this->input("items"))->pluck("menuItemId"))
                    ->pluck("id");

                collect($this->input("items"))
                    ->reject(fn (array $item) => $availableIds->contains($item["menuItemId"]))
                    ->keys()
                    ->each(fn (int $index) => $validator
                        ->errors()
                        ->add("items.{$index}.menuItemId", "This item is no longer available."));
            },
        ];
    }
}
