@extends('layouts.admin', ['pageTitle' => 'Payments', 'breadcrumbs' => ['Admin', 'Operations', 'Payments']])

@section('content')
<x-admin.page-heading title="Payments" description="View and manage payment records." />
<section class="admin-card" aria-label="Payments">
    <x-admin.data-table :from="$payments->firstItem()" :to="$payments->lastItem()" :total="$payments->total()" :per-page="$payments->perPage()" :selectable="false" :page-size-enabled="true">
        <x-slot:toolbar>
            <form class="admin-table-toolbar" method="GET" action="{{ route('admin.payments.index') }}" aria-label="Search and filter payments" data-table-filter-form>
                <input type="hidden" name="sort" value="{{ $sort }}" data-default-value="date" data-table-sort-field>
                <input type="hidden" name="direction" value="{{ $direction }}" data-default-value="desc" data-table-direction-field>
                <div class="admin-table-toolbar__search">
                    <label class="sr-only" for="admin-payment-search">Search payments</label>
                    <div class="admin-search-field">
                        <x-admin.icon name="search" size="18" />
                        <input id="admin-payment-search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="Search order, customer, farmer or reference" data-table-search>
                    </div>
                </div>
                <div class="admin-table-toolbar__actions">
                    <x-admin.dropdown-select id="admin-payment-method" name="method" label="Filter by payment method" :value="$filters['method'] ?? ''" :options="[['value' => '', 'label' => 'All methods'], ...collect($methods)->map(fn ($label, $value) => compact('label', 'value'))->values()->all()]" />
                    <x-admin.dropdown-select id="admin-payment-status" name="status" label="Filter by payment status" :value="$filters['status'] ?? ''" :options="[['value' => '', 'label' => 'All statuses'], ...array_map(fn ($status) => ['value' => $status, 'label' => ucfirst(strtolower($status))], $statuses)]" />
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="Apply filters" aria-label="Apply filters"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button variant="quiet" :href="route('admin.payments.index', $listQuery)" data-table-refresh>Refresh</x-button>
                    <x-button variant="quiet" class="admin-toolbar-icon" title="Reset filters" aria-label="Reset filters" :href="route('admin.payments.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                </div>
            </form>
        </x-slot:toolbar>
        <x-slot:pagination>{{ $payments->links() }}</x-slot:pagination>

        @if($payments->isEmpty())
            <div class="admin-table-empty">
                <x-empty-state :title="$hasFilters ? 'No matching payments' : 'No payments yet'" :message="$hasFilters ? 'Try changing the search or filters.' : 'Payment records appear here after checkout.'" />
            </div>
        @else
            <table class="ui-table admin-data-table__table admin-payments-table" data-data-table-grid data-server-sort data-row-number-start="{{ $payments->firstItem() }}">
                <thead><tr>
                    <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                    @foreach(['order' => ['Order Number', 130], 'customer' => ['Customer', 160], 'farmer' => ['Farmer', 160], 'method' => ['Payment Method', 180], 'amount' => ['Amount (MMK)', 140], 'status' => ['Status', 125], 'date' => ['Payment Date', 165]] as $column => [$label, $minWidth])
                        <x-admin.table-heading :label="$label" :column="$column" :min-width="$minWidth" :default-sort="$sort === $column ? $direction : null" />
                    @endforeach
                </tr></thead>
                <tbody>
                    @foreach($payments as $payment)
                        @php($detailUrl = route('admin.payments.show', ['payment' => $payment, ...$listQuery]))
                        <tr class="admin-order-row" data-admin-order-href="{{ $detailUrl }}">
                            <td class="admin-data-table__row-number" data-table-row-number>{{ $payments->firstItem() + $loop->index }}</td>
                            <th scope="row"><a href="{{ $detailUrl }}" aria-label="Payment details for order {{ $payment->order_id }}">#{{ $payment->order_id }}</a></th>
                            <td>{{ $payment->order->customer_name }}</td>
                            <td>{{ $payment->order->farmer_name }}</td>
                            <td>{{ $methods[$payment->method] ?? $payment->method }}</td>
                            <td>{{ number_format((int) $payment->amount_mmk) }}</td>
                            <td><x-admin.status-badge :status="$payment->status" /></td>
                            <td>
                                @if($payment->paid_at)
                                    <time datetime="{{ $payment->paid_at->toAtomString() }}">{{ $payment->paid_at->format('d M Y, H:i') }}</time>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-admin.data-table>
</section>
@endsection
