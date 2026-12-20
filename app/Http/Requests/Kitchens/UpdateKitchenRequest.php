<?php

namespace App\Http\Requests\Kitchens;

use App\Models\Kitchen;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateKitchenRequest extends FormRequest
{
    /**
     * Owners and staff may edit (KitchenPolicy::update()).
     */
    public function authorize(): bool
    {
        return $this->user()
            ->can("update", $this->kitchen());
    }

    public function kitchen(): Kitchen
    {
        return once(fn () => Kitchen::query()
            ->findOrFail($this->route("kitchen")));
    }

    /**
     * Every field is optional; only the ones sent are changed.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => ["sometimes", "required", "string", "max:255"],
            "location" => ["sometimes", "required", "string", "max:255"],
            "phone" => ["sometimes", "required", "string", "max:20"],
            "description" => ["nullable", "string", "max:1000"],
            "deliveryFee" => ["sometimes", "nullable", "numeric", "min:0"],
            ...StoreKitchenRequest::fulfilmentRules(),
            "isOpen" => ["sometimes", "boolean"],
            ...StoreKitchenRequest::openingHoursRules(),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [StoreKitchenRequest::offersAFulfilment($this->kitchen())];
    }
}
