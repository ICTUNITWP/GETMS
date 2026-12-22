@extends('candidates.layout')

@section('title', 'Candidate Details')

@section('content')

<div class="section-heading">

    <div>

        <h1>Candidate Details</h1>

        <p class="muted">

            View candidate registration information.

        </p>

    </div>

    <a href="{{ route('candidates.list') }}"
    class="btn btn-secondary btn-back">

        &larr; Back to Candidate List

    </a>

</div>


{{-- Registration Information --}}

<div class="card">

    <h2>Registration Information</h2>

    <div class="details-grid">

        <div class="detail-field">

            <span>Registration Reference</span>

            <strong>
                REG-{{ str_pad(
                    $candidate->id,
                    6,
                    '0',
                    STR_PAD_LEFT
                ) }}
            </strong>

        </div>

        <div class="detail-field">

            <span>Training Year</span>

            <strong>
                {{ $candidate->year }}
            </strong>

        </div>

        <div class="detail-field">

            <span>Registered Date</span>

            <strong>

                {{ \Carbon\Carbon::parse(
                    $candidate->created_at
                )->format('Y-m-d') }}

            </strong>

        </div>

        <div class="detail-field">

            <span>Office Code</span>

            <strong>
                {{ $candidate->office_code }}
            </strong>

        </div>

        <div class="detail-field">

            <span>Office Name</span>

            <strong>
                {{ $candidate->office_name }}
            </strong>

        </div>

        <div class="detail-field">

            <span>Offline Approval Confirmation</span>

            <strong>

                {{ $candidate->offline_approval_confirmed
                    ? 'Confirmed'
                    : 'Not Confirmed' }}

            </strong>

        </div>

    </div>

</div>


{{-- Candidate Personal Information --}}

<div class="card">

    <h2>Candidate Information</h2>

    <div class="details-grid">

        <div class="detail-field">

            <span>Full Name</span>

            <strong>
                {{ $candidate->name }}
            </strong>

        </div>

        <div class="detail-field">

            <span>NIC Number</span>

            <strong>
                {{ $candidate->nic }}
            </strong>

        </div>

        <div class="detail-field">

            <span>Designation</span>

            <strong>
                {{ $candidate->designation }}
            </strong>

        </div>

        <div class="detail-field">

            <span>Department / Division</span>

            <strong>
                {{ $candidate->department ?: '-' }}
            </strong>

        </div>

        <div class="detail-field">

            <span>Contact Number</span>

            <strong>
                {{ $candidate->contact_number ?: '-' }}
            </strong>

        </div>

        <div class="detail-field">

            <span>Email Address</span>

            <strong>
                {{ $candidate->email ?: '-' }}
            </strong>

        </div>

    </div>

</div>


{{-- Requested Courses --}}

<div class="card">

    <h2>Requested Training Courses</h2>

    <p class="muted">

        Total Requested Courses:
        {{ $requestedCourses->count() }}

    </p>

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

                @forelse($requestedCourses as $course)

                    <tr>

                        <td>
                            {{ $loop->iteration }}
                        </td>

                        <td>
                            {{ $course->code }}
                        </td>

                        <td>
                            {{ $course->name }}
                        </td>

                        <td>
                            {{ $candidate->year }}
                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="4"
                            class="empty-state">

                            No requested courses found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>


{{-- Read-Only Notice --}}

<div class="information-box">

    <strong>Read-Only Registration</strong>

    <p>

        Office Coordinators cannot modify registered candidate
        information or requested training courses.

        Please contact the authorized PTR Officer if a correction
        is required.

    </p>

</div>

@endsection