@extends('layouts.app', ['title' => 'Page not found · AgriMarket'])

@section('content')
    <x-public-page title="Page not found" eyebrow="404" intro="This address does not match an available AgriMarket page.">
        <x-empty-state title="We could not find that page." message="The business feature you are looking for may not be implemented yet.">
            <a class="button button--primary" href="{{ route('home') }}">Return Home</a>
        </x-empty-state>
    </x-public-page>
@endsection
