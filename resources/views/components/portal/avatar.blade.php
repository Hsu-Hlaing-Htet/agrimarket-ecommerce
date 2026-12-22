@props(['user'])
@php($photoUrl = $user->profile_photo_url)
<span class="portal-profile-menu__avatar" aria-hidden="true">
    @if($photoUrl)
        <img src="{{ $photoUrl }}" alt="">
    @else
        {{ mb_strtoupper(mb_substr($user->first_name, 0, 1)) }}
    @endif
</span>
