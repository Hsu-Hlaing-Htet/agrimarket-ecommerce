@extends('layouts.app', ['title' => 'Edit Feedback · AgriMarket'])
@section('content')
<div class="page-shell customer-profile">
    <x-back-button :href="route('customer.feedback.index')" />
    <x-admin.page-heading title="Edit Feedback" description="Changes are reviewed again before public display." />
    <section class="admin-card p-5 sm:p-6">@include('customer.feedback._form', ['entry' => $feedback])</section>
</div>
@endsection
