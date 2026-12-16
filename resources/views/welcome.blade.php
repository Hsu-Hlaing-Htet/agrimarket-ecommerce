@extends('layouts.app', ['title' => 'AgriMarket · Local crops, shared marketplace'])

@section('content')
    <div class="page-shell landing-shell">
        <section class="brand-hero landing-hero" aria-labelledby="home-title">
            <div class="brand-hero__content">
                <p class="brand-hero__eyebrow">AgriMarket</p>
                <h1 id="home-title">A shared marketplace for local crop farmers and customers.</h1>
                <p class="brand-hero__copy">Browse crop listings as the marketplace catalogue becomes available, or create a Farmer account to begin the approved onboarding process.</p>
                <div class="hero-actions">
                    <a class="button button--primary" href="{{ route('marketplace') }}">Explore Products</a>
                    <a class="button button--quiet" href="{{ route('register', ['role' => 'FARMER']) }}">Become a Farmer</a>
                </div>
                <p class="landing-rollout-note">Browse current listings in the Marketplace. Checkout is not available yet.</p>
            </div>
        </section>

        <section class="landing-section" aria-labelledby="categories-title">
            <div class="section-heading"><div><p class="eyebrow">Browse by crop</p><h2 id="categories-title">Agricultural categories</h2></div><a href="{{ route('marketplace') }}">View shop</a></div>
            <div class="empty-state"><span class="empty-state__icon" aria-hidden="true">✳</span><h3>Browse crop categories</h3><p>Explore current product categories in the Marketplace.</p></div>
        </section>

        <section class="landing-section" aria-labelledby="products-title">
            <div class="section-heading"><div><p class="eyebrow">From the marketplace</p><h2 id="products-title">Fresh product listings</h2></div><a href="{{ route('marketplace') }}">Explore products</a></div>
            @if($products->isNotEmpty())
                <div class="market-product-grid">@foreach($products as $product)<x-products.card :product="$product" :cart-ready="$cartReady" />@endforeach</div>
            @else
                <x-empty-state title="No products to show" message="Eligible crop listings will appear here when available." />
            @endif
        </section>

        <section class="landing-section landing-section--tinted" aria-labelledby="steps-title">
            <div class="section-heading"><div><p class="eyebrow">The planned process</p><h2 id="steps-title">How AgriMarket works</h2></div><a href="{{ route('how-it-works') }}">Read more</a></div>
            <div class="steps-grid">
                <article class="step-card"><span>01</span><h3>Browse crop listings</h3><p>Customers will be able to explore available crop products.</p></article>
                <article class="step-card"><span>02</span><h3>Choose one farmer</h3><p>Each checkout is for products from one farmer.</p></article>
                <article class="step-card"><span>03</span><h3>Follow one order</h3><p>That checkout creates one order, payment and delivery.</p></article>
            </div>
            <p class="section-footnote">These are approved business rules; the marketplace and checkout operations are not available yet.</p>
        </section>

        <section class="landing-section" aria-labelledby="why-title">
            <div class="section-heading"><div><p class="eyebrow">AgriMarket principles</p><h2 id="why-title">Why AgriMarket</h2></div></div>
            <div class="principles-grid">
                <article class="principle-card"><span class="principle-card__mark">01</span><h3>Crop products</h3><p>The approved marketplace scope is agricultural crops.</p></article>
                <article class="principle-card"><span class="principle-card__mark">02</span><h3>Clear quantities</h3><p>Products use kilograms and prices use Myanmar Kyat.</p></article>
                <article class="principle-card"><span class="principle-card__mark">03</span><h3>One farmer per checkout</h3><p>Each checkout stays connected to one farmer and one order.</p></article>
            </div>
        </section>

        <section class="farmer-callout" aria-labelledby="farmer-callout-title">
            <div><p class="eyebrow">For crop farmers</p><h2 id="farmer-callout-title">Start your farmer account</h2><p>Farmer registration does not grant selling access automatically. KYC review and Admin permission are required.</p></div>
            <a class="button button--primary" href="{{ route('register', ['role' => 'FARMER']) }}">Become a Farmer</a>
        </section>

        <x-testimonials.section :testimonials="$publicTestimonials ?? []" :preview="app()->environment('local') && request()->boolean('testimonials_preview')" />

        <x-faq-section id="landing-faq" />
    </div>
@endsection
