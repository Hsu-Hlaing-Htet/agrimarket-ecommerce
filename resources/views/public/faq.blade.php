@extends('layouts.app', ['title' => 'Frequently Asked Questions · AgriMarket'])

@section('content')
<div class="page-shell faq-page">
    <x-faq-section id="public-faq" class="faq-page__section" :eyebrow="null" :heading-level="1"
        title="{{ __('Frequently Asked Questions') }}"
        description="Find clear answers about shopping, selling, payments, and delivery on AgriMarket." />

    <section class="faq-page__contact" aria-labelledby="faq-contact-title">
        <h2 id="faq-contact-title">{{ __('Still have questions?') }}</h2>
        <p>{{ __('We\'re here to help you find what you need.') }}</p>
        <x-button :href="route('contact')">{{ __('Contact Us') }} <x-admin.icon name="arrow-right" size="18" /></x-button>
    </section>
</div>
@endsection
