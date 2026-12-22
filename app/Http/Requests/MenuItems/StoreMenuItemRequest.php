<?php

namespace App\Http\Requests\MenuItems;

use App\Models\Store;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMenuItemRequest extends FormRequest
{
    /**
     * Only someone managing the store adds to its menu.
     */
    public function authorize(): bool
    {
        $store = $this->store();

        return ! $store || $this->user()
            ->can("update", $store);
    }

    public function store(): ?Store
    {
        return once(fn () => Store::query()
            ->find($this->input("storeId")));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "storeId" => ["required", "uuid", "exists:stores,id"],
            ...self::itemRules(),
        ];
    }

    /**
     * Rules shared with UpdateMenuItemRequest.
     *
     * @return array<string, array<int, string>>
     */
    public static function itemRules(string $presence = "required"): array
    {
        return [
            "name" => [$presence, "string", "max:255"],
            "menuCategoryId" => ["nullable", "uuid", "exists:menu_categories,id"],
            "category" => ["nullable", "string", "max:100"],
            "description" => ["nullable", "string", "max:1000"],
            "price" => [$presence, "numeric", "min:0"],
            "isAvailable" => ["sometimes", "boolean"],
            "imageUploadId" => ["nullable", "integer", "exists:temporary_uploads,id"],
            "suggestedPhotoId" => ["nullable", "string", "regex:/^unsplash:[A-Za-z0-9_-]+$/"],
            "removeImage" => ["sometimes", "boolean"],
        ];
    }
}
