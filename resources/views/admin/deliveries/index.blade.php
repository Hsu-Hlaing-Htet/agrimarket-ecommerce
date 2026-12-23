@extends('layouts.admin', ['pageTitle' => 'Deliveries', 'breadcrumbs' => ['Admin', 'Operations', 'Deliveries']])
@section('content')
<x-admin.page-heading title="{{ __('Deliveries') }}" description="{{ __('Monitor and manage delivery operations.') }}" />
<section class="admin-card" aria-label="{{ __('Deliveries') }}">
    <x-admin.data-table :paginator="$deliveries" :selectable="false" :page-size-enabled="true" data-admin-deliveries>
        <x-slot:toolbar>
            <form class="admin-table-toolbar" method="GET" action="{{ route('admin.deliveries.index') }}" aria-label="{{ __('Search and filter deliveries') }}" data-table-filter-form>
                <input type="hidden" name="sort" value="{{ $sort }}" data-default-value="date" data-table-sort-field>
                <input type="hidden" name="direction" value="{{ $direction }}" data-default-value="desc" data-table-direction-field>
                <div class="admin-table-toolbar__search"><label class="sr-only" for="admin-delivery-search">{{ __('Search deliveries') }}</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="admin-delivery-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search order, agent, farmer or customer') }}" data-table-search></div></div>
                <div class="admin-table-toolbar__actions">
                    <x-admin.dropdown-select id="admin-delivery-status" name="status" label="Filter by delivery status" :value="$filters['status'] ?? ''" :options="array_merge([['value'=>'','label'=>'All statuses']], array_map(fn ($status) => ['value'=>$status,'label'=>ucwords(strtolower(str_replace('_',' ',$status)))], ['PENDING','ACCEPTED','REJECTED','EXPIRED','PICKED_UP','IN_TRANSIT','DELIVERED','FAILED']))" />
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="{{ __('Apply filters') }}" aria-label="{{ __('Apply filters') }}"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button variant="quiet" class="admin-toolbar-icon" title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}" :href="route('admin.deliveries.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                    <x-admin.table-export :href="route('admin.deliveries.index', [...request()->except(['page', 'export']), 'export' => 'csv'])" />
                </div>
            </form>
        </x-slot:toolbar>

        @if($deliveries->isEmpty())
            <div class="admin-table-empty"><x-empty-state :title="$hasFilters ? 'No matching deliveries' : 'No deliveries yet'" :message="$hasFilters ? 'Try changing the search or status filter.' : 'Assignments will appear here after an Admin offers a ready order to a delivery agent.'" /></div>
        @else
            <table class="ui-table admin-data-table__table admin-deliveries-table" data-data-table-grid data-server-sort data-row-number-start="{{ $deliveries->firstItem() ?? 1 }}">
                <thead><tr>
                    <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                    <x-admin.table-heading label="Order Number" column="order" type="number" min-width="130" :default-sort="$sort === 'order' ? $direction : null" />
                    <x-admin.table-heading label="Delivery Agent" column="agent" min-width="190" :default-sort="$sort === 'agent' ? $direction : null" />
                    <x-admin.table-heading label="Farmer" column="farmer" min-width="170" :default-sort="$sort === 'farmer' ? $direction : null" />
                    <x-admin.table-heading label="Customer" column="customer" min-width="170" :default-sort="$sort === 'customer' ? $direction : null" />
                    <x-admin.table-heading label="Status" column="status" min-width="145" :default-sort="$sort === 'status' ? $direction : null" />
                    <x-admin.table-heading label="Assigned At" column="date" type="number" min-width="165" :default-sort="$sort === 'date' ? $direction : null" />
                </tr></thead>
                <tbody>@foreach($deliveries as $order)
                    @php
                        $assignment = $order->deliveryAssignments->first();
                        $status = match(true) {
                            $assignment->status === 'PENDING' && $assignment->expires_at->isPast() => 'EXPIRED',
                            $assignment->status === 'COMPLETED' => 'DELIVERED',
                            $assignment->status === 'ACCEPTED' && $order->status === 'DELIVERY_FAILED' => 'FAILED',
                            $assignment->status === 'ACCEPTED' && ! $assignment->ended_at && in_array($order->status, ['PICKED_UP','IN_TRANSIT'], true) => $order->status,
                            default => $assignment->status,
                        };
                        $detailUrl = route('admin.deliveries.show', array_merge(['order'=>$order], request()->only(['search','status','sort','direction','per_page','page'])));
                    @endphp
                    <tr class="admin-order-row" tabindex="0" role="link" data-admin-order-href="{{ $detailUrl }}">
                        <td class="admin-data-table__row-number" data-table-row-number>{{ $deliveries->firstItem()+$loop->index }}</td>
                        <th scope="row" data-sort-value="{{ $order->id }}">#{{ $order->id }}</th>
                        <td data-sort-value="{{ $assignment->agent?->full_name }}"><span class="admin-delivery-agent">@if($assignment->agent)<x-portal.avatar :user="$assignment->agent" />@endif<span>{{ $assignment->agent?->full_name ?? '—' }}</span></span></td>
                        <td data-sort-value="{{ $order->farmer_name }}">{{ $order->farmer_name }}</td>
                        <td data-sort-value="{{ $order->customer_name }}">{{ $order->customer_name }}</td>
                        <td data-sort-value="{{ $status }}"><x-admin.status-badge :status="$status" :label="ucwords(strtolower(str_replace('_',' ',$status)))" /></td>
                        <td data-sort-value="{{ $assignment->offered_at->getTimestamp() }}"><time datetime="{{ $assignment->offered_at->toAtomString() }}">{{ $assignment->offered_at->format('d M Y, H:i') }}</time></td>
                    </tr>
                @endforeach</tbody>
            </table>
        @endif
    </x-admin.data-table>
</section>
@endsection
