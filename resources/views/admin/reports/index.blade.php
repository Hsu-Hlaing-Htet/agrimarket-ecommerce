@extends('layouts.admin',['pageTitle'=>'Reports','breadcrumbs'=>['Admin','Analytics','Reports']])
@section('content')
<div data-sales-report>
    <x-admin.page-heading title="{{ __('Reports') }}" description="{{ __('Analyze your marketplace performance.') }}" />
    <div class="admin-dashboard">
        <nav class="farmer-tabs" aria-label="{{ __('Report tabs') }}">
            @foreach(['sales'=>'Sales','orders'=>'Orders','payments'=>'Payments','deliveries'=>'Deliveries','users'=>'Users'] as $key=>$label)
                <a data-sales-link href="{{ route('admin.reports.index',array_merge(request()->only(['range','start','end']),['tab'=>$key])) }}" class="{{ $tab===$key?'is-active':'' }}" @if($tab===$key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <nav class="admin-dashboard-ranges" aria-label="{{ __('Report date range') }}">
            @foreach(['7D','30D','90D','12M'] as $range)
                <a data-sales-link href="{{ route('admin.reports.index',array_merge(collect($filters)->except(['start','end','export'])->reject(fn($value,$key)=>str_ends_with($key,'_page') && !str_ends_with($key,'_per_page'))->all(),['range'=>$range])) }}" class="{{ $period['range']===$range?'is-active':'' }}" @if($period['range']===$range) aria-current="page" @endif>{{ $range }}</a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('admin.reports.index') }}" class="admin-table-toolbar" data-sales-period>
            <input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="range" value="custom">
        <x-forms.chrono-select id="report-start" name="start" label="Start Date" :value="$period['start']->format('Y-m-d')" :max-date="now()->format('Y-m-d')" max-field="report-end" hint="Choose the start date. It must not be after the end date." required />
        <x-forms.chrono-select id="report-end" name="end" label="End Date" :value="$period['end']->format('Y-m-d')" :max-date="now()->format('Y-m-d')" min-field="report-start" hint="Choose the end date. It must not be before the start date or in the future." required />
            <x-button type="submit">{{ __('Apply') }}</x-button>
        </form>
        <p class="field-error" data-sales-error role="alert" hidden></p>
        <div class="admin-dashboard-kpis">
            @foreach($kpis as $kpi)<x-admin.dashboard-kpi :label="$kpi['label']" :icon="$kpi['icon']" :value="($kpi['formatted']??false)?$kpi['value']:number_format((int)$kpi['value'])" :sparkline="$kpi['trend']" :comparison="$kpi['change']" />@endforeach
        </div>
        <x-admin.dashboard-chart :title="$chartTitle" :subtitle="$note">
            <div class="admin-dashboard-chart" data-dashboard-line data-labels='@json($labels)' data-series='@json($trend)' data-previous='@json($previousTrend)' data-unit="{{ in_array($tab,['sales','payments'])?'MMK':'records' }}" role="img" aria-label="{{ $chartTitle }}"></div>
            <div class="admin-dashboard-legend"><span><i></i> {{ __('Current period') }}</span><span><i class="is-previous"></i> {{ __('Previous period') }}</span></div>
        </x-admin.dashboard-chart>
        @foreach($tables as $key=>$table)@include('admin.reports._table')@endforeach
    </div>
</div>
@endsection
