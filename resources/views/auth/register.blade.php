@extends('layouts.app', ['title' => 'Create account · AgriMarket'])

@section('content')
    <div class="page-shell auth-shell auth-shell--register">
        <section class="auth-story" aria-labelledby="register-title">
            <img class="auth-story__photo" src="{{ asset('images/landing/farmer-harvest.webp') }}" alt="{{ __('Illustrative farmer holding freshly harvested crops') }}" width="1536" height="1024">
            <p class="brand-hero__eyebrow">{{ __('Join AgriMarket') }}</p>
            <h1 id="register-title">{{ __('Start with one account.') }}</h1>
            <p>{{ __('Join a marketplace connecting local harvests and communities.') }}</p>
        </section>

        <section class="auth-card" aria-label="{{ __('Registration form') }}">
            <div class="auth-card__heading" data-register-heading>
                <h2 data-register-title>{{ __('Register as') }}</h2>
                <p data-register-description>{{ __('Join AgriMarket as a customer or farmer.') }}</p>
            </div>

            <x-form-errors />

            @php
                $errorStep = 'choice';
                if ($errors->any() && old('role')) {
                    $errorStep = 'personal';
                    foreach ($errors->keys() as $field) {
                        if ($field === 'farm' || str_starts_with($field, 'farm.')) $errorStep = 'farm';
                        elseif (in_array($field, ['nrc_number', 'nrc_document', 'farm_photo'], true)) $errorStep = 'kyc';
                        break;
                    }
                }
            @endphp
            <form method="POST" action="{{ route('register') }}" class="form-stack" enctype="multipart/form-data" data-register-flow data-error-step="{{ $errorStep }}" novalidate>
                @csrf
                <fieldset class="role-choice" data-register-roles>
                    <legend class="sr-only">{{ __('Account type') }}</legend>
                    <div class="role-choice__options">
                        @foreach (['CUSTOMER' => 'Customer', 'FARMER' => 'Farmer'] as $role => $label)
                            <label class="role-option">
                                <input type="radio" name="role" value="{{ $role }}" @checked(old('role') === $role) required>
                                <span><strong>{{ __($label) }}</strong></span>
                            </label>
                        @endforeach
                    </div>
                    <x-forms.field-error name="role" id="role-error" />
                </fieldset>
                <button class="button button--quiet register-continue" type="button" data-register-continue disabled>{{ __('Continue') }} <x-admin.icon name="arrow-right" size="18" /></button>

                <div data-register-step="personal" hidden><h3>{{ __('Personal Information') }}</h3>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="first_name">{{ __('First name') }} <span class="required-mark">*</span></label>
                        <input id="first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="120" required @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror>
                        <x-forms.field-error name="first_name" id="first_name-error" />
                    </div>
                    <div class="form-field">
                        <label for="last_name">{{ __('Last name') }} <span class="field-hint">{{ __('Optional') }}</span></label>
                        <input id="last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="120" @error('last_name') aria-invalid="true" aria-describedby="last_name-error" @enderror>
                        <x-forms.field-error name="last_name" id="last_name-error" />
                    </div>
                </div>

                <x-forms.gender-select :value="old('gender')" />

                <x-forms.date-wheel-picker id="date_of_birth" name="date_of_birth" :value="old('date_of_birth')" :max-date="now()->toDateString()" />

                <div class="form-field">
                    <label for="email">{{ __('Email address') }} <span class="required-mark">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    <x-forms.field-error name="email" id="email-error" />
                </div>

                <div class="form-field">
                    <label for="phone">{{ __('Phone number') }} <span class="required-mark">*</span></label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="32" placeholder="+95 ..." required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                    <x-forms.field-error name="phone" id="phone-error" />
                </div>

                <div class="register-customer-nrc" data-customer-nrc>
                    <x-forms.nrc-selector id="customer-nrc" name="nrc" :value="old('nrc', '')" />
                </div>

                <x-forms.registered-address :region="old('state_region', '')" :township="old('township', '')" :address="old('address', '')" />

                <div class="form-grid">
                    <div class="form-field">
                        <label for="password">{{ __('Password') }} <span class="required-mark">*</span></label>
                        <x-forms.password-input id="password" name="password" autocomplete="new-password" minlength="12" required :aria-invalid="$errors->has('password') && ! str_contains(strtolower($errors->first('password')), 'confirmation') ? 'true' : null" :aria-describedby="$errors->has('password') && ! str_contains(strtolower($errors->first('password')), 'confirmation') ? 'password-requirements password-error' : 'password-requirements'" />
                        @if (! str_contains(strtolower($errors->first('password')), 'confirmation'))
                            <x-forms.field-error name="password" id="password-error" />
                        @endif
                        <ul class="register-password-requirements" id="password-requirements" data-password-requirements aria-label="{{ __('Password requirements') }}">
                            <li data-password-rule="length">{{ __('At least 12 characters') }}</li>
                            <li data-password-rule="letter">{{ __('At least one letter') }}</li>
                            <li data-password-rule="number">{{ __('At least one number') }}</li>
                        </ul>
                    </div>
                    <div class="form-field">
                        <label for="password_confirmation">{{ __('Confirm password') }} <span class="required-mark">*</span></label>
                        <x-forms.password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="12" required :aria-invalid="str_contains(strtolower($errors->first('password')), 'confirmation') ? 'true' : null" :aria-describedby="str_contains(strtolower($errors->first('password')), 'confirmation') ? 'password_confirmation-error' : null" />
                        @if (str_contains(strtolower($errors->first('password')), 'confirmation'))
                            <span class="field-error" id="password_confirmation-error" data-server-field-error>{{ $errors->first('password') }}</span>
                        @endif
                    </div>
                </div>

                </div>
                <div data-register-step="farm" hidden>@include('farmer._fields')</div>
                <div data-register-step="kyc" hidden></div>
                <div data-register-step="review" hidden><h3>{{ __('Review & Submit') }}</h3><p>{{ __('Check your information and selected verification documents. Farmer selling requires KYC approval.') }}</p><dl class="register-review" data-register-review></dl></div>
                <div class="register-flow__nav" hidden><button class="button button--quiet" type="button" data-register-back hidden>{{ __('Back') }}</button><button class="button button--primary" type="button" data-register-next hidden>{{ __('Next') }}</button></div>

                <p class="field-error" role="alert" data-register-submit-error hidden></p>
                <button class="button button--primary button--wide" type="submit" hidden>{{ __(old('role') === 'FARMER' ? 'Submit Registration' : 'Register') }}</button>
            </form>

            <p class="auth-card__footer">{{ __('Already registered?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></p>
        </section>
    </div>
@endsection
