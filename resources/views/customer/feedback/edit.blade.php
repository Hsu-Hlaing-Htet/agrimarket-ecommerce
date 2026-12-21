@extends('layouts.app', ['title' => 'Edit Feedback · AgriMarket'])
@section('content')
<div class="page-shell feedback-page">
    <x-back-button :href="route('customer.feedback.index')" />
    <header class="feedback-page__heading"><h1>{{ __('Edit feedback') }}</h1><p>{{ __('Updated feedback stays hidden until an Admin shows it again.') }}</p></header>
    <section class="admin-card feedback-page__panel">@include('customer.feedback._form', ['entry' => $feedback])</section>
</div>
@endsection
