@extends('layouts.admin', ['pageTitle' => 'Category Management', 'breadcrumbs' => ['Admin', 'Catalog', 'Categories']])

@section('content')
    <x-admin.page-heading title="Category Management" description="Manage product categories on AgriMarket.">
        <x-button href="{{ route('admin.categories.create') }}">
            <span class="admin-button-icon" aria-hidden="true">+</span> Add Category
        </x-button>
    </x-admin.page-heading>

    <section class="admin-summary-grid" aria-label="Category summary">
        <x-admin.summary-card label="Total Categories" :value="number_format($summary->total_count)" icon="folder" />
        <x-admin.summary-card label="Active Categories" :value="number_format($summary->active_count)" icon="category" tone="success" />
        <x-admin.summary-card label="Inactive Categories" :value="number_format($summary->inactive_count)" icon="category" tone="muted" />
    </section>

    <section class="admin-card" aria-labelledby="category-table-title">
        <div class="admin-card__header">
            <div>
                <h2 id="category-table-title">Categories</h2>
                <p>{{ number_format($summary->total_count) }} total categories</p>
            </div>

            <form class="admin-category-filters" method="GET" action="{{ route('admin.categories.index') }}">
                <label class="sr-only" for="category-search">Search categories</label>
                <div class="admin-search-field">
                    <x-admin.icon name="search" size="18" />
                    <input id="category-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search categories" maxlength="120">
                </div>

                <label class="sr-only" for="category-status">Filter by status</label>
                <select id="category-status" name="status">
                    <option value="">All statuses</option>
                    <option value="ACTIVE" @selected(($filters['status'] ?? '') === 'ACTIVE')>Active</option>
                    <option value="INACTIVE" @selected(($filters['status'] ?? '') === 'INACTIVE')>Inactive</option>
                </select>

                <x-button type="submit" variant="quiet">Filter</x-button>
                @if (($filters['search'] ?? '') !== '' || ($filters['status'] ?? '') !== '')
                    <a class="admin-clear-filter" href="{{ route('admin.categories.index') }}">Clear</a>
                @endif
            </form>
        </div>

        @if ($categories->isEmpty())
            <div class="admin-table-empty">
                <x-empty-state
                    :title="(int) $summary->total_count === 0 ? 'No categories yet' : 'No matching categories'"
                    :message="(int) $summary->total_count === 0 ? 'Add an approved crop category to begin organizing marketplace products.' : 'Try a different search or status filter.'"
                >
                    @if ((int) $summary->total_count === 0)
                        <x-button href="{{ route('admin.categories.create') }}">Add the first category</x-button>
                    @endif
                </x-empty-state>
            </div>
        @else
            <div class="admin-table-scroll">
                <x-table>
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Description</th>
                            <th scope="col">Status</th>
                            <th scope="col">Updated</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            @php($updatedAt = $category->updated_at->copy()->setTimezone(config('app.timezone')))
                            <tr>
                                <th scope="row">{{ $category->name }}</th>
                                <td class="admin-category-description">{{ $category->description ?: '—' }}</td>
                                <td><x-admin.status-badge :status="$category->status" /></td>
                                <td><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y') }}</time></td>
                                <td>
                                    <a class="admin-table-action" href="{{ route('admin.categories.edit', $category) }}" aria-label="Edit {{ $category->name }}">
                                        <x-admin.icon name="edit" size="16" /><span>Edit</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>

            <div class="admin-table-footer">
                <p>Showing {{ $categories->firstItem() }}–{{ $categories->lastItem() }} of {{ $categories->total() }}</p>
                <div class="admin-pagination">{{ $categories->links() }}</div>
            </div>
        @endif
    </section>
@endsection
