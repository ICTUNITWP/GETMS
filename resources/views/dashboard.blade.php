<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>GETMS Dashboard</title>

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
            border: 1px solid #E2E8F0;
        }

        button {
            background: #087E8B;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
        }

        .muted {
            color: #64748B;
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

        }

    </style>
<link rel="stylesheet" href="{{ asset('css/getms-modern.css') }}">
</head>

<body>

<aside>

    <h2>GETMS | MDTU</h2>

    <a href="/" class="active">
        Dashboard
    </a>

    @if(app()->environment('local'))

        @foreach(getmsModules($user) as $key => $module)

            <a href="/manage/{{ $key }}">
                {{ $module[1] }}
            </a>

        @endforeach

        @if($user->role === 'ptr_officer')

            <a href="{{ route('offerings.index') }}">
                Annual Course Offerings
            </a>

            <a href="{{ route('schedules.index') }}">
                Course Schedules
            </a>

            <a href="{{ route('applications.index') }}">
                Candidate Applications
            </a>

            <a href="{{ route('enrollment.index') }}">
                Course Enrollment
            </a>

            <a href="{{ route('attendance.index') }}">
                Attendance Management
            </a>

            <a href="{{ route('costs.index') }}">
                Cost Management
            </a>

            <a href="{{ route('reports.index') }}">
                Reports
            </a>

        @endif

        @if($user->role === 'office_coordinator')

            <a href="{{ route('candidates.register') }}">
                Candidate Registration
            </a>

            <a href="{{ route('candidates.list') }}">
                Candidate List
            </a>

        @endif

    @endif

    <form method="POST" action="/logout">

        @csrf

        <button type="submit">
            Sign out
        </button>

    </form>

</aside>

<main>

    <h1>Dashboard</h1>

    <div class="card">

        <h2>Welcome, {{ $user->name }}</h2>

        <p>
            Role:
            {{ ucwords(str_replace('_', ' ', $user->role)) }}
        </p>

        <p class="muted">
            Government Employee Training Management System
        </p>

        <p class="muted">
            Local development only.
            Mandatory MFA is not implemented.
        </p>

    </div>


    @if(
        $user->role === 'ptr_officer' &&
        isset($financialSummary)
    )

        <style>

            .financial-grid {

                display: grid;

                grid-template-columns:
                    repeat(auto-fit, minmax(210px, 1fr));

                gap: 16px;

                margin-top: 20px;

            }

            .financial-card {

                background: #FFFFFF;

                padding: 22px;

                border: 1px solid #E2E8F0;

                border-radius: 10px;

                border-top: 4px solid #087E8B;

            }

            .financial-card h2 {

                margin-bottom: 0;

                overflow-wrap: anywhere;

            }

        </style>


        <section style="margin-top:30px;">

            <h2>

                Financial Overview — {{ $financialYear }}

            </h2>

            <p class="muted">

                Current training year financial information.

                Cancelled schedules are excluded.

            </p>


            <div class="financial-grid">

                <div class="financial-card">

                    <span class="muted">
                        Estimated Budget
                    </span>

                    <h2 style="color:#087E8B;">

                        Rs. {{ number_format(
                            $financialSummary->estimated_total,
                            2
                        ) }}

                    </h2>

                </div>


                <div class="financial-card">

                    <span class="muted">
                        Recorded Actual Expenditure
                    </span>

                    <h2>

                        Rs. {{ number_format(
                            $financialSummary->actual_total,
                            2
                        ) }}

                    </h2>

                </div>


                <div class="financial-card">

                    <span class="muted">
                        Finalized Expenditure
                    </span>

                    <h2 style="color:#15803D;">

                        Rs. {{ number_format(
                            $financialSummary->finalized_actual_total,
                            2
                        ) }}

                    </h2>

                </div>


                <div class="financial-card">

                    <span class="muted">
                        Finalized Schedules
                    </span>

                    <h2 style="color:#15803D;">

                        {{ $financialSummary->finalized_count }}

                    </h2>

                </div>


                <div class="financial-card">

                    <span class="muted">
                        Pending Financial Finalization
                    </span>

                    <h2 style="color:#B45309;">

                        {{ $financialSummary->pending_count }}

                    </h2>

                </div>


                <div class="financial-card">

                    <span class="muted">
                        Over-Budget Schedules
                    </span>

                    <h2 style="color:#DC2626;">

                        {{ $financialSummary->over_budget_count }}

                    </h2>

                </div>

            </div>


            <p style="margin-top:20px;">

                <a href="{{ route('costs.index') }}"
                style="
                    display:inline-block;
                    background:#087E8B;
                    color:#FFFFFF;
                    padding:12px 20px;
                    border-radius:6px;
                    text-decoration:none;
                ">

                    Open Cost Management

                </a>

            </p>

        </section>

    @endif

</main>

</body>

</html>