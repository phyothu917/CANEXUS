@props(['name'])

<svg
    {{ $attributes->merge(['viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.7', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>
    @switch($name)
        @case('layers')
            <path d="m12 2 9 5-9 5-9-5 9-5Z" />
            <path d="m3 12 9 5 9-5" />
            <path d="m3 17 9 5 9-5" />
        @break

        @case('layout-dashboard')
            <rect x="3" y="3" width="8" height="8" rx="1.5" />
            <rect x="13" y="3" width="8" height="5" rx="1.5" />
            <rect x="13" y="10" width="8" height="11" rx="1.5" />
            <rect x="3" y="13" width="8" height="8" rx="1.5" />
        @break

        @case('users')
            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="10" cy="7" r="4" />
            <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
        @break

        @case('shield')
            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z" />
            <path d="m9 12 2 2 4-4" />
        @break

        @case('key-round')
            <circle cx="8" cy="15" r="5" />
            <path d="m21 2-9.6 9.6" />
            <path d="m15.5 7.5 3 3L22 7l-3-3" />
        @break

        @case('lock')
            <rect x="3" y="11" width="18" height="11" rx="2" />
            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
        @break

        @case('user-round')
            <circle cx="12" cy="8" r="5" />
            <path d="M20 21a8 8 0 0 0-16 0" />
        @break

        @case('chevron-left')
            <path d="m15 18-6-6 6-6" />
        @break

        @case('chevron-down')
            <path d="m6 9 6 6 6-6" />
        @break

        @case('chevron-up')
            <path d="m18 15-6-6-6 6" />
        @break

        @case('chevron-right')
            <path d="m9 18 6-6-6-6" />
        @break

        @case('globe')
            <circle cx="12" cy="12" r="10" />
            <path d="M2 12h20" />
            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10Z" />
        @break

        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
        @break

        @case('panel-left')
            <rect x="3" y="3" width="18" height="18" rx="2" />
            <path d="M9 3v18" />
        @break

        @case('log-out')
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <path d="m16 17 5-5-5-5" />
            <path d="M21 12H9" />
        @break

        @case('check-circle')
            <circle cx="12" cy="12" r="10" />
            <path d="m9 12 2 2 4-4" />
        @break

        @case('search')
            <circle cx="11" cy="11" r="8" />
            <path d="m21 21-4.35-4.35" />
        @break

        @case('plus')
            <path d="M12 5v14M5 12h14" />
        @break

        @case('arrow-up-right')
            <path d="M7 17 17 7M7 7h10v10" />
        @break

        @case('more-horizontal')
            <circle cx="12" cy="12" r="1" />
            <circle cx="19" cy="12" r="1" />
            <circle cx="5" cy="12" r="1" />
        @break

        @case('pencil')
            <path d="m18 2 4 4L8 20l-5 1 1-5L18 2Z" />
            <path d="m14.5 5.5 4 4" />
        @break

        @case('trash-2')
            <path d="M3 6h18" />
            <path d="M8 6V4h8v2" />
            <path d="m19 6-1 14H6L5 6" />
            <path d="M10 11v5M14 11v5" />
        @break

        @case('clock-3')
            <circle cx="12" cy="12" r="10" />
            <path d="M12 6v6l4 2" />
        @break

        @case('users-round')
            <path d="M18 21a8 8 0 0 0-16 0" />
            <circle cx="10" cy="8" r="5" />
            <path d="M22 21a8 8 0 0 0-6-7.75M16 3.13a5 5 0 0 1 0 9.75" />
        @break

        @case('activity')
            <path d="M22 12h-4l-3 9L9 3l-3 9H2" />
        @break

        @case('mail')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m3 7 9 6 9-6" />
        @break

        @case('phone')
            <path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.8 19.8 0 0 1 11.19 18a19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.08 3.18 2 2 0 0 1 4.07 1h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.8a2 2 0 0 1-.45 2.11L8.05 8.9a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.84.58 2.8.7a2 2 0 0 1 1.77 2.04Z" />
        @break

        @case('arrow-right')
            <path d="M5 12h14M12 5l7 7-7 7" />
        @break

        @case('arrow-left')
            <path d="M19 12H5M12 19l-7-7 7-7" />
        @break

        @case('download')
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <path d="m7 10 5 5 5-5M12 15V3" />
        @break

        @case('filter')
            <path d="M4 7h16M7 12h10m-7 5h4" />
        @break

        @case('check')
            <path d="m5 12 4 4L19 6" />
        @break

        @case('x')
            <path d="m18 6-12 12M6 6l12 12" />
        @break

        @case('sun')
            <circle cx="12" cy="12" r="4" />
            <path
                d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.65 17.65l1.42 1.42M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42" />
        @break

        @case('moon')
            <path d="M20.985 12.486A9 9 0 1 1 11.514 3.015a7 7 0 0 0 9.471 9.471Z" />
        @break

        @case('factory')
            <path d="M2 20V9l7 4V9l7 4V4h4v16H2Z" />
            <path d="M6 17h.01M10 17h.01M14 17h.01M18 17h.01" />
            <path d="M16 4V2h4v2" />
        @break

        @case('building-2')
            <rect x="3" y="3" width="13" height="18" rx="2" />
            <path d="M16 9h3a2 2 0 0 1 2 2v10h-5" />
            <path d="M7 7h.01M12 7h.01M7 11h.01M12 11h.01M7 15h.01M12 15h.01M10 21v-4h2v4" />
        @break

        @case('map-pin')
            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
            <circle cx="12" cy="10" r="2.5" />
        @break

        @case('trending-up')
            <path d="m22 7-8.5 8.5-5-5L2 17" />
            <path d="M16 7h6v6" />
        @break

        @case('sprout')
            <path d="M12 22V12" />
            <path d="M12 12C12 7 8 4 3 4c0 5 3 9 9 9" />
            <path d="M12 16c0-5 4-8 9-8 0 5-3 9-9 9" />
        @break

        @case('file-text')
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
            <path d="M14 2v6h6M8 13h8M8 17h8M8 9h2" />
        @break

        @case('clipboard-list')
            <rect x="5" y="4" width="14" height="18" rx="2" />
            <path d="M9 4.5V3h6v1.5" />
            <path d="M9 10h6M9 14h6M9 18h3" />
        @break

        @case('wheat')
            <path d="M12 22V2" />
            <path d="M12 7c-4 0-6-2-6-5 4 0 6 2 6 5Z" />
            <path d="M12 12c-4 0-6-2-6-5 4 0 6 2 6 5Z" />
            <path d="M12 17c-4 0-6-2-6-5 4 0 6 2 6 5Z" />
            <path d="M12 7c4 0 6-2 6-5-4 0-6 2-6 5Z" />
            <path d="M12 12c4 0 6-2 6-5-4 0-6 2-6 5Z" />
            <path d="M12 17c4 0 6-2 6-5-4 0-6 2-6 5Z" />
        @break

        @case('truck')
            <path d="M1 3h15v13H1z" />
            <path d="M16 8h4l3 4v4h-7z" />
            <circle cx="5.5" cy="18.5" r="2.5" />
            <circle cx="18.5" cy="18.5" r="2.5" />
        @break

        @case('car-front')
            <path d="M5 18h14a2 2 0 0 0 2-2v-3l-2-2-1.5-5A3 3 0 0 0 14.6 4H9.4a3 3 0 0 0-2.9 2L5 11l-2 2v3a2 2 0 0 0 2 2Z" />
            <path d="M6 11h12M3 14h3m12 0h3M6 18v2m12-2v2" />
            <circle cx="7.5" cy="14.5" r=".75" />
            <circle cx="16.5" cy="14.5" r=".75" />
        @break

        @case('wallet')
            <rect x="2" y="5" width="20" height="15" rx="2" />
            <path d="M2 9h20" />
            <path d="M16 14h2" />
        @break

        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
            <path d="M10 21h4" />
        @break

        @case('clipboard-check')
            <rect x="5" y="4" width="14" height="18" rx="2" />
            <path d="M9 4.5V3h6v1.5" />
            <path d="m9 13 2 2 4-4" />
        @break

        @case('warehouse')
            <path d="M3 21V8l9-5 9 5v13" />
            <path d="M7 21v-8h10v8M7 13h10" />
        @break

        @case('scale')
            <path d="M12 3v18M5 7h14M5 7l-3 6h6L5 7ZM19 7l-3 6h6l-3-6Z" />
            <path d="M8 21h8" />
        @break

        @case('package-minus')
            <path d="m21 8-9-5-9 5 9 5 9-5Z" />
            <path d="M3 8v9l9 5 9-5V8M12 13v9" />
            <path d="M9 17h6" />
        @break

        @case('route')
            <circle cx="6" cy="19" r="3" />
            <circle cx="18" cy="5" r="3" />
            <path d="M8.5 17.5c2.5-2 4.5-3 4.5-6 0-2-1-3-1-4.5M12 11.5c0-2.5 2-3.5 3.5-4.5" />
        @break

        @case('send')
            <path d="m22 2-7 20-4-9-9-4 20-7Z" />
            <path d="M22 2 11 13" />
        @break

        @case('chart-no-axes-combined')
            <path d="M3 3v18h18" />
            <path d="m19 9-5 5-4-4-5 5" />
            <path d="M15 9h4v4" />
        @break

        @case('calendar-days')
            <rect x="3" y="4.5" width="18" height="16.5" rx="2" />
            <path d="M16 2v5M8 2v5M3 9h18" />
            <path d="M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01M16 17h.01" />
        @break

        @case('gauge')
            <path d="M20.4 18.5A9 9 0 1 0 3.6 18.5" />
            <path d="M12 13l4-4M12 18.5v.01" />
        @break

        @case('badge-dollar-sign')
            <path d="M12 2 15 4l3.5-.5.5 3.5 3 2-1.5 3 1.5 3-3 2-.5 3.5-3.5-.5-3 2-3-2-3.5.5-.5-3.5-3-2 1.5-3-1.5-3 3-2 .5-3.5L9 4l3-2Z" />
            <path d="M16 8.5c-.7-.7-1.8-1.1-3-1.1-1.8 0-3 .9-3 2.2 0 3.2 6 1.6 6 4.8 0 1.3-1.2 2.2-3 2.2-1.3 0-2.5-.5-3.2-1.3M13 5.5v12" />
        @break

        @case('eye')
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
            <circle cx="12" cy="12" r="3" />
        @break

        @case('eye-off')
            <path d="m3 3 18 18" />
            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8" />
            <path d="M9.9 5.2A10.6 10.6 0 0 1 12 5c6.5 0 10 7 10 7a15.8 15.8 0 0 1-3 3.9" />
            <path d="M6.6 6.6C3.6 8.5 2 12 2 12s3.5 7 10 7a10.6 10.6 0 0 0 4.1-.8" />
        @break

        @default
            <circle cx="12" cy="12" r="9" />
    @endswitch
</svg>
