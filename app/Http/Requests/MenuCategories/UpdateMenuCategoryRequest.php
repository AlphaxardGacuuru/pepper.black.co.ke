<?php

namespace App\Http\Requests\MenuCategories;

use App\Http\Services\MenuCategoryService;
use App\Models\MenuCategory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuCategoryRequest extends FormRequest
{
    /**
     * Whoever manages the category's kitchen (MenuCategoryPolicy::update()).
     */
    public function authorize(): bool
    {
        return $this->user()
            ->can("update", $this->menuCategory());
    }

    public function menuCategory(): MenuCategory
    {
        return once(fn () => MenuCategory::query()
            ->findOrFail($this->route("menu_category")));
    }

    /**
     * Every field is optional; only the ones sent are changed. A new name
     * can't be one its siblings already have.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => [
                "sometimes",
                "required",
                "string",
                "max:100",
                function(string $attribute, mixed $value, Closure $fail): void {
                    $taken = MenuCategory::query()
                        ->where("kitchen_id", $this->menuCategory()->kitchen_id)
                        ->where("parent_id", $this->menuCategory()->parent_id)
                        ->whereKeyNot($this->menuCategory()->id)
                        ->whereRaw("LOWER(name) = ?", [mb_strtolower(MenuCategoryService::clean($value))])
                        ->exists();

                    if ($taken) {
                        $fail("There's already a category with that name.");
                    }
                },
            ],
            "isAvailable" => ["sometimes", "boolean"],
        ];
    }
}
