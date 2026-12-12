@foreach (['search', 'role', 'status'] as $filter)
    <input type="hidden" name="{{ $filter }}_filter" value="{{ $list[$filter] ?? '' }}">
@endforeach
@if ($list['role_view'] ?? false)
    <input type="hidden" name="role_view_filter" value="1">
@endif
