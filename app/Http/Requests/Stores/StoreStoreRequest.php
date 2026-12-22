<?php

namespace App\Http\Requests\Stores;

use App\Models\Store;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStoreRequest extends FormRequest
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
        return [self::offersAFulfilment(new Store)];
    }

    /**
     * Delivery and pickup switches, shared with UpdateStoreRequest.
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
     * A store offers delivery, pickup or both: switching off the one it
     * has left isn't allowed. Switches not sent keep the store's value.
     */
    public static function offersAFulfilment(Store $store): callable
    {
        return function(Validator $validator) use ($store): void {
            $data = $validator->getData();

            $offersDelivery = filter_var($data["offersDelivery"] ?? $store->offers_delivery, FILTER_VALIDATE_BOOLEAN);
            $offersPickup = filter_var($data["offersPickup"] ?? $store->offers_pickup, FILTER_VALIDATE_BOOLEAN);

            if (! $offersDelivery && ! $offersPickup) {
                $validator
                    ->errors()
                    ->add("offersDelivery", "Offer delivery, pickup or both.");
            }
        };
    }

    /**
     * Working days and hours, shared with UpdateStoreRequest: null for no
     * set hours, else each day (mon to sun) as null for a day off or its
     * opening and closing times. Closing before opening runs past midnight.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function openingHoursRules(): array
    {
        return [
            "openingHours" => ["sometimes", "nullable", "array:" . implode(",", Store::DAYS)],
            ...collect(Store::DAYS)
                ->mapWithKeys(fn (string $day) => [
                    "openingHours.{$day}" => ["nullable", "array:open,close"],
                    "openingHours.{$day}.open" => ["required_with:openingHours.{$day}", "date_format:H:i"],
                    "openingHours.{$day}.close" => ["required_with:openingHours.{$day}", "date_format:H:i", "different:openingHours.{$day}.open"],
                ])
                ->all(),
        ];
    }
}
