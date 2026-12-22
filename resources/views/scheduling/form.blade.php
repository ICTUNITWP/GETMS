@extends('scheduling.layout')

@section('title', $schedule ? 'Edit Schedule' : 'Create Schedule')

@section('content')

<h1>
    {{ $schedule ? 'Edit Course Schedule' : 'Create Course Schedule' }}
</h1>

<p class="muted">
    Configure training dates, venue, resource persons
    and estimated costs.
</p>

<form method="POST"
      action="{{ $schedule
          ? route('schedules.update', $schedule->id)
          : route('schedules.store') }}">

    @csrf

    @if($schedule)
        @method('PUT')
    @endif

    <div class="card">

        <h2>Course Information</h2>

        <div class="form-grid">

            <div>

                <label>Annual Course Offering *</label>

                <select name="course_offering_id" required>

                    <option value="">Select Course</option>

                    @foreach($offerings as $offering)

                        <option value="{{ $offering->id }}"
                            @selected(
                                old(
                                    'course_offering_id',
                                    $schedule->course_offering_id ?? request()->query('offering', '')
                                ) == $offering->id
                            )>

                            {{ $offering->name }} —
                            {{ $offering->year }}

                        </option>

                    @endforeach

                </select>

                @if($schedule)

                    <p class="muted">
                        The annual offering cannot be changed
                        after schedule creation.
                    </p>

                @endif

            </div>

            <div>

                <label>Schedule Code *</label>

                <input type="text"
                       name="schedule_code"
                       value="{{ old(
                           'schedule_code',
                           $schedule->schedule_code ?? ''
                       ) }}"
                       placeholder="ICT-2027-01"
                       required>

            </div>

            <div>

                <label>Training Venue *</label>

                <input type="text"
                       name="venue"
                       value="{{ old(
                           'venue',
                           $schedule->venue ?? ''
                       ) }}"
                       required>

            </div>

        </div>

    </div>

    <div class="card">

        <h2>Training Dates and Times</h2>

        <div class="form-grid">

            <div>

                <label>Start Date *</label>

                <input type="date"
                       name="start_date"
                       min="{{ now('Asia/Colombo')->toDateString() }}"
                       value="{{ old(
                           'start_date',
                           $schedule->start_date ?? ''
                       ) }}"
                       required>

            </div>

            <div>

                <label>End Date *</label>

                <input type="date"
                       name="end_date"
                       min="{{ now('Asia/Colombo')->toDateString() }}"
                       value="{{ old(
                           'end_date',
                           $schedule->end_date ?? ''
                       ) }}"
                       required>

            </div>

            <div>

                <label>Daily Start Time *</label>

                <input type="time"
                       name="start_time"
                       value="{{ old(
                           'start_time',
                           $schedule && count($days)
                               ? substr($days[0]->start_time, 0, 5)
                               : '09:00'
                       ) }}"
                       required>

            </div>

            <div>

                <label>Daily End Time *</label>

                <input type="time"
                       name="end_time"
                       value="{{ old(
                           'end_time',
                           $schedule && count($days)
                               ? substr($days[0]->end_time, 0, 5)
                               : '16:00'
                       ) }}"
                       required>

            </div>

        </div>

        <p class="muted">
            For single-day courses, select the same start
            and end date.
        </p>

        <p class="muted">
            For multi-day courses, individual attendance days
            will be created automatically.
        </p>

    </div>

    <div class="card">

        <h2>Resource Persons</h2>

        <p class="muted">
            Select one or more resource persons.
        </p>

        @forelse($resources as $resource)

            <div class="resource-item">

                <label>

                    <input type="checkbox"
                           name="resource_persons[]"
                           value="{{ $resource->id }}"
                           @checked(in_array(
                               $resource->id,
                               old(
                                   'resource_persons',
                                   $selectedResources
                               )
                           ))>

                    {{ $resource->name }} —
                    {{ $resource->designation }}

                </label>

            </div>

        @empty

            <p>No active resource persons available.</p>

        @endforelse

    </div>

    <div class="card">

        <h2>Estimated Costs</h2>

        <p class="muted">
            Enter the estimated total amount for each
            applicable category in LKR.
        </p>

        <div class="form-grid">

            @foreach($categories as $category)

                <div>

                    <label>{{ $category->name }}</label>

                    <input type="number"
                           class="estimated-cost"
                           name="estimated_costs[{{ $category->id }}]"
                           min="0"
                           max="9999999999999.99"
                           step="0.01"
                           value="{{ old(
                               'estimated_costs.'.$category->id,
                               $costs[$category->id] ?? ''
                           ) }}"
                           placeholder="0.00">

                </div>

            @endforeach

        </div>

        <h3>
            Total Estimated Cost:
            LKR <span id="estimated-total">0.00</span>
        </h3>

    </div>

    <div class="card">

        <h2>Additional Information</h2>

        <label>Remarks</label>

        <textarea name="remarks">{{ old(
            'remarks',
            $schedule->remarks ?? ''
        ) }}</textarea>

        <p class="muted">
            Candidate capacity: Unlimited
        </p>

        <button type="submit">

            {{ $schedule ? 'Update Schedule' : 'Create Schedule' }}

        </button>

            <a href="{{ route(
                'schedules.index',
                array_filter([
                    'offering' => $schedule->course_offering_id
                        ?? request()->query('offering')
                ])
            ) }}"
            class="btn btn-secondary btn-back">

                &larr; Back to Course Schedules

            </a>

    </div>

</form>

<script>

    function calculateEstimatedTotal() {

        let total = 0;

        document.querySelectorAll('.estimated-cost')
            .forEach(function (input) {

                total += Number(input.value) || 0;

            });

        document.getElementById('estimated-total')
            .textContent = total.toLocaleString('en-LK', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }

    document.querySelectorAll('.estimated-cost')
        .forEach(function (input) {

            input.addEventListener(
                'input',
                calculateEstimatedTotal
            );

        });

    calculateEstimatedTotal();

</script>

@endsection