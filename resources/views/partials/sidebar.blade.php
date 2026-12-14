@php

    $sidebarModules = getmsModules($sidebarUser);

    $setupActive = request()->is('manage/*');

    $trainingActive = request()->routeIs(
        'offerings.*',
        'schedules.*',
        'attendance.*',
        'costs.*'
    ) || (
        request()->routeIs('enrollment.show')
        && !empty($workspaceSchedule)
    );

    $applicationsActive =
        request()->routeIs('applications.*')
        || (
            request()->routeIs('enrollment.*')
            && !$trainingActive
        );

    $setupLabels = [
        'coordinators' => 'Office Coordinators',
        'offices' => 'Offices',
        'courses' => 'Courses',
        'resources' => 'Resource Persons',
        'years' => 'Training Years',
    ];

    $setupIcons = [
        'coordinators' => 'coordinator',
        'offices' => 'office',
        'courses' => 'course',
        'resources' => 'resource',
        'years' => 'year',
    ];

    $roleLabel = match($sidebarUser->role) {
        'system_admin' => 'System Administrator',
        'ptr_officer' => 'PTR Officer',
        'office_coordinator' => 'Office Coordinator',
        default => 'User',
    };

@endphp

<aside
    class="getms-sidebar"
    id="getms-navigation"
    aria-label="Main navigation"
>

    <!-- Sidebar Heading -->

    <div class="getms-sidebar-heading">

        <h2 class="getms-sidebar-label">
            Workspace
        </h2>

        <button
            type="button"
            id="getms-sidebar-toggle"
            class="getms-sidebar-toggle"
            aria-label="Minimize sidebar"
            aria-expanded="true"
            aria-controls="getms-sidebar-links"
            title="Minimize sidebar"
        >
            @include('partials.sidebar-icon', [
                'icon' => 'toggle'
            ])
        </button>

    </div>

    <!-- Navigation -->

    <nav
        class="getms-sidebar-links"
        id="getms-sidebar-links"
        aria-label="Workspace navigation"
    >

        @if($sidebarUser->role === 'office_coordinator')

            <a href="{{ route('oc.dashboard') }}"
               title="Dashboard"
               @class(['active' => request()->routeIs('oc.dashboard')])>

                @include('partials.sidebar-icon', [
                    'icon' => 'dashboard'
                ])

                <span class="getms-sidebar-label">
                    Dashboard
                </span>

            </a>

            <a href="{{ route('candidates.register') }}"
               title="Candidate Registration"
               @class(['active' => request()->routeIs('candidates.register')])>

                @include('partials.sidebar-icon', [
                    'icon' => 'registration'
                ])

                <span class="getms-sidebar-label">
                    Candidate Registration
                </span>

            </a>

            <a href="{{ route('candidates.list') }}"
               title="Candidate List"
               @class(['active' => request()->routeIs(
                    'candidates.list',
                    'candidates.show'
               )])>

                @include('partials.sidebar-icon', [
                    'icon' => 'candidates'
                ])

                <span class="getms-sidebar-label">
                    Candidate List
                </span>

            </a>

            <a href="{{ route('oc.reports.index') }}"
               title="Reports"
               @class(['active' => request()->routeIs('oc.reports.*')])>

                @include('partials.sidebar-icon', [
                    'icon' => 'reports'
                ])

                <span class="getms-sidebar-label">
                    Reports
                </span>

            </a>

            <a href="{{ route('oc.profile') }}"
               title="My Profile"
               @class(['active' => request()->routeIs('oc.profile')])>

                @include('partials.sidebar-icon', [
                    'icon' => 'profile'
                ])

                <span class="getms-sidebar-label">
                    My Profile
                </span>

            </a>

        @else

            <a href="{{ url('/') }}"
               title="Dashboard"
               @class(['active' => request()->is('/')])>

                @include('partials.sidebar-icon', [
                    'icon' => 'dashboard'
                ])

                <span class="getms-sidebar-label">
                    Dashboard
                </span>

            </a>

            @if(app()->environment('local'))

                @if($sidebarUser->role === 'ptr_officer')

                    <details
                        class="sidebar-group"
                        @if($setupActive) open @endif
                    >

                        <summary
                            title="Setup"
                            @class(['active' => $setupActive])
                        >

                            @include('partials.sidebar-icon', [
                                'icon' => 'setup'
                            ])

                            <span class="getms-sidebar-label">
                                Setup
                            </span>

                        </summary>

                        <div class="sidebar-submenu">

                            @foreach($sidebarModules as $moduleKey => $module)

                                <a
                                    href="{{ url('/manage/' . $moduleKey) }}"
                                    title="{{ $setupLabels[$moduleKey] ?? $module[1] }}"
                                    @class([
                                        'active' => request()->is(
                                            'manage/' . $moduleKey
                                        )
                                    ])
                                >

                                    @include('partials.sidebar-icon', [
                                        'icon' => $setupIcons[$moduleKey] ?? 'setup'
                                    ])

                                    <span class="getms-sidebar-label">
                                        {{ $setupLabels[$moduleKey] ?? $module[1] }}
                                    </span>

                                </a>

                            @endforeach

                        </div>

                    </details>

                    <a href="{{ route('offerings.index') }}"
                       title="Training Management"
                       @class(['active' => $trainingActive])>

                        @include('partials.sidebar-icon', [
                            'icon' => 'training'
                        ])

                        <span class="getms-sidebar-label">
                            Training Management
                        </span>

                    </a>

                    <a href="{{ route('applications.index') }}"
                       title="Candidate Applications"
                       @class(['active' => $applicationsActive])>

                        @include('partials.sidebar-icon', [
                            'icon' => 'candidates'
                        ])

                        <span class="getms-sidebar-label">
                            Candidate Applications
                        </span>

                    </a>

                    <a href="{{ route('reports.index') }}"
                       title="Reports"
                       @class(['active' => request()->routeIs('reports.*')])>

                        @include('partials.sidebar-icon', [
                            'icon' => 'reports'
                        ])

                        <span class="getms-sidebar-label">
                            Reports
                        </span>

                    </a>

                @elseif($sidebarUser->role === 'system_admin')

                    @foreach($sidebarModules as $moduleKey => $module)

                        <a
                            href="{{ url('/manage/' . $moduleKey) }}"
                            title="{{ $module[1] }}"
                            @class([
                                'active' => request()->is(
                                    'manage/' . $moduleKey
                                )
                            ])
                        >

                            @include('partials.sidebar-icon', [
                                'icon' => 'admin'
                            ])

                            <span class="getms-sidebar-label">
                                {{ $module[1] }}
                            </span>

                        </a>

                    @endforeach

                @endif

            @endif

        @endif

    </nav>

    <!-- User Account Information -->

    <div class="getms-sidebar-footer">

        <div
            class="getms-sidebar-profile"
            title="{{ $sidebarUser->name }} - {{ $roleLabel }}@if($sidebarUser->role === 'office_coordinator') - {{ $sidebarUser->office_name ?? 'Office unavailable' }}@endif"
        >

            <div class="getms-sidebar-avatar" aria-hidden="true">

                {{ mb_strtoupper(mb_substr($sidebarUser->name, 0, 1)) }}

            </div>

            <div class="getms-sidebar-user-info getms-sidebar-label">

                <div class="getms-sidebar-user-name">
                    {{ $sidebarUser->name }}
                </div>

                <div class="getms-sidebar-user-role">
                    {{ $roleLabel }}
                </div>

                @if($sidebarUser->role === 'office_coordinator')

                    <div class="getms-sidebar-office">
                        {{ $sidebarUser->office_name ?? 'Office unavailable' }}
                    </div>

                @endif

            </div>

        </div>

        <!-- Logout -->

        <form
            method="POST"
            action="{{ route('logout') }}"
            onsubmit="return confirm('Are you sure you want to sign out?');"
        >

            @csrf

            <button
                type="submit"
                class="getms-sidebar-logout"
                aria-label="Sign out"
                title="Sign out"
            >

                @include('partials.sidebar-icon', [
                    'icon' => 'logout'
                ])

                <span class="getms-sidebar-label">
                    Sign out
                </span>

            </button>

        </form>

    </div>

</aside>

<script
    src="{{ asset('js/getms-sidebar.js') }}"
    defer
></script>