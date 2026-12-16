@extends('layouts.admin', ['pageTitle'=>'Sales Reports','breadcrumbs'=>['Farmer','Sales Reports'],'sidebarPortal'=>\App\Http\Controllers\PortalController::dataFor(auth()->user()),'portalContext'=>'Farmer Portal','portalIsAdmin'=>false])
@section('content')
<div data-sales-report>
<x-admin.page-heading title="Sales Reports" description="Analyze your sales performance and transaction history.">
    <x-button :href="route('farmer.sales-reports.index',array_merge(request()->except(['export','products_page','transactions_page']),['export'=>'products']))" variant="quiet" data-sales-export><x-admin.icon name="download" size="16" /> Export Product Sales CSV</x-button>
    <x-button :href="route('farmer.sales-reports.index',array_merge(request()->except(['export','products_page','transactions_page']),['export'=>'transactions']))" variant="quiet" data-sales-export><x-admin.icon name="download" size="16" /> Export Transactions CSV</x-button>
</x-admin.page-heading>
<div class="admin-dashboard">
    <nav class="admin-dashboard-ranges" aria-label="Sales date range">@foreach(['7D','30D','90D','12M'] as $option)<a data-sales-link href="{{ route('farmer.sales-reports.index',array_merge(request()->except(['start','end','products_page','transactions_page']),['range'=>$option])) }}" class="{{ $period['range']===$option?'is-active':'' }}" @if($period['range']===$option) aria-current="page" @endif>{{ $option }}</a>@endforeach</nav>
    <form method="GET" action="{{ route('farmer.sales-reports.index') }}" class="admin-table-toolbar" data-sales-period>
        <input type="hidden" name="range" value="custom">
        <x-forms.chrono-select id="sales-start" name="start" label="Start Date" :value="$period['start']->format('Y-m-d')" :max-date="now()->format('Y-m-d')" max-field="sales-end" hint="Choose the start date. It must not be after the end date." required />
        <x-forms.chrono-select id="sales-end" name="end" label="End Date" :value="$period['end']->format('Y-m-d')" :max-date="now()->format('Y-m-d')" min-field="sales-start" hint="Choose the end date. It must not be before the start date or in the future." required />
        <x-button type="submit">Apply</x-button>
    </form>
    <p class="field-error" data-sales-error role="alert" hidden></p>
    <div class="admin-dashboard-kpis">@foreach($kpis as $kpi)<x-admin.dashboard-kpi :label="$kpi['label']" :value="number_format((int)$kpi['value'])" :icon="$kpi['icon']" :comparison="$kpi['change']" :sparkline="$kpi['trend']" />@endforeach</div>
    <x-admin.dashboard-chart title="Sales Performance" subtitle="Completed and paid product sales, excluding delivery fees and refunds">
        <div class="admin-dashboard-chart" data-dashboard-line data-labels='@json($labels)' data-series='@json($salesTrend)' data-previous='@json($priorTrend)' data-unit="MMK" role="img" aria-label="Sales performance"></div><div class="admin-dashboard-legend"><span><i></i> Current period</span><span><i class="is-previous"></i> Previous period</span></div>
    </x-admin.dashboard-chart>
    @include('farmer.sales-reports._table',['kind'=>'product','rows'=>$products])
    @include('farmer.sales-reports._table',['kind'=>'transaction','rows'=>$transactions])
</div>
</div>
@endsection
