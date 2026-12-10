@extends('layouts.admin', ['pageTitle' => 'Dashboard', 'breadcrumbs' => ['Admin', 'Dashboard']])

@section('content')
    <x-admin.page-heading
        title="Dashboard"
        :description="'Welcome back, '.$admin->first_name.'. Manage AgriMarket from one place.'"
    />

    <section class="admin-dashboard-card" aria-labelledby="admin-dashboard-catalog-title">
        <div class="admin-dashboard-card__icon"><x-admin.icon name="category" size="22" /></div>
        <div class="admin-dashboard-card__content">
            <p class="admin-eyebrow">Catalog</p>
            <h2 id="admin-dashboard-catalog-title">Category management</h2>
            <p>Create and maintain the crop categories used by the marketplace.</p>
        </div>
        <a class="admin-dashboard-card__link" href="{{ route('admin.categories.index') }}">
            Manage categories <span aria-hidden="true">→</span>
        </a>
    </section>
@endsection
