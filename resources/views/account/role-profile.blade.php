@php
    $adminAccount = $user->hasRole('ADMIN');
    $farmerAccount = $user->hasRole('FARMER');
    $accountLayout = $adminAccount || $farmerAccount ? 'layouts.admin' : 'layouts.app';
    $accountLayoutData = $adminAccount || $farmerAccount
        ? ['pageTitle' => 'Profile', 'breadcrumbs' => [$adminAccount ? 'Admin' : 'Farmer', 'Profile'],
            'sidebarPortal' => $farmerAccount ? \App\Http\Controllers\PortalController::dataFor($user) : null,
            'portalContext' => $farmerAccount ? 'Farmer Portal' : 'Admin Panel', 'portalIsAdmin' => $adminAccount]
        : ['title' => 'Profile · AgriMarket', 'portalTheme' => true, 'profileDesign' => ! $user->hasRole('DELIVERY_AGENT'),
            'portalTitle' => str_replace('_', ' ', ucfirst(strtolower($user->role))).' Portal'];
@endphp
@extends($accountLayout, $accountLayoutData)

@section('content')
<div class="page-shell customer-profile {{ $farmerAccount ? 'farmer-profile' : '' }}">
    <x-account.profile-card :user="$user" :kyc-preview="$kycPreview" />
</div>
@endsection
