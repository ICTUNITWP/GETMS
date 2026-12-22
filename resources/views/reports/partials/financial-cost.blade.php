
@php

    $summary = $reportData['summary'];

    $categories = $reportData['categories'];

    $rows = $reportData['rows'];

    $snapshotMismatchCount =
        $reportData['snapshotMismatchCount'];


    /*
     * Operational summary cards.
     */

    $summaryCards = [

        [
            'Total Matching Schedules',
            $summary->total_schedules
        ],

        [
            'Non-cancelled Schedules',
            $summary->operational_count
        ],

        [
            'Cancelled Schedules',
            $summary->cancelled_count
        ],

        [
            'Finalized Schedules',
            $summary->finalized_count
        ],

        [
            'Not Finalized',
            $summary->not_finalized_count
        ],

        [
            'Actual Costs Not Entered',
            $summary->not_entered_count
        ],

        [
            'Provisional Costs',
            $summary->provisional_count
        ],

        [
            'Over Budget',
            $summary->over_budget_count
        ],

    ];


    /*
     * Chart scaling only.
     */

    $financialMax = max(

        1,

        (float) $summary->finalized_estimated_total,

        (float) $summary->finalized_actual_total

    );


    $estimatedWidth =

        (
            (float) $summary->finalized_estimated_total
            / $financialMax
        ) * 100;


    $actualWidth =

        (
            (float) $summary->finalized_actual_total
            / $financialMax
        ) * 100;


    $categoryMax = max(

        1,

        (float) ($categories->max(
            'estimated_total'
        ) ?? 0),

        (float) ($categories->max(
            'actual_total'
        ) ?? 0)

    );

@endphp


{{-- Operational Summary --}}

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

            Total Estimated Budget

        </span>

        <h2 class="report-money">

            Rs. {{ number_format(
                $summary->estimated_total,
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
                $summary->actual_total,
                2
            ) }}

        </h2>

    </div>

</div>


<div class="report-date-note">

    All amounts are displayed in LKR.

    Operational financial totals exclude
    cancelled schedules.

    Recorded actual expenditure may include
    provisional and finalized costs.

    Missing actual costs must not be interpreted
    as confirmed zero expenditure.

</div>


{{-- Snapshot Integrity Warning --}}

@if($snapshotMismatchCount > 0)

    <div class="report-financial-warning">

        <strong>
            Financial Data Integrity Warning
        </strong>

        <p>

            {{ $snapshotMismatchCount }}

            finalized schedule(s) have totals
            that differ from their stored
            financial snapshots.

            Schedule totals use the finalized
            snapshots, while category totals
            use the underlying cost records.

            Review the affected schedules
            before relying on this report.

        </p>

    </div>

@endif


{{-- Finalized Financial Performance --}}

<div class="report-financial-section">

    <h3>Finalized Financial Performance</h3>

    @if($summary->finalized_count > 0)

        <div class="report-summary-grid">

            <div class="report-summary-card">

                <span class="muted">

                    Finalized Estimated Budget

                </span>

                <h2 class="report-money">

                    Rs. {{ number_format(
                        $summary->finalized_estimated_total,
                        2
                    ) }}

                </h2>

            </div>


            <div class="report-summary-card">

                <span class="muted">

                    Finalized Actual Expenditure

                </span>

                <h2 class="report-money">

                    Rs. {{ number_format(
                        $summary->finalized_actual_total,
                        2
                    ) }}

                </h2>

            </div>


            <div class="report-summary-card">

                <span class="muted">

                    Finalized Net Variance

                </span>

                <h2 class="report-money"
                    style="color:{{
                        $summary->finalized_variance > 0
                            ? '#DC2626'
                            : (
                                $summary->finalized_variance < 0
                                    ? '#15803D'
                                    : '#087E8B'
                            )
                    }};">

                    Rs. {{ number_format(
                        $summary->finalized_variance,
                        2
                    ) }}

                </h2>

                <span class="muted">

                    {{ $summary->finalized_variance > 0

                        ? 'Net Over Budget'

                        : (
                            $summary->finalized_variance < 0

                                ? 'Net Under Budget'

                                : 'On Budget'
                        )
                    }}

                </span>

            </div>

        </div>


        {{-- Finalized Budget Chart --}}

        <div class="report-financial-chart">

            <div class="report-financial-bar-label">

                <span>Estimated Budget</span>

                <strong>

                    Rs. {{ number_format(
                        $summary->finalized_estimated_total,
                        2
                    ) }}

                </strong>

            </div>

            <div class="report-financial-track">

                <div style="
                    width:{{ $estimatedWidth }}%;
                    background:#087E8B;
                "></div>

            </div>


            <div class="report-financial-bar-label">

                <span>Actual Expenditure</span>

                <strong>

                    Rs. {{ number_format(
                        $summary->finalized_actual_total,
                        2
                    ) }}

                </strong>

            </div>

            <div class="report-financial-track">

                <div style="
                    width:{{ $actualWidth }}%;
                    background:{{
                        $summary->finalized_variance > 0
                            ? '#DC2626'
                            : '#64748B'
                    }};
                "></div>

            </div>

        </div>


        <div class="report-budget-outcomes">

            <span class="report-status
                report-status-success">

                Under Budget:

                {{ $summary->finalized_under_budget_count }}

            </span>


            <span class="report-status
                report-status-danger">

                Over Budget:

                {{ $summary->finalized_over_budget_count }}

            </span>


            <span class="report-status
                report-status-neutral">

                On Budget:

                {{ $summary->finalized_on_budget_count }}

            </span>

        </div>

    @else

        <p class="muted">

            No finalized financial records
            match the selected filters.

            Confirmed budget variance is
            not available.

        </p>

    @endif

</div>


{{-- Schedule-wise Financial Records --}}

@php
    $showExportFields = $isPdf ?? false;
@endphp

<div class="report-financial-section">

    <h3>Schedule-wise Financial Records</h3>

    <p class="muted">

        Each row represents one course schedule.

        Finalized totals use stored financial
        snapshots. Other amounts are provisional.

        Cancelled schedules remain visible
        for historical reporting.

    </p>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No.</th>

                    <th>Course / Schedule</th>

                    <th>Year</th>

                    <th>Training Dates</th>

                    @if($showExportFields)

                        <th>Estimated (LKR)</th>

                        <th>Actual (LKR)</th>

                    @endif

                    <th>Variance (LKR)</th>

                    @if($showExportFields)

                        <th>Financial Status</th>

                        <th>Schedule Status</th>

                    @endif

                    <th>Actions</th>

                </tr>

            </thead>

            <tbody>

                @forelse($rows as $row)

                    @php

                        $financialClass = match (
                            $row->financial_status
                        ) {
                            'finalized' =>
                                'report-status-success',

                            'provisional' =>
                                'report-status-warning',

                            default =>
                                'report-status-neutral',
                        };

                        $financialLabel = match (
                            $row->financial_status
                        ) {
                            'finalized' => 'Finalized',

                            'provisional' => 'Provisional',

                            default => 'Not Entered',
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
                                {{ $row->schedule_code }}
                            </div>

                            <div class="muted">
                                {{ $row->venue }}
                            </div>

                            @if(
                                !$showExportFields
                                && $row->schedule_status === 'cancelled'
                            )

                                <div style="color:#DC2626;">

                                    Cancelled — Excluded from
                                    operational totals

                                </div>

                            @endif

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

                            <td class="report-financial-amount">

                                {{ number_format(
                                    $row->estimated_total,
                                    2
                                ) }}

                            </td>

                            <td class="report-financial-amount">

                                @if($row->financial_status === 'not_entered')

                                    <span class="muted">
                                        Not Entered
                                    </span>

                                @else

                                    {{ number_format(
                                        $row->actual_total,
                                        2
                                    ) }}

                                @endif

                            </td>

                        @endif

                        <td class="report-financial-amount">

                            @if($row->variance === null)

                                <span class="muted">
                                    N/A
                                </span>

                            @else

                                <strong style="color:{{
                                    $row->budget_status === 'over_budget'
                                        ? '#DC2626'
                                        : (
                                            $row->financial_status === 'finalized'
                                            && $row->budget_status === 'below_budget'
                                                ? '#15803D'
                                                : '#475569'
                                        )
                                }};">

                                    {{ number_format(
                                        $row->variance,
                                        2
                                    ) }}

                                </strong>

                                <div class="muted">

                                    @if($row->budget_status === 'over_budget')

                                        Over Budget

                                    @elseif($row->budget_status === 'below_budget')

                                        {{ $row->financial_status === 'finalized'
                                            ? 'Under Budget'
                                            : 'Provisionally Below Budget' }}

                                    @else

                                        {{ $row->financial_status === 'finalized'
                                            ? 'On Budget'
                                            : 'Provisionally On Budget' }}

                                    @endif

                                </div>

                            @endif

                        </td>

                        @if($showExportFields)

                            <td>

                                <span class="report-status {{ $financialClass }}">

                                    {{ $financialLabel }}

                                </span>

                                @if($row->finalized_at)

                                    <div class="muted">

                                        {{ \Carbon\Carbon::parse(
                                            $row->finalized_at,
                                            config('app.timezone')
                                        )->timezone(
                                            'Asia/Colombo'
                                        )->format('Y-m-d H:i') }}

                                    </div>

                                    <div class="muted">

                                        By: {{ $row->finalized_by_name }}

                                    </div>

                                @endif

                            </td>

                            <td>

                                <span class="report-status
                                    {{ $row->schedule_status === 'cancelled'
                                        ? 'report-status-danger'
                                        : (
                                            $row->schedule_status === 'completed'
                                                ? 'report-status-success'
                                                : 'report-status-neutral'
                                        )
                                    }}">

                                    {{ ucfirst($row->schedule_status) }}

                                </span>

                                @if($row->schedule_status === 'cancelled')

                                    <div class="muted">

                                        Excluded from
                                        operational totals

                                    </div>

                                @endif

                            </td>

                        @endif

                        <td>

                            <a href="{{ route(
                                'costs.show',
                                $row->schedule_id
                            ) }}"
                               class="btn btn-secondary">

                                View Costs

                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="{{ $showExportFields ? 10 : 6 }}"
                            style="text-align:center;">

                            No financial records match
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

</div>


{{-- Category-wise Expenditure --}}

<div class="report-financial-section">

    <h3>Category-wise Expenditure</h3>

    <p class="muted">

        Category totals include all matching
        non-cancelled schedules, not only the
        current report page.

        Amounts are calculated from the
        underlying estimated and actual
        cost records.

        Provisional category variances do not
        represent confirmed savings.

    </p>


    @if($categories->isNotEmpty())

        <div class="report-financial-legend">

            <span>

                <i style="background:#087E8B;"></i>

                Estimated

            </span>

            <span>

                <i style="background:#64748B;"></i>

                Actual

            </span>

        </div>


        @foreach($categories as $category)

            <div class="report-category-chart">

                <strong>

                    {{ $category->name }}

                </strong>


                <div class="report-financial-bar-label">

                    <span>Estimated</span>

                    <span>

                        Rs. {{ number_format(
                            $category->estimated_total,
                            2
                        ) }}

                    </span>

                </div>

                <div class="report-financial-track">

                    <div style="
                        width:{{
                            (
                                (float) $category->estimated_total
                                / $categoryMax
                            ) * 100
                        }}%;
                        background:#087E8B;
                    "></div>

                </div>


                <div class="report-financial-bar-label">

                    <span>Actual</span>

                    <span>

                        @if($category->actual_count > 0)

                            Rs. {{ number_format(
                                $category->actual_total,
                                2
                            ) }}

                        @else

                            Not Entered

                        @endif

                    </span>

                </div>

                <div class="report-financial-track">

                    <div style="
                        width:{{
                            (
                                (float) $category->actual_total
                                / $categoryMax
                            ) * 100
                        }}%;
                        background:#64748B;
                    "></div>

                </div>

            </div>

        @endforeach

    @endif


    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>Category</th>

                    <th>Estimated (LKR)</th>

                    <th>Recorded Actual (LKR)</th>

                    <th>Recorded Variance (LKR)</th>

                    <th>Estimated Records</th>

                    <th>Actual Records</th>

                </tr>

            </thead>


            <tbody>

                @forelse($categories as $category)

                    <tr>

                        <td>

                            <strong>

                                {{ $category->name }}

                            </strong>


                            @if($category->is_custom)

                                <div class="muted">

                                    Custom Category

                                </div>

                            @endif


                            @if(!$category->active)

                                <div class="muted">

                                    Inactive Category

                                </div>

                            @endif

                        </td>


                        <td class="report-financial-amount">

                            {{ number_format(
                                $category->estimated_total,
                                2
                            ) }}

                        </td>


                        <td class="report-financial-amount">

                            {{ $category->actual_count > 0

                                ? number_format(
                                    $category->actual_total,
                                    2
                                )

                                : 'Not Entered'
                            }}

                        </td>


                        <td class="report-financial-amount">

                            {{ $category->variance !== null

                                ? number_format(
                                    $category->variance,
                                    2
                                )

                                : 'N/A'
                            }}

                        </td>


                        <td>

                            {{ $category->estimated_count }}

                        </td>


                        <td>

                            {{ $category->actual_count }}

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6"
                            style="text-align:center;">

                            No expenditure categories
                            match the selected filters.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>
