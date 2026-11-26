@extends('scheduling.layout')

@section('title', 'Annual Course Offerings')

@section('content')

<h1>Annual Course Offerings</h1>

<p class="muted">
    Select the courses available for each training year.
</p>

<div class="card">

    <h2>Create Annual Offering</h2>

    <form method="POST"
          action="{{ route('offerings.store') }}">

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

        <button type="submit">Create Offering</button>

    </form>

</div>

<div class="card">

    <h2>Available Course Offerings</h2>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>No.</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Training Year</th>
                </tr>

            </thead>

            <tbody>

                @forelse($offerings as $offering)

                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $offering->code }}</td>
                        <td>{{ $offering->name }}</td>
                        <td>{{ $offering->year }}</td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="4">
                            No annual course offerings found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

@endsection