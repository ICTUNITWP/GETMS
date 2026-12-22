@php
    $summary = $reportData['summary'];
    $statusCounts = $reportData['statusCounts'];
    $rows = $reportData['rows'];
    $enrollmentHistory = $reportData['enrollmentHistory'];
    $showExportFields = $isPdf ?? false;
@endphp

<div class="report-summary-grid">

    <div class="report-summary-card">
        <span class="muted">Total Course Requests</span>
        <h2>{{ number_format($summary->total_requests) }}</h2>
    </div>

    <div class="report-summary-card">
        <span class="muted">Unique Candidates</span>
        <h2>{{ number_format($summary->unique_candidates) }}</h2>
    </div>

    @foreach($report['statuses'] as $value => $label)
        <div class="report-summary-card">
            <span class="muted">{{ $label }}</span>
            <h2>
                {{ number_format($statusCounts->get($value, 0)) }}
            </h2>
        </div>
    @endforeach

</div>

<p class="muted">
    Each row represents one requested course.
    The status filter applies to the current course request status.
</p>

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

                <th>Requested Course</th>

                @if($showExportFields)
                    <th>Request Date</th>
                @endif

                <th>Current Status</th>

                @if($showExportFields)
                    <th>Enrollment History</th>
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
                        <strong>{{ $row->candidate_name }}</strong>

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

                        <td>{{ $row->office_name }}</td>

                        <td>{{ $row->year }}</td>

                    @endif

                    <td>
                        <strong>{{ $row->course_name }}</strong>

                        <div class="muted">
                            {{ $row->course_code }}
                        </div>
                    </td>

                    @if($showExportFields)

                        <td>
                            {{ \Carbon\Carbon::parse(
                                $row->requested_at
                            )->format('Y-m-d') }}
                        </td>

                    @endif

                    <td>

                        @php
                            $statusClass = match ($row->request_status) {
                                'completed' =>
                                    'report-status-success',

                                'absent', 'cancelled' =>
                                    'report-status-danger',

                                'pending_enrollment', 'pool' =>
                                    'report-status-warning',

                                default =>
                                    'report-status-neutral',
                            };
                        @endphp

                        <span class="report-status {{ $statusClass }}">

                            {{ $report['statuses'][$row->request_status]
                                ?? ucfirst(str_replace(
                                    '_',
                                    ' ',
                                    $row->request_status
                                )) }}

                        </span>

                    </td>

                    @if($showExportFields)

                        <td>

                            @php
                                $history = $enrollmentHistory->get(
                                    $row->request_id,
                                    collect()
                                );
                            @endphp

                            @if($history->isNotEmpty())

                                <details open>

                                    <summary class="report-history-toggle">
                                        {{ $history->count() }} Enrollment(s)
                                    </summary>

                                    @foreach($history as $item)

                                        <div class="report-history-item">

                                            <strong>
                                                {{ $item->schedule_code }}
                                            </strong>

                                            <div class="muted">
                                                {{ $item->start_date }}
                                                -
                                                {{ $item->end_date }}
                                            </div>

                                            <div>
                                                Enrollment:
                                                {{ ucfirst($item->status) }}
                                            </div>

                                            <div class="muted">
                                                Schedule:
                                                {{ ucfirst($item->schedule_status) }}
                                            </div>

                                            <div class="muted">
                                                Enrolled:
                                                {{ \Carbon\Carbon::parse(
                                                    $item->enrolled_at
                                                )->format('Y-m-d') }}
                                            </div>

                                        </div>

                                    @endforeach

                                </details>

                            @else

                                <span class="muted">
                                    No enrollment history
                                </span>

                            @endif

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
                    <td colspan="{{ $showExportFields ? 9 : 5 }}"
                        style="text-align:center;">

                        No training history matches the selected filters.

                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@include('reports.partials.pagination', [
    'paginator' => $rows
])