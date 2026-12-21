@extends('layouts.app', ['title' => 'Contact Us · AgriMarket'])

@section('content')
    <div class="page-shell contact-page">
        <header class="contact-page__intro"><p>{{ __('CONTACT AGRIMARKET') }}</p><h1><span>{{ __('Good connections') }}</span><span>{{ __('start with a conversation.') }}</span></h1><p>{{ __('Have a question? We\'d love to hear from you.') }}</p></header>
        <div class="contact-page__layout">
            <section class="contact-page__info" aria-labelledby="contact-info-title"><img src="{{ asset('images/landing/farmer-harvest.webp') }}" alt="{{ __('Illustrative farmer holding fresh crops in a field') }}" width="1536" height="1024"><h2 id="contact-info-title">{{ __('Let\'s get in touch.') }}</h2>
                @if(config('social.support_email'))<p><a href="mailto:{{ config('social.support_email') }}">{{ config('social.support_email') }}</a></p>@endif
                @if(config('social.support_phone'))<p><a href="tel:{{ config('social.support_phone') }}">{{ config('social.support_phone') }}</a></p>@endif
                @if(config('social.business_address'))<p>{{ config('social.business_address') }}</p>@endif
                <div class="contact-page__socials">@foreach (['facebook'=>'Facebook','instagram'=>'Instagram','x'=>'X','linkedin'=>'LinkedIn'] as $platform=>$label)@if(config('social.'.$platform))<a href="{{ config('social.'.$platform) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }} (opens in a new tab)"><x-admin.icon :name="'brand-'.$platform" size="20" /></a>@endif @endforeach</div>
            </section>
            <section class="contact-page__form" aria-labelledby="contact-form-title">
                <h2 id="contact-form-title">{{ __('Send us a message') }}</h2>
                <form method="POST" action="{{ route('contact.store') }}">
                    @csrf
                    <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
                    @error('submission_token')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    <div class="contact-page__fields">
                        <div class="form-field"><label for="contact-name">{{ __('Full Name') }}</label><input id="contact-name" name="name" type="text" value="{{ old('name', auth()->user()?->full_name ?? '') }}" autocomplete="name" maxlength="160" required @error('name') aria-invalid="true" @enderror>@error('name')<span class="field-error" data-server-field-error>{{ $message }}</span>@enderror</div>
                        <div class="form-field"><label for="contact-email">{{ __('Email Address') }}</label><input id="contact-email" name="email" type="email" value="{{ old('email', auth()->user()?->email ?? '') }}" autocomplete="email" maxlength="254" required @error('email') aria-invalid="true" @enderror>@error('email')<span class="field-error" data-server-field-error>{{ $message }}</span>@enderror</div>
                        <div class="form-field"><label for="contact-phone">{{ __('Phone Number') }}</label><input id="contact-phone" name="phone" type="tel" value="{{ old('phone', auth()->user()?->phone ?? '') }}" autocomplete="tel" maxlength="32" required @error('phone') aria-invalid="true" @enderror>@error('phone')<span class="field-error" data-server-field-error>{{ $message }}</span>@enderror</div>
                        <div class="form-field"><label for="contact-subject">{{ __('Subject') }}</label><input id="contact-subject" name="subject" type="text" value="{{ old('subject') }}" maxlength="200" required @error('subject') aria-invalid="true" @enderror>@error('subject')<span class="field-error" data-server-field-error>{{ $message }}</span>@enderror</div>
                        <div class="form-field contact-page__message"><label for="contact-message">{{ __('Message') }}</label><textarea id="contact-message" name="message" rows="6" maxlength="5000" required @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>@error('message')<span class="field-error" data-server-field-error>{{ $message }}</span>@enderror</div>
                    </div>
                    <button class="button button--primary" type="submit">{{ __('Send Message') }} <x-admin.icon name="arrow-right" size="18" /></button>
                </form>
            </section>
        </div>
    </div>
@endsection
