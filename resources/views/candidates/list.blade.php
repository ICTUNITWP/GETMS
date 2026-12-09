@extends('candidates.layout')

@section('title', 'Candidate List')

@section('content')

<h1>Candidate List</h1>

<p class="muted">
    View registered candidates belonging to your office.
</p>

<div class="card">

    <h3>{{ $office->name }}</h3>

    <p class="muted">
        Office Code: {{ $office->code }}
    </p>

</div>

<div class="card">

    <h2>Search and Filter</h2>

    <form method="GET"
          action="{{ route('candidates.list') }}"
          autocomplete="off">

        <div class="form-grid">

            <div>

                <label for="search">
                    Candidate Name
                </label>

                <input type="text"
                       id="search"
                       name="search"
                       maxlength="100"
                       value="{{ $filters['search'] ?? '' }}"
                       placeholder="Enter candidate name">

            </div>

            <div>

                <label for="year">
                    Training Year
                </label>

                <select name="year" id="year">

                    <option value="">
                        All Years
                    </option>

                    @foreach($years as $year)

                        <option value="{{ $year->year }}"
                            @selected(
                                ($filters['year'] ?? '') == $year->year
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

                    <option value="">
                        All Courses
                    </option>

                    @foreach($courses as $course)

                        <option value="{{ $course->id }}"
                            @selected(
                                ($filters['course_id'] ?? '') == $course->id
                            )>

                            {{ $course->code }} -
                            {{ $course->name }}

                        </option>

                    @endforeach

                </select>

            </div>

        </div>

        <div class="action-row">

            <button type="submit">
                Search
            </button>

            <a href="{{ route('candidates.list') }}"
               class="btn-secondary">

                Reset Filters

            </a>

        </div>

    </form>

</div>

<div class="card">

    <div class="section-heading">

        <div>

            <h2>Registered Candidates</h2>

            <p class="muted">

                Total Records:
                {{ number_format($candidates->total()) }}

            </p>

        </div>

        <a href="{{ route('candidates.register') }}"
           class="btn-primary">

            + Register Candidate

        </a>

    </div>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No.</th>

                    <th>Candidate Name</th>

                    <th>NIC</th>

                    <th>Designation</th>

                    <th>Department</th>

                    <th>Year</th>

                    <th>Requested Courses</th>

                    <th>Registered Date</th>

                    <th>Action</th>

                </tr>

            </thead>

            <tbody>

                @forelse($candidates as $candidate)

                    <tr>

                        <td>

                            {{ $candidates->firstItem() + $loop->index }}

                        </td>

                        <td>

                            {{ $candidate->name }}

                        </td>

                        <td style="white-space: nowrap;">

                            {{ $candidate->masked_nic }}

                        </td>

                        <td>

                            {{ $candidate->designation }}

                        </td>

                        <td>

                            {{ $candidate->department ?: '-' }}

                        </td>

                        <td>

                            {{ $candidate->year }}

                        </td>

                        <td>

                            <span class="count-badge">

                                {{ $candidate->requested_courses }}

                            </span>

                        </td>

                        <td>

                            {{ \Carbon\Carbon::parse(
                                $candidate->created_at
                            )->format('Y-m-d') }}

                        </td>

                        <td>

                            <a href="{{ route(
                                'candidates.show',
                                ['registration' => $candidate->id]
                            ) }}"
                               class="btn-small">

                                View Details

                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="9"
                            class="empty-state">

                            No registered candidates found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if($candidates->total() > 0)

        <div class="pagination">

            <p class="muted">

                Showing
                {{ $candidates->firstItem() ?? 0 }}
                to
                {{ $candidates->lastItem() ?? 0 }}
                of
                {{ $candidates->total() }}
                records.

            </p>

            @if($candidates->previousPageUrl())

                <a href="{{ $candidates->previousPageUrl() }}"
                   class="btn-secondary">

                    Previous

                </a>

            @endif

            <span class="muted">

                Page {{ $candidates->currentPage() }}
                of {{ $candidates->lastPage() }}

            </span>

            @if($candidates->nextPageUrl())

                <a href="{{ $candidates->nextPageUrl() }}"
                   class="btn-secondary">

                    Next

                </a>

            @endif

        </div>

    @endif

</div>

@endsection