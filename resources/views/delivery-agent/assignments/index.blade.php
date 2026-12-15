@extends('layouts.app', ['title' => ($tab ?? 'assignments') === 'history' ? 'Delivery History · AgriMarket' : 'Orders · AgriMarket', 'portalTheme' => true, 'portalTitle' => 'Delivery Agent Portal', 'portalHasSidebar' => false])

@section('content')
<div class="delivery-workspace">
    @if(($tab ?? 'assignments') === 'history')
        <x-back-button :href="route('delivery-agent.assignments.index')" />
    @endif
    <x-admin.page-heading :title="($tab ?? 'assignments') === 'history' ? 'History' : 'Orders'" :description="($tab ?? 'assignments') === 'history' ? 'Review completed and closed delivery orders.' : 'Manage your assigned deliveries.'" />
    @if(($tab ?? 'assignments') === 'history')
    <section class="admin-card" aria-label="{{ $tab === 'history' ? 'Delivery history' : 'Orders' }}">
        <x-admin.data-table :from="$assignments->firstItem()" :to="$assignments->lastItem()" :total="$assignments->total()" :per-page="$assignments->perPage()" :selectable="false" :page-size-enabled="true">
            <x-slot:toolbar>
                <form class="admin-table-toolbar" method="GET" action="{{ $listRoute }}" aria-label="Search and filter delivery tasks" data-table-filter-form>
                    <input type="hidden" name="sort" value="{{ $sort }}" data-default-value="date" data-table-sort-field>
                    <input type="hidden" name="direction" value="{{ $direction }}" data-default-value="{{ $tab === 'assignments' ? 'asc' : 'desc' }}" data-table-direction-field>
                    <div class="admin-table-toolbar__search"><label class="sr-only" for="agent-task-search">Search delivery tasks</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="agent-task-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search order, farmer or customer" data-table-search></div></div>
                    <div class="admin-table-toolbar__actions">
                        <x-admin.dropdown-select id="agent-task-status" name="status" label="Filter by task status" :value="$filters['status'] ?? ''" :options="array_merge([['value'=>'','label'=>'All statuses']], array_map(fn ($status) => ['value'=>$status,'label'=>($status === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_',' ',$status))))], $tab === 'history' ? ['COMPLETED','FAILED','REJECTED','EXPIRED'] : ['PENDING']))" />
                        <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="Apply filters" aria-label="Apply filters"><x-admin.icon name="filter" size="18" /></x-button>
                        <x-button variant="quiet" class="admin-toolbar-icon" title="Reset filters" aria-label="Reset filters" :href="$listRoute" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                    </div>
                </form>
            </x-slot:toolbar>
            <x-slot:pagination>@if($assignments->total()){{ $assignments->links() }}@endif</x-slot:pagination>
            @if($assignments->isEmpty())
                <div class="admin-table-empty"><x-empty-state :title="$hasFilters ? 'No matching delivery tasks' : ($tab === 'history' ? 'No delivery history yet' : 'No new orders')" :message="$hasFilters ? 'Try changing the search or status filter.' : ($tab === 'history' ? 'Completed and closed tasks will appear here.' : 'New five-minute offers from Admin will appear here while you are online.')" /></div>
            @else
                <table class="ui-table admin-data-table__table" data-data-table-grid data-server-sort data-row-number-start="{{ $assignments->firstItem() ?? 1 }}">
                    <thead><tr>
                        <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                        <x-admin.table-heading label="Order Number" column="order" type="number" min-width="130" :default-sort="$sort === 'order' ? $direction : null" />
                        <x-admin.table-heading label="Farmer" column="farmer" min-width="160" :default-sort="$sort === 'farmer' ? $direction : null" />
                        <x-admin.table-heading label="Customer" column="customer" min-width="160" :default-sort="$sort === 'customer' ? $direction : null" />
                        <x-admin.table-heading label="Status" column="status" min-width="150" :default-sort="$sort === 'status' ? $direction : null" />
                        <x-admin.table-heading :label="$tab === 'history' ? 'Updated At' : 'Offer / Update Time'" column="date" type="number" min-width="170" :default-sort="$sort === 'date' ? $direction : null" />
                    </tr></thead>
                    <tbody>@foreach($assignments as $assignment)
                        @php
                            $order = $assignment->order;
                            $taskStatus = $tab === 'history' ? $assignment->status : ($assignment->status === 'PENDING' ? 'PENDING' : $order->status);
                            $rowUrl = route('delivery-agent.assignments.show', array_merge(['assignment' => $assignment], request()->only(['search', 'status', 'sort', 'direction', 'per_page', 'page'])));
                            $rowTime = $tab === 'history' || $assignment->status === 'ACCEPTED' ? $assignment->updated_at : $assignment->expires_at;
                        @endphp
                        <tr class="delivery-table-row" tabindex="0" role="link" data-admin-order-href="{{ $rowUrl }}">
                            <td class="admin-data-table__row-number" data-table-row-number>{{ $assignments->firstItem()+$loop->index }}</td>
                            <th scope="row" data-sort-value="{{ $order->id }}">#{{ $order->id }}</th>
                            <td data-sort-value="{{ $order->farmer_name }}">{{ $order->farmer_name }}</td>
                            <td data-sort-value="{{ $order->customer_name }}">{{ $order->customer_name }}</td>
                            <td data-sort-value="{{ $taskStatus }}"><x-admin.status-badge :status="$taskStatus" :label="($taskStatus === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_',' ',$taskStatus))))" /></td>
                            <td data-sort-value="{{ $rowTime->getTimestamp() }}"><time datetime="{{ $rowTime->toAtomString() }}">{{ $rowTime->format('d M Y, H:i') }}{{ $tab === 'assignments' && $assignment->status === 'PENDING' ? ' · expires' : '' }}</time></td>
                        </tr>
                    @endforeach</tbody>
                </table>
            @endif
        </x-admin.data-table>
    </section>
    @else
        @php
            $assignment = $currentAssignment ?? $pendingAssignment;
            $online = (bool) auth()->user()->is_online;
            $workspaceKey = $assignment ? $assignment->id.':'.$assignment->status.':'.$assignment->order->status : ($online ? 'waiting' : 'offline');
        @endphp
        <div data-agent-workspace data-workspace-key="{{ $workspaceKey }}">
            @if($assignment)
                @php
                    $order = $assignment->order;
                    $history = false;
                    $stages = ['accept' => 'Accept', 'pickup' => 'Pickup', 'deliver' => 'Deliver', 'complete' => 'Complete'];
                    $activeStage = match ($order->status) { 'READY_FOR_PICKUP' => 0, 'ASSIGNED' => 1, 'PICKED_UP' => 2, 'IN_TRANSIT' => 3, default => 0 };
                    $stageTimes = [0 => $assignment->accepted_at, 1 => null, 2 => null, 3 => null];
                    $addressVisible = $assignment->accepted_at !== null;
                    $displayStatus = $assignment->status === 'PENDING' ? 'PENDING' : $order->status;
                    $stopped = false;
                    $trackingStage = $order->status === 'IN_TRANSIT' ? 'Delivery location' : 'Pickup location';
                @endphp
                <div class="delivery-task-title"><h2 class="admin-section-heading">Order #{{ $order->id }}</h2><x-admin.status-badge :status="$displayStatus" :label="($displayStatus === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_',' ',$displayStatus))))" /></div>
                @if($assignment->status === 'PENDING')
                    <div class="delivery-offer-timer" data-offer-expires="{{ $assignment->expires_at->toIso8601String() }}"><span>Offer expires in <strong data-offer-countdown>05:00</strong></span><progress max="300" value="300" aria-label="Time remaining to accept assignment"></progress></div>
                @endif
                @if($errors->any())<div class="delivery-errors" role="alert"><strong>Action could not be completed.</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
                @include('delivery-agent.assignments._task')
            @elseif($online)
                <div class="delivery-workspace-state" role="status"><x-admin.icon name="order" size="34" /><h2 class="admin-section-heading">Waiting for orders</h2><p>You're online. New assignments will appear here when Admin sends an offer.</p><span class="delivery-workspace-state__online"><span></span>Online</span></div>
            @else
                <div class="delivery-workspace-state is-offline" role="status"><x-admin.icon name="order" size="34" /><h2 class="admin-section-heading">You're offline</h2><p>Go Online from your profile menu to receive delivery assignments.</p></div>
            @endif
        </div>
    @endif
</div>
@endsection
