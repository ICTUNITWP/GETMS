
@extends('scheduling.layout')

@section('title', 'Actual Cost Entry')

@section('content')

<style>
    .actual-cost-input {
        width: 100%;
        min-width: 130px;
        padding: 10px;
        border: 1px solid #CBD5E1;
        border-radius: 6px;
        text-align: right;
    }

    .actual-cost-summary {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(180px, 1fr));
        gap: 16px;
        margin: 20px 0;
    }

    .actual-cost-summary-item {
        background: #F6F9FB;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        padding: 18px;
    }

    .actual-cost-notice {
        background: #E7F5F4;
        color: #0F4C5C;
        padding: 15px;
        border-radius: 8px;
        margin: 15px 0;
    }
</style>

<a href="{{ route('costs.show', $schedule->id) }}"
   class="btn btn-secondary btn-back">

    &larr; Back to Cost Details

</a>

<h1>Actual Cost Entry</h1>

<div class="card">

    <h2>{{ $schedule->schedule_code }}</h2>

    <p>
        <strong>Venue:</strong>
        {{ $schedule->venue }}
    </p>

    <p>
        <strong>Training Period:</strong>
        {{ $schedule->start_date }}
        -
        {{ $schedule->end_date }}
    </p>

    <div class="actual-cost-notice">

        Enter actual expenditure for each
        applicable cost category.

        <p>
            Enter 0 if no expenditure was incurred.
            Blank fields will not modify existing
            cost records.
        </p>

    </div>

</div>

<div class="card">

    <h2>Actual Expenditure</h2>

    <form method="POST"
          id="actualCostForm"
          action="{{ route('costs.save', $schedule->id) }}">

        @csrf

        <input type="hidden"
               name="cost_fingerprint"
               value="{{ $costFingerprint }}">

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Cost Category</th>
                        <th>Estimated Amount (Rs.)</th>
                        <th>Actual Amount (Rs.)</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($categories as $category)

                        <tr>

                            <td>

                                {{ $category->name }}

                                @if($category->estimated_amount === null)

                                    <small class="muted">
                                        — Unplanned
                                    </small>

                                @endif

                            </td>

                            <td>

                                @if($category->estimated_amount !== null)

                                    {{ number_format(
                                        $category->estimated_amount,
                                        2
                                    ) }}

                                @else

                                    —

                                @endif

                            </td>

                            <td>

                                <input
                                    type="number"
                                    class="actual-cost-input"
                                    name="actual_costs[{{ $category->id }}]"
                                    min="0"
                                    max="9999999999999.99"
                                    step="0.01"
                                    placeholder="Not entered"
                                    value="{{ old(
                                        'actual_costs.' . $category->id,
                                        $category->actual_amount
                                    ) }}">

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="3">
                                No cost categories available.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="actual-cost-summary">

            <div class="actual-cost-summary-item">

                <span class="muted">
                    Estimated Total
                </span>

                <h2 style="color:#087E8B;">

                    Rs. {{ number_format(
                        $categories->sum('estimated_amount'),
                        2
                    ) }}

                </h2>

            </div>

            <div class="actual-cost-summary-item">

                <span class="muted">
                    Actual Total
                </span>

                <h2 id="actualTotal">
                    Rs. 0.00
                </h2>

            </div>

            <div class="actual-cost-summary-item">

                <span class="muted">
                    Provisional Variance
                </span>

                <h2 id="costVariance">
                    Rs. 0.00
                </h2>

            </div>

        </div>

        <p id="budgetWarning"
           style="color:#DC2626; display:none;">

            Warning: Actual expenditure exceeds
            the estimated budget.

        </p>

        @if($categories->isNotEmpty())

            <button type="submit" class="btn">

                Save Actual Costs

            </button>

        @endif

        <a href="{{ route('costs.show', $schedule->id) }}"
           class="btn-secondary">

            Cancel

        </a>

    </form>

</div>

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const inputs =
            document.querySelectorAll('.actual-cost-input');

        const estimatedTotal =
            @json((float) $categories->sum('estimated_amount'));

        const formatter = new Intl.NumberFormat('en-LK', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        function calculateTotals() {

            let actualTotal = 0;

            inputs.forEach(function (input) {

                actualTotal +=
                    parseFloat(input.value) || 0;

            });

            const variance =
                actualTotal - estimatedTotal;

            document.getElementById('actualTotal')
                .textContent =
                    'Rs. ' + formatter.format(actualTotal);

            const varianceElement =
                document.getElementById('costVariance');

            varianceElement.textContent =
                (variance > 0 ? '+' : '') +
                'Rs. ' + formatter.format(variance);

            varianceElement.style.color =
                variance > 0 ? '#DC2626' : '#087E8B';

            document.getElementById('budgetWarning')
                .style.display =
                    variance > 0 ? 'block' : 'none';

        }

        inputs.forEach(function (input) {

            input.addEventListener(
                'input',
                calculateTotals
            );

        });

        calculateTotals();

    });

</script>

@endsection
