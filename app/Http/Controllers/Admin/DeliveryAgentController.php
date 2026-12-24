<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDeliveryAgentRequest;
use App\Models\User;
use App\Support\MyanmarNrc;
use App\Support\EmailUniqueness;
use Illuminate\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Illuminate\Validation\ValidationException;

class DeliveryAgentController extends Controller
{
    public function create(): View
    {
        return view('admin.users.delivery-agent-form', ['agent' => new User()]);
    }

    public function edit(User $deliveryAgent): View
    {
        abort_unless($deliveryAgent->role === User::ROLE_DELIVERY_AGENT, 404);

        return view('admin.users.delivery-agent-form', ['agent' => $deliveryAgent]);
    }

    public function store(SaveDeliveryAgentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $agent = DB::transaction(function () use ($data): User {
                $agent = new User();
                $this->fillAgentProfile($agent, $data);
                $agent->role = User::ROLE_DELIVERY_AGENT;
                $agent->account_status = User::STATUS_ACTIVE;
                $agent->selling_enabled = null;
                $agent->is_online = false;
                $agent->email_verified_at = null;
                $agent->password = Hash::make(app()->environment('local') ? 'p@ssword' : Str::random(64));
                $agent->save();

                return $agent;
            });
        } catch (QueryException $exception) {
            if (EmailUniqueness::isConflict($exception)) {
                throw ValidationException::withMessages(['email' => EmailUniqueness::MESSAGE]);
            }
            if ($this->isNrcFingerprintConflict($exception)) {
                return back()
                    ->withInput()
                    ->withErrors(['nrc' => 'This NRC number is already assigned to an account.']);
            }

            throw $exception;
        }

        $passwordResetSent = false;

        try {
            $passwordResetSent = Password::sendResetLink(['email' => $agent->email]) === Password::RESET_LINK_SENT;
        } catch (TransportExceptionInterface) {
            $passwordResetSent = false;
        }

        try {
            $agent->sendEmailVerificationNotification();
            $verificationSent = true;
        } catch (TransportExceptionInterface) {
            $verificationSent = false;
        }

        return redirect()
            ->route('admin.delivery-agents.index')
            ->with('status', $passwordResetSent && $verificationSent
                ? 'delivery-agent-created'
                : 'delivery-agent-created-notification-failed');
    }

    public function update(SaveDeliveryAgentRequest $request, User $deliveryAgent): RedirectResponse
    {
        abort_unless($deliveryAgent->role === User::ROLE_DELIVERY_AGENT, 404);

        $data = $request->validated();
        $emailChanged = $deliveryAgent->email !== $data['email'];

        try {
            DB::transaction(function () use ($deliveryAgent, $data, $emailChanged): void {
                $this->fillAgentProfile($deliveryAgent, $data);

                if ($emailChanged) {
                    $deliveryAgent->email_verified_at = null;
                }

                $deliveryAgent->save();
            });
        } catch (QueryException $exception) {
            if (EmailUniqueness::isConflict($exception)) {
                throw ValidationException::withMessages(['email' => EmailUniqueness::MESSAGE]);
            }
            if ($this->isNrcFingerprintConflict($exception)) {
                return back()
                    ->withInput()
                    ->withErrors(['nrc' => 'This NRC number is already assigned to an account.']);
            }

            throw $exception;
        }

        if ($emailChanged) {
            try {
                $deliveryAgent->sendEmailVerificationNotification();
            } catch (TransportExceptionInterface) {
                return redirect()
                    ->route('admin.delivery-agents.index')
                    ->with('status', 'delivery-agent-email-updated-notification-failed');
            }
        }

        return redirect()
            ->route('admin.delivery-agents.index')
            ->with('status', $emailChanged ? 'delivery-agent-email-updated' : 'delivery-agent-updated');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fillAgentProfile(User $agent, array $data): void
    {
        $agent->fill(Arr::except($data, ['date_of_birth', 'nrc']));
        $agent->date_of_birth = $data['date_of_birth'];
        $agent->nrc = $data['nrc'];
        $agent->nrc_fingerprint = MyanmarNrc::fingerprint($data['nrc']);
    }

    private function isNrcFingerprintConflict(QueryException $exception): bool
    {
        return str_contains($exception->getMessage(), 'users_nrc_fingerprint_unique')
            || str_contains($exception->getMessage(), 'users.nrc_fingerprint');
    }
}
