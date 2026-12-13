@props(['name' => 'circle', 'class' => 'h-5 w-5'])

<svg {{ $attributes->merge(['class' => $class, 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>
    @switch($name)
        @case('dashboard')
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="14" y="3" width="7" height="7" rx="1.5" />
            <rect x="3" y="14" width="7" height="7" rx="1.5" />
            <rect x="14" y="14" width="7" height="7" rx="1.5" />
            @break

        @case('income')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v8M8 12h8" />
            @break

        @case('expense')
            <circle cx="12" cy="12" r="9" />
            <path d="M8 12h8" />
            @break

        @case('activity')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 11h18" />
            @break

        @case('report')
            <path d="M7 3h7l4 4v14H7z" />
            <path d="M14 3v5h5M9 13h6M9 17h6" />
            @break

        @case('members')
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
            @break

        @case('category')
            <path d="M3 12V5a2 2 0 0 1 2-2h7l9 9-9 9-9-9Z" />
            <circle cx="7.5" cy="7.5" r="1.5" />
            @break

        @case('users')
            <path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2" />
            <circle cx="10" cy="7" r="4" />
            <path d="M21 21v-2a4 4 0 0 0-3-3.87" />
            @break

        @case('log')
            <path d="M9 5h10M9 12h10M9 19h10" />
            <path d="M4 5h.01M4 12h.01M4 19h.01" />
            @break

        @case('admin')
            <path d="M12 3 4 7v5c0 5 3.4 8.4 8 9 4.6-.6 8-4 8-9V7l-8-4Z" />
            <path d="m9 12 2 2 4-4" />
            @break

        @case('profile')
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21a8 8 0 0 1 16 0" />
            @break

        @case('menu')
            <path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            @break

        @case('close')
            <path d="M6 18 18 6M6 6l12 12" />
            @break

        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break

        @case('search')
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
            @break

        @case('download')
            <path d="M12 3v12m0 0 5-5m-5 5-5-5M4 21h16" />
            @break

        @case('printer')
            <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
            <rect x="6" y="14" width="12" height="8" rx="1" />
            @break

        @case('photo')
            <rect x="3" y="3" width="18" height="18" rx="2" />
            <circle cx="8.5" cy="8.5" r="1.5" />
            <path d="m21 15-5-5L5 21" />
            @break

        @case('document')
            <path d="M7 3h7l4 4v14H7z" />
            <path d="M14 3v5h5" />
            @break

        @case('trash')
            <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6" />
            <path d="M10 11v6M14 11v6" />
            @break

        @case('edit')
            <path d="m16.5 3.5 4 4L8 20H4v-4L16.5 3.5Z" />
            @break

        @case('eye')
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
            <circle cx="12" cy="12" r="3" />
            @break

        @case('logout')
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <path d="M16 17l5-5-5-5M21 12H9" />
            @break

        @case('chart')
            <path d="M3 3v18h18" />
            <path d="m7 15 4-4 3 3 5-6" />
            @break

        @case('wallet')
            <path d="M20 7H5a2 2 0 0 1 0-4h13v4" />
            <path d="M3 5v14a2 2 0 0 0 2 2h15V7H5a2 2 0 0 1-2-2Z" />
            <path d="M16 13h.01" />
            @break

        @case('check')
            <path d="m5 12 4 4L19 6" />
            @break

        @case('warning')
            <path d="M12 3 2.5 20h19L12 3Z" />
            <path d="M12 9v5M12 17h.01" />
            @break

        @default
            <circle cx="12" cy="12" r="9" />
    @endswitch
</svg>
