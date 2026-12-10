@if ($errors->any())
    <div class="form-errors" role="alert" aria-live="assertive">
        <p class="form-errors__title">Please review the following:</p>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
