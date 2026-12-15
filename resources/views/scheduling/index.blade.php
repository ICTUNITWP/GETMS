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
                    <th>Schedule Code</th>
                    <th>Course</th>
                    <th>Year</th>
                    <th>Venue</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Estimated Cost (LKR)</th>
                    <th>Actual Cost (LKR)</th>
                    <th>Financial Status</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                @forelse($schedules as $schedule)

                    @php

                        $today = now('Asia/Colombo')->toDateString();

                        $displayStatus = $schedule->status;

                        if ($schedule->status === 'scheduled') {

                            if (
                                \App\Support\ScheduleTiming::hasEnded($schedule->id)
                            ) {

                                $displayStatus = 'Training Ended';

                            } elseif (
                                \App\Support\ScheduleTiming::hasStarted($schedule->id)
                            ) {

                                $displayStatus = 'Ongoing';
                            }
                        }

                    @endphp

                    <tr>

                        <td>{{ $schedule->schedule_code }}</td>

                        <td>{{ $schedule->course_name }}</td>

                        <td>{{ $schedule->year }}</td>

                        <td>{{ $schedule->venue }}</td>

                        <td>{{ $schedule->start_date }}</td>

                        <td>{{ $schedule->end_date }}</td>

                        <td>
                            {{ number_format(
                                $schedule->estimated_total,
                                2
                            ) }}
                        </td>


                        <td>

                            @if(
                                $schedule->actual_count > 0 ||
                                $schedule->finalization_id
                            )

                                {{ number_format(
                                    $schedule->actual_total,
                                    2
                                ) }}

                            @else

                                <span class="muted">
                                    Not Entered
                                </span>

                            @endif

                        </td>


                        <td>

                            @if($schedule->finalization_id)

                                <span style="
                                    color:#15803D;
                                    font-weight:600;
                                ">

                                    Finalized

                                </span>

                            @elseif($schedule->status === 'cancelled')

                                <span class="muted">

                                    Cancelled Schedule

                                </span>

                            @elseif($schedule->actual_count > 0)

                                <span style="
                                    color:#087E8B;
                                    font-weight:600;
                                ">

                                    In Progress

                                </span>

                            @else

                                <span style="color:#B45309;">

                                    Pending Entry

                                </span>

                            @endif

                        </td>

                        <td>
                            {{ ucfirst($displayStatus) }}
                        </td>

                        <td>

                            <a href="{{ route('schedules.workspace', $schedule->id) }}"
                            class="btn"
                            style="margin-bottom:8px;">

                                Open Schedule

                            </a>

                            @if(
                                $schedule->status === 'scheduled' &&
                                \App\Support\ScheduleTiming::beforeStart($schedule->id) &&
                                !$schedule->finalization_id
                            )

                                <a href="{{ route(
                                    'schedules.edit',
                                    $schedule->id
                                ) }}"
                                   class="btn">

                                    Edit

                                </a>

                                <details style="margin-top:10px">

                                    <summary>
                                        Cancel Schedule
                                    </summary>

                                    <form method="POST"
                                          action="{{ route(
                                              'schedules.cancel',
                                              $schedule->id
                                          ) }}"
                                          onsubmit="return confirm('Are you sure you want to cancel this schedule?');">

                                        @csrf

                                        <br>

                                        <textarea name="reason"
                                                  placeholder="Cancellation reason"
                                                  required></textarea>

                                        <br><br>

                                        <button type="submit"
                                                class="btn-danger">

                                            Confirm Cancellation

                                        </button>

                                    </form>

                                </details>

                            @elseif($schedule->status === 'cancelled')

                                <p>
                                    {{ $schedule->cancellation_reason }}
                                </p>

                            @else

                                Locked

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="11">
                            No course schedules found.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@endsection