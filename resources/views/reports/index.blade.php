
@extends('scheduling.layout')

@section('title', 'Reports Management')

@section('content')

<style>

    .report-page-header {

        margin-bottom: 24px;

    }

    .report-page-header h1 {

        color: #0F4C5C;

        margin-bottom: 8px;

    }

    .report-section-header {

        display: flex;

        align-items: center;

        justify-content: space-between;

        gap: 16px;

        flex-wrap: wrap;

        margin-bottom: 20px;

    }

    .report-section-header h2 {

        margin: 0;

        color: #0F4C5C;

    }

    .report-filter-count {

        background: #E7F5F4;

        color: #087E8B;

        padding: 8px 12px;

        border-radius: 20px;

        font-size: 13px;

        font-weight: 600;

    }

    .report-filter-grid {

        display: grid;

        grid-template-columns:
            repeat(auto-fit, minmax(220px, 1fr));

        gap: 20px;

    }

    .report-grid {

        display: grid;

        grid-template-columns:
            repeat(auto-fit, minmax(240px, 1fr));

        gap: 18px;

        margin-top: 20px;

    }

    .report-type-card {

        display: flex;

        flex-direction: column;

        background: #FFFFFF;

        border: 1px solid #E2E8F0;

        border-radius: 10px;

        padding: 22px;

        transition:
            border-color 0.2s,
            box-shadow 0.2s;

    }

    .report-type-card:hover {

        border-color: #087E8B;

        box-shadow:
            0 3px 12px rgba(15, 76, 92, 0.08);

    }

    .report-type-card.selected {

        border: 2px solid #087E8B;

        background: #E7F5F4;

    }

    .report-type-number {

        display: inline-flex;

        align-items: center;

        justify-content: center;

        width: 40px;

        height: 40px;

        background: #0F4C5C;

        color: #FFFFFF;

        border-radius: 8px;

        font-weight: 600;

        margin-bottom: 15px;

    }

    .report-type-card h3 {

        color: #0F4C5C;

        margin: 0 0 10px;

        font-size: 17px;

    }

    .report-type-card p {

        color: #64748B;

        font-size: 14px;

        line-height: 1.6;

        flex-grow: 1;

    }

    .report-availability {

        color: #64748B;

        font-size: 12px;

        margin-bottom: 15px;

    }

    .report-actions {

        display: flex;

        align-items: center;

        flex-wrap: wrap;

        gap: 10px;

        margin-top: 20px;

    }

    .report-date-note {

        background: #F6F9FB;

        color: #64748B;

        padding: 12px;

        border-radius: 6px;

        font-size: 13px;

        margin-top: 20px;

    }

    .report-preview-empty {

        text-align: center;

        padding: 45px 20px;

        background: #F6F9FB;

        border: 1px dashed #CBD5E1;

        border-radius: 8px;

    }

    .report-preview-empty h3 {

        color: #0F4C5C;

        margin-top: 0;

    }

    .report-disabled {

        background: #CBD5E1;

        color: #64748B;

        cursor: not-allowed;

    }

    .report-filter-summary {

        display: flex;

        flex-wrap: wrap;

        gap: 8px;

        margin-bottom: 20px;

    }

    .report-filter-item {

        background: #F6F9FB;

        border: 1px solid #E2E8F0;

        color: #334155;

        padding: 8px 12px;

        border-radius: 6px;

        font-size: 13px;

    }


    .report-summary-grid {

        display: grid;

        grid-template-columns:
            repeat(auto-fit, minmax(170px, 1fr));

        gap: 15px;

        margin: 20px 0;

    }

    .report-summary-card {

        background: #F6F9FB;

        border: 1px solid #E2E8F0;

        border-top: 3px solid #087E8B;

        border-radius: 8px;

        padding: 18px;

    }

    .report-summary-card h2 {

        color: #0F4C5C;

        margin: 10px 0 0;

    }

    .report-status {

        display: inline-block;

        padding: 6px 10px;

        border-radius: 6px;

        font-size: 12px;

        font-weight: 600;

        white-space: nowrap;

    }

    .report-status-success {

        background: #DCFCE7;

        color: #15803D;

    }

    .report-status-danger {

        background: #FEE2E2;

        color: #B91C1C;

    }

    .report-status-warning {

        background: #FEF3C7;

        color: #B45309;

    }

    .report-status-neutral {

        background: #E7F5F4;

        color: #0F4C5C;

    }

    .report-history-toggle {

        color: #087E8B;

        cursor: pointer;

        font-weight: 600;

    }

    .report-history-item {

        min-width: 180px;

        margin-top: 10px;

        padding: 12px;

        background: #F6F9FB;

        border: 1px solid #E2E8F0;

        border-left: 3px solid #087E8B;

        border-radius: 6px;

        font-size: 13px;

        line-height: 1.7;

    }

    .report-pagination {

        display: flex;

        align-items: center;

        justify-content: space-between;

        flex-wrap: wrap;

        gap: 15px;

        margin-top: 20px;

    }

    .report-pagination-actions {

        display: flex;

        align-items: center;

        flex-wrap: wrap;

        gap: 12px;

    }

    .report-pagination button:disabled {

        background: #E2E8F0;

        color: #94A3B8;

        cursor: not-allowed;

    }


    .report-attendance-chart {

        background: #F6F9FB;

        border: 1px solid #E2E8F0;

        border-radius: 8px;

        padding: 20px;

        margin: 20px 0;

    }

    .report-attendance-chart h3 {

        color: #0F4C5C;

        margin: 0 0 16px;

    }

    .report-attendance-track {

        display: flex;

        width: 100%;

        height: 16px;

        background: #E2E8F0;

        border-radius: 20px;

        overflow: hidden;

    }

    .report-attendance-legend {

        display: flex;

        justify-content: space-between;

        flex-wrap: wrap;

        gap: 10px;

        margin-top: 12px;

        font-size: 13px;

        font-weight: 600;

    }

    .report-day-track {

        width: 120px;

        height: 8px;

        background: #E2E8F0;

        border-radius: 10px;

        overflow: hidden;

        margin: 8px 0;

    }

    .report-day-track > div {

        height: 100%;

    }

    .report-outcomes {

        display: flex;

        flex-direction: column;

        gap: 5px;

        min-width: 120px;

        font-size: 13px;

    }


    /* Financial & Cost Report */

    .report-money {

        font-size: clamp(17px, 2vw, 24px) !important;

        overflow-wrap: anywhere;

        font-variant-numeric: tabular-nums;

    }

    .report-financial-section {

        margin-top: 28px;

        padding-top: 20px;

        border-top: 1px solid #E2E8F0;

    }

    .report-financial-section h3 {

        color: #0F4C5C;

        margin: 0 0 16px;

        font-size: 18px;

    }

    .report-financial-chart {

        background: #F6F9FB;

        border: 1px solid #E2E8F0;

        border-radius: 8px;

        padding: 20px;

        margin: 20px 0;

    }

    .report-financial-bar-label {

        display: flex;

        justify-content: space-between;

        align-items: center;

        flex-wrap: wrap;

        gap: 8px;

        font-size: 13px;

        margin-top: 12px;

        margin-bottom: 6px;

        color: #475569;

    }

    .report-financial-track {

        width: 100%;

        height: 14px;

        background: #E2E8F0;

        border-radius: 6px;

        overflow: hidden;

    }

    .report-financial-track > div {

        height: 100%;

        border-radius: 6px;

    }

    .report-budget-outcomes {

        display: flex;

        flex-wrap: wrap;

        gap: 12px;

        margin: 16px 0;

    }

    .report-financial-amount {

        text-align: right;

        font-variant-numeric: tabular-nums;

        white-space: nowrap;

    }

    .report-financial-warning {

        background: #FFF7ED;

        border: 1px solid #FDBA74;

        color: #9A3412;

        border-radius: 8px;

        padding: 16px;

        margin: 16px 0;

        font-size: 14px;

    }

    .report-financial-warning p {

        margin: 8px 0 0;

        line-height: 1.6;

    }

    .report-financial-legend {

        display: flex;

        flex-wrap: wrap;

        gap: 20px;

        margin: 16px 0;

    }

    .report-financial-legend span {

        display: inline-flex;

        align-items: center;

        gap: 8px;

        font-size: 13px;

        color: #475569;

    }

    .report-financial-legend i {

        display: inline-block;

        width: 12px;

        height: 12px;

        border-radius: 3px;

    }

    .report-category-chart {

        padding: 16px;

        margin-bottom: 12px;

        border: 1px solid #E2E8F0;

        border-radius: 8px;

        background: #FFFFFF;

    }

    .report-category-chart strong {

        color: #0F4C5C;

    }


    /* Annual Summary & Office-wise Reports */

    .report-drilldown-actions {

        display: flex;

        flex-direction: column;

        align-items: flex-start;

        gap: 8px;

        min-width: 120px;

    }

    .report-drilldown-actions .btn {

        font-size: 12px;

        white-space: nowrap;

    }

    .report-annual-year {

        border: 1px solid #E2E8F0;

        border-radius: 10px;

        padding: 22px;

        margin: 24px 0;

        background: #FFFFFF;

    }

    .report-annual-header {

        display: flex;

        justify-content: space-between;

        align-items: center;

        flex-wrap: wrap;

        gap: 16px;

        padding-bottom: 18px;

        border-bottom: 2px solid #087E8B;

    }

    .report-annual-header h2 {

        color: #0F4C5C;

        font-size: 24px;

        margin: 0 0 6px;

    }

    .report-annual-section {

        margin-top: 24px;

        padding-top: 18px;

        border-top: 1px solid #E2E8F0;

    }

    .report-annual-section h3 {

        color: #0F4C5C;

        font-size: 18px;

        margin: 0 0 16px;

    }

    .report-annual-section h4 {

        color: #0F4C5C;

        font-size: 15px;

        margin: 0 0 12px;

    }

    .report-annual-two-column {

        display: grid;

        grid-template-columns: repeat(
            2,
            minmax(0, 1fr)
        );

        gap: 18px;

        margin: 20px 0;

    }

    .report-annual-subcard {

        border: 1px solid #E2E8F0;

        border-radius: 8px;

        padding: 16px;

        min-width: 0;

    }

    .report-annual-variance {

        border-top: 1px solid #E2E8F0;

        margin-top: 20px;

        padding-top: 18px;

    }

    .report-annual-variance h2 {

        margin: 8px 0;

        overflow-wrap: anywhere;

    }

    .report-annual-links {

        display: flex;

        flex-wrap: wrap;

        gap: 10px;

    }

    @media (max-width: 768px) {

        .report-annual-two-column {

            grid-template-columns: 1fr;

        }

        .report-annual-year {

            padding: 14px;

        }

        .report-annual-header h2 {

            font-size: 20px;

        }

    }

</style>


{{-- Page Header --}}

<div class="report-page-header">

    <h1>Reports Management</h1>

    <p class="muted">

        Generate, review and export training management reports.

    </p>

</div>


{{-- Report Type Selection --}}

<div class="card">

    <div class="report-section-header">

        <div>

            <h2>Available Report Types</h2>

            <p class="muted">

                Select a report to configure its filters.

            </p>

        </div>

        <span class="report-filter-count">

            {{ count($reportTypes) }} Report Types

        </span>

    </div>


    <div class="report-grid">

        @foreach($reportTypes as $key => $item)

            <div class="report-type-card
                {{ $selectedReport === $key
                    ? 'selected'
                    : '' }}">

                <div class="report-type-number">

                    {{ str_pad(
                        $loop->iteration,
                        2,
                        '0',
                        STR_PAD_LEFT
                    ) }}

                </div>


                <h3>{{ $item['title'] }}</h3>


                <p>{{ $item['description'] }}</p>


                <div class="report-availability">

                    @if($item['available'])

                        Available

                    @else

                        Report generation pending
                        — Phase {{ $item['phase'] }}

                    @endif

                </div>


                @if($selectedReport === $key)

                    <span style="
                        color:#087E8B;
                        font-weight:600;
                        padding:12px 0;
                    ">

                        Selected Report

                    </span>

                @else

                    <a href="{{ route('reports.index', [
                        'report' => $key
                    ]) }}"

                       class="btn">

                        Select Report

                    </a>

                @endif

            </div>

        @endforeach

    </div>

</div>


{{-- Selected Report --}}

<div class="card">

    <span class="muted">

        Selected Report

    </span>

    <h2 style="color:#0F4C5C;">

        {{ $report['title'] }}

    </h2>

    <p class="muted">

        {{ $report['description'] }}

    </p>

</div>


{{-- Shared Filters --}}

@include('reports.partials.filters')


{{-- Report Preview --}}

<div class="card">

    <div class="report-section-header">

        <div>

            <h2>Report Preview</h2>

            <p class="muted">

                Review report information before exporting.

            </p>

        </div>

    </div>


    {{-- Applied Filter Summary --}}

    <div class="report-filter-summary">

        @if($filters['year'])

            <span class="report-filter-item">

                Year:

                {{ $years->firstWhere(
                    'id',
                    $filters['year']
                )?->year }}

            </span>

        @endif


        @if($filters['course'])

            <span class="report-filter-item">

                Course:

                {{ $courses->firstWhere(
                    'id',
                    $filters['course']
                )?->name }}

            </span>

        @endif


        @if($filters['office'])

            <span class="report-filter-item">

                Office:

                {{ $offices->firstWhere(
                    'id',
                    $filters['office']
                )?->name }}

            </span>

        @endif


        @if($filters['status'])

            <span class="report-filter-item">

                Status:

                {{ $report['statuses'][$filters['status']]
                    ?? $filters['status'] }}

            </span>

        @endif


        @if($filters['date_from'])

            <span class="report-filter-item">

                From: {{ $filters['date_from'] }}

            </span>

        @endif


        @if($filters['date_to'])

            <span class="report-filter-item">

                To: {{ $filters['date_to'] }}

            </span>

        @endif


        @if($activeFilterCount === 0)

            <span class="report-filter-item">

                No filters applied

            </span>

        @endif

    </div>

    @if(
        $report['available'] &&
        $reportData !== null
    )

        @if($selectedReport === 'candidate-registration')

            @include(
                'reports.partials.candidate-registration'
            )

        @elseif($selectedReport === 'candidate-history')

            @include(
                'reports.partials.candidate-history'
            )

        @elseif($selectedReport === 'course-enrollment')

            @include(
                'reports.partials.course-enrollment'
            )


        @elseif($selectedReport === 'candidate-pool')

            @include(
                'reports.partials.candidate-pool'
            )

        @elseif($selectedReport === 'attendance')

            @include(
                'reports.partials.attendance'
            )


        @elseif($selectedReport === 'course-completion')

            @include(
                'reports.partials.course-completion'
            )


@elseif($selectedReport === 'financial-cost')

    @include(
        'reports.partials.financial-cost'
    )

    @elseif($selectedReport === 'office-wise')

        @include(
            'reports.partials.office-wise'
        )

    @elseif($selectedReport === 'annual-summary')

        @include(
            'reports.partials.annual-summary'
        )

    @endif


        <div class="report-actions">

            <form method="POST"
                action="{{ route('reports.export.pdf') }}"
                style="display:inline-block; margin:0;">

                @csrf

                <input type="hidden"
                    name="report"
                    value="{{ $selectedReport }}">

                @foreach($filters as $key => $value)

                    @if($value !== null && $value !== '')

                        <input type="hidden"
                            name="{{ $key }}"
                            value="{{ $value }}">

                    @endif

                @endforeach

                <button type="submit"
                        class="btn btn-primary">

                    Export PDF

                </button>

            </form>


            <form method="POST"
                action="{{ route('reports.export.excel') }}"
                style="display:inline-block; margin:0;">

                @csrf

                <input type="hidden"
                    name="report"
                    value="{{ $selectedReport }}">

                @foreach($filters as $key => $value)

                    @if($value !== null && $value !== '')

                        <input type="hidden"
                            name="{{ $key }}"
                            value="{{ $value }}">

                    @endif

                @endforeach

                <button type="submit"
                        class="btn btn-primary">

                    Export Excel

                </button>

            </form>

        </div>


        <p class="muted">

            PDF and Excel exports include all records matching
            the applied filters, subject to the export size limit.

            Export operations are audited and restricted
            to authorized PTR Officers.

        </p>

    @else

        <div class="report-preview-empty">

            <h3>

                Report Preview Not Yet Available

            </h3>

            <p class="muted">

                Report data generation will be
                implemented in Phase
                {{ $report['phase'] }}.

            </p>

        </div>


        <div class="report-actions">

            <button type="button"
                    class="report-disabled"
                    disabled>

                Generate Preview

            </button>

            <button type="button"
                    class="report-disabled"
                    disabled>

                Export PDF

            </button>

            <button type="button"
                    class="report-disabled"
                    disabled>

                Export Excel

            </button>

        </div>

    @endif


</div>

@endsection
