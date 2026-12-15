@extends('layouts.admin', ['pageTitle' => isset($deliveryAssignment) ? 'Delivery Details' : 'Order Details', 'breadcrumbs' => isset($deliveryAssignment) ? ['Admin', 'Operations', 'Deliveries', 'Delivery Details'] : ['Admin', 'Operations', 'Orders', 'Order Details']])
@section('content')
@php
    $sequence = ['PENDING'=>'Order Placed','CONFIRMED'=>'Accepted','PACKING'=>'Preparing','READY_FOR_PICKUP'=>'Ready','ASSIGNED'=>'Agent Assigned','PICKED_UP'=>'Picked Up','IN_TRANSIT'=>'In Transit','DELIVERED'=>'Delivered'];
    $terminal = in_array($order->status,['REJECTED','CANCELLED','DELIVERY_FAILED'],true);
    $activeIndex = array_search($order->status,array_keys($sequence),true);
    $statusMessage = match($order->status) {'PENDING'=>'Waiting for farmer acceptance.','CONFIRMED'=>'Farmer accepted the order.','PACKING'=>'Farmer is preparing the order.','READY_FOR_PICKUP'=>'Order is ready for a delivery offer.','ASSIGNED'=>'A delivery agent accepted this assignment.','PICKED_UP'=>'The delivery agent picked up the order.','IN_TRANSIT'=>'The order is on its way to the customer.','DELIVERED'=>'Order delivered successfully.','REJECTED'=>'Farmer rejected the order.','CANCELLED'=>'This order has been cancelled.','DELIVERY_FAILED'=>'Delivery failed and requires resolution.',default=>'Order status is being updated.'};
    $currentAssignment = $order->currentDeliveryAssignment;
    $isDelivery = isset($deliveryAssignment);
    $detailStatus = $isDelivery ? match(true) { $deliveryAssignment->status === 'PENDING' && $deliveryAssignment->expires_at->isPast() => 'EXPIRED', $deliveryAssignment->status === 'COMPLETED' => 'DELIVERED', $deliveryAssignment->status === 'ACCEPTED' && ! $deliveryAssignment->ended_at && in_array($order->status, ['PICKED_UP','IN_TRANSIT'], true) => $order->status, default => $deliveryAssignment->status } : $order->status;
@endphp
<div class="order-detail-page page-shell">
    <header class="admin-page-heading order-detail__heading"><div class="order-detail__title-wrap"><x-back-button :href="route($isDelivery ? 'admin.deliveries.index' : 'admin.orders.index', request()->only(['search','status','sort','direction','per_page','page']))" /><h1>{{ $isDelivery ? 'Delivery Details' : 'Order Details' }}</h1></div><x-admin.status-badge :status="$detailStatus" :label="($detailStatus === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_', ' ', $detailStatus))))" /></header>
    <div class="order-detail__layout">
        <article class="order-receipt">
            <header class="order-receipt__heading"><span class="order-receipt__icon"><x-admin.icon name="cart" size="23" /></span><div><h2>Order #{{ $order->id }}</h2><time datetime="{{ $order->created_at->toAtomString() }}">Placed on {{ $order->created_at->format('d M Y, H:i') }}</time></div></header>
            <section class="order-receipt__section"><h2><x-admin.icon name="users" size="21" />Customer</h2><div class="order-receipt__farmer-info"><x-portal.avatar :user="$order->customer" /><div><strong>{{ $order->customer_name }}</strong><span>{{ $order->customer_phone }}</span><span>{{ $order->delivery_address }}, {{ $order->delivery_township }}</span></div></div></section>
            <section class="order-receipt__section"><h2><x-admin.icon name="farmer" size="21" />Farmer</h2><div class="order-receipt__farmer-info"><x-portal.avatar :user="$order->farmer" /><div><strong>{{ $order->farmer_name }}</strong><span>{{ $order->farmer_phone }}</span><span>{{ $order->pickup_address }}, {{ $order->pickup_township }}</span></div></div></section>
            <section class="order-receipt__section"><h2><x-admin.icon name="product" size="21" />Ordered Products</h2><div class="order-detail__items">@foreach($order->items as $item)@php($image=$item->product?->images->firstWhere('is_main',true) ?? $item->product?->images->first())<article class="order-detail__item">@if($image)<img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="{{ $item->product_name }}" loading="lazy">@else<div class="cart-line__placeholder"><x-admin.icon name="product" size="22" /></div>@endif<div><h3>{{ $item->product_name }}</h3><p>{{ number_format((int)$item->unit_price_mmk_per_kg) }} MMK/kg · {{ rtrim(rtrim((string)$item->quantity_kg,'0'),'.') }} kg</p></div><strong>{{ number_format((int)$item->subtotal_mmk) }} MMK</strong></article>@endforeach</div><div class="order-detail__totals"><div><span>Subtotal</span><strong>{{ number_format((int)$order->subtotal_mmk) }} MMK</strong></div><div><span>Delivery fee</span><strong>{{ number_format((int)$order->delivery_fee_mmk) }} MMK</strong></div><div class="order-detail__grand-total"><span>Total Amount</span><strong>{{ number_format((int)$order->total_mmk) }} MMK</strong></div></div></section>
            <div class="order-receipt__bottom"><section><h2><x-admin.icon name="payment" size="20" />Payment Information</h2><dl><div><dt>Method</dt><dd>{{ $order->payment_method === 'COD' ? 'Cash on Delivery' : 'Mock Online Payment' }}</dd></div><div><dt>Status</dt><dd><x-admin.status-badge :status="$order->payment?->status ?? 'PENDING'" /></dd></div>@if($order->payment?->paid_at)<div><dt>Paid at</dt><dd>{{ $order->payment->paid_at->format('d M Y, H:i') }}</dd></div>@endif</dl></section><section><h2><x-admin.icon name="home" size="20" />Delivery Information</h2><dl><div><dt>Address</dt><dd>{{ $order->delivery_address }}, {{ $order->delivery_township }}</dd></div><div><dt>Contact</dt><dd>{{ $order->customer_name }}<br>{{ $order->customer_phone }}</dd></div></dl></section></div>
            @if($isDelivery)
                <section class="admin-order-assignment" aria-labelledby="delivery-agent-heading">
                    <h2 id="delivery-agent-heading"><x-admin.icon name="delivery" size="20" />Delivery Agent</h2>
                    <div class="admin-delivery-agent">@if($deliveryAssignment->agent)<x-portal.avatar :user="$deliveryAssignment->agent" />@endif<strong>{{ $deliveryAssignment->agent?->full_name ?? '—' }}</strong><span>{{ $deliveryAssignment->agent?->phone ?? '—' }}</span></div>
                    <dl class="admin-delivery-facts">
                        <div><dt>Assignment</dt><dd>#{{ $deliveryAssignment->id }}</dd></div>
                        <div><dt>Offered at</dt><dd>{{ $deliveryAssignment->offered_at->format('d M Y, H:i') }}</dd></div>
                        <div><dt>Response deadline</dt><dd>{{ $deliveryAssignment->expires_at->format('d M Y, H:i') }}</dd></div>
                        @if($deliveryAssignment->status === 'PENDING' && $deliveryAssignment->expires_at->isFuture())<div><dt>Time remaining</dt><dd data-offer-expires="{{ $deliveryAssignment->expires_at->toIso8601String() }}"><span data-offer-countdown>—</span></dd></div>@endif
                        @if($deliveryAssignment->accepted_at)<div><dt>Accepted at</dt><dd>{{ $deliveryAssignment->accepted_at->format('d M Y, H:i') }}</dd></div>@endif
                        @if($deliveryAssignment->ended_at)<div><dt>Ended at</dt><dd>{{ $deliveryAssignment->ended_at->format('d M Y, H:i') }}</dd></div>@endif
                        @if($deliveryAssignment->reason)<div><dt>Reason</dt><dd>{{ $deliveryAssignment->reason }}</dd></div>@endif
                    </dl>
                    <p>Live GPS location is unavailable until tracking is configured. No location is inferred from the address.</p>
                </section>
            @endif
            @if($order->status === 'READY_FOR_PICKUP')
                <section class="admin-order-assignment"><h2>Delivery Assignment</h2>
                    @if($currentAssignment && ! ($currentAssignment->status === 'PENDING' && $currentAssignment->expires_at->isPast()))<p>Offer sent to {{ $currentAssignment->agent?->full_name ?? 'delivery agent' }}. Expires {{ $currentAssignment->expires_at->format('d M Y, H:i') }}.</p>
                    @else
                        <form method="POST" action="{{ route('admin.orders.assign',$order) }}" data-assignment-form>
                            @csrf
                            <div class="admin-order-assignment__controls">
                                <x-admin.dropdown-select id="delivery-agent" name="agent_id" label="Delivery agent" :value="$selectedAgent?->id ?? ''" :options="$agentOptions" placeholder="Search delivery agents" :async-url="route('admin.orders.eligible-agents',$order)" :searchable="true" :option-avatar="true" :required="true" :invalid="$errors->has('agent_id')" />
                                <button class="button button--primary" type="submit">Assign</button>
                            </div>
                            @error('agent_id')<p class="field-error">{{ $message }}</p>@enderror
                        </form>
                    @endif
                </section>
            @elseif($currentAssignment && $currentAssignment->status === 'ACCEPTED')<section class="admin-order-assignment"><h2>Assigned Agent</h2><p>{{ $currentAssignment->agent?->full_name }} · {{ $currentAssignment->agent?->phone }}</p></section>@endif
            @if($order->deliveryAssignments->isNotEmpty())<section class="admin-order-assignment"><h2>Assignment History</h2><ul>@foreach($order->deliveryAssignments as $assignment)<li>{{ $assignment->agent?->full_name ?? 'Delivery Agent' }} · <x-admin.status-badge :status="$assignment->status" /> · Offered by {{ $assignment->offeredByAdmin?->full_name ?? 'Admin' }} at {{ $assignment->offered_at->format('d M Y, H:i') }}@if($assignment->accepted_at) · Accepted {{ $assignment->accepted_at->format('d M Y, H:i') }}@endif @if($assignment->reason)<span>Reason: {{ $assignment->reason }}</span>@endif</li>@endforeach</ul></section>@endif
        </article>
        <aside class="order-progress" aria-label="Order progress"><h2><x-admin.icon name="category" size="22" />Order Progress</h2>
            @if($terminal)<div class="order-progress__terminal"><span class="order-progress__terminal-mark">!</span><div><strong>{{ ucwords(strtolower(str_replace('_',' ',$order->status))) }}</strong><p>{{ $statusMessage }}</p></div></div>@else
            <ol class="order-progress__steps is-animated">@foreach($sequence as $status=>$label)@php($index=array_search($status,array_keys($sequence),true))@php($complete=$activeIndex!==false && $index<$activeIndex)@php($isCurrent=$status===$order->status)@php($eventTime=$status==='PENDING' ? $order->created_at : ($status==='CONFIRMED' ? $order->stock_deducted_at : ($status==='ASSIGNED' ? $currentAssignment?->accepted_at : null)))<li class="order-progress__step {{ $complete?'is-complete':'' }} {{ $isCurrent?'is-current':'' }}" style="--step-index:{{ $index }}"><span class="order-progress__dot">@if($complete)<x-admin.icon name="check" size="14" />@else<x-admin.icon name="clock" size="14" />@endif</span><div><strong>{{ $label }}</strong>@if($eventTime)<time>{{ $eventTime->format('d M Y, H:i') }}</time>@elseif($isCurrent)<span>Current status</span>@else<span>Upcoming stage</span>@endif</div></li>@endforeach</ol>@endif
            <p class="order-progress__message"><x-admin.icon name="help" size="18" /><span>{{ $statusMessage }}</span></p>
        </aside>
    </div>
</div>
@endsection
