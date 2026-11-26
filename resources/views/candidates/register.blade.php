@extends('candidates.layout')

@section('title', 'Candidate Registration')

@section('content')

<h1>Candidate Registration</h1>

<p class="muted">
    Register candidates whose applications have already
    been approved outside the system.
</p>

<form method="POST"
      action="{{ route('candidates.store') }}"
      onsubmit="return confirm('Confirm candidate registration? Submitted applications cannot be edited by Office Coordinators.');">

    @csrf

    <div class="card">

        <h2>Registration Information</h2>

        <div class="form-grid">

            <div>

                <label>Office</label>

                <input type="text"
                       value="{{ $office->name }}"
                       readonly>

            </div>

            <div>

                <label>Training Year *</label>

                    <select name="training_year_id"
                            id="training-year"
                            required>                

                    <option value="">Select Training Year</option>

                    @foreach($years as $year)

                        <option value="{{ $year->id }}"
                            @selected(old('training_year_id') == $year->id)>

                            {{ $year->year }}

                        </option>

                    @endforeach

                </select>

            </div>

        </div>

    </div>

    <div class="card">

        <h2>Personal Information</h2>

        <div class="form-grid">

            <div>

                <label>Full Name *</label>

                <input type="text"
                       name="name"
                       value="{{ old('name') }}"
                       maxlength="255"
                       required>

            </div>

            <div>

                <label>NIC Number *</label>

                <input type="text"
                       name="nic"
                       value="{{ old('nic') }}"
                       maxlength="12"
                       required>

            </div>

            <div>

                <label>Designation *</label>

                <input type="text"
                       name="designation"
                       value="{{ old('designation') }}"
                       required>

            </div>

            <div>

                <label>Department / Division</label>

                <input type="text"
                       name="department"
                       value="{{ old('department') }}">

            </div>

            <div>

                <label>Contact Number</label>

                <input type="tel"
                       name="contact_number"
                       maxlength="20"
                       value="{{ old('contact_number') }}">

            </div>

            <div>

                <label>Email Address</label>

                <input type="email"
                       name="email"
                       value="{{ old('email') }}">

            </div>

        </div>

    </div>

    <div class="card">

        <h2>Requested Courses</h2>

        <p class="muted">
            Select all courses requested by the candidate.
            There is no maximum course limit.
        </p>

        @forelse($courses as $course)

            <div class="course-item"
                data-year="{{ $course->training_year_id }}"
                style="display:none">

                <label>

                    <input type="checkbox"
                           class="course-checkbox"
                           name="courses[]"
                           value="{{ $course->id }}"
                           @checked(in_array(
                               $course->id,
                               old('courses', [])
                           ))>

                    {{ $course->code }} —
                    {{ $course->name }}

                </label>

            </div>

        @empty

            <p>No active courses are available.</p>

        @endforelse

    </div>

    <div class="card">

        <h2>Application Confirmation</h2>

        <label>

            <input type="checkbox"
                   name="offline_approval_confirmed"
                   value="1"
                   @checked(old('offline_approval_confirmed'))
                   required>

            I confirm that this candidate's application
            has been approved outside the system.

        </label>

        <p class="muted">
            Candidate information and requested courses
            cannot be edited by the Office Coordinator
            after submission.
        </p>

        <button type="submit">
            Register Candidate
        </button>

    </div>

</form>

<script>

    const yearSelect = document.getElementById('training-year');

    function filterCourses(clearHiddenSelections = false) {

        const selectedYear = yearSelect.value;

        document.querySelectorAll('.course-item')
            .forEach(function (item) {

                const checkbox = item.querySelector(
                    '.course-checkbox'
                );

                const visible =
                    item.dataset.year === selectedYear;

                item.style.display = visible
                    ? 'block'
                    : 'none';

                checkbox.disabled = !visible;

                if (!visible && clearHiddenSelections) {

                    checkbox.checked = false;
                }
            });
    }

    yearSelect.addEventListener('change', function () {

        filterCourses(true);

    });

    filterCourses();

</script>

@endsection