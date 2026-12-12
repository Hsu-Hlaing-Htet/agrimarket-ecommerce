@php
    $adminAccount = $user->hasRole('ADMIN');
    $accountLayout = $adminAccount ? 'layouts.admin' : 'layouts.app';
    $accountLayoutData = $adminAccount
        ? ['pageTitle' => 'Edit Profile', 'breadcrumbs' => ['Admin', 'Account', 'Edit Profile']]
        : [
            'title' => 'Edit profile · AgriMarket',
            'portalTheme' => true,
            'portalTitle' => str_replace('_', ' ', ucfirst(strtolower($user->role))).' Portal',
        ];
@endphp

@extends($accountLayout, $accountLayoutData)

@section('content')
    <div class="page-shell auth-shell auth-shell--compact">
        <section class="auth-story" aria-labelledby="profile-title">
            <p class="brand-hero__eyebrow">Account settings</p>
            <h1 id="profile-title">Keep your details current.</h1>
            <p>Address changes apply to future marketplace activity. Existing order address snapshots stay unchanged.</p>
        </section>
        <section class="auth-card" aria-label="Edit profile form">
            <div class="auth-card__heading"><p class="eyebrow">Profile</p><h2>Edit your details</h2></div>
            <x-form-errors />
            <form method="POST" action="{{ route('account.update') }}" class="form-stack">
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="form-field">
                        <label for="first_name">First name <span class="required-mark">*</span></label>
                        <input id="first_name" name="first_name" value="{{ old('first_name', $user->first_name) }}" autocomplete="given-name" maxlength="120" required>
                        @error('first_name') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-field">
                        <label for="last_name">Last name <span class="field-hint">Optional</span></label>
                        <input id="last_name" name="last_name" value="{{ old('last_name', $user->last_name) }}" autocomplete="family-name" maxlength="120">
                        @error('last_name') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
                <x-forms.gender-select :value="old('gender', $user->gender)" />

                <div class="form-field">
                    <label for="email">Email address <span class="required-mark">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" maxlength="254" required>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                    <span class="field-hint">Changing email requires verifying the new address.</span>
                </div>
                <div class="form-field">
                    <label for="phone">Phone number <span class="required-mark">*</span></label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" autocomplete="tel" maxlength="32" required>
                    @error('phone') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                @if ($user->hasRole('CUSTOMER', 'FARMER'))
                    <div class="form-field">
                        <label for="address">Registration address <span class="required-mark">*</span></label>
                        <textarea id="address" name="address" rows="3" autocomplete="street-address" maxlength="2000" required>{{ old('address', $user->address) }}</textarea>
                        @error('address') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-field">
                        <label for="township">Township <span class="required-mark">*</span></label>
                        <input id="township" name="township" value="{{ old('township', $user->township) }}" autocomplete="address-level3" maxlength="100" required>
                        @error('township') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                @endif
                <div class="form-actions">
                    <a class="button button--quiet" href="{{ route('account.show') }}">Cancel</a>
                    <button class="button button--primary" type="submit">Save profile</button>
                </div>
            </form>
        </section>
    </div>
@endsection
