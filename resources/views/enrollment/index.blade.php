
@extends('scheduling.layout')

@section('title', 'Course Enrollment')

@section('content')

<style>

    .enrollment-filters {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }

    .count-label {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 13px;
    }

    .count-pending {
        background: #FEF3C7;
        color: #92400E;
    }

    .count-enrolled {
        background: #DCFCE7;
        color: #166534;
    }

    .count-pool {
        background: #DBEAFE;
        color: #1D4ED8;
    }

    @media (max-width: 900px) {

        .enrollment-filters {
            grid-template-columns: 1fr;
        }

    }

</style>

<h1>Candidate Enrollment / Pool</h1>

<nav class="workspace-tabs"
     aria-label="Candidate navigation">

    <a href="{{ route('applications.index') }}">

        All Applications

    </a>

    <a href="{{ route('enrollment.index') }}"
       class="active">

        Candidate Enrollment / Pool

    </a>

</nav>

<p class="muted">

    Enroll eligible candidates into available training schedules.

</p>

<div class="card">

    <h2>Search and Filters</h2>

    <form method="GET"
          action="{{ route('enrollment.index') }}">

        <div class="enrollment-filters">

            <div>

                <label>Candidate Name</label>

                <input type="text"
                       name="search"
                       placeholder="Search candidate"
                       value="{{ request('search') }}">

            </div>

            <div>

                <label>Training Year</label>

                <select name="year">

                    <option value="">All Years</option>

                    @foreach($years as $year)

                        <option value="{{ $year->id }}"
                            @selected(request('year') == $year->id)>

                            {{ $year->year }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div>

                <label>Office</label>

                <select name="office">

                    <option value="">All Offices</option>

                    @foreach($offices as $office)

                        <option value="{{ $office->id }}"
                            @selected(request('office') == $office->id)>

                            {{ $office->code }} -
                            {{ $office->name }}

                        </option>

                    @endforeach

                </select>

            </div>

        </div>

        <div style="margin-top:20px;">

            <button type="submit">
                Apply Filters
            </button>

            <a class="btn btn-secondary"
               href="{{ route('enrollment.index') }}">

                Reset

            </a>

        </div>

    </form>

</div>

<div class="card">

    <h2>Eligible Candidates</h2>

    <p class="muted">

        {{ $candidates->total() }} candidates awaiting enrollment.

    </p>

    <div style="overflow-x:auto;">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Candidate</th>
                    <th>Office</th>
                    <th>Year</th>
                    <th>Pending</th>
                    <th>Enrolled</th>
                    <th>Pool</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

                @forelse($candidates as $candidate)

                    <tr>

                        <td>{{ $candidate->id }}</td>

                        <td>

                            <strong>
                                {{ $candidate->name }}
                            </strong>

                            <br>

                            <small class="muted">
                                {{ $candidate->designation }}
                            </small>

                        </td>

                        <td>
                            {{ $candidate->office_name }}
                        </td>

                        <td>{{ $candidate->year }}</td>

                        <td>

                            <span class="count-label count-pending">
                                {{ $candidate->pending_count }}
                            </span>

                        </td>

                        <td>

                            <span class="count-label count-enrolled">
                                {{ $candidate->enrolled_count }}
                            </span>

                        </td>

                        <td>

                            <span class="count-label count-pool">
                                {{ $candidate->pool_count }}
                            </span>

                        </td>

                        <td>

                            <a class="btn"
                               href="{{ route('enrollment.show', $candidate->id) }}">

                                Manage Enrollment

                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="8"
                            style="text-align:center;padding:30px;">

                            No eligible candidates found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if($candidates->hasPages())

        <div style="display:flex;
                    justify-content:space-between;
                    align-items:center;
                    margin-top:20px;">

            <div>

                @if(!$candidates->onFirstPage())

                    <a class="btn btn-secondary"
                       href="{{ $candidates->previousPageUrl() }}">

                        Previous

                    </a>

                @endif

            </div>

            <span class="muted">

                Page {{ $candidates->currentPage() }}
                of {{ $candidates->lastPage() }}

            </span>

            <div>

                @if($candidates->hasMorePages())

                    <a class="btn btn-secondary"
                       href="{{ $candidates->nextPageUrl() }}">

                        Next

                    </a>

                @endif

            </div>

        </div>

    @endif

</div>

@endsection
