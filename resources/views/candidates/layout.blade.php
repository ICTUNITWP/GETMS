<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>@yield('title') | GETMS</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #F6F9FB;
            color: #1E293B;
        }

        aside {
            position: fixed;
            width: 250px;
            height: 100vh;
            background: #0F4C5C;
            color: white;
            padding: 24px;
        }

        aside h2 {
            margin-bottom: 40px;
        }

        aside a {
            display: block;
            padding: 14px 12px;
            margin-bottom: 8px;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        aside a:hover,
        aside a.active {
            background: #087E8B;
        }

        main {
            margin-left: 250px;
            padding: 32px;
        }

        .card {
            background: white;
            padding: 28px;
            border-radius: 10px;
            margin-bottom: 24px;
            border: 1px solid #E2E8F0;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input:not([type="checkbox"]),
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            font-size: 15px;
        }

        input:focus,
        select:focus {
            outline: 2px solid #16A6A0;
        }

        button {
            background: #087E8B;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #0F4C5C;
        }

        .muted {
            color: #64748B;
        }

        .success {
            background: #E7F5F4;
            color: #0F4C5C;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .error {
            background: #FEE2E2;
            color: #991B1B;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .course-item {
            padding: 14px;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .course-item label {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
            font-weight: normal;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            border-bottom: 1px solid #E2E8F0;
            text-align: left;
        }

        th {
            background: #E7F5F4;
            color: #0F4C5C;
        }

        .pagination {
            margin-top: 20px;
        }

        .pagination a {
            color: #087E8B;
            margin-right: 20px;
        }

        @media (max-width: 800px) {

            aside {
                position: static;
                width: 100%;
                height: auto;
            }

            main {
                margin-left: 0;
                padding: 16px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .table-wrapper {
                overflow-x: auto;
            }
        }

        /* =========================================
        Candidate List and Details
        ========================================= */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .action-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 24px;
        }

        .btn-primary,
        .btn-secondary,
        .btn-small {
            display: inline-block;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            white-space: nowrap;
        }

        .btn-primary {
            background: #087E8B;
            color: #FFFFFF;
            padding: 12px 18px;
            border: 1px solid #087E8B;
        }

        .btn-primary:hover {
            background: #0F4C5C;
        }

        .btn-secondary {
            background: #FFFFFF;
            color: #087E8B;
            border: 1px solid #087E8B;
            padding: 11px 17px;
        }

        .btn-secondary:hover {
            background: #E7F5F4;
        }

        .btn-small {
            color: #0F4C5C;
            background: #E7F5F4;
            border: 1px solid #16A6A0;
            padding: 8px 12px;
            font-size: 13px;
        }

        .btn-small:hover {
            color: #FFFFFF;
            background: #087E8B;
        }

        .count-badge {
            display: inline-block;
            background: #E7F5F4;
            color: #0F4C5C;
            font-weight: bold;
            border-radius: 20px;
            padding: 5px 12px;
        }

        .table-wrapper {
            overflow-x: auto;
            width: 100%;
        }

        .empty-state {
            text-align: center;
            color: #64748B;
            padding: 30px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .detail-field {
            padding: 16px;
            background: #F6F9FB;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            overflow-wrap: anywhere;
        }

        .detail-field span {
            display: block;
            color: #64748B;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .detail-field strong {
            color: #1E293B;
            font-size: 15px;
        }

        .information-box {
            background: #E7F5F4;
            color: #0F4C5C;
            border-left: 4px solid #16A6A0;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 24px;
        }

        .information-box p {
            margin-bottom: 0;
            line-height: 1.6;
        }

        @media (max-width: 800px) {

            .details-grid {
                grid-template-columns: 1fr;
            }

            .section-heading {
                align-items: flex-start;
                flex-direction: column;
            }

        }

        /* =========================================
        Office Coordinator Reports
        ========================================= */

        .oc-report-option {
            display: block;
            padding: 24px;
            background: #FFFFFF;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            text-decoration: none;
            color: #1E293B;
            transition: background 0.2s, border-color 0.2s;
        }

        .oc-report-option:hover {
            border-color: #16A6A0;
            background: #F6F9FB;
        }

        .oc-report-option.selected {
            background: #E7F5F4;
            border-color: #087E8B;
        }

        .oc-report-option h3 {
            color: #0F4C5C;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .oc-report-option p {
            font-size: 14px;
            color: #64748B;
            line-height: 1.6;
        }

        .oc-report-icon {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            width: 42px;
            height: 42px;
            border-radius: 8px;
            background: #087E8B;
            color: #FFFFFF;
            font-weight: bold;
        }

        .oc-export-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        .oc-export-actions form {
            margin: 0;
        }

        .oc-excel-button {
            background: #0F4C5C;
        }

        .oc-excel-button:hover {
            background: #087E8B;
        }

        .oc-report-filters {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 16px;
            border-radius: 8px;
            background: #F6F9FB;
            border: 1px solid #E2E8F0;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .oc-report-status {
            display: inline-block;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 20px;
        }

        .oc-report-status.valid {
            background: #E7F5F4;
            color: #0F4C5C;
        }

        .oc-report-status.cancelled {
            background: #FEE2E2;
            color: #991B1B;
        }

        @media (max-width: 800px) {

            .oc-report-filters {
                grid-template-columns: 1fr;
            }

        }

        /* =========================================
        Office Coordinator My Profile
        ========================================= */

        .oc-profile-header {
            display: flex;
            align-items: center;
            gap: 25px;
            padding: 30px;
            border-top: 5px solid #087E8B;
        }

        .oc-profile-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 90px;
            height: 90px;
            flex-shrink: 0;
            border-radius: 50%;
            background: #E7F5F4;
            border: 2px solid #16A6A0;
            color: #0F4C5C;
            font-size: 36px;
            font-weight: bold;
        }

        .oc-profile-identity {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .oc-profile-identity h2 {
            color: #0F4C5C;
            margin: 0 0 8px;
            font-size: 25px;
        }

        .oc-profile-identity p {
            margin: 6px 0;
        }

        .oc-profile-active {
            display: inline-block;
            padding: 6px 12px;
            background: #E7F5F4;
            color: #0F4C5C;
            font-size: 12px;
            font-weight: bold;
            border-radius: 20px;
        }

        .oc-security-pending {
            display: inline-block;
            padding: 6px 12px;
            background: #FEF3C7;
            color: #92400E;
            font-size: 12px;
            font-weight: bold;
            border-radius: 20px;
        }

        .oc-security-development {
            display: inline-block;
            padding: 6px 12px;
            background: #F1F5F9;
            color: #475569;
            font-size: 12px;
            font-weight: bold;
            border-radius: 20px;
        }

        .oc-security-table td {
            vertical-align: middle;
        }

        @media (max-width: 800px) {

            .oc-profile-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .oc-profile-avatar {
                width: 75px;
                height: 75px;
                font-size: 30px;
            }

        }

    </style>
<link rel="stylesheet" href="{{ asset('css/getms-modern.css') }}">
</head>

<body>

<aside>

    <h2>GETMS | MDTU</h2>

    <a href="{{ route('oc.dashboard') }}"
    class="{{ request()->routeIs('oc.dashboard')
        ? 'active'
        : '' }}">

        Dashboard

    </a>

    <a href="{{ route('candidates.register') }}"
       class="{{ request()->routeIs('candidates.register') ? 'active' : '' }}">

        Candidate Registration

    </a>

    <a href="{{ route('candidates.list') }}"
    class="{{ request()->routeIs(
        'candidates.list',
        'candidates.show'
    ) ? 'active' : '' }}">

        Candidate List

    </a>

    <a href="{{ route('oc.reports.index') }}"
    class="{{ request()->routeIs('oc.reports.*')
            ? 'active'
            : '' }}">

        Reports

    </a>

    <a href="{{ route('oc.profile') }}"
    class="{{ request()->routeIs('oc.profile')
            ? 'active'
            : '' }}">

        My Profile

    </a>

    <form method="POST" action="/logout">

        @csrf

        <button type="submit">Sign out</button>

    </form>

</aside>

<main>

    <p class="muted">
        Office Coordinator | {{ $user->name }}
    </p>

    <p class="muted">
        Local development only — MFA not implemented.
    </p>

    @if(session('message'))

        <div class="success">
            {{ session('message') }}
        </div>

    @endif

    @if($errors->any())

        <div class="error">

            @foreach($errors->all() as $error)

                <p>{{ $error }}</p>

            @endforeach

        </div>

    @endif

    @yield('content')

</main>

</body>

</html>