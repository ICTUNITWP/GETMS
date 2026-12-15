
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Support\ScheduleTiming;

/*
|--------------------------------------------------------------------------
| Enrollment Access Control
|--------------------------------------------------------------------------
*/

function getmsEnrollmentActor(Request $request)
{
    return getmsApplicationActor($request);
}

/*
|--------------------------------------------------------------------------
| Eligible Candidate List
|--------------------------------------------------------------------------
*/

Route::get('/course-enrollment', function (Request $request) {

    $user = getmsEnrollmentActor($request);

    $filters = $request->validate([
        'search' => 'nullable|string|max:255',
        'year' => 'nullable|integer|exists:training_years,id',
        'office' => 'nullable|integer|exists:offices,id',
    ]);

    $years = DB::table('training_years')
        ->orderByDesc('year')
        ->get();

    $offices = DB::table('offices')
        ->orderBy('name')
        ->get();

    $query = DB::table('candidate_registrations as cr')
        ->join('offices as o', 'o.id', '=', 'cr.office_id')
        ->join('training_years as ty', 'ty.id', '=', 'cr.training_year_id')
        ->where('cr.status', 'registered')
        ->where('ty.year', '>=', now('Asia/Colombo')->year)
        ->whereExists(function ($q) {

            $q->selectRaw('1')
                ->from('candidate_course_requests as ccr')
                ->whereColumn('ccr.registration_id', 'cr.id')
                ->whereIn('ccr.status', [
                    'pending_enrollment',
                    'pool'
                ]);

        })
        ->select(
            'cr.id',
            'cr.name',
            'cr.designation',
            'o.name as office_name',
            'ty.year'
        );

    if (!empty($filters['search'])) {

        $query->where(
            'cr.name',
            'like',
            '%' . trim($filters['search']) . '%'
        );
    }

    if (!empty($filters['year'])) {

        $query->where(
            'cr.training_year_id',
            $filters['year']
        );
    }

    if (!empty($filters['office'])) {

        $query->where(
            'cr.office_id',
            $filters['office']
        );
    }

    $query->selectSub(function ($q) {

        $q->from('candidate_course_requests as ccr')
            ->selectRaw('COUNT(*)')
            ->whereColumn('ccr.registration_id', 'cr.id')
            ->where('ccr.status', 'pending_enrollment');

    }, 'pending_count');

    $query->selectSub(function ($q) {

        $q->from('candidate_course_requests as ccr')
            ->selectRaw('COUNT(*)')
            ->whereColumn('ccr.registration_id', 'cr.id')
            ->where('ccr.status', 'enrolled');

    }, 'enrolled_count');

    $query->selectSub(function ($q) {

        $q->from('candidate_course_requests as ccr')
            ->selectRaw('COUNT(*)')
            ->whereColumn('ccr.registration_id', 'cr.id')
            ->where('ccr.status', 'pool');

    }, 'pool_count');

    $candidates = $query
        ->orderByDesc('cr.id')
        ->paginate(20)
        ->withQueryString();

    return response()->view('enrollment.index', compact(
        'user',
        'candidates',
        'years',
        'offices'
    ))->header('Cache-Control', 'no-store');

})->name('enrollment.index');


/*
|--------------------------------------------------------------------------
| Candidate Enrollment Details
|--------------------------------------------------------------------------
*/

Route::get('/course-enrollment/{id}', function (
    Request $request,
    $id
) {

    $user = getmsEnrollmentActor($request);

    $candidate = DB::table('candidate_registrations as cr')
        ->join('offices as o', 'o.id', '=', 'cr.office_id')
        ->join('training_years as ty', 'ty.id', '=', 'cr.training_year_id')
        ->where('cr.id', $id)
        ->select(
            'cr.*',
            'o.name as office_name',
            'o.code as office_code',
            'ty.year'
        )
        ->first();

    abort_unless($candidate, 404);

    $courses = DB::table('candidate_course_requests as ccr')
        ->join(
            'course_offerings as co',
            'co.id',
            '=',
            'ccr.course_offering_id'
        )
        ->join('courses as c', 'c.id', '=', 'co.course_id')
        ->where('ccr.registration_id', $id)
        ->select(
            'ccr.*',
            'c.code as course_code',
            'c.name as course_name'
        )
        ->orderBy('c.name')
        ->get();

        $context = $request->validate([
            'schedule_id' => 'nullable|integer|exists:course_schedules,id',
        ]);

        $workspaceSchedule = null;

        if (!empty($context['schedule_id'])) {

            $workspaceSchedule = DB::table('course_schedules')
                ->where('id', $context['schedule_id'])
                ->whereIn(
                    'course_offering_id',
                    $courses->pluck('course_offering_id')
                )
                ->first();

            abort_unless($workspaceSchedule, 404);

        }

    $today = now('Asia/Colombo')->toDateString();

    $canEnroll =
        $candidate->status === 'registered' &&
        $candidate->year >= now('Asia/Colombo')->year;

    $availableSchedules = DB::table('course_schedules as cs')
        ->whereIn(
            'cs.course_offering_id',
            $courses->pluck('course_offering_id')
        )
        ->where('cs.status', 'scheduled')
        ->whereExists(function ($q) {
            ScheduleTiming::upcomingQuery($q);
        })
        ->whereNotExists(function ($q) {
            $q->selectRaw('1')
                ->from('attendance_sessions as ats')
                ->join(
                    'course_schedule_days as d',
                    'd.id',
                    '=',
                    'ats.course_schedule_day_id'
                )
                ->whereColumn(
                    'd.course_schedule_id',
                    'cs.id'
                );
        })
        ->select('cs.*')
        ->selectSub(function ($q) {

            $q->from('course_enrollments as ce')
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'ce.course_schedule_id',
                    'cs.id'
                )
                ->where('ce.status', 'enrolled');

        }, 'enrolled_count')
        ->orderBy('cs.start_date')
        ->get()
        ->groupBy('course_offering_id');

    $existingEnrollments = DB::table('course_enrollments as ce')
        ->join(
            'course_schedules as cs',
            'cs.id',
            '=',
            'ce.course_schedule_id'
        )
        ->whereIn(
            'ce.candidate_course_request_id',
            $courses->pluck('id')
        )
        ->select(
            'ce.*',
            'cs.schedule_code',
            'cs.start_date',
            'cs.end_date',
            'cs.venue'
        )
        ->orderByDesc('ce.id')
        ->get()
        ->groupBy('candidate_course_request_id');

        return response()->view('enrollment.show', compact(
            'user',
            'candidate',
            'courses',
            'availableSchedules',
            'existingEnrollments',
            'canEnroll',
            'workspaceSchedule'
        ))->header('Cache-Control', 'no-store');

})->whereNumber('id')->name('enrollment.show');


/*
|--------------------------------------------------------------------------
| Enroll Candidate
|--------------------------------------------------------------------------
*/

Route::post('/course-enrollment/{id}/enroll', function (
    Request $request,
    $id
) {

    $user = getmsEnrollmentActor($request);

    $data = $request->validate([
        'candidate_course_request_id' =>
            'required|integer|exists:candidate_course_requests,id',

        'course_schedule_id' =>
            'required|integer|exists:course_schedules,id',

        'remarks' => 'nullable|string|max:1000',

        'return_to_workspace' => 'sometimes|boolean',
    ]);

    DB::transaction(function () use ($data, $id, $user) {

        /*
        |--------------------------------------------------------------------------
        | Lock Selected Schedule
        |--------------------------------------------------------------------------
        */

        $schedule = DB::table('course_schedules')
            ->where('id', $data['course_schedule_id'])
            ->lockForUpdate()
            ->first();

        if (!$schedule) {

            throw ValidationException::withMessages([
                'course_schedule_id' => 'Schedule not found.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Lock Candidate Registration
        |--------------------------------------------------------------------------
        */

        $registration = DB::table('candidate_registrations')
            ->where('id', $id)
            ->lockForUpdate()
            ->first();

        abort_unless($registration, 404);

        if ($registration->status !== 'registered') {

            throw ValidationException::withMessages([
                'registration' => 'This registration is not active.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Lock Requested Course
        |--------------------------------------------------------------------------
        */

        $courseRequest = DB::table('candidate_course_requests')
            ->where('id', $data['candidate_course_request_id'])
            ->where('registration_id', $registration->id)
            ->lockForUpdate()
            ->first();

        abort_unless($courseRequest, 404);

        /*
        |--------------------------------------------------------------------------
        | Validate Request Status
        |--------------------------------------------------------------------------
        */

        if (!in_array($courseRequest->status, [
            'pending_enrollment',
            'pool'
        ], true)) {

            throw ValidationException::withMessages([
                'course_request' =>
                    'This course request is not eligible for enrollment.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Schedule Status
        |--------------------------------------------------------------------------
        */

        $today = now('Asia/Colombo')->toDateString();

        if (
            $schedule->status !== 'scheduled' ||
            !ScheduleTiming::beforeStart($schedule->id) ||
            getmsScheduleHasAttendance($schedule->id)
        ) {

            throw ValidationException::withMessages([
                'course_schedule_id' =>
                    'This schedule is unavailable because it has started, been cancelled or has finalized attendance.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Course Offering
        |--------------------------------------------------------------------------
        */

        if (
            (int) $schedule->course_offering_id !==
            (int) $courseRequest->course_offering_id
        ) {

            throw ValidationException::withMessages([
                'course_schedule_id' =>
                    'The selected schedule does not match the requested course.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Training Year
        |--------------------------------------------------------------------------
        */

        $offering = DB::table('course_offerings')
            ->find($courseRequest->course_offering_id);

        if (
            !$offering ||
            (int) $offering->training_year_id !==
            (int) $registration->training_year_id
        ) {

            throw ValidationException::withMessages([
                'course_schedule_id' =>
                    'The selected course does not match the training year.'
            ]);
        }

        $trainingYear = DB::table('training_years')
            ->find($registration->training_year_id);

        if (
            !$trainingYear ||
            $trainingYear->year < now('Asia/Colombo')->year ||
            (int) substr($schedule->start_date, 0, 4)
                !== (int) $trainingYear->year ||
            (int) substr($schedule->end_date, 0, 4)
                !== (int) $trainingYear->year
        ) {

            throw ValidationException::withMessages([
                'training_year' =>
                    'The training year or schedule dates are invalid.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent Duplicate Active Enrollment
        |--------------------------------------------------------------------------
        */

        $alreadyEnrolled = DB::table('course_enrollments')
            ->where(
                'candidate_course_request_id',
                $courseRequest->id
            )
            ->where('status', 'enrolled')
            ->exists();

        if ($alreadyEnrolled) {

            throw ValidationException::withMessages([
                'course_request' =>
                    'This candidate already has an active enrollment for this course.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent Enrollment After Absent or Completed
        |--------------------------------------------------------------------------
        */

        $finalEnrollmentExists = DB::table('course_enrollments')
            ->where(
                'candidate_course_request_id',
                $courseRequest->id
            )
            ->whereIn('status', [
                'absent',
                'completed'
            ])
            ->exists();

        if ($finalEnrollmentExists) {

            throw ValidationException::withMessages([
                'course_request' =>
                    'This course has already been completed or marked absent.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent Re-enrollment into Same Schedule
        |--------------------------------------------------------------------------
        */

        $sameScheduleExists = DB::table('course_enrollments')
            ->where(
                'candidate_course_request_id',
                $courseRequest->id
            )
            ->where(
                'course_schedule_id',
                $schedule->id
            )
            ->exists();

        if ($sameScheduleExists) {

            throw ValidationException::withMessages([
                'course_schedule_id' =>
                    'Please select a different schedule for re-enrollment.'
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Create Enrollment
        |--------------------------------------------------------------------------
        */

        $enrollmentId = DB::table('course_enrollments')
            ->insertGetId([

                'candidate_course_request_id' =>
                    $courseRequest->id,

                'course_schedule_id' =>
                    $schedule->id,

                'status' => 'enrolled',

                'enrolled_by' => $user->id,

                'enrolled_at' => now(),

                'remarks' => $data['remarks'] ?? null,

                'created_at' => now(),

                'updated_at' => now(),
            ]);

        /*
        |--------------------------------------------------------------------------
        | Update Course Request Status
        |--------------------------------------------------------------------------
        */

        DB::table('candidate_course_requests')
            ->where('id', $courseRequest->id)
            ->update([
                'status' => 'enrolled',
                'updated_at' => now(),
            ]);

        /*
        |--------------------------------------------------------------------------
        | Create Enrollment History
        |--------------------------------------------------------------------------
        */

        DB::table('enrollment_status_histories')
            ->insert([

                'course_enrollment_id' => $enrollmentId,

                'previous_status' => null,

                'new_status' => 'enrolled',

                'reason' =>
                    $courseRequest->status === 'pool'
                        ? 'Re-enrollment from pool'
                        : 'Initial enrollment',

                'changed_by' => $user->id,

                'changed_at' => now(),

                'created_at' => now(),

                'updated_at' => now(),
            ]);

        /*
        |--------------------------------------------------------------------------
        | Operational Audit Log
        |--------------------------------------------------------------------------
        */

        DB::table('management_audits')
            ->insert([

                'actor_id' => $user->id,

                'action' =>
                    $courseRequest->status === 'pool'
                        ? 'candidate_re_enrolled'
                        : 'candidate_enrolled',

                'entity' => 'course_enrollments',

                'entity_id' => $enrollmentId,

                'created_at' => now(),

                'updated_at' => now(),
            ]);

    }, 3);

    if (!empty($data['return_to_workspace'])) {

        return redirect()
            ->route('schedules.workspace', [
                'id' => $data['course_schedule_id'],
                'tab' => 'enrollment'
            ])
            ->with(
                'message',
                'Candidate enrolled successfully.'
            );
    }

    return redirect()
        ->route('enrollment.show', $id)
        ->with(
            'message',
            'Candidate enrolled successfully.'
        );

})->whereNumber('id')->name('enrollment.store');


/*
|--------------------------------------------------------------------------
| Pending Attendance Protection
|--------------------------------------------------------------------------
*/

function getmsHasPendingAttendance($scheduleId): bool
{
    $today = now('Asia/Colombo')->toDateString();

    return DB::table('course_schedule_days as d')
        ->where(
            'd.course_schedule_id',
            $scheduleId
        )
        ->whereRaw(
            'TIMESTAMP(d.training_date, d.start_time) <= ?',
            [now('Asia/Colombo')->toDateTimeString()]
        )
        ->whereNotExists(function ($q) {

            $q->selectRaw('1')
                ->from('attendance_sessions as ats')
                ->whereColumn(
                    'ats.course_schedule_day_id',
                    'd.id'
                );
        })
        ->exists();
}

/*
|--------------------------------------------------------------------------
| Enrollment Status Change Helper
|--------------------------------------------------------------------------
*/

function getmsChangeEnrollmentStatus(
    $enrollment,
    $newStatus,
    $reason,
    $user
) {
    abort_unless(
        $enrollment->status === 'enrolled',
        422,
        'Only active enrollments can be changed.'
    );

    abort_unless(
        in_array(
            $newStatus,
            ['pool', 'absent', 'completed'],
            true
        ),
        422
    );


    /*
    |--------------------------------------------------------------------------
    | Enrollment Transition Integrity
    |--------------------------------------------------------------------------
    */

    abort_unless(
        DB::transactionLevel() > 0,
        500,
        'Enrollment status changes require a database transaction.'
    );

    $currentEnrollment = DB::table('course_enrollments')
        ->where('id', $enrollment->id)
        ->lockForUpdate()
        ->first();

    abort_unless(
        $currentEnrollment &&
        $currentEnrollment->status === 'enrolled',
        422,
        'Enrollment is no longer active.'
    );

    $courseRequest = DB::table('candidate_course_requests')
        ->where(
            'id',
            $currentEnrollment->candidate_course_request_id
        )
        ->lockForUpdate()
        ->first();

    abort_unless(
        $courseRequest &&
        $courseRequest->status === 'enrolled',
        422,
        'Course request status is inconsistent.'
    );

    /*
    * Absent enrollment status requires a finalized
    * first-day absent attendance record.
    */

    if ($newStatus === 'absent') {

        $firstDayAbsence =
            DB::table('attendance_records as ar')
                ->join(
                    'attendance_sessions as ats',
                    'ats.id',
                    '=',
                    'ar.attendance_session_id'
                )
                ->join(
                    'course_schedule_days as d',
                    'd.id',
                    '=',
                    'ats.course_schedule_day_id'
                )
                ->where(
                    'ar.course_enrollment_id',
                    $currentEnrollment->id
                )
                ->where(
                    'd.course_schedule_id',
                    $currentEnrollment->course_schedule_id
                )
                ->where('d.day_number', 1)
                ->where('ar.status', 'absent')
                ->exists();

        abort_unless(
            $firstDayAbsence,
            422,
            'Absent enrollment status requires first-day absent attendance.'
        );
    }

    /*
    * Completed status requires complete
    * individual attendance history.
    */

    if ($newStatus === 'completed') {

        getmsValidateCompletionAttendance(
            $currentEnrollment->id,
            $currentEnrollment->course_schedule_id
        );
    }

    $enrollment = $currentEnrollment;

    $now = now();

    DB::table('course_enrollments')
        ->where('id', $enrollment->id)
        ->update([
            'status' => $newStatus,
            'status_reason' => $reason,
            'status_changed_by' => $user->id,
            'status_changed_at' => $now,
            'updated_at' => $now,
        ]);

    DB::table('candidate_course_requests')
        ->where('id', $enrollment->candidate_course_request_id)
        ->update([
            'status' => $newStatus,
            'updated_at' => $now,
        ]);

    DB::table('enrollment_status_histories')
        ->insert([
            'course_enrollment_id' => $enrollment->id,
            'previous_status' => $enrollment->status,
            'new_status' => $newStatus,
            'reason' => $reason,
            'changed_by' => $user->id,
            'changed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

    DB::table('management_audits')
        ->insert([
            'actor_id' => $user->id,
            'action' => 'enrollment_' . $newStatus,
            'entity' => 'course_enrollments',
            'entity_id' => $enrollment->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
}


/*
|--------------------------------------------------------------------------
| Move to Pool / Mark Absent / Enrollment Correction
|--------------------------------------------------------------------------
*/

Route::post(
    '/course-enrollment/{id}/status',
    function (Request $request, $id) {

        $user = getmsEnrollmentActor($request);

        $data = $request->validate([
            'enrollment_id' =>
                'required|integer|exists:course_enrollments,id',

            'action' =>
                'required|in:pool,correction',

            'reason' =>
                'required|string|max:2000',
        ]);

        DB::transaction(function () use ($data, $id, $user) {

            $initialEnrollment = DB::table('course_enrollments')
                ->find($data['enrollment_id']);

            abort_unless($initialEnrollment, 404);

            /*
             * Lock schedule first, matching the existing
             * enrollment and cancellation lock order.
             */

            $schedule = DB::table('course_schedules')
                ->where('id', $initialEnrollment->course_schedule_id)
                ->lockForUpdate()
                ->first();

            abort_unless($schedule, 404);

            $registration = DB::table('candidate_registrations')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_unless($registration, 404);

            abort_unless(
                $registration->status === 'registered',
                422,
                'Registration is not active.'
            );

            $courseRequest = DB::table('candidate_course_requests')
                ->where(
                    'id',
                    $initialEnrollment->candidate_course_request_id
                )
                ->where('registration_id', $registration->id)
                ->lockForUpdate()
                ->first();

            abort_unless($courseRequest, 404);

            $enrollment = DB::table('course_enrollments')
                ->where('id', $data['enrollment_id'])
                ->lockForUpdate()
                ->first();

            abort_unless($enrollment, 404);

            abort_unless(
                $enrollment->status === 'enrolled' &&
                $courseRequest->status === 'enrolled' &&
                (int) $enrollment->course_schedule_id ===
                    (int) $schedule->id,
                422,
                'Enrollment is no longer active.'
            );

            abort_unless(
                $schedule->status === 'scheduled',
                422,
                'Schedule is not active.'
            );

            $today = now('Asia/Colombo')->toDateString();

            $trainingYear = DB::table('training_years')
                ->find($registration->training_year_id);

            /*
            * Protect pending daily attendance.
            */

            if (
                $data['action'] === 'pool' &&
                getmsHasPendingAttendance($schedule->id)
            ) {

                throw ValidationException::withMessages([
                    'action' =>
                        'Finalize all due attendance days before moving this candidate to Pool.'
                ]);
            }

            /*
             * Pool and correction must remain within
             * the candidate's eligible training year.
             */

            if (in_array(
                $data['action'],
                ['pool', 'correction'],
                true
            )) {

                if (
                    !$trainingYear ||
                    $trainingYear->year < now('Asia/Colombo')->year
                ) {

                    throw ValidationException::withMessages([
                        'action' =>
                            'The training year has expired.'
                    ]);
                }
            }

            /*
             * Enrollment correction is allowed only
             * before the original course starts.
             */

            if ($data['action'] === 'correction') {

                if (!ScheduleTiming::beforeStart($schedule->id)) {

                    throw ValidationException::withMessages([
                        'action' =>
                            'Enrollment cannot be corrected after the course starts.'
                    ]);
                }
            }

            $newStatus = 'pool';

            $reason = $data['action'] === 'correction'
                ? 'Enrollment correction: ' . $data['reason']
                : $data['reason'];

            getmsChangeEnrollmentStatus(
                $enrollment,
                $newStatus,
                $reason,
                $user
            );

        }, 3);

        $message = match ($data['action']) {

            'pool' =>
                'Candidate moved to Pool successfully.',

            'absent' =>
                'Candidate marked as Absent successfully.',

            'correction' =>
                'Previous enrollment released. Select a new schedule to complete the correction.',
        };

        return redirect()
            ->route('enrollment.show', $id)
            ->with('message', $message);

    }
)->whereNumber('id')->name('enrollment.status');
