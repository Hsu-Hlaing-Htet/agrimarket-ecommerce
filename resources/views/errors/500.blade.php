@php
    $adminError = request()->is('admin', 'admin/*')
        && auth()->guard()->hasUser()
        && auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN);
@endphp

@extends($adminError ? 'layouts.admin' : 'layouts.app', $adminError
    ? ['pageTitle' => 'Request Error', 'breadcrumbs' => ['Admin', 'Error', '500']]
    : ['title' => 'Something went wrong · AgriMarket'])

@section('content')
    @if ($adminError)
        <x-admin.page-heading title="Something Went Wrong" description="The Admin Panel could not complete that request." />
        <x-empty-state title="Please try again later." message="No category or account changes should be inferred from this error page.">
            <x-button href="{{ route('portal.admin') }}" variant="quiet">Return to Dashboard</x-button>
        </x-empty-state>
    @else
        <x-public-page title="Something went wrong" eyebrow="500" intro="AgriMarket could not complete that request.">
            <x-empty-state title="Please try again later." message="No order, payment or delivery status should be inferred from this error page.">
                <a class="button button--quiet" href="{{ route('home') }}">Return Home</a>
            </x-empty-state>
        </x-public-page>
    @endif
@endsection
