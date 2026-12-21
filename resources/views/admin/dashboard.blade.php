@extends('layouts.admin', ['pageTitle' => 'Dashboard', 'breadcrumbs' => ['Admin', 'Dashboard']])
@section('content')
<x-admin.page-heading title="{{ __('Dashboard') }}" description="{{ __('Overview of your marketplace performance.') }}">
    <nav class="admin-dashboard-ranges" aria-label="{{ __('Analytics date range') }}">
        @foreach(['7D','30D','90D','12M'] as $option)
            <a href="{{ route('portal.admin', ['range' => $option]) }}" class="{{ $range === $option ? 'is-active' : '' }}" @if($range === $option) aria-current="page" @endif>{{ $option }}</a>
        @endforeach
    </nav>
</x-admin.page-heading>
<div class="admin-dashboard" data-admin-dashboard>
    <div class="admin-dashboard-kpis">
        <x-admin.dashboard-kpi label="Total Sales (MMK)" :value="number_format((int) $salesTotal)" icon="payment" :comparison="$comparisons['sales']" :sparkline="$currentSales" />
        <x-admin.dashboard-kpi label="Total Orders" :value="number_format($orderCount)" icon="order" :comparison="$comparisons['orders']" :sparkline="$orderTrend" />
        <x-admin.dashboard-kpi label="Total Customers" :value="number_format($customerCount)" icon="users" :comparison="$comparisons['customers']" :sparkline="$customerTrend" />
        <x-admin.dashboard-kpi label="Total Farmers" :value="number_format($farmerCount)" icon="farmer" :comparison="$comparisons['farmers']" :sparkline="$farmerTrend" />
        <x-admin.dashboard-kpi label="Total Products" :value="number_format($productCount)" icon="product" :comparison="$comparisons['products']" :sparkline="$productTrend" />
        <x-admin.dashboard-kpi label="Active Deliveries" :value="number_format($activeDeliveries)" icon="delivery" data-dashboard-active-deliveries />
    </div>
    <div class="admin-dashboard-charts">
        <x-admin.dashboard-chart title="{{ __('Sales Overview') }}" subtitle="{{ __('Completed and paid product sales, excluding delivery fees and refunds') }}">
            <div class="admin-dashboard-chart" data-dashboard-line data-labels='@json($labels)' data-series='@json($currentSales)' data-previous='@json($priorSales)' data-unit="MMK" role="img" aria-label="{{ __('Sales overview with previous period comparison') }}"></div>
            <div class="admin-dashboard-legend"><span><i></i> {{ __('Current period') }}</span><span><i class="is-previous"></i> {{ __('Previous period') }}</span></div>
        </x-admin.dashboard-chart>
        <x-admin.dashboard-chart title="{{ __('Order Trends') }}" subtitle="{{ __('Orders placed in the selected period') }}">
            <div class="admin-dashboard-chart" data-dashboard-line data-labels='@json($labels)' data-series='@json($orderTrend)' data-unit="orders" role="img" aria-label="{{ __('Order trends') }}"></div>
        </x-admin.dashboard-chart>
    </div>
    <div class="admin-dashboard-recent-orders">
        <x-admin.dashboard-chart title="{{ __('Recent Orders') }}">
            <a class="admin-dashboard-view-all" href="{{ route('admin.orders.index') }}">{{ __('View All') }} <span aria-hidden="true">→</span></a>
            @if($recentOrders->isEmpty())<p class="admin-dashboard-empty">{{ __('No orders yet.') }}</p>@else
                <div class="admin-dashboard-table-scroll"><table class="ui-table admin-data-table__table"><thead><tr><th>{{ __('Order Number') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Farmer') }}</th><th>{{ __('Total Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Order Date') }}</th></tr></thead><tbody>
                @foreach($recentOrders as $order)
                    <tr class="admin-order-row" tabindex="0" role="link" data-admin-order-href="{{ route('admin.orders.show', $order) }}"><th scope="row">#{{ $order->id }}</th><td>{{ $order->customer_name }}</td><td>{{ $order->farmer_name }}</td><td>{{ number_format((int) $order->total_mmk) }} MMK</td><td><x-admin.status-badge :status="$order->status" :label="$order->status === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_',' ',$order->status)))" /></td><td><time datetime="{{ $order->created_at->toAtomString() }}">{{ $order->created_at->format('d M Y') }}</time></td></tr>
                @endforeach
                </tbody></table></div>
            @endif
        </x-admin.dashboard-chart>
    </div>
    <div class="admin-dashboard-overview-row">
        <x-admin.dashboard-chart title="{{ __('Active Delivery Agents') }}" subtitle="{{ __('Currently online or busy') }}">
            <div data-dashboard-agents>
                @forelse($agents as $agent)
                    <div class="admin-dashboard-agent"><span class="admin-dashboard-agent__avatar"><x-portal.avatar :user="$agent" /><span class="admin-dashboard-agent__dot" aria-label="{{ __('Online or busy') }}"></span></span><span class="admin-dashboard-agent__name">{{ $agent->full_name }}</span></div>
                @empty
                    <p class="admin-dashboard-empty">{{ __('No agents online right now.') }}</p>
                @endforelse
            </div>
        </x-admin.dashboard-chart>
        <x-admin.dashboard-chart title="{{ __('Recent Activity') }}">
        @if($activity->isEmpty())<p class="admin-dashboard-empty">{{ __('No supported activity yet.') }}</p>@else
            <ol class="admin-dashboard-activity">@foreach($activity as $event)<li><span class="admin-dashboard-activity__dot" aria-hidden="true"></span><span><strong>{{ $event['label'] }}</strong><small>{{ $event['detail'] }}</small></span><time datetime="{{ $event['at']->toAtomString() }}">{{ $event['at']->format('d M Y, H:i') }}</time></li>@endforeach</ol>
        @endif
    </x-admin.dashboard-chart>
        <x-admin.dashboard-chart title="{{ __('Top-performing Farmers') }}">
            @forelse($topFarmers as $farmer)
                <div class="admin-dashboard-farmer"><x-portal.avatar :user="$farmer" /><div class="admin-dashboard-farmer__main"><strong>{{ trim($farmer->first_name.' '.$farmer->last_name) }}</strong><small>{{ $farmer->completed_orders }} completed orders · {{ number_format((int) $farmer->sales_mmk) }} MMK</small><div class="admin-dashboard-farmer__track"><span style="width: {{ $topFarmers->first()->sales_mmk > 0 ? round(((float) $farmer->sales_mmk / (float) $topFarmers->first()->sales_mmk) * 100) : 0 }}%"></span></div></div></div>
            @empty <p class="admin-dashboard-empty">{{ __('No completed, paid sales in this period.') }}</p> @endforelse
        </x-admin.dashboard-chart>
    </div>
</div>
@endsection
