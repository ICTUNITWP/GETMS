<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Support\ScheduleTiming;

Route::get('/course-schedules/{id}/workspace', function (
    Request $request,
    $id
) {

    $user = getmsSchedulingActor($request);

    $filters = $request->validate([
        'tab' => 'nullable|in:overview,enrollment',
    ]);

    $workspaceTab = $filters['tab'] ?? 'overview';

    $schedule = DB::table('course_schedules as cs')
        ->join(
            'course_offerings as co',
            'co.id',
            '=',
            'cs.course_offering_id'
        )
        ->join('courses as c', 'c.id', '=', 'co.course_id')
        ->join(
            'training_years as ty',
            'ty.id',
            '=',
            'co.training_year_id'
        )
        ->where('cs.id', $id)
        ->select(
            'cs.*',
            'c.name as course_name',
            'c.code as course_code',
            'co.training_year_id',
            'ty.year'
        )
        ->first();

    abort_unless($schedule, 404);

    $days = DB::table('course_schedule_days')
        ->where('course_schedule_id', $id)
        ->orderBy('day_number')
        ->get();

    $resources = DB::table('schedule_resource_persons as srp')
        ->join(
            'resource_persons as rp',
            'rp.id',
            '=',
            'srp.resource_person_id'
        )
        ->where('srp.course_schedule_id', $id)
        ->select(
            'rp.name',
            'rp.designation',
            'rp.organization'
        )
        ->orderBy('rp.name')
        ->get();

    $enrolledCount = DB::table('course_enrollments')
        ->where('course_schedule_id', $id)
        ->where('status', 'enrolled')
        ->count();

    $today = now('Asia/Colombo')->toDateString();

    $canEnroll =
        $schedule->status === 'scheduled' &&
        ScheduleTiming::beforeStart($schedule->id) &&
        !getmsScheduleHasAttendance($schedule->id) &&
        $schedule->year >= now('Asia/Colombo')->year;

    $enrollments = null;
    $eligibleCandidates = null;

    if ($workspaceTab === 'enrollment') {

        $enrollments = DB::table('course_enrollments as ce')
            ->join(
                'candidate_course_requests as ccr',
                'ccr.id',
                '=',
                'ce.candidate_course_request_id'
            )
            ->join(
                'candidate_registrations as cr',
                'cr.id',
                '=',
                'ccr.registration_id'
            )
            ->join('offices as o', 'o.id', '=', 'cr.office_id')
            ->where('ce.course_schedule_id', $id)
            ->select(
                'ce.id',
                'ce.status',
                'cr.id as registration_id',
                'cr.name',
                'cr.designation',
                'o.name as office_name'
            )
            ->orderBy('cr.name')
            ->orderBy('ce.id')
            ->paginate(20, ['*'], 'participants_page')
            ->withQueryString();

        if ($canEnroll) {

            $eligibleCandidates = DB::table(
                'candidate_course_requests as ccr'
            )
                ->join(
                    'candidate_registrations as cr',
                    'cr.id',
                    '=',
                    'ccr.registration_id'
                )
                ->join(
                    'offices as o',
                    'o.id',
                    '=',
                    'cr.office_id'
                )
                ->where(
                    'ccr.course_offering_id',
                    $schedule->course_offering_id
                )
                ->where(
                    'cr.training_year_id',
                    $schedule->training_year_id
                )
                ->where('cr.status', 'registered')
                ->whereIn('ccr.status', [
                    'pending_enrollment',
                    'pool'
                ])
                ->whereNotExists(function ($query) use ($id) {

                    $query
                        ->selectRaw('1')
                        ->from('course_enrollments as ce')
                        ->whereColumn(
                            'ce.candidate_course_request_id',
                            'ccr.id'
                        )
                        ->where(function ($conditions) use ($id) {

                            $conditions
                                ->where('ce.course_schedule_id', $id)
                                ->orWhereIn('ce.status', [
                                    'enrolled',
                                    'absent',
                                    'completed',
                                    'not_completed'
                                ]);

                        });

                })
                ->select(
                    'cr.id as registration_id',
                    'cr.name',
                    'cr.designation',
                    'o.name as office_name',
                    'ccr.status'
                )
                ->orderBy('cr.name')
                ->orderBy('cr.id')
                ->paginate(20, ['*'], 'eligible_page')
                ->withQueryString();
        }
    }

    return response()->view('scheduling.workspace', compact(
        'user',
        'schedule',
        'days',
        'resources',
        'enrolledCount',
        'enrollments',
        'eligibleCandidates',
        'canEnroll',
        'workspaceTab'
    ))->header('Cache-Control', 'no-store');

})->whereNumber('id')->name('schedules.workspace');