@php
    $adminError = request()->is('admin', 'admin/*')
        && auth()->guard()->hasUser()
        && auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN);
@endphp

@extends($adminError ? 'layouts.admin' : 'layouts.app', $adminError
    ? ['pageTitle' => 'Page Not Found', 'breadcrumbs' => ['Admin', 'Error', '404']]
    : ['title' => 'Page not found · AgriMarket'])

@section('content')
    @if ($adminError)
        <x-admin.page-heading title="Page Not Found" description="This address does not match an available Admin Panel page." />
        <x-empty-state title="We could not find that page." message="The admin page may not be available yet.">
            <x-button href="{{ route('portal.admin') }}">Return to Dashboard</x-button>
        </x-empty-state>
    @else
        <x-public-page title="Page not found" eyebrow="404" intro="This address does not match an available AgriMarket page.">
            <x-empty-state title="We could not find that page." message="The business feature you are looking for may not be implemented yet.">
                <a class="button button--primary" href="{{ route('home') }}">Return Home</a>
            </x-empty-state>
        </x-public-page>
    @endif
@endsection
