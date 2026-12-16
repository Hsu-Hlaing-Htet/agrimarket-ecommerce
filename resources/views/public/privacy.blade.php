@extends('layouts.app', ['title' => 'Privacy Policy · AgriMarket'])

@section('content')
    <x-policy-layout title="Privacy Policy" intro="Information about the current AgriMarket experience." icon="shield-check" :sections="[
        ['Introduction','This draft describes current platform information handling.'],
        ['Personal information collected','Registration and profiles use names, email, phone and saved address information.'],
        ['Purpose of information processing','Account information supports access, orders, delivery and support.'],
        ['Account and KYC information','Farmer verification uses farm details and private NRC documentation reviewed by authorized administrators.'],
        ['Order, payment and delivery information','Orders retain product, price, address and delivery fee snapshots.'],
        ['Location information','Delivery uses saved addresses; live GPS is outside the current platform scope.'],
        ['Customer Feedback and public consent','Only approved feedback with explicit public consent is eligible for public display.'],
        ['Information sharing','Authorized participants access information required for their marketplace roles.'],
        ['Data security and retention','Sensitive verification documents use private storage. Retention periods require review.'],
        ['User privacy choices','Customers can manage permitted profile details and public feedback consent.'],
        ['Contact information','Use the Contact Us page for questions.'],
    ]" />
@endsection
