@extends('layouts.app', ['title' => $heading.' · AgriMarket'])

@section('content')
    <div class="page-shell auth-verification-result">
        <section class="auth-card" aria-labelledby="verification-result-title">
            @if ($success)
                <span class="auth-verification-result__icon" aria-hidden="true"><x-admin.icon name="circle-check" size="34" /></span>
            @endif
            <h1 id="verification-result-title">{{ __($heading) }}</h1>
            <p>{{ __($description) }}</p>
            <a class="button button--primary" href="{{ $continueUrl }}">{{ __($actionLabel ?? 'Continue to Sign In') }}</a>
        </section>
    </div>
@endsection
