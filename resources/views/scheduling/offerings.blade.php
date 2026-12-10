@extends('scheduling.layout')

@section('title', 'Training Management')

@section('content')

<h1>Training Management</h1>

<p class="muted">
    Manage annual course offerings and their training schedules.
</p>

<div class="card">

    <h2>Offer a Course</h2>

    <form method="POST" action="{{ route('offerings.store') }}">

        @csrf

        <div class="form-grid">

            <div>

                <label>Course *</label>

                <select name="course_id" required>

                    <option value="">Select Course</option>

                    @foreach($courses as $course)

                        <option value="{{ $course->id }}"
                            @selected(old('course_id') == $course->id)>

                            {{ $course->code }} —
                            {{ $course->name }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div>

                <label>Training Year *</label>

                <select name="training_year_id" required>

                    <option value="">Select Year</option>

                    @foreach($years as $year)

                        <option value="{{ $year->id }}"
                            @selected(old('training_year_id') == $year->id)>

                            {{ $year->year }}

                        </option>

                    @endforeach

                </select>

            </div>

        </div>

        <br>

        <button type="submit">
            + Offer Course
        </button>

    </form>

</div>

<div class="card">

    <h2>Annual Course Offerings</h2>

    <form method="GET" action="{{ route('offerings.index') }}">

        <div class="form-grid">

            <div>

                <label>Training Year</label>

                <select name="year">

                    <option value="">All Years</option>

                    @foreach($filterYears as $year)

                        <option value="{{ $year->id }}"
                            @selected(request('year') == $year->id)>

                            {{ $year->year }}

                        </option>

                    @endforeach

                </select>

            </div>

        </div>

        <div class="workspace-actions">

            <button type="submit">
                Apply Filter
            </button>

            <a href="{{ route('offerings.index') }}"
               class="btn btn-secondary">
                Reset
            </a>

        </div>

    </form>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>No.</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Training Year</th>
                    <th>Schedules</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody>

                @forelse($offerings as $offering)

                    <tr>

                        <td>{{ $loop->iteration }}</td>

                        <td>{{ $offering->code }}</td>

                        <td>{{ $offering->name }}</td>

                        <td>{{ $offering->year }}</td>

                        <td>{{ $offering->schedule_count }}</td>

                        <td>

                            <div class="workspace-actions">

                                <a class="btn btn-secondary"
                                   href="{{ route('schedules.index', [
                                       'offering' => $offering->id
                                   ]) }}">

                                    View Schedules

                                </a>

                                @if(
                                    $offering->course_active &&
                                    $offering->year >= now('Asia/Colombo')->year
                                )

                                    <a class="btn"
                                       href="{{ route('schedules.create', [
                                           'offering' => $offering->id
                                       ]) }}">

                                        + Add Schedule

                                    </a>

                                @endif

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6">
                            No annual course offerings found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

<div class="card">

    <h2>Training Overview</h2>

    <p class="muted">
        View training activities across all course offerings.
    </p>

    <div class="workspace-actions">

        <a class="btn btn-secondary"
           href="{{ route('schedules.index') }}">
            All Schedules
        </a>

        <a class="btn btn-secondary"
           href="{{ route('attendance.index') }}">
            All Attendance
        </a>

        <a class="btn btn-secondary"
           href="{{ route('costs.index') }}">
            All Costs
        </a>

    </div>

</div>

@endsection