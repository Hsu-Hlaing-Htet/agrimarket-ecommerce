@props(['status'])

<span class="admin-status-badge admin-status-badge--{{ strtolower($status) }}">
    <span class="admin-status-badge__dot" aria-hidden="true"></span>
    {{ ucfirst(strtolower($status)) }}
</span>
