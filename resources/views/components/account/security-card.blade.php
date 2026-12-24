@props(['user'])
@php
    $portalHeading = $user->hasRole('ADMIN', 'FARMER');
    $activeForm = $errors->any() && in_array(old('security_form'), ['email', 'password'], true)
        ? old('security_form') : null;
@endphp

<section class="account-card customer-profile__card" data-account-security data-current-email="{{ $user->email }}">
    @if($portalHeading)
        <x-admin.page-heading title="Security" description="Manage your email address and password." />
    @else
        <header class="customer-profile__heading"><div><h1>{{ __('Security') }}</h1><p>{{ __('Manage your email address and password.') }}</p></div></header>
    @endif

    <section class="customer-profile__section" aria-labelledby="email-security-heading">
        <div class="account-security__section-heading">
            <h2 id="email-security-heading" @if($portalHeading) class="admin-section-heading" @endif>{{ __('Email Address') }}</h2>
            <button class="button button--quiet" type="button" data-security-edit="email" aria-controls="security-email-form" aria-expanded="{{ $activeForm === 'email' ? 'true' : 'false' }}" @if($activeForm === 'email') hidden @endif><x-admin.icon name="edit" size="17" /> {{ __('Change Email') }}</button>
        </div>
        <dl class="account-details" data-security-view="email" @if($activeForm === 'email') hidden @endif>
            <div><dt>{{ __('Email Address') }}</dt><dd>{{ $user->email }}</dd></div>
            <div><dt>{{ __('Email Verification') }}</dt><dd>{{ __($user->hasVerifiedEmail() ? 'Verified' : 'Verification needed') }} @unless($user->hasVerifiedEmail())<a href="{{ route('verification.notice') }}">{{ __('Review verification') }}</a>@endunless</dd></div>
        </dl>
        <form id="security-email-form" method="POST" action="{{ route('account.security.email') }}" class="account-security__form" data-security-form="email" novalidate @unless($activeForm === 'email') hidden @endunless>
            @csrf @method('PUT')
            <input type="hidden" name="security_form" value="email">
            <div class="form-grid">
                <div class="form-field"><label for="security-email">{{ __('New Email Address') }}</label><input id="security-email" name="email" type="email" value="{{ old('security_form') === 'email' ? old('email', $user->email) : $user->email }}" maxlength="254" autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="security-email-error" @enderror><x-forms.field-error name="email" id="security-email-error" /></div>
                <div class="form-field"><label for="security-email-password">{{ __('Current Password') }}</label><x-forms.password-input id="security-email-password" name="current_password" autocomplete="current-password" required :aria-invalid="old('security_form') === 'email' && $errors->has('current_password') ? 'true' : null" :aria-describedby="old('security_form') === 'email' && $errors->has('current_password') ? 'security-email-password-error' : null" />@if(old('security_form') === 'email')<x-forms.field-error name="current_password" id="security-email-password-error" />@endif</div>
            </div>
            <div class="form-actions customer-profile__actions"><button class="button button--quiet" type="button" data-security-cancel>{{ __('Cancel') }}</button><x-button type="submit">{{ __('Save Email') }}</x-button></div>
        </form>
    </section>

    <section class="customer-profile__section" aria-labelledby="password-security-heading">
        <div class="account-security__section-heading">
            <h2 id="password-security-heading" @if($portalHeading) class="admin-section-heading" @endif>{{ __('Password') }}</h2>
            <button class="button button--quiet" type="button" data-security-edit="password" aria-controls="security-password-form" aria-expanded="{{ $activeForm === 'password' ? 'true' : 'false' }}" @if($activeForm === 'password') hidden @endif><x-admin.icon name="edit" size="17" /> {{ __('Change Password') }}</button>
        </div>
        <dl class="account-details" data-security-view="password" @if($activeForm === 'password') hidden @endif>
            <div><dt>{{ __('Password') }}</dt><dd><span aria-hidden="true">••••••••</span><span class="sr-only">{{ __('Password is hidden') }}</span></dd></div>
        </dl>
        <form id="security-password-form" method="POST" action="{{ route('account.security.password') }}" class="account-security__form" data-security-form="password" novalidate @unless($activeForm === 'password') hidden @endunless>
            @csrf @method('PUT')
            <input type="hidden" name="security_form" value="password">
            <div class="form-grid">
                <div class="form-field"><label for="security-password-current">{{ __('Current Password') }}</label><x-forms.password-input id="security-password-current" name="current_password" autocomplete="current-password" required :aria-invalid="old('security_form') === 'password' && $errors->has('current_password') ? 'true' : null" :aria-describedby="old('security_form') === 'password' && $errors->has('current_password') ? 'security-password-current-error' : null" />@if(old('security_form') === 'password')<x-forms.field-error name="current_password" id="security-password-current-error" />@endif</div>
                <div class="form-field"><label for="security-password-new">{{ __('New Password') }}</label><x-forms.password-input id="security-password-new" name="password" autocomplete="new-password" minlength="12" required :aria-invalid="$errors->has('password') ? 'true' : null" :aria-describedby="$errors->has('password') ? 'security-password-new-error' : null" /><x-forms.field-error name="password" id="security-password-new-error" /></div>
                <div class="form-field"><label for="security-password-confirm">{{ __('Confirm New Password') }}</label><x-forms.password-input id="security-password-confirm" name="password_confirmation" autocomplete="new-password" required :aria-invalid="$errors->has('password_confirmation') ? 'true' : null" :aria-describedby="$errors->has('password_confirmation') ? 'security-password-confirm-error' : null" /><x-forms.field-error name="password_confirmation" id="security-password-confirm-error" /></div>
            </div>
            <div class="form-actions customer-profile__actions"><button class="button button--quiet" type="button" data-security-cancel>{{ __('Cancel') }}</button><x-button type="submit">{{ __('Save Password') }}</x-button></div>
        </form>
    </section>
</section>
