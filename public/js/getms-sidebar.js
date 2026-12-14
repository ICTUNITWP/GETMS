document.addEventListener('DOMContentLoaded', function () {

    const body = document.body;

    const sidebar = document.getElementById(
        'getms-navigation'
    );

    const toggleButton = document.getElementById(
        'getms-sidebar-toggle'
    );

    if (!sidebar || !toggleButton) {
        return;
    }

    const desktopQuery = window.matchMedia(
        '(min-width: 801px)'
    );

    const storageKey = 'getms-sidebar-minimized';

    let minimized = false;

    // Load the saved sidebar preference.

    try {

        minimized =
            localStorage.getItem(storageKey) === 'true';

    } catch (error) {

        minimized = false;

    }

    // Apply the selected sidebar mode.

    function applySidebarMode(savePreference = false) {

        const desktopMinimized =
            desktopQuery.matches && minimized;

        body.classList.toggle(
            'getms-sidebar-minimized',
            desktopMinimized
        );

        const label = desktopMinimized
            ? 'Expand sidebar'
            : 'Minimize sidebar';

        toggleButton.setAttribute(
            'aria-expanded',
            String(!desktopMinimized)
        );

        toggleButton.setAttribute(
            'aria-label',
            label
        );

        toggleButton.setAttribute(
            'title',
            label
        );

        if (savePreference) {

            try {

                localStorage.setItem(
                    storageKey,
                    String(minimized)
                );

            } catch (error) {

                // Sidebar remains functional when
                // browser storage is unavailable.

            }

        }

    }

    // Expand or minimize sidebar.

    toggleButton.addEventListener('click', function () {

        if (!desktopQuery.matches) {
            return;
        }

        minimized = !minimized;

        applySidebarMode(true);

    });

    // Automatically expand the sidebar when
    // a minimized Setup menu is selected.

    sidebar.querySelectorAll(
        '.sidebar-group > summary'
    ).forEach(function (summary) {

        summary.addEventListener('click', function (event) {

            if (desktopQuery.matches && minimized) {

                event.preventDefault();

                minimized = false;

                applySidebarMode(true);

                const group = summary.closest('details');

                if (group) {

                    group.open = true;

                }

            }

        });

    });

    // Maintain compatibility with mobile layout.

    desktopQuery.addEventListener(
        'change',
        function () {

            applySidebarMode();

        }
    );

    // Apply the initial saved preference.

    applySidebarMode();

});