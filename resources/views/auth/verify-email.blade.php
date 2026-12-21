@extends('layouts.app', ['title' => 'Verify email · AgriMarket'])

@section('content')
    <div class="page-shell auth-shell auth-shell--compact">
        <section class="auth-story" aria-labelledby="verify-title">
            <h1 id="verify-title">{{ __('Verify your email.') }}</h1>
            <p>{{ __('Confirm your email address to continue with AgriMarket.') }}</p>
        </section>
        <section class="auth-card" aria-label="{{ __('Email verification') }}">
            <div class="auth-card__heading">
                <p class="eyebrow">{{ __('Check your inbox') }}</p>
                <h2>{{ __('Check your email for a verification link') }}</h2>
                <p>{{ __('Signed in as :email. The link expires in 60 minutes. If it is missing or expired, request a new one below.', ['email' => $user->email]) }}</p>
            </div>
            <x-form-errors />
            <form method="POST" action="{{ route('verification.send') }}" class="form-stack">
                @csrf
                <button class="button button--primary button--wide" type="submit" data-verification-resend data-seconds="{{ $resendAfter }}">{{ __('Resend verification email') }}</button>
                <p class="auth-card__footer" data-verification-cooldown @if ($resendAfter === 0) hidden @endif>{{ __('Another email can be requested in') }} <span data-verification-seconds>{{ $resendAfter }}</span> {{ __('seconds.') }}</p>
            </form>
            <p class="auth-card__footer">{{ __('You can update your address from') }} <a href="{{ route('account.edit') }}">{{ __('profile settings') }}</a>.</p>
        </section>
    </div>
@endsection
