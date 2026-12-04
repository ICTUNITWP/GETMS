
@php

    $rows = $reportData['rows'];

@endphp


<div class="report-date-note">

    Annual statistics are based on the
    assigned training year.

    Each training year is displayed separately.

    Registration, enrollment and attendance
    statistics use their respective record types.

    Financial totals exclude cancelled schedules.

</div>


@forelse($rows as $row)

    @php

        $attendanceRate =
            getmsStatisticsAttendanceRate(

                $row->present_count,

                $row->attendance_records

            );


        $registrationCards = [

            [
                'Total Registrations',
                $row->total_registrations
            ],

            [
                'Registered Candidates',
                $row->registered_count
            ],

            [
                'Unique Registered Candidates',
                $row->unique_candidates
            ],

            [
                'Cancelled Registrations',
                $row->cancelled_registrations
            ],

            [
                'Registered Offices',
                $row->registered_offices
            ],

            [
                'Participating Offices',
                $row->participating_offices
            ],

        ];


        $scheduleCards = [

            [
                'Course Offerings',
                $row->total_offerings
            ],

            [
                'Total Schedules',
                $row->total_schedules
            ],

            [
                'Scheduled',
                $row->scheduled_count
            ],

            [
                'Completed Schedules',
                $row->completed_schedules
            ],

            [
                'Cancelled Schedules',
                $row->cancelled_schedules
            ],

        ];


        $requestOutcomes = [

            'Pending Enrollment' =>
                $row->pending_requests,

            'Enrolled' =>
                $row->enrolled_requests,

            'Pool' =>
                $row->pool_requests,

            'Completed' =>
                $row->completed_requests,

            'Absent' =>
                $row->absent_requests,

            'Cancelled' =>
                $row->cancelled_requests,

            'Expired' =>
                $row->expired_requests,

        ];


        $enrollmentOutcomes = [

            'Enrolled' =>
                $row->enrolled_count,

            'Completed' =>
                $row->completed_enrollments,

            'Absent' =>
                $row->absent_enrollments,

            'Pool' =>
                $row->pool_enrollments,

            'Cancelled' =>
                $row->cancelled_enrollments,

        ];


        $scheduleOutcomes = [

            [
                'Completed',
                $row->completed_schedules,
                '#087E8B'
            ],

            [
                'Scheduled',
                $row->scheduled_count,
                '#94A3B8'
            ],

            [
                'Cancelled',
                $row->cancelled_schedules,
                '#DC2626'
            ],

        ];


        $financialMax = max(

            1,

            (float) $row->finalized_estimated_total,

            (float) $row->finalized_actual_total

        );

    @endphp


    <section class="report-annual-year">


        {{-- Training Year Header --}}

        <div class="report-annual-header">

            <div>

                <h2>

                    Training Year {{ $row->year }}

                </h2>

                <span class="muted">

                    Annual Training Summary

                </span>

            </div>


            <span class="report-status
                {{ $row->registration_open

                    ? 'report-status-success'

                    : 'report-status-neutral'
                }}">

                Registration:

                {{ $row->registration_open

                    ? 'Open'

                    : 'Closed'
                }}

            </span>

        </div>


        {{-- Candidate Registrations --}}

        <div class="report-annual-section">

            <h3>Candidate Registration Summary</h3>

            <div class="report-summary-grid">

                @foreach(
                    $registrationCards
                    as [$label, $value]
                )

                    <div class="report-summary-card">

                        <span class="muted">

                            {{ $label }}

                        </span>

                        <h2>

                            {{ number_format($value) }}

                        </h2>

                    </div>

                @endforeach

            </div>

        </div>


        {{-- Course Schedule Summary --}}

        <div class="report-annual-section">

            <h3>Course & Schedule Summary</h3>

            <div class="report-summary-grid">

                @foreach(
                    $scheduleCards
                    as [$label, $value]
                )

                    <div class="report-summary-card">

                        <span class="muted">

                            {{ $label }}

                        </span>

                        <h2>

                            {{ number_format($value) }}

                        </h2>

                    </div>

                @endforeach

            </div>


            @if($row->total_schedules > 0)

                <div class="report-financial-chart">

                    <h4>Schedule Outcomes</h4>

                    @foreach(
                        $scheduleOutcomes
                        as [$label, $value, $color]
                    )

                        <div
                            class="report-financial-bar-label">

                            <span>{{ $label }}</span>

                            <strong>

                                {{ number_format($value) }}

                            </strong>

                        </div>

                        <div class="report-financial-track">

                            <div style="
                                width:{{
                                    (
                                        $value
                                        / $row->total_schedules
                                    ) * 100
                                }}%;
                                background:{{ $color }};
                            "></div>

                        </div>

                    @endforeach

                </div>

            @endif

        </div>


        {{-- Course Requests and Enrollments --}}

        <div class="report-annual-section">

            <h3>Course Requests & Enrollment Outcomes</h3>

            <div class="report-summary-grid">

                <div class="report-summary-card">

                    <span class="muted">

                        Total Course Requests

                    </span>

                    <h2>

                        {{ number_format(
                            $row->total_requests
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Enrollment Attempts

                    </span>

                    <h2>

                        {{ number_format(
                            $row->total_enrollments
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Unique Enrolled Candidates

                    </span>

                    <h2>

                        {{ number_format(
                            $row->enrolled_candidates
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Completed Enrollments

                    </span>

                    <h2 style="color:#15803D;">

                        {{ number_format(
                            $row->completed_enrollments
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Unique Candidates with Completion

                    </span>

                    <h2>

                        {{ number_format(
                            $row->completed_candidates
                        ) }}

                    </h2>

                </div>

            </div>


            <div class="report-annual-two-column">


                <div class="report-annual-subcard">

                    <h4>Current Course Request Statuses</h4>

                    <div class="table-wrapper">

                        <table>

                            <thead>

                                <tr>

                                    <th>Status</th>

                                    <th>Requests</th>

                                </tr>

                            </thead>

                            <tbody>

                                @foreach(
                                    $requestOutcomes
                                    as $label => $value
                                )

                                    <tr>

                                        <td>{{ $label }}</td>

                                        <td>

                                            {{ number_format(
                                                $value
                                            ) }}

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                </div>


                <div class="report-annual-subcard">

                    <h4>Enrollment Attempt Outcomes</h4>

                    <div class="table-wrapper">

                        <table>

                            <thead>

                                <tr>

                                    <th>Status</th>

                                    <th>Enrollments</th>

                                </tr>

                            </thead>

                            <tbody>

                                @foreach(
                                    $enrollmentOutcomes
                                    as $label => $value
                                )

                                    <tr>

                                        <td>{{ $label }}</td>

                                        <td>

                                            {{ number_format(
                                                $value
                                            ) }}

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


            <p class="muted">

                A course request may have multiple
                enrollment attempts. These two totals
                must not be interpreted as equivalent.

            </p>

        </div>


        {{-- Annual Attendance --}}

        <div class="report-annual-section">

            <h3>Annual Attendance Summary</h3>

            <div class="report-summary-grid">

                <div class="report-summary-card">

                    <span class="muted">

                        Attendance Records

                    </span>

                    <h2>

                        {{ number_format(
                            $row->attendance_records
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Present Records

                    </span>

                    <h2 style="color:#15803D;">

                        {{ number_format(
                            $row->present_count
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Absent Records

                    </span>

                    <h2 style="color:#DC2626;">

                        {{ number_format(
                            $row->absent_count
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Attendance Rate

                    </span>

                    <h2>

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


            @if($attendanceRate !== null)

                <div class="report-attendance-chart">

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
                                $attendanceRate,
                                2
                            ) }}%

                        </span>

                        <span style="color:#DC2626;">

                            Absent:

                            {{ number_format(
                                100 - $attendanceRate,
                                2
                            ) }}%

                        </span>

                    </div>

                </div>

            @endif

        </div>


        {{-- Annual Financial Summary --}}

        <div class="report-annual-section">

            <h3>Annual Financial Summary — LKR</h3>


            @if($row->snapshot_mismatch_count > 0)

                <div class="report-financial-warning">

                    <strong>

                        Financial Data Integrity Warning

                    </strong>

                    <p>

                        {{ $row->snapshot_mismatch_count }}

                        finalized schedule(s) have
                        underlying cost totals that
                        differ from their stored snapshots.

                        Review these records before
                        relying on the financial summary.

                    </p>

                </div>

            @endif


            <div class="report-summary-grid">

                <div class="report-summary-card">

                    <span class="muted">

                        Total Estimated Budget

                    </span>

                    <h2 class="report-money">

                        Rs. {{ number_format(
                            $row->estimated_total,
                            2
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Recorded Actual Expenditure

                    </span>

                    <h2 class="report-money">

                        Rs. {{ number_format(
                            $row->actual_total,
                            2
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Financially Finalized

                    </span>

                    <h2>

                        {{ number_format(
                            $row->finalized_count
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Not Finalized

                    </span>

                    <h2>

                        {{ number_format(
                            $row->not_finalized_count
                        ) }}

                    </h2>

                </div>


                <div class="report-summary-card">

                    <span class="muted">

                        Actual Costs Not Entered

                    </span>

                    <h2>

                        {{ number_format(
                            $row->not_entered_count
                        ) }}

                    </h2>

                </div>

            </div>


            <p class="muted">

                Recorded actual expenditure may include
                incomplete provisional costs.

                Cancelled schedules are excluded
                from these financial totals.

            </p>


            @if($row->finalized_count > 0)

                <div class="report-financial-chart">

                    <h4>Finalized Financial Performance</h4>


                    <div class="report-financial-bar-label">

                        <span>Finalized Estimated Budget</span>

                        <strong>

                            Rs. {{ number_format(
                                $row->finalized_estimated_total,
                                2
                            ) }}

                        </strong>

                    </div>

                    <div class="report-financial-track">

                        <div style="
                            width:{{
                                (
                                    (float)
                                    $row->finalized_estimated_total
                                    / $financialMax
                                ) * 100
                            }}%;
                            background:#087E8B;
                        "></div>

                    </div>


                    <div class="report-financial-bar-label">

                        <span>Finalized Actual Expenditure</span>

                        <strong>

                            Rs. {{ number_format(
                                $row->finalized_actual_total,
                                2
                            ) }}

                        </strong>

                    </div>

                    <div class="report-financial-track">

                        <div style="
                            width:{{
                                (
                                    (float)
                                    $row->finalized_actual_total
                                    / $financialMax
                                ) * 100
                            }}%;
                            background:#64748B;
                        "></div>

                    </div>


                    <div class="report-annual-variance">

                        <span class="muted">

                            Finalized Net Variance

                        </span>

                        <h2 style="color:{{
                            $row->finalized_variance > 0

                                ? '#DC2626'

                                : (
                                    $row->finalized_variance < 0

                                        ? '#15803D'

                                        : '#087E8B'
                                )
                        }};">

                            Rs. {{ number_format(
                                $row->finalized_variance,
                                2
                            ) }}

                        </h2>

                        <span class="muted">

                            {{ $row->finalized_variance > 0

                                ? 'Net Over Budget'

                                : (
                                    $row->finalized_variance < 0

                                        ? 'Net Under Budget'

                                        : 'On Budget'
                                )
                            }}

                        </span>

                    </div>

                </div>

            @else

                <p class="muted">

                    No finalized financial records
                    are available for this training year.

                </p>

            @endif

        </div>


        {{-- Annual Report Drill-down Links --}}

        <div class="report-annual-section">

            <h3>Detailed Reports</h3>

            <div class="report-annual-links">

                @foreach([

                    'candidate-registration' =>
                        'Candidate Registrations',

                    'course-enrollment' =>
                        'Course Enrollments',

                    'attendance' =>
                        'Attendance',

                    'course-completion' =>
                        'Course Completion',

                    'office-wise' =>
                        'Office-wise Training',

                    'financial-cost' =>
                        'Financial & Cost Report',

                ] as $reportKey => $label)

                    <a href="{{ route(
                        'reports.index',
                        [
                            'report' => $reportKey,
                            'year' => $row->training_year_id,
                        ]
                    ) }}"

                       class="btn btn-secondary">

                        {{ $label }}

                    </a>

                @endforeach

            </div>

        </div>

    </section>

@empty

    <div class="report-preview-empty">

        <h3>No Training Years Found</h3>

        <p class="muted">

            No training year records match
            the selected filters.

        </p>

    </div>

@endforelse


@include('reports.partials.pagination', [
    'paginator' => $rows
])
