@extends('layouts.admin', ['pageTitle' => 'Category Management', 'breadcrumbs' => ['Admin', 'Catalog', 'Categories']])

@php
    $categoryModalContext = old('category_modal_context');
    $createModalHasErrors = $errors->any() && $categoryModalContext === 'create';
@endphp

@section('content')
    <x-admin.page-heading title="Categories" description="Manage product categories on AgriMarket.">
        <x-button type="button" data-dialog-open="category-create-modal">
            <span class="admin-button-icon" aria-hidden="true">+</span> Add
        </x-button>
    </x-admin.page-heading>
    <section class="admin-card" aria-labelledby="category-table-title">


        <x-admin.data-table
            :from="$categories->firstItem()"
            :to="$categories->lastItem()"
            :total="$categories->total()"
            :per-page="$categories->perPage()"
            :selectable="false"
        >
            <x-slot:toolbar>
                <form class="admin-table-toolbar" method="GET" action="{{ route('admin.categories.index') }}" aria-label="Search and filter categories" data-table-filter-form>
                    <div class="admin-table-toolbar__search">
                        <label class="sr-only" for="category-search">Search categories</label>
                        <div class="admin-search-field">
                            <x-admin.icon name="search" size="18" />
                            <input id="category-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search categories" maxlength="120" data-table-search>
                        </div>
                    </div>

                    <div class="admin-table-toolbar__actions">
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

                        <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="Apply filters" aria-label="Apply filters">
                            <x-admin.icon name="filter" size="18" />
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

                        <x-button
                            variant="quiet"
                            class="admin-toolbar-icon"
                            title="Reset filters"
                            aria-label="Reset filters"
                            :href="route('admin.categories.index')"
                            data-table-clear-filters
                        ><x-admin.icon name="refresh" size="18" /></x-button>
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
                            <x-button type="button" data-dialog-open="category-create-modal">Add the first category</x-button>
                        @endif
                    </x-empty-state>
                </div>
            @else
                <table class="ui-table admin-data-table__table" data-admin-table data-row-number-start="{{ $categories->firstItem() ?? 1 }}">
                    <thead>
                        <tr>
                            <x-admin.table-heading label="No." column="row-number"
                                :sortable="false" :resizable="false" min-width="64" />

                            <x-admin.table-heading label="Name" column="name"
                                min-width="164" default-sort="asc" />

                            <x-admin.table-heading label="Description" column="description"
                                min-width="198" />

                            <x-admin.table-heading label="Status" column="status"
                                min-width="104" />

                            <x-admin.table-heading label="Updated" column="updated"
                                type="number" min-width="120" />

                            <x-admin.table-heading label="Actions" column="actions"
                                :sortable="false" min-width="94" />
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            @php
                                $updatedAt = $category->updated_at->copy()->setTimezone(config('app.timezone'));
                            @endphp
                            <tr>
                                <td class="admin-data-table__row-number" data-table-row-number>{{ $categories->firstItem() + $loop->index }}</td>
                                <th scope="row" data-sort-value="{{ $category->name }}">{{ $category->name }}</th>
                                <td class="admin-category-description" data-sort-value="{{ $category->description ?? '' }}">{{ $category->description ?: '—' }}</td>
                                <td data-sort-value="{{ $category->status }}"><x-admin.status-badge :status="$category->status" /></td>
                                <td data-sort-value="{{ $updatedAt->getTimestamp() }}"><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y') }}</time></td>
                                <td>
                                    <div class="admin-category-row-actions">
                                        <button class="admin-table-action" type="button" data-dialog-open="category-edit-{{ $category->id }}" aria-label="Edit {{ $category->name }}" title="Edit category">
                                            <x-admin.icon name="edit" size="16" /><span class="sr-only">Edit</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        <x-modal
            id="category-create-modal"
            title="Add Category"
            description="Create a crop category for the marketplace."
            :open-on-load="$createModalHasErrors"
        >
            @include('admin.categories._form', [
                'category' => new \App\Models\Category(['status' => \App\Models\Category::STATUS_ACTIVE]),
                'modalContext' => 'create',
                'idPrefix' => 'category-create',
            ])
        </x-modal>

        @foreach ($categories as $category)
            @php
                $createdAt = $category->created_at->copy()->setTimezone(config('app.timezone'));
                $categoryUpdatedAt = $category->updated_at->copy()->setTimezone(config('app.timezone'));
                $editModalHasErrors = $errors->any() && $categoryModalContext === 'edit-'.$category->id;
            @endphp

            <x-modal
                id="category-details-{{ $category->id }}"
                title="Category Details"
                description="Review this category and its current status."
            >
                <dl class="admin-category-details">
                    <div>
                        <dt>Category name</dt>
                        <dd>{{ $category->name }}</dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd><x-admin.status-badge :status="$category->status" /></dd>
                    </div>
                    <div class="admin-category-details__description">
                        <dt>Description</dt>
                        <dd>{{ $category->description ?: 'No description provided.' }}</dd>
                    </div>
                    <div>
                        <dt>Created</dt>
                        <dd><time datetime="{{ $createdAt->toAtomString() }}">{{ $createdAt->format('d M Y, H:i') }}</time></dd>
                    </div>
                    <div>
                        <dt>Last updated</dt>
                        <dd><time datetime="{{ $categoryUpdatedAt->toAtomString() }}">{{ $categoryUpdatedAt->format('d M Y, H:i') }}</time></dd>
                    </div>
                </dl>
                <div class="admin-category-modal-actions">
                    <x-button type="button" variant="quiet" data-dialog-close>Close</x-button>
                </div>
            </x-modal>

            <x-modal
                id="category-edit-{{ $category->id }}"
                title="Edit Category"
                :description="'Update '.$category->name.' and its availability.'"
                :open-on-load="$editModalHasErrors"
            >
                @include('admin.categories._form', [
                    'category' => $category,
                    'modalContext' => 'edit-'.$category->id,
                    'idPrefix' => 'category-edit-'.$category->id,
                ])
            </x-modal>
        @endforeach
        </x-admin.data-table>
    </section>
@endsection
