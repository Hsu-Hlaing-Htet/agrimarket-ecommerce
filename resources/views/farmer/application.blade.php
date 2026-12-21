@extends('layouts.admin', ['pageTitle' => 'Farmer Application', 'breadcrumbs' => ['Farmer', 'Application'], 'sidebarPortal' => $portal, 'portalContext' => $portal['title'], 'portalIsAdmin' => false])
@section('content')
<x-back-button :href="route('portal.farmer')" />
<x-admin.page-heading title="{{ __('Farmer Application') }}" />
<x-form-errors />
@if ($latest)
    <p>{{ __('Application status:') }} <x-admin.status-badge :status="$latest->status" /></p>
    @if ($latest->rejection_reason)<p>Rejection reason: {{ $latest->rejection_reason }}</p>@endif
@endif
@if (! $latest || $latest->status === 'REJECTED')
    <form method="POST" action="{{ route('farmer.application.store') }}" enctype="multipart/form-data" class="admin-card farmer-application-form form-stack">
        @csrf
        <section><h2 class="admin-section-heading">{{ __('Personal Information') }}</h2><p>{{ $user->full_name }} · {{ $user->email }} · {{ $user->phone }}</p><p>Pickup address: {{ $user->address }}, {{ $user->township }}</p><a href="{{ route('account.edit') }}">{{ __('Edit personal information') }}</a></section>
        @include('farmer._fields', ['farm' => $user->farmerProfile?->toArray() ?? []])
        <x-button type="submit">{{ $latest ? 'Resubmit application' : 'Submit application' }}</x-button>
    </form>
@else
    <p>{{ $latest->status === 'PENDING' ? 'Your application is awaiting Admin review.' : 'Your KYC is approved. Selling also requires an active account and selling permission.' }}</p>
@endif
@endsection
