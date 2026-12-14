@php
    $adminAccount = $user->hasRole('ADMIN');
    $accountLayout = $adminAccount ? 'layouts.admin' : 'layouts.app';
    $accountLayoutData = $adminAccount
        ? ['pageTitle' => 'Profile', 'breadcrumbs' => ['Admin', 'Profile']]
        : ['title' => 'Profile · AgriMarket', 'portalTheme' => true, 'profileDesign' => true,
            'portalTitle' => str_replace('_', ' ', ucfirst(strtolower($user->role))).' Portal'];
@endphp
@extends($accountLayout, $accountLayoutData)

@section('content')
<div class="page-shell customer-profile">
    <x-account.profile-card :user="$user" />
</div>
@endsection
