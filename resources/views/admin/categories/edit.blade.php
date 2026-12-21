@extends('layouts.admin', ['pageTitle' => 'Edit Category', 'breadcrumbs' => ['Admin', 'Catalog', 'Categories', 'Edit Category']])

@section('content')
    <x-admin.page-heading title="{{ __('Edit Category') }}" description="Update {{ $category->name }} and its availability." />

    <section class="admin-card admin-form-card" aria-labelledby="category-form-title">
        <div class="admin-card__header"><div><h2 id="category-form-title">{{ __('Category details') }}</h2><p>{{ __('Update the name, description or active status.') }}</p></div></div>
        @include('admin.categories._form')
    </section>
@endsection
