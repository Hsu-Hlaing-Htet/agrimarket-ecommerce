@props(['show' => true, 'icon' => false])

@if ($show && $errors->any())
    <div class="form-errors{{ $icon ? ' form-errors--icon' : '' }}" role="alert" aria-live="assertive">
        @if ($icon)
            <span class="form-errors__icon" aria-hidden="true"><x-toast-icon variant="error" /></span>
        @endif
        <div>
            <p class="form-errors__title">{{ __('Please review the following:') }}</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
