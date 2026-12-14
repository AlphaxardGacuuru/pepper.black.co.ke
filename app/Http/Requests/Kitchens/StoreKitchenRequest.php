<?php

namespace App\Http\Requests\Kitchens;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreKitchenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => ["required", "string", "max:255"],
            "location" => ["required", "string", "max:255"],
            "phone" => ["required", "string", "max:20"],
            "description" => ["nullable", "string", "max:1000"],
            "deliveryFee" => ["nullable", "numeric", "min:0"],
            "isOpen" => ["sometimes", "boolean"],
        ];
    }
}
