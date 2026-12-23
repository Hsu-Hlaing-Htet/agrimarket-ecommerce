@props(['user', 'kycPreview' => null])
@php
    $editing = $errors->any();
    $marketplaceUser = $user->hasRole('CUSTOMER', 'FARMER');
@endphp

<section class="account-card customer-profile__card" data-customer-profile data-profile-cancel-url="{{ route('account.show') }}" @if($user->hasRole('DELIVERY_AGENT', 'FARMER')) aria-label="{{ __('Profile') }}" @else aria-labelledby="customer-profile-title" @endif>
    @if($user->hasRole('DELIVERY_AGENT', 'FARMER'))
    <x-admin.page-heading title="{{ __('Profile') }}" description="Your account information">
        <button class="button button--quiet" type="button" data-profile-edit-button @if($editing) hidden @endif><x-admin.icon name="edit" size="17" /> {{ __('Edit Profile') }}</button>
    </x-admin.page-heading>
    @else
    <header class="customer-profile__heading">
        <div><h1 id="customer-profile-title">{{ __('Profile') }}</h1><p>{{ __('Your account information') }}</p></div>
        <button class="button button--quiet" type="button" data-profile-edit-button @if($editing) hidden @endif><x-admin.icon name="edit" size="17" /> {{ __('Edit Profile') }}</button>
    </header>
    @endif
    <div data-profile-view @if($editing) hidden @endif>
        <div class="customer-profile__identity"><x-portal.avatar :user="$user" /><div><strong>{{ $user->full_name }}</strong><span>{{ $user->email }}</span></div></div>
        <section class="customer-profile__section" aria-labelledby="personal-heading">
            <h2 id="personal-heading" @if($user->hasRole('DELIVERY_AGENT', 'FARMER')) class="admin-section-heading" @endif>{{ __('Personal Information') }}</h2>
            <dl class="account-details">
                <div><dt>{{ __('First Name') }}</dt><dd>{{ $user->first_name }}</dd></div>
                <div><dt>{{ __('Last Name') }}</dt><dd>{{ $user->last_name ?: '—' }}</dd></div>
                <div><dt>{{ __('Gender') }}</dt><dd>{{ $user->gender ? ucfirst(strtolower($user->gender)) : '—' }}</dd></div>
                @if ($marketplaceUser)<div><dt>{{ __('Date of Birth') }}</dt><dd>{{ $user->date_of_birth?->format('d/m/Y') ?? '—' }}</dd></div>@endif
                <div><dt>{{ __('Email') }}</dt><dd>{{ $user->email }}</dd></div>
                <div><dt>{{ __('Phone Number') }}</dt><dd>{{ $user->phone ?: '—' }}</dd></div>
                @if($marketplaceUser)<div><dt>{{ __('State / Region') }}</dt><dd>{{ \App\Support\FarmerRegistration::locations()[$user->state_region ?? '']['name'] ?? '—' }}</dd></div><div><dt>{{ __('Township') }}</dt><dd>{{ $user->township ?: '—' }}</dd></div>
                <div class="account-details__wide"><dt>{{ $user->hasRole('FARMER') ? 'Registered address / Pickup address' : 'Registered address / Delivery address' }}</dt><dd>{{ $user->address ?: '—' }}</dd></div>@endif
            </dl>
        </section>
        @include('account._role-sections', ['sectionId' => 'view'])
        <section class="customer-profile__section" aria-labelledby="security-heading">
            <h2 id="security-heading" @if($user->hasRole('DELIVERY_AGENT', 'FARMER')) class="admin-section-heading" @endif>{{ __('Security') }}</h2>
            <dl class="account-details"><div><dt>{{ __('Password') }}</dt><dd>••••••••</dd></div><div><dt>{{ __('Email Verification') }}</dt><dd>{{ $user->hasVerifiedEmail() ? 'Verified' : 'Verification needed' }} @unless($user->hasVerifiedEmail())<a href="{{ route('verification.notice') }}">{{ __('Review verification') }}</a>@endunless</dd></div></dl>
        </section>
    </div>
    <form method="POST" action="{{ route('account.update') }}" enctype="multipart/form-data" data-profile-form @unless($editing) hidden @endunless>
        @csrf @method('PUT')
        <x-form-errors />
        <div class="customer-profile__identity"><x-portal.avatar :user="$user" /><div><strong>{{ $user->full_name }}</strong><span>{{ $user->email }}</span></div></div>
        <div class="form-field"><label for="profile_photo">{{ __('Profile Photo') }}</label><input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" @error('profile_photo') aria-invalid="true" aria-describedby="profile-photo-error" @enderror><x-forms.field-error name="profile_photo" id="profile-photo-error" /><small>{{ __('JPG, PNG, or WebP. Maximum 2 MB.') }}</small></div>
        <section class="customer-profile__section" aria-labelledby="personal-edit-heading">
            <h2 id="personal-edit-heading" @if($user->hasRole('DELIVERY_AGENT', 'FARMER')) class="admin-section-heading" @endif>{{ __('Personal Information') }}</h2>
            <div class="form-grid">
                <div class="form-field"><label for="first_name">{{ __('First Name') }}</label><input id="first_name" name="first_name" value="{{ old('first_name', $user->first_name) }}" maxlength="120" autocomplete="given-name" required></div>
                <div class="form-field"><label for="last_name">{{ __('Last Name') }}</label><input id="last_name" name="last_name" value="{{ old('last_name', $user->last_name) }}" maxlength="120" autocomplete="family-name"></div>
                <x-forms.gender-select :value="old('gender', $user->gender)" />
                <div class="form-field"><label for="email">{{ __('Email') }}</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="254" autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror><x-forms.field-error name="email" id="email-error" /></div>
                <div class="form-field"><label for="phone">{{ __('Phone Number') }}</label><input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="32" autocomplete="tel" required></div>
                @if($marketplaceUser)<x-forms.registered-address class="customer-profile__wide" :region="old('state_region', $user->state_region ?? '')" :township="old('township', $user->township)" :address="old('address', $user->address)" :required-region="(bool) $user->state_region" />@endif
            </div>
        </section>
        @include('account._role-sections', ['sectionId' => 'edit'])
        <section class="customer-profile__section" aria-labelledby="security-edit-heading">
            <h2 id="security-edit-heading" @if($user->hasRole('DELIVERY_AGENT', 'FARMER')) class="admin-section-heading" @endif>{{ __('Security') }}</h2>
            <p class="customer-profile__hint">{{ __('Leave password fields blank to keep your current password.') }}</p>
            <div class="form-grid">
                <div class="form-field"><label for="current_password">{{ __('Current Password') }}</label><x-forms.password-input id="current_password" name="current_password" autocomplete="current-password" /></div>
                <div class="form-field"><label for="password">{{ __('New Password') }}</label><x-forms.password-input id="password" name="password" autocomplete="new-password" minlength="12" /></div>
                <div class="form-field"><label for="password_confirmation">{{ __('Confirm New Password') }}</label><x-forms.password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" /></div>
            </div>
        </section>
        <div class="form-actions customer-profile__actions"><button class="button button--quiet" type="button" data-profile-cancel>{{ __('Cancel') }}</button><button class="button button--primary" type="submit">{{ __('Save Changes') }}</button></div>
    </form>
</section>
@if ($user->hasRole('FARMER'))
    <x-kyc.document-preview-modal />
@endif
