
<style>

    .comparison-grid {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(190px, 1fr));
        gap: 16px;
        margin: 20px 0;
    }

    .comparison-item {
        background: #F6F9FB;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        padding: 18px;
    }

    .comparison-item h2 {
        margin: 10px 0 0;
        overflow-wrap: anywhere;
    }

    .comparison-track {
        width: 100%;
        height: 18px;
        background: #E2E8F0;
        border-radius: 5px;
        overflow: hidden;
    }

    .comparison-fill {
        height: 100%;
        border-radius: 5px;
    }

    .comparison-bar-row {
        display: grid;
        grid-template-columns: 85px 1fr minmax(110px, auto);
        align-items: center;
        gap: 12px;
        margin: 8px 0;
    }

    .comparison-bar-value {
        text-align: right;
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .comparison-category {
        padding: 16px 0;
        border-bottom: 1px solid #E2E8F0;
    }

    .comparison-category:last-child {
        border-bottom: none;
    }

    .comparison-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 18px;
        margin: 15px 0;
        font-size: 13px;
    }

    .comparison-legend-item {
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .comparison-legend-color {
        width: 12px;
        height: 12px;
        border-radius: 3px;
    }

    .comparison-note {
        padding: 15px;
        background: #F1F5F9;
        color: #475569;
        border-radius: 8px;
        margin: 15px 0;
    }

    .comparison-warning {
        padding: 15px;
        background: #FFFBEB;
        color: #92400E;
        border: 1px solid #FDE68A;
        border-radius: 8px;
        margin: 15px 0;
    }

    @media (max-width: 600px) {

        .comparison-bar-row {
            grid-template-columns: 1fr;
            gap: 5px;
        }

        .comparison-bar-value {
            text-align: left;
        }
    }

</style>


@php

    $hasActualData =
        $comparison->actual_count > 0 ||
        $comparison->is_finalized;

    /*
     * Floating-point values are used only
     * for visual chart scaling.
     *
     * Financial totals come from SQL DECIMAL
     * calculations.
     */

    $estimatedValue =
        (float) $comparison->estimated_total;

    $actualValue =
        (float) $comparison->actual_total;

    $overallMax = max(
        $estimatedValue,
        $actualValue,
        1
    );

    $estimatedWidth =
        ($estimatedValue / $overallMax) * 100;

    $actualWidth =
        ($actualValue / $overallMax) * 100;

    $categoryMax = max(

        1,

        (float) (
            $costItems->max('estimated_amount') ?? 0
        ),

        (float) (
            $costItems->max('actual_amount') ?? 0
        )
    );

@endphp


{{-- Budget Performance --}}

<div class="card">

    <h2>Budget Performance</h2>

    <p class="muted">

        Financial comparison between estimated
        budgets and recorded actual expenditure.

    </p>


    <div class="comparison-grid">

        <div class="comparison-item">

            <span class="muted">

                Budget Utilization

            </span>

            <h2 style="color:{{
                $comparison->utilization_percentage > 100
                    ? '#DC2626'
                    : '#087E8B'
            }};">

                @if(
                    $comparison->utilization_percentage
                    !== null
                )

                    {{ number_format(
                        $comparison->utilization_percentage,
                        2
                    ) }}%

                @else

                    N/A

                @endif

            </h2>

            @if($estimatedValue == 0)

                <p class="muted">

                    No positive estimated budget.

                </p>

            @elseif(!$hasActualData)

                <p class="muted">

                    Actual costs not entered.

                </p>

            @endif

        </div>


        <div class="comparison-item">

            <span class="muted">

                Unplanned Expenditure

            </span>

            <h2 style="color:#0F4C5C;">

                Rs. {{ number_format(
                    $comparison->unplanned_total,
                    2
                ) }}

            </h2>

            <p class="muted">

                {{ $comparison->unplanned_categories }}

                recorded category(s) without
                estimated costs.

            </p>

        </div>


        <div class="comparison-item">

            <span class="muted">

                Missing Actual Cost Entries

            </span>

            <h2 style="color:{{
                $comparison->missing_categories > 0
                    ? '#D97706'
                    : '#087E8B'
            }};">

                {{ $comparison->missing_categories }}

            </h2>

            <p class="muted">

                Estimated categories awaiting
                actual cost entry.

            </p>

        </div>

    </div>


    {{-- Overall Cost Comparison Chart --}}

    <h3>Estimated vs Actual Expenditure</h3>

    <div class="comparison-bar-row">

        <span>Estimated</span>

        <div class="comparison-track">

            <div class="comparison-fill"

                 style="
                    width:{{ $estimatedWidth }}%;
                    background:#087E8B;
                 ">

            </div>

        </div>

        <span class="comparison-bar-value">

            Rs. {{ number_format(
                $comparison->estimated_total,
                2
            ) }}

        </span>

    </div>


    <div class="comparison-bar-row">

        <span>Actual</span>

        <div class="comparison-track">

            @if($hasActualData)

                <div class="comparison-fill"

                     style="
                        width:{{ $actualWidth }}%;

                        background:{{
                            $comparison->variance > 0
                                ? '#DC2626'
                                : '#94A3B8'
                        }};
                     ">

                </div>

            @endif

        </div>

        <span class="comparison-bar-value">

            @if($hasActualData)

                Rs. {{ number_format(
                    $comparison->actual_total,
                    2
                ) }}

            @else

                Not Entered

            @endif

        </span>

    </div>


    @unless($comparison->is_finalized)

        <div class="comparison-note">

            Recorded expenditure and budget
            utilization are provisional until
            financial finalization.

            A negative provisional variance does
            not represent confirmed savings.

        </div>

    @endunless


    @if(
        $hasActualData &&
        $estimatedValue == 0 &&
        $actualValue > 0
    )

        <div class="comparison-warning">

            Actual expenditure has been recorded
            against a zero estimated budget.

            Budget utilization percentage is
            not applicable.

        </div>

    @endif

</div>


{{-- Actual Cost Entry Progress --}}

<div class="card">

    <h2>Actual Cost Entry Progress</h2>

    @if($comparison->estimated_categories > 0)

        <div style="
            display:flex;
            justify-content:space-between;
            align-items:center;
            flex-wrap:wrap;
            gap:10px;
            margin:15px 0;
        ">

            <strong>

                {{ $comparison->recorded_categories }}

                of

                {{ $comparison->estimated_categories }}

                estimated categories recorded

            </strong>

            <strong style="color:#087E8B;">

                {{ number_format(
                    $comparison->entry_progress,
                    2
                ) }}%

            </strong>

        </div>


        <div class="comparison-track">

            <div class="comparison-fill"

                 style="
                    width:{{ $comparison->entry_progress }}%;
                    background:#087E8B;
                 ">

            </div>

        </div>


        @if($comparison->missing_categories > 0)

            <div class="comparison-warning">

                <strong>

                    Actual Cost Entries Pending

                </strong>

                <p>

                    {{ $comparison->missing_categories }}

                    estimated category(s) do not
                    have actual cost records.

                </p>

                <p>

                    Estimated amount associated
                    with missing entries:

                    <strong>

                        Rs. {{ number_format(
                            $comparison->pending_estimated_total,
                            2
                        ) }}

                    </strong>

                </p>

                <p>

                    Enter zero explicitly if
                    no expenditure was incurred.

                </p>

            </div>

        @else

            <div class="comparison-note">

                All estimated cost categories
                have corresponding actual
                cost records.

                This does not confirm that
                all expenditure is final.

            </div>

        @endif

    @else

        <div class="comparison-note">

            No estimated cost categories are
            available for calculating entry progress.

        </div>

    @endif

</div>


{{-- Category-wise Comparison Chart --}}

<div class="card">

    <h2>Category-wise Cost Comparison</h2>

    <p class="muted">

        Compare expenditure across individual
        cost categories using a common scale.

    </p>


    <div class="comparison-legend">

        <div class="comparison-legend-item">

            <span class="comparison-legend-color"
                  style="background:#087E8B;">

            </span>

            Estimated

        </div>

        <div class="comparison-legend-item">

            <span class="comparison-legend-color"
                  style="background:#94A3B8;">

            </span>

            Actual

        </div>

        <div class="comparison-legend-item">

            <span class="comparison-legend-color"
                  style="background:#DC2626;">

            </span>

            Over Estimated Amount

        </div>

    </div>


    @forelse($costItems as $item)

        @php

            $itemEstimatedWidth =

                ((float) $item->estimated_amount
                    / $categoryMax) * 100;

            $itemActualWidth =

                ((float) ($item->actual_amount ?? 0)
                    / $categoryMax) * 100;

        @endphp


        <div class="comparison-category">

            <strong>

                {{ $item->name }}

            </strong>

            @if($item->estimated_id === null)

                <span class="muted">

                    — Unplanned Expense

                </span>

            @endif


            <div class="comparison-bar-row">

                <span class="muted">

                    Estimated

                </span>

                <div class="comparison-track">

                    <div class="comparison-fill"

                         style="
                            width:{{ $itemEstimatedWidth }}%;
                            background:#087E8B;
                         ">

                    </div>

                </div>

                <span class="comparison-bar-value">

                    Rs. {{ number_format(
                        $item->estimated_amount,
                        2
                    ) }}

                </span>

            </div>


            <div class="comparison-bar-row">

                <span class="muted">

                    Actual

                </span>

                <div class="comparison-track">

                    @if($item->actual_id !== null)

                        <div class="comparison-fill"

                             style="
                                width:{{ $itemActualWidth }}%;

                                background:{{
                                    $item->variance > 0
                                        ? '#DC2626'
                                        : '#94A3B8'
                                }};
                             ">

                        </div>

                    @endif

                </div>

                <span class="comparison-bar-value">

                    @if($item->actual_id !== null)

                        Rs. {{ number_format(
                            $item->actual_amount,
                            2
                        ) }}

                    @else

                        Not Entered

                    @endif

                </span>

            </div>


            @if(
                $item->actual_id !== null &&
                $item->variance > 0
            )

                <p style="
                    color:#DC2626;
                    font-size:13px;
                    margin-bottom:0;
                ">

                    Over estimated amount by

                    Rs. {{ number_format(
                        $item->variance,
                        2
                    ) }}

                </p>

            @endif

        </div>

    @empty

        <p class="muted">

            No cost records are available
            for comparison.

        </p>

    @endforelse

</div>
