@extends('candidates.layout')

@section('title', 'Candidate Registration')

@section('content')

<style>

    .registration-notice {

        background: #E7F5F4;
        color: #0F4C5C;
        padding: 16px;
        border-radius: 8px;
        margin-bottom: 24px;
        line-height: 1.6;

    }

    .registration-required {

        color: #B91C1C;

    }

    .course-toolbar {

        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;

    }

    .course-count {

        background: #E7F5F4;
        color: #0F4C5C;
        border-radius: 6px;
        padding: 10px 16px;
        font-weight: bold;

    }

    .course-empty {

        background: #F6F9FB;
        color: #64748B;
        padding: 20px;
        border-radius: 6px;

    }

    .registration-actions {

        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 15px;
        margin-top: 20px;

    }

    .registration-cancel {

        color: #087E8B;
        text-decoration: none;

    }

    button:disabled {

        opacity: 0.5;
        cursor: not-allowed;

    }

</style>


<h1>Candidate Registration</h1>

<p class="muted">

    Register candidates whose applications have
    already received the required office approval.

</p>


<div class="registration-notice">

    <strong>Important:</strong>

    Candidate details and requested courses cannot
    be edited by Office Coordinators after submission.

    Please verify all information before registration.

</div>


@if($errors->any())

    <div class="registration-notice">

        Please re-enter the candidate's personal
        information.

        For confidentiality, personal information
        is not retained after validation errors.

    </div>

@endif


<noscript>

    <div class="error">

        JavaScript must be enabled to use
        the candidate registration form.

    </div>

</noscript>


@php

    $previousCourses = old('courses', []);

    if (!is_array($previousCourses)) {

        $previousCourses = [];

    }

@endphp


<form id="candidate-registration-form"
      method="POST"
      action="{{ route('candidates.store') }}"
      autocomplete="off">

    @csrf


    {{-- Registration Information --}}

    <div class="card">

        <h2>Registration Information</h2>

        <div class="form-grid">

            <div>

                <label>Office Code</label>

                <input type="text"
                       value="{{ $office->code }}"
                       readonly>

            </div>


            <div>

                <label>Office Name</label>

                <input type="text"
                       value="{{ $office->name }}"
                       readonly>

            </div>


            <div>

                <label for="training-year">

                    Training Year
                    <span class="registration-required">*</span>

                </label>

                <select name="training_year_id"
                        id="training-year"
                        required>

                    <option value="">

                        Select Training Year

                    </option>

                    @foreach($years as $year)

                        <option value="{{ $year->id }}"
                            @selected(
                                old('training_year_id')
                                == $year->id
                            )>

                            {{ $year->year }}

                        </option>

                    @endforeach

                </select>

                @if($years->isEmpty())

                    <p class="muted">

                        No training years are currently
                        open for registration.

                    </p>

                @endif

            </div>

        </div>

    </div>


    {{-- Candidate Personal Information --}}

    <div class="card">

        <h2>Candidate Personal Information</h2>

        <div class="form-grid">

            <div>

                <label for="candidate-name">

                    Full Name
                    <span class="registration-required">*</span>

                </label>

                <input type="text"
                       id="candidate-name"
                       name="name"
                       maxlength="255"
                       required>

            </div>


            <div>

                <label for="candidate-nic">

                    NIC Number
                    <span class="registration-required">*</span>

                </label>

                <input type="text"
                       id="candidate-nic"
                       name="nic"
                       maxlength="12"
                       autocomplete="off"
                       placeholder="Old or new NIC number"
                       required>

                <p class="muted">

                    Enter the 10-character old NIC
                    or 12-digit new NIC.

                </p>

            </div>


            <div>

                <label for="candidate-designation">

                    Designation
                    <span class="registration-required">*</span>

                </label>

                <input type="text"
                       id="candidate-designation"
                       name="designation"
                       maxlength="255"
                       required>

            </div>


            <div>

                <label for="candidate-department">

                    Department / Division

                </label>

                <input type="text"
                       id="candidate-department"
                       name="department"
                       maxlength="255">

            </div>


            <div>

                <label for="candidate-contact">

                    Contact Number

                </label>

                <input type="tel"
                       id="candidate-contact"
                       name="contact_number"
                       maxlength="20">

            </div>


            <div>

                <label for="candidate-email">

                    Email Address

                </label>

                <input type="email"
                       id="candidate-email"
                       name="email"
                       maxlength="255">

            </div>

        </div>

    </div>


    {{-- Requested Courses --}}

    <div class="card">

        <h2>Requested Courses</h2>

        <p class="muted">

            Select all courses requested in the
            approved application.

            There is no maximum course limit.

        </p>


        <div class="course-toolbar">

            <span class="course-count">

                Selected Courses:

                <span id="selected-course-count"
                      aria-live="polite">

                    0

                </span>

            </span>


            <button type="button"
                    id="select-all-courses"
                    disabled>

                Select All

            </button>


            <button type="button"
                    id="clear-all-courses"
                    disabled>

                Clear Selection

            </button>

        </div>


        <div id="course-empty-message"
             class="course-empty">

            Select a training year to view
            available courses.

        </div>


        @foreach($courses as $course)

            <div class="course-item"
                 data-year="{{ $course->training_year_id }}"
                 style="display:none;">

                <label>

                    <input type="checkbox"
                           class="course-checkbox"
                           name="courses[]"
                           value="{{ $course->id }}"
                           disabled
                           @checked(
                               in_array(
                                   $course->id,
                                   $previousCourses
                               )
                           )>

                    {{ $course->code }}

                    —

                    {{ $course->name }}

                </label>

            </div>

        @endforeach

    </div>


    {{-- Application Confirmation --}}

    <div class="card">

        <h2>Application Confirmation</h2>

        <label>

            <input type="checkbox"
                   id="approval-confirmation"
                   name="offline_approval_confirmed"
                   value="1"
                   required>

            I confirm that this candidate's
            application has received the required
            offline approval.

        </label>


        <div class="registration-notice">

            Once submitted, the registration
            cannot be modified by the
            Office Coordinator.

            Requested courses will be forwarded
            to PTR Officers for further processing.

        </div>


        <div class="registration-actions">

            <button type="submit"
                    id="register-candidate-button"
                    disabled>

                Register Candidate

            </button>


            <a href="{{ route('oc.dashboard') }}"
            class="btn btn-secondary btn-back">

                &larr; Back to Dashboard

            </a>

        </div>

    </div>

</form>


<script>

    const registrationForm =
        document.getElementById(
            'candidate-registration-form'
        );

    const yearSelect =
        document.getElementById(
            'training-year'
        );

    const courseItems =
        document.querySelectorAll(
            '.course-item'
        );

    const courseCount =
        document.getElementById(
            'selected-course-count'
        );

    const emptyMessage =
        document.getElementById(
            'course-empty-message'
        );

    const selectAllButton =
        document.getElementById(
            'select-all-courses'
        );

    const clearAllButton =
        document.getElementById(
            'clear-all-courses'
        );

    const approvalCheckbox =
        document.getElementById(
            'approval-confirmation'
        );

    const submitButton =
        document.getElementById(
            'register-candidate-button'
        );

    let submitting = false;


    function availableCheckboxes() {

        return Array.from(

            document.querySelectorAll(
                '.course-checkbox'
            )

        ).filter(function (checkbox) {

            return !checkbox.disabled;

        });

    }


    function updateSelectedCount() {

        const available = availableCheckboxes();

        const selected = available.filter(
            function (checkbox) {

                return checkbox.checked;

            }
        );

        courseCount.textContent = selected.length;

        selectAllButton.disabled =
            submitting || available.length === 0;

        clearAllButton.disabled =
            submitting || selected.length === 0;

        submitButton.disabled =

            submitting ||

            !yearSelect.value ||

            selected.length === 0 ||

            !approvalCheckbox.checked;

    }


    function filterCourses(clearHiddenSelections = false) {

        const selectedYear = yearSelect.value;

        let availableCount = 0;

        courseItems.forEach(function (item) {

            const checkbox =
                item.querySelector('.course-checkbox');

            const visible =
                selectedYear !== '' &&
                item.dataset.year === selectedYear;

            item.style.display =
                visible ? 'block' : 'none';

            checkbox.disabled = !visible;

            if (visible) {

                availableCount++;

            }

            if (!visible && clearHiddenSelections) {

                checkbox.checked = false;

            }

        });


        if (!selectedYear) {

            emptyMessage.style.display = 'block';

            emptyMessage.textContent =
                'Select a training year to view available courses.';

        } else if (availableCount === 0) {

            emptyMessage.style.display = 'block';

            emptyMessage.textContent =
                'No available courses were found for the selected training year.';

        } else {

            emptyMessage.style.display = 'none';

        }

        updateSelectedCount();

    }


    yearSelect.addEventListener(
        'change',
        function () {

            filterCourses(true);

        }
    );


    document.querySelectorAll('.course-checkbox')
        .forEach(function (checkbox) {

            checkbox.addEventListener(
                'change',
                updateSelectedCount
            );

        });


    selectAllButton.addEventListener(
        'click',
        function () {

            availableCheckboxes()
                .forEach(function (checkbox) {

                    checkbox.checked = true;

                });

            updateSelectedCount();

        }
    );


    clearAllButton.addEventListener(
        'click',
        function () {

            availableCheckboxes()
                .forEach(function (checkbox) {

                    checkbox.checked = false;

                });

            updateSelectedCount();

        }
    );


    approvalCheckbox.addEventListener(
        'change',
        updateSelectedCount
    );


    registrationForm.addEventListener(
        'submit',
        function (event) {

            if (submitting) {

                event.preventDefault();

                return;

            }

            const selected = availableCheckboxes()
                .filter(function (checkbox) {

                    return checkbox.checked;

                });

            if (selected.length === 0) {

                event.preventDefault();

                alert('Please select at least one course.');

                return;

            }

            if (!approvalCheckbox.checked) {

                event.preventDefault();

                alert('Please confirm the offline application approval.');

                return;

            }

            const selectedYear =
                yearSelect.options[
                    yearSelect.selectedIndex
                ].textContent.trim();


            const confirmed = confirm(

                'Confirm Candidate Registration?\n\n' +

                'Training Year: ' + selectedYear + '\n' +

                'Selected Courses: ' + selected.length + '\n\n' +

                'Registration details cannot be edited after submission.'

            );

            if (!confirmed) {

                event.preventDefault();

                return;

            }


            submitting = true;

            submitButton.textContent = 'Registering...';

            updateSelectedCount();

        }
    );


    window.addEventListener('pageshow', function () {

        submitting = false;

        submitButton.textContent = 'Register Candidate';

        filterCourses();

    });


    filterCourses();

</script>

@endsection