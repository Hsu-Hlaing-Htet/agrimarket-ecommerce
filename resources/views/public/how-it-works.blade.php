@extends('layouts.app', ['title' => 'How It Works · AgriMarket'])

@section('content')
    <x-public-page title="How it works" eyebrow="A clear process" intro="The marketplace workflow is being built in stages. The steps below describe the approved business rules; not all actions are available yet." status="Marketplace ordering and delivery operations are not implemented yet.">
        <div class="steps-grid steps-grid--vertical">
            <article class="step-card"><span>01</span><h2>Browse crop products</h2><p>Customers will browse active products and see current stock and prices per kilogram.</p></article>
            <article class="step-card"><span>02</span><h2>Check out with one farmer</h2><p>Each checkout contains products from one farmer and snapshots the current order details.</p></article>
            <article class="step-card"><span>03</span><h2>Farmer responds</h2><p>The farmer accepts or rejects the pending order under the approved response rules.</p></article>
            <article class="step-card"><span>04</span><h2>One payment and delivery</h2><p>Each order has one payment and one logical delivery. Delivery assignments may change without creating a new order.</p></article>
        </div>
    </x-public-page>
@endsection
