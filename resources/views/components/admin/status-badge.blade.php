@props(['status', 'label' => null])

<span class="admin-status-badge admin-status-badge--{{ strtolower($status) }}" data-status="{{ strtolower($status) }}">
    <span class="admin-status-badge__dot" aria-hidden="true"></span>
    <span class="admin-status-badge__label">{{ __($status === 'DELIVERY_FAILED' ? 'Failed' : ($label ?? ($status === 'SUSPENDED' ? 'Deactivated' : ucfirst(strtolower(str_replace('_', ' ', $status)))))) }}</span>
</span>
