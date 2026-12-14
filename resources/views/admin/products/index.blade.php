@extends('layouts.admin', ['pageTitle' => 'Products', 'breadcrumbs' => ['Admin', 'Catalog', 'Products']])
@section('content')
<x-admin.page-heading title="Products" description="Read-only view of farmer product listings." />
<section class="admin-card" aria-label="Products">
    <x-admin.data-table :from="$products->firstItem()" :to="$products->lastItem()" :total="$products->total()" :per-page="$products->perPage()" :selectable="false" :page-size-enabled="true">
        <x-slot:toolbar>
            <form class="admin-table-toolbar" method="GET" action="{{ route('admin.products.index') }}" aria-label="Search and filter products" data-table-filter-form>
                <input type="hidden" name="sort" value="{{ $sort }}" data-default-value="updated" data-table-sort-field>
                <input type="hidden" name="direction" value="{{ $direction }}" data-default-value="desc" data-table-direction-field>
                <div class="admin-table-toolbar__search"><label class="sr-only" for="admin-product-search">Search products</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="admin-product-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search product, farmer or category" data-table-search></div></div>
                <div class="admin-table-toolbar__actions">
                    <x-admin.dropdown-select id="admin-product-farmer" name="farmer" label="Filter by farmer" :value="$filters['farmer'] ?? ''" :options="array_merge([['value'=>'','label'=>'All farmers']], $farmers->map(fn ($farmer) => ['value'=>$farmer->id,'label'=>$farmer->full_name])->all())" />
                    <x-admin.dropdown-select id="admin-product-category" name="category" label="Filter by category" :value="$filters['category'] ?? ''" :options="array_merge([['value'=>'','label'=>'All categories']], $categories->map(fn ($category) => ['value'=>$category->id,'label'=>$category->name])->all())" />
                    <x-admin.dropdown-select id="admin-product-status" name="status" label="Filter by status" :value="$filters['status'] ?? ''" :options="[['value'=>'','label'=>'All statuses'],['value'=>'ACTIVE','label'=>'Active'],['value'=>'INACTIVE','label'=>'Inactive']]" />
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="Apply filters" aria-label="Apply filters"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button variant="quiet" class="admin-toolbar-icon" title="Reset filters" aria-label="Reset filters" :href="route('admin.products.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                </div>
            </form>
        </x-slot:toolbar>
        <x-slot:pagination>@if($products->total()) {{ $products->links() }} @endif</x-slot:pagination>
        @if($products->isEmpty())
            <div class="admin-table-empty"><x-empty-state :title="$hasFilters ? 'No matching products' : 'No products yet'" :message="$hasFilters ? 'Try changing the search or filters.' : 'Products will appear here when farmers create listings.'" /></div>
        @else
            <table class="ui-table admin-data-table__table" data-data-table-grid data-server-sort data-row-number-start="{{ $products->firstItem() ?? 1 }}">
                <thead><tr>
                    <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                    <x-admin.table-heading label="Product Image" column="image" :sortable="false" :resizable="false" min-width="92" />
                    <x-admin.table-heading label="Product Name" column="name" min-width="170" :default-sort="$sort === 'name' ? $direction : null" />
                    <x-admin.table-heading label="Farmer" column="farmer" min-width="160" :default-sort="$sort === 'farmer' ? $direction : null" />
                    <x-admin.table-heading label="Category" column="category" min-width="140" :default-sort="$sort === 'category' ? $direction : null" />
                    <x-admin.table-heading label="Price (MMK/kg)" column="price" type="number" min-width="145" :default-sort="$sort === 'price' ? $direction : null" />
                    <x-admin.table-heading label="Stock (kg)" column="stock" type="number" min-width="115" :default-sort="$sort === 'stock' ? $direction : null" />
                    <x-admin.table-heading label="Status" column="status" min-width="110" :default-sort="$sort === 'status' ? $direction : null" />
                    <x-admin.table-heading label="Updated At" column="updated" type="number" min-width="140" :default-sort="$sort === 'updated' ? $direction : null" />
                </tr></thead>
                <tbody>@foreach($products as $product)
                    @php
                        $mainImage = $product->images->firstWhere('is_main', true) ?? $product->images->first();
                        $detailUrl = route('admin.products.show', array_merge(['product'=>$product], request()->only(['search','farmer','category','status','sort','direction','per_page','page'])));
                        $updatedAt = $product->updated_at->copy()->setTimezone(config('app.timezone'));
                        $stock = str_contains((string)$product->stock_kg, '.') ? rtrim(rtrim((string)$product->stock_kg, '0'), '.') : (string)$product->stock_kg;
                    @endphp
                    <tr data-product-row tabindex="0" aria-label="View {{ $product->name }}">
                        <td class="admin-data-table__row-number" data-table-row-number>{{ $products->firstItem()+$loop->index }}</td>
                        <td>@if($mainImage)<img class="admin-product-image" src="{{ \Illuminate\Support\Facades\Storage::url($mainImage->path) }}" alt="" loading="lazy">@else<span class="admin-product-image admin-product-image--empty"><x-admin.icon name="product" size="18" /></span>@endif</td>
                        <th scope="row" data-sort-value="{{ $product->name }}"><a href="{{ $detailUrl }}" data-product-link>{{ $product->name }}</a></th>
                        <td data-sort-value="{{ trim($product->farmer_first_name.' '.$product->farmer_last_name) }}">{{ trim($product->farmer_first_name.' '.$product->farmer_last_name) }}</td>
                        <td data-sort-value="{{ $product->category_name }}">{{ $product->category_name }}</td>
                        <td data-sort-value="{{ $product->price_mmk_per_kg }}">{{ number_format((int)$product->price_mmk_per_kg) }}</td>
                        <td data-sort-value="{{ $product->stock_kg }}">{{ $stock }}</td>
                        <td data-sort-value="{{ $product->status }}"><x-admin.status-badge :status="$product->status" /></td>
                        <td data-sort-value="{{ $updatedAt->getTimestamp() }}"><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y') }}</time></td>
                    </tr>
                @endforeach</tbody>
            </table>
        @endif
    </x-admin.data-table>
</section>
@endsection
