<?php

namespace App\Http\Requests\Customer;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SaveFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_CUSTOMER) && $this->user()->isActive();
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'message' => ['required', 'string', 'max:5000'],
            'public_consent' => ['required', 'boolean'],
            'revision' => [$this->isMethod('PUT') ? 'required' : 'nullable', 'string', 'size:64'],
            'status' => ['prohibited'], 'user_id' => ['prohibited'],
            'moderated_by' => ['prohibited'], 'moderated_at' => ['prohibited'], 'demo_key' => ['prohibited'],
        ];
    }
}
