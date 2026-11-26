@extends('scheduling.layout')

@section('title', 'Course Schedules')

@section('content')

<h1>Course Schedules</h1>

<p class="muted">
    Manage scheduled training programmes.
</p>

<p>

    <a href="{{ route('schedules.create') }}"
       class="btn">

        + Create Course Schedule

    </a>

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

                            if ($today > $schedule->end_date) {

                                $displayStatus = 'Training Ended';

                            } elseif ($today >= $schedule->start_date) {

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
                            {{ ucfirst($displayStatus) }}
                        </td>

                        <td>

                            @if(
                                $schedule->status === 'scheduled' &&
                                $schedule->start_date > $today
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

                        <td colspan="9">
                            No course schedules found.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@endsection