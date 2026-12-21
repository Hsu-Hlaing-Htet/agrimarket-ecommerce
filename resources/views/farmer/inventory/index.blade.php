@extends('layouts.admin', ['pageTitle' => 'Inventory', 'breadcrumbs' => ['Farmer', 'Inventory'], 'sidebarPortal' => \App\Http\Controllers\PortalController::dataFor(auth()->user()), 'portalContext' => 'Farmer Portal', 'portalIsAdmin' => false])

@section('content')
<x-admin.page-heading title="{{ __('Inventory') }}" />
<section class="admin-card">
    <x-admin.data-table :paginator="$products" :selectable="false">
        <x-slot:toolbar>
            <form method="GET" action="{{ route('farmer.inventory.index') }}" class="admin-table-toolbar" aria-label="{{ __('Search and filter inventory') }}" data-table-filter-form>
                <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'updated' }}" data-default-value="updated" data-table-sort-field>
                <input type="hidden" name="direction" value="{{ $filters['direction'] ?? 'desc' }}" data-default-value="desc" data-table-direction-field>
                <div class="admin-table-toolbar__search"><label class="sr-only" for="inventory-search">{{ __('Search inventory') }}</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="inventory-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="{{ __('Search inventory') }}" data-table-search></div></div>
                <div class="admin-table-toolbar__actions">
                    <x-admin.dropdown-select id="inventory-category" name="category" label="Filter by category" :value="$filters['category'] ?? ''" :options="array_merge([['value' => '', 'label' => 'All categories']], $categories->map(fn ($category) => ['value' => $category->id, 'label' => $category->name])->all())" />
                    <x-admin.dropdown-select id="inventory-stock" name="stock" label="Filter by stock" :value="$filters['stock'] ?? ''" :options="[['value' => '', 'label' => 'All stock'], ['value' => 'IN_STOCK', 'label' => 'In Stock'], ['value' => 'OUT_OF_STOCK', 'label' => 'Out of Stock']]" />
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="{{ __('Apply filters') }}" aria-label="{{ __('Apply filters') }}"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button variant="quiet" class="admin-toolbar-icon" title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}" :href="route('farmer.inventory.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                    <x-admin.table-export :href="route('farmer.inventory.index', [...request()->except(['page', 'export']), 'export' => 'csv'])" />
                </div>
            </form>
        </x-slot:toolbar>

        @if ($products->isEmpty())
            <div class="admin-table-empty"><x-empty-state :title="request()->hasAny(['search', 'category', 'stock']) ? 'No matching inventory' : 'No inventory yet'" :message="request()->hasAny(['search', 'category', 'stock']) ? 'Try a different search or filter.' : 'Products will appear here when created.'" /></div>
        @else
            <table class="ui-table admin-data-table__table" data-admin-table data-server-sort data-row-number-start="{{ $products->firstItem() ?? 1 }}">
                <thead><tr>
                    <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                    <x-admin.table-heading label="Image" column="image" :sortable="false" min-width="82" />
                    <x-admin.table-heading label="Name" column="name" min-width="170" />
                    <x-admin.table-heading label="Category" column="category" min-width="130" />
                    <x-admin.table-heading label="Current Stock (kg)" column="stock" type="number" min-width="155" />
                    <x-admin.table-heading label="Stock Status" column="stock-status" min-width="130" />
                    <x-admin.table-heading label="Updated At" column="updated" type="number" min-width="130" />
                    <x-admin.table-heading label="Actions" column="actions" :sortable="false" :resizable="false" min-width="94" />
                </tr></thead>
                <tbody>
                @foreach ($products as $product)
                    @php($thumbnail = \App\Support\LandingProductImages::resolve($product)['main'])
                    <tr>
                        <td class="admin-data-table__row-number" data-table-row-number>{{ $products->firstItem() + $loop->index }}</td>
                        <td>@if ($thumbnail)<img class="inventory-thumbnail" src="{{ $thumbnail }}" alt="" loading="lazy">@else<span class="inventory-thumbnail inventory-thumbnail--empty"><x-products.image-unavailable class="product-image-unavailable--compact" /></span>@endif</td>
                        <th scope="row" data-sort-value="{{ $product->name }}">{{ $product->name }}</th>
                        <td>{{ $product->category->name }}</td>
                        <td data-sort-value="{{ $product->stock_kg }}">{{ str_contains((string) $product->stock_kg, '.') ? rtrim(rtrim((string) $product->stock_kg, '0'), '.') : $product->stock_kg }}</td>
                        <td data-sort-value="{{ $product->stock_kg > 0 ? 'In Stock' : 'Out of Stock' }}"><span class="admin-status-badge admin-status-badge--{{ $product->stock_kg > 0 ? 'active' : 'inactive' }}"><span class="admin-status-badge__dot" aria-hidden="true"></span>{{ $product->stock_kg > 0 ? 'In Stock' : 'Out of Stock' }}</span></td>
                        @php($updatedAt = $product->updated_at->copy()->setTimezone(config('app.timezone')))
                        <td data-sort-value="{{ $updatedAt->getTimestamp() }}"><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y') }}</time></td>
                        <td>@if (auth()->user()->canSell())<button class="admin-table-action" type="button" data-dialog-open="inventory-adjust" data-inventory-edit data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}" data-product-category="{{ $product->category->name }}" data-product-thumbnail="{{ $thumbnail ?? '' }}" data-current-stock="{{ $product->stock_kg }}" data-action="{{ route('farmer.inventory.adjust', $product) }}" aria-label="{{ __('Update stock for :product', ['product' => $product->name]) }}" title="{{ __('Update stock') }}"><x-admin.icon name="edit" size="16" /><span class="sr-only">{{ __('Update stock') }}</span></button>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </x-admin.data-table>
</section>
@if (auth()->user()->canSell())
    @php($selectedThumbnail = $selectedProduct ? \App\Support\LandingProductImages::resolve($selectedProduct)['main'] : null)
    <x-modal id="inventory-adjust" title="{{ __('Update Stock') }}" :open-on-load="$errors->any() && $selectedProduct !== null">
        <x-form-errors />
        <form method="POST" action="{{ $selectedProduct ? route('farmer.inventory.adjust', $selectedProduct) : route('farmer.inventory.adjust', 0) }}" class="form-stack" data-inventory-form data-async-form data-current-stock="{{ $selectedProduct?->stock_kg ?? '0.00' }}">
            @csrf
            <input type="hidden" name="inventory_product" value="{{ $selectedProduct?->id ?? '' }}">
            <div class="inventory-modal-product">
                <img data-inventory-thumbnail src="{{ $selectedThumbnail ?? '' }}" alt="" @if (!$selectedThumbnail) hidden @endif>
                <span data-inventory-image-fallback @if ($selectedThumbnail) hidden @endif><x-products.image-unavailable class="product-image-unavailable--compact" /></span>
                <div><strong data-inventory-product-name>{{ $selectedProduct?->name ?? '' }}</strong><p data-inventory-category>{{ $selectedProduct?->category?->name ?? '' }}</p></div>
            </div>
            <div class="inventory-modal-stock"><div><span>{{ __('Current stock') }}</span><strong data-inventory-current-stock>{{ $selectedProduct?->stock_kg ?? '—' }} kg</strong></div><div><span>{{ __('Stock status') }}</span><span class="admin-status-badge admin-status-badge--{{ ($selectedProduct?->stock_kg ?? 0) > 0 ? 'active' : 'inactive' }}" data-inventory-status><span class="admin-status-badge__dot" aria-hidden="true"></span><span data-inventory-status-label>{{ ($selectedProduct?->stock_kg ?? 0) > 0 ? 'In Stock' : 'Out of Stock' }}</span></span></div></div>
            <fieldset class="inventory-direction"><legend>{{ __('Adjustment') }}</legend><div class="inventory-direction__options"><label><input type="radio" name="direction" value="IN" @checked(old('direction', 'IN') === 'IN')><span>{{ __('Stock In') }}</span></label><label><input type="radio" name="direction" value="OUT" @checked(old('direction') === 'OUT')><span>{{ __('Stock Out') }}</span></label></div></fieldset>
            <div class="form-field"><label for="inventory-quantity">{{ __('Quantity (kg)') }}</label><div class="inventory-quantity"><button type="button" data-inventory-step="-5" aria-label="{{ __('Decrease quantity by 5 kg') }}">−</button><input id="inventory-quantity" name="quantity_kg" type="text" inputmode="decimal" pattern="(?:0|[1-9][0-9]{0,9})(?:\.(?:00|25|50|75))?" value="{{ old('quantity_kg') }}" required><button type="button" data-inventory-step="5" aria-label="{{ __('Increase quantity by 5 kg') }}">+</button></div></div>
            <p class="inventory-stock-preview" aria-live="polite" data-inventory-preview>{{ __('New stock: —') }}</p>
            <div class="form-actions product-form-actions"><x-button type="button" variant="quiet" data-dialog-close>{{ __('Cancel') }}</x-button><x-button type="submit">{{ __('Update Stock') }}</x-button></div>
        </form>
    </x-modal>
@endif
@endsection
