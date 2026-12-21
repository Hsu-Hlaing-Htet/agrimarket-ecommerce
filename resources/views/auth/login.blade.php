@extends('layouts.app', ['title' => 'Sign in · AgriMarket'])

@section('content')
    <div class="page-shell auth-shell auth-shell--compact auth-shell--photo">
        <section class="auth-story" aria-labelledby="login-title">
            <img class="auth-story__photo" src="{{ asset('images/landing/farmer-harvest.webp') }}" alt="{{ __('Illustrative farmer with freshly harvested crops') }}" width="1536" height="1024">
            <p class="brand-hero__eyebrow">{{ __('Welcome back') }}</p>
            <h1 id="login-title">{{ __('Your AgriMarket account.') }}</h1>
            <p>{{ __('Sign in to continue with your Customer, Farmer, Admin or Delivery Agent account.') }}</p>
        </section>

        <section class="auth-card" aria-label="{{ __('Sign in form') }}">
            <div class="auth-card__heading">
                <p class="eyebrow">{{ __('Secure access') }}</p>
                <h2>{{ __('Sign in') }}</h2>
                <p>{{ __('Use the email address linked to your account.') }}</p>
            </div>
            <form method="POST" action="{{ route('login') }}" class="form-stack">
                @csrf
                <div class="form-field">
                    <label for="email">{{ __('Email address') }} <span class="required-mark">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" maxlength="254" required autofocus @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror>
                    @error('email') <span class="field-error" id="login-email-error" role="alert" data-server-field-error>{{ $message }}</span> @enderror
                </div>
                <div class="form-field">
                    <label for="password">{{ __('Password') }} <span class="required-mark">*</span></label>
                    <x-forms.password-input id="password" name="password" autocomplete="current-password" required :aria-invalid="($errors->has('password') || $errors->has('auth')) ? 'true' : null" :aria-describedby="$errors->has('password') ? 'login-password-error' : ($errors->has('auth') ? 'login-auth-error' : null)" />
                    @error('password') <span class="field-error" id="login-password-error" role="alert" data-server-field-error>{{ $message }}</span> @enderror
                    @error('auth')
                        <span class="field-error flex items-start gap-2" id="login-auth-error" role="alert" data-server-field-error>
                            <span class="mt-0.5 shrink-0 [&_svg]:h-4 [&_svg]:w-4"><x-toast-icon variant="warning" /></span>
                            <span>{{ $message }}</span>
                        </span>
                    @enderror
                </div>
                <label class="check-row" for="remember">
                    <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>{{ __('Remember me on this device') }}</span>
                </label>
                <button class="button button--primary button--wide" type="submit">{{ __('Sign in') }}</button>
            </form>
            <p class="auth-card__footer"><a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a></p>
            <p class="auth-card__footer">{{ __('Don\'t have an account?') }} <a href="{{ route('register') }}">{{ __('Register') }}</a></p>
        </section>
    </div>
@endsection
