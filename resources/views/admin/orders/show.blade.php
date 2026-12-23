@extends('layouts.admin', ['pageTitle' => isset($deliveryAssignment) ? 'Delivery Details' : 'Order Details', 'breadcrumbs' => isset($deliveryAssignment) ? ['Admin', 'Operations', 'Deliveries', 'Delivery Details'] : ['Admin', 'Operations', 'Orders', 'Order Details']])
@section('content')
@php
    $currentAssignment = $order->currentDeliveryAssignment;
    $isDelivery = isset($deliveryAssignment);
    $detailStatus = $isDelivery ? match(true) { $deliveryAssignment->status === 'PENDING' && $deliveryAssignment->expires_at->isPast() => 'EXPIRED', $deliveryAssignment->status === 'COMPLETED' => 'DELIVERED', $deliveryAssignment->status === 'ACCEPTED' && $order->status === 'DELIVERY_FAILED' => 'FAILED', $deliveryAssignment->status === 'ACCEPTED' && ! $deliveryAssignment->ended_at && in_array($order->status, ['PICKED_UP','IN_TRANSIT'], true) => $order->status, default => $deliveryAssignment->status } : $order->status;
    $failedAttempt = $order->status === 'DELIVERY_FAILED' ? $order->deliveryAttempts->firstWhere('resolved_at', null) : null;
    $canResolveFailure = $failedAttempt && $currentAssignment?->status === 'ACCEPTED';
    $returnRequired = $failedAttempt && in_array($failedAttempt->from_status, ['PICKED_UP', 'IN_TRANSIT'], true);
    $failureAtLimit = $canResolveFailure && $order->deliveryAttempts->count() >= \App\Services\DeliveryRecoveryService::MAX_FAILED_ATTEMPTS;
    $failurePaid = $failureAtLimit && $order->payment_method === 'MOCK_ONLINE' && $order->payment?->status === 'PAID';
    $failureUnpaidCod = $failureAtLimit && $order->payment_method === 'COD' && $order->payment?->status === 'PENDING';
    $failureAction = $failurePaid ? __('Refund') : __('Finalize Failure');
    $canCancelFailure = ($failurePaid || $failureUnpaidCod) && (!$returnRequired || $failedAttempt->return_confirmed_at);
    $canCancel = ($order->status === 'DELIVERY_FAILED' && $canCancelFailure)
        || (!$isDelivery && in_array($order->status, ['PENDING','CONFIRMED','PACKING','READY_FOR_PICKUP'], true)
            && (!$currentAssignment || ($currentAssignment->status === 'PENDING' && $currentAssignment->expires_at->isPast())));
@endphp
<div class="order-detail-page page-shell">
    <header class="admin-page-heading order-detail__heading"><div class="order-detail__title-wrap"><x-back-button :href="route($isDelivery ? 'admin.deliveries.index' : 'admin.orders.index', request()->only(['search','status','sort','direction','per_page','page']))" /><h1>{{ $isDelivery ? 'Delivery Details' : 'Order Details' }}</h1></div><div class="order-detail__heading-actions">@if($canCancel)<x-button type="button" variant="quiet" data-dialog-open="cancel-admin-order">{{ $failureAtLimit ? $failureAction : __('Cancel Order') }}</x-button>@elseif($failurePaid || $failureUnpaidCod)<x-button type="button" variant="quiet" disabled title="{{ __('Farmer return confirmation is required before finalizing this failure.') }}">{{ $failureAction }}</x-button>@endif<x-admin.status-badge :status="$detailStatus" :label="($detailStatus === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_', ' ', $detailStatus))))" /></div></header>
    @error('order')<p class="field-error" role="alert">{{ $message }}</p>@enderror
    @error('payment')<p class="field-error" role="alert">{{ $message }}</p>@enderror
    @if($canCancel)
        <x-modal id="cancel-admin-order" title="{{ $failureAtLimit ? $failureAction : __('Cancel Order') }}" description="{{ $failureAtLimit && $failureUnpaidCod ? __('No cash payment was collected. This failure will be finalized without a refund. Stock is not automatically restored.') : __('A paid online order will receive a full simulated refund. Stock deducted after farmer acceptance is not automatically restored.') }}" :open-on-load="$errors->has('reason')">
            <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="form-stack">@csrf @method('PATCH')
                <div class="form-field"><label for="admin-cancellation-reason">{{ __('Cancellation Reason') }} <span class="required-mark">*</span></label><textarea id="admin-cancellation-reason" name="reason" rows="3" maxlength="1000" required @error('reason') aria-invalid="true" @enderror>{{ old('reason') }}</textarea>@error('reason')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-actions"><x-button type="button" variant="quiet" data-dialog-close>{{ __('Keep Order') }}</x-button><x-button type="submit">{{ $failureAtLimit ? $failureAction : __('Confirm Cancellation') }}</x-button></div>
            </form>
        </x-modal>
    @endif
    <div class="order-detail__layout">
        <article class="order-receipt">
            <header class="order-receipt__heading"><span class="order-receipt__icon"><x-admin.icon name="cart" size="23" /></span><div><h2>Order #{{ $order->id }}</h2><time datetime="{{ $order->created_at->toAtomString() }}">Placed on {{ $order->created_at->format('d M Y, H:i') }}</time></div></header>
            <section class="order-receipt__section"><h2><x-admin.icon name="users" size="21" />{{ __('Customer') }}</h2><div class="order-receipt__farmer-info"><x-portal.avatar :user="$order->customer" /><div><strong>{{ $order->customer_name }}</strong><span>{{ $order->customer_phone }}</span><span>{{ $order->delivery_address }}, {{ $order->delivery_township }}</span></div></div></section>
            <section class="order-receipt__section"><h2><x-admin.icon name="farmer" size="21" />{{ __('Farmer') }}</h2><div class="order-receipt__farmer-info"><x-portal.avatar :user="$order->farmer" /><div><strong>{{ $order->farmer_name }}</strong><span>{{ $order->farmer_phone }}</span><span>{{ $order->pickup_address }}, {{ $order->pickup_township }}</span></div></div></section>
            <section class="order-receipt__section"><h2><x-admin.icon name="product" size="21" />{{ __('Ordered Products') }}</h2><div class="order-detail__items">@foreach($order->items as $item)@php
    $image = $item->product ? \App\Support\LandingProductImages::resolve($item->product)['main'] : null;
@endphp<article class="order-detail__item">@if($image)<img src="{{ $image }}" alt="{{ $item->product_name }}" loading="lazy">@else<div class="cart-line__placeholder"><x-products.image-unavailable class="product-image-unavailable--compact" /></div>@endif<div><h3>{{ $item->product_name }}</h3><p>{{ number_format((int)$item->unit_price_mmk_per_kg) }} MMK/kg · {{ rtrim(rtrim((string)$item->quantity_kg,'0'),'.') }} kg</p></div><strong>{{ number_format((int)$item->subtotal_mmk) }} MMK</strong></article>@endforeach</div><div class="order-detail__totals"><div><span>{{ __('Subtotal') }}</span><strong>{{ number_format((int)$order->subtotal_mmk) }} MMK</strong></div><div><span>{{ __('Delivery fee') }}</span><strong>{{ number_format((int)$order->delivery_fee_mmk) }} MMK</strong></div><div class="order-detail__grand-total"><span>{{ __('Total Amount') }}</span><strong>{{ number_format((int)$order->total_mmk) }} MMK</strong></div></div></section>
            <div class="order-receipt__bottom"><section><h2><x-admin.icon name="payment" size="20" />{{ __('Payment Information') }}</h2><dl><div><dt>{{ __('Method') }}</dt><dd>{{ __($order->payment_method === 'COD' ? 'Cash on Delivery (COD)' : 'Online Payment') }}</dd></div><div><dt>{{ __('Status') }}</dt><dd><x-admin.status-badge :status="$order->payment?->status ?? 'PENDING'" /></dd></div>@if($order->payment?->reference)<div><dt>{{ __('Reference') }}</dt><dd>{{ $order->payment->reference }}</dd></div>@endif @if($order->payment?->paid_at)<div><dt>{{ __('Paid at') }}</dt><dd>{{ $order->payment->paid_at->format('d M Y, H:i') }}</dd></div>@endif @if($order->payment?->status === 'REFUNDED' && $order->payment->refunded_at)<div><dt>{{ __('Simulated refund') }}</dt><dd>{{ number_format((int) $order->payment->amount_mmk) }} MMK</dd></div><div><dt>{{ __('Refunded at') }}</dt><dd>{{ $order->payment->refunded_at->format('d M Y, H:i') }}</dd></div>@endif @if($order->cancellation_reason && $order->payment?->status !== 'REFUNDED')<div><dt>{{ __('Reason') }}</dt><dd>{{ __($order->cancellation_reason) }}</dd></div>@endif @if($order->payment?->status === 'REFUNDED')<div><dt>{{ __('Refund Reason') }}</dt><dd>{{ $order->status === 'REJECTED' ? __('Farmer rejected the order before acceptance.') : __($order->cancellation_reason ?: '—') }}</dd></div>@endif</dl></section><section><h2><x-admin.icon name="home" size="20" />{{ __('Delivery Information') }}</h2><dl><div><dt>{{ __('Address') }}</dt><dd>{{ $order->delivery_address }}, {{ $order->delivery_township }}</dd></div><div><dt>{{ __('Contact') }}</dt><dd>{{ $order->customer_name }}<br>{{ $order->customer_phone }}</dd></div></dl></section></div>
            @if($isDelivery)
                <section class="admin-order-assignment" aria-labelledby="delivery-agent-heading">
                    <h2 id="delivery-agent-heading"><x-admin.icon name="delivery" size="20" />{{ __('Delivery Agent') }}</h2>
                    <div class="admin-delivery-agent">@if($deliveryAssignment->agent)<x-portal.avatar :user="$deliveryAssignment->agent" />@endif<strong>{{ $deliveryAssignment->agent?->full_name ?? '—' }}</strong><span>{{ $deliveryAssignment->agent?->phone ?? '—' }}</span></div>
                    <dl class="admin-delivery-facts">
                        <div><dt>{{ __('Assignment') }}</dt><dd>#{{ $deliveryAssignment->id }}</dd></div>
                        <div><dt>{{ __('Offered at') }}</dt><dd>{{ $deliveryAssignment->offered_at->format('d M Y, H:i') }}</dd></div>
                        <div><dt>{{ __('Response deadline') }}</dt><dd>{{ $deliveryAssignment->expires_at->format('d M Y, H:i') }}</dd></div>
                        @if($deliveryAssignment->status === 'PENDING' && $deliveryAssignment->expires_at->isFuture())<div><dt>{{ __('Time remaining') }}</dt><dd data-offer-expires="{{ $deliveryAssignment->expires_at->toIso8601String() }}"><span data-offer-countdown>—</span></dd></div>@endif
                        @if($deliveryAssignment->accepted_at)<div><dt>{{ __('Accepted at') }}</dt><dd>{{ $deliveryAssignment->accepted_at->format('d M Y, H:i') }}</dd></div>@endif
                        @if($deliveryAssignment->ended_at)<div><dt>{{ __('Ended at') }}</dt><dd>{{ $deliveryAssignment->ended_at->format('d M Y, H:i') }}</dd></div>@endif
                        @if($deliveryAssignment->reason)<div><dt>{{ __('Reason') }}</dt><dd>{{ $deliveryAssignment->reason }}</dd></div>@endif
                    </dl>

                </section>
            @endif
            @if($order->status === 'READY_FOR_PICKUP')
                <section class="admin-order-assignment"><h2>{{ __('Delivery Assignment') }}</h2>
                    @if($currentAssignment && ! ($currentAssignment->status === 'PENDING' && $currentAssignment->expires_at->isPast()))<p>Offer sent to {{ $currentAssignment->agent?->full_name ?? 'delivery agent' }}. Expires {{ $currentAssignment->expires_at->format('d M Y, H:i') }}.</p>
                    @else
                        <form method="POST" action="{{ route('admin.orders.assign',$order) }}" data-assignment-form data-async-form>
                            @csrf
                            <div class="admin-order-assignment__controls">
                                <x-admin.dropdown-select id="delivery-agent" name="agent_id" label="Delivery agent" :value="$selectedAgent?->id ?? ''" :options="$agentOptions" placeholder="{{ __('Search delivery agents') }}" :async-url="route('admin.orders.eligible-agents',$order)" :searchable="true" :option-avatar="true" :required="true" :invalid="$errors->has('agent_id')" />
                                <button class="button button--primary" type="submit">{{ __('Assign') }}</button>
                            </div>
                            @error('agent_id')<p class="field-error">{{ $message }}</p>@enderror
                        </form>
                    @endif
                </section>
            @elseif($currentAssignment && $currentAssignment->status === 'ACCEPTED')<section class="admin-order-assignment"><h2>{{ __('Assigned Agent') }}</h2><p>{{ $currentAssignment->agent?->full_name }} · {{ $currentAssignment->agent?->phone }}</p></section>@endif
            @if($order->deliveryAssignments->isNotEmpty())<section class="admin-order-assignment"><h2>{{ __('Assignment History') }}</h2><ul>@foreach($order->deliveryAssignments as $assignment)<li>{{ $assignment->agent?->full_name ?? 'Delivery Agent' }} · <x-admin.status-badge :status="$assignment->status" /> · Offered by {{ $assignment->offeredByAdmin?->full_name ?? 'Admin' }} at {{ $assignment->offered_at->format('d M Y, H:i') }}@if($assignment->accepted_at) · Accepted {{ $assignment->accepted_at->format('d M Y, H:i') }}@endif @if($assignment->reason)<span>Reason: {{ $assignment->reason }}</span>@endif</li>@endforeach</ul></section>@endif
            @if($order->deliveryAttempts->isNotEmpty())
                <section class="admin-order-assignment"><h2>{{ __('Delivery Attempts') }}</h2><ul>
                    @foreach($order->deliveryAttempts as $attempt)<li><strong>#{{ $attempt->id }}</strong> · {{ __('Assignment') }} #{{ $attempt->delivery_assignment_id }} · {{ $attempt->failed_at->format('d M Y, H:i') }} · {{ $attempt->reason }}
                        @if($attempt->return_confirmed_at)<span>{{ __('Returned goods confirmed') }} · {{ $attempt->return_confirmed_at->format('d M Y, H:i') }}</span>@endif
                        @if($attempt->resolved_at)<span>{{ __(ucfirst(strtolower($attempt->resolution))) }} · {{ $attempt->resolved_at->format('d M Y, H:i') }}</span>@endif
                    </li>@endforeach
                </ul></section>
            @endif
            @if($canResolveFailure)
                <section class="admin-order-assignment"><h2>{{ __('Delivery Recovery') }}</h2>
                    @if($returnRequired && !$failedAttempt->return_confirmed_at)<p>{{ __('Farmer return confirmation is required before reassignment or finalizing this failure.') }}</p>@endif
                    @if($failureAtLimit)<p>{{ __('Three failed delivery attempts have been recorded. Retry and reassignment are no longer available.') }}</p>@endif
                    @if(!$failureAtLimit && !$failedAttempt->return_confirmed_at)<form method="POST" action="{{ route('admin.orders.delivery-recovery', ['order' => $order, 'action' => 'retry']) }}">@csrf @method('PATCH')<x-button type="submit" variant="quiet">{{ __('Retry Same Agent') }}</x-button></form>@endif
                    @if(!$failureAtLimit && (!$returnRequired || $failedAttempt->return_confirmed_at))
                        <form method="POST" action="{{ route('admin.orders.delivery-recovery', ['order' => $order, 'action' => 'reassign']) }}" class="form-stack">@csrf @method('PATCH')
                            <div class="admin-order-assignment__controls"><x-admin.dropdown-select id="reassign-agent" name="agent_id" label="{{ __('New delivery agent') }}" :value="$selectedAgent?->id ?? ''" :options="$agentOptions" placeholder="{{ __('Search delivery agents') }}" :async-url="route('admin.orders.eligible-agents', $order)" :searchable="true" :option-avatar="true" :required="true" :invalid="$errors->has('agent_id')" /><x-button type="submit">{{ __('Reassign') }}</x-button></div>
                            @error('agent_id')<p class="field-error">{{ $message }}</p>@enderror
                        </form>
                    @endif
                </section>
            @endif
        </article>
        <x-order-progress-timeline :order="$order" />
    </div>
</div>
@endsection
