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

<body class="getms-shell">

@include('partials.header', ['headerUser' => $user])

@include('partials.sidebar', ['sidebarUser' => $user])

<main>

    <h1>Dashboard</h1>

    @if(isset($trainingSummary))

        <p class="dashboard-welcome">
            Welcome, {{ $user->name }}
        </p>

        <section class="card training-overview">

            <h2>
                Training Overview — {{ $trainingYear }}
            </h2>

            @if(!$trainingYearId)
                <p class="muted">
                    No training year has been configured
                    for {{ $trainingYear }}.
                </p>
            @endif

            @php
                $overviewCards = [
                    [
                        'key' => 'offerings',
                        'label' => 'Annual Course Offerings',
                        'icon' => 'course',
                        'tone' => 'primary',
                    ],
                    [
                        'key' => 'total',
                        'label' => 'Total Schedules',
                        'icon' => 'year',
                        'tone' => 'primary',
                    ],
                    [
                        'key' => 'upcoming',
                        'label' => 'Upcoming',
                        'icon' => 'year',
                        'tone' => 'primary',
                    ],
                    [
                        'key' => 'ongoing',
                        'label' => 'Ongoing',
                        'icon' => 'training',
                        'tone' => 'primary',
                    ],
                    [
                        'key' => 'awaiting_completion',
                        'label' => 'Awaiting Completion',
                        'icon' => 'registration',
                        'tone' => 'warning',
                    ],
                    [
                        'key' => 'completed',
                        'label' => 'Completed',
                        'icon' => 'course',
                        'tone' => 'success',
                    ],
                    [
                        'key' => 'cancelled',
                        'label' => 'Cancelled',
                        'icon' => 'year',
                        'tone' => 'danger',
                    ],
                ];

                if ($trainingSummary['other'] > 0) {
                    $overviewCards[] = [
                        'key' => 'other',
                        'label' => 'Review Required',
                        'icon' => 'registration',
                        'tone' => 'warning',
                    ];
                }
            @endphp

            <div class="training-overview-grid">

                @foreach($overviewCards as $card)

                    @php
                        $key = $card['key'];

                        $isSummary = in_array(
                            $key,
                            ['offerings', 'total']
                        );

                        $parameters = [
                            'year' => $trainingYearId
                        ];

                        if (!$isSummary) {
                            $parameters['status'] = $key;
                        }

                        $url = $key === 'offerings'
                            ? route('offerings.index', $parameters)
                            : route('schedules.index', $parameters);
                    @endphp

                    <a
                        @if($trainingYearId)
                            href="{{ $url }}"
                        @endif
                        class="
                            training-stat-card
                            training-stat-{{ $card['tone'] }}
                            {{ $isSummary
                                ? 'training-stat-summary'
                                : '' }}
                        "
                    >

                        <div class="training-stat-icon">

                            @include('partials.sidebar-icon', [
                                'icon' => $card['icon']
                            ])

                        </div>

                        <span class="training-stat-label">
                            {{ $card['label'] }}
                        </span>

                        <strong class="training-stat-number">

                            {{ number_format(
                                $trainingSummary[$key]
                            ) }}

                        </strong>

                    </a>

                @endforeach

            </div>

        </section>

    @else

        <div class="card">

            <h2>Welcome, {{ $user->name }}</h2>

            <p>
                Role:
                {{ ucwords(str_replace(
                    '_',
                    ' ',
                    $user->role
                )) }}
            </p>

            <p class="muted">
                Government Employee Training Management System
            </p>

        </div>

    @endif

</main>

</body>

</html>