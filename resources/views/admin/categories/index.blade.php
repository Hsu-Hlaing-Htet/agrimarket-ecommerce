@extends('layouts.portal', ['title' => 'Category Management · AgriMarket'])

@section('portal-content')
    <header class="portal-welcome">
        <div>
            <p class="eyebrow">Admin management</p>
            <h1>Categories</h1>
            <p>Manage the crop categories used by AgriMarket.</p>
        </div>
        <x-button href="{{ route('admin.categories.create') }}">Add category</x-button>
    </header>

    <section class="portal-progress" aria-labelledby="categories-list-title">
        <div class="section-heading">
            <div><p class="eyebrow">Crop catalogue</p><h2 id="categories-list-title">All categories</h2></div>
        </div>

        @if ($categories->isEmpty())
            <x-empty-state title="No categories yet" message="Add the approved crop categories to prepare the catalogue for product management.">
                <x-button href="{{ route('admin.categories.create') }}">Add the first category</x-button>
            </x-empty-state>
        @else
            <x-table>
                <thead>
                    <tr><th scope="col">Name</th><th scope="col">Description</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <th scope="row">{{ $category->name }}</th>
                            <td>{{ $category->description ?: '—' }}</td>
                            <td>
                                <x-status-indicator
                                    :label="ucfirst(strtolower($category->status))"
                                    :tone="$category->status === 'ACTIVE' ? 'success' : 'neutral'"
                                />
                            </td>
                            <td><x-button variant="quiet" href="{{ route('admin.categories.edit', $category) }}">Edit</x-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="pagination-links">{{ $categories->links() }}</div>
        @endif
    </section>
@endsection
