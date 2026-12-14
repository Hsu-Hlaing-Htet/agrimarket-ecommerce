<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        $this->merge([
            'email' => is_string($email) ? mb_strtolower(trim($email)) : $email,
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'gender' => ['nullable', Rule::in(['MALE', 'FEMALE', 'OTHER'])],
            'email' => ['required', 'string', 'email:rfc', 'max:254', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9][0-9\s().-]{6,30}$/'],
            'address' => ['required', 'string', 'max:2000'],
            'township' => ['required', 'string', 'max:100'],
            'role' => ['required', Rule::in(['CUSTOMER', 'FARMER'])],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ];

        return $this->input('role') === 'FARMER'
            ? array_merge($rules, \App\Support\FarmerRegistration::rules($this->input('farm.state_region')))
            : $rules;
    }
}
