<header class="getms-header">

    {{-- Logo and System Name --}}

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

            <div class="getms-brand-title">
                GETMS
            </div>

            <div class="getms-system-name">
                Government Employee Training Management System
            </div>

        </div>

    </div>


    {{-- Organization Name --}}

    <div class="getms-organization">

        <div class="getms-unit-name">
            Management Development Training Unit
        </div>

        <div class="getms-unit-subtitle">
            Western Province
        </div>

    </div>


    {{-- Mobile Navigation --}}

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