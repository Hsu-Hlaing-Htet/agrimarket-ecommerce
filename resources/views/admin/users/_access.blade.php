@if ($user->role !== 'FARMER')
    @php
        $agent = $user->role === 'DELIVERY_AGENT';
        $restrict = $user->isActive();
        $label = $agent ? ($restrict ? 'Deactivate' : 'Activate') : ($restrict ? 'Ban' : 'Unban');
        $modalId = 'account-access-'.$user->id;
    @endphp
    @if ($dialog)
        <x-modal :id="$modalId" :title="$label.' Account'" :description="$label.' '.$user->full_name.'?'">
            <p>{{ $restrict ? 'This ends existing sessions and blocks sign-in.' : 'This restores account access.' }}</p>
            <form method="POST" action="{{ route($user->role === \App\Models\User::ROLE_CUSTOMER ? 'admin.customers.status' : 'admin.delivery-agents.status', $user) }}" class="admin-user-modal-actions" data-modal-form>
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $restrict ? ($agent ? 'SUSPENDED' : 'BANNED') : 'ACTIVE' }}">
                @include('admin.users._status-list-filters')
                <x-button type="submit" data-modal-submit>{{ $label }}</x-button>
                <x-button type="button" variant="quiet" data-dialog-close>{{ __('Cancel') }}</x-button>
            </form>
        </x-modal>
    @elseif ($labeled ?? false)
        <x-button type="button" variant="quiet" :data-dialog-open="$modalId">
            <x-admin.icon :name="$restrict ? 'user-minus' : 'user-check'" size="18" /> {{ $label }} Account
        </x-button>
    @else
        <button type="button" class="admin-table-action {{ $restrict ? 'admin-user-row-actions__deactivate' : '' }}" data-dialog-open="{{ $modalId }}" title="{{ $label }} account" aria-label="{{ $label }} {{ $user->full_name }}">
            <x-admin.icon :name="$restrict ? 'user-minus' : 'user-check'" size="18" />
        </button>
    @endif
@endif
