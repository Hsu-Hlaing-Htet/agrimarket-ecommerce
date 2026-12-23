@extends('layouts.admin', ['pageTitle' => 'Payment Details', 'breadcrumbs' => ['Admin', 'Operations', 'Payments', 'Payment Details']])

@section('content')
<div class="admin-user-detail-page">
    <x-back-button :href="route('admin.payments.index', $listQuery)" />
    <x-admin.page-heading title="{{ __('Payment Details') }}">
        <x-button variant="quiet" :href="route('admin.orders.show', $payment->order)">View Order #{{ $payment->order_id }}</x-button>
    </x-admin.page-heading>

    <article class="admin-card admin-user-detail-card">
        <header class="order-receipt__heading">
            <span class="order-receipt__icon"><x-admin.icon name="payment" size="23" /></span>
            <div><h2>Payment #{{ $payment->id }}</h2><x-admin.status-badge :status="$payment->status" /></div>
        </header>

        <section class="admin-user-section">
            <h2>{{ __('Payment Information') }}</h2>
            <dl class="admin-user-details">
                <div><dt>{{ __('Payment Method') }}</dt><dd>{{ $methods[$payment->method] ?? $payment->method }}</dd></div>
                <div><dt>{{ __('Amount') }}</dt><dd>{{ number_format((int) $payment->amount_mmk) }} MMK</dd></div>
                <div class="admin-user-details__wide"><dt>{{ __('Transaction Reference') }}</dt><dd class="break-all">{{ $payment->reference ?? '—' }}</dd></div>
                @foreach(['Created At' => $payment->created_at, 'Updated At' => $payment->updated_at, 'Payment Date' => $payment->paid_at] as $label => $timestamp)
                    <div><dt>{{ $label }}</dt><dd>
                        @if($timestamp)<time datetime="{{ $timestamp->toAtomString() }}">{{ $timestamp->format('d M Y, H:i') }}</time>@else — @endif
                    </dd></div>
                @endforeach
            </dl>
        </section>

        <section class="admin-user-section">
            <h2>{{ __('Related Order') }}</h2>
            <dl class="admin-user-details">
                <div><dt>{{ __('Order Number') }}</dt><dd>#{{ $payment->order_id }}</dd></div>
                <div><dt>{{ __('Order Status') }}</dt><dd><x-admin.status-badge :status="$payment->order->status" :label="$payment->order->status === 'READY_FOR_PICKUP' ? 'Ready' : null" /></dd></div>
                <div><dt>{{ __('Customer') }}</dt><dd>{{ $payment->order->customer_name }}</dd></div>
                <div><dt>{{ __('Farmer') }}</dt><dd>{{ $payment->order->farmer_name }}</dd></div>
                <div><dt>{{ __('Order Total') }}</dt><dd>{{ number_format((int) $payment->order->total_mmk) }} MMK</dd></div>
                <div><dt>{{ __('Order Date') }}</dt><dd>
                    @if($payment->order->created_at)<time datetime="{{ $payment->order->created_at->toAtomString() }}">{{ $payment->order->created_at->format('d M Y, H:i') }}</time>@else — @endif
                </dd></div>
            </dl>
        </section>

        @if($payment->status === 'REFUNDED' || $payment->refunded_at)
            <section class="admin-user-section">
                <h2>{{ __('Refund Information') }}</h2>
                @if($payment->method === 'MOCK_ONLINE')<p>{{ __('This refund is simulated; no real payment provider was charged or refunded.') }}</p>@endif
                <dl class="admin-user-details">
                    @if($payment->status === 'REFUNDED')
                        <div><dt>{{ __('Full Refund') }}</dt><dd>{{ number_format((int) $payment->amount_mmk) }} MMK</dd></div>
                    @endif
                    <div><dt>{{ __('Refunded At') }}</dt><dd>
                        @if($payment->refunded_at)<time datetime="{{ $payment->refunded_at->toAtomString() }}">{{ $payment->refunded_at->format('d M Y, H:i') }}</time>@else — @endif
                    </dd></div>
                    <div class="admin-user-details__wide"><dt>{{ __('Refund Reason') }}</dt><dd>{{ $payment->order->status === 'REJECTED' ? __('Farmer rejected the order before acceptance.') : __($payment->order->cancellation_reason ?: '—') }}</dd></div>
                </dl>
            </section>
        @endif
    </article>
</div>
@endsection
