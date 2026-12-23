<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use App\Support\MyanmarNrc;
use App\Support\EmailUniqueness;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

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
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'address' => ['required', 'string', 'max:2000'],
            'state_region' => ['required', Rule::in(array_keys($locations))],
            'township' => ['required', Rule::in(array_values($locations[is_string($region) ? $region : '']['townships'] ?? []))],
            'role' => ['required', Rule::in(['CUSTOMER', 'FARMER'])],
            'nrc' => $this->input('role') === 'CUSTOMER'
                ? ['bail', 'required', 'string', function ($attribute, $value, $fail) {
                    $canonical = MyanmarNrc::canonicalize($value);
                    if (! $canonical) $fail(__('Enter a valid complete NRC number.'));
                    elseif (MyanmarNrc::isAssignedToAnotherUser($canonical)) $fail(__('This NRC number is already assigned to an account.'));
                }]
                : ['prohibited'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ];

        return $this->input('role') === 'FARMER'
            ? array_merge($rules, \App\Support\FarmerRegistration::rules($this->input('farm.state_region')))
            : $rules;
    }

    public function messages(): array
    {
        return [
            'email.unique' => __(EmailUniqueness::MESSAGE),
            'nrc_document.required' => __('Select one PDF containing both sides of your NRC.'),
            'nrc_document.uploaded' => $this->uploadFailureMessage('nrc_document', __('NRC PDF')),
            'nrc_document.file' => __('Select a valid NRC PDF file.'),
            'nrc_document.mimes' => __('The NRC document must be a PDF.'),
            'nrc_document.extensions' => __('The NRC document must have a .pdf extension.'),
            'nrc_document.max' => __('The NRC PDF must be 5 MB or smaller.'),
            'farm_photo.uploaded' => $this->uploadFailureMessage('farm_photo', __('Farm photo')),
            'farm_photo.image' => __('Select a valid JPG, PNG, or WebP farm photo.'),
            'farm_photo.mimes' => __('The farm photo must be JPG, PNG, or WebP.'),
            'farm_photo.extensions' => __('The farm photo must have a JPG, PNG, or WebP extension.'),
            'farm_photo.max' => __('The farm photo must be 5 MB or smaller.'),
            'farm_photo.dimensions' => __('The farm photo must be no larger than 6000 × 6000 pixels.'),
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->input('role') === 'FARMER') {
            foreach (['nrc_document', 'farm_photo'] as $field) {
                $error = $this->uploadError($field);
                if ($error !== null && $error !== UPLOAD_ERR_OK) {
                    Log::warning('Farmer registration file upload failed', [
                        'field' => $field,
                        'php_upload_error' => $error,
                    ]);
                }
            }
        }

        parent::failedValidation($validator);
    }

    private function uploadFailureMessage(string $field, string $label): string
    {
        return match ($this->uploadError($field)) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => __(':file exceeded the server upload limit. Select it again.', ['file' => $label]),
            UPLOAD_ERR_PARTIAL => __(':file was only partially uploaded. Select it again and retry.', ['file' => $label]),
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => __('The server could not receive :file. Please try again later.', ['file' => $label]),
            default => __(':file could not be uploaded. Select it again and retry.', ['file' => $label]),
        };
    }

    private function uploadError(string $field): ?int
    {
        $file = $this->file($field);

        return $file instanceof UploadedFile ? $file->getError() : null;
    }
}
