
@extends('scheduling.layout')

@section('title', 'Attendance Management')

@section('content')

<style>

    .attendance-summary {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
        margin-bottom: 24px;
    }

    .attendance-summary-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 20px;
    }

    .attendance-summary-card h2 {
        margin: 10px 0 0;
        color: #087E8B;
        font-size: 30px;
    }

    .attendance-summary-card p {
        margin: 0;
        color: #64748B;
        font-size: 14px;
    }

    .attendance-filters {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 15px;
    }

    .attendance-status {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 5px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .attendance-finalized {
        background: #DCFCE7;
        color: #166534;
    }

    .attendance-pending {
        background: #FEF3C7;
        color: #92400E;
    }

    .attendance-upcoming {
        background: #DBEAFE;
        color: #1E40AF;
    }

    .attendance-progress {
        background: #E7F5F4;
        color: #0F4C5C;
    }

    @media (max-width: 1100px) {

        .attendance-summary,
        .attendance-filters {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 600px) {

        .attendance-summary,
        .attendance-filters {
            grid-template-columns: 1fr;
        }
    }

</style>

<h1>Attendance Management</h1>

<p class="muted">

    Manage daily attendance for scheduled
    training programmes.

</p>

{{-- Dashboard summary --}}

<div class="attendance-summary">

    <div class="attendance-summary-card">

        <p>Training Schedules</p>

        <h2>{{ $summary['total_schedules'] }}</h2>

    </div>

    <div class="attendance-summary-card">

        <p>Pending Attendance Days</p>

        <h2 style="color:#D97706;">

            {{ $summary['pending_days'] }}

        </h2>

    </div>

    <div class="attendance-summary-card">

        <p>Finalized Days</p>

        <h2 style="color:#16A34A;">

            {{ $summary['finalized_days'] }}

        </h2>

    </div>

    <div class="attendance-summary-card">

        <p>Upcoming Days</p>

        <h2 style="color:#2563EB;">

            {{ $summary['upcoming_days'] }}

        </h2>

    </div>

</div>


{{-- Search and filters --}}

<div class="card">

    <h2>Search Training Schedules</h2>

    <form method="GET"
          action="{{ route('attendance.index') }}">

        <div class="attendance-filters">

            <div>

                <label>Training Year</label>

                <select name="year">

                    <option value="">All Years</option>

                    @foreach($years as $year)

                        <option value="{{ $year->id }}"
                            @selected(
                                request('year') == $year->id
                            )>

                            {{ $year->year }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div>

                <label>Course</label>

                <select name="course">

                    <option value="">All Courses</option>

                    @foreach($courses as $course)

                        <option value="{{ $course->id }}"
                            @selected(
                                request('course') == $course->id
                            )>

                            {{ $course->name }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div>

                <label>Attendance Status</label>

                <select name="status">

                    <option value="">All Statuses</option>

                    <option value="pending"
                        @selected(
                            request('status') === 'pending'
                        )>

                        Pending Attendance

                    </option>

                    <option value="finalized"
                        @selected(
                            request('status') === 'finalized'
                        )>

                        Fully Finalized

                    </option>

                    <option value="upcoming"
                        @selected(
                            request('status') === 'upcoming'
                        )>

                        Upcoming

                    </option>

                </select>

            </div>

            <div>

                <label>Search</label>

                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Course, code or venue">

            </div>

        </div>

        <div style="margin-top:20px;">

            <button type="submit">

                Search

            </button>

            <a href="{{ route('attendance.index') }}"
               class="btn btn-secondary">

                Reset

            </a>

        </div>

    </form>

</div>


{{-- Schedule list --}}

<div class="card">

    <h2>Training Schedules</h2>

    <p class="muted">

        {{ $schedules->total() }} schedule(s) found.

    </p>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>Schedule Code</th>

                    <th>Course</th>

                    <th>Training Dates</th>

                    <th>Active Enrollments</th>

                    <th>Attendance Progress</th>

                    <th>Status</th>

                    <th>Action</th>

                </tr>

            </thead>

            <tbody>

                @forelse($schedules as $schedule)

                    @php

                        if (
                            $schedule->total_days > 0 &&
                            $schedule->finalized_days ==
                                $schedule->total_days
                        ) {

                            $status = 'Finalized';
                            $statusClass = 'attendance-finalized';

                        } elseif ($schedule->pending_days > 0) {

                            $status = 'Pending Attendance';
                            $statusClass = 'attendance-pending';

                        } elseif (
                            \App\Support\ScheduleTiming::beforeStart(
                                $schedule->id
                            )
                        ) {

                            $status = 'Upcoming';
                            $statusClass = 'attendance-upcoming';

                        } else {

                            $status = 'In Progress';
                            $statusClass = 'attendance-progress';

                        }

                    @endphp

                    <tr>

                        <td>

                            <strong>

                                {{ $schedule->schedule_code }}

                            </strong>

                        </td>

                        <td>

                            {{ $schedule->course_name }}

                            <br>

                            <small class="muted">

                                {{ $schedule->year }}

                            </small>

                        </td>

                        <td>

                            {{ $schedule->start_date }}

                            @if(
                                $schedule->start_date !==
                                $schedule->end_date
                            )

                                <br>

                                to {{ $schedule->end_date }}

                            @endif

                        </td>

                        <td>

                            {{ $schedule->enrolled_count }}

                        </td>

                        <td>

                            {{ $schedule->finalized_days }}
                            /
                            {{ $schedule->total_days }} days

                            <div style="
                                height:6px;
                                background:#E2E8F0;
                                border-radius:5px;
                                margin-top:8px;
                                overflow:hidden;
                            ">

                                <div style="
                                    height:100%;
                                    background:#087E8B;
                                    width:{{
                                        $schedule->total_days > 0
                                        ? min(
                                            100,
                                            (
                                                $schedule->finalized_days /
                                                $schedule->total_days
                                            ) * 100
                                        )
                                        : 0
                                    }}%;
                                "></div>

                            </div>

                        </td>

                        <td>

                            <span class="attendance-status {{ $statusClass }}">

                                {{ $status }}

                            </span>

                        </td>

                        <td>

                            <a href="{{ route(
                                'attendance.show',
                                $schedule->id
                            ) }}"
                               class="btn">

                                View Attendance

                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="7"
                            class="muted">

                            No training schedules found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if($schedules->hasPages())

        <div style="
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-top:20px;
        ">

            <div>

                @if(!$schedules->onFirstPage())

                    <a href="{{ $schedules->previousPageUrl() }}"
                       class="btn btn-secondary">

                        Previous

                    </a>

                @endif

            </div>

            <span class="muted">

                Page {{ $schedules->currentPage() }}
                of {{ $schedules->lastPage() }}

            </span>

            <div>

                @if($schedules->hasMorePages())

                    <a href="{{ $schedules->nextPageUrl() }}"
                       class="btn btn-secondary">

                        Next

                    </a>

                @endif

            </div>

        </div>

    @endif

</div>

@endsection
