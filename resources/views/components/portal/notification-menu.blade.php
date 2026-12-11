@props(['id' => 'portal-notifications-panel'])

<div class="portal-notification-menu" data-notification-menu>
    <button
        class="portal-icon-button portal-notification-button"
        type="button"
        aria-label="Open notifications"
        title="Open notifications"
        aria-controls="{{ $id }}"
        aria-expanded="false"
        data-notification-toggle
    >
        <x-admin.icon name="bell" size="19" />
    </button>

    <section
        class="portal-notification-panel"
        id="{{ $id }}"
        aria-labelledby="{{ $id }}-title"
        data-notification-panel
        data-state="closed"
        hidden
    >
        <div class="portal-notification-panel__header">
            <h2 id="{{ $id }}-title">Notifications</h2>
        </div>
        <div class="portal-notification-panel__empty" role="status">
            <span class="portal-notification-panel__empty-icon">
                <x-admin.icon name="bell" size="22" />
            </span>
            <p>No notifications yet.</p>
        </div>
    </section>
</div>
