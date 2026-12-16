<?php

namespace App\Policies;

use App\Models\{CustomerFeedback, User};

class CustomerFeedbackPolicy
{
    public function viewAny(User $user): bool { return $user->isActive() && $user->hasRole(User::ROLE_ADMIN); }
    public function create(User $user): bool { return $user->isActive() && $user->hasRole(User::ROLE_CUSTOMER); }
    public function view(User $user, CustomerFeedback $feedback): bool
    {
        return $this->viewAny($user) || $this->update($user, $feedback);
    }
    public function update(User $user, CustomerFeedback $feedback): bool
    {
        return $this->create($user) && $feedback->user_id === $user->id;
    }
    public function moderate(User $user, CustomerFeedback $feedback): bool
    {
        return $this->viewAny($user) && $feedback->user_id !== $user->id;
    }
}
