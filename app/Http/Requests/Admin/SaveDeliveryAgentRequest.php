<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\MyanmarNrc;
use App\Support\EmailUniqueness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDeliveryAgentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $nrc = $this->input('nrc');

        $this->merge([
            'email' => is_string($email) ? mb_strtolower(trim($email)) : $email,
            'nrc' => is_string($nrc) ? (MyanmarNrc::canonicalize($nrc) ?? trim($nrc)) : $nrc,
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

        return [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'gender' => ['nullable', Rule::in(['MALE', 'FEMALE', 'OTHER'])],
            'email' => ['required', 'string', 'email:rfc', 'max:254', $emailRule],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\\+?[0-9][0-9\\s().-]{6,30}$/'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nrc' => [
                'bail',
                'required',
                'string',
                'max:40',
                function (string $attribute, mixed $value, \Closure $fail) use ($agent): void {
                    $canonicalNrc = MyanmarNrc::canonicalize($value);

                    if ($canonicalNrc === null) {
                        $fail('Enter a valid NRC number using the listed reference data.');

                        return;
                    }

                    $fingerprint = MyanmarNrc::fingerprint($canonicalNrc);
                    $query = User::query()->where('nrc_fingerprint', $fingerprint);

                    if ($agent instanceof User) {
                        $query->where('id', '<>', $agent->getKey());
                    }

                    if ($query->exists()) {
                        $fail('This NRC number is already assigned to an account.');
                    }
                },
            ],
            'password' => ['prohibited'],
            'password_confirmation' => ['prohibited'],
            'role' => ['prohibited'],
            'account_status' => ['prohibited'],
            'selling_enabled' => ['prohibited'],
            'is_online' => ['prohibited'],
            'address' => ['nullable', 'string', 'max:2000'],
            'township' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => EmailUniqueness::MESSAGE];
    }
}
