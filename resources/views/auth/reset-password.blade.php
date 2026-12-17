@extends('layouts.app', ['title' => 'Choose password · AgriMarket'])

@section('content')
    <div class="page-shell auth-shell auth-shell--compact">
        <section class="auth-story" aria-labelledby="reset-title">
            <p class="brand-hero__eyebrow">Secure your account</p>
            <h1 id="reset-title">Set a new password.</h1>
            <p>Choose a password you have not used for this account before.</p>
        </section>
        <section class="auth-card" aria-label="New password form">
            <div class="auth-card__heading"><p class="eyebrow">Password reset</p><h2>New password</h2></div>
            <x-form-errors />
            <form method="POST" action="{{ route('password.store') }}" class="form-stack">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="form-field">
                    <label for="email">Email address <span class="required-mark">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" maxlength="254" required>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="password">New password <span class="required-mark">*</span></label>
                        <x-forms.password-input id="password" name="password" autocomplete="new-password" minlength="12" required />
                        <span class="field-hint">At least 12 characters, including letters and numbers.</span>
                        @error('password') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-field">
                        <label for="password_confirmation">Confirm password <span class="required-mark">*</span></label>
                        <x-forms.password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="12" required />
                    </div>
                </div>
                <button class="button button--primary button--wide" type="submit">Update password</button>
            </form>
        </section>
    </div>
@endsection
