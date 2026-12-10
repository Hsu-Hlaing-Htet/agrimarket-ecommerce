@php
    $adminError = request()->is('admin', 'admin/*')
        && auth()->guard()->hasUser()
        && auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN);
@endphp

@extends($adminError ? 'layouts.admin' : 'layouts.app', $adminError
    ? ['pageTitle' => 'Access Denied', 'breadcrumbs' => ['Admin', 'Error', '403']]
    : ['title' => 'Access denied · AgriMarket'])

@section('content')
    @if ($adminError)
        <x-admin.page-heading title="Access Denied" description="This admin action is not available to your account." />
        <x-empty-state title="You do not have permission to open this page." message="Return to the Admin Panel dashboard and continue with an available action.">
            <x-button href="{{ route('portal.admin') }}" variant="quiet">Return to Dashboard</x-button>
        </x-empty-state>
    @else
        <x-public-page title="Access denied" eyebrow="403" intro="This area is not available to your account role.">
            <x-empty-state title="You do not have permission to open this page." message="Use the portal assigned to your account, or return to the homepage.">
                <a class="button button--quiet" href="{{ route('home') }}">Go to Home</a>
            </x-empty-state>
        </x-public-page>
    @endif
@endsection
