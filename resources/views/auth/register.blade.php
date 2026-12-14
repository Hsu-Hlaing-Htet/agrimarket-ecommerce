@extends('layouts.app', ['title' => 'Create account · AgriMarket'])

@section('content')
    <div class="page-shell auth-shell">
        <section class="auth-story" aria-labelledby="register-title">
            <p class="brand-hero__eyebrow">Join AgriMarket</p>
            <h1 id="register-title">Start with one account.</h1>
            <p>Create a Customer or Farmer account. Farmer selling access follows the separate KYC review and Admin permission process.</p>
            <div class="auth-story__note">
                <span class="auth-story__mark" aria-hidden="true">01</span>
                <span>Your registration address is the saved address used in future marketplace steps.</span>
            </div>
        </section>

        <section class="auth-card" aria-label="Registration form">
            <div class="auth-card__heading">
                <p class="eyebrow">Account details</p>
                <h2>Create your account</h2>
                <p>Fields marked required are needed to continue.</p>
            </div>

            <x-form-errors />

            <form method="POST" action="{{ route('register') }}" class="form-stack" enctype="multipart/form-data">
                @csrf
                <fieldset class="role-choice">
                    <legend>Account type <span class="required-mark">*</span></legend>
                    <div class="role-choice__options">
                        @foreach (['CUSTOMER' => 'Customer', 'FARMER' => 'Farmer'] as $role => $label)
                            <label class="role-option">
                                <input type="radio" name="role" value="{{ $role }}" @checked(old('role', $selectedRole) === $role) required>
                                <span><strong>{{ $label }}</strong><small>{{ $role === 'CUSTOMER' ? 'Shop local crops' : 'Apply to sell crops' }}</small></span>
                            </label>
                        @endforeach
                    </div>
                    @error('role') <span class="field-error">{{ $message }}</span> @enderror
                </fieldset>

                <h3>Personal Information</h3>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="first_name">First name <span class="required-mark">*</span></label>
                        <input id="first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="120" required>
                        @error('first_name') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-field">
                        <label for="last_name">Last name <span class="field-hint">Optional</span></label>
                        <input id="last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="120">
                        @error('last_name') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <x-forms.gender-select :value="old('gender')" />

                <div class="form-field">
                    <label for="email">Email address <span class="required-mark">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-field">
                    <label for="phone">Phone number <span class="required-mark">*</span></label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="32" placeholder="+95 ..." required>
                    @error('phone') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-field">
                    <label for="address">Registration address <span class="required-mark">*</span></label>
                    <textarea id="address" name="address" rows="3" autocomplete="street-address" maxlength="2000" required>{{ old('address') }}</textarea>
                    @error('address') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-field">
                    <label for="township">Township <span class="required-mark">*</span></label>
                    <input id="township" name="township" value="{{ old('township') }}" autocomplete="address-level3" maxlength="100" required>
                    <span class="field-hint">The supported township list will be applied when checkout is implemented.</span>
                    @error('township') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-grid">
                    <div class="form-field">
                        <label for="password">Password <span class="required-mark">*</span></label>
                        <input id="password" type="password" name="password" autocomplete="new-password" minlength="12" required>
                        <span class="field-hint">At least 12 characters, including letters and numbers.</span>
                        @error('password') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-field">
                        <label for="password_confirmation">Confirm password <span class="required-mark">*</span></label>
                        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
                    </div>
                </div>

                @include('farmer._fields')

                <button class="button button--primary button--wide" type="submit">Create account</button>
            </form>

            <p class="auth-card__footer">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
        </section>
    </div>
@endsection
