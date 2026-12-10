@extends('layouts.app', ['title' => 'Access denied · AgriMarket'])

@section('content')
    <x-public-page title="Access denied" eyebrow="403" intro="This area is not available to your account role.">
        <x-empty-state title="You do not have permission to open this page." message="Use the portal assigned to your account, or return to the homepage.">
            <a class="button button--quiet" href="{{ route('home') }}">Go to Home</a>
        </x-empty-state>
    </x-public-page>
@endsection
