@extends('candidates.layout')

@section('title', 'Reports')

@section('content')

<h1>Reports</h1>

<p class="muted">
    View and export candidate registration reports for your office.
</p>

<div class="card">

    <h2>{{ $office->name }}</h2>

    <p class="muted">
        Office Code: {{ $office->code }}
    </p>

    <div class="information-box">

        Reports are restricted to your assigned office.

        Enrollment, attendance, course completion and financial
        information are not included.

    </div>

</div>

{{-- Report Selection --}}

<div class="card">

    <h2>Report Type</h2>

    <div class="form-grid">

        @foreach($reportTypes as $key => $type)

            <a href="{{ route('oc.reports.index', [
                'report' => $key
            ]) }}"

               class="oc-report-option
               {{ $selectedReport === $key
                    ? 'selected'
                    : '' }}">

                @if($key === 'registration')

                    <span class="oc-report-icon">01</span>

                    <h3>Candidate Registration</h3>

                    <p>
                        View annual candidate registration records.
                    </p>

                @else

                    <span class="oc-report-icon">02</span>

                    <h3>Requested Course Summary</h3>

                    <p>
                        View course requests grouped by training year.
                    </p>

                @endif

            </a>

        @endforeach

    </div>

</div>


{{-- Filters --}}

<div class="card">

    <h2>Report Filters</h2>

    <form method="GET"
          action="{{ route('oc.reports.index') }}">

        <input type="hidden"
               name="report"
               value="{{ $selectedReport }}">

        <div class="form-grid">

            <div>

                <label for="year">
                    Training Year
                </label>

                <select name="year" id="year">

                    <option value="">All Years</option>

                    @foreach($years as $year)

                        <option value="{{ $year->year }}"

                            @selected(
                                $filters['year'] == $year->year
                            )>

                            {{ $year->year }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div>

                <label for="course_id">
                    Requested Course
                </label>

                <select name="course_id" id="course_id">

                    <option value="">All Courses</option>

                    @foreach($courses as $course)

                        <option value="{{ $course->id }}"

                            @selected(
                                $filters['course_id'] == $course->id
                            )>

                            {{ $course->code }} -
                            {{ $course->name }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div>

                <label for="date_from">
                    Registration Date From
                </label>

                <input type="date"
                       id="date_from"
                       name="date_from"
                       value="{{ $filters['date_from'] }}">

            </div>

            <div>

                <label for="date_to">
                    Registration Date To
                </label>

                <input type="date"
                       id="date_to"
                       name="date_to"
                       value="{{ $filters['date_to'] }}">

            </div>

            <div>

                <label for="status">
                    Registration Status
                </label>

                <select name="status" id="status">

                    <option value="">
                        All Registration Records
                    </option>

                    <option value="registered"

                        @selected(
                            $filters['status'] === 'registered'
                        )>

                        Valid

                    </option>

                    <option value="cancelled"

                        @selected(
                            $filters['status'] === 'cancelled'
                        )>

                        Cancelled

                    </option>

                </select>

            </div>

        </div>

        <div class="action-row">

            <button type="submit">

                Generate Report

            </button>

            <a href="{{ route('oc.reports.index', [
                'report' => $selectedReport
            ]) }}"
               class="btn-secondary">

                Reset Filters

            </a>

        </div>

    </form>

</div>


{{-- Report Preview --}}

<div class="card">

    <div class="section-heading">

        <div>

            <h2>{{ $report['title'] }}</h2>

            <p class="muted">

                Total Report Rows:
                {{ number_format($rows->total()) }}

            </p>

        </div>

        @if($rows->total() > 0 && $rows->total() <= 2000)

            <div class="oc-export-actions">

                <form method="POST"
                      action="{{ route('oc.reports.pdf') }}">

                    @csrf

                    @foreach($filters as $key => $value)

                        @if($value !== null && $value !== '')

                            <input type="hidden"
                                   name="{{ $key }}"
                                   value="{{ $value }}">

                        @endif

                    @endforeach

                    <button type="submit">

                        Export PDF

                    </button>

                </form>

                <form method="POST"
                      action="{{ route('oc.reports.excel') }}">

                    @csrf

                    @foreach($filters as $key => $value)

                        @if($value !== null && $value !== '')

                            <input type="hidden"
                                   name="{{ $key }}"
                                   value="{{ $value }}">

                        @endif

                    @endforeach

                    <button type="submit"
                            class="oc-excel-button">

                        Export Excel

                    </button>

                </form>

            </div>

        @endif

    </div>

    @if($rows->total() > 2000)

        <div class="error">

            More than 2000 rows match these filters.

            Please narrow the filters before exporting.

        </div>

    @endif

    <div class="oc-report-filters">

        @foreach($filterLabels as $label => $value)

            <div>

                <strong>{{ $label }}:</strong>

                {{ $value }}

            </div>

        @endforeach

    </div>

    @if($selectedReport === 'registration')

        <p class="muted">

            Requested course counts include every course requested
            by each matching registration.

        </p>

    @else

        <p class="muted">

            Requests are grouped by course and training year.

            Valid and cancelled counts refer to registration status,
            not enrollment or course completion status.

        </p>

    @endif

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No.</th>

                    @foreach($report['columns'] as $label)

                        <th>{{ $label }}</th>

                    @endforeach

                </tr>

            </thead>

            <tbody>

                @forelse($rows as $row)

                    <tr>

                        <td>

                            {{ $rows->firstItem() + $loop->index }}

                        </td>

                        @foreach($report['columns'] as $field => $label)

                            <td>

                                @if($field === 'registration_status')

                                    <span class="oc-report-status
                                        {{ $row->{$field} === 'Cancelled'
                                            ? 'cancelled'
                                            : 'valid' }}">

                                        {{ $row->{$field} }}

                                    </span>

                                @else

                                    {{ $row->{$field} ?? '-' }}

                                @endif

                            </td>

                        @endforeach

                    </tr>

                @empty

                    <tr>

                        <td colspan="{{ count($report['columns']) + 1 }}"
                            class="empty-state">

                            No report records match the selected filters.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if($rows->total() > 0)

        <div class="pagination">

            <p class="muted">

                Showing

                {{ $rows->firstItem() ?? 0 }}

                to

                {{ $rows->lastItem() ?? 0 }}

                of

                {{ $rows->total() }}

                records.

            </p>

            @if($rows->previousPageUrl())

                <a href="{{ $rows->previousPageUrl() }}"
                   class="btn-secondary">

                    Previous

                </a>

            @endif

            <span class="muted">

                Page {{ $rows->currentPage() }}

                of {{ $rows->lastPage() }}

            </span>

            @if($rows->nextPageUrl())

                <a href="{{ $rows->nextPageUrl() }}"
                   class="btn-secondary">

                    Next

                </a>

            @endif

        </div>

    @endif

</div>

<div class="information-box">

    <strong>Confidentiality Notice</strong>

    <p>

        Downloaded reports are for authorized official use only.

        Report export activities are recorded in the system audit log.

    </p>

</div>

@endsection