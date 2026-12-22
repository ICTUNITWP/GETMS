
@extends('scheduling.layout')

@section('title', 'Schedule Attendance')

@section('content')

<style>

    .day-status {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 5px;
        font-size: 13px;
        font-weight: 600;
    }

    .day-finalized {
        background: #DCFCE7;
        color: #166534;
    }

    .day-pending {
        background: #FEF3C7;
        color: #92400E;
    }

    .day-upcoming {
        background: #DBEAFE;
        color: #1E40AF;
    }

    .day-blocked {
        background: #F1F5F9;
        color: #64748B;
    }

    .day-summary {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 15px;
        margin: 20px 0;
    }

    .day-summary-item {
        padding: 16px;
        background: #F6F9FB;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
    }

    .day-summary-item h2 {
        margin: 8px 0 0;
    }

    @media (max-width: 600px) {

        .day-summary {
            grid-template-columns: 1fr;
        }
    }

</style>

<a href="{{ route('schedules.workspace', $schedule->id) }}"
   class="btn btn-secondary btn-back">

    &larr; Back to Schedule Overview

</a>

<h1>Schedule Attendance</h1>


{{-- Schedule information --}}

<div class="card">

    <h2>{{ $schedule->course_name }}</h2>

    <div class="form-grid">

        <div>

            <label>Schedule Code</label>

            <p>{{ $schedule->schedule_code }}</p>

        </div>

        <div>

            <label>Training Year</label>

            <p>{{ $schedule->year }}</p>

        </div>

        <div>

            <label>Start Date</label>

            <p>{{ $schedule->start_date }}</p>

        </div>

        <div>

            <label>End Date</label>

            <p>{{ $schedule->end_date }}</p>

        </div>

        <div>

            <label>Venue</label>

            <p>{{ $schedule->venue }}</p>

        </div>

        <div>

            <label>Schedule Status</label>

            <p>

                {{ ucfirst($schedule->status) }}

            </p>

        </div>

        <div>

            <label>Current Active Enrollments</label>

            <p>{{ $enrolledCount }}</p>

        </div>

        <div>

            <label>Training Days</label>

            <p>{{ $days->count() }}</p>

        </div>

    </div>

</div>


{{-- Training day information --}}

<h2>Daily Attendance</h2>

@php

    $previousDaysFinalized = true;

@endphp

@forelse($days as $day)

    @php

        $isFinalized =
            $day->attendance_session_id !== null;

        $isUpcoming =
            \App\Support\ScheduleTiming::dayStart($day)
                ->gt(now('Asia/Colombo'));

        $isCancelled =
            $schedule->status === 'cancelled';

    @endphp

    <div class="card">

        <div style="
            display:flex;
            justify-content:space-between;
            align-items:center;
            flex-wrap:wrap;
            gap:15px;
        ">

            <div>

                <h2 style="margin:0;">

                    Day {{ $day->day_number }}

                </h2>

                <p class="muted">

                    {{ $day->training_date }}

                    |

                    {{ substr($day->start_time, 0, 5) }}

                    -

                    {{ substr($day->end_time, 0, 5) }}

                </p>

            </div>

            <div>

                @if($isFinalized)

                    <span class="day-status day-finalized">

                        Finalized / Locked

                    </span>

                @elseif($isCancelled)

                    <span class="day-status day-blocked">

                        Cancelled

                    </span>

                @elseif($isUpcoming)

                    <span class="day-status day-upcoming">

                        Upcoming

                    </span>

                @elseif(!$previousDaysFinalized)

                    <span class="day-status day-blocked">

                        Previous Day Pending

                    </span>

                @else

                    <span class="day-status day-pending">

                        Pending Attendance

                    </span>

                @endif

            </div>

        </div>


        @if($isFinalized)

            {{-- Finalized attendance summary --}}

            <div class="day-summary">

                <div class="day-summary-item">

                    <span class="muted">

                        Total Candidates

                    </span>

                    <h2>

                        {{ $day->total_candidates }}

                    </h2>

                </div>

                <div class="day-summary-item">

                    <span class="muted">

                        Present

                    </span>

                    <h2 style="color:#16A34A;">

                        {{ $day->present_count }}

                    </h2>

                </div>

                <div class="day-summary-item">

                    <span class="muted">

                        Absent

                    </span>

                    <h2 style="color:#DC2626;">

                        {{ $day->absent_count }}

                    </h2>

                </div>

            </div>

            <p class="muted">

                Finalized by:

                {{ $day->finalized_by_name ?? 'Unknown' }}

                |

                {{ $day->finalized_at }}

            </p>

            <details>

                <summary style="
                    cursor:pointer;
                    color:#087E8B;
                    font-weight:600;
                    margin:15px 0;
                ">

                    View Attendance Records

                </summary>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>Candidate</th>

                                <th>Designation</th>

                                <th>Office</th>

                                <th>Attendance</th>

                            </tr>

                        </thead>

                        <tbody>

                            @forelse(
                                $attendanceRecords->get(
                                    $day->attendance_session_id,
                                    collect()
                                ) as $record
                            )

                                <tr>

                                    <td>

                                        {{ $record->candidate_name }}

                                    </td>

                                    <td>

                                        {{ $record->designation }}

                                    </td>

                                    <td>

                                        {{ $record->office_name }}

                                    </td>

                                    <td>

                                        <span class="day-status {{
                                            $record->status === 'present'
                                            ? 'day-finalized'
                                            : 'day-pending'
                                        }}">

                                            {{ ucfirst($record->status) }}

                                        </span>

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="4"
                                        class="muted">

                                        No attendance records.

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </details>

            <p style="
                color:#166534;
                font-size:13px;
            ">

                This attendance session is finalized
                and cannot be edited.

            </p>

        @elseif($isCancelled)

            <p class="muted">

                Attendance is unavailable because
                this schedule has been cancelled.

            </p>

        @elseif($isUpcoming)

            <p class="muted">

                Attendance can be recorded on or
                after the training date.

            </p>

        @elseif(!$previousDaysFinalized)

            <p class="muted">

                Finalize the previous training day's
                attendance before continuing.

            </p>

        @else

            <p class="muted">

                This training day is awaiting
                attendance submission.

            </p>

            <a href="{{ route('attendance.mark', [
                $schedule->id,
                $day->id
            ]) }}"
            class="btn">

                Mark Attendance

            </a>

            <p class="muted"
            style="font-size:13px;">

                Mark all eligible candidates and
                finalize daily attendance.

            </p>
        @endif

    </div>

    @php

        if (!$isFinalized) {

            $previousDaysFinalized = false;

        }

    @endphp

@empty

    <div class="card">

        <p class="muted">

            No training days found for this schedule.

        </p>

    </div>

@endforelse


{{-- Course Completion Management --}}

<div class="card" id="course-completion">

    <h2>Course Completion</h2>

    <p class="muted">

        Review the enrollment summary and
        finalize the training programme.

    </p>

    <div style="
        display:grid;
        grid-template-columns:
            repeat(auto-fit, minmax(130px, 1fr));
        gap:15px;
        margin:20px 0;
    ">

        <div class="day-summary-item">

            <span class="muted">

                Active Enrollments

            </span>

            <h2 style="color:#087E8B;">

                {{ $enrollmentSummary->get(
                    'enrolled', 0
                ) }}

            </h2>

        </div>

        <div class="day-summary-item">

            <span class="muted">

                Completed

            </span>

            <h2 style="color:#16A34A;">

                {{ $enrollmentSummary->get(
                    'completed', 0
                ) }}

            </h2>

        </div>

        <div class="day-summary-item">

            <span class="muted">

                Absent

            </span>

            <h2 style="color:#DC2626;">

                {{ $enrollmentSummary->get(
                    'absent', 0
                ) }}

            </h2>

        </div>

        <div class="day-summary-item">

            <span class="muted">

                Pool

            </span>

            <h2 style="color:#D97706;">

                {{ $enrollmentSummary->get(
                    'pool', 0
                ) }}

            </h2>

        </div>

        <div class="day-summary-item">

            <span class="muted">

                Cancelled

            </span>

            <h2 style="color:#64748B;">

                {{ $enrollmentSummary->get(
                    'cancelled', 0
                ) }}

            </h2>

        </div>

    </div>


    @if($schedule->status === 'completed')

        <div style="
            background:#DCFCE7;
            border:1px solid #86EFAC;
            border-radius:8px;
            color:#166534;
            padding:20px;
        ">

            <h3 style="margin-top:0;">

                Course Completed

            </h3>

            <p>

                This training programme has been
                successfully completed.

            </p>

            <p>

                Attendance records and enrollment
                histories are preserved.

            </p>

            <p>

                Course completion cannot be
                reversed through this module.

            </p>

        </div>


    @elseif($schedule->status === 'cancelled')

        <div style="
            background:#F1F5F9;
            border-radius:8px;
            padding:15px;
        ">

            This schedule has been cancelled
            and cannot be completed.

        </div>


    @elseif($completionReadiness['ready'])

        <div style="
            background:#E7F5F4;
            border:1px solid #B8DEDA;
            color:#0F4C5C;
            border-radius:8px;
            padding:20px;
            margin-bottom:20px;
        ">

            <strong>

                Ready for Course Completion

            </strong>

            <p>

                All training days have been
                finalized and the training
                programme has ended.

            </p>

            <p>

                Eligible active enrollments will
                be marked as Completed after
                server-side validation.

            </p>

            <p>

                Existing Absent, Pool and Cancelled
                enrollments will remain unchanged.

            </p>

            @if($enrolledCount === 0)

                <p>

                    There are no remaining active
                    enrollments. Completing this
                    course will close the schedule
                    without completing any candidates.

                </p>

            @endif

        </div>


        <form method="POST"

              action="{{ route(
                  'attendance.complete',
                  $schedule->id
              ) }}"

              onsubmit="return confirm(
                  'Complete this course permanently? This action cannot be undone.'
              );">

            @csrf

            <label style="
                display:flex;
                align-items:center;
                gap:10px;
                margin-bottom:20px;
            ">

                <input
                    type="checkbox"

                    name="confirm_completion"

                    value="1"

                    style="width:auto;"

                    required
                >

                I confirm that this training
                programme is ready for completion.

            </label>

            <button type="submit">

                Complete Course

            </button>

        </form>


    @else

        <div style="
            background:#FFFBEB;
            border:1px solid #FDE68A;
            border-radius:8px;
            padding:20px;
            color:#92400E;
        ">

            <strong>

                Course Completion Pending

            </strong>

            <p>

                {{ $completionReadiness['message'] }}

            </p>

            <button type="button"
                    disabled
                    style="
                        opacity:0.5;
                        cursor:not-allowed;
                    ">

                Complete Course

            </button>

        </div>

    @endif

</div>

@endsection
