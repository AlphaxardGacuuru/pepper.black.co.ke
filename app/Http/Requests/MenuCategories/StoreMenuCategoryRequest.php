<?php

namespace App\Http\Requests\MenuCategories;

use App\Models\MenuCategory;
use App\Models\Store;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMenuCategoryRequest extends FormRequest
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
     * The category it goes under, when it's a subcategory.
     */
    public function parent(): ?MenuCategory
    {
        return once(fn () => MenuCategory::query()
            ->find($this->input("parentId")));
    }

    /**
     * A subcategory goes under one of the store's top-level categories
     * (one level deep).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "storeId" => ["required", "uuid", "exists:stores,id"],
            "parentId" => [
                "nullable",
                "uuid",
                function(string $attribute, mixed $value, Closure $fail): void {
                    $parent = $this->parent();

                    if (! $parent || $parent->store_id !== $this->input("storeId") || $parent->parent_id) {
                        $fail("Pick one of this store's main categories.");
                    }
                },
            ],
            "name" => ["required", "string", "max:100"],
        ];
    }
}
