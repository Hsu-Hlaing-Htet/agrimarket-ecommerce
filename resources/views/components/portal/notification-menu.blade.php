@props(['id' => 'portal-notifications-panel'])

<div class="portal-notification-menu" data-notification-menu data-notifications-url="{{ route('notifications.index') }}" data-notifications-read-url="{{ route('notifications.read', ['notification' => '__ID__']) }}">
    <button
        class="portal-icon-button portal-notification-button"
        type="button"
        aria-label="{{ __('Open notifications') }}"
        title="{{ __('Open notifications') }}"
        aria-controls="{{ $id }}"
        aria-expanded="false"
        data-notification-toggle
    >
        <x-admin.icon name="bell" size="19" />
        <span class="portal-notification-button__count" data-notification-count hidden></span>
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
            <h2 id="{{ $id }}-title">{{ __('Notifications') }}</h2>
        </div>
        <div class="portal-notification-panel__empty" data-notification-empty role="status">
            <span class="portal-notification-panel__empty-icon">
                <x-admin.icon name="bell" size="22" />
            </span>
            <p>{{ __('No notifications yet.') }}</p>
        </div>
        <p class="portal-notification-panel__error" data-notification-error role="alert" hidden>{{ __('Notifications could not be loaded.') }}</p>
        <div class="portal-notification-panel__list" data-notification-list aria-live="polite"></div>
    </section>
</div>
