
@php

    $summary = $reportData['summary'];

    $statusCounts = $reportData['statusCounts'];

    $rows = $reportData['rows'];

    $enrollmentHistory =
        $reportData['enrollmentHistory'];

@endphp


{{-- Summary Statistics --}}

<div class="report-summary-grid">

    <div class="report-summary-card">

        <span class="muted">

            Eligible Course Requests

        </span>

        <h2>

            {{ number_format(
                $summary->total_requests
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

            Annual Registrations

        </span>

        <h2>

            {{ number_format(
                $summary->total_registrations
            ) }}

        </h2>

    </div>


    <div class="report-summary-card">

        <span class="muted">

            Represented Course Offerings

        </span>

        <h2>

            {{ number_format(
                $summary->total_offerings
            ) }}

        </h2>

    </div>


    <div class="report-summary-card">

        <span class="muted">

            Pending Enrollment

        </span>

        <h2 style="color:#B45309;">

            {{ number_format(
                $statusCounts->get(
                    'pending_enrollment',
                    0
                )
            ) }}

        </h2>

    </div>


    <div class="report-summary-card">

        <span class="muted">

            Pool Requests

        </span>

        <h2 style="color:#087E8B;">

            {{ number_format(
                $statusCounts->get('pool', 0)
            ) }}

        </h2>

    </div>

</div>


<div class="report-date-note">

    <strong>Candidate Pool Rules:</strong>

    Only pending enrollment and pool requests
    belonging to registered candidates in
    current or future training years are included.

    Previous training years are excluded.

    Availability of a suitable schedule is
    checked separately during enrollment.

</div>


<p class="muted">

    Each row represents one eligible course request.

    Candidates requesting multiple courses
    may appear in multiple rows.

</p>


{{-- Candidate Pool Table --}}

<div class="table-wrapper">

    <table>

        <thead>

            <tr>

                <th>No.</th>

                <th>Candidate</th>

                <th>Office</th>

                <th>Training Year</th>

                <th>Requested Course</th>

                <th>Request Date</th>

                <th>Status</th>

                <th>Previous Enrollments</th>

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

                    </td>


                    <td>

                        {{ $row->office_name }}

                        <div class="muted">

                            {{ $row->office_code }}

                        </div>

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

                        {{ \Carbon\Carbon::parse(
                            $row->requested_at
                        )->format('Y-m-d') }}

                    </td>


                    <td>

                        <span class="report-status
                            report-status-warning">

                            {{ $report['statuses'][
                                $row->request_status
                            ] ?? ucfirst(
                                $row->request_status
                            ) }}

                        </span>

                    </td>


                    <td>

                        @php

                            $history =
                                $enrollmentHistory->get(
                                    $row->request_id,
                                    collect()
                                );

                        @endphp


                        @if($history->isNotEmpty())

                            <details @if($isPdf ?? false) open @endif>

                                <summary
                                    class="report-history-toggle">

                                    {{ $history->count() }}

                                    Enrollment(s)

                                </summary>


                                @foreach($history as $item)

                                    <div
                                        class="report-history-item">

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

                                            {{ ucfirst(
                                                $item->status
                                            ) }}

                                        </div>


                                        <div class="muted">

                                            Schedule:

                                            {{ ucfirst(
                                                $item->schedule_status
                                            ) }}

                                        </div>


                                        @if($item->status_reason)

                                            <div class="muted">

                                                Reason:

                                                {{ $item->status_reason }}

                                            </div>

                                        @endif

                                    </div>

                                @endforeach

                            </details>

                        @else

                            <span class="muted">

                                No previous enrollment

                            </span>

                        @endif

                    </td>


                    <td>

                        <a href="{{ route(
                            'enrollment.show',
                            $row->registration_id
                        ) }}"

                           class="btn btn-secondary">

                            View Enrollment

                        </a>

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="9"
                        style="text-align:center;">

                        No eligible course requests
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
