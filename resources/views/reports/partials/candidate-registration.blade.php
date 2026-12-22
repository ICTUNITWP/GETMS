@php
    $summary = $reportData['summary'];
    $rows = $reportData['rows'];
    $showExportFields = $isPdf ?? false;
@endphp

<div class="report-summary-grid">

    <div class="report-summary-card">

        <span class="muted">
            Total Registrations
        </span>

        <h2>
            {{ number_format($summary->total_registrations) }}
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
            Registered
        </span>

        <h2 style="color:#15803D;">
            {{ number_format($summary->registered_count) }}
        </h2>

    </div>

    <div class="report-summary-card">

        <span class="muted">
            Cancelled
        </span>

        <h2 style="color:#DC2626;">
            {{ number_format($summary->cancelled_count) }}
        </h2>

    </div>

</div>

<p class="muted">

    Each row represents one annual candidate registration.

    @if($showExportFields)

        Course request counts include all requests
        belonging to that registration.

    @endif

</p>

<div class="table-wrapper">

    <table>

        <thead>

            <tr>

                <th>No.</th>

                <th>Candidate Name</th>

                <th>Designation</th>

                <th>Office</th>

                @if($showExportFields)

                    <th>Training Year</th>

                    <th>Registration Date</th>

                    <th>Requested Courses</th>

                    <th>Completed Courses</th>

                    <th>Status</th>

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
                            {{ $row->name }}
                        </strong>

                        @if(
                            !$showExportFields
                            && $row->status === 'cancelled'
                        )

                            <div style="color:#DC2626;">

                                Registration Cancelled

                            </div>

                        @endif

                    </td>

                    <td>

                        {{ $row->designation }}

                        @if($row->department)

                            <div class="muted">
                                {{ $row->department }}
                            </div>

                        @endif

                    </td>

                    <td>

                        {{ $row->office_name }}

                        <div class="muted">
                            {{ $row->office_code }}
                        </div>

                    </td>

                    @if($showExportFields)

                        <td>

                            {{ $row->year }}

                        </td>

                        <td>

                            {{ \Carbon\Carbon::parse(
                                $row->created_at
                            )->format('Y-m-d') }}

                        </td>

                        <td>

                            {{ $row->requested_count }}

                        </td>

                        <td>

                            {{ $row->completed_count }}

                        </td>

                        <td>

                            <span class="report-status
                                {{ $row->status === 'registered'
                                    ? 'report-status-success'
                                    : 'report-status-danger' }}">

                                {{ ucfirst($row->status) }}

                            </span>

                        </td>

                    @endif

                    <td>

                        <a href="{{ route(
                            'applications.show',
                            $row->id
                        ) }}"
                           class="btn btn-secondary">

                            View Details

                        </a>

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="{{ $showExportFields ? 10 : 5 }}"
                        style="text-align:center;">

                        No candidate registrations
                        match the selected filters.

                    </td>

                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@include('reports.partials.pagination', [
    'paginator' => $rows
])