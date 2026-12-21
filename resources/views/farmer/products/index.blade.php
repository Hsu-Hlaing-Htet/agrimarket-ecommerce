@extends('layouts.admin', ['pageTitle' => 'Products', 'breadcrumbs' => ['Farmer', 'Products'], 'sidebarPortal' => \App\Http\Controllers\PortalController::dataFor(auth()->user()), 'portalContext' => 'Farmer Portal', 'portalIsAdmin' => false])

@section('content')
    <x-admin.page-heading title="{{ __('Products') }}">
        @if (auth()->user()->canSell())
            <x-button :href="route('farmer.products.create')">{{ __('Add Product') }}</x-button>
        @endif
    </x-admin.page-heading>

    <section class="admin-card">
        <x-admin.data-table :paginator="$products" :selectable="false">
            <x-slot:toolbar>
                <form class="admin-table-toolbar" method="GET" action="{{ route('farmer.products.index') }}" aria-label="{{ __('Search and filter products') }}" data-table-filter-form>
                    <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'updated' }}" data-default-value="updated" data-table-sort-field>
                    <input type="hidden" name="direction" value="{{ $filters['direction'] ?? 'desc' }}" data-default-value="desc" data-table-direction-field>
                    <div class="admin-table-toolbar__search">
                        <label class="sr-only" for="product-search">{{ __('Search products') }}</label>
                        <div class="admin-search-field">
                            <x-admin.icon name="search" size="18" />
                            <input id="product-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search products') }}" maxlength="120" data-table-search>
                        </div>
                    </div>
                    <div class="admin-table-toolbar__actions">
                        <x-admin.dropdown-select id="product-category" name="category" label="Filter by category" :value="$filters['category'] ?? ''" :options="array_merge([['value' => '', 'label' => 'All categories']], $categories->map(fn ($category) => ['value' => $category->id, 'label' => $category->name])->all())" />
                        <x-admin.dropdown-select id="product-status" name="status" label="Filter by status" :value="$filters['status'] ?? ''" :options="[['value' => '', 'label' => 'All statuses'], ['value' => 'ACTIVE', 'label' => 'Active'], ['value' => 'INACTIVE', 'label' => 'Inactive']]" />
                        <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="{{ __('Apply filters') }}" aria-label="{{ __('Apply filters') }}"><x-admin.icon name="filter" size="18" /></x-button>
                        <x-button variant="quiet" class="admin-toolbar-icon" title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}" :href="route('farmer.products.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                        <x-admin.table-export :href="route('farmer.products.index', [...request()->except(['page', 'export']), 'export' => 'csv'])" />
                    </div>
                </form>
            </x-slot:toolbar>

            @if ($products->isEmpty())
                <div class="admin-table-empty"><x-empty-state :title="request()->hasAny(['search', 'category', 'status']) ? 'No matching products' : 'No products yet'" :message="request()->hasAny(['search', 'category', 'status']) ? 'Try a different search or filter.' : 'Your product listings will appear here.'" /></div>
            @else
                <table class="ui-table admin-data-table__table" data-admin-table data-server-sort data-row-number-start="{{ $products->firstItem() ?? 1 }}">
                    <thead><tr>
                        <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                        <x-admin.table-heading label="Name" column="name" min-width="164" />
                        <x-admin.table-heading label="Category" column="category" min-width="130" />
                        <x-admin.table-heading label="Price (MMK/kg)" column="price" type="number" min-width="150" />
                        <x-admin.table-heading label="Stock (kg)" column="stock" type="number" min-width="120" />
                        <x-admin.table-heading label="Rating" column="rating" type="number" min-width="170" :default-sort="($filters['sort'] ?? 'updated') === 'rating' ? ($filters['direction'] ?? 'desc') : null" />
                        <x-admin.table-heading label="Status" column="status" min-width="104" />
                        <x-admin.table-heading label="Updated At" column="updated" type="number" min-width="130" />
                    </tr></thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr data-product-row tabindex="0">
                                <td class="admin-data-table__row-number" data-table-row-number>{{ $products->firstItem() + $loop->index }}</td>
                                <th scope="row" data-sort-value="{{ $product->name }}"><a href="{{ route('farmer.products.show', ['product' => $product, ...request()->only(['search', 'category', 'status', 'sort', 'direction', 'page'])]) }}" data-product-link>{{ $product->name }}</a></th>
                                <td data-sort-value="{{ $product->category->name }}">{{ $product->category->name }}</td>
                                <td data-sort-value="{{ $product->price_mmk_per_kg }}">{{ preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', explode('.', (string) $product->price_mmk_per_kg)[0]) }}</td>
                                <td data-sort-value="{{ $product->stock_kg }}">{{ str_contains((string) $product->stock_kg, '.') ? rtrim(rtrim((string) $product->stock_kg, '0'), '.') : $product->stock_kg }}</td>
                                <td data-sort-value="{{ $product->visible_reviews_avg_rating ?? '' }}"><x-products.rating :product="$product" /></td>
                                <td data-sort-value="{{ $product->status }}">
                                    <form method="POST" action="{{ route('farmer.products.status', $product) }}" data-product-status-form>
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $product->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE' }}">
                                        <button type="submit" role="switch" aria-checked="{{ $product->status === 'ACTIVE' ? 'true' : 'false' }}" aria-label="{{ $product->status === 'ACTIVE' ? 'Turn off' : 'Turn on' }} {{ $product->name }}" class="product-status-toggle" @disabled(!auth()->user()->canSell())><span></span></button>
                                    </form>
                                </td>
                                @php($updatedAt = $product->updated_at->copy()->setTimezone(config('app.timezone')))
                                <td data-sort-value="{{ $updatedAt->getTimestamp() }}"><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y') }}</time></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.data-table>
    </section>
@endsection
