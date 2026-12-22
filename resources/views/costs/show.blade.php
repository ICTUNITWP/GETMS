
@extends('scheduling.layout')

@section('title', 'Schedule Cost Details')

@section('content')

<div style="margin-bottom:16px;">

    <a href="{{ route(
        'costs.history',
        $schedule->id
    ) }}"
       class="btn btn-secondary">

        View Cost Change History

    </a>

</div>

<style>

    .cost-detail-grid {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(180px, 1fr));
        gap: 18px;
        margin-top: 20px;
    }

    .cost-detail-item {
        background: #F6F9FB;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        padding: 16px;
    }

    .cost-detail-item span {
        display: block;
        color: #64748B;
        font-size: 13px;
        margin-bottom: 8px;
    }

    .cost-detail-item strong {
        color: #1E293B;
    }

    .cost-total-grid {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }

    .cost-total-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 20px;
    }

    .cost-total-card h2 {
        margin-bottom: 0;
        overflow-wrap: anywhere;
    }

    .cost-warning {
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        color: #92400E;
        padding: 16px;
        border-radius: 8px;
        margin: 15px 0;
    }

    .cost-info {
        background: #E7F5F4;
        border: 1px solid #B8DEDA;
        color: #0F4C5C;
        padding: 16px;
        border-radius: 8px;
        margin: 15px 0;
    }

    .cost-locked {
        background: #DCFCE7;
        border: 1px solid #86EFAC;
        color: #166534;
        padding: 18px;
        border-radius: 8px;
    }

    .cost-action-disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

</style>


<a href="{{ route('schedules.workspace', $schedule->id) }}"
   class="btn btn-secondary btn-back">

    &larr; Back to Schedule Overview

</a>


<h1>Schedule Cost Details</h1>


{{-- Course Information --}}

<div class="card">

    <h2>{{ $schedule->course_name }}</h2>

    <p class="muted">

        {{ $schedule->schedule_code }}

    </p>


    <div class="cost-detail-grid">

        <div class="cost-detail-item">

            <span>Training Year</span>

            <strong>

                {{ $schedule->year }}

            </strong>

        </div>


        <div class="cost-detail-item">

            <span>Course Code</span>

            <strong>

                {{ $schedule->course_code }}

            </strong>

        </div>


        <div class="cost-detail-item">

            <span>Start Date</span>

            <strong>

                {{ $schedule->start_date }}

            </strong>

        </div>


        <div class="cost-detail-item">

            <span>End Date</span>

            <strong>

                {{ $schedule->end_date }}

            </strong>

        </div>


        <div class="cost-detail-item">

            <span>Venue</span>

            <strong>

                {{ $schedule->venue }}

            </strong>

        </div>


        <div class="cost-detail-item">

            <span>Schedule Status</span>

            <strong>

                {{ ucfirst($schedule->status) }}

            </strong>

        </div>


        <div class="cost-detail-item">

            <span>Financial Status</span>

            <strong style="color:{{
                $finalization
                    ? '#15803D'
                    : '#D97706'
            }};">

                {{
                    $finalization
                        ? 'Finalized'
                        : 'Not Finalized'
                }}

            </strong>

        </div>

    </div>

</div>


{{-- Financial Totals --}}

<div class="cost-total-grid">

    <div class="cost-total-card">

        <span class="muted">

            Total Estimated Cost

        </span>

        <h2 style="color:#087E8B;">

            Rs. {{ number_format(
                $schedule->estimated_total,
                2
            ) }}

        </h2>

    </div>


    <div class="cost-total-card">

        <span class="muted">

            Recorded Actual Cost

        </span>

        <h2 style="color:#0F4C5C;">

            @if(
                $schedule->actual_count > 0 ||
                $finalization
            )

                Rs. {{ number_format(
                    $schedule->actual_total,
                    2
                ) }}

            @else

                Not Entered

            @endif

        </h2>

    </div>


    <div class="cost-total-card">

        <span class="muted">

            Cost Variance

        </span>

        <h2 style="color:{{
            $schedule->variance > 0
                ? '#DC2626'
                : '#64748B'
        }};">

            @if(
                $schedule->actual_count > 0 ||
                $finalization
            )

                {{
                    $schedule->variance > 0
                        ? '+'
                        : ''
                }}

                Rs. {{ number_format(
                    $schedule->variance,
                    2
                ) }}

            @else

                —

            @endif

        </h2>

        @unless($finalization)

            <p class="muted">

                Provisional variance

            </p>

        @endunless

    </div>

</div>


{{-- Budget Warning --}}

@if(
    ($schedule->actual_count > 0 || $finalization) &&
    $schedule->variance > 0
)

    <div class="cost-warning">

        <strong>Over Budget</strong>

        <p>

            Recorded actual expenditure exceeds
            the estimated budget by

            Rs. {{ number_format(
                $schedule->variance,
                2
            ) }}.

        </p>

        @unless($finalization)

            <p>

                Over-budget expenditure will not
                automatically prevent financial
                finalization.

            </p>

        @endunless

    </div>

@elseif(
    $finalization &&
    $schedule->variance < 0
)

    <div class="cost-info">

        <strong>Under Budget</strong>

        <p>

            Final expenditure is below the
            estimated budget by

            Rs. {{ number_format(
                abs($schedule->variance),
                2
            ) }}.

        </p>

    </div>

@elseif(
    $finalization &&
    $schedule->variance == 0
)

    <div class="cost-info">

        Final expenditure matches the
        estimated budget.

    </div>

@endif

@include('costs.partials.comparison')

{{-- Category-wise Cost Details --}}

<div class="card">

    <h2>Cost Breakdown</h2>

    <p class="muted">

        Estimated and actual expenditure
        by cost category.

    </p>


    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No.</th>
                    <th>Cost Category</th>
                    <th>Estimated (Rs.)</th>
                    <th>Actual (Rs.)</th>
                    <th>Variance (Rs.)</th>
                    <th>Status</th>

                </tr>

            </thead>


            <tbody>

                @forelse($costItems as $item)

                    <tr>

                        <td>

                            {{ $loop->iteration }}

                        </td>


                        <td>

                            <strong>

                                {{ $item->name }}

                            </strong>

                            @if($item->is_custom)

                                <div class="muted">

                                    Custom Category

                                </div>

                            @endif

                            @unless($item->active)

                                <div class="muted">

                                    Inactive Category

                                </div>

                            @endunless

                        </td>


                        <td>

                            {{ number_format(
                                $item->estimated_amount,
                                2
                            ) }}

                            @if($item->estimated_id === null)

                                <div class="muted">

                                    Unplanned Expense

                                </div>

                            @endif

                        </td>


                        <td>

                            @if($item->actual_id !== null)

                                {{ number_format(
                                    $item->actual_amount,
                                    2
                                ) }}

                            @else

                                <span class="muted">

                                    Not Entered

                                </span>

                            @endif

                        </td>


                        <td>

                            @if($item->variance !== null)

                                <span style="color:{{
                                    $item->variance > 0
                                        ? '#DC2626'
                                        : '#64748B'
                                }};">

                                    {{
                                        $item->variance > 0
                                            ? '+'
                                            : ''
                                    }}

                                    {{ number_format(
                                        $item->variance,
                                        2
                                    ) }}

                                </span>

                            @else

                                —

                            @endif

                        </td>


                        <td>

                            @if($item->actual_id === null)

                                <span style="color:#D97706;">

                                    Pending Entry

                                </span>

                            @elseif($finalization)

                                <span style="color:#15803D;">

                                    Locked

                                </span>

                            @else

                                <span style="color:#087E8B;">

                                    Recorded

                                </span>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6"
                            style="text-align:center;">

                            No cost categories have
                            been recorded.

                        </td>

                    </tr>

                @endforelse

            </tbody>


            <tfoot>

                <tr style="
                    background:#E7F5F4;
                    font-weight:bold;
                ">

                    <td colspan="2">

                        Total

                    </td>

                    <td>

                        {{ number_format(
                            $schedule->estimated_total,
                            2
                        ) }}

                    </td>

                    <td>

                        @if(
                            $schedule->actual_count > 0 ||
                            $finalization
                        )

                            {{ number_format(
                                $schedule->actual_total,
                                2
                            ) }}

                        @else

                            —

                        @endif

                    </td>

                    <td>

                        @if(
                            $schedule->actual_count > 0 ||
                            $finalization
                        )

                            {{ number_format(
                                $schedule->variance,
                                2
                            ) }}

                        @else

                            —

                        @endif

                    </td>

                    <td>

                        {{
                            $finalization
                                ? 'Finalized'
                                : 'Provisional'
                        }}

                    </td>

                </tr>

            </tfoot>

        </table>

    </div>

</div>


{{-- Actual Cost Management --}}

<div class="card">

    <h2>Actual Cost Management</h2>

    @if($finalization)

        <div class="cost-locked">

            <strong>

                Actual Costs Locked

            </strong>

            <p>

                Financial records have been finalized
                and are available for viewing only.

            </p>

        </div>


    @elseif($schedule->status === 'cancelled')

        <div class="cost-warning">

            This course schedule has been cancelled.

            Actual cost entry for cancelled schedules
            is not currently available.

        </div>


    @elseif(!$canEnterActualCosts)

        <div class="cost-warning">

            Actual costs can be entered during
            or after the training programme.

        </div>


    @else

        <div class="cost-info">

            This schedule is eligible for
            actual cost entry.

        </div>

    @endif


    @unless($finalization)

        <button type="button"
                class="cost-action-disabled"
                disabled>

            Enter / Update Actual Costs

        </button>

        @if($canEnterActualCosts)

            <p class="muted">

                Actual cost entry will become
                available in Phase 06.3.

            </p>

        @endif

    @endunless

</div>



{{-- Financial Finalization --}}

<style>

    .finalization-summary {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(190px, 1fr));
        gap: 15px;
        margin: 20px 0;
    }

    .finalization-summary-item {
        background: #F6F9FB;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        padding: 16px;
    }

    .finalization-summary-item h2 {
        margin: 10px 0 0;
        overflow-wrap: anywhere;
    }

    .finalization-warning {
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        color: #92400E;
        padding: 16px;
        border-radius: 8px;
        margin: 16px 0;
    }

    .finalization-danger {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: #991B1B;
        padding: 16px;
        border-radius: 8px;
        margin: 16px 0;
    }

    .finalization-success {
        background: #E7F5F4;
        border: 1px solid #B8DEDA;
        color: #0F4C5C;
        padding: 18px;
        border-radius: 8px;
        margin: 16px 0;
    }

    .finalization-confirmation {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 0;
    }

    .finalization-confirmation input {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
        margin-top: 3px;
    }

    .finalization-confirmation label {
        margin: 0;
        line-height: 1.6;
    }

    .finalization-button {
        background: #087E8B;
        color: #FFFFFF;
        padding: 12px 22px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        margin-top: 18px;
    }

    .finalization-button:disabled {
        background: #CBD5E1;
        color: #64748B;
        cursor: not-allowed;
    }

</style>


<div class="card">

    <h2>Financial Finalization</h2>


    @if($finalization)

        {{-- Finalized Financial Records --}}

        <div class="finalization-success">

            <h3 style="margin-top:0;">

                Financial Records Finalized

            </h3>

            <p>

                Estimated and actual expenditure
                records are permanently locked
                through the application.

            </p>

            <p>

                <strong>Finalized At:</strong>

                {{ \Carbon\Carbon::parse(
                    $finalization->finalized_at,
                    config('app.timezone')
                )->timezone(
                    'Asia/Colombo'
                )->format('Y-m-d h:i A') }}

            </p>

            <p>

                <strong>Finalized By:</strong>

                {{ $finalization->finalized_by_name
                    ?? ('Officer ID: ' .
                        $finalization->finalized_by) }}

            </p>

        </div>


        <div class="finalization-summary">

            <div class="finalization-summary-item">

                <span class="muted">

                    Final Estimated Total

                </span>

                <h2 style="color:#087E8B;">

                    Rs. {{ number_format(
                        $finalization->estimated_total,
                        2
                    ) }}

                </h2>

            </div>


            <div class="finalization-summary-item">

                <span class="muted">

                    Final Actual Total

                </span>

                <h2 style="color:#0F4C5C;">

                    Rs. {{ number_format(
                        $finalization->actual_total,
                        2
                    ) }}

                </h2>

            </div>


            <div class="finalization-summary-item">

                <span class="muted">

                    Final Cost Variance

                </span>

                <h2 style="color:{{

                    $finalization->variance > 0

                        ? '#DC2626'

                        : (

                            $finalization->variance < 0

                                ? '#15803D'

                                : '#64748B'

                        )

                }};">

                    {{ $finalization->variance > 0
                        ? '+'
                        : '' }}

                    Rs. {{ number_format(
                        $finalization->variance,
                        2
                    ) }}

                </h2>

                <p class="muted">

                    @if($finalization->variance > 0)

                        Over Budget

                    @elseif($finalization->variance < 0)

                        Under Budget

                    @else

                        On Budget

                    @endif

                </p>

            </div>

        </div>


        <button type="button"

                class="finalization-button"

                disabled>

            Costs Finalized

        </button>


    @elseif(!$finalizationReadiness['ready'])

        {{-- Finalization Not Available --}}

        <div class="finalization-warning">

            <strong>

                Financial Finalization Not Available

            </strong>

            <p>

                {{ $finalizationReadiness['message'] }}

            </p>

        </div>


        @if($canEnterActualCosts)

            <a href="{{ route(
                'costs.edit',
                $schedule->id
            ) }}"

               class="btn">

                Review Actual Costs

            </a>

        @endif


        <button type="button"

                class="finalization-button"

                disabled>

            Finalize Costs

        </button>


    @else

        {{-- Financial Finalization Available --}}

        <div class="finalization-success">

            <strong>

                Ready for Financial Finalization

            </strong>

            <p>

                {{ $finalizationReadiness['message'] }}

            </p>

            <p>

                Recorded estimated categories:

                <strong>

                    {{ $comparison->recorded_categories }}

                    /

                    {{ $comparison->estimated_categories }}

                </strong>

            </p>

        </div>


        <div class="finalization-summary">

            <div class="finalization-summary-item">

                <span class="muted">

                    Estimated Total

                </span>

                <h2 style="color:#087E8B;">

                    Rs. {{ number_format(
                        $comparison->estimated_total,
                        2
                    ) }}

                </h2>

            </div>


            <div class="finalization-summary-item">

                <span class="muted">

                    Actual Total

                </span>

                <h2 style="color:#0F4C5C;">

                    Rs. {{ number_format(
                        $comparison->actual_total,
                        2
                    ) }}

                </h2>

            </div>


            <div class="finalization-summary-item">

                <span class="muted">

                    Cost Variance

                </span>

                <h2 style="color:{{

                    $comparison->variance > 0

                        ? '#DC2626'

                        : '#64748B'

                }};">

                    {{ $comparison->variance > 0
                        ? '+'
                        : '' }}

                    Rs. {{ number_format(
                        $comparison->variance,
                        2
                    ) }}

                </h2>

            </div>

        </div>


        @if($schedule->status !== 'completed')

            <div class="finalization-warning">

                <strong>

                    Training Not Yet Marked Completed

                </strong>

                <p>

                    Financial finalization is permitted
                    before operational course completion.

                    However, additional expenditure
                    cannot be recorded after financial
                    finalization.

                </p>

            </div>

        @endif


        <div class="finalization-danger">

            <strong>

                Important — Permanent Financial Lock

            </strong>

            <p>

                Once finalized, estimated and actual
                expenditure records cannot be changed.

                Review all amounts and additional
                expenditure before proceeding.

            </p>

        </div>


        <form method="POST"

              id="costFinalizationForm"

              action="{{ route(
                  'costs.finalize',
                  $schedule->id
              ) }}">

            @csrf


            <input type="hidden"

                   name="cost_fingerprint"

                   value="{{ $costFingerprint }}">


            @if($comparison->variance > 0)

                <div class="finalization-warning">

                    <strong>

                        Over-Budget Expenditure

                    </strong>

                    <p>

                        Actual expenditure exceeds the
                        estimated budget by

                        <strong>

                            Rs. {{ number_format(
                                $comparison->variance,
                                2
                            ) }}

                        </strong>.

                    </p>

                    <p>

                        Financial finalization is still
                        permitted.

                    </p>

                    <div class="finalization-confirmation">

                        <input type="checkbox"

                               id="confirmOverBudget"

                               name="confirm_over_budget"

                               value="1"

                               required>


                        <label for="confirmOverBudget">

                            I acknowledge that the actual
                            expenditure exceeds the
                            estimated budget.

                        </label>

                    </div>

                </div>

            @endif


            <div class="finalization-confirmation">

                <input type="checkbox"

                       id="confirmFinalization"

                       name="confirm_finalization"

                       value="1"

                       required>


                <label for="confirmFinalization">

                    I confirm that all expenditure
                    records have been reviewed and
                    are correct.

                    I understand that financial
                    records cannot be modified
                    after finalization.

                </label>

            </div>


            <button type="submit"

                    id="finalizeCostsButton"

                    class="finalization-button"

                    disabled>

                Finalize Costs

            </button>

        </form>


        <script>

            document.addEventListener(
                'DOMContentLoaded',
                function () {

                    const form =
                        document.getElementById(
                            'costFinalizationForm'
                        );

                    const confirmation =
                        document.getElementById(
                            'confirmFinalization'
                        );

                    const overBudgetConfirmation =
                        document.getElementById(
                            'confirmOverBudget'
                        );

                    const button =
                        document.getElementById(
                            'finalizeCostsButton'
                        );

                    let submitting = false;


                    function updateButton() {

                        const confirmed =
                            confirmation.checked;

                        const overBudgetConfirmed =
                            !overBudgetConfirmation ||
                            overBudgetConfirmation.checked;

                        button.disabled =

                            !confirmed ||

                            !overBudgetConfirmed ||

                            submitting;
                    }


                    confirmation.addEventListener(
                        'change',
                        updateButton
                    );


                    if (overBudgetConfirmation) {

                        overBudgetConfirmation
                            .addEventListener(
                                'change',
                                updateButton
                            );
                    }


                    form.addEventListener(
                        'submit',
                        function (event) {

                            if (
                                submitting ||
                                !confirmation.checked ||
                                (
                                    overBudgetConfirmation &&
                                    !overBudgetConfirmation.checked
                                )
                            ) {

                                event.preventDefault();

                                return;
                            }


                            const accepted = confirm(

                                'Finalize financial records? ' +

                                'This action cannot be reversed ' +

                                'through the application.'

                            );


                            if (!accepted) {

                                event.preventDefault();

                                return;
                            }


                            submitting = true;

                            button.disabled = true;

                            button.textContent =
                                'Finalizing Costs...';

                        }
                    );


                    updateButton();

                }
            );

        </script>

    @endif

</div>


@if($snapshotIntegrity['applicable'])

    <div class="card">

        <h2>Financial Integrity Verification</h2>

        @if($snapshotIntegrity['valid'])

            <div style="
                background:#E7F5F4;
                color:#0F4C5C;
                padding:16px;
                border-radius:8px;
            ">

                <strong>Financial Totals Verified</strong>

                <p>

                    {{ $snapshotIntegrity['message'] }}

                </p>

            </div>

        @else

            <div style="
                background:#FEF2F2;
                color:#991B1B;
                padding:16px;
                border-radius:8px;
            ">

                <strong>Financial Integrity Warning</strong>

                <p>

                    {{ $snapshotIntegrity['message'] }}

                </p>

            </div>

        @endif

    </div>

@endif

@endsection
