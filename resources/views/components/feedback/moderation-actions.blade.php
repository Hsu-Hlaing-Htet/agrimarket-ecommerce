@props(['feedback'])
@php
    $action = $feedback->status === 'APPROVED' ? 'hide' : 'show';
    $label = $action === 'show' ? 'Show' : 'Hide';
    $canShow = $action !== 'show' || $feedback->public_consent;
    $title = $canShow ? $label.' feedback' : 'Customer consent is required before showing feedback';
@endphp
<form method="POST" action="{{ route('admin.feedback.moderate', $feedback) }}" data-feedback-visibility-form>
    @csrf
    @method('PATCH')
    <input type="hidden" name="action" value="{{ $action }}">
    <input type="hidden" name="revision" value="{{ $feedback->revision() }}">
    <button type="submit" class="admin-table-action" title="{{ $title }}" aria-label="{{ $title }}" @disabled(! $canShow)>
        <x-admin.icon :name="$action === 'show' ? 'eye' : 'eye-off'" size="18" />
    </button>
</form>
