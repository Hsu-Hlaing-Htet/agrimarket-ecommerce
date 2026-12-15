<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);
        $credentials['account_status'] = User::STATUS_ACTIVE;

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'These credentials could not be matched to an active account.',
            ]);
        }

        $request->session()->regenerate();

        if ($request->user()->hasRole(User::ROLE_CUSTOMER)) {
            return redirect()->intended(route('home'));
        }

        return redirect()->route(match ($request->user()->role) {
            User::ROLE_FARMER => 'portal.farmer',
            User::ROLE_ADMIN => 'portal.admin',
            User::ROLE_DELIVERY_AGENT => 'delivery-agent.assignments.index',
        });
    }

    public function destroy(): RedirectResponse
    {
        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'signed-out');
    }
}
