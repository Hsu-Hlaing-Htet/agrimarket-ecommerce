@php
    $adminAccount = $user->hasRole('ADMIN');
    $farmerAccount = $user->hasRole('FARMER');
    $customerAccount = $user->hasRole('CUSTOMER');
    $accountLayout = $adminAccount || $farmerAccount ? 'layouts.admin' : 'layouts.app';
    $accountLayoutData = $adminAccount || $farmerAccount
        ? ['pageTitle' => 'Security', 'breadcrumbs' => [$adminAccount ? 'Admin' : 'Farmer', 'Security'],
            'sidebarPortal' => $farmerAccount ? \App\Http\Controllers\PortalController::dataFor($user) : null,
            'portalContext' => $farmerAccount ? 'Farmer Portal' : 'Admin Panel', 'portalIsAdmin' => $adminAccount]
        : ($customerAccount
            ? ['title' => 'Security · AgriMarket']
            : ['title' => 'Security · AgriMarket', 'portalTheme' => true, 'profileDesign' => false,
                'portalTitle' => str_replace('_', ' ', ucfirst(strtolower($user->role))).' Portal']);
@endphp
@extends($accountLayout, $accountLayoutData)

@section('content')
<div class="page-shell customer-profile account-security {{ $farmerAccount ? 'farmer-profile' : '' }}">
    <x-account.security-card :user="$user" />
</div>
@endsection
