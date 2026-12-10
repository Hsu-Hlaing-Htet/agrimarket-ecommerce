@extends('layouts.admin', ['pageTitle' => 'Add Category', 'breadcrumbs' => ['Admin', 'Catalog', 'Categories', 'Add Category']])

@section('content')
    <x-admin.page-heading title="Add Category" description="Create a crop category for the marketplace." />

    <section class="admin-card admin-form-card" aria-labelledby="category-form-title">
        <div class="admin-card__header"><div><h2 id="category-form-title">Category details</h2><p>Fields marked required must be completed.</p></div></div>
        @include('admin.categories._form')
    </section>
@endsection
