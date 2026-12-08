
@php

    $summary = $reportData['summary'];

    $statusCounts = $reportData['statusCounts'];

    $rows = $reportData['rows'];

@endphp


{{-- Summary Statistics --}}

<div class="report-summary-grid">

    <div class="report-summary-card">

        <span class="muted">
            Total Enrollment Attempts
        </span>

        <h2>

            {{ number_format(
                $summary->total_enrollments
            ) }}

        </h2>

    </div>


    <div class="report-summary-card">

        <span class="muted">
            Unique Candidates
        </span>

        <h2>

            {{ number_format(
                $summary->unique_candidates
            ) }}

        </h2>

    </div>


    <div class="report-summary-card">

        <span class="muted">
            Unique Course Requests
        </span>

        <h2>

            {{ number_format(
                $summary->unique_requests
            ) }}

        </h2>

    </div>


    <div class="report-summary-card">

        <span class="muted">
            Represented Schedules
        </span>

        <h2>

            {{ number_format(
                $summary->total_schedules
            ) }}

        </h2>

    </div>


    @foreach($report['statuses'] as $value => $label)

        <div class="report-summary-card">

            <span class="muted">

                {{ $label }}

            </span>

            <h2>

                {{ number_format(
                    $statusCounts->get($value, 0)
                ) }}

            </h2>

        </div>

    @endforeach

</div>


<p class="muted">

    Each row represents one enrollment attempt.

    Previous, completed, absent and cancelled
    enrollments are retained for reporting.

    Summary statistics reflect the selected filters.

</p>


{{-- Enrollment Table --}}

<div class="table-wrapper">

    <table>

        <thead>

            <tr>

                <th>No.</th>

                <th>Candidate</th>

                <th>Office</th>

                <th>Year</th>

                <th>Course</th>

                <th>Schedule</th>

                <th>Training Dates</th>

                <th>Enrollment Date</th>

                <th>Enrollment Status</th>

                <th>Current Request Status</th>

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

                    </td>


                    <td>

                        {{ $row->year }}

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

                            {{ ucfirst(
                                $row->schedule_status
                            ) }}

                        </div>

                    </td>


                    <td>

                        {{ $row->start_date }}

                        @if(
                            $row->start_date
                            !== $row->end_date
                        )

                            <div class="muted">

                                to {{ $row->end_date }}

                            </div>

                        @endif

                    </td>


                    <td>

                        {{ \Carbon\Carbon::parse(
                            $row->enrolled_at
                        )->format('Y-m-d') }}

                        <div class="muted">

                            By: {{ $row->enrolled_by_name }}

                        </div>

                    </td>


                    <td>

                        @php

                            $statusClass = match (
                                $row->enrollment_status
                            ) {

                                'completed' =>
                                    'report-status-success',

                                'absent', 'cancelled' =>
                                    'report-status-danger',

                                'pool' =>
                                    'report-status-warning',

                                default =>
                                    'report-status-neutral',

                            };

                        @endphp


                        <span class="report-status
                            {{ $statusClass }}">

                            {{ ucfirst(
                                $row->enrollment_status
                            ) }}

                        </span>


                        @if($row->status_reason)

                            <details style="margin-top:8px;"
                                    @if($isPdf ?? false) open @endif>

                                <summary
                                    class="report-history-toggle">

                                    View Reason

                                </summary>

                                <div class="report-history-item">

                                    {{ $row->status_reason }}

                                    @if($row->status_changed_at)

                                        <div class="muted">

                                            Changed:

                                            {{ \Carbon\Carbon::parse(
                                                $row->status_changed_at
                                            )->format('Y-m-d') }}

                                        </div>

                                    @endif

                                </div>

                            </details>

                        @endif

                    </td>


                    <td>

                        {{ ucfirst(
                            str_replace(
                                '_',
                                ' ',
                                $row->request_status
                            )
                        ) }}

                    </td>


                    <td>

                        <a href="{{ route(
                            'applications.show',
                            $row->registration_id
                        ) }}"

                           class="btn btn-secondary">

                            View Candidate

                        </a>

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="11"
                        style="text-align:center;">

                        No enrollment records match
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
