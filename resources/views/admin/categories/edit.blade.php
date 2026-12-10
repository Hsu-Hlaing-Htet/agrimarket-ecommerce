@extends('layouts.portal', ['title' => 'Edit category · AgriMarket'])

@section('portal-content')
    <header class="portal-welcome">
        <div><p class="eyebrow">Admin management</p><h1>Edit category</h1><p>Update its name, description or availability.</p></div>
    </header>

    <section class="portal-progress" aria-labelledby="category-form-title">
        <div class="section-heading"><div><p class="eyebrow">Crop catalogue</p><h2 id="category-form-title">{{ $category->name }}</h2></div></div>
        @include('admin.categories._form')
    </section>
@endsection
