<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduleTiming
{
    public static function dayStart($day): Carbon
    {
        return Carbon::parse(
            $day->training_date . ' ' . $day->start_time,
            'Asia/Colombo'
        );
    }

    public static function beforeStart($scheduleId): bool
    {
        $day = DB::table('course_schedule_days')
            ->where('course_schedule_id', $scheduleId)
            ->orderBy('day_number')
            ->first();

        return $day !== null
            && self::dayStart($day)->gt(now('Asia/Colombo'));
    }

    public static function hasStarted($scheduleId): bool
    {
        $day = DB::table('course_schedule_days')
            ->where('course_schedule_id', $scheduleId)
            ->orderBy('day_number')
            ->first();

        return $day !== null
            && self::dayStart($day)->lte(now('Asia/Colombo'));
    }

    public static function hasEnded($scheduleId): bool
    {
        $day = DB::table('course_schedule_days')
            ->where('course_schedule_id', $scheduleId)
            ->orderByDesc('day_number')
            ->first();

        if (!$day) {
            return false;
        }

        return Carbon::parse(
            $day->training_date . ' ' . $day->end_time,
            'Asia/Colombo'
        )->lte(now('Asia/Colombo'));
    }

    public static function upcomingQuery($query): void
    {
        $query->selectRaw('1')
            ->from('course_schedule_days as first_day')
            ->whereColumn(
                'first_day.course_schedule_id',
                'cs.id'
            )
            ->where('first_day.day_number', 1)
            ->whereRaw(
                'TIMESTAMP(first_day.training_date, first_day.start_time) > ?',
                [now('Asia/Colombo')->toDateTimeString()]
            );
    }
}