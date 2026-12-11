@extends('layouts.admin', ['pageTitle' => 'Category Management', 'breadcrumbs' => ['Admin', 'Catalog', 'Categories']])

@section('content')
    <x-admin.page-heading title="Categories" description="Manage product categories on AgriMarket.">
        <x-button href="{{ route('admin.categories.create') }}">
            <span class="admin-button-icon" aria-hidden="true">+</span> Add
        </x-button>
    </x-admin.page-heading>
    <section class="admin-card" aria-labelledby="category-table-title">


        <x-admin.data-table
            :from="$categories->firstItem()"
            :to="$categories->lastItem()"
            :total="$categories->total()"
            :per-page="$categories->perPage()"
        >
            <x-slot:toolbar>
                <form class="admin-category-toolbar-form" method="GET" action="{{ route('admin.categories.index') }}" aria-label="Search and filter categories" data-table-filter-form>
                    <div class="admin-category-toolbar-form__search">
                        <label class="sr-only" for="category-search">Search categories</label>
                        <div class="admin-search-field">
                            <x-admin.icon name="search" size="18" />
                            <input id="category-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search categories" maxlength="120" data-table-search>
                        </div>
                    </div>

                    <div class="admin-category-toolbar-form__actions">
                        <x-admin.dropdown-select
                            id="category-status"
                            name="status"
                            label="Filter by status"
                            :value="$filters['status'] ?? ''"
                            :options="[
                                ['value' => '', 'label' => 'All statuses'],
                                ['value' => 'ACTIVE', 'label' => 'Active'],
                                ['value' => 'INACTIVE', 'label' => 'Inactive'],
                            ]"
                        />

                        <x-button type="submit" variant="quiet">
                            <x-admin.icon name="filter" size="16" /> Filter
                        </x-button>
                        <x-button
                            type="button"
                            variant="quiet"
                            disabled
                            title="Export is not available yet."
                            aria-describedby="category-export-note"
                        >
                            <x-admin.icon name="download" size="16" /> Export
                        </x-button>
                        <span class="sr-only" id="category-export-note">Export is disabled because an export workflow has not been implemented.</span>

                        <a
                            class="admin-clear-filter"
                            href="{{ route('admin.categories.index') }}"
                            data-table-clear-filters
                            @if (($filters['search'] ?? '') === '' && ($filters['status'] ?? '') === '') hidden @endif
                        >Clear</a>
                    </div>
                </form>
            </x-slot:toolbar>

            <x-slot:pagination>
                @if ($categories->total() > 0)
                    <div class="admin-pagination">{{ $categories->links() }}</div>
                @endif
            </x-slot:pagination>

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
                <table class="ui-table admin-data-table__table" data-admin-table>
                    <thead>
                        <tr>
                            <th scope="col" class="admin-data-table__selection-cell" data-min-width="48">
                                <input type="checkbox" aria-label="Select all categories on this page" data-table-select-all>
                            </th>
<x-admin.table-heading label="Name" column="name"
    min-width="150" default-sort="asc" />

<x-admin.table-heading label="Description" column="description"
    min-width="180" />

<x-admin.table-heading label="Status" column="status"
    min-width="100" />

<x-admin.table-heading label="Updated" column="updated"
    type="number" min-width="130" />

<x-admin.table-heading label="Actions" column="actions"
    :sortable="false" min-width="90" />
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            @php($updatedAt = $category->updated_at->copy()->setTimezone(config('app.timezone')))
                            <tr>
                                <td class="admin-data-table__selection-cell">
                                    <input type="checkbox" value="{{ $category->id }}" aria-label="Select category: {{ $category->name }}" data-table-row-select>
                                </td>
                                <th scope="row" data-sort-value="{{ $category->name }}">{{ $category->name }}</th>
                                <td class="admin-category-description" data-sort-value="{{ $category->description ?? '' }}">{{ $category->description ?: '—' }}</td>
                                <td data-sort-value="{{ $category->status }}"><x-admin.status-badge :status="$category->status" /></td>
                                <td data-sort-value="{{ $updatedAt->getTimestamp() }}"><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y') }}</time></td>
                                <td>
                                    <a class="admin-table-action" href="{{ route('admin.categories.edit', $category) }}" aria-label="Edit {{ $category->name }}">
                                        <x-admin.icon name="edit" size="16" /><span>Edit</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.data-table>
    </section>
@endsection
