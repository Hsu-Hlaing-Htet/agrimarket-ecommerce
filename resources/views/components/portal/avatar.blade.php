@props(['user'])
@php
    $photoUrl = data_get($user, 'profile_photo_url');
    $photoPath = data_get($user, 'profile_photo_path');
    if (! $photoUrl && is_string($photoPath) && $photoPath !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($photoPath)) {
        $photoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($photoPath);
    }
    $initial = mb_strtoupper(mb_substr((string) (data_get($user, 'first_name') ?: data_get($user, 'name') ?: '?'), 0, 1));
@endphp
<span class="portal-profile-menu__avatar" aria-hidden="true">
    @if($photoUrl)
        <img src="{{ $photoUrl }}" alt="">
    @else
        {{ $initial }}
    @endif
</span>
