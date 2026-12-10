@extends('layouts.app', ['title' => 'Verify email · AgriMarket'])

@section('content')
    <div class="page-shell auth-shell auth-shell--compact">
        <section class="auth-story" aria-labelledby="verify-title">
            <p class="brand-hero__eyebrow">One more step</p>
            <h1 id="verify-title">Verify your email.</h1>
            <p>Email verification protects your account. It will be required before checkout is available.</p>
        </section>
        <section class="auth-card" aria-label="Email verification">
            <div class="auth-card__heading">
                <p class="eyebrow">Check your inbox</p>
                <h2>We sent a verification link</h2>
                <p>Signed in as <strong>{{ $user->email }}</strong>. Open the link from your email to verify this address.</p>
            </div>
            <x-form-errors />
            <form method="POST" action="{{ route('verification.send') }}" class="form-stack">
                @csrf
                <button class="button button--primary button--wide" type="submit">Resend verification email</button>
            </form>
            <p class="auth-card__footer">You can update your address from <a href="{{ route('account.edit') }}">profile settings</a>.</p>
        </section>
    </div>
@endsection
