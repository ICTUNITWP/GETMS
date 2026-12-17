<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class TrainingOverview
{
    public const LABELS = [
        'upcoming' => 'Upcoming',
        'ongoing' => 'Ongoing',
        'awaiting_completion' => 'Awaiting Completion',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'other' => 'Review Required',
    ];

    public static function withStatus($query, ?string $filter = null)
    {
        $now = now('Asia/Colombo')->toDateTimeString();

        $days = DB::table('course_schedule_days')
            ->select('course_schedule_id')
            ->selectRaw('
                MIN(TIMESTAMP(training_date, start_time))
                    as first_start,

                MAX(TIMESTAMP(training_date, end_time))
                    as last_end
            ')
            ->groupBy('course_schedule_id');

        $query->leftJoinSub(
            $days,
            'training_window',
            function ($join) {
                $join->on(
                    'training_window.course_schedule_id',
                    '=',
                    'cs.id'
                );
            }
        );

        $expression = "
            CASE
                WHEN cs.status = 'completed'
                    THEN 'completed'

                WHEN cs.status = 'cancelled'
                    THEN 'cancelled'

                WHEN cs.status <> 'scheduled'
                    THEN 'other'

                WHEN training_window.first_start IS NULL
                    OR training_window.last_end IS NULL
                    THEN 'other'

                WHEN training_window.last_end <= ?
                    THEN 'awaiting_completion'

                WHEN training_window.first_start > ?
                    THEN 'upcoming'

                ELSE 'ongoing'
            END
        ";

        $query->selectRaw(
            $expression . ' AS overview_status',
            [$now, $now]
        );

        if ($filter !== null) {

            $query->whereRaw(
                "($expression) = ?",
                [$now, $now, $filter]
            );
        }

        return $query;
    }

    public static function summary($trainingYearId): array
    {
        $summary = [
            'offerings' => 0,
            'total' => 0,
            'upcoming' => 0,
            'ongoing' => 0,
            'awaiting_completion' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'other' => 0,
        ];

        if (!$trainingYearId) {
            return $summary;
        }

        $summary['offerings'] = DB::table('course_offerings')
            ->where('training_year_id', $trainingYearId)
            ->count();

        $query = DB::table('course_schedules as cs')
            ->join(
                'course_offerings as co',
                'co.id',
                '=',
                'cs.course_offering_id'
            )
            ->where('co.training_year_id', $trainingYearId)
            ->select('cs.id');

        self::withStatus($query);

        $counts = DB::query()
            ->fromSub($query, 'training_overview')
            ->selectRaw('overview_status, COUNT(*) as total')
            ->groupBy('overview_status')
            ->pluck('total', 'overview_status');

        foreach (self::LABELS as $status => $label) {

            $summary[$status] = (int) ($counts[$status] ?? 0);

            $summary['total'] += $summary[$status];
        }

        return $summary;
    }
}