
@extends('scheduling.layout')

@section('title', 'Cost Management')

@section('content')

<style>

    .cost-summary {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .cost-summary-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 20px;
    }

    .cost-summary-card h2 {
        margin: 12px 0 0;
        font-size: 23px;
        overflow-wrap: anywhere;
    }

    .cost-summary-label {
        font-size: 13px;
        color: #64748B;
        font-weight: 600;
    }

    .cost-filters {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(180px, 1fr));
        gap: 15px;
        align-items: end;
    }

    .cost-filters label {
        display: block;
        margin-bottom: 7px;
        font-weight: 600;
    }

    .cost-filters input,
    .cost-filters select {
        width: 100%;
        box-sizing: border-box;
    }

    .cost-status {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .cost-finalized {
        background: #DCFCE7;
        color: #166534;
    }

    .cost-pending {
        background: #FEF3C7;
        color: #92400E;
    }

    .cost-not-entered {
        background: #F1F5F9;
        color: #475569;
    }

    .cost-over-budget {
        color: #DC2626;
        font-weight: 600;
    }

    .cost-under-budget {
        color: #15803D;
        font-weight: 600;
    }

    .cost-neutral {
        color: #64748B;
    }

    .cost-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 20px;
    }

    .cost-pagination-actions {
        display: flex;
        gap: 10px;
    }

    .cost-note {
        background: #F1F5F9;
        color: #475569;
        border-radius: 8px;
        padding: 14px;
        margin-bottom: 20px;
        font-size: 13px;
    }

</style>


<h1>Cost Management</h1>

<p class="muted">

    Monitor estimated budgets, recorded actual
    expenditure and financial finalization.

</p>


{{-- Financial Summary --}}

<div class="cost-summary">

    <div class="cost-summary-card">

        <span class="cost-summary-label">
            Total Schedules
        </span>

        <h2 style="color:#0F4C5C;">

            {{ $summary->total_schedules }}

        </h2>

    </div>


    <div class="cost-summary-card">

        <span class="cost-summary-label">
            Estimated Costs
        </span>

        <h2 style="color:#087E8B;">

            Rs. {{ number_format(
                $summary->estimated_total,
                2
            ) }}

        </h2>

    </div>


    <div class="cost-summary-card">

        <span class="cost-summary-label">
            Recorded Actual Costs
        </span>

        <h2 style="color:#0F4C5C;">

            Rs. {{ number_format(
                $summary->actual_total,
                2
            ) }}

        </h2>

    </div>


    <div class="cost-summary-card">

        <span class="cost-summary-label">
            Recorded Cost Variance
        </span>

        <h2 class="{{
            $summary->variance > 0
                ? 'cost-over-budget'
                : 'cost-neutral'
        }}">

            {{ $summary->variance > 0 ? '+' : '' }}

            Rs. {{ number_format(
                $summary->variance,
                2
            ) }}

        </h2>

    </div>


    <div class="cost-summary-card">

        <span class="cost-summary-label">
            Finalized Schedules
        </span>

        <h2 style="color:#16A34A;">

            {{ $summary->finalized_count }}

        </h2>

    </div>


    <div class="cost-summary-card">

        <span class="cost-summary-label">
            Not Finalized
        </span>

        <h2 style="color:#D97706;">

            {{ $summary->pending_count }}

        </h2>

    </div>

    <div class="cost-summary-card">

        <span class="cost-summary-label">

            Over Budget Schedules

        </span>

        <h2 style="color:#DC2626;">

            {{ $summary->over_budget_count }}

        </h2>

    </div>


    <div class="cost-summary-card">

        <span class="cost-summary-label">

            Finalized Under Budget

        </span>

        <h2 style="color:#15803D;">

            {{ $summary->finalized_under_budget_count }}

        </h2>

    </div>

</div>


<div class="cost-note">

    Financial totals reflect the selected filters.

    {{ $summary->not_entered_count }}
    unfinalized schedule(s) have no actual cost
    records.

    Recorded variance is provisional until
    costs are finalized.

</div>


{{-- Finalized Financial Performance --}}

<div class="card">

    <h2>Finalized Financial Performance</h2>

    <p class="muted">

        Confirmed financial totals from
        finalized schedules only.

    </p>


    <div class="cost-summary"
         style="margin-bottom:0;">

        <div class="cost-summary-card">

            <span class="cost-summary-label">

                Finalized Estimated Total

            </span>

            <h2 style="color:#087E8B;">

                Rs. {{ number_format(
                    $summary->finalized_estimated_total,
                    2
                ) }}

            </h2>

        </div>


        <div class="cost-summary-card">

            <span class="cost-summary-label">

                Finalized Actual Total

            </span>

            <h2 style="color:#0F4C5C;">

                Rs. {{ number_format(
                    $summary->finalized_actual_total,
                    2
                ) }}

            </h2>

        </div>


        <div class="cost-summary-card">

            <span class="cost-summary-label">

                Finalized Cost Variance

            </span>

            @if($summary->finalized_count > 0)

                <h2 class="{{

                    $summary->finalized_variance > 0

                        ? 'cost-over-budget'

                        : (

                            $summary->finalized_variance < 0

                                ? 'cost-under-budget'

                                : 'cost-neutral'

                        )

                }}">

                    {{
                        $summary->finalized_variance > 0
                            ? '+'
                            : ''
                    }}

                    Rs. {{ number_format(
                        $summary->finalized_variance,
                        2
                    ) }}

                </h2>

                <p class="muted">

                    @if($summary->finalized_variance > 0)

                        Net Over Budget

                    @elseif($summary->finalized_variance < 0)

                        Net Under Budget

                    @else

                        On Budget

                    @endif

                </p>

            @else

                <h2 class="cost-neutral">

                    N/A

                </h2>

                <p class="muted">

                    No finalized schedules.

                </p>

            @endif

        </div>

    </div>

</div>

{{-- Filters --}}

<div class="card">

    <h2>Filter Schedules</h2>

    <form method="GET"
          action="{{ route('costs.index') }}">

        <div class="cost-filters">

            <div>

                <label>Training Year</label>

                <select name="year">

                    <option value="">
                        All Years
                    </option>

                    @foreach($years as $year)

                        <option
                            value="{{ $year->id }}"

                            @selected(
                                (string) request('year')
                                ===
                                (string) $year->id
                            )
                        >

                            {{ $year->year }}

                        </option>

                    @endforeach

                </select>

            </div>


            <div>

                <label>Course</label>

                <select name="course">

                    <option value="">
                        All Courses
                    </option>

                    @foreach($courses as $course)

                        <option
                            value="{{ $course->id }}"

                            @selected(
                                (string) request('course')
                                ===
                                (string) $course->id
                            )
                        >

                            {{ $course->name }}

                        </option>

                    @endforeach

                </select>

            </div>


            <div>

                <label>Cost Status</label>

                <select name="status">

                    <option value="">
                        All Statuses
                    </option>

                    <option value="pending"
                        @selected(
                            request('status') === 'pending'
                        )>

                        Not Finalized

                    </option>

                    <option value="finalized"
                        @selected(
                            request('status') === 'finalized'
                        )>

                        Finalized

                    </option>

                </select>

            </div>


            <div>

                <label>Schedule Status</label>

                <select name="schedule_status">

                    <option value="">
                        All Schedules
                    </option>

                    @foreach([
                        'scheduled',
                        'completed',
                        'cancelled'
                    ] as $status)

                        <option value="{{ $status }}"

                            @selected(
                                request('schedule_status')
                                === $status
                            )>

                            {{ ucfirst($status) }}

                        </option>

                    @endforeach

                </select>

            </div>


            <div>

                <label>Search</label>

                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Course, code or venue"
                >

            </div>

        </div>


        <div style="
            display:flex;
            gap:10px;
            margin-top:20px;
        ">

            <button type="submit">

                Apply Filters

            </button>

            <a href="{{ route('costs.index') }}"
               class="btn btn-secondary">

                Reset

            </a>

        </div>

    </form>

</div>


{{-- Schedule Cost List --}}

<div class="card">

    <h2>Course Schedule Costs</h2>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>Schedule</th>
                    <th>Training Dates</th>
                    <th>Estimated (Rs.)</th>
                    <th>Actual (Rs.)</th>
                    <th>Variance (Rs.)</th>
                    <th>Cost Status</th>
                    <th>Action</th>

                </tr>

            </thead>

            <tbody>

                @forelse($schedules as $schedule)

                    @php

                        $isFinalized =
                            $schedule->finalization_id !== null;

                        $hasActual =
                            $schedule->actual_count > 0;

                    @endphp

                    <tr>

                        <td>

                            <strong>

                                {{ $schedule->course_name }}

                            </strong>

                            <div class="muted">

                                {{ $schedule->schedule_code }}

                            </div>

                            <div class="muted">

                                {{ $schedule->year }}

                                |

                                {{ ucfirst($schedule->status) }}

                            </div>

                        </td>


                        <td>

                            {{ $schedule->start_date }}

                            @if(
                                $schedule->start_date
                                !==
                                $schedule->end_date
                            )

                                <br>

                                to {{ $schedule->end_date }}

                            @endif

                        </td>


                        <td>

                            {{ number_format(
                                $schedule->estimated_total,
                                2
                            ) }}

                        </td>


                        <td>

                            @if($hasActual || $isFinalized)

                                {{ number_format(
                                    $schedule->actual_total,
                                    2
                                ) }}

                            @else

                                <span class="muted">

                                    Not entered

                                </span>

                            @endif

                        </td>


                        <td>

                            @if($hasActual || $isFinalized)

                                <span class="{{
                                    $schedule->variance > 0
                                        ? 'cost-over-budget'
                                        : (
                                            $isFinalized &&
                                            $schedule->variance < 0
                                                ? 'cost-under-budget'
                                                : 'cost-neutral'
                                        )
                                }}">

                                    {{
                                        $schedule->variance > 0
                                            ? '+'
                                            : ''
                                    }}

                                    {{ number_format(
                                        $schedule->variance,
                                        2
                                    ) }}

                                </span>

                                @unless($isFinalized)

                                    <div class="muted">

                                        Provisional

                                    </div>

                                @endunless

                            @else

                                —

                            @endif

                        </td>


                        <td>

                            @if($isFinalized)

                                <span class="
                                    cost-status
                                    cost-finalized
                                ">

                                    Finalized

                                </span>

                            @elseif($hasActual)

                                <span class="
                                    cost-status
                                    cost-pending
                                ">

                                    Not Finalized

                                </span>

                            @else

                                <span class="
                                    cost-status
                                    cost-not-entered
                                ">

                                    Not Entered

                                </span>

                            @endif

                        </td>


                        <td>

                            <a href="{{ route(
                                'costs.show',
                                $schedule->id
                            ) }}"
                               class="btn">

                                View Costs

                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="7"
                            style="text-align:center;">

                            No matching course schedules found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    {{-- Pagination --}}

    <div class="cost-pagination">

        <span class="muted">

            Showing
            {{ $schedules->firstItem() ?? 0 }}

            to
            {{ $schedules->lastItem() ?? 0 }}

            of
            {{ $schedules->total() }}
            schedules

        </span>


        <div class="cost-pagination-actions">

            @if($schedules->previousPageUrl())

                <a href="{{
                    $schedules->previousPageUrl()
                }}"
                   class="btn btn-secondary">

                    Previous

                </a>

            @endif


            @if($schedules->nextPageUrl())

                <a href="{{
                    $schedules->nextPageUrl()
                }}"
                   class="btn btn-secondary">

                    Next

                </a>

            @endif

        </div>

    </div>

</div>

@endsection
