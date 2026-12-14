<?php

namespace App\Http\Requests\MenuItems;

use App\Models\MenuItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuItemRequest extends FormRequest
{
    /**
     * Whoever manages the item's kitchen (MenuItemPolicy::update()).
     */
    public function authorize(): bool
    {
        return $this->user()
            ->can("update", $this->menuItem());
    }

    public function menuItem(): MenuItem
    {
        return once(fn () => MenuItem::query()
            ->findOrFail($this->route("menu_item")));
    }

    /**
     * Every field is optional; only the ones sent are changed.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return StoreMenuItemRequest::itemRules("sometimes");
    }
}
