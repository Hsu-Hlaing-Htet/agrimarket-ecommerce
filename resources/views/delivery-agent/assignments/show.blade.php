@extends('layouts.app', ['title' => 'Delivery Task · AgriMarket', 'portalTheme' => true, 'portalTitle' => 'Delivery Agent Portal', 'portalHasSidebar' => false])

@section('content')
@php
    $order = $assignment->order;
    $history = in_array($assignment->status, ['COMPLETED','FAILED','REJECTED','EXPIRED'], true);
    $tab = $history ? 'history' : 'assignments';
    $stages = ['accept' => 'Accept', 'pickup' => 'Pickup', 'deliver' => 'Deliver', 'complete' => 'Complete'];
    $activeStage = match ($order->status) { 'READY_FOR_PICKUP' => 0, 'ASSIGNED' => 1, 'PICKED_UP' => 2, 'IN_TRANSIT' => 3, 'DELIVERED' => 4, default => 0 };
    $stageTimes = [0 => $assignment->accepted_at, 1 => null, 2 => null, 3 => $assignment->status === 'COMPLETED' ? $assignment->ended_at : null];
    $addressVisible = $assignment->accepted_at !== null;
    $displayStatus = $history && in_array($assignment->status, ['REJECTED','EXPIRED','FAILED'], true) ? $assignment->status : ($assignment->status === 'PENDING' ? 'PENDING' : $order->status);
    $stopped = in_array($assignment->status, ['REJECTED','EXPIRED','FAILED'], true);
    $trackingStage = $order->status === 'IN_TRANSIT' ? 'Delivery location' : 'Pickup location';
@endphp
<div class="delivery-workspace delivery-task-page">
    <header class="admin-page-heading delivery-task-heading">
        <div><x-back-button :href="route($tab === 'history' ? 'delivery-agent.history' : 'delivery-agent.assignments.index', request()->only(['search','status','sort','direction','per_page','page']))" /><div class="delivery-task-title"><h1>Order #{{ $order->id }}</h1><x-admin.status-badge :status="$displayStatus" :label="($displayStatus === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_',' ',$displayStatus))))" /></div></div>
        <span class="agent-presence-badge {{ $busy ? 'is-busy' : (auth()->user()->is_online ? 'is-online' : 'is-offline') }}">{{ $busy ? 'Busy' : (auth()->user()->is_online ? 'Online' : 'Offline') }}</span>
    </header>
    @if($errors->any())<div class="delivery-errors" role="alert"><strong>Action could not be completed.</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif

    @include('delivery-agent.assignments._task')
</div>
@endsection
