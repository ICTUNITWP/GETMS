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
            overflow-y: auto;
            background: #0F4C5C;
            color: white;
            padding: 24px;
        }

        aside h2 {
            margin-bottom: 30px;
        }

        aside a {
            display: block;
            padding: 12px;
            margin-bottom: 6px;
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
            padding: 24px;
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
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            font-size: 15px;
        }

        textarea {
            min-height: 80px;
        }

        button,
        .btn {
            display: inline-block;
            background: #087E8B;
            color: white;
            border: none;
            padding: 12px 18px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-secondary {
            background: #64748B;
        }

        .btn-danger {
            background: #B91C1C;
        }

        .muted {
            color: #64748B;
        }

        .success {
            padding: 15px;
            background: #E7F5F4;
            color: #0F4C5C;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .error {
            padding: 15px;
            background: #FEE2E2;
            color: #991B1B;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .table-wrapper {
            overflow-x: auto;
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

        .resource-item {
            padding: 12px;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .resource-item label {
            margin: 0;
            font-weight: normal;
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
        }

    </style>
<link rel="stylesheet" href="{{ asset('css/getms-modern.css') }}">
</head>

<body>

<aside>

    <h2>GETMS | MDTU</h2>

    <a href="/">Dashboard</a>

    @foreach(getmsModules($user) as $key => $module)

        <a href="/manage/{{ $key }}">
            {{ $module[1] }}
        </a>

    @endforeach

    <a href="{{ route('offerings.index') }}"
       class="{{ request()->routeIs('offerings.*') ? 'active' : '' }}">

        Annual Course Offerings

    </a>

    <a href="{{ route('schedules.index') }}"
       class="{{ request()->routeIs('schedules.*') ? 'active' : '' }}">

        Course Schedules

    </a>

    <a href="{{ route('applications.index') }}"
    class="{{ request()->routeIs('applications.*') ? 'active' : '' }}">

        Candidate Applications

    </a>

    <a href="{{ route('enrollment.index') }}"
    class="{{ request()->routeIs('enrollment.*') ? 'active' : '' }}">

        Course Enrollment

    </a>

    <a href="{{ route('attendance.index') }}"
    class="{{ request()->routeIs('attendance.*') ? 'active' : '' }}">

        Attendance Management

    </a>

    <a href="{{ route('costs.index') }}"
    class="{{ request()->routeIs('costs.*') ? 'active' : '' }}">

        Cost Management

    </a>

    <a href="{{ route('reports.index') }}"
    class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">

        Reports

    </a>

    <form method="POST" action="/logout">

        @csrf

        <button type="submit">Sign out</button>

    </form>

</aside>

<main>

    <p class="muted">
        PTR Officer | {{ $user->name }}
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