<?php

namespace App\Http\Requests\Kitchens;

use App\Models\Kitchen;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            ...self::fulfilmentRules(),
            "isOpen" => ["sometimes", "boolean"],
            ...self::openingHoursRules(),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [self::offersAFulfilment(new Kitchen)];
    }

    /**
     * Delivery and pickup switches, shared with UpdateKitchenRequest.
     *
     * @return array<string, array<int, string>>
     */
    public static function fulfilmentRules(): array
    {
        return [
            "offersDelivery" => ["sometimes", "boolean"],
            "offersPickup" => ["sometimes", "boolean"],
        ];
    }

    /**
     * A kitchen offers delivery, pickup or both: switching off the one it
     * has left isn't allowed. Switches not sent keep the kitchen's value.
     */
    public static function offersAFulfilment(Kitchen $kitchen): callable
    {
        return function(Validator $validator) use ($kitchen): void {
            $data = $validator->getData();

            $offersDelivery = filter_var($data["offersDelivery"] ?? $kitchen->offers_delivery, FILTER_VALIDATE_BOOLEAN);
            $offersPickup = filter_var($data["offersPickup"] ?? $kitchen->offers_pickup, FILTER_VALIDATE_BOOLEAN);

            if (! $offersDelivery && ! $offersPickup) {
                $validator
                    ->errors()
                    ->add("offersDelivery", "Offer delivery, pickup or both.");
            }
        };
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
