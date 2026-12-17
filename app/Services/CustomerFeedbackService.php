<?php

namespace App\Services;

use App\Models\{CustomerFeedback, User};
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

class CustomerFeedbackService
{
    public function submit(User $customer, array $data, ?CustomerFeedback $feedback = null): CustomerFeedback
    {
        return DB::transaction(function () use ($customer, $data, $feedback) {
            $actor = User::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if ($feedback) {
                $feedback = CustomerFeedback::whereKey($feedback->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($actor)->authorize('update', $feedback);
                $this->checkRevision($feedback, $data['revision'] ?? '');
            } else {
                Gate::forUser($actor)->authorize('create', CustomerFeedback::class);
                $feedback = new CustomerFeedback();
            }
            $feedback->forceFill([
                'user_id' => $actor->id, 'rating' => $data['rating'], 'message' => trim($data['message']),
                'public_consent' => (bool)$data['public_consent'], 'status' => 'PENDING',
                'moderated_by' => null, 'moderated_at' => null,
            ])->save();
            return $feedback;
        }, 3);
    }

    public function moderate(User $admin, CustomerFeedback $feedback, string $action, string $revision): void
    {
        DB::transaction(function () use ($admin, $feedback, $action, $revision) {
            $actor = User::whereKey($admin->id)->lockForUpdate()->firstOrFail();
            $locked = CustomerFeedback::whereKey($feedback->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('moderate', $locked);
            $this->checkRevision($locked, $revision);
            $next = ['show' => 'APPROVED', 'hide' => 'HIDDEN'][$action] ?? null;
            if (!$next) throw ValidationException::withMessages(['feedback' => 'Unsupported moderation action.']);
            if ($action === 'show' && ! $locked->public_consent) {
                throw ValidationException::withMessages(['feedback' => 'Customer consent is required before showing feedback publicly.']);
            }
            if ($locked->status === $next) return;
            $locked->forceFill(['status' => $next, 'moderated_by' => $actor->id, 'moderated_at' => now()])->save();
        }, 3);
    }

    private function checkRevision(CustomerFeedback $feedback, string $revision): void
    {
        if (!hash_equals($feedback->revision(), $revision)) {
            throw ValidationException::withMessages(['feedback' => 'This feedback has changed. Refresh and review the latest version.']);
        }
    }
}
