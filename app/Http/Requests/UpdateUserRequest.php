<?php

namespace App\Http\Requests;

use App\Concerns\PasswordValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Users update their own account; the platform owner can update anyone.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ((string) $user->id === (string) $this->route('user') || $user->isSuperAdmin());
    }

    public function rules(): array
    {
        // The users/{user} route; the unique rules must skip this user's own row.
        $id = $this->route('user');
        $rules = [
            'name' => [
                'nullable',
                'string',
                'max:255',
            ],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                'unique:users,email,'.$id,
            ],
            'phone' => [
                'nullable',
                'unique:users,phone,'.$id,
                'regex:/^\d{10}$/',
            ],
            'userRoles' => ['sometimes', 'array'],
            'userRoles.*' => ['string', 'exists:roles,name'],
        ];
        if ($this->filled('password')) {
            $rules['password'] = $this->passwordRules();
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a valid 10-digit phone number',
        ];
    }
}
