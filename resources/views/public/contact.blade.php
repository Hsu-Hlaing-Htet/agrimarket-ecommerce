@extends('layouts.app', ['title' => 'Contact Us · AgriMarket'])

@section('content')
    <div class="page-shell contact-page">
        <header class="contact-page__intro"><p>CONTACT AGRIMARKET</p><h1><span>Good connections</span><span>start with a conversation.</span></h1><p>Have a question? We'd love to hear from you.</p></header>
        <div class="contact-page__layout">
            <section class="contact-page__info" aria-labelledby="contact-info-title"><img src="{{ asset('images/landing/farmer-harvest.webp') }}" alt="Illustrative farmer holding fresh crops in a field" width="1536" height="1024"><h2 id="contact-info-title">Let's get in touch.</h2>
                @if(config('social.support_email'))<p><a href="mailto:{{ config('social.support_email') }}">{{ config('social.support_email') }}</a></p>@endif
                @if(config('social.support_phone'))<p><a href="tel:{{ config('social.support_phone') }}">{{ config('social.support_phone') }}</a></p>@endif
                @if(config('social.business_address'))<p>{{ config('social.business_address') }}</p>@endif
                <div class="contact-page__socials">@foreach (['facebook'=>'Facebook','instagram'=>'Instagram','x'=>'X','linkedin'=>'LinkedIn'] as $platform=>$label)@if(config('social.'.$platform))<a href="{{ config('social.'.$platform) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }} (opens in a new tab)"><x-admin.icon :name="'brand-'.$platform" size="20" /></a>@endif @endforeach</div>
            </section>
            <section class="contact-page__form" aria-labelledby="contact-form-title"><h2 id="contact-form-title">Send us a message</h2><p class="contact-page__notice">Message submission is being prepared. The form is unavailable until the support workflow is approved.</p><fieldset disabled><div class="contact-page__fields"><label>Full Name<input type="text" autocomplete="name"></label><label>Email Address<input type="email" autocomplete="email"></label><label>Phone Number<input type="tel" autocomplete="tel"></label><label>Subject<input type="text"></label><label class="contact-page__message">Message<textarea rows="6"></textarea></label></div><button class="button button--primary" type="button">Send Message <x-admin.icon name="arrow-right" size="18" /></button></fieldset></section>
        </div>
    </div>
@endsection
