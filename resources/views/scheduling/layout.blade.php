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

<body class="getms-shell">

@include('partials.header', ['headerUser' => $user])

@include('partials.sidebar', ['sidebarUser' => $user])

<main>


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

    @if(
        isset($schedule) &&
        request()->routeIs(
            'schedules.workspace',
            'attendance.show',
            'attendance.mark',
            'costs.show',
            'costs.edit',
            'costs.history'
        )
    )

        @include('partials.workspace-tabs', [
            'workspace' => $schedule
        ])

    @elseif(
        request()->routeIs('enrollment.show') &&
        !empty($workspaceSchedule)
    )

        @include('partials.workspace-tabs', [
            'workspace' => $workspaceSchedule
        ])

    @endif

    @yield('content')

</main>

<script>
    document.querySelectorAll(
        'input.estimated-cost, input.actual-cost-input'
    ).forEach(function (input) {

        input.addEventListener('wheel', function (event) {

            if (document.activeElement === input) {
                event.preventDefault();
            }

        }, { passive: false });

        input.addEventListener('keydown', function (event) {

            if (
                event.key === 'ArrowUp' ||
                event.key === 'ArrowDown'
            ) {
                event.preventDefault();
            }

        });

    });
</script>

</body>

</html>