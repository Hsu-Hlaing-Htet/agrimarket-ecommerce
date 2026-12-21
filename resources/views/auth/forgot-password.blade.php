@extends('layouts.app', ['title' => 'Reset password · AgriMarket'])

@section('content')
    <div class="page-shell auth-shell auth-shell--compact">
        <section class="auth-story" aria-labelledby="forgot-title">
            <p class="brand-hero__eyebrow">{{ __('Account recovery') }}</p>
            <h1 id="forgot-title">{{ __('Choose a new password.') }}</h1>
            <p>{{ __('Enter your account email. If it matches an account, AgriMarket will send a time-limited reset link.') }}</p>
        </section>
        <section class="auth-card" aria-label="{{ __('Password reset request') }}">
            <div class="auth-card__heading"><p class="eyebrow">{{ __('Password reset') }}</p><h2>{{ __('Get a reset link') }}</h2></div>
            <x-form-errors />
            <form method="POST" action="{{ route('password.email') }}" class="form-stack">
                @csrf
                <div class="form-field">
                    <label for="email">{{ __('Email address') }} <span class="required-mark">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required autofocus>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <button class="button button--primary button--wide" type="submit">{{ __('Send reset link') }}</button>
            </form>
            <p class="auth-card__footer"><x-back-button :href="route('login')" /></p>
        </section>
    </div>
@endsection
