@extends('scheduling.layout')

@section('title', 'Course Schedules')

@section('content')

<div class="workspace-breadcrumb">

    <a href="{{ route('offerings.index') }}">
        Training Management
    </a>

    / Course Schedules

</div>

<h1>

    @if($selectedOffering)

        {{ $selectedOffering->name }} —
        {{ $selectedOffering->year }}

    @else

        All Course Schedules

    @endif

</h1>

<p class="muted">
    Manage scheduled training programmes.
</p>

@if($selectedYear || !empty($filters['status']))

    <div class="card">

        <p>

            @if($selectedYear)

                <strong>Training Year:</strong>
                {{ $selectedYear->year }}

            @endif

            @if(!empty($filters['status']))

                <strong style="margin-left:15px;">
                    Status:
                </strong>

                {{ \App\Support\TrainingOverview::LABELS[
                    $filters['status']
                ] }}

            @endif

        </p>

        <a href="{{ route('schedules.index',
            $selectedOffering
                ? ['offering' => $selectedOffering->id]
                : []
        ) }}" class="btn btn-secondary">

            Clear Filters

        </a>

    </div>

@endif

<p>

    @if(
        !$selectedOffering ||
        (
            $selectedOffering->course_active &&
            $selectedOffering->year >= now('Asia/Colombo')->year
        )
    )

        <a href="{{ route(
            'schedules.create',
            $selectedOffering
                ? ['offering' => $selectedOffering->id]
                : []
        ) }}" class="btn">

            + Create Course Schedule

        </a>

    @endif

    <a href="{{ route('offerings.index') }}"
       class="btn btn-secondary">

        Annual Course Offerings

    </a>

</p>

<div class="card">

    <h2>Add Custom Cost Category</h2>

    <form method="POST"
          action="{{ route('cost-categories.store') }}">

        @csrf

        <label>Category Name</label>

        <input type="text"
               name="name"
               required>

        <br><br>

        <button type="submit">
            Add Category
        </button>

    </form>

</div>

<div class="card">

    <h2>Scheduled Courses</h2>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>Course</th>
                    <th>Venue</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                @forelse($schedules as $schedule)

                    @php

                        $displayStatus =
                            \App\Support\TrainingOverview::LABELS[
                                $schedule->overview_status
                            ] ?? ucfirst($schedule->status);

                    @endphp

                    <tr>

                        <td>{{ $schedule->course_name }}</td>

                        <td>{{ $schedule->venue }}</td>

                        <td>{{ $schedule->start_date }}</td>

                        <td>{{ $schedule->end_date }}</td>

                        <td>
                            {{ ucfirst($displayStatus) }}
                        </td>

                        <td>
                            <div class="schedule-actions">

                                <a href="{{ route('schedules.workspace', $schedule->id) }}"
                                class="btn">
                                    Open Schedule
                                </a>

                                @if(
                                    $schedule->status === 'scheduled' &&
                                    \App\Support\ScheduleTiming::beforeStart($schedule->id) &&
                                    !$schedule->finalization_id
                                )

                                    <a href="{{ route('schedules.edit', $schedule->id) }}"
                                    class="btn btn-secondary">
                                        Edit
                                    </a>

                                    <details class="schedule-cancel-details">

                                        <summary class="schedule-cancel-toggle">
                                            Cancel Schedule
                                        </summary>

                                        <form method="POST"
                                            class="schedule-cancel-form"
                                            action="{{ route('schedules.cancel', $schedule->id) }}"
                                            onsubmit="return confirm('Are you sure you want to cancel this schedule?');">

                                            @csrf

                                            <label>Cancellation Reason</label>

                                            <textarea name="reason"
                                                    aria-label="Cancellation reason"
                                                    placeholder="Enter cancellation reason"
                                                    required></textarea>

                                            <button type="submit"
                                                    class="btn-danger">
                                                Confirm Cancellation
                                            </button>

                                        </form>

                                    </details>

                                @elseif($schedule->status === 'cancelled')

                                    <span class="schedule-cancelled-badge">
                                        Cancelled
                                    </span>

                                    <p class="schedule-cancellation-reason">
                                        {{ $schedule->cancellation_reason }}
                                    </p>

                                @else

                                    <span class="schedule-locked-badge">
                                        Locked
                                    </span>

                                @endif

                            </div>
                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6">
                            No course schedules found.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@endsection