<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');

        $request->merge([
            'email' => is_string($email) ? mb_strtolower(trim($email)) : $email,
        ]);
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
        ]);

        Password::sendResetLink($data);

        return back()->with('status', 'If an account matches that email, a password reset link has been sent.');
    }
}
