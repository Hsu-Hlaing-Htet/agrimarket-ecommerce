@extends('layouts.portal', ['title' => 'Add category · AgriMarket'])

@section('portal-content')
    <header class="portal-welcome">
        <div><p class="eyebrow">Admin management</p><h1>Add category</h1><p>Create a crop category for the marketplace.</p></div>
    </header>

    <section class="portal-progress" aria-labelledby="category-form-title">
        <div class="section-heading"><div><p class="eyebrow">Crop catalogue</p><h2 id="category-form-title">Category details</h2></div></div>
        @include('admin.categories._form')
    </section>
@endsection
