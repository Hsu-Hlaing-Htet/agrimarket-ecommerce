@extends('layouts.admin', ['pageTitle' => 'Orders', 'breadcrumbs' => ['Admin', 'Operations', 'Orders']])
@section('content')
<x-admin.page-heading title="{{ __('Orders') }}" description="{{ __('Review orders and manage ready-for-pickup delivery offers.') }}" />
<section class="admin-card" aria-label="{{ __('Orders') }}">
    <x-admin.data-table :paginator="$orders" :selectable="false" :page-size-enabled="true">
        <x-slot:toolbar>
            <form class="admin-table-toolbar" method="GET" action="{{ route('admin.orders.index') }}" aria-label="{{ __('Search and filter orders') }}" data-table-filter-form>
                <input type="hidden" name="sort" value="{{ $sort }}" data-default-value="number" data-table-sort-field>
                <input type="hidden" name="direction" value="{{ $direction }}" data-default-value="desc" data-table-direction-field>
                <div class="admin-table-toolbar__search"><label class="sr-only" for="admin-order-search">{{ __('Search orders') }}</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="admin-order-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search order, customer, farmer or product') }}" data-table-search></div></div>
                <div class="admin-table-toolbar__actions">
                    <x-admin.dropdown-select id="admin-order-status" name="status" label="Filter by order status" :value="$filters['status'] ?? ''" :options="array_merge([['value'=>'','label'=>'All statuses']], array_map(fn ($status) => ['value'=>$status,'label'=>($status === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_',' ',$status))))], ['PENDING','CONFIRMED','PACKING','READY_FOR_PICKUP','ASSIGNED','PICKED_UP','IN_TRANSIT','DELIVERED','REJECTED','CANCELLED','DELIVERY_FAILED']))" />
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="{{ __('Apply filters') }}" aria-label="{{ __('Apply filters') }}"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button variant="quiet" class="admin-toolbar-icon" title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}" :href="route('admin.orders.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                    <x-admin.table-export :href="route('admin.orders.index', [...request()->except(['page', 'export']), 'export' => 'csv'])" />
                </div>
            </form>
        </x-slot:toolbar>

        @if($orders->isEmpty())
            <div class="admin-table-empty"><x-empty-state :title="$hasFilters ? 'No matching orders' : 'No orders yet'" :message="$hasFilters ? 'Try changing the search or status filter.' : 'Customer orders will appear here after checkout.'" /></div>
        @else
            <table class="ui-table admin-data-table__table admin-orders-table" data-data-table-grid data-server-sort data-row-number-start="{{ $orders->firstItem() ?? 1 }}">
                <thead><tr>
                    <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                    <x-admin.table-heading label="Order Number" column="number" type="number" min-width="130" :default-sort="$sort === 'number' ? $direction : null" />
                    <x-admin.table-heading label="Customer" column="customer" min-width="170" :default-sort="$sort === 'customer' ? $direction : null" />
                    <x-admin.table-heading label="Farmer" column="farmer" min-width="170" :default-sort="$sort === 'farmer' ? $direction : null" />
                    <x-admin.table-heading label="Total (MMK)" column="total" type="number" min-width="130" :default-sort="$sort === 'total' ? $direction : null" />
                    <x-admin.table-heading label="Payment" column="payment" min-width="145" :default-sort="$sort === 'payment' ? $direction : null" />
                    <x-admin.table-heading label="Order Status" column="status" min-width="150" :default-sort="$sort === 'status' ? $direction : null" />
                    <x-admin.table-heading label="Order Date" column="date" type="number" min-width="150" :default-sort="$sort === 'date' ? $direction : null" />
                </tr></thead>
                <tbody>@foreach($orders as $order)
                    @php($detailUrl = route('admin.orders.show', array_merge(['order'=>$order], request()->only(['search','status','sort','direction','per_page','page']))))
                    <tr class="admin-order-row" tabindex="0" role="link" data-admin-order-href="{{ $detailUrl }}">
                        <td class="admin-data-table__row-number" data-table-row-number>{{ $orders->firstItem()+$loop->index }}</td>
                        <th scope="row" data-sort-value="{{ $order->id }}">#{{ $order->id }}</th>
                        <td data-sort-value="{{ $order->customer_name }}">{{ $order->customer_name }}</td>
                        <td data-sort-value="{{ $order->farmer_name }}">{{ $order->farmer_name }}</td>
                        <td data-sort-value="{{ $order->total_mmk }}">{{ number_format((int)$order->total_mmk) }}</td>
                        <td data-sort-value="{{ $order->payment_method }}">{{ __($order->payment_method === 'COD' ? 'Cash on Delivery (COD)' : 'Online Payment') }}</td>
                        <td data-sort-value="{{ $order->status }}"><x-admin.status-badge :status="$order->status" :label="($order->status === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_',' ',$order->status))))" /></td>
                        <td data-sort-value="{{ $order->created_at->getTimestamp() }}"><time datetime="{{ $order->created_at->toAtomString() }}">{{ $order->created_at->format('d M Y, H:i') }}</time></td>
                    </tr>
                @endforeach</tbody>
            </table>
        @endif
    </x-admin.data-table>
</section>
@endsection
