@foreach (['search', 'status'] as $filter)
    <input type="hidden" name="{{ $filter }}_filter" value="{{ $list[$filter] ?? '' }}">
@endforeach
