<?php

namespace App\Http\Requests\MenuCategories;

use App\Models\Kitchen;
use App\Models\MenuCategory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMenuCategoryRequest extends FormRequest
{
    /**
     * Only someone managing the kitchen adds to its menu.
     */
    public function authorize(): bool
    {
        $kitchen = $this->kitchen();

        return ! $kitchen || $this->user()
            ->can("update", $kitchen);
    }

    public function kitchen(): ?Kitchen
    {
        return once(fn () => Kitchen::query()
            ->find($this->input("kitchenId")));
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
     * A subcategory goes under one of the kitchen's top-level categories
     * (one level deep).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "kitchenId" => ["required", "uuid", "exists:kitchens,id"],
            "parentId" => [
                "nullable",
                "uuid",
                function(string $attribute, mixed $value, Closure $fail): void {
                    $parent = $this->parent();

                    if (! $parent || $parent->kitchen_id !== $this->input("kitchenId") || $parent->parent_id) {
                        $fail("Pick one of this kitchen's main categories.");
                    }
                },
            ],
            "name" => ["required", "string", "max:100"],
        ];
    }
}
