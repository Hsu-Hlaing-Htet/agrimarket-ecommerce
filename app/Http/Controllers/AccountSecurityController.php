<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\EmailUniqueness;
use App\Support\EmailVerificationDelivery;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AccountSecurityController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.security', ['user' => $request->user()->fresh()]);
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        $request->merge(['email' => is_string($email) ? mb_strtolower(trim($email)) : $email]);
        $credentials = $request->validate(['current_password' => ['required', 'current_password:web']]);
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254', Rule::unique('users', 'email')->ignore($request->user()->id)],
        ], ['email.unique' => __(EmailUniqueness::MESSAGE)]);

        try {
            $user = DB::transaction(function () use ($request, $data, $credentials): ?User {
                $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                if (! Hash::check($credentials['current_password'], $user->password)) {
                    throw ValidationException::withMessages(['current_password' => __('The current password is incorrect.')]);
                }
                if ($user->email === $data['email']) return null;

                $user->email = $data['email'];
                $user->email_verified_at = null;
                $user->save();

                return $user;
            }, 3);
        } catch (QueryException $exception) {
            if (EmailUniqueness::isConflict($exception)) {
                throw ValidationException::withMessages(['email' => __(EmailUniqueness::MESSAGE)]);
            }
            throw $exception;
        }

        if (! $user) return redirect()->route('account.security')->with('status', 'email-unchanged');

        try {
            if ($user->hasRole(User::ROLE_CUSTOMER, User::ROLE_FARMER)) {
                EmailVerificationDelivery::send($user);
            } else {
                $user->sendEmailVerificationNotification();
            }
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return redirect()->route('account.security')
                ->with('warning', __('Your new email was saved, but the verification email could not be sent. Please request another link.'));
        }

        return redirect()->route('account.security')->with('status', 'email-changed');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
            'password_confirmation' => ['required', 'string'],
        ]);

        $user = DB::transaction(function () use ($request, $data): User {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => __('The current password is incorrect.')]);
            }
            $user->password = $data['password'];
            $user->revokeAccess();
            $user->save();

            return $user;
        }, 3);
        $request->session()->put('access_generation', $user->accessGeneration());

        return redirect()->route('account.security')->with('status', 'password-changed');
    }
}
