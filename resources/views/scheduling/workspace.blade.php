@extends('scheduling.layout')

@section('title', 'Training Schedule')

@section('content')

<h1>{{ $schedule->course_name }}</h1>

<p class="muted">

    Schedule: {{ $schedule->schedule_code }}
    |
    Training Year: {{ $schedule->year }}

</p>

<div class="card">

    <div class="form-grid">

        <div>

            <label>Training Period</label>

            <strong>
                {{ $schedule->start_date }}
                —
                {{ $schedule->end_date }}
            </strong>

        </div>

        <div>

            <label>Venue</label>

            <strong>{{ $schedule->venue }}</strong>

        </div>

        <div>

            <label>Status</label>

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

            <strong>

                {{ ucwords(str_replace('_', ' ', $displayStatus)) }}

            </strong>

        </div>

        <div>

            <label>Active Enrollments</label>

            <strong>{{ $enrolledCount }}</strong>

        </div>

    </div>

</div>

@if($workspaceTab === 'overview')

    <div class="card">

        <h2>Schedule Information</h2>

        <p>
            <strong>Course Code:</strong>
            {{ $schedule->course_code }}
        </p>

        <p>
            <strong>Schedule Code:</strong>
            {{ $schedule->schedule_code }}
        </p>

        <p>
            <strong>Training Days:</strong>
            {{ $days->count() }}
        </p>

        <p>
            <strong>Remarks:</strong>
            {{ $schedule->remarks ?: 'None' }}
        </p>

        @if($schedule->status === 'cancelled')

            <p>
                <strong>Cancellation Reason:</strong>
                {{ $schedule->cancellation_reason }}
            </p>

        @endif

    </div>

    <div class="card">

        <h2>Training Days</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Date</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($days as $day)

                        <tr>
                            <td>{{ $day->day_number }}</td>
                            <td>{{ $day->training_date }}</td>
                            <td>{{ $day->start_time }}</td>
                            <td>{{ $day->end_time }}</td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="4">
                                No training days found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    <div class="card">

        <h2>Assigned Resource Persons</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Designation</th>
                        <th>Organization</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($resources as $resource)

                        <tr>
                            <td>{{ $resource->name }}</td>
                            <td>{{ $resource->designation }}</td>
                            <td>{{ $resource->organization }}</td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="3">
                                No resource persons assigned.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

@else

    <div class="card">

        <h2>Participants and Enrollment History</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Candidate</th>
                        <th>Designation</th>
                        <th>Office</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($enrollments as $participant)

                        <tr>

                            <td>{{ $participant->name }}</td>

                            <td>{{ $participant->designation }}</td>

                            <td>{{ $participant->office_name }}</td>

                            <td>
                                {{ ucwords(str_replace(
                                    '_',
                                    ' ',
                                    $participant->status
                                )) }}
                            </td>

                            <td>

                                <a class="btn btn-secondary"
                                   href="{{ route('enrollment.show', [
                                       'id' => $participant->registration_id,
                                       'schedule_id' => $schedule->id
                                   ]) }}">

                                    View Enrollment

                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="5">
                                No enrollments found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="workspace-actions">

            @if($enrollments->previousPageUrl())

                <a class="btn btn-secondary"
                   href="{{ $enrollments->previousPageUrl() }}">
                    Previous
                </a>

            @endif

            @if($enrollments->nextPageUrl())

                <a class="btn btn-secondary"
                   href="{{ $enrollments->nextPageUrl() }}">
                    Next
                </a>

            @endif

        </div>

    </div>

    <div class="card">

        <h2>Candidates Awaiting Enrollment</h2>

        @if(!$canEnroll)

            <p class="muted">
                New enrollment is not available for this schedule.
            </p>

        @else

            <p class="muted">

                {{ $eligibleCandidates->total() }}
                matching candidate applications.

                Review candidate details before confirming enrollment.

            </p>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Designation</th>
                            <th>Office</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($eligibleCandidates as $candidate)

                            <tr>

                                <td>{{ $candidate->name }}</td>

                                <td>{{ $candidate->designation }}</td>

                                <td>{{ $candidate->office_name }}</td>

                                <td>
                                    {{ ucwords(str_replace(
                                        '_',
                                        ' ',
                                        $candidate->status
                                    )) }}
                                </td>

                                <td>

                                    <a class="btn"
                                       href="{{ route('enrollment.show', [
                                           'id' => $candidate->registration_id,
                                           'schedule_id' => $schedule->id
                                       ]) }}">

                                        Review & Enroll

                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5">
                                    No matching candidates awaiting enrollment.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="workspace-actions">

                @if($eligibleCandidates->previousPageUrl())

                    <a class="btn btn-secondary"
                       href="{{ $eligibleCandidates->previousPageUrl() }}">
                        Previous
                    </a>

                @endif

                @if($eligibleCandidates->nextPageUrl())

                    <a class="btn btn-secondary"
                       href="{{ $eligibleCandidates->nextPageUrl() }}">
                        Next
                    </a>

                @endif

            </div>

        @endif

    </div>

@endif

@endsection