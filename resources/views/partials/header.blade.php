@php

    $headerRole = match($headerUser->role) {

        'system_admin' => 'System Administrator',

        'ptr_officer' => 'PTR Officer',

        'office_coordinator' => 'Office Coordinator',

        default => 'Unknown Account'

    };

@endphp

<header class="getms-header">

    {{-- Organization Branding --}}

    <div class="getms-brand">

        @if(is_file(public_path('images/logo.jpg')))

            <img
                src="{{ asset('images/logo.jpg') }}"
                alt="MDTU Official Logo"
                class="getms-logo"
            >

        @else

            <div class="getms-logo-placeholder">
                MDTU
            </div>

        @endif

        <div class="getms-brand-info">

            <div class="getms-unit-name">

                Management Development Training Unit

            </div>

            <div class="getms-unit-subtitle">

                Western Province

            </div>

            <div class="getms-system-name">

                Government Employee Training Management System

            </div>

        </div>

    </div>


    {{-- Logged-in User Information --}}

    <div class="getms-header-account">

        <div class="getms-user-avatar"
             aria-hidden="true">

            <svg xmlns="http://www.w3.org/2000/svg"
                 width="24"
                 height="24"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.8"
                 stroke-linecap="round"
                 stroke-linejoin="round">

                <circle cx="12" cy="8" r="4"/>

                <path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>

            </svg>

        </div>

        <div class="getms-user-information">

            <div class="getms-user-name">

                {{ $headerUser->name }}

            </div>

            <div class="getms-user-role">

                {{ $headerRole }}

            </div>

            @if($headerUser->role === 'office_coordinator')

                <div class="getms-user-office">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="14"
                         height="14"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         aria-hidden="true">

                        <rect x="4" y="3"
                              width="16"
                              height="18"
                              rx="2"/>

                        <path d="M9 7h1m4 0h1M9 11h1m4 0h1M10 21v-5h4v5"/>

                    </svg>

                    <span>

                        {{ $headerUser->office_name
                            ?? 'Office unavailable' }}

                    </span>

                </div>

            @endif

        </div>


        {{-- Logout Button --}}

        <form method="POST"
              action="{{ route('logout') }}"
              class="getms-logout-form"
              onsubmit="return confirm('Are you sure you want to sign out?');">

            @csrf

            <button type="submit"
                    class="getms-logout-button">

                <svg xmlns="http://www.w3.org/2000/svg"
                     width="18"
                     height="18"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <path d="M10 17l5-5-5-5"/>

                    <path d="M15 12H3"/>

                    <path d="M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"/>

                </svg>

                <span>Logout</span>

            </button>

        </form>

    </div>


    {{-- Mobile Navigation Button --}}

    <button type="button"
            id="getms-menu-toggle"
            class="getms-menu-toggle"
            aria-controls="getms-navigation"
            aria-expanded="true"
            hidden>

        <svg xmlns="http://www.w3.org/2000/svg"
             width="20"
             height="20"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="2"
             stroke-linecap="round"
             aria-hidden="true">

            <path d="M4 6h16M4 12h16M4 18h16"/>

        </svg>

        <span>Navigation</span>

    </button>

</header>

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const button = document.getElementById(
            'getms-menu-toggle'
        );

        if (!button) {
            return;
        }

        button.hidden = false;

        if (window.matchMedia('(max-width: 800px)').matches) {

            document.body.classList.add(
                'getms-nav-collapsed'
            );

            button.setAttribute(
                'aria-expanded',
                'false'
            );

        }

        button.addEventListener('click', function () {

            const collapsed = document.body.classList.toggle(
                'getms-nav-collapsed'
            );

            button.setAttribute(
                'aria-expanded',
                String(!collapsed)
            );

        });

    });

</script>