@props(['name', 'size' => 20])

<svg xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('globe')
            <circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c-3 2.5-4.5 5.5-4.5 9s1.5 6.5 4.5 9M12 3c3 2.5 4.5 5.5 4.5 9s-1.5 6.5-4.5 9"/>
            @break
        @case('arrow-right')
            <path d="M4 12h16m-6-6 6 6-6 6"/>
            @break
        @case('sprout')
            <path d="M12 21v-9M12 16c-6 0-9-3-9-9 6 0 9 3 9 9ZM12 12c0-6 3-9 9-9 0 6-3 9-9 9Z"/>
            @break
        @case('shield-check')
            <path d="m12 3 8 3v6c0 5-4 8-8 10-4-2-8-5-8-10V6l8-3Z"/><path d="m8 12 3 3 5-6"/>
            @break
        @case('handshake')
            <path d="m3 8 4-4 5 2 5-2 4 4-3 7-5 5a2 2 0 0 1-3 0l-5-5-2-7Z"/><path d="m12 6-4 4a2 2 0 0 0 3 3l2-2 5 5M3 8l-2 4 4 3M21 8l2 4-5 3M10 16l3 3M13 14l3 3"/>
            @break
        @case('brand-facebook')
            <path fill="currentColor" stroke="none" d="M14 22v-9h3l.5-4H14V6.5c0-1.2.4-2 2-2h1.7V1.2C16.9 1.1 16.1 1 15.3 1 12 1 10 3 10 6.5V9H7v4h3v9h4Z"/>
            @break
        @case('brand-instagram')
            <rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
            @break
        @case('brand-x')
            <path fill="currentColor" stroke="none" d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.64 7.584H.47l8.6-9.835L0 1.154h7.594l5.243 6.932 6.064-6.933Zm-1.29 19.394h2.039L6.487 3.332H4.3L17.61 20.547Z"/>
            @break
        @case('brand-linkedin')
            <g fill="currentColor" stroke="none"><circle cx="4.5" cy="4.5" r="2"/><path d="M3 8h3v13H3zM9 8h3v1.8c.7-1.2 1.8-2 3.6-2 3.4 0 5.4 2.1 5.4 6V21h-3.5v-6.7c0-2-.7-3.2-2.3-3.2-1.8 0-2.7 1.2-2.7 3.2V21H9V8Z"/></g>
            @break
        @case('shopping-bag')
            <path d="M5 7h14l1 14H4L5 7Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>
            @break
        @case('circle-check')
            <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
            @break
        @case('package-check')
            <path d="m12 3 9 5-9 5-9-5 9-5ZM3 8v8l7 4M12 13v4M21 8v4"/><path d="m14 19 3 3 5-6"/>
            @break
        @case('hand')
            <path d="M8 13V6a2 2 0 0 1 4 0v6-8a2 2 0 0 1 4 0v8-5a2 2 0 0 1 4 0v8c0 4-3 7-7 7h-1c-2 0-4-1-5-3l-4-5a2 2 0 0 1 3-3l2 2Z"/>
            @break
        @case('star')
            <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>
            @break
        @case('mail')
            <rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 6 9 7 9-7"/>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break
        @case('chat')
            <path d="M20 11.5a8 8 0 0 1-8 8 9 9 0 0 1-3.6-.8L4 20l1.3-4.4A8 8 0 1 1 20 11.5Z"/><path d="M8.5 11.5h7"/>
            @break
        @case('send')
            <path d="m3 20 18-8L3 4l2 7 8 1-8 1-2 7Z"/>
            @break
        @case('minus')
            <path d="M5 12h14"/>
            @break
        @case('close')
            <path d="M5 5l14 14M19 5 5 19"/>
            @break
        @case('chart')
            <path d="M3 3v18h18M7 14l5-6 4 3 5-7"/>
            @break
        @case('dashboard')
            <rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>
            @break
        @case('eye')
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
            @break
        @case('eye-off')
            <path d="M3 3 21 21M10.6 5.1A11.6 11.6 0 0 1 12 5c6.4 0 10 7 10 7a14.6 14.6 0 0 1-3 3.7M6.1 6.1C3.5 8.2 2 12 2 12s3.6 7 10 7a11 11 0 0 0 4-.7"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
            @break
        @case('home')
            <path d="m3 10 9-7 9 7"/><path d="M5 9v11h14V9M9 20v-6h6v6"/>
            @break
        @case('refresh')
            <path d="M20 7v5h-5"/><path d="M4.93 9A8 8 0 0 1 18.5 5.5L20 7M4 17v-5h5"/><path d="M19.07 15A8 8 0 0 1 5.5 18.5L4 17"/>
            @break
        @case('login')
            <path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
            @break
        @case('users')
            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
            @break
        @case('farmer')
            <path d="M12 22v-7"/><path d="M7 15c-2.5 0-4-2-4-4.5C3 7 5 5 8 5c0 3 1.5 5 4 5 0-4 2.5-7 7-7 0 5-2 9-7 9"/><path d="M8 15h8a4 4 0 0 1 4 4v3H4v-3a4 4 0 0 1 4-4Z"/>
            @break
        @case('kyc')
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/><path d="m8 9 1 1 2-2"/>
            @break
        @case('delivery')
            <path d="M3 6h11v12H3zM14 10h4l3 3v5h-7z"/><circle cx="7.5" cy="18.5" r="1.5"/><circle cx="17.5" cy="18.5" r="1.5"/>
            @break
        @case('category')
            <path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/>
            @break
        @case('product')
            <path d="m12 3 9 5v8l-9 5-9-5V8l9-5Z"/><path d="m3.5 8.5 8.5 5 8.5-5M12 13.5V21M8 5.5l9 5"/>
            @break
        @case('order')
            <path d="M6 3h12a2 2 0 0 1 2 2v16H4V5a2 2 0 0 1 2-2Z"/><path d="M8 8h8M8 12h8M8 16h5"/>
            @break
        @case('payment')
            <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>
            @break
        @case('assignment')
            <path d="M9 5H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m8 13 2 2 5-5"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
            @break
        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>
            @break
        @case('chevron-left')
            <path d="m14 18-6-6 6-6"/>
            @break
        @case('arrow-left')
            <path d="M19 12H5m7 7-7-7 7-7"/>
            @break
        @case('chevron-right')
            <path d="m10 18 6-6-6-6"/>
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
            @break
        @case('moon')
            <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/>
            @break
        @case('chevron-down')
            <path d="m6 9 6 6 6-6"/>
            @break
        @case('search')
            <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
            @break
        @case('filter')
            <path d="M4 5h16M7 12h10m-7 7h4"/><circle cx="8" cy="5" r="1.5" fill="currentColor"/><circle cx="15" cy="12" r="1.5" fill="currentColor"/><circle cx="12" cy="19" r="1.5" fill="currentColor"/>
            @break
        @case('download')
            <path d="M12 3v12m-5-5 5 5 5-5"/><path d="M5 17v4h14v-4"/>
            @break
        @case('sort')
            <path d="m7 14 5 5 5-5"/><path d="m7 10 5-5 5 5"/>
            @break
        @case('check')
            <path d="m5 12 4 4L19 6"/>
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>
            @break
        @case('heart')
            <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>
            @break
        @case('cart')
            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M2 3h2l2.4 12.5a2 2 0 0 0 2 1.5h10.2a2 2 0 0 0 2-1.6L22 7H5"/>
            @break
        @case('trash')
            <path d="M3 6h18M8 6V4h8v2M5 6l1 15h12l1-15M10 10v7M14 10v7"/>
            @break
        @case('help')
            <circle cx="12" cy="12" r="9"/><path d="M9.7 9a2.5 2.5 0 0 1 4.6 1.3c0 1.7-2.3 2.2-2.3 3.7M12 17h.01"/>
            @break
        @case('logout')
            <path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
            @break
        @case('user-check')
        @case('user-minus')
            <circle cx="9" cy="7" r="3.5"/><path d="M2 21v-2a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v2"/>
            @if ($name === 'user-check')
                <path d="m16 9 2 2 4-5"/>
            @else
                <path d="M16 9h6"/>
            @endif
            @break
        @case('edit')
            <path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>
            @break
        @case('folder')
            <path d="M3 6a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>
            @break
    @endswitch
</svg>
