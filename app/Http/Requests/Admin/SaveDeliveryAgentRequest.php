<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveDeliveryAgentRequest extends FormRequest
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
        $agent = $this->route('deliveryAgent');

        return ($this->user()?->hasRole(User::ROLE_ADMIN) ?? false)
            && ($agent === null || ($agent instanceof User && $agent->role === User::ROLE_DELIVERY_AGENT));
    }

    public function rules(): array
    {
        $agent = $this->route('deliveryAgent');
        $emailRule = Rule::unique('users', 'email');

        if ($agent instanceof User) {
            $emailRule->ignore($agent->getKey());
        }

        $passwordRules = $agent instanceof User
            ? ['nullable', 'string', Password::min(12)->letters()->numbers(), 'confirmed']
            : ['required', 'string', Password::min(12)->letters()->numbers(), 'confirmed'];

        return [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:254', $emailRule],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\\+?[0-9][0-9\\s().-]{6,30}$/'],
            'password' => $passwordRules,
            'password_confirmation' => ['nullable', 'string'],
            'role' => ['prohibited'],
            'account_status' => ['prohibited'],
            'selling_enabled' => ['prohibited'],
            'is_online' => ['prohibited'],
            'address' => ['prohibited'],
            'township' => ['prohibited'],
        ];
    }
}
