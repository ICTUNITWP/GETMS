@extends('candidates.layout')

@section('title', 'My Profile')

@section('content')

<div class="section-heading">

    <div>

        <h1>My Profile</h1>

        <p class="muted">

            View your GETMS account and assigned office information.

        </p>

    </div>

    <a href="{{ route('oc.dashboard') }}"
       class="btn-secondary">

        Back to Dashboard

    </a>

</div>


{{-- Profile Header --}}

<div class="card oc-profile-header">

    <div class="oc-profile-avatar">

        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}

    </div>

    <div class="oc-profile-identity">

        <h2>{{ $user->name }}</h2>

        <p>Office Coordinator</p>

        <p class="muted">

            {{ $user->office_name }}

        </p>

        <span class="oc-profile-active">

            Active Account

        </span>

    </div>

</div>


{{-- Account Information --}}

<div class="card">

    <h2>Account Information</h2>

    <p class="muted">

        Your official GETMS account details.

    </p>

    <div class="details-grid">

        <div class="detail-field">

            <span>Account Reference</span>

            <strong>

                OC-{{ str_pad(
                    $user->id,
                    5,
                    '0',
                    STR_PAD_LEFT
                ) }}

            </strong>

        </div>

        <div class="detail-field">

            <span>Full Name</span>

            <strong>

                {{ $user->name }}

            </strong>

        </div>

        <div class="detail-field">

            <span>Username</span>

            <strong>

                {{ $user->username }}

            </strong>

        </div>

        <div class="detail-field">

            <span>Assigned Role</span>

            <strong>

                Office Coordinator

            </strong>

        </div>

        <div class="detail-field">

            <span>Account Status</span>

            <strong class="oc-profile-active">

                {{ $user->active ? 'Active' : 'Inactive' }}

            </strong>

        </div>

        <div class="detail-field">

            <span>Account Created Date</span>

            <strong>

                {{ $user->created_at
                    ? \Carbon\Carbon::parse(
                        $user->created_at
                    )->format('Y-m-d')
                    : '-' }}

            </strong>

        </div>

    </div>

</div>


{{-- Assigned Office Information --}}

<div class="card">

    <h2>Assigned Office Information</h2>

    <p class="muted">

        Your authorized office within GETMS.

    </p>

    <div class="details-grid">

        <div class="detail-field">

            <span>Office Code</span>

            <strong>

                {{ $user->office_code }}

            </strong>

        </div>

        <div class="detail-field">

            <span>Office Name</span>

            <strong>

                {{ $user->office_name }}

            </strong>

        </div>

        <div class="detail-field">

            <span>Official Office Email Address</span>

            <strong>

                {{ $user->office_email ?: '-' }}

            </strong>

        </div>

        <div class="detail-field">

            <span>Office Address</span>

            <strong>

                {{ $user->office_address ?: '-' }}

            </strong>

        </div>

    </div>

</div>


{{-- Password Management --}}

<div class="card">

    <h2>Password Management</h2>

    <div class="information-box">

        <strong>
            Password Management Restricted
        </strong>

        <p>

            Office Coordinators are not permitted to change
            or reset their own passwords.

            Password management is performed by an authorized
            PTR Officer.

        </p>

        <p>

            If you forget your password or suspect unauthorized
            account access, contact the authorized PTR Officer
            immediately.

        </p>

    </div>

</div>


{{-- Account Security Requirements --}}

<div class="card">

    <h2>Account Security Requirements</h2>

    <p class="muted">

        Approved GETMS account security policies.

    </p>

    <div class="table-wrapper">

        <table class="oc-security-table">

            <thead>

                <tr>

                    <th>Security Control</th>

                    <th>Required Policy</th>

                    <th>Development Status</th>

                </tr>

            </thead>

            <tbody>

                <tr>

                    <td>Multi-Factor Authentication</td>

                    <td>Mandatory</td>

                    <td>

                        <span class="oc-security-pending">

                            Keep unchanged

                        </span>

                    </td>

                </tr>

                <tr>

                    <td>Inactivity Timeout</td>

                    <td>30 Minutes</td>

                    <td>

                        <span class="oc-security-pending">

                            Enforced

                        </span>

                    </td>

                </tr>

                <tr>

                    <td>Concurrent Login Sessions</td>

                    <td>One Active Session</td>

                    <td>

                        <span class="oc-security-pending">

                            Enforced

                        </span>

                    </td>

                </tr>

                <tr>

                    <td>Failed Login Attempts</td>

                    <td>5 Attempts</td>

                    <td>

                        <span class="oc-security-development">

                            Development Rate Limiter

                        </span>

                    </td>

                </tr>

                <tr>

                    <td>Account Lockout Duration</td>

                    <td>15 Minutes</td>

                    <td>

                        <span class="oc-security-development">

                            Development Rate Limiter

                        </span>

                    </td>

                </tr>

                <tr>

                    <td>Self-Service Password Reset</td>

                    <td>Not Permitted</td>

                    <td>

                        <span class="oc-profile-active">

                            Keep unchanged

                        </span>

                    </td>

                </tr>

            </tbody>

        </table>

    </div>

</div>


{{-- Account Management Notice --}}

<div class="information-box">

    <strong>Read-Only Profile</strong>

    <p>

        Office Coordinators cannot modify their username,
        role, account information or assigned office.

        Contact an authorized PTR Officer if any corrections
        are required.

    </p>

</div>

@endsection