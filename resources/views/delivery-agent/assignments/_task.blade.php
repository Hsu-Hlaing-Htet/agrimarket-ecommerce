    @if($assignment->status !== 'PENDING')
    <section class="admin-card delivery-stepper" aria-label="Delivery progress">
        @foreach($stages as $key=>$label)
            @php
                $index = array_search($key, array_keys($stages), true);
            @endphp
            <div class="delivery-stepper__item {{ !$stopped && ($index < $activeStage || ($history && $assignment->status === 'COMPLETED')) ? 'is-complete' : '' }} {{ $index === $activeStage && ! $history && ! $stopped ? 'is-current' : '' }}">
                <span class="delivery-stepper__marker">@if(!$stopped && ($index < $activeStage || ($history && $assignment->status === 'COMPLETED')))<x-admin.icon name="check" size="14" />@else{{ $index + 1 }}@endif</span>
                <span>{{ $label }}</span>
                @if($stageTimes[$index] ?? null)<time datetime="{{ $stageTimes[$index]->toAtomString() }}">{{ $stageTimes[$index]->format('d M, H:i') }}</time>@endif
            </div>
        @endforeach
    </section>
    @endif

    <div class="delivery-contact-grid">
        <section class="admin-card delivery-info-panel"><h2 class="admin-section-heading"><x-admin.icon name="home" size="20" />Farmer Information</h2>
            <div class="delivery-person"><x-portal.avatar :user="$order->farmer" /><div><strong>{{ $order->farmer_name }}</strong>@if($addressVisible)<a href="tel:{{ $order->farmer_phone }}">{{ $order->farmer_phone }}</a>@else<span>Contact details available after acceptance</span>@endif</div></div>
            @if($addressVisible)<address>{{ $order->pickup_address }}, {{ $order->pickup_township }}</address>@else<p class="delivery-private-note">Pickup address and contact details are available after accepting this assignment.</p>@endif
        </section>
        <section class="admin-card delivery-info-panel"><h2 class="admin-section-heading"><x-admin.icon name="users" size="20" />Customer Information</h2>
            <div class="delivery-person"><x-portal.avatar :user="$order->customer" /><div><strong>{{ $order->customer_name }}</strong>@if($addressVisible)<a href="tel:{{ $order->customer_phone }}">{{ $order->customer_phone }}</a>@else<span>Contact available after acceptance</span>@endif</div></div>
            @if($addressVisible)<address>{{ $order->delivery_address }}, {{ $order->delivery_township }}</address>@else<p class="delivery-private-note">Delivery details will be available after accepting this assignment.</p>@endif
        </section>
    </div>

    <section class="admin-card delivery-map-panel" aria-label="{{ $trackingStage }} map">
        <div class="delivery-map-panel__heading"><div><h2 class="admin-section-heading"><x-admin.icon name="delivery" size="20" />{{ $trackingStage }}</h2><p>{{ $addressVisible ? ($order->status === 'IN_TRANSIT' ? $order->delivery_address.', '.$order->delivery_township : $order->pickup_address.', '.$order->pickup_township) : 'Location details appear after the offer is accepted.' }}</p></div><span class="delivery-gps-state"><span></span>GPS unavailable</span></div>
        <div class="delivery-map-empty" role="status"><x-admin.icon name="map-pin" size="26" /><div><strong>Map location is not available</strong><p>Destination coordinates are not stored, and live location broadcasting is not configured. No map pin or route is shown.</p></div></div>
    </section>

    <section class="admin-card delivery-payment-panel"><div><h2 class="admin-section-heading"><x-admin.icon name="payment" size="20" />Payment Information</h2><dl><div><dt>Method</dt><dd>{{ $order->payment_method === 'COD' ? 'Cash on Delivery' : 'Mock Online Payment' }}</dd></div><div><dt>Payment status</dt><dd><x-admin.status-badge :status="$order->payment?->status ?? 'PENDING'" /></dd></div></dl></div>
        <div class="delivery-cod-amount"><span>{{ $order->payment_method === 'COD' && $order->payment?->status === 'PENDING' ? 'COD amount to collect' : 'Order total' }}</span><strong>{{ number_format((int)$order->total_mmk) }} MMK</strong></div>
    </section>

    @if($assignment->reason)<p class="delivery-reason"><strong>Assignment note:</strong> {{ $assignment->reason }}</p>@endif
    <div class="delivery-task-actions">
        @if(!$history && $assignment->status === 'PENDING')
            <button class="button button--quiet" type="button" data-dialog-open="decline-current-assignment">Reject</button>
            <form method="POST" action="{{ route('delivery-agent.assignments.respond', ['assignment'=>$assignment,'action'=>'accept']) }}">@csrf @method('PATCH')<button class="button button--primary" type="submit">Accept</button></form>
            <dialog class="ui-modal" id="decline-current-assignment"><form method="POST" action="{{ route('delivery-agent.assignments.respond', ['assignment'=>$assignment,'action'=>'reject']) }}">@csrf @method('PATCH')<div class="ui-modal__heading"><h2>Reject this assignment?</h2></div><div class="form-field"><label for="assignment-reason">Reason</label><textarea id="assignment-reason" name="reason" maxlength="1000" aria-invalid="{{ $errors->has('reason') ? 'true' : 'false' }}" required>{{ old('reason') }}</textarea>@error('reason')<p class="field-error">{{ $message }}</p>@enderror</div><div class="form-actions"><button class="button button--quiet" type="button" data-dialog-close>Cancel</button><button class="button button--primary" type="submit">Reject Assignment</button></div></form></dialog>
        @elseif(!$history && $assignment->status === 'ACCEPTED' && $order->status === 'ASSIGNED')
            <button class="button button--primary" type="button" data-dialog-open="confirm-pickup">Confirm Pickup</button>
            <dialog class="ui-modal" id="confirm-pickup"><form method="POST" action="{{ route('delivery-agent.assignments.transition', ['assignment'=>$assignment,'action'=>'pickup']) }}">@csrf @method('PATCH')<div class="ui-modal__heading"><h2>Confirm pickup?</h2></div><p>Confirm that you have collected this order from the farmer.</p><div class="form-actions"><button class="button button--quiet" type="button" data-dialog-close>Cancel</button><button class="button button--primary" type="submit">Confirm Pickup</button></div></form></dialog>
        @elseif(!$history && $assignment->status === 'ACCEPTED' && $order->status === 'PICKED_UP')
            <button class="button button--primary" type="button" data-dialog-open="start-delivery">Start Delivery</button>
            <dialog class="ui-modal" id="start-delivery"><form method="POST" action="{{ route('delivery-agent.assignments.transition', ['assignment'=>$assignment,'action'=>'start']) }}">@csrf @method('PATCH')<div class="ui-modal__heading"><h2>Start delivery?</h2></div><p>The task will move to In Transit. Live GPS tracking is currently unavailable.</p><div class="form-actions"><button class="button button--quiet" type="button" data-dialog-close>Cancel</button><button class="button button--primary" type="submit">Start Delivery</button></div></form></dialog>
        @elseif(!$history && $assignment->status === 'ACCEPTED' && $order->status === 'IN_TRANSIT')
            <button class="button button--primary" type="button" data-dialog-open="confirm-delivered">Confirm Delivered</button>
            <dialog class="ui-modal" id="confirm-delivered"><form method="POST" action="{{ route('delivery-agent.assignments.transition', ['assignment'=>$assignment,'action'=>'deliver']) }}">@csrf @method('PATCH')<div class="ui-modal__heading"><h2>Complete this delivery?</h2></div><p>@if($order->payment_method === 'COD' && $order->payment?->status === 'PENDING')Confirm the customer received the order and collect {{ number_format((int)$order->total_mmk) }} MMK.@elseConfirm that the customer received the order.@endif</p><div class="form-actions"><button class="button button--quiet" type="button" data-dialog-close>Cancel</button><button class="button button--primary" type="submit">Confirm Delivered</button></div></form></dialog>
        @endif
    </div>
