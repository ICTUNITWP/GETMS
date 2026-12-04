
@php

    $summary = $reportData['summary'];

    $attendanceRate =
        $reportData['attendanceRate'];

    $rows = $reportData['rows'];

    $summaryCards = [

        [
            'Attendance Records',
            $summary->total_records
        ],

        [
            'Unique Candidates',
            $summary->unique_candidates
        ],

        [
            'Represented Sessions',
            $summary->total_sessions
        ],

        [
            'Represented Schedules',
            $summary->total_schedules
        ],

        [
            'Present Records',
            $summary->present_count
        ],

        [
            'Absent Records',
            $summary->absent_count
        ],

    ];

@endphp


{{-- Attendance Summary --}}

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

            Attendance Rate

        </span>

        <h2 style="color:#087E8B;">

            {{ $attendanceRate !== null

                ? number_format(
                    $attendanceRate,
                    2
                ) . '%'

                : 'N/A' }}

        </h2>

    </div>

</div>


{{-- Attendance Distribution --}}

@if($attendanceRate !== null)

    <div class="report-attendance-chart">

        <h3>Attendance Distribution</h3>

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


<div class="report-date-note">

    Each row represents one finalized daily
    attendance record.

    Summary statistics include both Present
    and Absent records, regardless of the
    selected status filter.

    Unmarked attendance is not counted
    as absence.

</div>


<p class="muted">

    Matching table records:

    {{ number_format($rows->total()) }}

</p>


{{-- Attendance Table --}}

<div class="table-wrapper">

    <table>

        <thead>

            <tr>

                <th>No.</th>

                <th>Candidate</th>

                <th>Office</th>

                <th>Year</th>

                <th>Course / Schedule</th>

                <th>Training Day</th>

                <th>Training Date</th>

                <th>Attendance</th>

                <th>Current Enrollment Status</th>

                <th>Finalized By</th>

                <th>Actions</th>

            </tr>

        </thead>


        <tbody>

            @forelse($rows as $row)

                <tr>

                    <td>

                        {{ $rows->firstItem()
                            + $loop->index }}

                    </td>


                    <td>

                        <strong>

                            {{ $row->candidate_name }}

                        </strong>

                        <div class="muted">

                            {{ $row->designation }}

                        </div>

                        @if(
                            $row->registration_status
                            === 'cancelled'
                        )

                            <div style="color:#DC2626;">

                                Registration Cancelled

                            </div>

                        @endif

                    </td>


                    <td>

                        {{ $row->office_name }}

                        <div class="muted">

                            {{ $row->office_code }}

                        </div>

                    </td>


                    <td>{{ $row->year }}</td>


                    <td>

                        <strong>

                            {{ $row->course_name }}

                        </strong>

                        <div class="muted">

                            {{ $row->schedule_code }}

                        </div>

                        <div class="muted">

                            Schedule:

                            {{ ucfirst(
                                $row->schedule_status
                            ) }}

                        </div>

                    </td>


                    <td>

                        Day {{ $row->day_number }}

                    </td>


                    <td>

                        {{ $row->training_date }}

                    </td>


                    <td>

                        <span class="report-status
                            {{ $row->attendance_status
                                === 'present'

                                ? 'report-status-success'

                                : 'report-status-danger' }}">

                            {{ ucfirst(
                                $row->attendance_status
                            ) }}

                        </span>

                    </td>


                    <td>

                        {{ ucfirst(
                            $row->enrollment_status
                        ) }}

                    </td>


                    <td>

                        {{ $row->finalized_by_name }}

                        <div class="muted">

                            {{ \Carbon\Carbon::parse(
                                $row->finalized_at,
                                config('app.timezone')
                            )->timezone(
                                'Asia/Colombo'
                            )->format('Y-m-d H:i') }}

                        </div>

                    </td>


                    <td>

                        <a href="{{ route(
                            'attendance.show',
                            $row->schedule_id
                        ) }}"

                           class="btn btn-secondary">

                            View Attendance

                        </a>

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="11"
                        style="text-align:center;">

                        No attendance records match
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
