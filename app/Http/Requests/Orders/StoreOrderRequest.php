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
 * A signed-in customer's order from a kitchen's public menu. Who they are
 * and where to deliver come with each order, since a house number changes.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function kitchen(): Kitchen
    {
        return once(fn () => Kitchen::findForCustomers($this->route("kitchen")));
    }

    /**
     * Orders that don't say how they're fulfilled are delivered, as before
     * pickup existed.
     */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(["fulfilment" => Order::DELIVERY]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Name and email come from the customer's (Google) account; the
            // phone from their profile, asked for only when it has none.
            "customerPhone" => [Rule::requiredIf(! $this->user()?->phone), "nullable", "string", "regex:/^\+?[0-9 ]{9,15}$/"],
            "fulfilment" => ["required", Rule::in(Order::FULFILMENTS)],
            "houseNumber" => ["exclude_unless:fulfilment," . Order::DELIVERY, "required", "string", "max:50"],
            "notes" => ["nullable", "string", "max:500"],
            "paymentMethod" => ["required", Rule::in(Order::PAYMENT_METHODS)],
            "items" => ["required", "array", "min:1", "max:50"],
            "items.*.menuItemId" => ["required", "uuid", "distinct"],
            "items.*.quantity" => ["required", "integer", "between:1,50"],
            // Agreed once, on sign up. Accounts made for staff never had the
            // chance, so they're asked on their first order instead.
            "terms" => [Rule::excludeIf(fn () => $this->user()?->terms_accepted_at !== null), "accepted"],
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
     * The kitchen must be taking orders and offer the chosen delivery or
     * pickup, and every item must be on its menu and available right now.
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

                if (! $this->kitchen()->isOpenNow()) {
                    $validator->errors()->add("items", $this->kitchen()->name . " isn't taking orders right now.");

                    return;
                }

                if (! in_array($this->input("fulfilment"), $this->kitchen()->fulfilments(), true)) {
                    $validator->errors()->add("fulfilment", $this->kitchen()->name . " doesn't offer " . $this->input("fulfilment") . ".");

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
