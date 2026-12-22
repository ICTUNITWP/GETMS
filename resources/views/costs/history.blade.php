
@extends('scheduling.layout')

@section('title', 'Cost Change History')

@section('content')

<a href="{{ route('costs.show', $schedule->id) }}"
   class="btn btn-secondary btn-back">

    &larr; Back to Cost Details

</a>

<h1>Cost Change History</h1>

<p class="muted">

    Review historical changes to actual expenditure.

</p>

<div class="card">

    <h2>{{ $schedule->course_name }}</h2>

    <p>

        <strong>Schedule:</strong>

        {{ $schedule->schedule_code }}

    </p>

    <p>

        <strong>Training Year:</strong>

        {{ $schedule->year }}

    </p>

    <p class="muted">

        History is recorded from the introduction
        of financial change tracking.

        Earlier changes may not be available.

    </p>

</div>


<div class="card">

    <h2>Expenditure History</h2>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>Date & Time</th>

                    <th>Category</th>

                    <th>Action</th>

                    <th>Previous Amount (LKR)</th>

                    <th>New Amount (LKR)</th>

                    <th>Changed By</th>

                </tr>

            </thead>

            <tbody>

                @forelse($histories as $history)

                    <tr>

                        <td>

                            {{ \Carbon\Carbon::parse(
                                $history->changed_at,
                                config('app.timezone')
                            )->timezone(
                                'Asia/Colombo'
                            )->format('Y-m-d h:i A') }}

                        </td>

                        <td>

                            {{ $history->category_name }}

                        </td>

                        <td>

                            <span style="color:{{

                                $history->action === 'created'

                                    ? '#15803D'

                                    : '#087E8B'

                            }}; font-weight:600;">

                                {{ ucfirst($history->action) }}

                            </span>

                        </td>

                        <td>

                            @if($history->previous_amount !== null)

                                {{ number_format(
                                    $history->previous_amount,
                                    2
                                ) }}

                            @else

                                Not recorded

                            @endif

                        </td>

                        <td>

                            {{ number_format(
                                $history->new_amount,
                                2
                            ) }}

                        </td>

                        <td>

                            {{ $history->officer_name }}

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6">

                            No actual cost change history
                            is available.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div style="margin-top:20px;">

        {{ $histories->links() }}

    </div>

</div>

@endsection
