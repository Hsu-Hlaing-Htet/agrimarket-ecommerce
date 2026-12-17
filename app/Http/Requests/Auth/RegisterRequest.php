<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use App\Support\MyanmarNrc;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $nrc = $this->input('nrc');
        $farmerNrc = $this->input('nrc_number');

        $this->merge([
            'email' => is_string($email) ? mb_strtolower(trim($email)) : $email,
            'nrc' => is_string($nrc) ? (MyanmarNrc::canonicalize($nrc) ?? trim($nrc)) : $nrc,
            'nrc_number' => is_string($farmerNrc) ? (MyanmarNrc::canonicalize($farmerNrc) ?? trim($farmerNrc)) : $farmerNrc,
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $locations = \App\Support\FarmerRegistration::locations();
        $region = $this->input('state_region');
        $rules = [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'gender' => ['nullable', Rule::in(['MALE', 'FEMALE', 'OTHER'])],
            'email' => ['required', 'string', 'email:rfc', 'max:254', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9][0-9\s().-]{6,30}$/'],
            'address' => ['required', 'string', 'max:2000'],
            'state_region' => ['required', Rule::in(array_keys($locations))],
            'township' => ['required', Rule::in(array_values($locations[is_string($region) ? $region : '']['townships'] ?? []))],
            'role' => ['required', Rule::in(['CUSTOMER', 'FARMER'])],
            'nrc' => $this->input('role') === 'CUSTOMER'
                ? ['bail', 'required', 'string', function ($attribute, $value, $fail) {
                    $canonical = MyanmarNrc::canonicalize($value);
                    if (! $canonical) $fail('Enter a valid complete NRC number.');
                    elseif (MyanmarNrc::isAssignedToAnotherUser($canonical)) $fail('This NRC number is already assigned to an account.');
                }]
                : ['prohibited'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ];

        return $this->input('role') === 'FARMER'
            ? array_merge($rules, \App\Support\FarmerRegistration::rules($this->input('farm.state_region')))
            : $rules;
    }
}
