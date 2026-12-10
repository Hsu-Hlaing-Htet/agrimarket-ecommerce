@extends('layouts.app', ['title' => 'Sign in · AgriMarket'])

@section('content')
    <div class="page-shell auth-shell auth-shell--compact">
        <section class="auth-story" aria-labelledby="login-title">
            <p class="brand-hero__eyebrow">Welcome back</p>
            <h1 id="login-title">Your AgriMarket account.</h1>
            <p>Sign in to continue with your Customer, Farmer, Admin or Delivery Agent account.</p>
        </section>

        <section class="auth-card" aria-label="Sign in form">
            <div class="auth-card__heading">
                <p class="eyebrow">Secure access</p>
                <h2>Sign in</h2>
                <p>Use the email address linked to your account.</p>
            </div>
            <x-form-errors />
            <form method="POST" action="{{ route('login') }}" class="form-stack">
                @csrf
                <div class="form-field">
                    <label for="email">Email address <span class="required-mark">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" maxlength="254" required autofocus>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-field">
                    <label for="password">Password <span class="required-mark">*</span></label>
                    <input id="password" type="password" name="password" autocomplete="current-password" required>
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <label class="check-row" for="remember">
                    <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Remember me on this device</span>
                </label>
                <button class="button button--primary button--wide" type="submit">Sign in</button>
            </form>
            <p class="auth-card__footer"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
            <p class="auth-card__footer">New to AgriMarket? <a href="{{ route('register') }}">Create an account</a></p>
        </section>
    </div>
@endsection
