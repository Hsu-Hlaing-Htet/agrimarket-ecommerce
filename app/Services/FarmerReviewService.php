<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FarmerReviewService
{
    public function review(User $admin, User $farmer, int $submissionId, string $decision, ?string $reason): void
    {
        DB::transaction(function () use ($admin, $farmer, $submissionId, $decision, $reason): void {
            $actor = User::query()->whereKey($admin->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->hasRole(User::ROLE_ADMIN) && $actor->isActive(), 403);
            $farmer = User::query()->whereKey($farmer->id)->lockForUpdate()->firstOrFail();
            abort_unless($farmer->hasRole(User::ROLE_FARMER), 404);
            $submission = $farmer->kycSubmissions()->latest('id')->lockForUpdate()->first();
            if (! $submission || $submission->id !== $submissionId || $submission->status !== 'PENDING') {
                throw ValidationException::withMessages(['application' => 'This application has already changed. Refresh before reviewing.']);
            }
            if (! in_array($decision, ['APPROVED', 'REJECTED'], true)) {
                throw ValidationException::withMessages(['decision' => 'Invalid review decision.']);
            }
            $reason = trim($reason ?? '');
            if (($decision === 'REJECTED' && $reason === '') || mb_strlen($reason) > 2000) {
                throw ValidationException::withMessages(['reason' => 'Provide a rejection reason of at most 2000 characters.']);
            }
            $submission->update([
                'status' => $decision,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'rejection_reason' => $decision === 'REJECTED' ? $reason : null,
            ]);
            // Review never changes suspension or banning. canSell also checks account status.
            $farmer->selling_enabled = $decision === 'APPROVED';
            $farmer->save();
        });
    }

    public function accountAction(User $admin, User $farmer, string $action, string $expectedStatus, ?string $reason): void
    {
        DB::transaction(function () use ($admin, $farmer, $action, $expectedStatus, $reason): void {
            $actor = User::query()->whereKey($admin->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->hasRole(User::ROLE_ADMIN) && $actor->isActive(), 403);
            $farmer = User::query()->whereKey($farmer->id)->lockForUpdate()->firstOrFail();
            abort_unless($farmer->hasRole(User::ROLE_FARMER), 404);
            if ($farmer->latestKycSubmission?->status !== 'APPROVED') {
                throw ValidationException::withMessages(['action' => 'Account actions require an approved farmer application.']);
            }
            $transitions = [
                'suspend' => ['ACTIVE' => 'SUSPENDED'],
                'ban' => ['ACTIVE' => 'BANNED', 'SUSPENDED' => 'BANNED'],
                'reactivate' => ['SUSPENDED' => 'ACTIVE'],
                'unban' => ['BANNED' => 'SUSPENDED'],
            ];
            $next = $transitions[$action][$farmer->account_status] ?? null;
            if (! $next || $farmer->account_status !== $expectedStatus) {
                throw ValidationException::withMessages(['action' => 'This account has changed or the action is not allowed.']);
            }
            $reason = trim($reason ?? '');
            if ((in_array($action, ['suspend', 'ban'], true) && $reason === '') || mb_strlen($reason) > 2000) {
                throw ValidationException::withMessages(['reason' => 'Provide a reason of at most 2000 characters.']);
            }
            $farmer->farmerAccountActions()->create([
                'admin_id' => $actor->id, 'action' => $action,
                'previous_status' => $farmer->account_status, 'new_status' => $next,
                'reason' => $reason ?: null,
            ]);
            $farmer->account_status = $next;
            $farmer->save();
        });
    }
}
