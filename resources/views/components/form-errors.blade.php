@props(['show' => true, 'icon' => false])

@if ($show && $errors->any())
    <div class="form-errors" role="alert" aria-live="assertive" data-form-errors>
        <ul>
            @foreach ($errors->messages() as $field => $messages)
                @foreach ($messages as $message)
                    <li data-error-field="{{ $field }}">{{ $message }}</li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
