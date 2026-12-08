@extends('candidates.layout')

@section('title', 'Office Coordinator Dashboard')

@section('content')

<style>

    .oc-welcome {

        background: #0F4C5C;
        color: #FFFFFF;
        border-radius: 10px;
        padding: 28px;
        margin-bottom: 24px;

    }

    .oc-welcome h2 {

        margin-top: 0;

    }

    .oc-welcome p {

        margin-bottom: 6px;

    }

    .oc-stats-grid {

        display: grid;

        grid-template-columns:
            repeat(auto-fit, minmax(210px, 1fr));

        gap: 18px;
        margin-bottom: 24px;

    }

    .oc-stat-card {

        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-top: 4px solid #087E8B;
        border-radius: 10px;
        padding: 22px;

    }

    .oc-stat-label {

        color: #64748B;
        font-size: 14px;

    }

    .oc-stat-value {

        color: #087E8B;
        font-size: 32px;
        font-weight: bold;
        margin: 12px 0;

    }

    .oc-stat-note {

        font-size: 13px;
        color: #64748B;

    }

    .oc-info-grid {

        display: grid;

        grid-template-columns:
            repeat(auto-fit, minmax(220px, 1fr));

        gap: 20px;

    }

    .oc-info-label {

        color: #64748B;
        font-size: 14px;
        margin-bottom: 8px;

    }

    .oc-info-value {

        font-weight: 600;
        overflow-wrap: anywhere;

    }

    .oc-year-badge {

        display: inline-block;
        background: #E7F5F4;
        color: #0F4C5C;
        border-radius: 20px;
        padding: 7px 15px;
        margin: 5px 5px 5px 0;

    }

    .oc-actions {

        display: flex;
        flex-wrap: wrap;
        gap: 12px;

    }

    .oc-button {

        display: inline-block;
        background: #087E8B;
        color: #FFFFFF;
        text-decoration: none;
        padding: 12px 20px;
        border-radius: 6px;

    }

    .oc-button:hover {

        background: #0F4C5C;

    }

    .oc-button-secondary {

        background: #E7F5F4;
        color: #0F4C5C;

    }

    .oc-button-secondary:hover {

        background: #0F4C5C;
        color: #FFFFFF;

    }

    .oc-notice {

        padding: 16px;
        border-radius: 6px;
        background: #E7F5F4;
        color: #0F4C5C;
        margin-top: 16px;
        line-height: 1.6;

    }

    .table-wrapper {

        overflow-x: auto;

    }

</style>


<h1>Dashboard</h1>

<p class="muted">

    Overview of your office candidate registration activities.

</p>


{{-- Welcome Section --}}

<div class="oc-welcome">

    <h2>Welcome, {{ $user->name }}</h2>

    <p>Office Coordinator</p>

    <p>{{ $office->name }}</p>

    <p>

        Training Year: {{ $currentYear }}

    </p>

</div>


{{-- Dashboard Statistics --}}

<div class="oc-stats-grid">

    <div class="oc-stat-card">

        <div class="oc-stat-label">

            Registered Candidates

        </div>

        <div class="oc-stat-value">

            {{ number_format($totalCandidates) }}

        </div>

        <div class="oc-stat-note">

            Valid registrations in {{ $currentYear }}

        </div>

    </div>


    <div class="oc-stat-card">

        <div class="oc-stat-label">

            Requested Courses

        </div>

        <div class="oc-stat-value">

            {{ number_format($totalRequestedCourses) }}

        </div>

        <div class="oc-stat-note">

            Courses requested by registered candidates

        </div>

    </div>


    <div class="oc-stat-card">

        <div class="oc-stat-label">

            Available Courses

        </div>

        <div class="oc-stat-value">

            {{ number_format($availableCourses) }}

        </div>

        <div class="oc-stat-note">

            Available for registration in {{ $currentYear }}

        </div>

    </div>


    <div class="oc-stat-card">

        <div class="oc-stat-label">

            Open Training Years

        </div>

        <div class="oc-stat-value">

            {{ $openYears->count() }}

        </div>

        <div class="oc-stat-note">

            Current and upcoming years

        </div>

    </div>

</div>


{{-- Office Information --}}

<div class="card">

    <h2>Office Information</h2>

    <div class="oc-info-grid">

        <div>

            <div class="oc-info-label">

                Office Name

            </div>

            <div class="oc-info-value">

                {{ $office->name }}

            </div>

        </div>


        <div>

            <div class="oc-info-label">

                Office Code

            </div>

            <div class="oc-info-value">

                {{ $office->code }}

            </div>

        </div>


        <div>

            <div class="oc-info-label">

                Official Office Email

            </div>

            <div class="oc-info-value">

                {{ $office->email }}

            </div>

        </div>


        <div>

            <div class="oc-info-label">

                Office Address

            </div>

            <div class="oc-info-value">

                {{ $office->address }}

            </div>

        </div>

    </div>

</div>


{{-- Registration Availability --}}

<div class="card">

    <h2>Registration Availability</h2>

    @forelse($openYears as $year)

        <span class="oc-year-badge">

            {{ $year }} — Open

        </span>

    @empty

        <p class="muted">

            No training years are currently open
            for candidate registration.

        </p>

    @endforelse


    <div class="oc-notice">

        Register only candidates whose offline
        applications have received the required
        office approval.

        Candidate registration details cannot be
        modified after submission.

    </div>

</div>


{{-- Quick Actions --}}

<div class="card">

    <h2>Quick Actions</h2>

    <div class="oc-actions">

        @if($openYears->isNotEmpty())

            <a href="{{ route('candidates.register') }}"
               class="oc-button">

                Register New Candidate

            </a>

        @endif


        <a href="{{ route('candidates.list') }}"
           class="oc-button oc-button-secondary">

            View Candidate List

        </a>

    </div>

</div>


{{-- Recent Registrations --}}

<div class="card">

    <h2>Recent Candidate Registrations</h2>

    <p class="muted">

        Latest 10 valid registrations for your office
        in {{ $currentYear }}.

    </p>

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>No.</th>

                    <th>Candidate Name</th>

                    <th>Designation</th>

                    <th>Department</th>

                    <th>Training Year</th>

                    <th>Registered Date</th>

                </tr>

            </thead>

            <tbody>

                @forelse($recentCandidates as $candidate)

                    <tr>

                        <td>

                            {{ $loop->iteration }}

                        </td>

                        <td>

                            {{ $candidate->name }}

                        </td>

                        <td>

                            {{ $candidate->designation }}

                        </td>

                        <td>

                            {{ $candidate->department ?? '-' }}

                        </td>

                        <td>

                            {{ $candidate->year }}

                        </td>

                        <td>

                            {{ \Carbon\Carbon::parse(
                                $candidate->created_at
                            )->format('Y-m-d') }}

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6">

                            No candidate registrations found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div style="margin-top:20px;">

        <a href="{{ route('candidates.list') }}"
           class="oc-button oc-button-secondary">

            View All Candidates

        </a>

    </div>

</div>

@endsection