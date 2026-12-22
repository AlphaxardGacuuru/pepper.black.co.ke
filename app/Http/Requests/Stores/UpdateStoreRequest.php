<?php

namespace App\Http\Requests\Stores;

use App\Models\Store;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreRequest extends FormRequest
{
    /**
     * Owners and staff may edit (StorePolicy::update()).
     */
    public function authorize(): bool
    {
        return $this->user()
            ->can("update", $this->store());
    }

    public function store(): Store
    {
        return once(fn () => Store::query()
            ->findOrFail($this->route("store")));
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
            ...StoreStoreRequest::fulfilmentRules(),
            "isOpen" => ["sometimes", "boolean"],
            ...StoreStoreRequest::openingHoursRules(),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [StoreStoreRequest::offersAFulfilment($this->store())];
    }
}
