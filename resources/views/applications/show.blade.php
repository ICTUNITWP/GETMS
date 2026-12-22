
@extends('scheduling.layout')

@section('title', 'Candidate Details')

@section('content')

<style>

    .details-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
    }

    .detail-item {
        padding-bottom: 14px;
        border-bottom: 1px solid #E2E8F0;
    }

    .detail-label {
        display: block;
        color: #64748B;
        font-size: 13px;
        margin-bottom: 8px;
    }

    .detail-value {
        font-size: 15px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .course-status {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 5px;
        font-size: 13px;
        background: #F1F5F9;
        color: #475569;
    }

    .status-pending_enrollment,
    .status-pool {
        background: #FEF3C7;
        color: #92400E;
    }

    .status-enrolled {
        background: #DBEAFE;
        color: #1D4ED8;
    }

    .status-completed {
        background: #DCFCE7;
        color: #166534;
    }

    .status-absent,
    .status-cancelled {
        background: #FEE2E2;
        color: #991B1B;
    }

    @media (max-width: 900px) {

        .details-grid {
            grid-template-columns: 1fr;
        }

    }

</style>

<a href="{{ route('applications.index') }}"
   class="btn btn-secondary btn-back">

    &larr; Back to Applications

</a>

<h1>Candidate Details</h1>

@if(
    $candidate->status === 'registered' &&
    $candidate->year >= now('Asia/Colombo')->year
)

    <div style="margin-bottom:20px;">

        <a class="btn"
           href="{{ route('enrollment.show', $candidate->id) }}">

            Manage Enrollment

        </a>

    </div>

@endif

<p class="muted">

    Application ID: {{ $candidate->id }}

</p>

<div class="card">

    <h2>Personal and Employment Information</h2>

    <div class="details-grid">

        <div class="detail-item">

            <span class="detail-label">Full Name</span>

            <span class="detail-value">
                {{ $candidate->name }}
            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">NIC Number</span>

            <span class="detail-value">
                {{ $candidate->nic }}
            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">Designation</span>

            <span class="detail-value">
                {{ $candidate->designation }}
            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">Department</span>

            <span class="detail-value">
                {{ $candidate->department ?? 'Not provided' }}
            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">Contact Number</span>

            <span class="detail-value">
                {{ $candidate->contact_number ?? 'Not provided' }}
            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">Email</span>

            <span class="detail-value">
                {{ $candidate->email ?? 'Not provided' }}
            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">Office</span>

            <span class="detail-value">

                {{ $candidate->office_code }} -
                {{ $candidate->office_name }}

            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">Training Year</span>

            <span class="detail-value">
                {{ $candidate->year }}
            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">Registration Status</span>

            <span class="detail-value">

                {{ ucfirst($candidate->status) }}

            </span>

        </div>

    </div>

</div>

<div class="card">

    <h2>Application Information</h2>

    <div class="details-grid">

        <div class="detail-item">

            <span class="detail-label">Registered By</span>

            <span class="detail-value">

                {{ $candidate->registered_by_name }}

            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">Registration Date</span>

            <span class="detail-value">

                {{ \Carbon\Carbon::parse($candidate->created_at)->format('Y-m-d H:i') }}

            </span>

        </div>

        <div class="detail-item">

            <span class="detail-label">Offline Approval</span>

            <span class="detail-value">

                {{ $candidate->offline_approval_confirmed
                    ? 'Confirmed'
                    : 'Not Confirmed' }}

            </span>

        </div>

    </div>

</div>

<div class="card">

    <h2>Requested Courses ({{ $courses->count() }})</h2>

    <p class="muted">

        Requested courses cannot be modified after submission.

    </p>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>No.</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Status</th>
                </tr>

            </thead>

            <tbody>

                @forelse($courses as $course)

                    <tr>

                        <td>{{ $loop->iteration }}</td>

                        <td>{{ $course->course_code }}</td>

                        <td>{{ $course->course_name }}</td>

                        <td>

                            <span class="course-status status-{{ $course->status }}">

                                {{ ucwords(str_replace('_', ' ', $course->status)) }}

                            </span>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="4">

                            No requested courses found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

<div class="card">

    <h2>Training and Enrollment History</h2>

    <p class="muted">

        Enrollment records across all training years.

    </p>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>
                    <th>Year</th>
                    <th>Course</th>
                    <th>Schedule</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                </tr>

            </thead>

            <tbody>

                @forelse($history as $record)

                    <tr>

                        <td>{{ $record->year }}</td>

                        <td>{{ $record->course_name }}</td>

                        <td>{{ $record->schedule_code }}</td>

                        <td>{{ $record->start_date }}</td>

                        <td>{{ $record->end_date }}</td>

                        <td>

                            <span class="course-status status-{{ $record->status }}">

                                {{ ucwords(str_replace('_', ' ', $record->status)) }}

                            </span>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6"
                            style="text-align:center; padding:25px;">

                            No enrollment history available.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>


<div class="card">

    <h2>Registration Management</h2>

    @if($candidate->status === 'registered')

        <p class="muted">

            Invalid candidate registrations may be
            cancelled by an authorized PTR Officer.

        </p>

        <div style="
            border:1px solid #FECACA;
            border-radius:8px;
            padding:20px;
            background:#FFF7F7;
        ">

            <h3 style="
                color:#991B1B;
                margin-top:0;
            ">

                Cancel Registration

            </h3>

            <p>

                Registration cancellation will cancel
                associated course requests and active
                enrollments while preserving historical
                records.

            </p>

            <ul>

                <li>
                    Cancellation reason is mandatory.
                </li>

                <li>
                    Attendance must not have been recorded.
                </li>

                <li>
                    MFA verification is required.
                </li>

                <li>
                    The candidate may be registered again
                    after successful cancellation.
                </li>

            </ul>

            @if(!$cancellationEligibility['eligible'])

                <div style="
                    background:#FEE2E2;
                    border:1px solid #FECACA;
                    border-radius:8px;
                    padding:15px;
                    color:#991B1B;
                    margin:15px 0;
                ">

                    <strong>
                        Registration Cancellation Restricted
                    </strong>

                    <p>

                        {{ $cancellationEligibility['message'] }}

                    </p>

                </div>

            @else

                <div style="
                    background:#E7F5F4;
                    border:1px solid #B8DEDA;
                    border-radius:8px;
                    padding:15px;
                    color:#0F4C5C;
                    margin:15px 0;
                ">

                    <strong>
                        Attendance Eligibility Verified
                    </strong>

                    <p>

                        {{ $cancellationEligibility['message'] }}

                    </p>

                </div>

            @endif


            <button type="button"
                    disabled
                    style="
                        background:#DC2626;
                        color:white;
                        opacity:0.5;
                        cursor:not-allowed;
                    ">

                Cancel Registration

            </button>


            @if(
                $cancellationEligibility['eligible'] &&
                !$cancellationAvailable
            )

                <p style="
                    color:#92400E;
                    font-size:13px;
                    margin-top:12px;
                ">

                    Cancellation remains disabled until
                    mandatory MFA verification is implemented.

                </p>

            @endif


        </div>

    @elseif($candidate->status === 'cancelled')

        <div style="
            background:#FEE2E2;
            color:#991B1B;
            padding:20px;
            border-radius:8px;
        ">

            <h3>Registration Cancelled</h3>

            <p>

                <strong>Cancellation Reason:</strong>

                {{ $candidate->cancellation_reason
                    ?? 'Not recorded' }}

            </p>

            <p>

                <strong>Cancelled At:</strong>

                {{ $candidate->cancelled_at
                    ?? 'Not recorded' }}

            </p>

            <p>

                This registration is retained for
                historical and audit purposes.

            </p>

        </div>

    @endif

</div>


<div class="card">

    <h2>NIC Management</h2>

    @if($candidate->status === 'registered')

        <p class="muted">

            Authorized PTR Officers may correct an
            incorrectly registered candidate NIC
            after identity and MFA verification.

        </p>

        <div style="
            border:1px solid #CBD5E1;
            border-radius:8px;
            padding:20px;
            background:#F6F9FB;
        ">

            <h3 style="
                color:#0F4C5C;
                margin-top:0;
            ">

                Correct Candidate NIC

            </h3>

            <div style="margin-bottom:20px;">

                <label>Current NIC</label>

                <input type="text"
                       value="{{ $candidate->nic }}"
                       readonly
                       autocomplete="off">

            </div>

            <div style="margin-bottom:20px;">

                <label>Correct NIC Number</label>

                <input type="text"
                       placeholder="Enter corrected NIC"
                       maxlength="12"
                       autocomplete="off"
                       disabled>

            </div>

            <div style="margin-bottom:20px;">

                <label>Correction Reason (Required)</label>

                <textarea rows="3"
                          maxlength="2000"
                          placeholder="Enter reason for NIC correction"
                          disabled></textarea>

            </div>

            <div style="margin-bottom:20px;">

                <label style="
                    display:flex;
                    align-items:center;
                    gap:10px;
                ">

                    <input type="checkbox"
                           style="width:auto;"
                           disabled>

                    I confirm that the candidate's
                    identity has been verified using
                    valid supporting documents.

                </label>

            </div>

            <div style="
                background:#FFFBEB;
                color:#92400E;
                padding:15px;
                border-radius:6px;
                margin-bottom:20px;
            ">

                <strong>Important:</strong>

                Correcting the NIC will update the
                candidate identity across all
                training years.

                Existing registrations, enrollments
                and training history will be preserved.

            </div>

            <button type="button"
                    disabled
                    style="
                        opacity:0.5;
                        cursor:not-allowed;
                    ">

                Verify MFA and Correct NIC

            </button>

            <p style="
                color:#64748B;
                font-size:13px;
                margin-top:12px;
            ">

                NIC correction will become available
                after mandatory MFA integration.

            </p>

        </div>

    @else

        <p class="muted">

            NIC correction is not available through
            an inactive or cancelled registration.

        </p>

    @endif

</div>

@endsection
