
@extends('scheduling.layout')

@section('title', 'Manage Enrollment')

@section('content')

<style>

    .candidate-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }

    .candidate-label {
        color: #64748B;
        font-size: 13px;
        display: block;
        margin-bottom: 6px;
    }

    .course-card {
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .course-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 15px;
    }

    .course-status {
        display: inline-block;
        border-radius: 6px;
        padding: 7px 12px;
        font-size: 12px;
        font-weight: 600;
        background: #F1F5F9;
        color: #475569;
    }

    .status-pending_enrollment,
    .status-pool {
        background: #FEF3C7;
        color: #92400E;
    }

    .status-enrolled {
        background: #DBEAFE;
        color: #1D4ED8;
    }

    .status-completed {
        background: #DCFCE7;
        color: #166534;
    }

    .status-absent,
    .status-cancelled {
        background: #FEE2E2;
        color: #991B1B;
    }

    .schedule-info {
        background: #F6F9FB;
        border-radius: 6px;
        padding: 15px;
        margin-top: 12px;
        margin-bottom: 12px;
    }

    .warning-message {
        padding: 15px;
        background: #FFFBEB;
        color: #92400E;
        border-radius: 6px;
    }

    @media (max-width: 900px) {

        .candidate-grid {
            grid-template-columns: 1fr;
        }

    }

</style>

@if(!empty($workspaceSchedule))

    <a class="btn btn-secondary"
       href="{{ route('schedules.workspace', [
           'id' => $workspaceSchedule->id,
           'tab' => 'enrollment'
       ]) }}">

        Back to Schedule Enrollment

    </a>

@else

    <a class="btn btn-secondary btn-back"
    href="{{ route('enrollment.index') }}">

        &larr; Back to Enrollment List

    </a>

@endif

<h1>Manage Candidate Enrollment</h1>

<div class="card">

    <h2>Candidate Information</h2>

    <div class="candidate-grid">

        <div>

            <span class="candidate-label">Candidate Name</span>

            <strong>{{ $candidate->name }}</strong>

        </div>

        <div>

            <span class="candidate-label">Designation</span>

            <strong>{{ $candidate->designation }}</strong>

        </div>

        <div>

            <span class="candidate-label">Training Year</span>

            <strong>{{ $candidate->year }}</strong>

        </div>

        <div>

            <span class="candidate-label">Office</span>

            <strong>

                {{ $candidate->office_code }} -
                {{ $candidate->office_name }}

            </strong>

        </div>

        <div>

            <span class="candidate-label">Application ID</span>

            <strong>{{ $candidate->id }}</strong>

        </div>

        <div>

            <span class="candidate-label">Registration Status</span>

            <strong>

                {{ ucfirst($candidate->status) }}

            </strong>

        </div>

    </div>

    <div style="margin-top:20px;">

        <a class="btn btn-secondary"
           href="{{ route('applications.show', $candidate->id) }}">

            View Full Application

        </a>

    </div>

</div>

@if(!$canEnroll)

    <div class="warning-message">

        This registration is inactive or belongs to a past
        training year. Enrollment is not permitted.

    </div>

@endif

<div class="card">

    <h2>Requested Courses ({{ $courses->count() }})</h2>

    <p class="muted">

        Select a matching training schedule for each
        eligible requested course.

    </p>

    @forelse($courses as $course)

        @php

            $history = $existingEnrollments->get(
                $course->id,
                collect()
            );

            $schedules = $availableSchedules->get(
                $course->course_offering_id,
                collect()
            );

            $usedScheduleIds = $history
                ->pluck('course_schedule_id');

            $schedules = $schedules->whereNotIn(
                'id',
                $usedScheduleIds
            );

            $activeEnrollment = $history
                ->firstWhere('status', 'enrolled');

            $finalEnrollment = $history->contains(
                fn($record) => in_array(
                    $record->status,
                    ['absent', 'completed'],
                    true
                )
            );

        @endphp

        <div class="course-card">

            <div class="course-header">

                <div>

                    <small class="muted">
                        {{ $course->course_code }}
                    </small>

                    <h3 style="margin:5px 0;">

                        {{ $course->course_name }}

                    </h3>

                </div>

                <span class="course-status status-{{ $course->status }}">

                    {{ ucwords(str_replace('_', ' ', $course->status)) }}

                </span>

            </div>

            @if($activeEnrollment)

                <div class="schedule-info">

                    <strong>Current Enrollment</strong>

                    <p>

                        Schedule:
                        {{ $activeEnrollment->schedule_code }}

                    </p>

                    <p>

                        Dates:
                        {{ $activeEnrollment->start_date }}
                        to
                        {{ $activeEnrollment->end_date }}

                    </p>

                    <p>

                        Venue:
                        {{ $activeEnrollment->venue }}

                    </p>

                </div>


                @if(
                    $candidate->status === 'registered' &&
                    $course->status === 'enrolled'
                )

                    @php

                        $today = now('Asia/Colombo')->toDateString();

                    $beforeStart =
                        \App\Support\ScheduleTiming::beforeStart(
                            $activeEnrollment->course_schedule_id
                        );

                    @endphp

                    <div style="
                        border-top:1px solid #E2E8F0;
                        margin-top:20px;
                        padding-top:20px;
                    ">

                        <h4>Enrollment Actions</h4>

                        <form method="POST"
                            action="{{ route('enrollment.status', $candidate->id) }}"
                            onsubmit="return confirm('Confirm this enrollment status change?');">

                            @csrf

                            <input type="hidden"
                                name="enrollment_id"
                                value="{{ $activeEnrollment->id }}">

                            <div>

                                <label>Select Action</label>

                                <select name="action" required>

                                    <option value="">
                                        Select an action
                                    </option>

                                    @if($canEnroll)

                                        <option value="pool"
                                            @disabled(
                                                getmsHasPendingAttendance(
                                                    $activeEnrollment->course_schedule_id
                                                )
                                            )>

                                            Move to Pool

                                        </option>

                                    @endif

                                    @if($beforeStart && $canEnroll)

                                        <option value="correction">
                                            Correct Enrollment
                                        </option>

                                    @endif

                                </select>

                            </div>

                            <div style="margin-top:15px;">

                                <label>Reason (Required)</label>

                                <textarea name="reason"
                                        rows="3"
                                        maxlength="2000"
                                        required
                                        placeholder="Enter reason for this action"></textarea>

                            </div>

                            <div style="margin-top:15px;">

                                <button type="submit">

                                    Confirm Action

                                </button>

                            </div>

                        </form>


                        @if(!$beforeStart)

                            <div style="
                                background:#E7F5F4;
                                color:#0F4C5C;
                                border:1px solid #B8DEDA;
                                border-radius:8px;
                                padding:15px;
                                margin-top:15px;
                            ">

                                <strong>Attendance Management</strong>

                                <p>

                                    First-day absence must be recorded
                                    through Attendance Management.

                                </p>

                                @if(
                                    getmsHasPendingAttendance(
                                        $activeEnrollment->course_schedule_id
                                    )
                                )

                                    <p style="color:#92400E;">

                                        Pending attendance must be finalized
                                        before this candidate can be moved
                                        to Pool.

                                    </p>

                                @endif

                                <a class="btn btn-secondary btn-back"
                                href="{{ route('schedules.workspace', [
                                    'id' => $workspaceSchedule->id,
                                    'tab' => 'enrollment'
                                ]) }}">

                                    &larr; Back to Schedule Enrollment

                                </a>

                            </div>

                        @endif

                        <div style="
                            background:#F6F9FB;
                            padding:12px;
                            border-radius:6px;
                            margin-top:15px;
                            font-size:13px;
                        ">

                            <strong>Important:</strong>

                            <ul>

                                <li>
                                    Pool candidates can be enrolled into
                                    another eligible schedule.
                                </li>

                                <li>
                                    Absent candidates cannot re-enroll
                                    for this course during the same year.
                                </li>

                                <li>
                                    Enrollment corrections are allowed
                                    only before the course starts.
                                </li>

                            </ul>

                        </div>

                    </div>

                @endif

            @elseif(
                $canEnroll &&
                !$finalEnrollment &&
                in_array(
                    $course->status,
                    ['pending_enrollment', 'pool'],
                    true
                )
            )

                @if($schedules->isNotEmpty())

                    <form method="POST"
                          action="{{ route('enrollment.store', $candidate->id) }}"
                          onsubmit="return confirm('Confirm enrollment into the selected training schedule?');">

                        @csrf

                        @if(
                            !empty($workspaceSchedule) &&
                            (int) $workspaceSchedule->course_offering_id
                                === (int) $course->course_offering_id
                        )

                            <input type="hidden"
                                name="return_to_workspace"
                                value="1">

                        @endif

                        <input type="hidden"
                               name="candidate_course_request_id"
                               value="{{ $course->id }}">

                        <div>

                            <label>Available Training Schedules</label>

                            <select name="course_schedule_id"
                                    required>

                                <option value="">
                                    Select a schedule
                                </option>

                                @foreach($schedules as $schedule)

                                    <option value="{{ $schedule->id }}"
                                        @selected(
                                            old(
                                                'course_schedule_id',
                                                $workspaceSchedule->id ?? ''
                                            ) == $schedule->id
                                        )>

                                        {{ $schedule->schedule_code }}
                                        |
                                        {{ $schedule->start_date }}
                                        to
                                        {{ $schedule->end_date }}
                                        |
                                        {{ $schedule->venue }}
                                        |
                                        {{ $schedule->enrolled_count }} enrolled

                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div style="margin-top:15px;">

                            <label>Remarks (Optional)</label>

                            <textarea name="remarks"
                                      rows="2"
                                      maxlength="1000"
                                      placeholder="Additional information"></textarea>

                        </div>

                        <div style="margin-top:15px;">

                            <button type="submit">

                                {{ $course->status === 'pool'
                                    ? 'Re-enroll Candidate'
                                    : 'Enroll Candidate' }}

                            </button>

                        </div>

                    </form>

                @else

                    <div class="warning-message">

                        No available training schedules
                        for this requested course.

                    </div>

                @endif

            @else

                <p class="muted">

                    Enrollment is not available for
                    the current course or registration status.

                </p>

            @endif

            @if($history->isNotEmpty())

                <h4>Enrollment History</h4>

                <div style="overflow-x:auto;">

                    <table>

                        <thead>

                            <tr>
                                <th>Schedule</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                            </tr>

                        </thead>

                        <tbody>

                            @foreach($history as $record)

                                <tr>

                                    <td>
                                        {{ $record->schedule_code }}
                                    </td>

                                    <td>
                                        {{ $record->start_date }}
                                    </td>

                                    <td>
                                        {{ $record->end_date }}
                                    </td>

                                    <td>

                                        <span class="course-status status-{{ $record->status }}">

                                            {{ ucwords(str_replace('_', ' ', $record->status)) }}

                                        </span>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @endif

        </div>

    @empty

        <p class="muted">

            No requested courses available.

        </p>

    @endforelse

</div>

@endsection
