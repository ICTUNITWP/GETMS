
@extends('scheduling.layout')

@section('title', 'Candidate Applications')

@section('content')

<style>
    .summary-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }

    .summary-card {
        background: white;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 24px;
        margin-bottom: 24px;
    }

    .summary-number {
        color: #087E8B;
        font-size: 32px;
        font-weight: bold;
        margin-top: 12px;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .status-label {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 5px;
        font-size: 12px;
        background: #E7F5F4;
        color: #0F4C5C;
    }

    .pending-label {
        background: #FEF3C7;
        color: #92400E;
    }

    .pagination-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 20px;
        gap: 12px;
    }

    @media (max-width: 900px) {
        .summary-grid,
        .filter-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<h1>Candidate Applications</h1>

<nav class="workspace-tabs"
     aria-label="Candidate navigation">

    <a href="{{ route('applications.index') }}"
       class="active">

        All Applications

    </a>

    <a href="{{ route('enrollment.index') }}">

        Candidate Enrollment / Pool

    </a>

</nav>

<p class="muted">
    View approved candidate applications submitted
    by Office Coordinators.
</p>

<div class="summary-grid">

    <div class="summary-card">
        <span class="muted">Total Applications</span>

        <div class="summary-number">
            {{ $totalApplications }}
        </div>
    </div>

    <div class="summary-card">
        <span class="muted">Pending / Pool Applications</span>

        <div class="summary-number">
            {{ $pendingApplications }}
        </div>
    </div>

    <div class="summary-card">
        <span class="muted">Fully Processed Applications</span>

        <div class="summary-number">
            {{ $processedApplications }}
        </div>
    </div>

</div>

<div class="card">

    <h2>Search and Filters</h2>

    <form method="GET"
          action="{{ route('applications.index') }}">

        <div class="filter-grid">

            <div>
                <label>Search Candidate</label>

                <input type="text"
                       name="search"
                       maxlength="255"
                       autocomplete="off"
                       placeholder="Candidate name or NIC"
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

                            {{ !$office->active ? '(Inactive)' : '' }}

                        </option>

                    @endforeach

                </select>
            </div>

            <div>
                <label>Requested Course Status</label>

                <select name="status">

                    <option value="">All Statuses</option>

                    @foreach($statuses as $value => $label)

                        <option value="{{ $value }}"
                            @selected(request('status') === $value)>

                            {{ $label }}

                        </option>

                    @endforeach

                </select>
            </div>

        </div>

        <div style="margin-top: 20px;">

            <button type="submit">
                Apply Filters
            </button>

            <a class="btn btn-secondary"
               href="{{ route('applications.index') }}">

                Reset

            </a>

        </div>

    </form>

</div>

<div class="card">

    <h2>Registered Applications</h2>

    <p class="muted">
        {{ $applications->total() }} matching applications
    </p>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Candidate</th>
                    <th>Office</th>
                    <th>Year</th>
                    <th>Requested</th>
                    <th>Pending</th>
                    <th>Enrolled</th>
                    <th>Pool</th>
                    <th>Registration Status</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

                @forelse($applications as $application)

                    <tr>

                        <td>{{ $application->id }}</td>

                        <td>

                            <strong>
                                {{ $application->name }}
                            </strong>

                            <br>

                            <small class="muted">
                                {{ $application->designation }}
                            </small>

                        </td>

                        <td>
                            {{ $application->office_name }}
                        </td>

                        <td>{{ $application->year }}</td>

                        <td>
                            {{ $application->requested_count }}
                        </td>

                        <td>

                            <span class="status-label pending-label">

                                {{ $application->pending_count }}

                            </span>

                        </td>

                        <td>
                            {{ $application->enrolled_count }}
                        </td>

                        <td>
                            {{ $application->pool_count }}
                        </td>

                        <td>

                            <span class="status-label">

                                {{ ucfirst($application->status) }}

                            </span>

                        </td>

                        <td>

                            <a class="btn"
                               href="{{ route('applications.show', $application->id) }}">

                                View

                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="10"
                            style="text-align:center; padding:30px;">

                            No matching candidate applications found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if($applications->hasPages())

        <div class="pagination-bar">

            <div>

                @if(!$applications->onFirstPage())

                    <a class="btn btn-secondary"
                       href="{{ $applications->previousPageUrl() }}">

                        Previous

                    </a>

                @endif

            </div>

            <span class="muted">

                Page {{ $applications->currentPage() }}
                of {{ $applications->lastPage() }}

            </span>

            <div>

                @if($applications->hasMorePages())

                    <a class="btn"
                       href="{{ $applications->nextPageUrl() }}">

                        Next

                    </a>

                @endif

            </div>

        </div>

    @endif

</div>

@endsection
