@php
    $summary = $reportData['summary'];
    $statusCounts = $reportData['statusCounts'];
    $rows = $reportData['rows'];
    $showExportFields = $isPdf ?? false;
@endphp

{{-- Summary Statistics --}}

<div class="report-summary-grid">

    <div class="report-summary-card">
        <span class="muted">
            Total Enrollment Attempts
        </span>
        <h2>
            {{ number_format($summary->total_enrollments) }}
        </h2>
    </div>

    <div class="report-summary-card">
        <span class="muted">
            Unique Candidates
        </span>
        <h2>
            {{ number_format($summary->unique_candidates) }}
        </h2>
    </div>

    <div class="report-summary-card">
        <span class="muted">
            Unique Course Requests
        </span>
        <h2>
            {{ number_format($summary->unique_requests) }}
        </h2>
    </div>

    <div class="report-summary-card">
        <span class="muted">
            Represented Schedules
        </span>
        <h2>
            {{ number_format($summary->total_schedules) }}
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

                @if($showExportFields)
                    <th>Office</th>
                    <th>Year</th>
                @endif

                <th>Course</th>

                @if($showExportFields)
                    <th>Schedule</th>
                    <th>Training Dates</th>
                @endif

                <th>Enrollment Date</th>

                @if($showExportFields)
                    <th>Enrollment Status</th>
                    <th>Current Request Status</th>
                @endif

                <th>Actions</th>

            </tr>
        </thead>

        <tbody>

            @forelse($rows as $row)

                <tr>

                    <td>
                        {{ $rows->firstItem() + $loop->index }}
                    </td>

                    <td>

                        <strong>
                            {{ $row->candidate_name }}
                        </strong>

                        <div class="muted">
                            {{ $row->designation }}
                        </div>

                        @if($row->registration_status === 'cancelled')

                            <div style="color:#DC2626;">
                                Registration Cancelled
                            </div>

                        @endif

                    </td>

                    @if($showExportFields)

                        <td>
                            {{ $row->office_name }}
                        </td>

                        <td>
                            {{ $row->year }}
                        </td>

                    @endif

                    <td>

                        <strong>
                            {{ $row->course_name }}
                        </strong>

                        <div class="muted">
                            {{ $row->course_code }}
                        </div>

                    </td>

                    @if($showExportFields)

                        <td>

                            {{ $row->schedule_code }}

                            <div class="muted">
                                {{ ucfirst($row->schedule_status) }}
                            </div>

                        </td>

                        <td>

                            {{ $row->start_date }}

                            @if($row->start_date !== $row->end_date)

                                <div class="muted">
                                    to {{ $row->end_date }}
                                </div>

                            @endif

                        </td>

                    @endif

                    <td>

                        {{ \Carbon\Carbon::parse(
                            $row->enrolled_at
                        )->format('Y-m-d') }}

                        <div class="muted">
                            By: {{ $row->enrolled_by_name }}
                        </div>

                    </td>

                    @if($showExportFields)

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

                            <span class="report-status {{ $statusClass }}">

                                {{ ucfirst($row->enrollment_status) }}

                            </span>

                            @if($row->status_reason)

                                <details style="margin-top:8px;" open>

                                    <summary class="report-history-toggle">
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

                            {{ ucfirst(str_replace(
                                '_',
                                ' ',
                                $row->request_status
                            )) }}

                        </td>

                    @endif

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

                    <td colspan="{{ $showExportFields ? 11 : 5 }}"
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