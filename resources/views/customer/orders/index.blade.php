@extends('layouts.app', ['title' => 'Orders · AgriMarket'])

@section('content')
<div class="page-shell cart-page customer-orders">
    <header class="cart-page__heading"><span class="cart-page__heading-icon"><x-admin.icon name="order" size="22" /></span><div><h1>Orders</h1><p>Review your order history.</p></div></header>
    <section class="admin-card" aria-label="Customer orders">
        <x-admin.data-table :from="$orders->firstItem()" :to="$orders->lastItem()" :total="$orders->total()" :per-page="$orders->perPage()" :selectable="false" :page-size-enabled="true">
            <x-slot:toolbar>
                <form class="admin-table-toolbar" method="GET" action="{{ route('customer.orders.index') }}" aria-label="Search and filter orders" data-table-filter-form>
                    <input type="hidden" name="sort" value="{{ $sort }}" data-default-value="order-number" data-table-sort-field>
                    <input type="hidden" name="direction" value="{{ $direction }}" data-default-value="desc" data-table-direction-field>
                    <div class="admin-table-toolbar__search"><label class="sr-only" for="customer-order-search">Search orders</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="customer-order-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Search orders" data-table-search></div></div>
                    <div class="admin-table-toolbar__actions">
                        <x-admin.dropdown-select id="customer-order-status" name="status" label="Filter by order status" :value="$filters['status'] ?? ''" :options="array_merge([['value' => '', 'label' => 'All statuses']], array_map(fn ($status) => ['value' => $status, 'label' => ($status === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_', ' ', $status))))], ['PENDING','CONFIRMED','PACKING','READY_FOR_PICKUP','ASSIGNED','PICKED_UP','IN_TRANSIT','DELIVERED','REJECTED','CANCELLED','DELIVERY_FAILED']))" />
                        <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="Apply filters" aria-label="Apply filters"><x-admin.icon name="filter" size="18" /></x-button>
                        <x-button variant="quiet" class="admin-toolbar-icon" title="Reset filters" aria-label="Reset filters" :href="route('customer.orders.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                    </div>
                </form>
            </x-slot:toolbar>
            <x-slot:pagination>@if($orders->total() > 0) {{ $orders->links() }} @endif</x-slot:pagination>
            @if ($orders->isEmpty())
                <div class="admin-table-empty"><x-empty-state :title="$hasFilters ? 'No matching orders' : 'No orders yet'" :message="$hasFilters ? 'Try a different search or status filter.' : 'Your orders will appear here after checkout.'"><a class="button button--primary" href="{{ route('marketplace') }}">Browse products</a></x-empty-state></div>
            @else
                <table class="ui-table admin-data-table__table" data-admin-table data-server-sort data-row-number-start="{{ $orders->firstItem() ?? 1 }}">
                    <thead><tr>
                        <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                        <x-admin.table-heading label="Order Number" column="order-number" min-width="128" :default-sort="$sort === 'order-number' ? $direction : null" />
                        <x-admin.table-heading label="Farmer" column="farmer" min-width="160" :default-sort="$sort === 'farmer' ? $direction : null" />
                        <x-admin.table-heading label="Total (MMK)" column="total" type="number" min-width="140" :default-sort="$sort === 'total' ? $direction : null" />
                        <x-admin.table-heading label="Payment Method" column="payment-method" min-width="160" :default-sort="$sort === 'payment-method' ? $direction : null" />
                        <x-admin.table-heading label="Order Status" column="status" min-width="150" :default-sort="$sort === 'status' ? $direction : null" />
                        <x-admin.table-heading label="Order Date" column="date" type="number" min-width="150" :default-sort="$sort === 'date' ? $direction : null" />
                    </tr></thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr class="customer-orders__row" tabindex="0" role="link" data-order-href="{{ route('customer.orders.show', $order) }}" aria-label="View order {{ $order->id }}">
                                <td class="admin-data-table__row-number" data-table-row-number>{{ $orders->firstItem() + $loop->index }}</td>
                                <th scope="row" data-sort-value="{{ $order->id }}">#{{ $order->id }}</th>
                                <td data-sort-value="{{ $order->farmer_name }}">{{ $order->farmer_name }}</td>
                                <td data-sort-value="{{ $order->total_mmk }}">{{ number_format((int) $order->total_mmk) }}</td>
                                <td data-sort-value="{{ $order->payment_method }}">{{ $order->payment_method === 'COD' ? 'Cash on Delivery' : 'Mock Online Payment' }}</td>
                                <td data-sort-value="{{ $order->status }}"><x-admin.status-badge :status="$order->status" :label="($order->status === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_', ' ', $order->status))))" /></td>
                                <td data-sort-value="{{ $order->created_at->getTimestamp() }}"><time datetime="{{ $order->created_at->toAtomString() }}">{{ $order->created_at->format('d M Y, H:i') }}</time></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-admin.data-table>
    </section>
</div>
@endsection
