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

        $user = new User($data);
        $user->role = $role;
        $user->account_status = User::STATUS_ACTIVE;
        $user->selling_enabled = $role === User::ROLE_FARMER ? false : null;
        $user->is_online = null;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();
        event(new Registered($user));

        return redirect()->route('verification.notice')->with('status', 'account-created');
    }
}
