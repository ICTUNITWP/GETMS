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

</main>

</body>

</html>