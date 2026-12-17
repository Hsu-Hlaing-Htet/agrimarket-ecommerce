@extends('layouts.app', ['title' => 'Terms & Conditions · AgriMarket'])

@section('content')
    <x-policy-layout title="Terms and Conditions" intro="An overview of current marketplace workflows and account rules." icon="category" :sections="[
        ['Platform introduction','AgriMarket connects customers with local crop farmers.'],
        ['User accounts and responsibilities','Customers and farmers register publicly; administrators create delivery agent accounts.'],
        ['Customer responsibilities','Customers review registered delivery address, quantities, prices and payment method at checkout.'],
        ['Farmer verification and selling','Selling requires an active farmer account and approved KYC.'],
        ['Product listings and pricing','Eligible farmers list crop products with MMK/kg prices and stock.'],
        ['Farmer-based checkout and orders','One Farmer = One Checkout = One Order = One Payment = One Delivery.'],
        ['Payments and deliveries','Checkout offers Cash on Delivery (COD) and Online Payment; order progress reflects recorded status.'],
        ['Product reviews and Customer Feedback','Customer Feedback is separate from product reviews and public display needs consent.'],
        ['Prohibited activities','Marketplace actions are subject to existing authorization and validation. Specific legal terms require review.'],
        ['Account restrictions','Current account restrictions affect access and selling eligibility.'],
        ['Contact information','Use the Contact Us page for questions.'],
    ]" />
@endsection
