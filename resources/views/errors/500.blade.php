@extends('layouts.app', ['title' => 'Something went wrong · AgriMarket'])

@section('content')
    <x-public-page title="Something went wrong" eyebrow="500" intro="AgriMarket could not complete that request.">
        <x-empty-state title="Please try again later." message="No order, payment or delivery status should be inferred from this error page.">
            <a class="button button--quiet" href="{{ route('home') }}">Return Home</a>
        </x-empty-state>
    </x-public-page>
@endsection
