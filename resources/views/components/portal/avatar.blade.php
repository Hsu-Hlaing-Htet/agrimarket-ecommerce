@props(['user'])
<span class="portal-profile-menu__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->first_name, 0, 1)) }}</span>
