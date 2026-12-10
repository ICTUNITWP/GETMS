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
@endphp

<aside class="getms-sidebar">

    <h2>GETMS | MDTU</h2>

    @if($sidebarUser->role === 'office_coordinator')

        <a href="{{ route('oc.dashboard') }}"
           @class(['active' => request()->routeIs('oc.dashboard')])>
            Dashboard
        </a>

        <a href="{{ route('candidates.register') }}"
           @class(['active' => request()->routeIs('candidates.register')])>
            Candidate Registration
        </a>

        <a href="{{ route('candidates.list') }}"
           @class(['active' => request()->routeIs('candidates.list', 'candidates.show')])>
            Candidate List
        </a>

        <a href="{{ route('oc.reports.index') }}"
           @class(['active' => request()->routeIs('oc.reports.*')])>
            Reports
        </a>

        <a href="{{ route('oc.profile') }}"
           @class(['active' => request()->routeIs('oc.profile')])>
            My Profile
        </a>

    @else

        <a href="{{ url('/') }}"
           @class(['active' => request()->is('/')])>
            Dashboard
        </a>

        @if(app()->environment('local'))

            @if($sidebarUser->role === 'ptr_officer')

                <details class="sidebar-group"
                    @if($setupActive) open @endif>

                    <summary @class(['active' => $setupActive])>
                        Setup
                    </summary>

                    <div class="sidebar-submenu">

                        @foreach($sidebarModules as $moduleKey => $module)

                            <a href="{{ url('/manage/' . $moduleKey) }}"
                               @class([
                                   'active' => request()->is(
                                       'manage/' . $moduleKey
                                   )
                               ])>

                                {{ $setupLabels[$moduleKey] ?? $module[1] }}

                            </a>

                        @endforeach

                    </div>

                </details>

                <a href="{{ route('offerings.index') }}"
                   @class(['active' => $trainingActive])>
                    Training Management
                </a>

                <a href="{{ route('applications.index') }}"
                   @class(['active' => $applicationsActive])>
                    Candidate Applications
                </a>

                <a href="{{ route('reports.index') }}"
                   @class(['active' => request()->routeIs('reports.*')])>
                    Reports
                </a>

            @elseif($sidebarUser->role === 'system_admin')

                @foreach($sidebarModules as $moduleKey => $module)

                    <a href="{{ url('/manage/' . $moduleKey) }}"
                       @class([
                           'active' => request()->is(
                               'manage/' . $moduleKey
                           )
                       ])>

                        {{ $module[1] }}

                    </a>

                @endforeach

            @endif

        @endif

    @endif

    <form method="POST" action="{{ route('logout') }}">

        @csrf

        <button type="submit">
            Sign out
        </button>

    </form>

</aside>