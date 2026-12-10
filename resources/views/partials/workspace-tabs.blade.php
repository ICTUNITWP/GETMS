@php
    $overviewActive =
        request()->routeIs('schedules.workspace')
        && request()->query('tab', 'overview') === 'overview';

    $enrollmentActive = (
        request()->routeIs('schedules.workspace')
        && request()->query('tab') === 'enrollment'
    ) || request()->routeIs('enrollment.show');

    $completionActive =
        request()->routeIs('attendance.show')
        && request()->query('section') === 'completion';

    $attendanceActive =
        request()->routeIs('attendance.*')
        && !$completionActive;
@endphp

<div class="workspace-breadcrumb">

    <a href="{{ route('offerings.index') }}">
        Training Management
    </a>

    /

    <a href="{{ route('schedules.index', [
        'offering' => $workspace->course_offering_id
    ]) }}">
        Course Schedules
    </a>

    /

    {{ $workspace->schedule_code }}

</div>

<nav class="workspace-tabs" aria-label="Schedule navigation">

    <a href="{{ route('schedules.workspace', $workspace->id) }}"
       @class(['active' => $overviewActive])>

        Overview

    </a>

    <a href="{{ route('schedules.workspace', [
        'id' => $workspace->id,
        'tab' => 'enrollment'
    ]) }}"
       @class(['active' => $enrollmentActive])>

        Enrollment

    </a>

    <a href="{{ route('attendance.show', $workspace->id) }}"
       @class(['active' => $attendanceActive])>

        Attendance

    </a>

    <a href="{{ route('costs.show', $workspace->id) }}"
       @class(['active' => request()->routeIs('costs.*')])>

        Costs

    </a>

    <a href="{{ route('attendance.show', [
        'id' => $workspace->id,
        'section' => 'completion'
    ]) }}#course-completion"
       @class(['active' => $completionActive])>

        Completion

    </a>

</nav>