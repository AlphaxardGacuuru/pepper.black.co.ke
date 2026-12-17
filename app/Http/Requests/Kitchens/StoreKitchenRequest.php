<?php

namespace App\Http\Requests\Kitchens;

use App\Models\Kitchen;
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
            ...self::openingHoursRules(),
        ];
    }

    /**
     * Working days and hours, shared with UpdateKitchenRequest: null for no
     * set hours, else each day (mon to sun) as null for a day off or its
     * opening and closing times. Closing before opening runs past midnight.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function openingHoursRules(): array
    {
        return [
            "openingHours" => ["sometimes", "nullable", "array:" . implode(",", Kitchen::DAYS)],
            ...collect(Kitchen::DAYS)
                ->mapWithKeys(fn (string $day) => [
                    "openingHours.{$day}" => ["nullable", "array:open,close"],
                    "openingHours.{$day}.open" => ["required_with:openingHours.{$day}", "date_format:H:i"],
                    "openingHours.{$day}.close" => ["required_with:openingHours.{$day}", "date_format:H:i", "different:openingHours.{$day}.open"],
                ])
                ->all(),
        ];
    }
}
