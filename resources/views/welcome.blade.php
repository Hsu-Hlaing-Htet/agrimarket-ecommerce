@extends('layouts.app', ['title' => 'AgriMarket · Local crops, shared marketplace'])

@section('content')
    <div class="page-shell landing-shell">
        <x-landing.hero />

        <x-landing.categories :categories="$categories" />

        <x-landing.fresh-products :products="$products" :cart-ready="$cartReady" />

        <x-landing.farmer-banner />

        <x-landing.how-it-works />

        <x-landing.community :counts="$community" />

        <x-testimonials.section :testimonials="$publicTestimonials" />

        <x-faq-section id="landing-faq" />
    </div>
@endsection
