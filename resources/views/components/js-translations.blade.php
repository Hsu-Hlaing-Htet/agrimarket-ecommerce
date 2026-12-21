@php
    $messages = app()->getLocale() === 'my'
        ? (json_decode(file_get_contents(lang_path('my.json')), true) ?: [])
        : [];
@endphp
<script type="application/json" id="agrimarket-js-translations">@json($messages)</script>
