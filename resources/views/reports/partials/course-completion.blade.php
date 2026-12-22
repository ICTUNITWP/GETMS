@php
    $summary = $reportData['summary'];
    $rows = $reportData['rows'];
    $showExportFields = $isPdf ?? false;

    $summaryCards = [
        [
            'Total Schedules',
            $summary->total_schedules
        ],
        [
            'Unique Courses',
            $summary->unique_courses
        ],
        [
            'Scheduled',
            $summary->scheduled_count
        ],
        [
            'Completed Schedules',
            $summary->completed_count
        ],
        [
            'Cancelled Schedules',
            $summary->cancelled_count
        ],
        [
            'Enrollment Attempts',
            $summary->total_enrollments
        ],
        [
            'Completed Enrollments',
            $summary->completed_enrollments
        ],
        [
            'Absent Enrollments',
            $summary->absent_enrollments
        ],
    ];
@endphp

{{-- Completion Summary --}}

<div class="report-summary-grid">

    @foreach($summaryCards as [$label, $value])

        <div class="report-summary-card">

            <span class="muted">
                {{ $label }}
            </span>

            <h2>
                {{ number_format($value) }}
            </h2>

        </div>

    @endforeach

    <div class="report-summary-card">

        <span class="muted">
            Finalized Training Days
        </span>

        <h2>

            {{ number_format(
                $summary->finalized_training_days
            ) }}

            /

            {{ number_format(
                $summary->total_training_days
            ) }}

        </h2>

    </div>

</div>

<div class="report-date-note">

    Each row represents one course schedule.

    Completion statistics use the stored
    schedule and enrollment statuses.

    Cancelled schedules remain visible
    for historical reporting.

    Enrollment counts represent attempts,
    not distinct individuals.

</div>

{{-- Course Completion Table --}}

<div class="table-wrapper">

    <table>

        <thead>

            <tr>

                <th>No.</th>

                <th>Course</th>

                <th>Schedule</th>

                <th>Year</th>

                <th>Training Dates</th>

                @if($showExportFields)

                    <th>Attendance Progress</th>

                    <th>Total Enrollments</th>

                    <th>Enrollment Outcomes</th>

                    <th>Schedule Status</th>

                @endif

                <th>Actions</th>

            </tr>

        </thead>

        <tbody>

            @forelse($rows as $row)

                @php

                    $dayProgress = $row->total_days > 0
                        ? round(
                            (
                                $row->finalized_days
                                / $row->total_days
                            ) * 100,
                            2
                        )
                        : 0;

                    $statusClass = match (
                        $row->schedule_status
                    ) {
                        'completed' =>
                            'report-status-success',

                        'cancelled' =>
                            'report-status-danger',

                        default =>
                            'report-status-neutral',
                    };

                @endphp

                <tr>

                    <td>

                        {{ $rows->firstItem() + $loop->index }}

                    </td>

                    <td>

                        <strong>
                            {{ $row->course_name }}
                        </strong>

                        <div class="muted">
                            {{ $row->course_code }}
                        </div>

                    </td>

                    <td>

                        {{ $row->schedule_code }}

                        <div class="muted">
                            {{ $row->venue }}
                        </div>

                    </td>

                    <td>
                        {{ $row->year }}
                    </td>

                    <td>

                        {{ $row->start_date }}

                        @if($row->start_date !== $row->end_date)

                            <div class="muted">
                                to {{ $row->end_date }}
                            </div>

                        @endif

                    </td>

                    @if($showExportFields)

                        <td>

                            @if($row->schedule_status === 'cancelled')

                                <span class="muted">
                                    Cancelled Schedule
                                </span>

                            @elseif($row->total_days > 0)

                                <strong>

                                    {{ $row->finalized_days }}

                                    /

                                    {{ $row->total_days }}

                                    Days

                                </strong>

                                <div class="report-day-track">

                                    <div style="
                                        width:{{ $dayProgress }}%;
                                        background:#087E8B;
                                    "></div>

                                </div>

                                <div class="muted">

                                    {{ number_format(
                                        $dayProgress,
                                        2
                                    ) }}% finalized

                                </div>

                            @else

                                <span class="muted">
                                    No training days
                                </span>

                            @endif

                        </td>

                        <td>

                            {{ $row->total_enrollments }}

                        </td>

                        <td>

                            <div class="report-outcomes">

                                <span style="color:#15803D;">

                                    Completed:

                                    {{ $row->completed_count }}

                                </span>

                                <span style="color:#DC2626;">

                                    Absent:

                                    {{ $row->absent_count }}

                                </span>

                                <span style="color:#B45309;">

                                    Pool:

                                    {{ $row->pool_count }}

                                </span>

                                <span style="color:#087E8B;">

                                    Enrolled:

                                    {{ $row->enrolled_count }}

                                </span>

                                <span class="muted">

                                    Cancelled:

                                    {{ $row->cancelled_count }}

                                </span>

                            </div>

                        </td>

                        <td>

                            <span class="report-status {{ $statusClass }}">

                                {{ ucfirst($row->schedule_status) }}

                            </span>

                            @if(
                                $row->schedule_status === 'cancelled'
                                && $row->cancellation_reason
                            )

                                <details style="margin-top:8px;" open>

                                    <summary class="report-history-toggle">

                                        View Reason

                                    </summary>

                                    <div class="report-history-item">

                                        {{ $row->cancellation_reason }}

                                        @if($row->cancelled_at)

                                            <div class="muted">

                                                {{ \Carbon\Carbon::parse(
                                                    $row->cancelled_at,
                                                    config('app.timezone')
                                                )->timezone(
                                                    'Asia/Colombo'
                                                )->format('Y-m-d H:i') }}

                                            </div>

                                        @endif

                                    </div>

                                </details>

                            @endif

                        </td>

                    @endif

                    <td>

                        @if($row->schedule_status !== 'cancelled')

                            <a href="{{ route(
                                'attendance.show',
                                $row->schedule_id
                            ) }}"
                               class="btn btn-secondary">

                                View Attendance

                            </a>

                        @else

                            <span class="muted">

                                Historical Record

                            </span>

                        @endif

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="{{ $showExportFields ? 10 : 6 }}"
                        style="text-align:center;">

                        No course schedules match
                        the selected filters.

                    </td>

                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@include('reports.partials.pagination', [
    'paginator' => $rows
])