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

    </style>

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
       class="{{ request()->routeIs('candidates.list') ? 'active' : '' }}">

        Candidate List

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