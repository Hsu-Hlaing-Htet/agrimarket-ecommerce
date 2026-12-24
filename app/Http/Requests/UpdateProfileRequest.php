<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $isMarketplaceUser = $this->user()->hasRole('CUSTOMER', 'FARMER');
        $locations = \App\Support\FarmerRegistration::locations();
        $region = $this->input('state_region');
        $townships = array_values($locations[is_string($region) ? $region : '']['townships'] ?? []);
        if ($region === 'MMR013') $townships = [...$townships, 'Kamayut', 'Shwe Pyi Thar']; // Existing account spellings.

        return [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'gender' => ['nullable', Rule::in(['MALE', 'FEMALE', 'OTHER'])],
            'email' => ['prohibited'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9][0-9\s().-]{6,30}$/'],
            'profile_photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'address' => [$isMarketplaceUser ? 'required' : 'prohibited', 'string', 'max:2000'],
            'state_region' => [$isMarketplaceUser ? 'required' : 'prohibited', Rule::in(array_keys($locations))],
            'township' => [$isMarketplaceUser ? 'required' : 'prohibited', Rule::in($townships)],
            'current_password' => ['prohibited'],
            'password' => ['prohibited'],
            'password_confirmation' => ['prohibited'],
        ];
    }
}
