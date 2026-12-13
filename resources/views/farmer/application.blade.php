@extends('layouts.admin', ['pageTitle' => 'Farmer Application', 'breadcrumbs' => ['Farmer', 'Application'], 'sidebarPortal' => $portal, 'portalContext' => $portal['title'], 'portalIsAdmin' => false])
@section('content')
<x-admin.page-heading title="Farmer Application"><x-button variant="quiet" :href="route('portal.farmer')">Back</x-button></x-admin.page-heading>
<x-form-errors />
@if ($latest)
    <p>Application status: <x-admin.status-badge :status="$latest->status" /></p>
    @if ($latest->rejection_reason)<p>Rejection reason: {{ $latest->rejection_reason }}</p>@endif
@endif
@if (! $latest || $latest->status === 'REJECTED')
    <form method="POST" action="{{ route('farmer.application.store') }}" enctype="multipart/form-data" class="admin-card farmer-application-form form-stack">
        @csrf
        <section><h2>Personal Information</h2><p>{{ $user->full_name }} · {{ $user->email }} · {{ $user->phone }}</p><a href="{{ route('account.edit') }}">Edit personal information</a></section>
        @include('farmer._fields', ['farm' => $user->farmerProfile?->toArray() ?? []])
        <x-button type="submit">{{ $latest ? 'Resubmit application' : 'Submit application' }}</x-button>
    </form>
@else
    <p>{{ $latest->status === 'PENDING' ? 'Your application is awaiting Admin review.' : 'Your KYC is approved. Selling also requires an active account and selling permission.' }}</p>
@endif
@endsection
