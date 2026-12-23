<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use App\Support\MyanmarNrc;
use App\Support\EmailUniqueness;
use App\Support\EmailVerificationDelivery;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        $role = strtoupper((string) $request->query('role', 'CUSTOMER'));

        return view('auth.register', [
            'selectedRole' => in_array($role, ['CUSTOMER', 'FARMER'], true) ? $role : 'CUSTOMER',
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = $data['role'];

        unset($data['role']);

        $submission = null;
        try {
            $user = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $role, &$submission) {
                $user = new User(\Illuminate\Support\Arr::except($data, ['farm', 'nrc', 'nrc_number', 'nrc_document', 'farm_photo']));
                $user->date_of_birth = $data['date_of_birth'] ?? null;
                $canonicalNrc = MyanmarNrc::canonicalize($role === User::ROLE_FARMER ? $data['nrc_number'] : $data['nrc']);
                $user->nrc = $canonicalNrc;
                $user->nrc_fingerprint = MyanmarNrc::fingerprint($canonicalNrc);
                $user->role = $role;
                $user->account_status = User::STATUS_ACTIVE;
                $user->selling_enabled = $role === User::ROLE_FARMER ? false : null;
                $user->is_online = null;
                $user->save();
                if ($role === User::ROLE_FARMER) {
                    $submission = app(\App\Services\FarmerSubmissionService::class)->submit($user, $data);
                }
                return $user;
            });
        } catch (\Throwable $error) {
            if ($submission) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete(array_filter([$submission->document_path, $submission->farm_photo_path]));
            }
            if ($error instanceof QueryException && EmailUniqueness::isConflict($error)) {
                throw ValidationException::withMessages(['email' => EmailUniqueness::MESSAGE]);
            }
            if ($error instanceof QueryException && (str_contains($error->getMessage(), 'users_nrc_fingerprint_unique')
                || str_contains($error->getMessage(), 'users.nrc_fingerprint'))) {
                throw ValidationException::withMessages([
                    ($role === User::ROLE_FARMER ? 'nrc_number' : 'nrc') => 'This NRC number is already assigned to an account.',
                ]);
            }
            throw $error;
        }

        Auth::login($user);
        $request->session()->regenerate();
        try {
            event(new Registered($user));
            EmailVerificationDelivery::recordSent($user);
        } catch (TransportExceptionInterface $error) {
            report($error);

            return redirect()->route('verification.notice')
                ->with('warning', 'Your account was created, but the verification email could not be sent. Please try again.');
        }

        return redirect()->route('verification.notice')->with('status', 'account-created');
    }
}
