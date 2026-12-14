<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return ($this->user()?->hasRole(User::ROLE_ADMIN) ?? false)
            && $target instanceof User
            && $target->role !== User::ROLE_FARMER
            && in_array($target->role, User::MANAGEABLE_ROLES, true);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, $this->route('user')->role === User::ROLE_CUSTOMER ? User::STATUS_BANNED : User::STATUS_SUSPENDED])],
            'role' => ['prohibited'],
            'selling_enabled' => ['prohibited'],
            'is_online' => ['prohibited'],
            'search_filter' => ['nullable', 'string', 'max:120'],
            'role_filter' => ['nullable', Rule::in(User::MANAGEABLE_ROLES)],
            'role_view_filter' => ['sometimes', 'boolean'],
            'status_filter' => ['nullable', Rule::in([User::STATUS_ACTIVE, User::STATUS_SUSPENDED, User::STATUS_BANNED])],
        ];
    }
}
