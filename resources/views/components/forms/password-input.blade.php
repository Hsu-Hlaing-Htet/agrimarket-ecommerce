@props(['id'])
<span class="password-control" data-password-control>
    <input id="{{ $id }}" type="password" {{ $attributes->except('type') }}>
    <button class="password-control__toggle" type="button" aria-label="{{ __('Show password') }}" aria-controls="{{ $id }}" aria-pressed="false" data-password-toggle hidden>
        <span data-password-icon-show><x-admin.icon name="eye-off" size="19" /></span>
        <span data-password-icon-hide hidden><x-admin.icon name="eye" size="19" /></span>
    </button>
</span>
