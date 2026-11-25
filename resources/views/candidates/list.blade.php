@extends('candidates.layout')

@section('title', 'Candidate List')

@section('content')

<h1>Candidate List</h1>

<p class="muted">
    View registered candidates belonging to your office.
</p>

<div class="card">

    <form method="GET"
          action="{{ route('candidates.list') }}">

        <div class="form-grid">

            <div>

                <label>Search Candidate Name</label>

                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Enter candidate name">

            </div>

            <div>

                <label>Training Year</label>

                <select name="year">

                    <option value="">All Years</option>

                    @foreach($years as $year)

                        <option value="{{ $year->year }}"
                            @selected(request('year') == $year->year)>

                            {{ $year->year }}

                        </option>

                    @endforeach

                </select>

            </div>

        </div>

        <br>

        <button type="submit">Search</button>

        <a href="{{ route('candidates.list') }}"
           style="margin-left:15px;color:#087E8B">

            Reset

        </a>

    </form>

</div>

<div class="card">

    <h2>Registered Candidates</h2>

    <p>
        Total Records: {{ $candidates->total() }}
    </p>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No.</th>
                    <th>Full Name</th>
                    <th>NIC</th>
                    <th>Designation</th>
                    <th>Department</th>
                    <th>Year</th>
                    <th>Registered Date</th>

                </tr>

            </thead>

            <tbody>

                @forelse($candidates as $candidate)

                    <tr>

                        <td>
                            {{ $candidates->firstItem() + $loop->index }}
                        </td>

                        <td>{{ $candidate->name }}</td>

                        <td>{{ $candidate->nic }}</td>

                        <td>{{ $candidate->designation }}</td>

                        <td>{{ $candidate->department ?? '-' }}</td>

                        <td>{{ $candidate->year }}</td>

                        <td>
                            {{ \Carbon\Carbon::parse($candidate->created_at)->format('Y-m-d') }}
                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="7">
                            No candidates found.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="pagination">

        @if($candidates->previousPageUrl())

            <a href="{{ $candidates->previousPageUrl() }}">
                Previous
            </a>

        @endif

        Page {{ $candidates->currentPage() }}
        of {{ $candidates->lastPage() }}

        @if($candidates->nextPageUrl())

            <a href="{{ $candidates->nextPageUrl() }}">
                Next
            </a>

        @endif

    </div>

</div>

@endsection