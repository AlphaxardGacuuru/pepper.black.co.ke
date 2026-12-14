<?php

namespace App\Http\Requests\Settings;

use App\Enums\EmailNotificationCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Every optional email category, each one on its own so the settings
     * page can save a single toggle. The platform summary keys are for the
     * super admin only.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isSuperAdmin = $this->user()->isSuperAdmin();

        return collect(EmailNotificationCategory::cases())
            ->mapWithKeys(fn (EmailNotificationCategory $category) => [
                $category->settingsKey() => $category->isSuperAdminOnly()
                    ? [Rule::prohibitedIf(! $isSuperAdmin), 'sometimes', 'boolean']
                    : ['sometimes', 'boolean'],
            ])
            ->all();
    }

    /**
     * The validated preferences as real booleans ("1", "true" and so on
     * pass the boolean rule but should not be stored as strings).
     *
     * @return array<string, bool>
     */
    public function preferences(): array
    {
        return array_map(
            fn ($value) => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            $this->validated()
        );
    }
}
