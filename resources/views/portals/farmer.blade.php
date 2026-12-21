@extends('layouts.admin', ['pageTitle'=>'Dashboard','breadcrumbs'=>['Farmer','Dashboard'],'sidebarPortal'=>$portal,'portalContext'=>$portal['title'],'portalIsAdmin'=>false])
@section('content')
<x-admin.page-heading title="{{ __('Dashboard') }}" description="Overview of your farm performance.">
    <nav class="admin-dashboard-ranges" aria-label="{{ __('Analytics date range') }}">@foreach(['7D','30D','90D','12M'] as $option)<a href="{{ route('portal.farmer',['range'=>$option]) }}" class="{{ $range === $option ? 'is-active' : '' }}" @if($range === $option) aria-current="page" @endif data-farmer-link>{{ $option }}</a>@endforeach</nav>
</x-admin.page-heading>
<div class="admin-dashboard farmer-dashboard" data-farmer-dashboard>
    <div class="admin-dashboard-kpis">@foreach($kpis as $kpi)<x-admin.dashboard-kpi :label="$kpi['label']" :value="number_format($kpi['value'])" :icon="$kpi['icon']" :comparison="$kpi['change']" :sparkline="$kpi['trend']" />@endforeach</div>
    <div class="admin-dashboard-charts">
        <x-admin.dashboard-chart title="{{ __('Sales Overview') }}" subtitle="Completed and paid product sales, excluding delivery fees and refunds"><div class="admin-dashboard-chart" data-dashboard-line data-labels='@json($labels)' data-series='@json($salesTrend)' data-previous='@json($previousSales)' data-unit="MMK" role="img" aria-label="Sales overview"></div><div class="admin-dashboard-legend"><span><i></i> {{ __('Current period') }}</span><span><i class="is-previous"></i> {{ __('Previous period') }}</span></div></x-admin.dashboard-chart>
        <x-admin.dashboard-chart title="{{ __('Order Trends') }}"><div class="admin-dashboard-chart" data-dashboard-line data-labels='@json($labels)' data-series='@json($orderTrend)' data-previous='@json($previousOrderTrend)' data-unit="orders" role="img" aria-label="{{ __('Order trends') }}"></div><div class="admin-dashboard-legend"><span><i></i> {{ __('Current period') }}</span><span><i class="is-previous"></i> {{ __('Previous period') }}</span></div></x-admin.dashboard-chart>
    </div>
    <x-admin.dashboard-chart title="{{ __('Recent Orders') }}">
        <a class="admin-dashboard-view-all" href="{{ route('farmer.orders.index') }}" data-farmer-link>{{ __('View All →') }}</a>
        @if($recentOrders->isEmpty())<p class="admin-dashboard-empty">{{ __('No orders in this period.') }}</p>@else
        <div class="admin-dashboard-table-scroll"><table class="ui-table admin-data-table__table"><thead><tr><th>{{ __('Order Number') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Total Amount') }}</th><th>{{ __('Order Status') }}</th><th>{{ __('Order Date') }}</th></tr></thead><tbody>@foreach($recentOrders as $order)<tr class="admin-order-row" tabindex="0" role="link" data-admin-order-href="{{ route('farmer.orders.show',$order) }}"><th scope="row">#{{ $order->id }}</th><td>{{ $order->customer_name }}</td><td>{{ number_format((int)$order->total_mmk) }} MMK</td><td><x-admin.status-badge :status="$order->status" :label="match($order->status) {'PACKING'=>'Preparing','READY_FOR_PICKUP'=>'Ready',default=>ucwords(strtolower(str_replace('_',' ',$order->status)))}" /></td><td><time datetime="{{ $order->created_at->toAtomString() }}">{{ $order->created_at->format('d M Y, H:i') }}</time></td></tr>@endforeach</tbody></table></div>
        @endif
    </x-admin.dashboard-chart>
    <div class="admin-dashboard-overview-row">
        <x-admin.dashboard-chart title="Best-selling Products">
            @forelse($bestSales as $sale)
                @php
                    $product = $bestProducts->get($sale->product_id);
                    $image = $product ? \App\Support\LandingProductImages::resolve($product)['main'] : null;
                @endphp
                <div class="admin-dashboard-farmer">@if($image)<img class="farmer-dashboard-product-image" src="{{ $image }}" alt="" loading="lazy">@else<span class="farmer-dashboard-product-image farmer-dashboard-product-image--empty"><x-products.image-unavailable class="product-image-unavailable--compact" /></span>@endif<div class="admin-dashboard-farmer__main"><strong>{{ $product?->name ?? 'Unavailable product' }}</strong><small>{{ rtrim(rtrim(number_format((float)$sale->quantity,2,'.',''),'0'),'.') }} kg · {{ number_format((int)$sale->sales) }} MMK</small><div class="admin-dashboard-farmer__track"><span style="width: {{ (float)$bestSales->first()->sales > 0 ? round((float)$sale->sales/(float)$bestSales->first()->sales*100) : 0 }}%"></span></div></div></div>
            @empty<p class="admin-dashboard-empty">{{ __('No completed, paid product sales in this period.') }}</p>@endforelse
        </x-admin.dashboard-chart>
        <x-admin.dashboard-chart title="{{ __('Recent Activity') }}">
            @if($activity->isEmpty())<p class="admin-dashboard-empty">{{ __('No activity in this period.') }}</p>@else<ol class="admin-dashboard-activity">@foreach($activity as $event)<li><span class="admin-dashboard-activity__dot" aria-hidden="true"></span><span><strong>{{ $event['label'] }}</strong><small>{{ $event['detail'] }}</small></span><time datetime="{{ $event['at']->toAtomString() }}">{{ $event['at']->format('d M Y, H:i') }}</time></li>@endforeach</ol>@endif
        </x-admin.dashboard-chart>
        <x-admin.dashboard-chart title="Low-stock Products" subtitle="Available stock below 10 kg">
            @forelse($lowStock as $product)
                @php($image = \App\Support\LandingProductImages::resolve($product)['main'])
                <div class="admin-dashboard-farmer">@if($image)<img class="farmer-dashboard-product-image" src="{{ $image }}" alt="" loading="lazy">@else<span class="farmer-dashboard-product-image farmer-dashboard-product-image--empty"><x-products.image-unavailable class="product-image-unavailable--compact" /></span>@endif<div class="admin-dashboard-farmer__main"><strong>{{ $product->name }}</strong><small>{{ rtrim(rtrim(number_format((float)$product->available_kg,2,'.',''),'0'),'.') }} kg available</small></div></div>
            @empty<p class="admin-dashboard-empty">{{ __('No low-stock products.') }}</p>@endforelse
        </x-admin.dashboard-chart>
    </div>
</div>
@endsection
