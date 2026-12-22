
@extends('scheduling.layout')

@section('title', 'Mark Daily Attendance')

@section('content')

<style>

    .mark-summary {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 15px;
        margin: 24px 0;
    }

    .mark-summary-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 20px;
    }

    .mark-summary-card h2 {
        margin: 10px 0 0;
        font-size: 30px;
    }

    .mark-summary-card p {
        color: #64748B;
        margin: 0;
        font-size: 14px;
    }

    .attendance-options {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
    }

    .attendance-option {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        border: 1px solid #CBD5E1;
        border-radius: 6px;
        cursor: pointer;
    }

    .attendance-option input {
        width: auto;
        margin: 0;
    }

    .option-present {
        color: #166534;
        background: #F0FDF4;
    }

    .option-absent {
        color: #991B1B;
        background: #FEF2F2;
    }

    .attendance-warning {
        background: #FFFBEB;
        color: #92400E;
        border: 1px solid #FDE68A;
        border-radius: 8px;
        padding: 18px;
        margin: 20px 0;
    }

    .attendance-progress-track {
        display: flex;
        height: 8px;
        background: #E2E8F0;
        border-radius: 6px;
        overflow: hidden;
    }

    @media (max-width: 1000px) {

        .mark-summary {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 600px) {

        .mark-summary {
            grid-template-columns: 1fr;
        }
    }

</style>


<a href="{{ route('attendance.show', $schedule->id) }}"
   class="btn btn-secondary btn-back">

    &larr; Back to Schedule Attendance

</a>

<h1>Mark Daily Attendance</h1>


{{-- Training information --}}

<div class="card">

    <h2>{{ $course->name }}</h2>

    <div class="form-grid">

        <div>

            <label>Schedule Code</label>

            <p>{{ $schedule->schedule_code }}</p>

        </div>

        <div>

            <label>Training Day</label>

            <p>Day {{ $day->day_number }}</p>

        </div>

        <div>

            <label>Training Date</label>

            <p>{{ $day->training_date }}</p>

        </div>

        <div>

            <label>Training Time</label>

            <p>

                {{ substr($day->start_time, 0, 5) }}

                -

                {{ substr($day->end_time, 0, 5) }}

            </p>

        </div>

        <div>

            <label>Venue</label>

            <p>{{ $schedule->venue }}</p>

        </div>

    </div>

</div>


{{-- Live attendance counters --}}

<div class="mark-summary">

    <div class="mark-summary-card">

        <p>Total Candidates</p>

        <h2 style="color:#087E8B;">

            {{ $candidates->count() }}

        </h2>

    </div>

    <div class="mark-summary-card">

        <p>Present</p>

        <h2 id="presentCount"
            style="color:#16A34A;">0</h2>

    </div>

    <div class="mark-summary-card">

        <p>Absent</p>

        <h2 id="absentCount"
            style="color:#DC2626;">0</h2>

    </div>

    <div class="mark-summary-card">

        <p>Not Marked</p>

        <h2 id="unmarkedCount"
            style="color:#D97706;">

            {{ $candidates->count() }}

        </h2>

    </div>

</div>


{{-- Attendance marking form --}}

<div class="card">

    <h2>Candidate Attendance</h2>

    <p class="muted">

        Select Present or Absent for every
        eligible candidate.

    </p>

    <div class="attendance-progress-track">

        <div id="presentProgress"
             style="
                 width:0%;
                 background:#16A34A;
             "></div>

        <div id="absentProgress"
             style="
                 width:0%;
                 background:#DC2626;
             "></div>

    </div>

    <p id="progressText"
       class="muted">

        0 of {{ $candidates->count() }} candidates marked.

    </p>


    <form method="POST"

          id="attendanceForm"

          action="{{ route('attendance.save', [
              $schedule->id,
              $day->id
          ]) }}">

        @csrf

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>No.</th>

                        <th>Candidate Name</th>

                        <th>Designation</th>

                        <th>Office</th>

                        <th>Attendance</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse($candidates as $candidate)

                        <tr>

                            <td>

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                <strong>

                                    {{ $candidate->candidate_name }}

                                </strong>

                            </td>

                            <td>

                                {{ $candidate->designation }}

                            </td>

                            <td>

                                {{ $candidate->office_name }}

                            </td>

                            <td>

                                <div class="attendance-options">

                                    <label class="
                                        attendance-option
                                        option-present
                                    ">

                                        <input
                                            type="radio"

                                            name="attendance[{{ $candidate->enrollment_id }}]"

                                            value="present"

                                            class="attendance-radio"

                                            @checked(
                                                old(
                                                    'attendance.'
                                                    . $candidate->enrollment_id
                                                ) === 'present'
                                            )

                                            required
                                        >

                                        Present

                                    </label>


                                    <label class="
                                        attendance-option
                                        option-absent
                                    ">

                                        <input
                                            type="radio"

                                            name="attendance[{{ $candidate->enrollment_id }}]"

                                            value="absent"

                                            class="attendance-radio"

                                            @checked(
                                                old(
                                                    'attendance.'
                                                    . $candidate->enrollment_id
                                                ) === 'absent'
                                            )

                                            required
                                        >

                                        Absent

                                    </label>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5"
                                class="muted">

                                No eligible candidates
                                are available for this
                                training day.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- Finalization warning --}}

        <div class="attendance-warning">

            <strong>Important:</strong>

            <p>

                Attendance cannot be edited
                after final submission.

            </p>


            @if((int) $day->day_number === 1)

                <p>

                    Candidates marked Absent on the first
                    training day will automatically receive
                    Absent enrollment status.

                    They cannot attend subsequent days
                    or re-enroll for the same course
                    during the same training year.

                </p>

            @else

                <p>

                    Only candidates who were Present on
                    the first training day and remain
                    actively enrolled are eligible.

                </p>

                <p>

                    Absence on this training day will be
                    recorded as daily attendance only.

                    It will not automatically change the
                    candidate's enrollment status.

                </p>

            @endif

            @if($candidates->isEmpty())

                <p>

                    This training day will be
                    finalized with zero eligible
                    candidates.

                </p>

            @endif

        </div>


        <label style="
            display:flex;
            align-items:center;
            gap:10px;
            margin-bottom:20px;
        ">

            <input
                type="checkbox"

                id="confirmFinalization"

                name="confirm_finalization"

                value="1"

                style="width:auto;"

                required
            >

            I confirm that the attendance
            information is accurate and ready
            for final submission.

        </label>


        <div style="
            display:flex;
            gap:12px;
            flex-wrap:wrap;
        ">

            <button
                type="button"

                id="resetAttendance"

                class="btn btn-secondary">

                Reset Selections

            </button>

            <a href="{{ route(
                'attendance.show',
                $schedule->id
            ) }}"
               class="btn btn-secondary">

                Cancel

            </a>

            <button
                type="submit"

                id="finalizeButton"

                disabled>

                Finalize Attendance

            </button>

        </div>

    </form>

</div>


<script>

    const totalCandidates =
        {{ $candidates->count() }};

    const form =
        document.getElementById('attendanceForm');

    const confirmation =
        document.getElementById(
            'confirmFinalization'
        );

    const finalizeButton =
        document.getElementById(
            'finalizeButton'
        );

    let submitting = false;


    function updateAttendanceCounters() {

        const present = form.querySelectorAll(

            '.attendance-radio[value="present"]:checked'

        ).length;

        const absent = form.querySelectorAll(

            '.attendance-radio[value="absent"]:checked'

        ).length;

        const marked = present + absent;

        const unmarked =
            totalCandidates - marked;

        document.getElementById(
            'presentCount'
        ).textContent = present;

        document.getElementById(
            'absentCount'
        ).textContent = absent;

        document.getElementById(
            'unmarkedCount'
        ).textContent = unmarked;

        document.getElementById(
            'progressText'
        ).textContent =

            marked + ' of ' +
            totalCandidates +
            ' candidates marked.';

        const presentPercentage =
            totalCandidates > 0
                ? present / totalCandidates * 100
                : 0;

        const absentPercentage =
            totalCandidates > 0
                ? absent / totalCandidates * 100
                : 0;

        document.getElementById(
            'presentProgress'
        ).style.width = presentPercentage + '%';

        document.getElementById(
            'absentProgress'
        ).style.width = absentPercentage + '%';

        finalizeButton.disabled =

            unmarked !== 0 ||
            !confirmation.checked ||
            submitting;
    }


    form.querySelectorAll(
        '.attendance-radio'
    ).forEach(radio => {

        radio.addEventListener(
            'change',
            updateAttendanceCounters
        );

    });


    confirmation.addEventListener(

        'change',

        updateAttendanceCounters

    );


    document.getElementById(
        'resetAttendance'
    ).addEventListener('click', function () {

        form.querySelectorAll(
            '.attendance-radio'
        ).forEach(radio => {

            radio.checked = false;

        });

        confirmation.checked = false;

        updateAttendanceCounters();

    });


    form.addEventListener(
        'submit',
        function (event) {

            updateAttendanceCounters();

            if (
                submitting ||
                finalizeButton.disabled
            ) {

                event.preventDefault();

                return;
            }

            const confirmed = window.confirm(

                'Are you sure you want to finalize ' +
                'this attendance? This action cannot ' +
                'be undone.'

            );

            if (!confirmed) {

                event.preventDefault();

                return;
            }

            submitting = true;

            finalizeButton.disabled = true;

            finalizeButton.textContent =
                'Saving Attendance...';
        }
    );


    updateAttendanceCounters();

</script>

@endsection
