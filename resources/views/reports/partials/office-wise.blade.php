
@php

    $summary = $reportData['summary'];

    $rows = $reportData['rows'];

    $attendanceRate =
        $reportData['attendanceRate'];

    $summaryCards = [

        [
            'Represented Offices',
            $summary->represented_offices
        ],

        [
            'Offices with Registrations',
            $summary->registered_offices
        ],

        [
            'Offices with Enrollments',
            $summary->participating_offices
        ],

        [
            'Registered Candidates',
            $summary->registered_count
        ],

        [
            'Unique Registered Candidates',
            $reportData['uniqueCandidates']
        ],

        [
            'Cancelled Registrations',
            $summary->cancelled_registrations
        ],

        [
            'Course Requests',
            $summary->total_requests
        ],

        [
            'Enrollment Attempts',
            $summary->total_enrollments
        ],

        [
            'Completed Enrollments',
            $summary->completed_enrollments
        ],

    ];

@endphp


{{-- Office Summary --}}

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

            Overall Attendance Rate

        </span>

        <h2 style="color:#087E8B;">

            {{ $attendanceRate !== null

                ? number_format(
                    $attendanceRate,
                    2
                ) . '%'

                : 'N/A'
            }}

        </h2>

    </div>

</div>


<div class="report-date-note">

    Each row represents one office.

    Candidates are grouped using the office
    recorded in their annual registration.

    Enrollment counts represent attempts,
    not distinct individuals.

    Historical records of inactive offices
    remain visible.

</div>


@if(!empty($filters['course']))

    <p class="muted">

        Registration statistics include candidates
        who requested the selected course.

        Enrollment and attendance statistics
        are limited to that course.

    </p>

@endif


{{-- Overall Attendance Distribution --}}

@if($attendanceRate !== null)

    <div class="report-attendance-chart">

        <h3>Overall Attendance Distribution</h3>

        <div class="report-attendance-track">

            <div style="
                width:{{ $attendanceRate }}%;
                background:#087E8B;
            "></div>

            <div style="
                width:{{ 100 - $attendanceRate }}%;
                background:#DC2626;
            "></div>

        </div>


        <div class="report-attendance-legend">

            <span style="color:#087E8B;">

                Present:

                {{ number_format(
                    $summary->present_count
                ) }}

            </span>

            <span style="color:#DC2626;">

                Absent:

                {{ number_format(
                    $summary->absent_count
                ) }}

            </span>

        </div>

    </div>

@endif


{{-- Office-wise Training Table --}}

@php
    $showExportFields = $isPdf ?? false;
@endphp

<div class="table-wrapper">

    <table>

        <thead>

            <tr>

                <th>No.</th>

                <th>Office</th>

                <th>Registered</th>

                @if($showExportFields)

                    <th>Unique Candidates</th>

                @endif

                <th>Course Requests</th>

                @if($showExportFields)

                    <th>Enrollment Attempts</th>

                    <th>Completed</th>

                    <th>Attendance</th>

                @endif

                <th>Attendance Rate</th>

                <th>Actions</th>

            </tr>

        </thead>

        <tbody>

            @forelse($rows as $row)

                @php

                    $officeRate = getmsStatisticsAttendanceRate(
                        $row->present_count,
                        $row->attendance_records
                    );

                    $detailsFilters = array_filter([
                        'year' => $filters['year'],
                        'course' => $filters['course'],
                        'office' => $row->office_id,
                    ], fn ($value) => $value !== null);

                @endphp

                <tr>

                    <td>

                        {{ $rows->firstItem() + $loop->index }}

                    </td>

                    <td>

                        <strong>
                            {{ $row->office_name }}
                        </strong>

                        <div class="muted">
                            {{ $row->office_code }}
                        </div>

                        @if(!$row->office_active)

                            <span class="report-status report-status-warning">

                                Inactive Office

                            </span>

                        @endif

                    </td>

                    <td>

                        {{ number_format(
                            $row->registered_count
                        ) }}

                        @if($row->cancelled_registrations > 0)

                            <div class="muted">

                                Cancelled:

                                {{ $row->cancelled_registrations }}

                            </div>

                        @endif

                    </td>

                    @if($showExportFields)

                        <td>

                            {{ number_format(
                                $row->unique_candidates
                            ) }}

                        </td>

                    @endif

                    <td>

                        {{ number_format(
                            $row->total_requests
                        ) }}

                        <details style="margin-top:8px;"
                                 @if($showExportFields) open @endif>

                            <summary class="report-history-toggle">

                                View Breakdown

                            </summary>

                            <div class="report-history-item">

                                <div>

                                    Pending:

                                    {{ $row->pending_requests }}

                                </div>

                                <div>

                                    Pool:

                                    {{ $row->pool_requests }}

                                </div>

                                <div>

                                    Completed:

                                    {{ $row->completed_requests }}

                                </div>

                                <div>

                                    Expired:

                                    {{ $row->expired_requests }}

                                </div>

                            </div>

                        </details>

                    </td>

                    @if($showExportFields)

                        <td>

                            {{ number_format(
                                $row->total_enrollments
                            ) }}

                            <details style="margin-top:8px;" open>

                                <summary class="report-history-toggle">

                                    View Outcomes

                                </summary>

                                <div class="report-history-item">

                                    <div>

                                        Enrolled:

                                        {{ $row->enrolled_count }}

                                    </div>

                                    <div>

                                        Completed:

                                        {{ $row->completed_count }}

                                    </div>

                                    <div>

                                        Absent:

                                        {{ $row->absent_enrollment_count }}

                                    </div>

                                    <div>

                                        Pool:

                                        {{ $row->pool_count }}

                                    </div>

                                    <div>

                                        Cancelled:

                                        {{ $row->cancelled_count }}

                                    </div>

                                </div>

                            </details>

                        </td>

                        <td>

                            <strong style="color:#15803D;">

                                {{ number_format(
                                    $row->completed_count
                                ) }}

                            </strong>

                            <div class="muted">

                                Unique candidates:

                                {{ $row->completed_candidates }}

                            </div>

                        </td>

                        <td>

                            <div style="color:#15803D;">

                                Present:

                                {{ $row->present_count }}

                            </div>

                            <div style="color:#DC2626;">

                                Absent:

                                {{ $row->absent_attendance_count }}

                            </div>

                            <div class="muted">

                                Total:

                                {{ $row->attendance_records }}

                            </div>

                        </td>

                    @endif

                    <td>

                        @if($officeRate !== null)

                            <strong>

                                {{ number_format(
                                    $officeRate,
                                    2
                                ) }}%

                            </strong>

                            <div class="report-day-track">

                                <div style="
                                    width:{{ $officeRate }}%;
                                    background:#087E8B;
                                "></div>

                            </div>

                        @else

                            <span class="muted">
                                N/A
                            </span>

                        @endif

                    </td>

                    <td>

                        <div class="report-drilldown-actions">

                            <a href="{{ route(
                                'reports.index',
                                array_merge(
                                    $detailsFilters,
                                    [
                                        'report' =>
                                            'candidate-registration'
                                    ]
                                )
                            ) }}"
                               class="btn btn-secondary">

                                Candidates

                            </a>

                            <a href="{{ route(
                                'reports.index',
                                array_merge(
                                    $detailsFilters,
                                    [
                                        'report' =>
                                            'course-enrollment'
                                    ]
                                )
                            ) }}"
                               class="btn btn-secondary">

                                Enrollments

                            </a>

                            <a href="{{ route(
                                'reports.index',
                                array_merge(
                                    $detailsFilters,
                                    [
                                        'report' =>
                                            'attendance'
                                    ]
                                )
                            ) }}"
                               class="btn btn-secondary">

                                Attendance

                            </a>

                        </div>

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="{{ $showExportFields ? 10 : 6 }}"
                        style="text-align:center;">

                        No office records match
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