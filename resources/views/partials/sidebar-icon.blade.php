<svg
    class="getms-nav-icon"
    xmlns="http://www.w3.org/2000/svg"
    width="21"
    height="21"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.8"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    focusable="false"
>

    @switch($icon)

        @case('dashboard')
            <rect x="3" y="3" width="7" height="7" rx="1"/>
            <rect x="14" y="3" width="7" height="7" rx="1"/>
            <rect x="3" y="14" width="7" height="7" rx="1"/>
            <rect x="14" y="14" width="7" height="7" rx="1"/>
            @break

        @case('setup')
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.7 1.7-.06-.06a1.7 1.7 0 0 0-1.88-.34 1.7 1.7 0 0 0-1 1.55V20h-2.4v-.08A1.7 1.7 0 0 0 12 18.37a1.7 1.7 0 0 0-1.88.34l-.06.06-1.7-1.7.06-.06A1.7 1.7 0 0 0 8.76 15a1.7 1.7 0 0 0-1.55-1H7v-2.4h.08a1.7 1.7 0 0 0 1.55-1 1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.7-1.7.06.06a1.7 1.7 0 0 0 1.88.34 1.7 1.7 0 0 0 1-1.55V5h2.4v.08a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.88-.34l.06-.06 1.7 1.7-.06.06a1.7 1.7 0 0 0-.34 1.88 1.7 1.7 0 0 0 1.55 1H21v2.4h-.08a1.7 1.7 0 0 0-1.52 1.73z"/>
            @break

        @case('coordinator')
        @case('profile')
        @case('admin')
            <circle cx="12" cy="7" r="4"/>
            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
            @break

        @case('office')
            <rect x="4" y="3" width="16" height="18" rx="2"/>
            <path d="M9 21v-4h6v4"/>
            <path d="M8 7h1m6 0h1M8 11h1m6 0h1"/>
            @break

        @case('course')
            <path d="M4 19V5a2 2 0 0 1 2-2h5v16H6a2 2 0 0 0-2 2"/>
            <path d="M11 3h7a2 2 0 0 1 2 2v14H11"/>
            @break

        @case('resource')
            <rect x="4" y="3" width="16" height="18" rx="2"/>
            <circle cx="12" cy="9" r="3"/>
            <path d="M7 17a5 5 0 0 1 10 0"/>
            @break

        @case('year')
            <rect x="3" y="5" width="18" height="16" rx="2"/>
            <path d="M7 3v4m10-4v4M3 10h18"/>
            <path d="M8 14h2m4 0h2M8 18h2"/>
            @break

        @case('training')
            <path d="m2 10 10-5 10 5-10 5-10-5z"/>
            <path d="M6 12v5c3 3 9 3 12 0v-5"/>
            <path d="M22 10v7"/>
            @break

        @case('candidates')
            <circle cx="9" cy="7" r="4"/>
            <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>
            <path d="M17 4a4 4 0 0 1 0 8m2 3a5 5 0 0 1 3 5"/>
            @break

        @case('registration')
            <rect x="5" y="3" width="14" height="18" rx="2"/>
            <path d="M9 7h6m-6 4h6m-3 3v4m-2-2h4"/>
            @break

        @case('reports')
            <path d="M3 3v18h18"/>
            <path d="M8 17v-5m5 5V7m5 10V4"/>
            @break

        @case('logout')
            <path d="M10 17l5-5-5-5"/>
            <path d="M15 12H3"/>
            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
            @break

        @case('toggle')
            <rect x="3" y="4" width="18" height="16" rx="2"/>
            <path d="M9 4v16m7-12-3 4 3 4"/>
            @break

        @default
            <rect x="4" y="4" width="16" height="16" rx="2"/>

    @endswitch

</svg>