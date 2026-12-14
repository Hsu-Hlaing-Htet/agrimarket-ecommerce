@extends('layouts.app', ['title' => 'Profile · AgriMarket'])

@section('content')
<div class="page-shell customer-profile">
    <x-account.profile-card :user="$user" />
</div>
@endsection
