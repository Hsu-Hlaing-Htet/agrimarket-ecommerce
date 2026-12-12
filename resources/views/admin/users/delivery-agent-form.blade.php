@php($title = $agent->exists ? 'Edit Delivery Agent' : 'Create Delivery Agent')
@extends('layouts.admin', ['pageTitle' => $title, 'breadcrumbs' => ['Admin', 'Delivery Agents', $title]])

@section('content')
    <x-admin.page-heading :title="$title" />
    <section class="admin-card agent-form-card" aria-label="{{ $title }}">
        @include('admin.users._delivery-agent-form')
    </section>
@endsection
